<?php
/**
 * Staff Profiles Theme Functions & Definitions
 *
 * @package Staff_Profiles_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'SP_THEME_VERSION', '2.0.0' );

/**
 * Safe helper to read an institution setting even if the companion plugin is not active yet.
 */
if ( ! function_exists( 'sp_theme_setting' ) ) {
    function sp_theme_setting( $key, $default = '' ) {
        if ( function_exists( 'sp_get_institution_setting' ) ) {
            return sp_get_institution_setting( $key, $default );
        }
        return $default;
    }
}

/**
 * Setup Theme Defaults and Register Support for Features.
 */
function sp_theme_setup() {
    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );

    register_nav_menus( array(
        'primary' => __( 'Primary Navigation Menu', 'staff-profiles-theme' ),
        'footer'  => __( 'Footer Navigation Menu', 'staff-profiles-theme' ),
    ) );

    add_theme_support( 'html5', array(
        'search-form',
        'comment-form',
        'comment-list',
        'gallery',
        'caption',
        'style',
        'script',
    ) );

    add_theme_support( 'custom-logo', array(
        'height'      => 80,
        'width'       => 280,
        'flex-width'  => true,
        'flex-height' => true,
    ) );
}
add_action( 'after_setup_theme', 'sp_theme_setup' );

/**
 * Remind administrators to activate the companion Staff Profiles Website plugin if inactive.
 */
function sp_theme_check_companion_plugin() {
    if ( ! current_user_can( 'activate_plugins' ) || defined( 'SP_STAFF_VERSION' ) ) {
        return;
    }
    $plugins_url = admin_url( 'plugins.php' );
    ?>
    <div class="notice notice-warning" style="border-left-color: #980000; padding: 12px 16px;">
        <p style="margin: 0 0 8px;">
            <strong><?php esc_html_e( 'Staff Profiles Website plugin is not active.', 'staff-profiles-theme' ); ?></strong>
            <?php esc_html_e( 'Activate the "Staff Profiles Website" plugin to enable staff profiles, BibTeX publications, and Institution Setup.', 'staff-profiles-theme' ); ?>
        </p>
        <a href="<?php echo esc_url( $plugins_url ); ?>" class="button button-primary">
            <?php esc_html_e( 'Go to Plugins', 'staff-profiles-theme' ); ?>
        </a>
    </div>
    <?php
}
add_action( 'admin_notices', 'sp_theme_check_companion_plugin' );

/**
 * Send HTTP Security Headers & Harden WordPress Endpoints.
 */
function sp_security_headers() {
    if ( ! headers_sent() ) {
        header( 'X-Frame-Options: SAMEORIGIN' );
        header( 'X-Content-Type-Options: nosniff' );
        header( 'X-XSS-Protection: 1; mode=block' );
        header( 'Referrer-Policy: strict-origin-when-cross-origin' );
        header( 'Permissions-Policy: geolocation=(), microphone=(), camera=()' );
        header( "Content-Security-Policy: frame-ancestors 'self';" );
    }
}
add_action( 'send_headers', 'sp_security_headers' );
add_action( 'login_init', 'sp_security_headers' );

// Remove WordPress version disclosure from head and feeds
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );

// Disable XML-RPC completely to prevent brute-force amplification and pingback attacks
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'wp_headers', function( $headers ) {
    unset( $headers['X-Pingback'] );
    return $headers;
} );

// Restrict WP REST API User Enumeration (/wp-json/wp/v2/users) to Administrators only
add_filter( 'rest_endpoints', function( $endpoints ) {
    if ( ! current_user_can( 'manage_options' ) ) {
        if ( isset( $endpoints['/wp/v2/users'] ) ) {
            unset( $endpoints['/wp/v2/users'] );
        }
        if ( isset( $endpoints['/wp/v2/users/(?P<id>[\d]+)'] ) ) {
            unset( $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
        }
    }
    return $endpoints;
} );

// Block frontend ?author=N user enumeration scans
add_action( 'template_redirect', function() {
    if ( ! is_admin() && ( isset( $_GET['author'] ) || is_author() ) ) {
        wp_safe_redirect( home_url( '/profiles/' ), 301 );
        exit;
    }
}, 1 );

/**
 * Enqueue Theme Styles and Scripts.
 */
function sp_theme_enqueue_scripts() {
    wp_enqueue_style( 'dashicons' );
    wp_enqueue_style( 'sp-theme-main-style', get_stylesheet_uri(), array( 'dashicons' ), SP_THEME_VERSION );
    wp_enqueue_script( 'sp-theme-script', get_template_directory_uri() . '/assets/js/theme.js', array(), SP_THEME_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'sp_theme_enqueue_scripts' );

/**
 * Output Favicon (Site Icon) in Frontend, Admin Dashboard, and Login pages.
 */
function sp_theme_output_favicon() {
    if ( function_exists( 'has_site_icon' ) && has_site_icon() ) {
        return;
    }
    $png_logo = get_template_directory_uri() . '/assets/images/logo.png';
    echo '<link rel="icon" type="image/png" href="' . esc_url( $png_logo ) . '" />' . "\n";
    echo '<link rel="shortcut icon" href="' . esc_url( get_template_directory_uri() . '/favicon.ico' ) . '" />' . "\n";
    echo '<link rel="apple-touch-icon" href="' . esc_url( $png_logo ) . '" />' . "\n";
}
add_action( 'wp_head', 'sp_theme_output_favicon', 1 );
add_action( 'admin_head', 'sp_theme_output_favicon', 1 );
add_action( 'login_head', 'sp_theme_output_favicon', 1 );

/**
 * Fallback role helpers if the companion plugin is temporarily inactive.
 */
if ( ! function_exists( 'sp_can_register_profile' ) ) {
    function sp_can_register_profile( $user_id = 0 ) {
        if ( ! $user_id ) {
            $user_id = get_current_user_id();
        }
        if ( ! $user_id ) {
            return false;
        }
        $user = get_userdata( $user_id );
        if ( ! $user ) {
            return false;
        }
        $allowed_roles = array( 'administrator', 'editor', 'profile_creator' );
        if ( (bool) array_intersect( $allowed_roles, (array) $user->roles ) || user_can( $user_id, 'manage_options' ) ) {
            return true;
        }
        if ( ! in_array( 'profile_editor', (array) $user->roles, true ) && user_can( $user_id, 'edit_others_posts' ) ) {
            return true;
        }
        return false;
    }
}

if ( ! function_exists( 'sp_can_edit_all_profiles' ) ) {
    function sp_can_edit_all_profiles( $user_id = 0 ) {
        return sp_can_register_profile( $user_id );
    }
}

if ( ! function_exists( 'sp_can_edit_profile' ) ) {
    function sp_can_edit_profile( $post_id, $user_id = 0 ) {
        if ( ! $user_id ) {
            $user_id = get_current_user_id();
        }
        if ( ! $user_id ) {
            return false;
        }
        if ( sp_can_edit_all_profiles( $user_id ) ) {
            return true;
        }
        $post_obj = get_post( $post_id );
        if ( ! $post_obj || 'staff_profile' !== $post_obj->post_type ) {
            return false;
        }
        $is_owner = ( (int) $post_obj->post_author === (int) $user_id );
        if ( ! $is_owner ) {
            $inst_email = get_post_meta( $post_id, '_staff_institutional_email', true );
            $user_obj   = get_userdata( $user_id );
            if ( $user_obj && ! empty( $inst_email ) && strtolower( $user_obj->user_email ) === strtolower( $inst_email ) ) {
                $is_owner = true;
            }
        }
        if ( ! $is_owner ) {
            return false;
        }
        if ( 1 === (int) get_option( 'sp_disable_owner_self_editing_global', 0 ) ) {
            return false;
        }
        if ( 'yes' === get_post_meta( $post_id, '_staff_self_editing_disabled', true ) ) {
            return false;
        }
        return true;
    }
}

/**
 * Helper to get the fallback hero image URL.
 */
if ( ! function_exists( 'sp_get_default_hero_image_url' ) ) {
    function sp_get_default_hero_image_url() {
        return get_template_directory_uri() . '/assets/images/hero-bg.svg';
    }
}

/**
 * Helper to get the institution logo URL (Custom Logo from Customizer, or dummy placeholder logo).
 */
if ( ! function_exists( 'sp_get_logo_url' ) ) {
    function sp_get_logo_url() {
        $custom_logo_id = get_theme_mod( 'custom_logo' );
        if ( $custom_logo_id ) {
            $logo_src = wp_get_attachment_image_url( $custom_logo_id, 'full' );
            if ( ! empty( $logo_src ) ) {
                return $logo_src;
            }
        }
        return get_template_directory_uri() . '/assets/images/logo.svg';
    }
}

/**
 * Helper to retrieve sanitized client IP.
 * Uses REMOTE_ADDR directly to prevent X-Forwarded-For spoofing attacks.
 */
if ( ! function_exists( 'sp_get_client_ip' ) ) {
    function sp_get_client_ip() {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '127.0.0.1';
    }
}

/**
 * Custom Role-Based Login Redirection:
 * - Administrators -> WordPress Dashboard (/wp-admin/)
 * - Staff / Profile Creators -> Frontend Profile Edit Page (/edit-profile/)
 */
function sp_custom_login_redirect( $redirect_to, $request, $user ) {
    if ( isset( $user->roles ) && is_array( $user->roles ) ) {
        if ( in_array( 'administrator', $user->roles, true ) ) {
            return admin_url();
        } else {
            return home_url( '/edit-profile/' );
        }
    }
    return $redirect_to;
}
add_filter( 'login_redirect', 'sp_custom_login_redirect', 10, 3 );

/**
 * Helper to build rate limit key based on canonical username and IP.
 */
if ( ! function_exists( 'sp_get_rate_limit_key' ) ) {
    function sp_get_rate_limit_key( $username = '' ) {
        $ip  = function_exists( 'sp_get_client_ip' ) ? sp_get_client_ip() : ( $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1' );
        $raw = trim( (string) $username );
        if ( empty( $raw ) ) {
            return md5( 'anon_' . $ip );
        }

        $resolved_user = false;
        if ( is_email( $raw ) ) {
            $resolved_user = get_user_by( 'email', $raw );
        }
        if ( ! $resolved_user ) {
            $resolved_user = get_user_by( 'login', $raw );
        }

        $canonical = $resolved_user ? strtolower( $resolved_user->user_login ) : sanitize_user( strtolower( $raw ) );
        if ( empty( $canonical ) ) {
            return md5( 'anon_' . $ip );
        }
        return md5( $canonical . '_' . $ip );
    }
}

/**
 * Rate Limiting Check (Priority 5 on authenticate).
 */
function sp_check_login_rate_limit( $user, $username, $password ) {
    if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $username ) ) {
        return $user;
    }

    $limit_key     = sp_get_rate_limit_key( $username );
    $lockout_until = get_transient( 'sp_login_lockout_' . $limit_key );

    if ( $lockout_until ) {
        $mins           = max( 1, ceil( ( $lockout_until - time() ) / 60 ) );
        $support_office = sp_theme_setting( 'support_office', 'IT Support Office' );
        return new WP_Error(
            'sp_ip_locked',
            sprintf(
                __( 'Security Notice: Too many consecutive failed login attempts for "%1$s". Access for this account is temporarily locked for %2$d minute(s). Please try again later or contact %3$s.', 'staff-profiles-theme' ),
                esc_html( $username ),
                $mins,
                esc_html( $support_office )
            )
        );
    }
    return $user;
}
add_filter( 'authenticate', 'sp_check_login_rate_limit', 5, 3 );

/**
 * Intercept failed logins and record failures per targeted account and IP.
 */
function sp_intercept_failed_login( $user, $username, $password ) {
    if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && is_wp_error( $user ) ) {
        $safe_username  = sanitize_text_field( wp_unslash( $username ) );
        $limit_key      = sp_get_rate_limit_key( $username );
        $support_office = sp_theme_setting( 'support_office', 'IT Support Office' );

        if ( 'sp_ip_locked' !== $user->get_error_code() ) {
            $fails = (int) get_transient( 'sp_login_fails_' . $limit_key );
            $fails++;
            if ( $fails >= 5 ) {
                set_transient( 'sp_login_lockout_' . $limit_key, time() + 900, 900 );
                delete_transient( 'sp_login_fails_' . $limit_key );
                $user = new WP_Error(
                    'sp_ip_locked',
                    sprintf(
                        __( 'Security Notice: 5 consecutive failed login attempts detected for "%1$s". Access for this account is temporarily locked for 15 minutes. Please wait before retrying or contact %2$s.', 'staff-profiles-theme' ),
                        esc_html( $safe_username ?: 'this account' ),
                        esc_html( $support_office )
                    )
                );
            } else {
                set_transient( 'sp_login_fails_' . $limit_key, $fails, 900 );
            }
        }

        if ( 'sp_ip_locked' === $user->get_error_code() ) {
            $err_msg = $user->get_error_message();
        } else {
            $err_msg = __( '<strong>Authentication Failed:</strong> Invalid username/email or password. Please verify your credentials and try again.', 'staff-profiles-theme' );
        }

        set_transient( 'sp_login_err_' . $limit_key, $err_msg, 60 );

        $redirect_url = add_query_arg( array(
            'login' => 'failed',
            'user'  => rawurlencode( $safe_username ),
        ), home_url( '/login/' ) );

        wp_safe_redirect( $redirect_url );
        exit;
    }
    return $user;
}
add_filter( 'authenticate', 'sp_intercept_failed_login', 101, 3 );

/**
 * Clear rate limit counters upon successful login.
 */
function sp_clear_login_rate_limits( $user_login, $user ) {
    $limit_key = sp_get_rate_limit_key( $user_login );
    delete_transient( 'sp_login_fails_' . $limit_key );
    delete_transient( 'sp_login_lockout_' . $limit_key );
    delete_transient( 'sp_login_err_' . $limit_key );
}
add_action( 'wp_login', 'sp_clear_login_rate_limits', 10, 2 );

/**
 * Optional self-service password reset lockdown (configurable in Institution Setup).
 */
function sp_is_password_reset_disabled() {
    if ( function_exists( 'sp_get_institution_settings' ) ) {
        $settings = sp_get_institution_settings();
        return ! empty( $settings['disable_password_reset'] );
    }
    return true;
}

add_filter( 'allow_password_reset', function( $allow ) {
    return sp_is_password_reset_disabled() ? false : $allow;
} );

function sp_disable_lost_password_url( $lostpassword_url, $redirect ) {
    if ( sp_is_password_reset_disabled() ) {
        return home_url( '/login/?notice=no_reset' );
    }
    return $lostpassword_url;
}
add_filter( 'lostpassword_url', 'sp_disable_lost_password_url', 10, 2 );

function sp_block_lost_password_screen() {
    if ( sp_is_password_reset_disabled() && isset( $_GET['action'] ) && in_array( $_GET['action'], array( 'lostpassword', 'retrievepassword' ), true ) ) {
        wp_safe_redirect( home_url( '/login/?notice=no_reset' ) );
        exit;
    }
}
add_action( 'login_init', 'sp_block_lost_password_screen' );

/**
 * Default fallback menu when no menu has been configured in WP Admin yet.
 */
function sp_default_primary_menu() {
    ?>
    <ul class="sp-menu-list">
        <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'staff-profiles-theme' ); ?></a></li>
        <li><a href="<?php echo esc_url( home_url( '/profiles/' ) ); ?>"><?php esc_html_e( 'Staff Directory', 'staff-profiles-theme' ); ?></a></li>
        <?php if ( sp_can_register_profile() ) : ?>
            <li><a href="<?php echo esc_url( home_url( '/register-profile/' ) ); ?>"><?php esc_html_e( 'Register Profile', 'staff-profiles-theme' ); ?></a></li>
        <?php endif; ?>
        <?php if ( is_user_logged_in() ) : ?>
            <li><a href="<?php echo esc_url( home_url( '/edit-profile/' ) ); ?>"><?php esc_html_e( 'My Portal', 'staff-profiles-theme' ); ?></a></li>
        <?php endif; ?>
    </ul>
    <?php
}
