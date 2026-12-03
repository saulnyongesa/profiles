<?php
/**
 * Standalone Staff Profiles Directory Page Gateway
 * Works on any server configuration, including Apache with AllowOverride None.
 */
define( 'WP_USE_THEMES', true );
require_once dirname( __DIR__ ) . '/wp-load.php';

$template = locate_template( array( 'page-profiles.php' ) );
if ( ! empty( $template ) ) {
    include $template;
} else {
    include dirname( __DIR__ ) . '/wp-content/themes/staff-profiles-theme/page-profiles.php';
}
