<?php
/**
 * Standalone Login Page Gateway
 * Works on any server configuration, including Apache with AllowOverride None.
 */
define( 'WP_USE_THEMES', true );
require_once dirname( __DIR__ ) . '/wp-load.php';

if ( is_user_logged_in() ) {
    $current_user = wp_get_current_user();
    if ( in_array( 'administrator', (array) $current_user->roles, true ) ) {
        wp_safe_redirect( admin_url() );
        exit;
    } else {
        wp_safe_redirect( home_url( '/edit-profile/' ) );
        exit;
    }
}

$template = locate_template( array( 'page-login.php' ) );
if ( ! empty( $template ) ) {
    include $template;
} else {
    include dirname( __DIR__ ) . '/wp-content/themes/staff-profiles-theme/page-login.php';
}
