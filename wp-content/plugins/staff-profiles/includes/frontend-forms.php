<?php
/**
 * Frontend Form Renderers (Step 1 Registration & Step 2 Tabbed Editor)
 *
 * @package Staff_Profiles
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Render Rich Textarea with instant Formatting Toolbar & TinyMCE 5 Integration.
 */
function sp_render_rich_editor( $name, $value = '', $placeholder = '', $rows = 10 ) {
    ob_start();
    ?>
    <div class="sp-editor-wrap" id="wrap_<?php echo esc_attr( $name ); ?>">
        <div class="sp-editor-toolbar" data-target="<?php echo esc_attr( $name ); ?>">
            <div class="sp-tool-group">
                <button type="button" class="sp-tool-btn" data-action="bold" title="<?php esc_attr_e( 'Bold (Ctrl+B)', 'staff-profiles' ); ?>"><strong>B</strong></button>
                <button type="button" class="sp-tool-btn" data-action="italic" title="<?php esc_attr_e( 'Italic (Ctrl+I)', 'staff-profiles' ); ?>"><em>I</em></button>
                <button type="button" class="sp-tool-btn" data-action="underline" title="<?php esc_attr_e( 'Underline (Ctrl+U)', 'staff-profiles' ); ?>"><u>U</u></button>
            </div>
            <div class="sp-tool-group">
                <button type="button" class="sp-tool-btn" data-action="h3" title="<?php esc_attr_e( 'Heading 3', 'staff-profiles' ); ?>">H3</button>
                <button type="button" class="sp-tool-btn" data-action="h4" title="<?php esc_attr_e( 'Heading 4', 'staff-profiles' ); ?>">H4</button>
                <button type="button" class="sp-tool-btn" data-action="p" title="<?php esc_attr_e( 'Paragraph', 'staff-profiles' ); ?>">&para; Para</button>
            </div>
            <div class="sp-tool-group">
                <button type="button" class="sp-tool-btn" data-action="ul" title="<?php esc_attr_e( 'Bulleted List', 'staff-profiles' ); ?>">&bull; List</button>
                <button type="button" class="sp-tool-btn" data-action="ol" title="<?php esc_attr_e( 'Numbered List', 'staff-profiles' ); ?>">1. List</button>
                <button type="button" class="sp-tool-btn" data-action="link" title="<?php esc_attr_e( 'Insert Web Link', 'staff-profiles' ); ?>">&#128279; Link</button>
            </div>
            <div class="sp-tool-group">
                <button type="button" class="sp-tool-btn sp-tool-btn-table" data-action="table" title="<?php esc_attr_e( 'Insert Table (Rows & Columns)', 'staff-profiles' ); ?>">
                    <span class="dashicons dashicons-editor-table" style="vertical-align:middle; font-size:16px; width:16px; height:16px;"></span> <?php esc_html_e( 'Table', 'staff-profiles' ); ?>
                </button>
            </div>
            <div class="sp-tool-group sp-tool-group-right">
                <button type="button" class="sp-tool-btn sp-tool-btn-preview" data-action="preview" title="<?php esc_attr_e( 'Toggle Visual Preview', 'staff-profiles' ); ?>">
                    <span class="dashicons dashicons-visibility" style="vertical-align:middle; font-size:16px; width:16px; height:16px;"></span> <span class="sp-preview-text"><?php esc_html_e( 'Live Preview', 'staff-profiles' ); ?></span>
                </button>
            </div>
        </div>
        <textarea id="<?php echo esc_attr( $name ); ?>" name="<?php echo esc_attr( $name ); ?>" rows="<?php echo intval( $rows ); ?>" class="sp-rich-textarea sp-wysiwyg-editor" placeholder="<?php echo esc_attr( $placeholder ); ?>"><?php echo esc_textarea( $value ); ?></textarea>
        <div id="preview_<?php echo esc_attr( $name ); ?>" class="sp-editor-live-preview sp-entry-content" style="display:none;"></div>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Render Step 1: Profile Creation Form (Basic Info & Mandatory Photo).
 */
function sp_render_step1_creation_form() {
    $inst_name = sp_get_institution_setting( 'institution_name', 'Staff Profiles Website' );

    if ( ! sp_can_register_profile() ) {
        ob_start();
        ?>
        <div class="sp-page-card" style="text-align: center; padding: 50px 20px; max-width: 650px; margin: 30px auto;">
            <span class="dashicons dashicons-lock" style="font-size: 52px; width: 52px; height: 52px; color: var(--sp-accent, #980000); margin-bottom: 16px;"></span>
            <h2 style="color: var(--sp-primary, #006400); margin: 0 0 12px;"><?php esc_html_e( 'Access Restricted', 'staff-profiles' ); ?></h2>
            <p style="color: #64748b; font-size: 15px; margin-bottom: 24px;">
                <?php printf( esc_html__( 'Profile registration is only available to authorized %s staff members and administrators.', 'staff-profiles' ), esc_html( $inst_name ) ); ?>
            </p>
            <a href="<?php echo esc_url( home_url( '/login/' ) ); ?>" class="sp-btn sp-btn-red">
                <?php esc_html_e( 'Sign In to Register Profile', 'staff-profiles' ); ?> &rarr;
            </a>
        </div>
        <?php
        return ob_get_clean();
    }

    $is_admin = current_user_can( 'manage_options' );

    // Require Institution Setup (accepted email format) before registering profiles
    if ( ! sp_is_setup_complete() ) {
        ob_start();
        ?>
        <div class="sp-page-card" style="text-align: center; padding: 50px 24px; max-width: 680px; margin: 30px auto;">
            <span class="dashicons dashicons-admin-settings" style="font-size: 52px; width: 52px; height: 52px; color: var(--sp-accent, #980000); margin-bottom: 16px;"></span>
            <h2 style="color: var(--sp-primary, #006400); margin: 0 0 12px;"><?php esc_html_e( 'Institution Email Format Not Configured Yet', 'staff-profiles' ); ?></h2>
            <p style="color: #475569; font-size: 15px; line-height: 1.6; margin-bottom: 24px;">
                <?php esc_html_e( 'Before registering staff profiles, an administrator needs to configure the accepted institutional email domain (for example, @school.ac.ke) in Institution Setup.', 'staff-profiles' ); ?>
            </p>
            <?php if ( $is_admin ) : ?>
                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=staff_profile&page=sp-institution-setup' ) ); ?>" class="sp-btn sp-btn-red">
                    <i class="dashicons dashicons-admin-settings"></i> <?php esc_html_e( 'Open Institution Setup', 'staff-profiles' ); ?> &rarr;
                </a>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    $settings        = sp_get_institution_settings();
    $allowed_domains = sp_get_allowed_email_domains();
    $primary_domain  = sp_get_primary_email_domain();
    $default_address = sp_get_institution_setting( 'default_address', 'P.O. Box 1234, City, Country' );
    $email_label     = ! empty( $settings['allow_any_email_domain'] )
        ? __( 'Institutional Email Address', 'staff-profiles' )
        : sprintf( __( 'Institutional Email Address (%s)', 'staff-profiles' ), implode( ', ', $allowed_domains ) );

    $notice = get_transient( 'sp_step1_notice' );
    if ( $notice ) {
        delete_transient( 'sp_step1_notice' );
    }

    ob_start();
    ?>
    <div class="sp-step-flow-wrap">
        <!-- 2-Step Progress Indicator -->
        <div class="sp-step-indicator-bar">
            <div class="sp-step-item active">
                <span class="sp-step-circle">1</span>
                <span class="sp-step-label"><?php esc_html_e( 'Step 1: Basic Details &amp; Photo', 'staff-profiles' ); ?></span>
            </div>
            <div class="sp-step-line"></div>
            <div class="sp-step-item">
                <span class="sp-step-circle">2</span>
                <span class="sp-step-label"><?php esc_html_e( 'Step 2: Profile Content &amp; Tabs', 'staff-profiles' ); ?></span>
            </div>
        </div>

        <div class="sp-page-card sp-form-card">
            <div class="sp-form-header">
                <h2 class="sp-form-title"><?php esc_html_e( 'Register New Staff Profile', 'staff-profiles' ); ?></h2>
                <p class="sp-form-desc">
                    <?php esc_html_e( 'Step 1 of 2: Enter primary professional details and upload a mandatory headshot photo. Once saved, the profile is created and you will proceed to Step 2 to configure Bio, Qualifications, Publications (.bib), Classes, and Links.', 'staff-profiles' ); ?>
                </p>
            </div>

            <?php if ( ! empty( $notice ) && is_array( $notice ) ) : ?>
                <div class="sp-alert sp-alert-<?php echo esc_attr( $notice['type'] ); ?>">
                    <span class="dashicons dashicons-warning"></span>
                    <div><?php echo wp_kses_post( $notice['msg'] ); ?></div>
                </div>
            <?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data" class="sp-form-grid" id="spStep1Form">
                <?php wp_nonce_field( 'sp_step1_create_action', 'sp_step1_create_nonce' ); ?>

                <!-- Full Name -->
                <div class="sp-form-group sp-col-full">
                    <label for="staff_full_name">
                        <?php esc_html_e( 'Full Name (with Title)', 'staff-profiles' ); ?> <span class="sp-req">*</span>
                    </label>
                    <input type="text" id="staff_full_name" name="staff_full_name" required placeholder="<?php esc_attr_e( 'e.g. Dr. John Doe / Prof. Jane Doe', 'staff-profiles' ); ?>" value="<?php echo esc_attr( wp_unslash( $_POST['staff_full_name'] ?? '' ) ); ?>" class="sp-input" />
                    <span class="sp-field-help"><?php esc_html_e( 'Include official academic or professional honorific title.', 'staff-profiles' ); ?></span>
                </div>

                <!-- Position -->
                <div class="sp-form-group sp-col-full">
                    <label for="staff_position">
                        <?php esc_html_e( 'Position / Academic Title', 'staff-profiles' ); ?> <span class="sp-req">*</span>
                    </label>
                    <input type="text" id="staff_position" name="staff_position" required placeholder="<?php esc_attr_e( 'e.g. Assistant Lecturer / Senior Lecturer / Associate Professor / Professor / IT Officer', 'staff-profiles' ); ?>" value="<?php echo esc_attr( wp_unslash( $_POST['staff_position'] ?? '' ) ); ?>" class="sp-input" />
                    <span class="sp-field-help"><?php esc_html_e( 'Appears as the highlighted badge under the name on the profile banner and directory cards.', 'staff-profiles' ); ?></span>
                </div>

                <!-- MANDATORY Profile Picture -->
                <div class="sp-form-group sp-col-full">
                    <label for="staff_picture">
                        <?php esc_html_e( 'Profile Picture / Headshot Photo', 'staff-profiles' ); ?> <span class="sp-req">*</span> <strong style="color:var(--sp-accent, #980000);">(MANDATORY)</strong>
                    </label>
                    <div class="sp-photo-upload-container">
                        <div class="sp-photo-preview-box" id="photoPreviewWrap">
                            <span class="dashicons dashicons-format-image" id="photoPlaceholderIcon"></span>
                            <img id="photoPreviewImg" src="" alt="Preview" style="display:none;" />
                        </div>
                        <div class="sp-photo-input-col">
                            <input type="file" id="staff_picture" name="staff_picture" accept="image/jpeg,image/png,image/webp" required class="sp-file-input" onchange="spPreviewPhoto(this);" />
                            <p class="sp-field-help" style="margin-top:6px;">
                                <?php esc_html_e( 'Upload a clear, centered portrait photograph (JPG, PNG, or WebP, max 5MB). Profile photos are automatically centered and cropped to 180x180 square.', 'staff-profiles' ); ?>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Institutional Email -->
                <div class="sp-form-group sp-col-half">
                    <label for="staff_email">
                        <?php echo esc_html( $email_label ); ?> <span class="sp-req">*</span>
                    </label>
                    <input type="email" id="staff_email" name="staff_email" required placeholder="<?php echo esc_attr( 'e.g. john.doe' . $primary_domain ); ?>" value="<?php echo esc_attr( wp_unslash( $_POST['staff_email'] ?? '' ) ); ?>" class="sp-input" />
                    <span class="sp-field-help"><?php esc_html_e( 'Official institutional email. The profile URL slug is generated from this prefix (e.g. /john.doe/).', 'staff-profiles' ); ?></span>
                </div>

                <!-- School / Department -->
                <div class="sp-form-group sp-col-half">
                    <label for="staff_department">
                        <?php esc_html_e( 'School / Faculty &amp; Department', 'staff-profiles' ); ?>
                    </label>
                    <input type="text" id="staff_department" name="staff_department" placeholder="<?php esc_attr_e( 'e.g. Faculty of Science, Department of Computer Science', 'staff-profiles' ); ?>" value="<?php echo esc_attr( wp_unslash( $_POST['staff_department'] ?? '' ) ); ?>" class="sp-input" />
                </div>

                <!-- Mailing / Campus Address -->
                <div class="sp-form-group sp-col-half">
                    <label for="staff_address">
                        <?php esc_html_e( 'Physical / Mailing Address', 'staff-profiles' ); ?>
                    </label>
                    <input type="text" id="staff_address" name="staff_address" value="<?php echo esc_attr( wp_unslash( $_POST['staff_address'] ?? $default_address ) ); ?>" class="sp-input" />
                    <span class="sp-field-help"><?php esc_html_e( 'Default institution address. Displays in the profile header banner and directory card.', 'staff-profiles' ); ?></span>
                </div>

                <!-- Phone / Extension -->
                <div class="sp-form-group sp-col-half">
                    <label for="staff_phone">
                        <?php esc_html_e( 'Telephone / Office Extension', 'staff-profiles' ); ?>
                    </label>
                    <input type="text" id="staff_phone" name="staff_phone" placeholder="<?php esc_attr_e( 'e.g. +1 234 567 8900 / Ext. 1234', 'staff-profiles' ); ?>" value="<?php echo esc_attr( wp_unslash( $_POST['staff_phone'] ?? '' ) ); ?>" class="sp-input" />
                </div>

                <?php if ( $is_admin ) : ?>
                    <!-- Admin Options: Create User Account -->
                    <div class="sp-form-group sp-col-full sp-admin-user-box" style="background:#f1f5f9; padding:18px; border-radius:6px; border-left:4px solid var(--sp-primary, #006400); margin-top:10px;">
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-weight:700; color:var(--sp-primary, #006400);">
                            <input type="checkbox" name="create_user_account" id="create_user_account" value="1" onchange="document.getElementById('pwdWrap').style.display = this.checked ? 'block' : 'none';" />
                            <?php esc_html_e( 'Create WordPress Login Account for this Staff Member', 'staff-profiles' ); ?>
                        </label>
                        <p class="sp-field-help" style="margin:4px 0 0 24px;">
                            <?php esc_html_e( 'Generates a staff login account mapped to their institutional email address.', 'staff-profiles' ); ?>
                        </p>
                        <div id="pwdWrap" style="display:none; margin-top:14px; margin-left:24px;">
                            <div style="margin-bottom:12px;">
                                <label for="staff_user_role" style="font-size:13px; font-weight:600;"><?php esc_html_e( 'Account Role & Rights:', 'staff-profiles' ); ?></label>
                                <select name="staff_user_role" id="staff_user_role" class="sp-input" style="max-width:360px; margin-top:4px;">
                                    <option value="profile_editor" selected><?php esc_html_e( 'Profile Editor (Staff Owner — Can edit own profile only)', 'staff-profiles' ); ?></option>
                                    <option value="profile_creator"><?php esc_html_e( 'Profile Creator (Manager — Can create & edit all profiles)', 'staff-profiles' ); ?></option>
                                </select>
                            </div>
                            <div>
                                <label for="custom_password" style="font-size:13px; font-weight:600;"><?php esc_html_e( 'Password (leave empty to autogenerate):', 'staff-profiles' ); ?></label>
                                <input type="text" name="custom_password" id="custom_password" placeholder="<?php esc_attr_e( 'Optional custom password...', 'staff-profiles' ); ?>" class="sp-input" style="max-width:360px; margin-top:4px;" />
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="sp-form-submit-wrap sp-col-full" style="margin-top:20px;">
                    <button type="submit" class="sp-btn sp-btn-red" style="padding: 14px 32px; font-size: 16px;">
                        <i class="dashicons dashicons-arrow-right-alt"></i> <?php esc_html_e( 'Save Basic Details &amp; Proceed to Step 2', 'staff-profiles' ); ?> &rarr;
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function spPreviewPhoto(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                var preview = document.getElementById('photoPreviewImg');
                var icon = document.getElementById('photoPlaceholderIcon');
                if (preview && icon) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                    icon.style.display = 'none';
                }
            };
            reader.readAsDataURL(input.files[0]);
        }
    }
    </script>
    <?php
    return ob_get_clean();
}

/**
 * Render Step 2: Tabbed Editor (Bio, Qualifications, Research, Publications (.bib), Classes, Links, Contacts, Basic).
 */
function sp_render_step2_tabbed_editor() {
    if ( ! is_user_logged_in() ) {
        ob_start();
        ?>
        <div class="sp-page-card" style="text-align: center; padding: 50px 20px; max-width: 650px; margin: 30px auto;">
            <span class="dashicons dashicons-lock" style="font-size: 52px; width: 52px; height: 52px; color: var(--sp-accent, #980000); margin-bottom: 16px;"></span>
            <h2 style="color: var(--sp-primary, #006400); margin: 0 0 12px;"><?php esc_html_e( 'Sign In Required', 'staff-profiles' ); ?></h2>
            <p style="color: #64748b; font-size: 15px; margin-bottom: 24px;">
                <?php esc_html_e( 'Please sign in to access your profile editing portal.', 'staff-profiles' ); ?>
            </p>
            <a href="<?php echo esc_url( home_url( '/login/' ) ); ?>" class="sp-btn sp-btn-red">
                <?php esc_html_e( 'Sign In to Portal', 'staff-profiles' ); ?> &rarr;
            </a>
        </div>
        <?php
        return ob_get_clean();
    }

    $current_uid     = get_current_user_id();
    $is_admin        = current_user_can( 'manage_options' );
    $can_edit_all    = sp_can_edit_all_profiles( $current_uid );
    $settings        = sp_get_institution_settings();
    $inst_name       = sp_get_institution_setting( 'institution_name', 'Staff Profiles Website' );
    $support_office  = sp_get_institution_setting( 'support_office', 'IT Support Office' );
    $default_address = sp_get_institution_setting( 'default_address', 'P.O. Box 1234, City, Country' );
    $allowed_domains = sp_get_allowed_email_domains();
    $primary_domain  = sp_get_primary_email_domain();
    $primary_color   = sanitize_hex_color( $settings['primary_color'] ?? '#006400' ) ?: '#006400';
    $primary_dark    = sp_darken_hex_color( $primary_color, 22 );
    $accent_color    = sanitize_hex_color( $settings['accent_color'] ?? '#980000' ) ?: '#980000';

    // Resolve Profile Post ID
    $post_id = 0;
    if ( isset( $_GET['profile_id'] ) ) {
        $post_id = intval( $_GET['profile_id'] );
    }

    if ( ! $post_id ) {
        $user_posts = get_posts( array(
            'post_type'   => 'staff_profile',
            'post_status' => 'publish',
            'author'      => $current_uid,
            'numberposts' => 1,
        ) );
        if ( ! empty( $user_posts ) ) {
            $post_id = $user_posts[0]->ID;
        }
    }

    if ( ! $post_id ) {
        $user_obj = get_userdata( $current_uid );
        if ( $user_obj && ! empty( $user_obj->user_email ) ) {
            $email_posts = get_posts( array(
                'post_type'   => 'staff_profile',
                'post_status' => 'publish',
                'meta_key'    => '_staff_institutional_email',
                'meta_value'  => $user_obj->user_email,
                'numberposts' => 1,
            ) );
            if ( ! empty( $email_posts ) ) {
                $post_id = $email_posts[0]->ID;
                if ( ! $can_edit_all && (int) $email_posts[0]->post_author !== (int) $current_uid && sp_can_edit_all_profiles( (int) $email_posts[0]->post_author ) ) {
                    wp_update_post( array(
                        'ID'          => $post_id,
                        'post_author' => $current_uid,
                    ) );
                }
            }
        }
    }

    if ( ! $post_id && $can_edit_all ) {
        $all_profiles = get_posts( array(
            'post_type'   => 'staff_profile',
            'post_status' => 'publish',
            'numberposts' => 1,
            'orderby'     => 'title',
            'order'       => 'ASC',
        ) );

        if ( ! empty( $all_profiles ) ) {
            $post_id = $all_profiles[0]->ID;
        }
    }

    if ( ! $post_id ) {
        ob_start();
        ?>
        <div class="sp-page-card" style="text-align: center; padding: 50px 20px; max-width: 650px; margin: 30px auto;">
            <span class="dashicons dashicons-id-alt" style="font-size: 52px; width: 52px; height: 52px; color: var(--sp-primary, #006400); margin-bottom: 16px;"></span>
            <h2 style="color: var(--sp-primary, #006400); margin: 0 0 12px;"><?php esc_html_e( 'No Profile Found', 'staff-profiles' ); ?></h2>
            <p style="color: #64748b; font-size: 15px; margin-bottom: 24px;">
                <?php esc_html_e( 'There is no active staff profile record linked to your account yet. Complete Step 1 to create a profile.', 'staff-profiles' ); ?>
            </p>
            <?php if ( sp_can_register_profile() ) : ?>
                <a href="<?php echo esc_url( home_url( '/register-profile/' ) ); ?>" class="sp-btn sp-btn-red">
                    <?php esc_html_e( 'Create Staff Profile (Step 1)', 'staff-profiles' ); ?> &rarr;
                </a>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    $post_obj = get_post( $post_id );
    if ( ! $post_obj ) {
        return '<div class="sp-alert sp-alert-error">' . esc_html__( 'Invalid Profile ID.', 'staff-profiles' ) . '</div>';
    }

    if ( ! sp_can_edit_profile( $post_id, $current_uid ) ) {
        $inst_email = get_post_meta( $post_id, '_staff_institutional_email', true );
        $user_obj   = get_userdata( $current_uid );
        $is_owner   = ( (int) $post_obj->post_author === (int) $current_uid || ( $user_obj && ! empty( $inst_email ) && strtolower( $user_obj->user_email ) === strtolower( $inst_email ) ) );

        $global_disabled  = ( 1 === (int) get_option( 'sp_disable_owner_self_editing_global', 0 ) );
        $profile_disabled = ( 'yes' === get_post_meta( $post_id, '_staff_self_editing_disabled', true ) );

        ob_start();
        if ( $is_owner && ( $global_disabled || $profile_disabled ) ) {
            ?>
            <div class="sp-page-card" style="text-align: center; padding: 50px 24px; max-width: 700px; margin: 30px auto;">
                <span class="dashicons dashicons-lock" style="font-size: 52px; width: 52px; height: 52px; color: var(--sp-accent, #980000); margin-bottom: 16px;"></span>
                <h2 style="color: var(--sp-primary, #006400); margin: 0 0 12px;"><?php esc_html_e( 'Profile Self-Editing is Currently Restricted', 'staff-profiles' ); ?></h2>
                <p style="color: #475569; font-size: 15px; line-height: 1.6; margin-bottom: 20px;">
                    <?php
                    if ( $global_disabled ) {
                        esc_html_e( 'Staff profile self-editing is temporarily disabled institution-wide by the Administration. Your published profile remains live in the staff directory.', 'staff-profiles' );
                    } else {
                        esc_html_e( 'Self-editing for your profile has been restricted by the System Administrator. Your published profile remains live in the staff directory.', 'staff-profiles' );
                    }
                    ?>
                </p>
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 18px; margin-bottom: 24px; text-align: left; font-size: 13.5px; color: #334155; line-height: 1.5;">
                    <strong style="color: var(--sp-primary, #006400);"><i class="dashicons dashicons-info" style="vertical-align: middle;"></i> <?php esc_html_e( 'Need updates made to your profile?', 'staff-profiles' ); ?></strong><br>
                    <?php printf( esc_html__( 'Please contact %s.', 'staff-profiles' ), esc_html( $support_office ) ); ?>
                </div>
                <a href="<?php echo esc_url( get_permalink( $post_id ) ); ?>" class="sp-btn sp-btn-green">
                    <i class="dashicons dashicons-visibility"></i> <?php esc_html_e( 'View Your Public Profile', 'staff-profiles' ); ?> &nearr;
                </a>
            </div>
            <?php
        } else {
            ?>
            <div class="sp-page-card" style="text-align: center; padding: 50px 20px; max-width: 600px; margin: 30px auto;">
                <span class="dashicons dashicons-warning" style="font-size: 48px; width: 48px; height: 48px; color: var(--sp-accent, #980000); margin-bottom: 14px;"></span>
                <h3 style="color: var(--sp-accent, #980000); margin: 0 0 10px;"><?php esc_html_e( 'Unauthorized Access', 'staff-profiles' ); ?></h3>
                <p style="color: #64748b; font-size: 14.5px; margin-bottom: 20px;">
                    <?php esc_html_e( 'You do not have permission to edit this profile.', 'staff-profiles' ); ?>
                </p>
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="sp-btn sp-btn-secondary">
                    <?php esc_html_e( 'Return to Directory', 'staff-profiles' ); ?>
                </a>
            </div>
            <?php
        }
        return ob_get_clean();
    }

    $active_tab = sanitize_key( $_GET['tab'] ?? 'bio' );
    $valid_tabs = array( 'bio', 'qualification', 'research', 'publications', 'classes', 'links', 'contacts', 'basic' );
    if ( ! in_array( $active_tab, $valid_tabs, true ) ) {
        $active_tab = 'bio';
    }

    $staff_title   = get_the_title( $post_id );
    $position      = get_post_meta( $post_id, '_staff_position', true );
    $department    = get_post_meta( $post_id, '_staff_department', true );
    $address       = get_post_meta( $post_id, '_staff_address', true );
    $phone         = get_post_meta( $post_id, '_staff_phone', true );
    $inst_email    = get_post_meta( $post_id, '_staff_institutional_email', true );
    $bio           = get_post_meta( $post_id, '_staff_bio', true );
    $qualification = get_post_meta( $post_id, '_staff_qualifications', true );
    $research      = get_post_meta( $post_id, '_staff_research_interests', true );
    $classes       = get_post_meta( $post_id, '_staff_classes', true );
    $links         = get_post_meta( $post_id, '_staff_relevant_links', true );
    $contacts      = get_post_meta( $post_id, '_staff_public_contacts', true );
    $publications  = sp_get_profile_publications( $post_id );

    if ( is_array( $qualification ) ) {
        $q_lines = array();
        foreach ( $qualification as $q ) {
            $q_lines[] = ( ! empty( $q['year'] ) ? '<strong>' . esc_html( $q['year'] ) . '</strong>: ' : '' ) . esc_html( $q['degree'] ?? '' ) . ( ! empty( $q['institution'] ) ? ' - ' . esc_html( $q['institution'] ) : '' );
        }
        $qualification = implode( "<br>\n", $q_lines );
    }

    $notice = get_transient( 'sp_tab_notice_' . $post_id );
    if ( $notice ) {
        delete_transient( 'sp_tab_notice_' . $post_id );
    }

    $cred_flash = $is_admin ? get_transient( 'sp_admin_cred_flash_' . $post_id . '_' . $current_uid ) : false;
    if ( $cred_flash ) {
        delete_transient( 'sp_admin_cred_flash_' . $post_id . '_' . $current_uid );
    }

    $public_url  = get_permalink( $post_id );
    $email_label = ! empty( $settings['allow_any_email_domain'] )
        ? __( 'Institutional Email', 'staff-profiles' )
        : ( ! empty( $allowed_domains ) ? sprintf( __( 'Institutional Email (%s)', 'staff-profiles' ), implode( ', ', $allowed_domains ) ) : __( 'Institutional Email', 'staff-profiles' ) );

    ob_start();
    ?>
    <div class="sp-editor-portal-wrap">

        <!-- Top Profile Summary Bar -->
        <div class="sp-editor-header-card">
            <div class="sp-editor-profile-summary">
                <div class="sp-editor-headshot-wrap">
                    <?php if ( has_post_thumbnail( $post_id ) ) : ?>
                        <?php echo get_the_post_thumbnail( $post_id, 'sp_staff_headshot', array( 'class' => 'sp-editor-headshot-img' ) ); ?>
                    <?php else : ?>
                        <div class="sp-editor-headshot-placeholder">
                            <span><?php echo esc_html( mb_substr( $staff_title, 0, 1 ) ); ?></span>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="sp-editor-info-wrap">
                    <div class="sp-editor-name-row">
                        <h2 class="sp-editor-name"><?php echo esc_html( $staff_title ); ?></h2>
                        <?php if ( ! empty( $position ) ) : ?>
                            <span class="sp-pill-position"><?php echo esc_html( $position ); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ( ! empty( $department ) ) : ?>
                        <p class="sp-editor-dept"><i class="dashicons dashicons-building"></i> <?php echo esc_html( $department ); ?></p>
                    <?php endif; ?>
                    <p class="sp-editor-addr"><i class="dashicons dashicons-location-alt"></i> <?php echo esc_html( $address ?: $default_address ); ?></p>
                </div>
            </div>

            <div class="sp-editor-header-actions">
                <a href="<?php echo esc_url( $public_url ); ?>" target="_blank" rel="noopener noreferrer" class="sp-btn sp-btn-green">
                    <i class="dashicons dashicons-visibility"></i> <?php esc_html_e( 'View Public Profile', 'staff-profiles' ); ?> &nearr;
                </a>

                <?php if ( $can_edit_all ) : ?>
                    <?php
                    $all_editable_profs = get_posts( array(
                        'post_type'   => 'staff_profile',
                        'post_status' => 'publish',
                        'numberposts' => 500,
                        'orderby'     => 'title',
                        'order'       => 'ASC',
                    ) );
                    if ( count( $all_editable_profs ) > 1 ) :
                        ?>
                        <div class="sp-admin-switch-wrap" style="margin-top:8px;">
                            <select onchange="if(this.value) window.location.href=this.value;" class="sp-select-mini">
                                <option value=""><?php esc_html_e( '-- Switch Profile to Edit --', 'staff-profiles' ); ?></option>
                                <?php foreach ( $all_editable_profs as $p ) : ?>
                                    <option value="<?php echo esc_url( add_query_arg( array( 'profile_id' => $p->ID, 'tab' => $active_tab ), home_url( '/edit-profile/' ) ) ); ?>" <?php selected( $p->ID, $post_id ); ?>>
                                        <?php echo esc_html( $p->post_title ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <?php if ( ! empty( $notice ) && is_array( $notice ) ) : ?>
            <div class="sp-alert sp-alert-<?php echo esc_attr( $notice['type'] ); ?>" style="margin: 20px 0;">
                <span class="dashicons <?php echo 'error' === $notice['type'] ? 'dashicons-warning' : 'dashicons-yes-alt'; ?>"></span>
                <div><?php echo wp_kses_post( $notice['msg'] ); ?></div>
            </div>
        <?php endif; ?>

        <?php if ( ! empty( $cred_flash ) && is_array( $cred_flash ) ) : ?>
            <div class="sp-cred-flash-card" id="spCredFlashCard">
                <div class="sp-cred-flash-header">
                    <span class="dashicons dashicons-id-alt sp-cred-icon"></span>
                    <div>
                        <h3 class="sp-cred-flash-title"><?php esc_html_e( 'Profile Owner Login Credentials Generated', 'staff-profiles' ); ?></h3>
                        <p class="sp-cred-flash-sub">
                            <?php esc_html_e( 'These login details were dispatched to the staff member via email. You can copy them now to share directly if needed.', 'staff-profiles' ); ?>
                        </p>
                    </div>
                </div>
                <div class="sp-cred-grid">
                    <div class="sp-cred-item">
                        <span class="sp-cred-label"><?php esc_html_e( 'Staff Member:', 'staff-profiles' ); ?></span>
                        <strong class="sp-cred-val"><?php echo esc_html( $cred_flash['name'] ); ?></strong>
                    </div>
                    <div class="sp-cred-item">
                        <span class="sp-cred-label"><?php esc_html_e( 'Portal Login URL:', 'staff-profiles' ); ?></span>
                        <code class="sp-cred-code"><?php echo esc_html( $cred_flash['login_url'] ); ?></code>
                    </div>
                    <div class="sp-cred-item">
                        <span class="sp-cred-label"><?php esc_html_e( 'Username / Login ID:', 'staff-profiles' ); ?></span>
                        <code class="sp-cred-code" id="spCredUsername"><?php echo esc_html( $cred_flash['username'] ); ?></code>
                    </div>
                    <div class="sp-cred-item">
                        <span class="sp-cred-label"><?php esc_html_e( 'Institutional Email:', 'staff-profiles' ); ?></span>
                        <code class="sp-cred-code" id="spCredEmail"><?php echo esc_html( $cred_flash['email'] ); ?></code>
                    </div>
                    <div class="sp-cred-item sp-cred-item-full">
                        <span class="sp-cred-label"><?php esc_html_e( 'Generated Password:', 'staff-profiles' ); ?></span>
                        <div class="sp-cred-pw-wrap">
                            <code class="sp-cred-code sp-cred-pw" id="spCredPassword"><?php echo esc_html( $cred_flash['password'] ); ?></code>
                        </div>
                    </div>
                </div>
                <div class="sp-cred-footer">
                    <button type="button" class="sp-btn sp-btn-green" id="spCopyCredsBtn" onclick="spCopyCredentialsToClipboard();">
                        <i class="dashicons dashicons-clipboard"></i> <span id="spCopyBtnLabel"><?php esc_html_e( 'Copy Credentials to Clipboard', 'staff-profiles' ); ?></span>
                    </button>
                    <span class="sp-cred-copied-badge" id="spCopiedSuccessBadge" style="display:none;">
                        <i class="dashicons dashicons-yes-alt"></i> <?php esc_html_e( 'Copied to Clipboard!', 'staff-profiles' ); ?>
                    </span>
                    <span class="sp-cred-note">
                        <i class="dashicons dashicons-info"></i> <?php esc_html_e( 'This box is shown only once for security.', 'staff-profiles' ); ?>
                    </span>
                </div>
            </div>

            <script>
            function spCopyCredentialsToClipboard() {
                var instName = <?php echo wp_json_encode( $inst_name ); ?>;
                var support  = <?php echo wp_json_encode( $support_office ); ?>;
                var name     = <?php echo wp_json_encode( $cred_flash['name'] ); ?>;
                var url      = <?php echo wp_json_encode( $cred_flash['login_url'] ); ?>;
                var username = <?php echo wp_json_encode( $cred_flash['username'] ); ?>;
                var email    = <?php echo wp_json_encode( $cred_flash['email'] ); ?>;
                var pw       = <?php echo wp_json_encode( $cred_flash['password'] ); ?>;

                var text = instName + " - Login Credentials\n" +
                           "--------------------------------------------------\n" +
                           "Staff Member: " + name + "\n" +
                           "Portal URL: " + url + "\n" +
                           "Username: " + username + "\n" +
                           "Email: " + email + "\n" +
                           "Password: " + pw + "\n" +
                           "--------------------------------------------------\n" +
                           "Note: For password assistance, contact " + support + ".";

                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(text).then(function() {
                        showSpCopiedNotice();
                    });
                } else {
                    var ta = document.createElement("textarea");
                    ta.value = text;
                    ta.style.position = "fixed";
                    ta.style.opacity = "0";
                    document.body.appendChild(ta);
                    ta.focus();
                    ta.select();
                    try {
                        document.execCommand('copy');
                        showSpCopiedNotice();
                    } catch (e) {}
                    document.body.removeChild(ta);
                }
            }
            function showSpCopiedNotice() {
                var btn = document.getElementById('spCopyBtnLabel');
                var badge = document.getElementById('spCopiedSuccessBadge');
                if (btn) btn.innerText = 'Copied!';
                if (badge) badge.style.display = 'inline-flex';
                setTimeout(function() {
                    if (btn) btn.innerText = 'Copy Credentials to Clipboard';
                    if (badge) badge.style.display = 'none';
                }, 4000);
            }
            </script>
        <?php endif; ?>

        <!-- Horizontal Charcoal Tabs Menu Bar -->
        <nav class="sp-editor-tabs-bar" aria-label="<?php esc_attr_e( 'Profile Sections', 'staff-profiles' ); ?>">
            <ul class="sp-tabs-nav-list" role="tablist">
                <li role="presentation">
                    <a href="<?php echo esc_url( add_query_arg( array( 'profile_id' => $post_id, 'tab' => 'bio' ), home_url( '/edit-profile/' ) ) ); ?>" class="sp-tab-link <?php echo 'bio' === $active_tab ? 'active' : ''; ?>">
                        <?php esc_html_e( 'BIO', 'staff-profiles' ); ?>
                    </a>
                </li>
                <li role="presentation">
                    <a href="<?php echo esc_url( add_query_arg( array( 'profile_id' => $post_id, 'tab' => 'qualification' ), home_url( '/edit-profile/' ) ) ); ?>" class="sp-tab-link <?php echo 'qualification' === $active_tab ? 'active' : ''; ?>">
                        <?php esc_html_e( 'QUALIFICATION', 'staff-profiles' ); ?>
                    </a>
                </li>
                <li role="presentation">
                    <a href="<?php echo esc_url( add_query_arg( array( 'profile_id' => $post_id, 'tab' => 'research' ), home_url( '/edit-profile/' ) ) ); ?>" class="sp-tab-link <?php echo 'research' === $active_tab ? 'active' : ''; ?>">
                        <?php esc_html_e( 'RESEARCH INTERESTS', 'staff-profiles' ); ?>
                    </a>
                </li>
                <li role="presentation">
                    <a href="<?php echo esc_url( add_query_arg( array( 'profile_id' => $post_id, 'tab' => 'publications' ), home_url( '/edit-profile/' ) ) ); ?>" class="sp-tab-link <?php echo 'publications' === $active_tab ? 'active' : ''; ?>">
                        <?php esc_html_e( 'PUBLICATIONS', 'staff-profiles' ); ?> (<?php echo count( $publications ); ?>)
                    </a>
                </li>
                <li role="presentation">
                    <a href="<?php echo esc_url( add_query_arg( array( 'profile_id' => $post_id, 'tab' => 'classes' ), home_url( '/edit-profile/' ) ) ); ?>" class="sp-tab-link <?php echo 'classes' === $active_tab ? 'active' : ''; ?>">
                        <?php esc_html_e( 'CLASSES', 'staff-profiles' ); ?>
                    </a>
                </li>
                <li role="presentation">
                    <a href="<?php echo esc_url( add_query_arg( array( 'profile_id' => $post_id, 'tab' => 'links' ), home_url( '/edit-profile/' ) ) ); ?>" class="sp-tab-link <?php echo 'links' === $active_tab ? 'active' : ''; ?>">
                        <?php esc_html_e( 'OTHER RELEVANT LINKS', 'staff-profiles' ); ?>
                    </a>
                </li>
                <li role="presentation">
                    <a href="<?php echo esc_url( add_query_arg( array( 'profile_id' => $post_id, 'tab' => 'contacts' ), home_url( '/edit-profile/' ) ) ); ?>" class="sp-tab-link <?php echo 'contacts' === $active_tab ? 'active' : ''; ?>">
                        <?php esc_html_e( 'CONTACTS', 'staff-profiles' ); ?>
                    </a>
                </li>
                <li role="presentation">
                    <a href="<?php echo esc_url( add_query_arg( array( 'profile_id' => $post_id, 'tab' => 'basic' ), home_url( '/edit-profile/' ) ) ); ?>" class="sp-tab-link <?php echo 'basic' === $active_tab ? 'active' : ''; ?>">
                        <?php esc_html_e( 'BASIC DETAILS &amp; PHOTO', 'staff-profiles' ); ?>
                    </a>
                </li>
            </ul>
        </nav>

        <!-- Main Tab Editor Content Area -->
        <div class="sp-editor-pane-card">

            <!-- TAB 1: BIO -->
            <?php if ( 'bio' === $active_tab ) : ?>
                <div class="sp-tab-editor-header">
                    <h3><?php esc_html_e( 'Biography &amp; Background', 'staff-profiles' ); ?></h3>
                    <p class="sp-tab-help-text">
                        <?php esc_html_e( 'Enter your biographical summary, scholarly background, professional journey, or executive summary. If left blank, it will show as "Not Provided" on your public profile.', 'staff-profiles' ); ?>
                    </p>
                </div>

                <form method="POST" action="">
                    <?php wp_nonce_field( 'sp_save_tab_action', 'sp_save_tab_nonce' ); ?>
                    <input type="hidden" name="profile_post_id" value="<?php echo esc_attr( $post_id ); ?>" />
                    <input type="hidden" name="active_tab" value="bio" />

                    <div class="sp-form-group">
                        <?php echo sp_render_rich_editor( 'staff_bio', $bio, __( 'Write your biography here. Use toolbar buttons above to format bold, italics, bullet points, headings...', 'staff-profiles' ), 12 ); ?>
                    </div>

                    <div class="sp-form-submit-wrap">
                        <button type="submit" class="sp-btn sp-btn-red">
                            <i class="dashicons dashicons-saved"></i> <?php esc_html_e( 'Save Biography', 'staff-profiles' ); ?>
                        </button>
                    </div>
                </form>
            <?php endif; ?>

            <!-- TAB 2: QUALIFICATION -->
            <?php if ( 'qualification' === $active_tab ) : ?>
                <div class="sp-tab-editor-header">
                    <h3><?php esc_html_e( 'Academic &amp; Professional Qualifications', 'staff-profiles' ); ?></h3>
                    <p class="sp-tab-help-text">
                        <?php esc_html_e( 'List your degrees, diplomas, postgraduate certificates, academic institutions, and graduation years. If left blank, it will show as "Not Provided" on your public profile.', 'staff-profiles' ); ?>
                    </p>
                </div>

                <form method="POST" action="">
                    <?php wp_nonce_field( 'sp_save_tab_action', 'sp_save_tab_nonce' ); ?>
                    <input type="hidden" name="profile_post_id" value="<?php echo esc_attr( $post_id ); ?>" />
                    <input type="hidden" name="active_tab" value="qualification" />

                    <div class="sp-form-group">
                        <?php echo sp_render_rich_editor( 'staff_qualification', $qualification, __( "e.g. Ph.D. in Computer Science - Example University (2018)\nM.Sc. in Information Systems - Example University (2012)\nB.Sc. in Computer Science - Example University (2008)", 'staff-profiles' ), 12 ); ?>
                    </div>

                    <div class="sp-form-submit-wrap">
                        <button type="submit" class="sp-btn sp-btn-red">
                            <i class="dashicons dashicons-saved"></i> <?php esc_html_e( 'Save Qualifications', 'staff-profiles' ); ?>
                        </button>
                    </div>
                </form>
            <?php endif; ?>

            <!-- TAB 3: RESEARCH INTERESTS -->
            <?php if ( 'research' === $active_tab ) : ?>
                <div class="sp-tab-editor-header">
                    <h3><?php esc_html_e( 'Research Interests &amp; Focus Areas', 'staff-profiles' ); ?></h3>
                    <p class="sp-tab-help-text">
                        <?php esc_html_e( 'Describe your academic research topics, thematic areas, active grants, laboratory investigations, or supervised theses. If left blank, it will show as "Not Provided" on your public profile.', 'staff-profiles' ); ?>
                    </p>
                </div>

                <form method="POST" action="">
                    <?php wp_nonce_field( 'sp_save_tab_action', 'sp_save_tab_nonce' ); ?>
                    <input type="hidden" name="profile_post_id" value="<?php echo esc_attr( $post_id ); ?>" />
                    <input type="hidden" name="active_tab" value="research" />

                    <div class="sp-form-group">
                        <?php echo sp_render_rich_editor( 'staff_research', $research, __( 'Detail your research interests, focus areas, and scholarly specializations...', 'staff-profiles' ), 12 ); ?>
                    </div>

                    <div class="sp-form-submit-wrap">
                        <button type="submit" class="sp-btn sp-btn-red">
                            <i class="dashicons dashicons-saved"></i> <?php esc_html_e( 'Save Research Interests', 'staff-profiles' ); ?>
                        </button>
                    </div>
                </form>
            <?php endif; ?>

            <!-- TAB 4: PUBLICATIONS -->
            <?php if ( 'publications' === $active_tab ) : ?>
                <div class="sp-tab-editor-header">
                    <h3><?php esc_html_e( 'Publications &amp; Scholarly Works', 'staff-profiles' ); ?></h3>
                    <p class="sp-tab-help-text">
                        <?php esc_html_e( 'Upload your .bib (BibTeX) file from Google Scholar, Zotero, Mendeley, or Scopus to automatically parse your publications into APA 7th Edition citations. You can also add or remove publications manually.', 'staff-profiles' ); ?>
                    </p>
                </div>

                <!-- SECTION A: BIBTEX FILE UPLOAD -->
                <div class="sp-pub-upload-box" style="background:#f8fafc; border:2px dashed #cbd5e1; border-radius:8px; padding:25px; margin-bottom:30px;">
                    <div style="display:flex; align-items:flex-start; gap:16px;">
                        <span class="dashicons dashicons-media-document" style="font-size:38px; width:38px; height:38px; color:var(--sp-primary, #006400); margin-top:4px;"></span>
                        <div style="flex:1;">
                            <h4 style="margin:0 0 6px; font-size:17px; color:var(--sp-primary, #006400);"><?php esc_html_e( 'Upload BibTeX (.bib) File', 'staff-profiles' ); ?></h4>
                            <p style="margin:0 0 16px; font-size:13px; color:#64748b;">
                                <?php esc_html_e( 'Re-uploading an updated .bib file will automatically refresh your publications list with the latest entries formatted in APA 7th style.', 'staff-profiles' ); ?>
                            </p>
                            <form method="POST" action="" enctype="multipart/form-data" style="display:flex; flex-wrap:wrap; gap:12px; align-items:center;">
                                <?php wp_nonce_field( 'sp_bibtex_upload_action', 'sp_bibtex_upload_nonce' ); ?>
                                <input type="hidden" name="profile_post_id" value="<?php echo esc_attr( $post_id ); ?>" />
                                <input type="file" name="bibtex_file" accept=".bib,.txt" required class="sp-file-input" style="max-width:320px;" />
                                <button type="submit" class="sp-btn sp-btn-green">
                                    <i class="dashicons dashicons-upload"></i> <?php esc_html_e( 'Upload &amp; Parse .bib File', 'staff-profiles' ); ?>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- SECTION B: ADD MANUAL PUBLICATION -->
                <div class="sp-pub-manual-box" style="background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; padding:22px; margin-bottom:35px;">
                    <h4 style="margin:0 0 14px; font-size:16px; color:var(--sp-text, #1e293b);"><?php esc_html_e( 'Add Publication Manually', 'staff-profiles' ); ?></h4>
                    <form method="POST" action="" class="sp-form-grid">
                        <?php wp_nonce_field( 'sp_add_manual_pub_action', 'sp_add_manual_pub_nonce' ); ?>
                        <input type="hidden" name="profile_post_id" value="<?php echo esc_attr( $post_id ); ?>" />

                        <div class="sp-form-group sp-col-full">
                            <label for="pub_title"><?php esc_html_e( 'Publication Title', 'staff-profiles' ); ?> <span class="sp-req">*</span></label>
                            <input type="text" id="pub_title" name="pub_title" required placeholder="<?php esc_attr_e( 'e.g. Advances in Modern Curriculum Design and Digital Learning', 'staff-profiles' ); ?>" class="sp-input" />
                        </div>

                        <div class="sp-form-group sp-col-half">
                            <label for="pub_authors"><?php esc_html_e( 'Authors', 'staff-profiles' ); ?></label>
                            <input type="text" id="pub_authors" name="pub_authors" placeholder="<?php esc_attr_e( 'e.g. Doe, J. and Smith, J.', 'staff-profiles' ); ?>" class="sp-input" />
                        </div>

                        <div class="sp-form-group sp-col-half">
                            <label for="pub_year"><?php esc_html_e( 'Year', 'staff-profiles' ); ?></label>
                            <input type="text" id="pub_year" name="pub_year" value="<?php echo esc_attr( date( 'Y' ) ); ?>" class="sp-input" />
                        </div>

                        <div class="sp-form-group sp-col-half">
                            <label for="pub_journal"><?php esc_html_e( 'Journal / Book / Conference', 'staff-profiles' ); ?></label>
                            <input type="text" id="pub_journal" name="pub_journal" placeholder="<?php esc_attr_e( 'e.g. Journal of Applied Research &amp; Innovation', 'staff-profiles' ); ?>" class="sp-input" />
                        </div>

                        <div class="sp-form-group sp-col-half">
                            <label for="pub_url"><?php esc_html_e( 'DOI or Article URL', 'staff-profiles' ); ?></label>
                            <input type="url" id="pub_url" name="pub_url" placeholder="<?php esc_attr_e( 'https://doi.org/... or https://...', 'staff-profiles' ); ?>" class="sp-input" />
                        </div>

                        <div class="sp-form-submit-wrap sp-col-full" style="margin-top:10px;">
                            <button type="submit" class="sp-btn sp-btn-red">
                                <i class="dashicons dashicons-plus-alt"></i> <?php esc_html_e( 'Add Publication', 'staff-profiles' ); ?>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- SECTION C: EXISTING PUBLICATIONS LIST -->
                <div class="sp-existing-pubs-wrap">
                    <h4 style="font-size:17px; margin:0 0 16px; display:flex; align-items:center; gap:8px;">
                        <span><?php esc_html_e( 'Current Publications', 'staff-profiles' ); ?></span>
                        <span class="sp-count-badge"><?php echo count( $publications ); ?></span>
                    </h4>

                    <?php if ( ! empty( $publications ) ) : ?>
                        <div class="sp-pubs-table-wrap">
                            <table class="sp-pubs-table">
                                <thead>
                                    <tr>
                                        <th style="width:50px;">#</th>
                                        <th style="width:70px;"><?php esc_html_e( 'Year', 'staff-profiles' ); ?></th>
                                        <th><?php esc_html_e( 'APA Citation', 'staff-profiles' ); ?></th>
                                        <th style="width:90px; text-align:center;"><?php esc_html_e( 'Action', 'staff-profiles' ); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ( $publications as $idx => $p ) : ?>
                                        <tr>
                                            <td><?php echo intval( $idx + 1 ); ?></td>
                                            <td><strong><?php echo esc_html( $p['pub_year'] ?? 'n.d.' ); ?></strong></td>
                                            <td class="sp-apa-cell">
                                                <?php echo wp_kses_post( $p['formatted_apa'] ?? $p['title'] ); ?>
                                            </td>
                                            <td style="text-align:center;">
                                                <a href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'delete_pub' => $idx, 'profile_id' => $post_id ), home_url( '/edit-profile/' ) ), 'sp_delete_pub_action' ) ); ?>" class="sp-del-link" onclick="return confirm('<?php esc_attr_e( 'Are you sure you want to remove this publication?', 'staff-profiles' ); ?>');">
                                                    <i class="dashicons dashicons-trash"></i> <?php esc_html_e( 'Remove', 'staff-profiles' ); ?>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else : ?>
                        <div class="sp-empty-state-card">
                            <span class="dashicons dashicons-book" style="font-size:36px; width:36px; height:36px; color:#94a3b8;"></span>
                            <p style="margin:8px 0 0; color:#64748b;">
                                <?php esc_html_e( 'No publications added yet. Upload a .bib file above or add publications manually.', 'staff-profiles' ); ?>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- TAB 5: CLASSES -->
            <?php if ( 'classes' === $active_tab ) : ?>
                <div class="sp-tab-editor-header">
                    <h3><?php esc_html_e( 'Classes &amp; Teaching Schedule', 'staff-profiles' ); ?></h3>
                    <p class="sp-tab-help-text">
                        <?php esc_html_e( 'List your assigned courses, teaching units, course codes, level (Undergraduate, Postgraduate, Diploma), and consultation schedules. If left blank, it will show as "Not Provided" on your public profile.', 'staff-profiles' ); ?>
                    </p>
                </div>

                <form method="POST" action="">
                    <?php wp_nonce_field( 'sp_save_tab_action', 'sp_save_tab_nonce' ); ?>
                    <input type="hidden" name="profile_post_id" value="<?php echo esc_attr( $post_id ); ?>" />
                    <input type="hidden" name="active_tab" value="classes" />

                    <div class="sp-form-group">
                        <?php echo sp_render_rich_editor( 'staff_classes', $classes, __( "e.g. CSC 101: Introduction to Computing (Undergraduate)\nCSC 502: Research Methods (Postgraduate)\nOffice Hours: Tuesdays & Thursdays 10:00 AM - 1:00 PM", 'staff-profiles' ), 12 ); ?>
                    </div>

                    <div class="sp-form-submit-wrap">
                        <button type="submit" class="sp-btn sp-btn-red">
                            <i class="dashicons dashicons-saved"></i> <?php esc_html_e( 'Save Classes', 'staff-profiles' ); ?>
                        </button>
                    </div>
                </form>
            <?php endif; ?>

            <!-- TAB 6: OTHER RELEVANT LINKS -->
            <?php if ( 'links' === $active_tab ) : ?>
                <div class="sp-tab-editor-header">
                    <h3><?php esc_html_e( 'Other Relevant Links', 'staff-profiles' ); ?></h3>
                    <p class="sp-tab-help-text">
                        <?php esc_html_e( 'Add external professional profile links (such as LinkedIn, Google Scholar, ResearchGate, ORCID, Personal Website). If left blank, it will show as "Not Provided" on your public profile.', 'staff-profiles' ); ?>
                    </p>
                </div>

                <form method="POST" action="">
                    <?php wp_nonce_field( 'sp_save_tab_action', 'sp_save_tab_nonce' ); ?>
                    <input type="hidden" name="profile_post_id" value="<?php echo esc_attr( $post_id ); ?>" />
                    <input type="hidden" name="active_tab" value="links" />

                    <div class="sp-links-repeater-wrap" id="linksRepeater">
                        <?php
                        $clean_links = ( is_array( $links ) && ! empty( $links ) ) ? $links : array();
                        if ( empty( $clean_links ) ) {
                            $clean_links = array( array( 'label' => 'LinkedIn', 'url' => '' ) );
                        }
                        foreach ( $clean_links as $i => $lnk ) :
                            ?>
                            <div class="sp-link-row" style="display:flex; gap:12px; margin-bottom:12px; align-items:center;">
                                <div style="flex:1;">
                                    <input type="text" name="staff_links[<?php echo intval( $i ); ?>][label]" value="<?php echo esc_attr( $lnk['label'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Link Name (e.g. LinkedIn / ResearchGate)', 'staff-profiles' ); ?>" class="sp-input" />
                                </div>
                                <div style="flex:2;">
                                    <input type="url" name="staff_links[<?php echo intval( $i ); ?>][url]" value="<?php echo esc_attr( $lnk['url'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Full URL (e.g. https://www.linkedin.com/in/johndoe)', 'staff-profiles' ); ?>" class="sp-input" />
                                </div>
                                <div>
                                    <button type="button" class="sp-btn sp-btn-secondary" onclick="this.closest('.sp-link-row').remove();" style="padding:10px 14px;">
                                        <i class="dashicons dashicons-trash"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div style="margin: 16px 0 24px;">
                        <button type="button" class="sp-btn sp-btn-secondary" id="addLinkRowBtn">
                            <i class="dashicons dashicons-plus-alt"></i> <?php esc_html_e( 'Add Another Link', 'staff-profiles' ); ?>
                        </button>
                    </div>

                    <div class="sp-form-submit-wrap">
                        <button type="submit" class="sp-btn sp-btn-red">
                            <i class="dashicons dashicons-saved"></i> <?php esc_html_e( 'Save Other Relevant Links', 'staff-profiles' ); ?>
                        </button>
                    </div>
                </form>

                <script>
                document.getElementById('addLinkRowBtn')?.addEventListener('click', function() {
                    var container = document.getElementById('linksRepeater');
                    var idx = container.querySelectorAll('.sp-link-row').length + Date.now();
                    var row = document.createElement('div');
                    row.className = 'sp-link-row';
                    row.style.cssText = 'display:flex; gap:12px; margin-bottom:12px; align-items:center;';
                    row.innerHTML = '<div style="flex:1;"><input type="text" name="staff_links[' + idx + '][label]" placeholder="Link Name (e.g. LinkedIn)" class="sp-input" /></div>' +
                                    '<div style="flex:2;"><input type="url" name="staff_links[' + idx + '][url]" placeholder="https://..." class="sp-input" /></div>' +
                                    '<div><button type="button" class="sp-btn sp-btn-secondary" onclick="this.closest(\'.sp-link-row\').remove();" style="padding:10px 14px;"><i class="dashicons dashicons-trash"></i></button></div>';
                    container.appendChild(row);
                });
                </script>
            <?php endif; ?>

            <!-- TAB 7: CONTACTS -->
            <?php if ( 'contacts' === $active_tab ) : ?>
                <div class="sp-tab-editor-header">
                    <h3><?php esc_html_e( 'Public Contact Information', 'staff-profiles' ); ?></h3>
                    <p class="sp-tab-help-text">
                        <?php esc_html_e( 'Specify only the contact information you are willing to make visible to the public. You can provide public telephone, office room/building, consultation hours, or institutional email. If left blank, it will show as "Not Provided" on your public profile.', 'staff-profiles' ); ?>
                    </p>
                </div>

                <form method="POST" action="">
                    <?php wp_nonce_field( 'sp_save_tab_action', 'sp_save_tab_nonce' ); ?>
                    <input type="hidden" name="profile_post_id" value="<?php echo esc_attr( $post_id ); ?>" />
                    <input type="hidden" name="active_tab" value="contacts" />

                    <div class="sp-form-group">
                        <?php
                        $contact_placeholder = sprintf(
                            "e.g. Office: Main Science Building, 2nd Floor, Room 204\nPublic Email: john.doe%s\nTelephone: +1 234 567 8900\nConsultation Hours: Mon & Wed 2:00 PM - 4:00 PM",
                            $primary_domain
                        );
                        echo sp_render_rich_editor( 'staff_public_contacts', $contacts, $contact_placeholder, 12 );
                        ?>
                    </div>

                    <div class="sp-form-submit-wrap">
                        <button type="submit" class="sp-btn sp-btn-red">
                            <i class="dashicons dashicons-saved"></i> <?php esc_html_e( 'Save Public Contacts', 'staff-profiles' ); ?>
                        </button>
                    </div>
                </form>
            <?php endif; ?>

            <!-- TAB 8: BASIC DETAILS & PHOTO -->
            <?php if ( 'basic' === $active_tab ) : ?>
                <div class="sp-tab-editor-header">
                    <h3><?php esc_html_e( 'Basic Information &amp; Profile Picture', 'staff-profiles' ); ?></h3>
                    <p class="sp-tab-help-text">
                        <?php esc_html_e( 'Update full name, position, school/department, campus address, or upload a new profile photograph.', 'staff-profiles' ); ?>
                    </p>
                </div>

                <form method="POST" action="" enctype="multipart/form-data" class="sp-form-grid">
                    <?php wp_nonce_field( 'sp_save_tab_action', 'sp_save_tab_nonce' ); ?>
                    <input type="hidden" name="profile_post_id" value="<?php echo esc_attr( $post_id ); ?>" />
                    <input type="hidden" name="active_tab" value="basic" />

                    <div class="sp-form-group sp-col-full">
                        <label for="staff_name"><?php esc_html_e( 'Full Name (with Title)', 'staff-profiles' ); ?> <span class="sp-req">*</span></label>
                        <input type="text" id="staff_name" name="staff_name" required value="<?php echo esc_attr( $staff_title ); ?>" placeholder="<?php esc_attr_e( 'e.g. Dr. John Doe', 'staff-profiles' ); ?>" class="sp-input" />
                    </div>

                    <div class="sp-form-group sp-col-full">
                        <label for="staff_position"><?php esc_html_e( 'Position / Title', 'staff-profiles' ); ?> <span class="sp-req">*</span></label>
                        <input type="text" id="staff_position" name="staff_position" required value="<?php echo esc_attr( $position ); ?>" class="sp-input" />
                        <span class="sp-field-help"><?php esc_html_e( 'Displayed in the highlighted badge on your profile banner and directory cards.', 'staff-profiles' ); ?></span>
                    </div>

                    <div class="sp-form-group sp-col-full">
                        <label for="staff_picture"><?php esc_html_e( 'Change Profile Picture / Headshot', 'staff-profiles' ); ?></label>
                        <div class="sp-photo-upload-container">
                            <div class="sp-photo-preview-box">
                                <?php if ( has_post_thumbnail( $post_id ) ) : ?>
                                    <?php echo get_the_post_thumbnail( $post_id, 'sp_staff_headshot', array( 'id' => 'photoPreviewImg' ) ); ?>
                                <?php else : ?>
                                    <span class="dashicons dashicons-format-image" id="photoPlaceholderIcon"></span>
                                    <img id="photoPreviewImg" src="" alt="Preview" style="display:none;" />
                                <?php endif; ?>
                            </div>
                            <div class="sp-photo-input-col">
                                <input type="file" id="staff_picture" name="staff_picture" accept="image/jpeg,image/png,image/webp" class="sp-file-input" onchange="spPreviewPhoto(this);" />
                                <p class="sp-field-help" style="margin-top:6px;">
                                    <?php esc_html_e( 'Upload a replacement photograph (JPG, PNG, WebP, max 5MB). Leave blank to keep current photo.', 'staff-profiles' ); ?>
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="sp-form-group sp-col-half">
                        <label for="staff_department"><?php esc_html_e( 'School / Faculty &amp; Department', 'staff-profiles' ); ?></label>
                        <input type="text" id="staff_department" name="staff_department" value="<?php echo esc_attr( $department ); ?>" class="sp-input" />
                    </div>

                    <div class="sp-form-group sp-col-half">
                        <label for="staff_address"><?php esc_html_e( 'Physical / Mailing Address', 'staff-profiles' ); ?></label>
                        <input type="text" id="staff_address" name="staff_address" value="<?php echo esc_attr( $address ?: $default_address ); ?>" class="sp-input" />
                    </div>

                    <div class="sp-form-group sp-col-half">
                        <label for="staff_email"><?php echo esc_html( $email_label ); ?> <span class="sp-req">*</span></label>
                        <input type="email" id="staff_email" name="staff_email" required value="<?php echo esc_attr( $inst_email ); ?>" placeholder="<?php echo esc_attr( 'john.doe' . $primary_domain ); ?>" class="sp-input" <?php echo ! $can_edit_all ? 'readonly style="background-color:#f1f5f9; cursor:not-allowed;"' : ''; ?> />
                        <?php if ( ! $can_edit_all ) : ?>
                            <span class="sp-field-help"><?php esc_html_e( 'Official institutional email is locked to your account. Contact an administrator if it needs to be changed.', 'staff-profiles' ); ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="sp-form-group sp-col-half">
                        <label for="staff_phone"><?php esc_html_e( 'Telephone / Extension', 'staff-profiles' ); ?></label>
                        <input type="text" id="staff_phone" name="staff_phone" value="<?php echo esc_attr( $phone ); ?>" class="sp-input" />
                    </div>

                    <div class="sp-form-submit-wrap sp-col-full" style="margin-top:20px;">
                        <button type="submit" class="sp-btn sp-btn-red">
                            <i class="dashicons dashicons-saved"></i> <?php esc_html_e( 'Update Basic Details &amp; Photo', 'staff-profiles' ); ?>
                        </button>
                    </div>
                </form>

                <script>
                function spPreviewPhoto(input) {
                    if (input.files && input.files[0]) {
                        var reader = new FileReader();
                        reader.onload = function(e) {
                            var preview = document.getElementById('photoPreviewImg');
                            var icon = document.getElementById('photoPlaceholderIcon');
                            if (preview) {
                                preview.src = e.target.result;
                                preview.style.display = 'block';
                            }
                            if (icon) {
                                icon.style.display = 'none';
                            }
                        };
                        reader.readAsDataURL(input.files[0]);
                    }
                }
                </script>
            <?php endif; ?>

        </div><!-- .sp-editor-pane-card -->

        <?php if ( $is_admin ) : ?>
            <?php
            $author_id     = (int) $post_obj->post_author;
            $author_user   = get_userdata( $author_id );
            $user_by_email = ! empty( $inst_email ) ? get_user_by( 'email', $inst_email ) : null;

            $is_author_admin = ( $author_user && ( in_array( 'administrator', (array) $author_user->roles, true ) || user_can( $author_user, 'manage_options' ) ) );
            $is_email_admin  = ( $user_by_email && ( in_array( 'administrator', (array) $user_by_email->roles, true ) || user_can( $user_by_email, 'manage_options' ) ) );

            $linked_admin      = $is_email_admin ? $user_by_email : null;
            $has_owner_account = false;
            $staff_user        = null;

            if ( ! $linked_admin ) {
                if ( $user_by_email ) {
                    $has_owner_account = true;
                    $staff_user        = $user_by_email;
                } elseif ( $author_user && $author_user->ID > 0 && ! $is_author_admin ) {
                    $has_owner_account = true;
                    $staff_user        = $author_user;
                }
            }

            $global_self_edit_disabled  = ( 1 === (int) get_option( 'sp_disable_owner_self_editing_global', 0 ) );
            $profile_self_edit_disabled = ( 'yes' === get_post_meta( $post_id, '_staff_self_editing_disabled', true ) );
            ?>
            <div class="sp-admin-control-box">
                <div class="sp-admin-control-header">
                    <span class="dashicons dashicons-shield"></span>
                    <h4><?php esc_html_e( 'Administrator Profile Controls &amp; Access Governance', 'staff-profiles' ); ?></h4>
                </div>
                <p class="sp-admin-control-desc">
                    <?php esc_html_e( 'Management tools reserved for System Administrators. Configure profile owner login access, toggle self-editing privileges, or manage profile data lifecycle.', 'staff-profiles' ); ?>
                </p>

                <!-- SECTION 1: PROFILE OWNER LOGIN PROVISIONING -->
                <div class="sp-admin-subpanel" style="background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; padding:18px; margin-bottom:16px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                        <div>
                            <h5 style="margin:0 0 4px; font-size:15px; color:#1e293b;">
                                <i class="dashicons dashicons-admin-users" style="color:var(--sp-primary, #006400); vertical-align:middle;"></i>
                                <?php esc_html_e( 'Profile Owner Login Access', 'staff-profiles' ); ?>
                            </h5>
                            <p style="margin:0; font-size:13px; color:#64748b;">
                                <?php if ( $linked_admin ) : ?>
                                    <span style="color:#b45309; font-weight:600;"><i class="dashicons dashicons-shield"></i> <?php esc_html_e( 'Administrator email cannot be used for a staff login:', 'staff-profiles' ); ?></span>
                                    <?php printf( esc_html__( '%1$s (%2$s) belongs to an administrator. Administrator credentials are protected. Update this profile with the staff owner\'s unique institutional email to generate a separate login.', 'staff-profiles' ), esc_html( $linked_admin->user_login ), esc_html( $linked_admin->user_email ) ); ?>
                                <?php elseif ( $has_owner_account && $staff_user ) : ?>
                                    <?php printf( esc_html__( 'Active user account linked: %s (%s). Role: %s', 'staff-profiles' ), '<strong>' . esc_html( $staff_user->user_login ) . '</strong>', esc_html( $staff_user->user_email ), esc_html( implode( ', ', (array) $staff_user->roles ) ) ); ?>
                                <?php else : ?>
                                    <span style="color:#d97706;"><i class="dashicons dashicons-warning"></i> <?php esc_html_e( 'No dedicated staff login account is currently linked to this profile.', 'staff-profiles' ); ?></span>
                                <?php endif; ?>
                            </p>
                        </div>
                        <div>
                            <?php if ( $linked_admin ) : ?>
                                <span class="sp-status-pill sp-status-disabled" style="padding:6px 14px; font-size:12.5px; display:inline-flex; align-items:center; gap:5px;">
                                    <i class="dashicons dashicons-shield"></i>
                                    <?php esc_html_e( 'Update staff email to provision login', 'staff-profiles' ); ?>
                                </span>
                            <?php else : ?>
                                <form method="POST" action="" data-confirm="<?php echo $has_owner_account ? esc_attr__( 'Regenerate a new autogenerated password and send updated login credentials to the profile owner email?', 'staff-profiles' ) : esc_attr__( 'Create a new staff login account and dispatch credentials to the profile owner email?', 'staff-profiles' ); ?>" onsubmit="if (!window.confirm(this.dataset.confirm)) return false; var button = this.querySelector('.sp-owner-login-submit'); button.disabled = true; button.setAttribute('aria-busy', 'true'); button.querySelector('.sp-owner-login-label').textContent = button.dataset.loadingLabel; button.querySelector('.sp-owner-login-icon').hidden = true; button.querySelector('.sp-owner-login-spinner').hidden = false;" style="display:inline;">
                                    <?php wp_nonce_field( 'sp_grant_owner_login_action', 'sp_grant_owner_login_nonce' ); ?>
                                    <input type="hidden" name="profile_post_id" value="<?php echo esc_attr( $post_id ); ?>" />
                                    <button type="submit" class="sp-btn sp-owner-login-submit <?php echo $has_owner_account ? 'sp-btn-secondary' : 'sp-btn-green'; ?>" data-loading-label="<?php esc_attr_e( 'Processing...', 'staff-profiles' ); ?>">
                                        <i class="dashicons sp-owner-login-icon <?php echo $has_owner_account ? 'dashicons-update' : 'dashicons-admin-users'; ?>" aria-hidden="true"></i>
                                        <span class="sp-owner-login-label"><?php echo $has_owner_account ? esc_html__( 'Reset & Resend Login Credentials', 'staff-profiles' ) : esc_html__( 'Grant Profile Owner Login & Generate Credentials', 'staff-profiles' ); ?></span>
                                        <span class="sp-owner-login-spinner" aria-hidden="true" hidden></span>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- SECTION 2: SELF-EDITING ACCESS PERMISSION TOGGLES -->
                <div class="sp-admin-subpanel" style="background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; padding:18px; margin-bottom:16px;">
                    <h5 style="margin:0 0 12px; font-size:15px; color:#1e293b;">
                        <i class="dashicons dashicons-lock" style="color:var(--sp-accent, #980000); vertical-align:middle;"></i>
                        <?php esc_html_e( 'Profile Owner Self-Editing Permissions', 'staff-profiles' ); ?>
                    </h5>
                    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap:16px;">

                        <!-- Individual Profile Toggle -->
                        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:14px;">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                                <span style="font-weight:600; font-size:13.5px; color:#334155;"><?php esc_html_e( 'This Profile Self-Editing:', 'staff-profiles' ); ?></span>
                                <?php if ( $profile_self_edit_disabled ) : ?>
                                    <span class="sp-status-pill sp-status-disabled"><i class="dashicons dashicons-no"></i> <?php esc_html_e( 'DISABLED', 'staff-profiles' ); ?></span>
                                <?php else : ?>
                                    <span class="sp-status-pill sp-status-enabled"><i class="dashicons dashicons-yes"></i> <?php esc_html_e( 'ENABLED', 'staff-profiles' ); ?></span>
                                <?php endif; ?>
                            </div>
                            <p style="font-size:12px; color:#64748b; margin:0 0 12px; line-height:1.4;">
                                <?php echo $profile_self_edit_disabled ? esc_html__( 'Self-editing is disabled for this specific profile.', 'staff-profiles' ) : esc_html__( 'Profile owner is permitted to edit this profile.', 'staff-profiles' ); ?>
                            </p>
                            <form method="POST" action="">
                                <?php wp_nonce_field( 'sp_admin_toggle_profile_action', 'sp_admin_toggle_profile_nonce' ); ?>
                                <input type="hidden" name="profile_post_id" value="<?php echo esc_attr( $post_id ); ?>" />
                                <button type="submit" class="sp-btn <?php echo $profile_self_edit_disabled ? 'sp-btn-green' : 'sp-btn-warning'; ?>" style="font-size:12.5px; padding:7px 14px; width:100%;">
                                    <i class="dashicons <?php echo $profile_self_edit_disabled ? 'dashicons-unlock' : 'dashicons-lock'; ?>"></i>
                                    <?php echo $profile_self_edit_disabled ? esc_html__( 'Enable Self-Editing for This Profile', 'staff-profiles' ) : esc_html__( 'Disable Self-Editing for This Profile', 'staff-profiles' ); ?>
                                </button>
                            </form>
                        </div>

                        <!-- Global Institution Toggle -->
                        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:14px;">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                                <span style="font-weight:600; font-size:13.5px; color:#334155;"><?php esc_html_e( 'Global Portal Self-Editing:', 'staff-profiles' ); ?></span>
                                <?php if ( $global_self_edit_disabled ) : ?>
                                    <span class="sp-status-pill sp-status-disabled"><i class="dashicons dashicons-no"></i> <?php esc_html_e( 'GLOBALLY DISABLED', 'staff-profiles' ); ?></span>
                                <?php else : ?>
                                    <span class="sp-status-pill sp-status-enabled"><i class="dashicons dashicons-yes"></i> <?php esc_html_e( 'GLOBALLY ENABLED', 'staff-profiles' ); ?></span>
                                <?php endif; ?>
                            </div>
                            <p style="font-size:12px; color:#64748b; margin:0 0 12px; line-height:1.4;">
                                <?php echo $global_self_edit_disabled ? esc_html__( 'Self-editing is restricted institution-wide across all profiles.', 'staff-profiles' ) : esc_html__( 'Self-editing is active institution-wide.', 'staff-profiles' ); ?>
                            </p>
                            <form method="POST" action="" onsubmit="return confirm('<?php echo $global_self_edit_disabled ? esc_attr__( 'Enable self-editing globally for all profile owners?', 'staff-profiles' ) : esc_attr__( 'WARNING: This will DISABLE self-editing across the entire institution for all profile owners. Only Admins and Profile Creators will be able to edit. Proceed?', 'staff-profiles' ); ?>');">
                                <?php wp_nonce_field( 'sp_admin_toggle_global_action', 'sp_admin_toggle_global_nonce' ); ?>
                                <input type="hidden" name="profile_post_id" value="<?php echo esc_attr( $post_id ); ?>" />
                                <button type="submit" class="sp-btn <?php echo $global_self_edit_disabled ? 'sp-btn-green' : 'sp-btn-warning'; ?>" style="font-size:12.5px; padding:7px 14px; width:100%;">
                                    <i class="dashicons <?php echo $global_self_edit_disabled ? 'dashicons-unlock' : 'dashicons-lock'; ?>"></i>
                                    <?php echo $global_self_edit_disabled ? esc_html__( 'Enable Self-Editing Globally', 'staff-profiles' ) : esc_html__( 'Disable Self-Editing Globally', 'staff-profiles' ); ?>
                                </button>
                            </form>
                        </div>

                    </div>
                </div>

                <!-- SECTION 3: DATA RESET & DELETION -->
                <div class="sp-admin-control-buttons" style="margin-top:14px;">
                    <form method="POST" action="" onsubmit="return confirm('<?php esc_attr_e( 'WARNING: Are you sure you want to RESET all Step 2 content (Bio, Qualifications, Research, Publications, Classes, Links, Contacts)? Basic details and photo will be preserved.', 'staff-profiles' ); ?>');" style="display:inline;">
                        <?php wp_nonce_field( 'sp_admin_reset_step2_action', 'sp_admin_reset_step2_nonce' ); ?>
                        <input type="hidden" name="profile_post_id" value="<?php echo esc_attr( $post_id ); ?>" />
                        <button type="submit" name="sp_do_reset_step2" value="1" class="sp-btn sp-btn-warning">
                            <i class="dashicons dashicons-undo"></i> <?php esc_html_e( 'Reset Step 2 Data', 'staff-profiles' ); ?>
                        </button>
                    </form>

                    <form method="POST" action="" onsubmit="return confirm('<?php esc_attr_e( 'DANGER: Are you sure you want to PERMANENTLY DELETE this entire staff profile? This action CANNOT be undone.', 'staff-profiles' ); ?>');" style="display:inline;">
                        <?php wp_nonce_field( 'sp_admin_delete_profile_action', 'sp_admin_delete_profile_nonce' ); ?>
                        <input type="hidden" name="profile_post_id" value="<?php echo esc_attr( $post_id ); ?>" />
                        <button type="submit" name="sp_do_delete_profile" value="1" class="sp-btn sp-btn-danger">
                            <i class="dashicons dashicons-trash"></i> <?php esc_html_e( 'Delete Profile Permanently', 'staff-profiles' ); ?>
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <!-- TinyMCE 5 WYSIWYG Integration -->
        <script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/5.10.9/tinymce.min.js" referrerpolicy="origin"></script>
        <script>
        (function() {
            var spPrimary = <?php echo wp_json_encode( $primary_color ); ?>;
            var spPrimaryDark = <?php echo wp_json_encode( $primary_dark ); ?>;
            var spAccent = <?php echo wp_json_encode( $accent_color ); ?>;

            function initSpTinyMCE() {
                if (typeof tinymce === 'undefined') return;
                if (tinymce.editors && tinymce.editors.length > 0) return;

                tinymce.init({
                    selector: '.sp-wysiwyg-editor',
                    menubar: false,
                    branding: false,
                    statusbar: true,
                    elementpath: false,
                    min_height: 320,
                    height: 360,
                    plugins: ['advlist autolink lists link table paste code'],
                    toolbar: 'formatselect | bold italic underline | bullist numlist | link | table | removeformat code',
                    table_toolbar: 'tableprops tabledelete | tableinsertrowbefore tableinsertrowafter tabledeleterow | tableinsertcolbefore tableinsertcolafter tabledeletecol',
                    table_appearance_options: false,
                    table_default_attributes: { class: 'sp-table' },
                    table_class_list: [{ title: 'Styled Table', value: 'sp-table' }],
                    content_style:
                        'body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; font-size: 15px; color: #334155; line-height: 1.7; padding: 14px 18px; } ' +
                        'h3 { font-size: 20px; font-weight: 700; color: ' + spPrimary + '; border-bottom: 2px solid #e2e8f0; padding-bottom: 6px; margin: 18px 0 10px; } ' +
                        'h4 { font-size: 16px; font-weight: 700; color: #1e293b; margin: 14px 0 8px; } ' +
                        'table { width: 100% !important; border-collapse: collapse !important; margin: 16px 0 !important; font-size: 14px !important; } ' +
                        'table th { background-color: ' + spPrimary + ' !important; color: #ffffff !important; font-weight: 700 !important; padding: 10px 14px !important; border: 1px solid ' + spPrimaryDark + ' !important; text-transform: uppercase !important; font-size: 13px !important; text-align: left !important; } ' +
                        'table td { padding: 10px 14px !important; border: 1px solid #e2e8f0 !important; color: #334155 !important; } ' +
                        'table tr:nth-child(even) td { background-color: #f8fafc !important; } ' +
                        'a { color: ' + spAccent + ' !important; text-decoration: underline !important; font-weight: 600 !important; } ' +
                        'ul { list-style-type: disc !important; padding-left: 28px !important; margin: 10px 0 16px; } ' +
                        'ol { list-style-type: decimal !important; padding-left: 28px !important; margin: 10px 0 16px; } ' +
                        'li { margin-bottom: 6px !important; }',
                    setup: function(editor) {
                        editor.on('init', function() {
                            var wrap = editor.targetElm.closest('.sp-editor-wrap');
                            if (wrap) {
                                var fbToolbar = wrap.querySelector('.sp-editor-toolbar');
                                if (fbToolbar) fbToolbar.style.display = 'none';
                                var livePreview = wrap.querySelector('.sp-editor-live-preview');
                                if (livePreview) livePreview.style.display = 'none';
                            }
                        });
                        editor.on('change keyup NodeChange', function() {
                            editor.save();
                        });
                    }
                });
            }

            var tmInterval = setInterval(function() {
                if (typeof tinymce !== 'undefined') {
                    clearInterval(tmInterval);
                    initSpTinyMCE();
                }
            }, 100);
            setTimeout(function() { clearInterval(tmInterval); }, 5000);

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initSpTinyMCE);
            } else {
                initSpTinyMCE();
            }
        })();
        </script>

    </div>
    <?php
    return ob_get_clean();
}
