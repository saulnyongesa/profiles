<?php
/**
 * Single Staff Profile Template
 *
 * @package Staff_Profiles_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

$default_address = function_exists( 'sp_theme_setting' ) ? sp_theme_setting( 'default_address', 'P.O. Box 1234, City, Country' ) : 'P.O. Box 1234, City, Country';

// Failsafe setup if have_posts() is not yet primed
if ( ! have_posts() && function_exists( 'sp_staff_get_requested_slug' ) ) {
    $req_slug = sp_staff_get_requested_slug();
    if ( ! empty( $req_slug ) && function_exists( 'sp_staff_resolve_profile_post_id' ) ) {
        $found_id = sp_staff_resolve_profile_post_id( $req_slug );
        if ( $found_id ) {
            global $wp_query, $post;
            $post                = get_post( $found_id );
            $wp_query->posts     = array( $post );
            $wp_query->post      = $post;
            $wp_query->post_count = 1;
            setup_postdata( $post );
        }
    }
}

while ( have_posts() ) :
    the_post();
    $post_id       = get_the_ID();
    $staff_title   = get_the_title();
    $position      = get_post_meta( $post_id, '_staff_position', true );
    $department    = get_post_meta( $post_id, '_staff_department', true );
    $address       = get_post_meta( $post_id, '_staff_address', true );
    $bio           = get_post_meta( $post_id, '_staff_bio', true );
    $qualification = get_post_meta( $post_id, '_staff_qualifications', true );
    $research      = get_post_meta( $post_id, '_staff_research_interests', true );
    $classes       = get_post_meta( $post_id, '_staff_classes', true );
    $links         = get_post_meta( $post_id, '_staff_relevant_links', true );
    $contacts      = get_post_meta( $post_id, '_staff_public_contacts', true );

    $publications = function_exists( 'sp_get_profile_publications' ) ? sp_get_profile_publications( $post_id ) : array();

    $current_uid = get_current_user_id();
    $can_edit    = function_exists( 'sp_can_edit_profile' ) ? sp_can_edit_profile( $post_id, $current_uid ) : ( current_user_can( 'manage_options' ) || ( (int) get_post_field( 'post_author', $post_id ) === (int) $current_uid ) );

    $edit_url = add_query_arg( 'profile_id', $post_id, home_url( '/edit-profile/' ) );
    ?>

    <div class="sp-profile-page">

        <!-- 1. STAFF PROFILE HEADER BANNER -->
        <header class="sp-staff-banner">
            <div class="sp-container sp-staff-banner-inner">

                <div class="sp-banner-photo-col">
                    <?php if ( has_post_thumbnail() ) : ?>
                        <?php the_post_thumbnail( 'sp_staff_headshot', array( 'class' => 'sp-banner-headshot-img', 'alt' => esc_attr( $staff_title ) ) ); ?>
                    <?php else : ?>
                        <div class="sp-banner-headshot-placeholder">
                            <span><?php echo esc_html( mb_substr( $staff_title, 0, 1 ) ); ?></span>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="sp-banner-info-col">
                    <h1 class="sp-banner-staff-name"><?php echo esc_html( $staff_title ); ?></h1>

                    <?php if ( ! empty( $position ) ) : ?>
                        <div class="sp-banner-position-wrap">
                            <span class="sp-banner-position-pill"><?php echo esc_html( $position ); ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if ( ! empty( $department ) ) : ?>
                        <p class="sp-banner-dept-line"><?php echo esc_html( $department ); ?></p>
                    <?php endif; ?>

                    <p class="sp-banner-address-line">
                        <?php echo esc_html( $address ?: $default_address ); ?>
                    </p>
                </div>

                <?php if ( $can_edit ) : ?>
                    <div class="sp-banner-logo-col">
                        <div class="sp-banner-edit-action">
                            <a href="<?php echo esc_url( $edit_url ); ?>" class="sp-btn sp-btn-red sp-banner-edit-btn">
                                <i class="dashicons dashicons-edit"></i> <?php esc_html_e( 'Edit Profile', 'staff-profiles-theme' ); ?>
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

            </div>
        </header>

        <!-- 2. PROFILE TABS MENU BAR -->
        <nav class="sp-profile-tabs-bar" id="spProfileTabsBar" aria-label="<?php esc_attr_e( 'Staff Profile Sections', 'staff-profiles-theme' ); ?>">
            <div class="sp-container">
                <ul class="sp-profile-tabs-list" role="tablist">
                    <li role="presentation">
                        <button class="sp-p-tab-btn active" role="tab" id="ptab-btn-bio" aria-selected="true" aria-controls="ptab-pane-bio">
                            <?php esc_html_e( 'BIO', 'staff-profiles-theme' ); ?>
                        </button>
                    </li>
                    <li role="presentation">
                        <button class="sp-p-tab-btn" role="tab" id="ptab-btn-qualification" aria-selected="false" aria-controls="ptab-pane-qualification">
                            <?php esc_html_e( 'QUALIFICATION', 'staff-profiles-theme' ); ?>
                        </button>
                    </li>
                    <li role="presentation">
                        <button class="sp-p-tab-btn" role="tab" id="ptab-btn-research" aria-selected="false" aria-controls="ptab-pane-research">
                            <?php esc_html_e( 'RESEARCH INTERESTS', 'staff-profiles-theme' ); ?>
                        </button>
                    </li>
                    <li role="presentation">
                        <button class="sp-p-tab-btn" role="tab" id="ptab-btn-publications" aria-selected="false" aria-controls="ptab-pane-publications">
                            <?php esc_html_e( 'PUBLICATIONS', 'staff-profiles-theme' ); ?> (<?php echo count( $publications ); ?>)
                        </button>
                    </li>
                    <li role="presentation">
                        <button class="sp-p-tab-btn" role="tab" id="ptab-btn-classes" aria-selected="false" aria-controls="ptab-pane-classes">
                            <?php esc_html_e( 'CLASSES', 'staff-profiles-theme' ); ?>
                        </button>
                    </li>
                    <li role="presentation">
                        <button class="sp-p-tab-btn" role="tab" id="ptab-btn-links" aria-selected="false" aria-controls="ptab-pane-links">
                            <?php esc_html_e( 'OTHER RELEVANT LINKS', 'staff-profiles-theme' ); ?>
                        </button>
                    </li>
                    <li role="presentation">
                        <button class="sp-p-tab-btn" role="tab" id="ptab-btn-contacts" aria-selected="false" aria-controls="ptab-pane-contacts">
                            <?php esc_html_e( 'CONTACTS', 'staff-profiles-theme' ); ?>
                        </button>
                    </li>
                </ul>
            </div>
        </nav>

        <!-- 3. TAB CONTENT PANES -->
        <main class="sp-container sp-profile-content-area">

            <!-- Mobile Quick Dropdown Navigation -->
            <div class="sp-mobile-tabs-dropdown-wrap">
                <label for="spMobileTabSelect" class="sp-mobile-tabs-label">
                    <i class="dashicons dashicons-category"></i> <?php esc_html_e( 'Navigate Section:', 'staff-profiles-theme' ); ?>
                </label>
                <div class="sp-mobile-select-inner">
                    <select id="spMobileTabSelect" class="sp-mobile-tabs-select" aria-label="<?php esc_attr_e( 'Choose profile section', 'staff-profiles-theme' ); ?>">
                        <option value="ptab-pane-bio"><?php esc_html_e( 'Biography', 'staff-profiles-theme' ); ?></option>
                        <option value="ptab-pane-qualification"><?php esc_html_e( 'Qualification', 'staff-profiles-theme' ); ?></option>
                        <option value="ptab-pane-research"><?php esc_html_e( 'Research Interests', 'staff-profiles-theme' ); ?></option>
                        <option value="ptab-pane-publications"><?php esc_html_e( 'Publications', 'staff-profiles-theme' ); ?> (<?php echo count( $publications ); ?>)</option>
                        <option value="ptab-pane-classes"><?php esc_html_e( 'Classes', 'staff-profiles-theme' ); ?></option>
                        <option value="ptab-pane-links"><?php esc_html_e( 'Other Relevant Links', 'staff-profiles-theme' ); ?></option>
                        <option value="ptab-pane-contacts"><?php esc_html_e( 'Contacts', 'staff-profiles-theme' ); ?></option>
                    </select>
                </div>
            </div>

            <!-- TAB 1: BIO -->
            <section id="ptab-pane-bio" class="sp-p-tab-pane active" role="tabpanel" aria-labelledby="ptab-btn-bio">
                <h2 class="sp-section-heading"><?php esc_html_e( 'Biography', 'staff-profiles-theme' ); ?></h2>
                <div class="sp-entry-content">
                    <?php if ( ! empty( $bio ) ) : ?>
                        <?php echo wp_kses_post( wpautop( $bio ) ); ?>
                    <?php else : ?>
                        <div class="sp-not-provided-box">
                            <span class="dashicons dashicons-info"></span>
                            <p><?php esc_html_e( 'Not Provided', 'staff-profiles-theme' ); ?></p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="sp-tab-step-footer">
                    <span></span>
                    <button type="button" class="sp-tab-step-btn sp-tab-step-next" data-target="ptab-pane-qualification" aria-label="<?php esc_attr_e( 'Next: Qualifications', 'staff-profiles-theme' ); ?>">
                        <span class="sp-step-text"><?php esc_html_e( 'Next', 'staff-profiles-theme' ); ?></span><span class="sp-step-sub">: <?php esc_html_e( 'Qualifications', 'staff-profiles-theme' ); ?></span> <span class="sp-step-arrow">&rarr;</span>
                    </button>
                </div>
            </section>

            <!-- TAB 2: QUALIFICATION -->
            <section id="ptab-pane-qualification" class="sp-p-tab-pane" role="tabpanel" aria-labelledby="ptab-btn-qualification">
                <h2 class="sp-section-heading"><?php esc_html_e( 'Academic &amp; Professional Qualifications', 'staff-profiles-theme' ); ?></h2>
                <div class="sp-entry-content">
                    <?php if ( ! empty( $qualification ) ) : ?>
                        <?php if ( is_array( $qualification ) ) : ?>
                            <ul class="sp-qualifications-timeline">
                                <?php foreach ( $qualification as $qual ) : ?>
                                    <li class="sp-timeline-item">
                                        <span class="sp-timeline-year"><?php echo esc_html( $qual['year'] ?? '' ); ?></span>
                                        <div class="sp-timeline-content">
                                            <h3 class="sp-qual-degree"><?php echo esc_html( $qual['degree'] ?? '' ); ?></h3>
                                            <p class="sp-qual-institution"><?php echo esc_html( $qual['institution'] ?? '' ); ?></p>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else : ?>
                            <?php echo wp_kses_post( wpautop( $qualification ) ); ?>
                        <?php endif; ?>
                    <?php else : ?>
                        <div class="sp-not-provided-box">
                            <span class="dashicons dashicons-info"></span>
                            <p><?php esc_html_e( 'Not Provided', 'staff-profiles-theme' ); ?></p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="sp-tab-step-footer">
                    <button type="button" class="sp-tab-step-btn sp-tab-step-prev" data-target="ptab-pane-bio" aria-label="<?php esc_attr_e( 'Previous: Bio', 'staff-profiles-theme' ); ?>">
                        <span class="sp-step-arrow">&larr;</span> <span class="sp-step-text"><?php esc_html_e( 'Previous', 'staff-profiles-theme' ); ?></span><span class="sp-step-sub">: <?php esc_html_e( 'Bio', 'staff-profiles-theme' ); ?></span>
                    </button>
                    <button type="button" class="sp-tab-step-btn sp-tab-step-next" data-target="ptab-pane-research" aria-label="<?php esc_attr_e( 'Next: Research', 'staff-profiles-theme' ); ?>">
                        <span class="sp-step-text"><?php esc_html_e( 'Next', 'staff-profiles-theme' ); ?></span><span class="sp-step-sub">: <?php esc_html_e( 'Research', 'staff-profiles-theme' ); ?></span> <span class="sp-step-arrow">&rarr;</span>
                    </button>
                </div>
            </section>

            <!-- TAB 3: RESEARCH INTERESTS -->
            <section id="ptab-pane-research" class="sp-p-tab-pane" role="tabpanel" aria-labelledby="ptab-btn-research">
                <h2 class="sp-section-heading"><?php esc_html_e( 'Research Interests &amp; Focus Areas', 'staff-profiles-theme' ); ?></h2>
                <div class="sp-entry-content">
                    <?php if ( ! empty( $research ) ) : ?>
                        <?php echo wp_kses_post( wpautop( $research ) ); ?>
                    <?php else : ?>
                        <div class="sp-not-provided-box">
                            <span class="dashicons dashicons-info"></span>
                            <p><?php esc_html_e( 'Not Provided', 'staff-profiles-theme' ); ?></p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="sp-tab-step-footer">
                    <button type="button" class="sp-tab-step-btn sp-tab-step-prev" data-target="ptab-pane-qualification" aria-label="<?php esc_attr_e( 'Previous: Qualifications', 'staff-profiles-theme' ); ?>">
                        <span class="sp-step-arrow">&larr;</span> <span class="sp-step-text"><?php esc_html_e( 'Previous', 'staff-profiles-theme' ); ?></span><span class="sp-step-sub">: <?php esc_html_e( 'Qualifications', 'staff-profiles-theme' ); ?></span>
                    </button>
                    <button type="button" class="sp-tab-step-btn sp-tab-step-next" data-target="ptab-pane-publications" aria-label="<?php esc_attr_e( 'Next: Publications', 'staff-profiles-theme' ); ?>">
                        <span class="sp-step-text"><?php esc_html_e( 'Next', 'staff-profiles-theme' ); ?></span><span class="sp-step-sub">: <?php esc_html_e( 'Publications', 'staff-profiles-theme' ); ?></span> <span class="sp-step-arrow">&rarr;</span>
                    </button>
                </div>
            </section>

            <!-- TAB 4: PUBLICATIONS -->
            <section id="ptab-pane-publications" class="sp-p-tab-pane" role="tabpanel" aria-labelledby="ptab-btn-publications">
                <div class="sp-section-header-flex">
                    <h2 class="sp-section-heading"><?php esc_html_e( 'Publications', 'staff-profiles-theme' ); ?> (<?php echo count( $publications ); ?>)</h2>
                    <?php if ( $can_edit ) : ?>
                        <a href="<?php echo esc_url( add_query_arg( array( 'profile_id' => $post_id, 'tab' => 'publications' ), home_url( '/edit-profile/' ) ) ); ?>" class="sp-btn sp-btn-secondary">
                            <i class="dashicons dashicons-upload"></i> <?php esc_html_e( 'Update .bib File / Manage', 'staff-profiles-theme' ); ?>
                        </a>
                    <?php endif; ?>
                </div>

                <?php if ( ! empty( $publications ) ) : ?>
                    <ol class="sp-publications-clean-list" id="spPubsList" start="1">
                        <?php
                        foreach ( $publications as $pub_idx => $pub ) :
                            $raw_title          = ! empty( $pub['title'] ) ? $pub['title'] : strip_tags( $pub['formatted_apa'] ?? '' );
                            $scholar_search_url = 'https://scholar.google.com/scholar?q=' . rawurlencode( $raw_title );
                            $doi_url            = ! empty( $pub['doi'] ) ? 'https://doi.org/' . rawurlencode( trim( $pub['doi'] ) ) : '';
                            $direct_url         = ! empty( $pub['url'] ) ? esc_url( $pub['url'] ) : '';
                            ?>
                            <li class="sp-pub-list-item" data-pub-index="<?php echo esc_attr( $pub_idx ); ?>">
                                <div class="sp-pub-content">
                                    <div class="sp-pub-citation-text">
                                        <?php echo wp_kses_post( $pub['formatted_apa'] ?? $pub['title'] ); ?>
                                    </div>
                                    <div class="sp-pub-links-bar">
                                        <a href="<?php echo esc_url( $scholar_search_url ); ?>" target="_blank" rel="noopener noreferrer" class="sp-pub-scholar-btn" title="<?php esc_attr_e( 'Search and view this publication on Google Scholar', 'staff-profiles-theme' ); ?>">
                                            <i class="dashicons dashicons-search"></i> <?php esc_html_e( 'Google Scholar', 'staff-profiles-theme' ); ?> &nearr;
                                        </a>
                                        <?php if ( ! empty( $doi_url ) ) : ?>
                                            <a href="<?php echo esc_url( $doi_url ); ?>" target="_blank" rel="noopener noreferrer" class="sp-pub-doi-btn" title="<?php esc_attr_e( 'Open Digital Object Identifier (DOI)', 'staff-profiles-theme' ); ?>">
                                                <i class="dashicons dashicons-admin-links"></i> DOI &nearr;
                                            </a>
                                        <?php elseif ( ! empty( $direct_url ) ) : ?>
                                            <a href="<?php echo esc_url( $direct_url ); ?>" target="_blank" rel="noopener noreferrer" class="sp-pub-doi-btn" title="<?php esc_attr_e( 'View Publication URL', 'staff-profiles-theme' ); ?>">
                                                <i class="dashicons dashicons-external"></i> <?php esc_html_e( 'View Article', 'staff-profiles-theme' ); ?> &nearr;
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ol>

                    <div class="sp-pubs-pagination-wrap" id="spPubsPaginationWrap" style="<?php echo count( $publications ) <= 10 ? 'display:none;' : ''; ?>">
                        <div class="sp-pubs-count-summary" id="spPubsCountSummary">
                            <?php printf( esc_html__( 'Showing %1$d–%2$d of %3$d publications', 'staff-profiles-theme' ), 1, min( 10, count( $publications ) ), count( $publications ) ); ?>
                        </div>
                        <nav class="sp-pubs-pagination-nav" aria-label="<?php esc_attr_e( 'Publications pagination', 'staff-profiles-theme' ); ?>">
                            <button type="button" class="sp-pub-page-btn" id="spPubPrevBtn" disabled aria-label="<?php esc_attr_e( 'Previous page', 'staff-profiles-theme' ); ?>">&lsaquo; <?php esc_html_e( 'Prev', 'staff-profiles-theme' ); ?></button>
                            <div class="sp-pub-page-numbers" id="spPubPageNumbers"></div>
                            <button type="button" class="sp-pub-page-btn" id="spPubNextBtn" aria-label="<?php esc_attr_e( 'Next page', 'staff-profiles-theme' ); ?>"><?php esc_html_e( 'Next', 'staff-profiles-theme' ); ?> &rsaquo;</button>
                        </nav>
                    </div>
                <?php else : ?>
                    <div class="sp-not-provided-box">
                        <span class="dashicons dashicons-info"></span>
                        <p><?php esc_html_e( 'Not Provided', 'staff-profiles-theme' ); ?></p>
                    </div>
                <?php endif; ?>

                <div class="sp-tab-step-footer">
                    <button type="button" class="sp-tab-step-btn sp-tab-step-prev" data-target="ptab-pane-research" aria-label="<?php esc_attr_e( 'Previous: Research', 'staff-profiles-theme' ); ?>">
                        <span class="sp-step-arrow">&larr;</span> <span class="sp-step-text"><?php esc_html_e( 'Previous', 'staff-profiles-theme' ); ?></span><span class="sp-step-sub">: <?php esc_html_e( 'Research', 'staff-profiles-theme' ); ?></span>
                    </button>
                    <button type="button" class="sp-tab-step-btn sp-tab-step-next" data-target="ptab-pane-classes" aria-label="<?php esc_attr_e( 'Next: Classes', 'staff-profiles-theme' ); ?>">
                        <span class="sp-step-text"><?php esc_html_e( 'Next', 'staff-profiles-theme' ); ?></span><span class="sp-step-sub">: <?php esc_html_e( 'Classes', 'staff-profiles-theme' ); ?></span> <span class="sp-step-arrow">&rarr;</span>
                    </button>
                </div>
            </section>

            <!-- TAB 5: CLASSES -->
            <section id="ptab-pane-classes" class="sp-p-tab-pane" role="tabpanel" aria-labelledby="ptab-btn-classes">
                <h2 class="sp-section-heading"><?php esc_html_e( 'Classes &amp; Teaching Schedule', 'staff-profiles-theme' ); ?></h2>
                <div class="sp-entry-content">
                    <?php if ( ! empty( $classes ) ) : ?>
                        <?php echo wp_kses_post( wpautop( $classes ) ); ?>
                    <?php else : ?>
                        <div class="sp-not-provided-box">
                            <span class="dashicons dashicons-info"></span>
                            <p><?php esc_html_e( 'Not Provided', 'staff-profiles-theme' ); ?></p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="sp-tab-step-footer">
                    <button type="button" class="sp-tab-step-btn sp-tab-step-prev" data-target="ptab-pane-publications" aria-label="<?php esc_attr_e( 'Previous: Publications', 'staff-profiles-theme' ); ?>">
                        <span class="sp-step-arrow">&larr;</span> <span class="sp-step-text"><?php esc_html_e( 'Previous', 'staff-profiles-theme' ); ?></span><span class="sp-step-sub">: <?php esc_html_e( 'Publications', 'staff-profiles-theme' ); ?></span>
                    </button>
                    <button type="button" class="sp-tab-step-btn sp-tab-step-next" data-target="ptab-pane-links" aria-label="<?php esc_attr_e( 'Next: Links', 'staff-profiles-theme' ); ?>">
                        <span class="sp-step-text"><?php esc_html_e( 'Next', 'staff-profiles-theme' ); ?></span><span class="sp-step-sub">: <?php esc_html_e( 'Links', 'staff-profiles-theme' ); ?></span> <span class="sp-step-arrow">&rarr;</span>
                    </button>
                </div>
            </section>

            <!-- TAB 6: OTHER RELEVANT LINKS -->
            <section id="ptab-pane-links" class="sp-p-tab-pane" role="tabpanel" aria-labelledby="ptab-btn-links">
                <h2 class="sp-section-heading"><?php esc_html_e( 'Other Relevant Links', 'staff-profiles-theme' ); ?></h2>
                <?php
                $valid_links = array();
                if ( is_array( $links ) ) {
                    foreach ( $links as $lnk ) {
                        if ( ! empty( $lnk['url'] ) ) {
                            $valid_links[] = $lnk;
                        }
                    }
                }
                ?>
                <?php if ( ! empty( $valid_links ) ) : ?>
                    <div class="sp-links-grid">
                        <?php foreach ( $valid_links as $lnk ) : ?>
                            <a href="<?php echo esc_url( $lnk['url'] ); ?>" target="_blank" rel="noopener noreferrer" class="sp-ext-link-card">
                                <span class="dashicons dashicons-admin-links"></span>
                                <div>
                                    <span class="sp-link-title"><?php echo esc_html( $lnk['label'] ?: $lnk['url'] ); ?> &nearr;</span>
                                    <span class="sp-link-url"><?php echo esc_html( $lnk['url'] ); ?></span>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else : ?>
                    <div class="sp-not-provided-box">
                        <span class="dashicons dashicons-info"></span>
                        <p><?php esc_html_e( 'Not Provided', 'staff-profiles-theme' ); ?></p>
                    </div>
                <?php endif; ?>

                <div class="sp-tab-step-footer">
                    <button type="button" class="sp-tab-step-btn sp-tab-step-prev" data-target="ptab-pane-classes" aria-label="<?php esc_attr_e( 'Previous: Classes', 'staff-profiles-theme' ); ?>">
                        <span class="sp-step-arrow">&larr;</span> <span class="sp-step-text"><?php esc_html_e( 'Previous', 'staff-profiles-theme' ); ?></span><span class="sp-step-sub">: <?php esc_html_e( 'Classes', 'staff-profiles-theme' ); ?></span>
                    </button>
                    <button type="button" class="sp-tab-step-btn sp-tab-step-next" data-target="ptab-pane-contacts" aria-label="<?php esc_attr_e( 'Next: Contacts', 'staff-profiles-theme' ); ?>">
                        <span class="sp-step-text"><?php esc_html_e( 'Next', 'staff-profiles-theme' ); ?></span><span class="sp-step-sub">: <?php esc_html_e( 'Contacts', 'staff-profiles-theme' ); ?></span> <span class="sp-step-arrow">&rarr;</span>
                    </button>
                </div>
            </section>

            <!-- TAB 7: CONTACTS -->
            <section id="ptab-pane-contacts" class="sp-p-tab-pane" role="tabpanel" aria-labelledby="ptab-btn-contacts">
                <h2 class="sp-section-heading"><?php esc_html_e( 'Contact Information', 'staff-profiles-theme' ); ?></h2>
                <div class="sp-entry-content">
                    <?php if ( ! empty( $contacts ) ) : ?>
                        <div class="sp-public-contacts-content">
                            <?php echo wp_kses_post( wpautop( $contacts ) ); ?>
                        </div>
                    <?php else : ?>
                        <div class="sp-not-provided-box">
                            <span class="dashicons dashicons-info"></span>
                            <p><?php esc_html_e( 'Not Provided', 'staff-profiles-theme' ); ?></p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="sp-tab-step-footer">
                    <button type="button" class="sp-tab-step-btn sp-tab-step-prev" data-target="ptab-pane-links" aria-label="<?php esc_attr_e( 'Previous: Links', 'staff-profiles-theme' ); ?>">
                        <span class="sp-step-arrow">&larr;</span> <span class="sp-step-text"><?php esc_html_e( 'Previous', 'staff-profiles-theme' ); ?></span><span class="sp-step-sub">: <?php esc_html_e( 'Links', 'staff-profiles-theme' ); ?></span>
                    </button>
                    <span></span>
                </div>
            </section>

        </main>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var tabButtons    = document.querySelectorAll('.sp-p-tab-btn');
        var tabPanes      = document.querySelectorAll('.sp-p-tab-pane');
        var mobileSelect  = document.getElementById('spMobileTabSelect');
        var stepButtons   = document.querySelectorAll('.sp-tab-step-btn');
        var tabsBar       = document.getElementById('spProfileTabsBar');
        var profilePostId = '<?php echo (int) $post_id; ?>';

        var tabMap = {
            'bio': 'ptab-pane-bio',
            'qualification': 'ptab-pane-qualification',
            'qualifications': 'ptab-pane-qualification',
            'research': 'ptab-pane-research',
            'publications': 'ptab-pane-publications',
            'classes': 'ptab-pane-classes',
            'links': 'ptab-pane-links',
            'contacts': 'ptab-pane-contacts'
        };

        var paneToSlug = {
            'ptab-pane-bio': 'bio',
            'ptab-pane-qualification': 'qualification',
            'ptab-pane-research': 'research',
            'ptab-pane-publications': 'publications',
            'ptab-pane-classes': 'classes',
            'ptab-pane-links': 'links',
            'ptab-pane-contacts': 'contacts'
        };

        function activateTab(targetId, shouldScroll, updateHistory) {
            if (!targetId || !document.getElementById(targetId)) return;

            tabButtons.forEach(function (btn) {
                var controls = btn.getAttribute('aria-controls');
                if (controls === targetId) {
                    btn.classList.add('active');
                    btn.setAttribute('aria-selected', 'true');
                    btn.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
                } else {
                    btn.classList.remove('active');
                    btn.setAttribute('aria-selected', 'false');
                }
            });

            tabPanes.forEach(function (pane) {
                pane.classList.toggle('active', pane.id === targetId);
            });

            if (mobileSelect && mobileSelect.value !== targetId) {
                mobileSelect.value = targetId;
            }

            try {
                sessionStorage.setItem('sp_active_tab_' + profilePostId, targetId);
            } catch (e) {}

            var slug = paneToSlug[targetId] || targetId;
            if (updateHistory !== false && window.location.hash !== '#' + slug) {
                if (window.history && window.history.replaceState) {
                    window.history.replaceState(null, null, '#' + slug);
                } else {
                    window.location.hash = slug;
                }
            }

            if (shouldScroll && tabsBar) {
                var rect = tabsBar.getBoundingClientRect();
                if (rect.top < 0 || rect.top > 150) {
                    tabsBar.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            }
        }

        tabButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                activateTab(this.getAttribute('aria-controls'), false, true);
            });
        });

        if (mobileSelect) {
            mobileSelect.addEventListener('change', function () {
                activateTab(this.value, true, true);
            });
        }

        stepButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var targetId = this.getAttribute('data-target');
                if (targetId) activateTab(targetId, true, true);
            });
        });

        function getInitialTab() {
            var hash = (window.location.hash || '').replace('#', '').toLowerCase();
            if (hash) {
                if (tabMap[hash]) return tabMap[hash];
                if (document.getElementById(hash)) return hash;
                if (document.getElementById('ptab-pane-' + hash)) return 'ptab-pane-' + hash;
            }
            try {
                var saved = sessionStorage.getItem('sp_active_tab_' + profilePostId);
                if (saved && document.getElementById(saved)) return saved;
            } catch (e) {}
            return 'ptab-pane-bio';
        }

        var initialTab = getInitialTab();
        if (initialTab) activateTab(initialTab, false, false);

        window.addEventListener('hashchange', function () {
            var h = (window.location.hash || '').replace('#', '').toLowerCase();
            var target = tabMap[h] || (document.getElementById(h) ? h : null);
            if (target) activateTab(target, false, false);
        });

        // Publications Client-Side Pagination (10 per page)
        var pubItems        = document.querySelectorAll('.sp-pub-list-item');
        var pubsList        = document.getElementById('spPubsList');
        var prevBtn         = document.getElementById('spPubPrevBtn');
        var nextBtn         = document.getElementById('spPubNextBtn');
        var pageNumbersWrap = document.getElementById('spPubPageNumbers');
        var countSummary    = document.getElementById('spPubsCountSummary');

        if (pubItems.length > 0) {
            var itemsPerPage = 10;
            var totalItems   = pubItems.length;
            var totalPages   = Math.ceil(totalItems / itemsPerPage);
            var currentPage  = 1;

            function goToPage(page, scrollUp) {
                if (page < 1) page = 1;
                if (page > totalPages) page = totalPages;
                currentPage = page;

                var startIndex = (currentPage - 1) * itemsPerPage;
                var endIndex   = Math.min(startIndex + itemsPerPage, totalItems);

                pubItems.forEach(function (item, idx) {
                    item.style.display = (idx >= startIndex && idx < endIndex) ? 'list-item' : 'none';
                });

                if (pubsList) pubsList.setAttribute('start', startIndex + 1);
                if (countSummary) countSummary.textContent = 'Showing ' + (startIndex + 1) + '–' + endIndex + ' of ' + totalItems + ' publications';
                if (prevBtn) prevBtn.disabled = (currentPage === 1);
                if (nextBtn) nextBtn.disabled = (currentPage === totalPages);

                renderPageNumbers();

                if (scrollUp) {
                    var pubPane = document.getElementById('ptab-pane-publications');
                    if (pubPane) pubPane.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            }

            function renderPageNumbers() {
                if (!pageNumbersWrap) return;
                pageNumbersWrap.innerHTML = '';

                var startPage = Math.max(1, currentPage - 2);
                var endPage   = Math.min(totalPages, startPage + 4);
                if (endPage - startPage < 4) startPage = Math.max(1, endPage - 4);

                if (startPage > 1) {
                    var firstBtn = document.createElement('button');
                    firstBtn.type = 'button';
                    firstBtn.className = 'sp-pub-num-btn';
                    firstBtn.textContent = '1';
                    firstBtn.addEventListener('click', function () { goToPage(1, true); });
                    pageNumbersWrap.appendChild(firstBtn);

                    if (startPage > 2) {
                        var ellipsis = document.createElement('span');
                        ellipsis.className = 'sp-pub-page-ellipsis';
                        ellipsis.textContent = '…';
                        pageNumbersWrap.appendChild(ellipsis);
                    }
                }

                for (var p = startPage; p <= endPage; p++) {
                    (function (pageNum) {
                        var numBtn = document.createElement('button');
                        numBtn.type = 'button';
                        numBtn.className = 'sp-pub-num-btn' + (pageNum === currentPage ? ' active' : '');
                        numBtn.textContent = pageNum;
                        if (pageNum === currentPage) numBtn.setAttribute('aria-current', 'page');
                        numBtn.addEventListener('click', function () { goToPage(pageNum, true); });
                        pageNumbersWrap.appendChild(numBtn);
                    })(p);
                }

                if (endPage < totalPages) {
                    if (endPage < totalPages - 1) {
                        var ellipsis2 = document.createElement('span');
                        ellipsis2.className = 'sp-pub-page-ellipsis';
                        ellipsis2.textContent = '…';
                        pageNumbersWrap.appendChild(ellipsis2);
                    }

                    var lastBtn = document.createElement('button');
                    lastBtn.type = 'button';
                    lastBtn.className = 'sp-pub-num-btn';
                    lastBtn.textContent = totalPages;
                    lastBtn.addEventListener('click', function () { goToPage(totalPages, true); });
                    pageNumbersWrap.appendChild(lastBtn);
                }
            }

            if (prevBtn) prevBtn.addEventListener('click', function () { goToPage(currentPage - 1, true); });
            if (nextBtn) nextBtn.addEventListener('click', function () { goToPage(currentPage + 1, true); });

            goToPage(1, false);
        }
    });
    </script>

<?php
endwhile;

get_footer();
