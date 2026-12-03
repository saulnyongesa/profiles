<?php
/**
 * Institution Setup Wizard, Settings Page & Email Domain Enforcement
 *
 * Allows any institution (university, college, school, or organization) to configure
 * its name, accepted institutional email domain(s), contact details, brand colors,
 * and security policies right after installation.
 *
 * @package Staff_Profiles
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Return default institution settings.
 *
 * @return array
 */
function sp_get_default_institution_settings() {
    $env_name    = defined( 'SP_INSTITUTION_NAME' ) ? sanitize_text_field( SP_INSTITUTION_NAME ) : 'Staff Profiles Website';
    $env_domains = defined( 'SP_ALLOWED_EMAIL_DOMAINS' ) ? sanitize_text_field( SP_ALLOWED_EMAIL_DOMAINS ) : '';

    return array(
        'setup_completed'        => ! empty( $env_domains ) ? 1 : 0,
        'institution_name'       => $env_name,
        'institution_tagline'    => 'Staff & Academic Directory',
        'institution_motto'      => 'Academic & Research Excellence',
        'allowed_email_domains'  => $env_domains,
        'allow_any_email_domain' => 0,
        'default_address'        => 'P.O. Box 1234, City, Country',
        'contact_email'          => 'info@example.edu',
        'contact_phone'          => '+1 234 567 8900',
        'support_office'         => 'IT Support Office',
        'about_text'             => 'The Staff Profiles Website connects scholars, researchers, students, and partners with our staff and faculty members.',
        'main_website_url'       => '',
        'staff_portal_url'       => '',
        'request_profile_url'    => '',
        'social_facebook'        => '',
        'social_linkedin'        => '',
        'social_x'               => '',
        'social_whatsapp'        => '',
        'primary_color'          => '#006400',
        'accent_color'           => '#980000',
        'disable_password_reset' => 1,
    );
}

/**
 * Retrieve all institution settings merged with defaults.
 *
 * @return array
 */
function sp_get_institution_settings() {
    $defaults = sp_get_default_institution_settings();
    $saved    = get_option( 'sp_institution_settings', array() );
    if ( ! is_array( $saved ) ) {
        $saved = array();
    }
    return wp_parse_args( $saved, $defaults );
}

/**
 * Retrieve a single institution setting.
 *
 * @param string $key     Setting key.
 * @param mixed  $default Optional fallback value.
 * @return mixed
 */
function sp_get_institution_setting( $key, $default = '' ) {
    $settings = sp_get_institution_settings();
    if ( isset( $settings[ $key ] ) && '' !== $settings[ $key ] ) {
        return $settings[ $key ];
    }
    return $default;
}

/**
 * Parse and normalize the list of accepted institutional email domains.
 * Each domain is returned lowercase with a leading '@' (e.g. '@school.ac.ke').
 *
 * @param string|null $raw_domains Optional raw domain string to parse.
 * @return array
 */
function sp_get_allowed_email_domains( $raw_domains = null ) {
    if ( null === $raw_domains ) {
        $settings    = sp_get_institution_settings();
        $raw_domains = (string) ( $settings['allowed_email_domains'] ?? '' );
    }

    if ( '' === trim( $raw_domains ) ) {
        return array();
    }

    $parts   = preg_split( '/[\s,;]+/', strtolower( trim( $raw_domains ) ), -1, PREG_SPLIT_NO_EMPTY );
    $domains = array();

    foreach ( $parts as $part ) {
        $part = ltrim( trim( $part ), '@' );
        // Basic domain format validation: letters, digits, hyphens, dots with at least one dot
        if ( preg_match( '/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]*[a-z0-9])?)+$/', $part ) ) {
            $domains[] = '@' . $part;
        }
    }

    return array_values( array_unique( $domains ) );
}

/**
 * Get the primary configured institutional email domain for labels/placeholders.
 *
 * @return string e.g. '@school.ac.ke'
 */
function sp_get_primary_email_domain() {
    $domains = sp_get_allowed_email_domains();
    if ( ! empty( $domains ) ) {
        return $domains[0];
    }
    return '@school.ac.ke';
}

/**
 * Check whether initial institution setup (email domain configuration) has been completed.
 *
 * @return bool
 */
function sp_is_setup_complete() {
    $settings = sp_get_institution_settings();
    if ( ! empty( $settings['allow_any_email_domain'] ) ) {
        return true;
    }
    $domains = sp_get_allowed_email_domains( $settings['allowed_email_domains'] ?? '' );
    return ! empty( $settings['setup_completed'] ) && ! empty( $domains );
}

/**
 * Validate a staff email address against the institution's configured accepted email domain(s).
 *
 * @param string $email Email address to validate.
 * @return true|WP_Error True if valid, WP_Error otherwise.
 */
function sp_validate_institutional_email( $email ) {
    $clean_email = sanitize_email( strtolower( trim( (string) $email ) ) );
    if ( empty( $clean_email ) || ! is_email( $clean_email ) ) {
        $example_domain = sp_get_primary_email_domain();
        return new WP_Error(
            'invalid_email',
            sprintf(
                __( 'Please enter a valid institutional email address (e.g. john.doe%s).', 'staff-profiles' ),
                $example_domain
            )
        );
    }

    $settings = sp_get_institution_settings();
    if ( ! empty( $settings['allow_any_email_domain'] ) ) {
        return true;
    }

    $allowed_domains = sp_get_allowed_email_domains( $settings['allowed_email_domains'] ?? '' );
    if ( empty( $allowed_domains ) ) {
        return new WP_Error(
            'domain_not_configured',
            __( 'The accepted institutional email domain has not been configured yet. Please complete Institution Setup in the WordPress admin dashboard first.', 'staff-profiles' )
        );
    }

    $at_pos = strrpos( $clean_email, '@' );
    $domain = ( false !== $at_pos ) ? substr( $clean_email, $at_pos ) : '';

    if ( ! in_array( $domain, $allowed_domains, true ) ) {
        return new WP_Error(
            'disallowed_email_domain',
            sprintf(
                __( 'Only institutional email addresses ending with %s are accepted.', 'staff-profiles' ),
                implode( ', ', $allowed_domains )
            )
        );
    }

    return true;
}

/**
 * Helper: Darken a hex color by a percentage for hover/border shades.
 *
 * @param string $hex     Hex color like '#006400'.
 * @param int    $percent Percentage to darken (0-100).
 * @return string
 */
function sp_darken_hex_color( $hex, $percent = 20 ) {
    $hex = ltrim( (string) $hex, '#' );
    if ( 3 === strlen( $hex ) ) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
        return '#004d00';
    }

    $factor = max( 0, min( 1, ( 100 - $percent ) / 100 ) );
    $r      = (int) round( hexdec( substr( $hex, 0, 2 ) ) * $factor );
    $g      = (int) round( hexdec( substr( $hex, 2, 2 ) ) * $factor );
    $b      = (int) round( hexdec( substr( $hex, 4, 2 ) ) * $factor );

    return sprintf( '#%02x%02x%02x', $r, $g, $b );
}

/**
 * Output custom brand color CSS variables configured in Institution Setup.
 */
function sp_output_custom_brand_colors() {
    $primary      = sanitize_hex_color( sp_get_institution_setting( 'primary_color', '#006400' ) ) ?: '#006400';
    $accent       = sanitize_hex_color( sp_get_institution_setting( 'accent_color', '#980000' ) ) ?: '#980000';
    $primary_dark = sp_darken_hex_color( $primary, 22 );
    $accent_dark  = sp_darken_hex_color( $accent, 18 );

    echo "<style id=\"sp-brand-colors\">:root{--sp-primary:{$primary};--sp-primary-dark:{$primary_dark};--sp-accent:{$accent};--sp-accent-hover:{$accent_dark};}</style>\n";
}
add_action( 'wp_head', 'sp_output_custom_brand_colors', 20 );

/**
 * Register the Institution Setup submenu under Staff Directory in WP Admin.
 */
function sp_register_institution_setup_menu() {
    add_submenu_page(
        'edit.php?post_type=staff_profile',
        __( 'Institution Setup & Settings', 'staff-profiles' ),
        __( 'Institution Setup', 'staff-profiles' ),
        'manage_options',
        'sp-institution-setup',
        'sp_render_institution_setup_page'
    );
}
add_action( 'admin_menu', 'sp_register_institution_setup_menu' );

/**
 * Redirect administrators straight to Institution Setup immediately after activating the plugin.
 */
function sp_handle_activation_redirect() {
    if ( ! get_transient( 'sp_activation_redirect' ) ) {
        return;
    }
    delete_transient( 'sp_activation_redirect' );

    if ( wp_doing_ajax() || is_network_admin() || isset( $_GET['activate-multi'] ) ) {
        return;
    }

    if ( current_user_can( 'manage_options' ) && ! sp_is_setup_complete() ) {
        wp_safe_redirect( admin_url( 'edit.php?post_type=staff_profile&page=sp-institution-setup&welcome=1' ) );
        exit;
    }
}
add_action( 'admin_init', 'sp_handle_activation_redirect' );

/**
 * Show a prominent WP Admin notice until the institution email format has been configured.
 */
function sp_show_setup_admin_notice() {
    if ( ! current_user_can( 'manage_options' ) || sp_is_setup_complete() ) {
        return;
    }

    $current_page = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : '';
    if ( 'sp-institution-setup' === $current_page ) {
        return;
    }

    $setup_url = admin_url( 'edit.php?post_type=staff_profile&page=sp-institution-setup' );
    ?>
    <div class="notice notice-warning" style="border-left-color: #980000; padding: 14px 16px;">
        <p style="margin: 0 0 8px; font-size: 14px;">
            <strong><?php esc_html_e( 'Staff Profiles Website: Complete Institution Setup', 'staff-profiles' ); ?></strong>
        </p>
        <p style="margin: 0 0 10px;">
            <?php esc_html_e( 'Before registering staff profiles, please configure your institution name and accepted staff email domain (for example, @school.ac.ke).', 'staff-profiles' ); ?>
        </p>
        <a href="<?php echo esc_url( $setup_url ); ?>" class="button button-primary">
            <?php esc_html_e( 'Run Institution Setup', 'staff-profiles' ); ?>
        </a>
    </div>
    <?php
}
add_action( 'admin_notices', 'sp_show_setup_admin_notice' );

/**
 * Handle saving the Institution Setup form.
 */
function sp_handle_save_institution_settings() {
    if ( ! isset( $_POST['sp_institution_setup_nonce'] ) ) {
        return;
    }

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'Unauthorized access.', 'staff-profiles' ) );
    }

    check_admin_referer( 'sp_institution_setup_action', 'sp_institution_setup_nonce' );

    $institution_name = sanitize_text_field( wp_unslash( $_POST['institution_name'] ?? '' ) );
    if ( '' === $institution_name ) {
        $institution_name = 'Staff Profiles Website';
    }

    $allow_any   = ! empty( $_POST['allow_any_email_domain'] ) ? 1 : 0;
    $raw_domains = sanitize_text_field( wp_unslash( $_POST['allowed_email_domains'] ?? '' ) );
    $parsed      = sp_get_allowed_email_domains( $raw_domains );

    if ( ! $allow_any && empty( $parsed ) ) {
        set_transient(
            'sp_setup_admin_flash_' . get_current_user_id(),
            array(
                'type' => 'error',
                'msg'  => __( 'Please enter at least one valid institutional email domain (for example: @school.ac.ke), or check the option to allow any email domain.', 'staff-profiles' ),
            ),
            60
        );
        return;
    }

    $normalized_domains = implode( ', ', $parsed );

    $primary_color = sanitize_hex_color( wp_unslash( $_POST['primary_color'] ?? '#006400' ) ) ?: '#006400';
    $accent_color  = sanitize_hex_color( wp_unslash( $_POST['accent_color'] ?? '#980000' ) ) ?: '#980000';

    $new_settings = array(
        'setup_completed'        => 1,
        'institution_name'       => $institution_name,
        'institution_tagline'    => sanitize_text_field( wp_unslash( $_POST['institution_tagline'] ?? 'Staff & Academic Directory' ) ),
        'institution_motto'      => sanitize_text_field( wp_unslash( $_POST['institution_motto'] ?? 'Academic & Research Excellence' ) ),
        'allowed_email_domains'  => $normalized_domains,
        'allow_any_email_domain' => $allow_any,
        'default_address'        => sanitize_text_field( wp_unslash( $_POST['default_address'] ?? '' ) ),
        'contact_email'          => sanitize_email( wp_unslash( $_POST['contact_email'] ?? '' ) ),
        'contact_phone'          => sanitize_text_field( wp_unslash( $_POST['contact_phone'] ?? '' ) ),
        'support_office'         => sanitize_text_field( wp_unslash( $_POST['support_office'] ?? 'IT Support Office' ) ),
        'about_text'             => sanitize_textarea_field( wp_unslash( $_POST['about_text'] ?? '' ) ),
        'main_website_url'       => esc_url_raw( wp_unslash( $_POST['main_website_url'] ?? '' ), array( 'http', 'https' ) ),
        'staff_portal_url'       => esc_url_raw( wp_unslash( $_POST['staff_portal_url'] ?? '' ), array( 'http', 'https' ) ),
        'request_profile_url'    => esc_url_raw( wp_unslash( $_POST['request_profile_url'] ?? '' ), array( 'http', 'https' ) ),
        'social_facebook'        => esc_url_raw( wp_unslash( $_POST['social_facebook'] ?? '' ), array( 'http', 'https' ) ),
        'social_linkedin'        => esc_url_raw( wp_unslash( $_POST['social_linkedin'] ?? '' ), array( 'http', 'https' ) ),
        'social_x'               => esc_url_raw( wp_unslash( $_POST['social_x'] ?? '' ), array( 'http', 'https' ) ),
        'social_whatsapp'        => esc_url_raw( wp_unslash( $_POST['social_whatsapp'] ?? '' ), array( 'http', 'https' ) ),
        'primary_color'          => $primary_color,
        'accent_color'           => $accent_color,
        'disable_password_reset' => ! empty( $_POST['disable_password_reset'] ) ? 1 : 0,
    );

    update_option( 'sp_institution_settings', $new_settings );

    // Sync global self-editing toggle
    $global_disable_edit = ! empty( $_POST['disable_owner_self_editing_global'] ) ? 1 : 0;
    update_option( 'sp_disable_owner_self_editing_global', $global_disable_edit );

    // Flush rewrite rules to ensure profile routes work cleanly after setup
    flush_rewrite_rules();

    set_transient(
        'sp_setup_admin_flash_' . get_current_user_id(),
        array(
            'type' => 'success',
            'msg'  => __( 'Institution setup saved successfully! You can now register and manage staff profiles.', 'staff-profiles' ),
        ),
        60
    );

    wp_safe_redirect( admin_url( 'edit.php?post_type=staff_profile&page=sp-institution-setup&saved=1' ) );
    exit;
}
add_action( 'admin_init', 'sp_handle_save_institution_settings' );

/**
 * Render the Institution Setup & Settings page in WP Admin.
 */
function sp_render_institution_setup_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $settings            = sp_get_institution_settings();
    $global_self_disable = (int) get_option( 'sp_disable_owner_self_editing_global', 0 );
    $is_welcome          = isset( $_GET['welcome'] );
    $is_complete         = sp_is_setup_complete();
    $flash               = get_transient( 'sp_setup_admin_flash_' . get_current_user_id() );
    if ( $flash ) {
        delete_transient( 'sp_setup_admin_flash_' . get_current_user_id() );
    }

    $preview_domain = sp_get_primary_email_domain();
    ?>
    <div class="wrap" style="max-width: 920px;">
        <h1 style="display:flex; align-items:center; gap:10px; margin-bottom:8px;">
            <span class="dashicons dashicons-admin-settings" style="font-size:28px; width:28px; height:28px; color:#006400;"></span>
            <?php esc_html_e( 'Institution Setup & Directory Settings', 'staff-profiles' ); ?>
        </h1>

        <?php if ( $is_welcome || ! $is_complete ) : ?>
            <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-left:4px solid #006400; padding:16px 20px; border-radius:6px; margin:16px 0 20px;">
                <h2 style="margin:0 0 6px; color:#14532d; font-size:16px;">
                    <?php esc_html_e( 'Welcome! Set up your institution to get started', 'staff-profiles' ); ?>
                </h2>
                <p style="margin:0; color:#166534; font-size:13.5px;">
                    <?php esc_html_e( 'Enter your institution name and accepted staff email domain (for example @school.ac.ke). Only emails matching the configured domain(s) will be accepted when registering staff profiles.', 'staff-profiles' ); ?>
                </p>
            </div>
        <?php endif; ?>

        <?php if ( ! empty( $flash ) && is_array( $flash ) ) : ?>
            <div class="notice notice-<?php echo 'error' === $flash['type'] ? 'error' : 'success'; ?> is-dismissible" style="margin:14px 0;">
                <p><?php echo esc_html( $flash['msg'] ); ?></p>
            </div>
        <?php endif; ?>

        <?php if ( $is_complete ) : ?>
            <div style="display:flex; gap:10px; flex-wrap:wrap; margin:16px 0 20px;">
                <a href="<?php echo esc_url( home_url( '/register-profile/' ) ); ?>" class="button button-primary" target="_blank" rel="noopener noreferrer">
                    <?php esc_html_e( 'Register a Staff Profile', 'staff-profiles' ); ?> &nearr;
                </a>
                <a href="<?php echo esc_url( home_url( '/profiles/' ) ); ?>" class="button" target="_blank" rel="noopener noreferrer">
                    <?php esc_html_e( 'View Public Directory', 'staff-profiles' ); ?> &nearr;
                </a>
                <a href="<?php echo esc_url( admin_url( 'customize.php?autofocus[section]=title_tagline' ) ); ?>" class="button">
                    <?php esc_html_e( 'Upload Custom Logo', 'staff-profiles' ); ?>
                </a>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <?php wp_nonce_field( 'sp_institution_setup_action', 'sp_institution_setup_nonce' ); ?>

            <!-- SECTION 1: INSTITUTION IDENTITY & EMAIL DOMAIN -->
            <div style="background:#ffffff; border:1px solid #dcdcde; border-radius:8px; padding:22px 26px; margin-bottom:20px;">
                <h2 style="margin:0 0 6px; padding-bottom:10px; border-bottom:1px solid #f0f0f1; font-size:16px;">
                    <?php esc_html_e( '1. Institution Identity & Accepted Email Format', 'staff-profiles' ); ?>
                </h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="institution_name"><?php esc_html_e( 'Institution Name', 'staff-profiles' ); ?> <span style="color:#980000;">*</span></label></th>
                        <td>
                            <input type="text" id="institution_name" name="institution_name" value="<?php echo esc_attr( $settings['institution_name'] ); ?>" class="regular-text" required />
                            <p class="description"><?php esc_html_e( 'Displayed in the site header, footer, emails, and directory banners. Defaults to "Staff Profiles Website".', 'staff-profiles' ); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="institution_tagline"><?php esc_html_e( 'Header Tagline', 'staff-profiles' ); ?></label></th>
                        <td>
                            <input type="text" id="institution_tagline" name="institution_tagline" value="<?php echo esc_attr( $settings['institution_tagline'] ); ?>" class="regular-text" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="institution_motto"><?php esc_html_e( 'Hero Badge / Motto', 'staff-profiles' ); ?></label></th>
                        <td>
                            <input type="text" id="institution_motto" name="institution_motto" value="<?php echo esc_attr( $settings['institution_motto'] ); ?>" class="regular-text" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="allowed_email_domains"><?php esc_html_e( 'Accepted Email Domain(s)', 'staff-profiles' ); ?> <span style="color:#980000;">*</span></label></th>
                        <td>
                            <input type="text" id="allowed_email_domains" name="allowed_email_domains" value="<?php echo esc_attr( $settings['allowed_email_domains'] ); ?>" placeholder="@school.ac.ke" class="regular-text" />
                            <p class="description">
                                <?php esc_html_e( 'Enter your institution email domain (e.g. @school.ac.ke). For multiple domains, separate them with commas (e.g. @school.ac.ke, @staff.school.ac.ke).', 'staff-profiles' ); ?><br>
                                <strong id="spDomainPreview">
                                    <?php
                                    printf(
                                        esc_html__( 'Example accepted staff email: john.doe%s', 'staff-profiles' ),
                                        esc_html( $preview_domain )
                                    );
                                    ?>
                                </strong>
                            </p>
                            <label style="display:inline-flex; align-items:center; gap:6px; margin-top:8px;">
                                <input type="checkbox" id="allow_any_email_domain" name="allow_any_email_domain" value="1" <?php checked( 1, (int) $settings['allow_any_email_domain'] ); ?> />
                                <?php esc_html_e( 'Allow any valid email domain (disable institutional domain restriction)', 'staff-profiles' ); ?>
                            </label>
                        </td>
                    </tr>
                </table>
            </div>

            <!-- SECTION 2: CONTACT DETAILS & SUPPORT OFFICE -->
            <div style="background:#ffffff; border:1px solid #dcdcde; border-radius:8px; padding:22px 26px; margin-bottom:20px;">
                <h2 style="margin:0 0 6px; padding-bottom:10px; border-bottom:1px solid #f0f0f1; font-size:16px;">
                    <?php esc_html_e( '2. Contact Details & Support Office', 'staff-profiles' ); ?>
                </h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="default_address"><?php esc_html_e( 'Default Mailing / Campus Address', 'staff-profiles' ); ?></label></th>
                        <td>
                            <input type="text" id="default_address" name="default_address" value="<?php echo esc_attr( $settings['default_address'] ); ?>" class="large-text" />
                            <p class="description"><?php esc_html_e( 'Pre-filled as the default address on new staff profiles and displayed in the site footer.', 'staff-profiles' ); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="contact_email"><?php esc_html_e( 'Public Contact Email', 'staff-profiles' ); ?></label></th>
                        <td>
                            <input type="email" id="contact_email" name="contact_email" value="<?php echo esc_attr( $settings['contact_email'] ); ?>" class="regular-text" placeholder="info@school.ac.ke" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="contact_phone"><?php esc_html_e( 'Public Contact Phone', 'staff-profiles' ); ?></label></th>
                        <td>
                            <input type="text" id="contact_phone" name="contact_phone" value="<?php echo esc_attr( $settings['contact_phone'] ); ?>" class="regular-text" placeholder="+1 234 567 8900" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="support_office"><?php esc_html_e( 'IT / Support Office Name', 'staff-profiles' ); ?></label></th>
                        <td>
                            <input type="text" id="support_office" name="support_office" value="<?php echo esc_attr( $settings['support_office'] ); ?>" class="regular-text" placeholder="IT Support Office" />
                            <p class="description"><?php esc_html_e( 'Referenced in login lockout notices, password reset instructions, and staff welcome emails.', 'staff-profiles' ); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="about_text"><?php esc_html_e( 'Footer About Description', 'staff-profiles' ); ?></label></th>
                        <td>
                            <textarea id="about_text" name="about_text" rows="3" class="large-text"><?php echo esc_textarea( $settings['about_text'] ); ?></textarea>
                        </td>
                    </tr>
                </table>
            </div>

            <!-- SECTION 3: BRAND COLORS -->
            <div style="background:#ffffff; border:1px solid #dcdcde; border-radius:8px; padding:22px 26px; margin-bottom:20px;">
                <h2 style="margin:0 0 6px; padding-bottom:10px; border-bottom:1px solid #f0f0f1; font-size:16px;">
                    <?php esc_html_e( '3. Brand Colors & Logo', 'staff-profiles' ); ?>
                </h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="primary_color"><?php esc_html_e( 'Primary Color', 'staff-profiles' ); ?></label></th>
                        <td>
                            <input type="color" id="primary_color" name="primary_color" value="<?php echo esc_attr( $settings['primary_color'] ); ?>" />
                            <span class="description" style="margin-left:8px;"><?php esc_html_e( 'Used for navigation bar, profile header banner, headings, and footer.', 'staff-profiles' ); ?></span>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="accent_color"><?php esc_html_e( 'Accent Color', 'staff-profiles' ); ?></label></th>
                        <td>
                            <input type="color" id="accent_color" name="accent_color" value="<?php echo esc_attr( $settings['accent_color'] ); ?>" />
                            <span class="description" style="margin-left:8px;"><?php esc_html_e( 'Used for top utility bar, primary action buttons, badges, and copyright bar.', 'staff-profiles' ); ?></span>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e( 'Institution Logo', 'staff-profiles' ); ?></th>
                        <td>
                            <p class="description">
                                <?php
                                printf(
                                    wp_kses(
                                        __( 'A placeholder logo is active by default. To upload your own logo, go to <a href="%s">Appearance &rarr; Customize &rarr; Site Identity</a>.', 'staff-profiles' ),
                                        array( 'a' => array( 'href' => array() ) )
                                    ),
                                    esc_url( admin_url( 'customize.php?autofocus[section]=title_tagline' ) )
                                );
                                ?>
                            </p>
                        </td>
                    </tr>
                </table>
            </div>

            <!-- SECTION 4: EXTERNAL LINKS & SOCIAL MEDIA -->
            <div style="background:#ffffff; border:1px solid #dcdcde; border-radius:8px; padding:22px 26px; margin-bottom:20px;">
                <h2 style="margin:0 0 6px; padding-bottom:10px; border-bottom:1px solid #f0f0f1; font-size:16px;">
                    <?php esc_html_e( '4. External Links & Social Media (Optional)', 'staff-profiles' ); ?>
                </h2>
                <p class="description" style="margin-top:4px;"><?php esc_html_e( 'Leave any URL blank to hide that link or icon from the header and drawer.', 'staff-profiles' ); ?></p>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="main_website_url"><?php esc_html_e( 'Main Institution Website', 'staff-profiles' ); ?></label></th>
                        <td><input type="url" id="main_website_url" name="main_website_url" value="<?php echo esc_attr( $settings['main_website_url'] ); ?>" placeholder="https://example.edu" class="regular-text" /></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="staff_portal_url"><?php esc_html_e( 'Staff Portal / ERP URL', 'staff-profiles' ); ?></label></th>
                        <td><input type="url" id="staff_portal_url" name="staff_portal_url" value="<?php echo esc_attr( $settings['staff_portal_url'] ); ?>" placeholder="https://portal.example.edu" class="regular-text" /></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="request_profile_url"><?php esc_html_e( 'Request Staff Profile URL', 'staff-profiles' ); ?></label></th>
                        <td><input type="url" id="request_profile_url" name="request_profile_url" value="<?php echo esc_attr( $settings['request_profile_url'] ); ?>" placeholder="https://example.edu/request-profile" class="regular-text" /></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="social_facebook"><?php esc_html_e( 'Facebook URL', 'staff-profiles' ); ?></label></th>
                        <td><input type="url" id="social_facebook" name="social_facebook" value="<?php echo esc_attr( $settings['social_facebook'] ); ?>" placeholder="https://facebook.com/yourinstitution" class="regular-text" /></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="social_linkedin"><?php esc_html_e( 'LinkedIn URL', 'staff-profiles' ); ?></label></th>
                        <td><input type="url" id="social_linkedin" name="social_linkedin" value="<?php echo esc_attr( $settings['social_linkedin'] ); ?>" placeholder="https://linkedin.com/school/yourinstitution" class="regular-text" /></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="social_x"><?php esc_html_e( 'X (Twitter) URL', 'staff-profiles' ); ?></label></th>
                        <td><input type="url" id="social_x" name="social_x" value="<?php echo esc_attr( $settings['social_x'] ); ?>" placeholder="https://x.com/yourinstitution" class="regular-text" /></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="social_whatsapp"><?php esc_html_e( 'WhatsApp Channel URL', 'staff-profiles' ); ?></label></th>
                        <td><input type="url" id="social_whatsapp" name="social_whatsapp" value="<?php echo esc_attr( $settings['social_whatsapp'] ); ?>" placeholder="https://whatsapp.com/channel/..." class="regular-text" /></td>
                    </tr>
                </table>
            </div>

            <!-- SECTION 5: SECURITY & EDITING POLICIES -->
            <div style="background:#ffffff; border:1px solid #dcdcde; border-radius:8px; padding:22px 26px; margin-bottom:20px;">
                <h2 style="margin:0 0 6px; padding-bottom:10px; border-bottom:1px solid #f0f0f1; font-size:16px;">
                    <?php esc_html_e( '5. Security & Editing Policies', 'staff-profiles' ); ?>
                </h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><?php esc_html_e( 'Password Self-Reset', 'staff-profiles' ); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="disable_password_reset" value="1" <?php checked( 1, (int) $settings['disable_password_reset'] ); ?> />
                                <?php esc_html_e( 'Disable online self-service password resets (staff must contact the Support Office)', 'staff-profiles' ); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e( 'Global Self-Editing Lock', 'staff-profiles' ); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="disable_owner_self_editing_global" value="1" <?php checked( 1, $global_self_disable ); ?> />
                                <?php esc_html_e( 'Disable profile self-editing for all staff owners globally (only Administrators and Profile Creators can edit)', 'staff-profiles' ); ?>
                            </label>
                        </td>
                    </tr>
                </table>
            </div>

            <p class="submit">
                <button type="submit" class="button button-primary button-hero">
                    <?php esc_html_e( 'Save Institution Settings', 'staff-profiles' ); ?>
                </button>
            </p>
        </form>
    </div>

    <script>
    (function() {
        var domainInput = document.getElementById('allowed_email_domains');
        var previewEl = document.getElementById('spDomainPreview');
        if (domainInput && previewEl) {
            domainInput.addEventListener('input', function() {
                var raw = (this.value || '').split(/[\s,;]+/)[0] || '';
                raw = raw.replace(/^@+/, '').trim().toLowerCase();
                var dom = raw ? '@' + raw : '@school.ac.ke';
                previewEl.textContent = 'Example accepted staff email: john.doe' + dom;
            });
        }
    })();
    </script>
    <?php
}
