<?php
/**
 * The base configuration for WordPress - Staff Profiles Website
 *
 * Copy this file to "wp-config.php" and fill in your database settings and
 * authentication salts before running the WordPress installer.
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'database_name_here' );

/** Database username */
define( 'DB_USER', 'username_here' );

/** Database password */
define( 'DB_PASSWORD', 'password_here' );

/** Database hostname */
define( 'DB_HOST', 'localhost' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8mb4' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',         'put your unique phrase here' );
define( 'SECURE_AUTH_KEY',  'put your unique phrase here' );
define( 'LOGGED_IN_KEY',    'put your unique phrase here' );
define( 'NONCE_KEY',        'put your unique phrase here' );
define( 'AUTH_SALT',        'put your unique phrase here' );
define( 'SECURE_AUTH_SALT', 'put your unique phrase here' );
define( 'LOGGED_IN_SALT',   'put your unique phrase here' );
define( 'NONCE_SALT',       'put your unique phrase here' );

/**#@-*/

$table_prefix = 'wp_';

define( 'WP_DEBUG', false );
define( 'WP_DEBUG_DISPLAY', false );
define( 'DISALLOW_FILE_EDIT', true );
define( 'WP_DEFAULT_THEME', 'staff-profiles-theme' );

/* Add any custom values between this line and the "stop editing" line. */

/**
 * Dynamic URL Detection:
 * Automatically adapts WP_HOME and WP_SITEURL to any domain or subdirectory.
 */
if ( isset( $_SERVER['HTTP_HOST'] ) ) {
    $http_protocol = ( ( ! empty( $_SERVER['HTTPS'] ) && 'off' !== $_SERVER['HTTPS'] ) ||
                       ( ! empty( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) && 'https' === $_SERVER['HTTP_X_FORWARDED_PROTO'] ) ||
                       ( ! empty( $_SERVER['HTTP_X_FORWARDED_SSL'] ) && 'on' === $_SERVER['HTTP_X_FORWARDED_SSL'] ) ) ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];

    $doc_root = isset( $_SERVER['DOCUMENT_ROOT'] ) ? realpath( $_SERVER['DOCUMENT_ROOT'] ) : '';
    $app_dir  = realpath( __DIR__ );
    $subpath  = '';
    if ( $doc_root && $app_dir && 0 === strpos( $app_dir, $doc_root ) ) {
        $subpath = substr( $app_dir, strlen( $doc_root ) );
    }
    $subpath = '/' . trim( str_replace( '\\', '/', (string) $subpath ), '/' );
    if ( '/' === $subpath ) {
        $subpath = '';
    }

    $current_url = $http_protocol . $host . $subpath;
    if ( ! defined( 'WP_HOME' ) ) {
        define( 'WP_HOME', $current_url );
    }
    if ( ! defined( 'WP_SITEURL' ) ) {
        define( 'WP_SITEURL', $current_url );
    }
}

/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
    define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
