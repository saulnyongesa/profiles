<?php
/**
 * Header template for Staff Profiles Theme
 *
 * @package Staff_Profiles_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$inst_name       = sp_theme_setting( 'institution_name', 'Staff Profiles Website' );
$inst_tagline    = sp_theme_setting( 'institution_tagline', 'Staff & Academic Directory' );
$support_office  = sp_theme_setting( 'support_office', 'IT Support Office' );
$main_web_url    = sp_theme_setting( 'main_website_url', '' );
$staff_portal    = sp_theme_setting( 'staff_portal_url', '' );
$request_prof    = sp_theme_setting( 'request_profile_url', '' );
$social_facebook = sp_theme_setting( 'social_facebook', '' );
$social_linkedin = sp_theme_setting( 'social_linkedin', '' );
$social_x        = sp_theme_setting( 'social_x', '' );
$social_whatsapp = sp_theme_setting( 'social_whatsapp', '' );
$has_socials     = ! empty( $social_facebook ) || ! empty( $social_linkedin ) || ! empty( $social_x ) || ! empty( $social_whatsapp );
$logo_url        = sp_get_logo_url();
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="profile" href="https://gmpg.org/xfn/11">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<div id="page" class="sp-site-wrapper">

    <!-- Top Utility Bar -->
    <div class="sp-topbar">
        <div class="sp-container sp-topbar-inner">
            <?php if ( $has_socials ) : ?>
                <div class="sp-topbar-social" aria-label="<?php esc_attr_e( 'Official Social Media Channels', 'staff-profiles-theme' ); ?>">
                    <?php if ( ! empty( $social_facebook ) ) : ?>
                        <a href="<?php echo esc_url( $social_facebook ); ?>" target="_blank" rel="noopener noreferrer" class="sp-social-icon-btn sp-social-fb" title="Facebook" aria-label="Facebook">
                            <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor" aria-hidden="true"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                        </a>
                    <?php endif; ?>
                    <?php if ( ! empty( $social_linkedin ) ) : ?>
                        <a href="<?php echo esc_url( $social_linkedin ); ?>" target="_blank" rel="noopener noreferrer" class="sp-social-icon-btn sp-social-linkedin" title="LinkedIn" aria-label="LinkedIn">
                            <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor" aria-hidden="true"><path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z"/></svg>
                        </a>
                    <?php endif; ?>
                    <?php if ( ! empty( $social_x ) ) : ?>
                        <a href="<?php echo esc_url( $social_x ); ?>" target="_blank" rel="noopener noreferrer" class="sp-social-icon-btn sp-social-x" title="X" aria-label="X">
                            <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                        </a>
                    <?php endif; ?>
                    <?php if ( ! empty( $social_whatsapp ) ) : ?>
                        <a href="<?php echo esc_url( $social_whatsapp ); ?>" target="_blank" rel="noopener noreferrer" class="sp-social-icon-btn sp-social-whatsapp" title="WhatsApp" aria-label="WhatsApp">
                            <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor" aria-hidden="true"><path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2m.01 1.67c2.2 0 4.26.86 5.82 2.42a8.225 8.225 0 0 1 2.41 5.83c0 4.54-3.7 8.24-8.24 8.24-1.48 0-2.93-.4-4.2-1.15l-.3-.18-3.12.82.83-3.04-.2-.31a8.196 8.196 0 0 1-1.26-4.38c0-4.54 3.7-8.24 8.24-8.24M8.53 7.33c-.16 0-.37.06-.56.28-.19.21-.74.72-.74 1.76s.76 2.05.86 2.19c.11.14 1.46 2.3 3.6 3.19.51.21.91.34 1.22.44.51.16.98.14 1.35.08.41-.06 1.27-.52 1.45-1.02.18-.51.18-.94.12-1.03-.05-.09-.2-.15-.42-.26-.22-.11-1.3-.64-1.5-.72-.2-.07-.35-.11-.5.11-.15.22-.59.72-.72.87-.13.15-.26.17-.48.06-.22-.11-.93-.34-1.77-1.09-.65-.58-1.09-1.3-1.22-1.52-.13-.22-.01-.34.1-.45.1-.1.22-.26.33-.39.11-.13.15-.22.22-.37.07-.15.04-.28-.02-.39-.06-.11-.53-1.27-.72-1.74-.19-.46-.38-.4-.52-.4h-.35z"/></svg>
                        </a>
                    <?php endif; ?>
                </div>
            <?php else : ?>
                <div class="sp-topbar-motto">
                    <span><?php echo esc_html( $inst_tagline ); ?></span>
                </div>
            <?php endif; ?>

            <div class="sp-topbar-links">
                <?php if ( ! empty( $main_web_url ) ) : ?>
                    <a href="<?php echo esc_url( $main_web_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $inst_name ); ?> <?php esc_html_e( 'Home', 'staff-profiles-theme' ); ?></a>
                <?php endif; ?>
                <?php if ( ! empty( $staff_portal ) ) : ?>
                    <a href="<?php echo esc_url( $staff_portal ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Staff Portal', 'staff-profiles-theme' ); ?></a>
                <?php endif; ?>
                <?php if ( is_user_logged_in() ) : ?>
                    <a href="<?php echo esc_url( home_url( '/edit-profile/' ) ); ?>"><?php esc_html_e( 'My Portal', 'staff-profiles-theme' ); ?></a>
                    <a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Log Out', 'staff-profiles-theme' ); ?></a>
                <?php else : ?>
                    <a href="<?php echo esc_url( home_url( '/login/' ) ); ?>"><?php esc_html_e( 'Staff Login', 'staff-profiles-theme' ); ?></a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Main Branding Header -->
    <header class="sp-site-header">
        <div class="sp-container sp-header-inner">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="sp-brand">
                <img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $inst_name . ' Logo' ); ?>" class="sp-logo-img" />
                <div class="sp-brand-text">
                    <h1><?php echo esc_html( strtoupper( $inst_name ) ); ?></h1>
                    <p class="sp-tagline"><?php echo esc_html( $inst_tagline ); ?></p>
                </div>
            </a>

            <!-- Register Profile CTA: Only visible to authorized logged-in staff or admins -->
            <?php if ( function_exists( 'sp_can_register_profile' ) && sp_can_register_profile() ) : ?>
                <div class="sp-header-contact-hint">
                    <a href="<?php echo esc_url( home_url( '/register-profile/' ) ); ?>" class="sp-btn sp-btn-red">
                        <i class="dashicons dashicons-plus-alt2"></i> <?php esc_html_e( 'Register Profile', 'staff-profiles-theme' ); ?>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </header>

    <!-- Main Navigation Bar -->
    <nav class="sp-main-nav" aria-label="<?php esc_attr_e( 'Primary Navigation', 'staff-profiles-theme' ); ?>">
        <div class="sp-container sp-nav-inner">
            <div class="sp-mobile-nav-label">
                <i class="dashicons dashicons-groups"></i>
                <span><?php esc_html_e( 'Staff Directory', 'staff-profiles-theme' ); ?></span>
            </div>

            <button type="button"
                    class="sp-menu-toggle"
                    id="spMobileMenuBtn"
                    aria-label="<?php esc_attr_e( 'Open navigation menu', 'staff-profiles-theme' ); ?>"
                    aria-expanded="false"
                    aria-controls="spMobileDrawer">
                <span class="sp-menu-toggle-bars" aria-hidden="true">
                    <span></span>
                    <span></span>
                    <span></span>
                </span>
                <span class="sp-menu-toggle-text"><?php esc_html_e( 'Menu', 'staff-profiles-theme' ); ?></span>
            </button>

            <?php
            if ( has_nav_menu( 'primary' ) ) {
                wp_nav_menu( array(
                    'theme_location' => 'primary',
                    'menu_class'     => 'sp-menu-list',
                    'container'      => false,
                    'fallback_cb'    => 'sp_default_primary_menu',
                ) );
            } else {
                sp_default_primary_menu();
            }
            ?>

            <?php if ( ! empty( $request_prof ) ) : ?>
                <div class="sp-nav-cta">
                    <a href="<?php echo esc_url( $request_prof ); ?>" target="_blank" rel="noopener noreferrer" class="sp-btn sp-btn-red" style="padding: 7px 16px; font-size: 13px;">
                        <i class="dashicons dashicons-welcome-write-blog"></i> <?php esc_html_e( 'Request Staff Profile', 'staff-profiles-theme' ); ?>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </nav>

    <!-- Mobile Navigation Drawer Overlay -->
    <div id="spDrawerBackdrop" class="sp-drawer-backdrop" aria-hidden="true"></div>

    <aside id="spMobileDrawer"
           class="sp-mobile-drawer"
           role="dialog"
           aria-modal="true"
           aria-label="<?php esc_attr_e( 'Mobile Navigation Menu', 'staff-profiles-theme' ); ?>"
           aria-hidden="true"
           tabindex="-1">

        <div class="sp-drawer-header">
            <div class="sp-drawer-brand">
                <img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $inst_name . ' Logo' ); ?>" class="sp-drawer-logo" />
                <div class="sp-drawer-brand-text">
                    <span class="sp-drawer-title"><?php echo esc_html( strtoupper( $inst_name ) ); ?></span>
                    <span class="sp-drawer-subtitle"><?php echo esc_html( $inst_tagline ); ?></span>
                </div>
            </div>
            <button type="button"
                    id="spDrawerCloseBtn"
                    class="sp-drawer-close-btn"
                    aria-label="<?php esc_attr_e( 'Close navigation menu', 'staff-profiles-theme' ); ?>">
                <svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <div class="sp-drawer-body">
            <div class="sp-drawer-section">
                <span class="sp-drawer-section-label"><?php esc_html_e( 'Directory Navigation', 'staff-profiles-theme' ); ?></span>
                <ul class="sp-drawer-menu-list">
                    <li>
                        <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="<?php echo is_front_page() ? 'current' : ''; ?>">
                            <i class="dashicons dashicons-admin-home"></i>
                            <span><?php esc_html_e( 'Home', 'staff-profiles-theme' ); ?></span>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo esc_url( home_url( '/profiles/' ) ); ?>" class="<?php echo is_page( 'profiles' ) ? 'current' : ''; ?>">
                            <i class="dashicons dashicons-groups"></i>
                            <span><?php esc_html_e( 'Staff Directory', 'staff-profiles-theme' ); ?></span>
                        </a>
                    </li>
                    <?php if ( function_exists( 'sp_can_register_profile' ) && sp_can_register_profile() ) : ?>
                        <li>
                            <a href="<?php echo esc_url( home_url( '/register-profile/' ) ); ?>" class="<?php echo is_page( 'register-profile' ) ? 'current' : ''; ?>">
                                <i class="dashicons dashicons-plus-alt2"></i>
                                <span><?php esc_html_e( 'Register Profile', 'staff-profiles-theme' ); ?></span>
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if ( is_user_logged_in() ) : ?>
                        <li>
                            <a href="<?php echo esc_url( home_url( '/edit-profile/' ) ); ?>" class="<?php echo is_page( 'edit-profile' ) ? 'current' : ''; ?>">
                                <i class="dashicons dashicons-id-alt"></i>
                                <span><?php esc_html_e( 'My Portal / Edit Profile', 'staff-profiles-theme' ); ?></span>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>

            <?php if ( ! empty( $request_prof ) ) : ?>
                <div class="sp-drawer-cta-wrap">
                    <a href="<?php echo esc_url( $request_prof ); ?>" target="_blank" rel="noopener noreferrer" class="sp-btn sp-btn-red sp-drawer-cta-btn">
                        <i class="dashicons dashicons-welcome-write-blog"></i> <?php esc_html_e( 'Request Staff Profile', 'staff-profiles-theme' ); ?> &nearr;
                    </a>
                </div>
            <?php endif; ?>

            <div class="sp-drawer-section">
                <span class="sp-drawer-section-label"><?php esc_html_e( 'Portals & Account', 'staff-profiles-theme' ); ?></span>
                <ul class="sp-drawer-menu-list sp-drawer-portal-list">
                    <?php if ( ! empty( $main_web_url ) ) : ?>
                        <li>
                            <a href="<?php echo esc_url( $main_web_url ); ?>" target="_blank" rel="noopener noreferrer">
                                <i class="dashicons dashicons-external"></i>
                                <span><?php echo esc_html( $inst_name ); ?> <?php esc_html_e( 'Main Site', 'staff-profiles-theme' ); ?></span>
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if ( ! empty( $staff_portal ) ) : ?>
                        <li>
                            <a href="<?php echo esc_url( $staff_portal ); ?>" target="_blank" rel="noopener noreferrer">
                                <i class="dashicons dashicons-welcome-learn-more"></i>
                                <span><?php esc_html_e( 'Staff Portal', 'staff-profiles-theme' ); ?></span>
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if ( is_user_logged_in() ) : ?>
                        <li>
                            <a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>" class="sp-drawer-logout-item">
                                <i class="dashicons dashicons-no-alt"></i>
                                <span><?php esc_html_e( 'Log Out', 'staff-profiles-theme' ); ?></span>
                            </a>
                        </li>
                    <?php else : ?>
                        <li>
                            <a href="<?php echo esc_url( home_url( '/login/' ) ); ?>" class="sp-drawer-login-item">
                                <i class="dashicons dashicons-admin-users"></i>
                                <span><?php esc_html_e( 'Staff Login', 'staff-profiles-theme' ); ?></span>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="sp-drawer-support-card">
                <div class="sp-drawer-support-header">
                    <i class="dashicons dashicons-info"></i>
                    <strong><?php esc_html_e( 'Need Profile Updates?', 'staff-profiles-theme' ); ?></strong>
                </div>
                <p>
                    <?php printf( esc_html__( 'Contact %s or your designated departmental Profile Creator to submit updates.', 'staff-profiles-theme' ), esc_html( $support_office ) ); ?>
                </p>
            </div>

            <?php if ( $has_socials ) : ?>
                <div class="sp-drawer-social-wrap">
                    <span class="sp-drawer-section-label"><?php esc_html_e( 'Official Social Channels', 'staff-profiles-theme' ); ?></span>
                    <div class="sp-drawer-social-icons">
                        <?php if ( ! empty( $social_facebook ) ) : ?>
                            <a href="<?php echo esc_url( $social_facebook ); ?>" target="_blank" rel="noopener noreferrer" class="sp-social-icon-btn sp-social-fb" title="Facebook" aria-label="Facebook">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                            </a>
                        <?php endif; ?>
                        <?php if ( ! empty( $social_linkedin ) ) : ?>
                            <a href="<?php echo esc_url( $social_linkedin ); ?>" target="_blank" rel="noopener noreferrer" class="sp-social-icon-btn sp-social-linkedin" title="LinkedIn" aria-label="LinkedIn">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z"/></svg>
                            </a>
                        <?php endif; ?>
                        <?php if ( ! empty( $social_x ) ) : ?>
                            <a href="<?php echo esc_url( $social_x ); ?>" target="_blank" rel="noopener noreferrer" class="sp-social-icon-btn sp-social-x" title="X" aria-label="X">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                            </a>
                        <?php endif; ?>
                        <?php if ( ! empty( $social_whatsapp ) ) : ?>
                            <a href="<?php echo esc_url( $social_whatsapp ); ?>" target="_blank" rel="noopener noreferrer" class="sp-social-icon-btn sp-social-whatsapp" title="WhatsApp" aria-label="WhatsApp">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2m.01 1.67c2.2 0 4.26.86 5.82 2.42a8.225 8.225 0 0 1 2.41 5.83c0 4.54-3.7 8.24-8.24 8.24-1.48 0-2.93-.4-4.2-1.15l-.3-.18-3.12.82.83-3.04-.2-.31a8.196 8.196 0 0 1-1.26-4.38c0-4.54 3.7-8.24 8.24-8.24M8.53 7.33c-.16 0-.37.06-.56.28-.19.21-.74.72-.74 1.76s.76 2.05.86 2.19c.11.14 1.46 2.3 3.6 3.19.51.21.91.34 1.22.44.51.16.98.14 1.35.08.41-.06 1.27-.52 1.45-1.02.18-.51.18-.94.12-1.03-.05-.09-.2-.15-.42-.26-.22-.11-1.3-.64-1.5-.72-.2-.07-.35-.11-.5.11-.15.22-.59.72-.72.87-.13.15-.26.17-.48.06-.22-.11-.93-.34-1.77-1.09-.65-.58-1.09-1.3-1.22-1.52-.13-.22-.01-.34.1-.45.1-.1.22-.26.33-.39.11-.13.15-.22.22-.37.07-.15.04-.28-.02-.39-.06-.11-.53-1.27-.72-1.74-.19-.46-.38-.4-.52-.4h-.35z"/></svg>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </aside>

    <div id="content" class="sp-site-main">
