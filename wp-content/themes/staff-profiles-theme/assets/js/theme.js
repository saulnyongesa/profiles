/**
 * Staff Profiles Theme JavaScript
 */
document.addEventListener('DOMContentLoaded', function () {
    // 1. Mobile Navigation Right-Side Drawer
    var drawer = document.getElementById('spMobileDrawer');
    var backdrop = document.getElementById('spDrawerBackdrop');
    var openBtn = document.getElementById('spMobileMenuBtn');
    var closeBtn = document.getElementById('spDrawerCloseBtn');
    var lastFocusedEl = null;

    function openDrawer() {
        if (!drawer || !backdrop) return;
        lastFocusedEl = document.activeElement;
        drawer.classList.add('is-open');
        backdrop.classList.add('is-active');
        document.body.classList.add('sp-drawer-locked');
        drawer.setAttribute('aria-hidden', 'false');
        if (openBtn) openBtn.setAttribute('aria-expanded', 'true');
        if (closeBtn) {
            closeBtn.focus();
        } else {
            drawer.focus();
        }
    }

    function closeDrawer() {
        if (!drawer || !backdrop) return;
        drawer.classList.remove('is-open');
        backdrop.classList.remove('is-active');
        document.body.classList.remove('sp-drawer-locked');
        drawer.setAttribute('aria-hidden', 'true');
        if (openBtn) {
            openBtn.setAttribute('aria-expanded', 'false');
            if (lastFocusedEl && typeof lastFocusedEl.focus === 'function') {
                lastFocusedEl.focus();
            } else {
                openBtn.focus();
            }
        }
    }

    if (openBtn) {
        openBtn.addEventListener('click', function (e) {
            e.preventDefault();
            openDrawer();
        });
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', function (e) {
            e.preventDefault();
            closeDrawer();
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', function (e) {
            e.preventDefault();
            closeDrawer();
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && drawer && drawer.classList.contains('is-open')) {
            closeDrawer();
        }
    });

    if (drawer) {
        var drawerLinks = drawer.querySelectorAll('.sp-drawer-menu-list a, .sp-drawer-cta-btn');
        drawerLinks.forEach(function (link) {
            link.addEventListener('click', function () {
                var href = this.getAttribute('href');
                if (href && (href.startsWith('#') || !href.startsWith('http') || href.indexOf(window.location.hostname) !== -1)) {
                    closeDrawer();
                }
            });
        });

        var touchStartX = 0;
        var touchStartY = 0;

        drawer.addEventListener('touchstart', function (e) {
            if (e.touches && e.touches.length === 1) {
                touchStartX = e.touches[0].clientX;
                touchStartY = e.touches[0].clientY;
            }
        }, { passive: true });

        drawer.addEventListener('touchend', function (e) {
            if (e.changedTouches && e.changedTouches.length === 1) {
                var touchEndX = e.changedTouches[0].clientX;
                var touchEndY = e.changedTouches[0].clientY;
                var deltaX = touchEndX - touchStartX;
                var deltaY = touchEndY - touchStartY;

                if (deltaX > 50 && Math.abs(deltaX) > Math.abs(deltaY) * 1.3) {
                    closeDrawer();
                }
            }
        }, { passive: true });
    }

    window.addEventListener('resize', function () {
        if (window.innerWidth > 768 && drawer && drawer.classList.contains('is-open')) {
            closeDrawer();
        }
    });

    // 2. Homepage News Slider
    var slides = document.querySelectorAll('#spNewsSlider .sp-slide');
    var dots   = document.querySelectorAll('#spNewsSlider .sp-dot');
    var currentSlide = 0;
    var slideInterval = null;

    function showSlide(index) {
        if (!slides.length) return;
        slides.forEach(function(s) { s.classList.remove('active'); });
        dots.forEach(function(d) { d.classList.remove('active'); });

        currentSlide = (index + slides.length) % slides.length;
        slides[currentSlide].classList.add('active');
        if (dots[currentSlide]) dots[currentSlide].classList.add('active');
    }

    function startAutoScroll() {
        slideInterval = setInterval(function () {
            showSlide(currentSlide + 1);
        }, 5000);
    }

    function stopAutoScroll() {
        if (slideInterval) clearInterval(slideInterval);
    }

    if (slides.length > 1) {
        startAutoScroll();
        var sliderEl = document.getElementById('spNewsSlider');
        if (sliderEl) {
            sliderEl.addEventListener('mouseenter', stopAutoScroll);
            sliderEl.addEventListener('mouseleave', startAutoScroll);

            var prevBtn = sliderEl.querySelector('.sp-prev');
            var nextBtn = sliderEl.querySelector('.sp-next');
            if (prevBtn) prevBtn.addEventListener('click', function() { showSlide(currentSlide - 1); });
            if (nextBtn) nextBtn.addEventListener('click', function() { showSlide(currentSlide + 1); });

            dots.forEach(function (dot) {
                dot.addEventListener('click', function () {
                    showSlide(parseInt(this.getAttribute('data-slide'), 10));
                });
            });
        }
    }

    // 3. Staff Directory Real-time Live Filter
    var filterInput = document.getElementById('spStaffFilter');
    if (filterInput) {
        var performLiveFilter = function () {
            var query = filterInput.value.toLowerCase().trim();
            var cards = document.querySelectorAll('#spStaffGrid .sp-staff-card');
            cards.forEach(function (card) {
                var name = card.getAttribute('data-name') || '';
                var dept = card.getAttribute('data-dept') || '';
                card.style.display = (name.includes(query) || dept.includes(query)) ? '' : 'none';
            });
        };

        filterInput.addEventListener('input', performLiveFilter);
        filterInput.addEventListener('keyup', function (e) {
            if (e.key === 'Enter') return;
            performLiveFilter();
        });
    }

    // 4. Fallback Rich Text Formatting Toolbar (used when TinyMCE CDN is offline)
    var toolbars = document.querySelectorAll('.sp-editor-toolbar');
    toolbars.forEach(function(toolbar) {
        if (toolbar.getAttribute('data-sp-initialized')) return;
        toolbar.setAttribute('data-sp-initialized', '1');

        var targetId = toolbar.getAttribute('data-target');
        var textarea = document.getElementById(targetId);
        if (!textarea) return;

        textarea.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && !e.shiftKey && !e.altKey) {
                if (e.key === 'b' || e.key === 'B') {
                    e.preventDefault();
                    executeToolbarAction('bold');
                } else if (e.key === 'i' || e.key === 'I') {
                    e.preventDefault();
                    executeToolbarAction('italic');
                } else if (e.key === 'u' || e.key === 'U') {
                    e.preventDefault();
                    executeToolbarAction('underline');
                }
            }
        });

        function executeToolbarAction(action, btn) {
            var start = textarea.selectionStart;
            var end = textarea.selectionEnd;
            var sel = textarea.value.substring(start, end);
            var wrap = '';

            switch (action) {
                case 'bold':
                    wrap = '<strong>' + (sel || 'Bold Text') + '</strong>';
                    textarea.setRangeText(wrap, start, end, 'select');
                    break;
                case 'italic':
                    wrap = '<em>' + (sel || 'Italic Text') + '</em>';
                    textarea.setRangeText(wrap, start, end, 'select');
                    break;
                case 'underline':
                    wrap = '<u>' + (sel || 'Underlined Text') + '</u>';
                    textarea.setRangeText(wrap, start, end, 'select');
                    break;
                case 'h3':
                    wrap = '\n<h3>' + (sel || 'Section Heading') + '</h3>\n';
                    textarea.setRangeText(wrap, start, end, 'end');
                    break;
                case 'h4':
                    wrap = '\n<h4>' + (sel || 'Sub-Heading') + '</h4>\n';
                    textarea.setRangeText(wrap, start, end, 'end');
                    break;
                case 'p':
                    wrap = '\n<p>' + (sel || 'Paragraph text...') + '</p>\n';
                    textarea.setRangeText(wrap, start, end, 'end');
                    break;
                case 'ul':
                    var listItems = '';
                    if (sel && sel.trim().length > 0) {
                        var lines = sel.split('\n');
                        for (var i = 0; i < lines.length; i++) {
                            var line = lines[i].trim();
                            if (line.length > 0) {
                                line = line.replace(/^[•\-\*]\s*/, '');
                                listItems += '  <li>' + line + '</li>\n';
                            }
                        }
                    }
                    if (!listItems) {
                        listItems = '  <li>List item 1</li>\n  <li>List item 2</li>\n  <li>List item 3</li>\n';
                    }
                    wrap = '\n<ul>\n' + listItems + '</ul>\n';
                    textarea.setRangeText(wrap, start, end, 'end');
                    break;
                case 'ol':
                    var numItems = '';
                    if (sel && sel.trim().length > 0) {
                        var olLines = sel.split('\n');
                        for (var j = 0; j < olLines.length; j++) {
                            var olLine = olLines[j].trim();
                            if (olLine.length > 0) {
                                olLine = olLine.replace(/^\d+[\.\)]\s*/, '');
                                numItems += '  <li>' + olLine + '</li>\n';
                            }
                        }
                    }
                    if (!numItems) {
                        numItems = '  <li>First item</li>\n  <li>Second item</li>\n  <li>Third item</li>\n';
                    }
                    wrap = '\n<ol>\n' + numItems + '</ol>\n';
                    textarea.setRangeText(wrap, start, end, 'end');
                    break;
                case 'link':
                    var defaultUrl = (sel && (sel.indexOf('http://') === 0 || sel.indexOf('https://') === 0)) ? sel : 'https://';
                    var url = prompt('Enter web address / URL:', defaultUrl);
                    if (url && url.trim().length > 0) {
                        var cleanUrl = url.trim();
                        if (!/^(https?:\/\/|mailto:)/i.test(cleanUrl)) {
                            alert('Only http://, https://, or mailto: links are allowed.');
                            break;
                        }
                        var linkText = sel;
                        if (!linkText || linkText === url) {
                            linkText = prompt('Enter link display text:', cleanUrl) || cleanUrl;
                        }
                        var safeUrl = encodeURI(cleanUrl).replace(/"/g, '%22').replace(/'/g, '%27');
                        var safeText = linkText.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
                        wrap = '<a href="' + safeUrl + '" target="_blank" rel="noopener noreferrer">' + safeText + '</a>';
                        textarea.setRangeText(wrap, start, end, 'end');
                    }
                    break;
                case 'table':
                    var cols = parseInt(prompt('How many columns for your table?', '3'), 10) || 3;
                    var rows = parseInt(prompt('How many data rows (excluding header)?', '3'), 10) || 3;
                    cols = Math.max(1, Math.min(10, cols));
                    rows = Math.max(1, Math.min(50, rows));

                    var tableHtml = '\n<div class="sp-table-responsive">\n<table class="sp-table">\n  <thead>\n    <tr>\n';
                    for (var c = 1; c <= cols; c++) {
                        tableHtml += '      <th>Header ' + c + '</th>\n';
                    }
                    tableHtml += '    </tr>\n  </thead>\n  <tbody>\n';
                    for (var r = 1; r <= rows; r++) {
                        tableHtml += '    <tr>\n';
                        for (var c2 = 1; c2 <= cols; c2++) {
                            tableHtml += '      <td>Data ' + r + '.' + c2 + '</td>\n';
                        }
                        tableHtml += '    </tr>\n';
                    }
                    tableHtml += '  </tbody>\n</table>\n</div>\n';
                    textarea.setRangeText(tableHtml, start, end, 'end');
                    break;
                case 'preview':
                    var previewBox = document.getElementById('preview_' + targetId);
                    if (!previewBox) return;
                    var btnLabel = btn ? btn.querySelector('.sp-preview-text') : null;
                    if (previewBox.style.display === 'none') {
                        var rawVal = textarea.value;
                        var hasBlockTag = /<(p|div|table|ul|ol|h[1-6]|blockquote)/i.test(rawVal);
                        var rendered = hasBlockTag ? rawVal : rawVal.replace(/\n/g, '<br>');
                        previewBox.innerHTML = rendered || '<p style="color:#94a3b8; font-style:italic;">(Nothing to preview)</p>';
                        textarea.style.display = 'none';
                        previewBox.style.display = 'block';
                        if (btnLabel) btnLabel.textContent = 'Edit Source';
                        if (btn) btn.classList.add('active');
                    } else {
                        previewBox.style.display = 'none';
                        textarea.style.display = 'block';
                        if (btnLabel) btnLabel.textContent = 'Live Preview';
                        if (btn) btn.classList.remove('active');
                        textarea.focus();
                    }
                    return;
            }

            textarea.focus();
            var pBox = document.getElementById('preview_' + targetId);
            if (pBox && pBox.style.display !== 'none') {
                pBox.innerHTML = textarea.value;
            }
        }

        toolbar.querySelectorAll('.sp-tool-btn').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                var action = this.getAttribute('data-action') || this.getAttribute('data-tag');
                executeToolbarAction(action, this);
            });
        });
    });
});
