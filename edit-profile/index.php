<?php
/**
 * Standalone Edit Profile Page Gateway
 * Works on any server configuration, including Apache with AllowOverride None.
 */
define( 'WP_USE_THEMES', true );
require_once dirname( __DIR__ ) . '/wp-load.php';

$template = locate_template( array( 'page-edit-profile.php' ) );
if ( ! empty( $template ) ) {
    include $template;
} else {
    include dirname( __DIR__ ) . '/wp-content/themes/staff-profiles-theme/page-edit-profile.php';
}
