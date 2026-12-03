<?php
/**
 * Footer template for Staff Profiles Theme
 *
 * @package Staff_Profiles_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$inst_name      = sp_theme_setting( 'institution_name', 'Staff Profiles Website' );
$about_text     = sp_theme_setting( 'about_text', 'The Staff Profiles Website connects scholars, researchers, students, and partners with our staff and faculty members.' );
$address        = sp_theme_setting( 'default_address', 'P.O. Box 1234, City, Country' );
$contact_email  = sp_theme_setting( 'contact_email', 'info@example.edu' );
$contact_phone  = sp_theme_setting( 'contact_phone', '+1 234 567 8900' );
$support_office = sp_theme_setting( 'support_office', 'IT Support Office' );
$main_web_url   = sp_theme_setting( 'main_website_url', '' );
$staff_portal   = sp_theme_setting( 'staff_portal_url', '' );
$logo_url       = sp_get_logo_url();
?>
    </div><!-- #content -->

    <!-- Main Footer -->
    <footer class="sp-site-footer">
        <div class="sp-container">
            <div class="sp-footer-grid">

                <!-- Col 1: About Institution -->
                <div class="sp-footer-col">
                    <?php if ( ! empty( $logo_url ) ) : ?>
                        <div class="sp-footer-logo-wrap" style="margin-bottom: 12px;">
                            <a href="<?php echo esc_url( home_url( '/' ) ); ?>" style="display: inline-block; background: #ffffff; padding: 8px 14px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.18);">
                                <img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $inst_name . ' Logo' ); ?>" style="height: 54px; width: auto; display: block;" />
                            </a>
                        </div>
                    <?php endif; ?>
                    <h4><?php echo esc_html( $inst_name ); ?></h4>
                    <p><?php echo esc_html( $about_text ); ?></p>
                    <p>
                        <?php if ( ! empty( $address ) ) : ?>
                            <i class="dashicons dashicons-location"></i> <?php echo esc_html( $address ); ?><br>
                        <?php endif; ?>
                        <?php if ( ! empty( $contact_email ) ) : ?>
                            <i class="dashicons dashicons-email"></i> <a href="mailto:<?php echo esc_attr( $contact_email ); ?>" style="color:#ffffff; text-decoration:underline;"><?php echo esc_html( $contact_email ); ?></a><br>
                        <?php endif; ?>
                        <?php if ( ! empty( $contact_phone ) ) : ?>
                            <i class="dashicons dashicons-phone"></i> <?php echo esc_html( $contact_phone ); ?>
                        <?php endif; ?>
                    </p>
                </div>

                <!-- Col 2: Quick Links -->
                <div class="sp-footer-col">
                    <h4><?php esc_html_e( 'Quick Links', 'staff-profiles-theme' ); ?></h4>
                    <ul class="sp-footer-links">
                        <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Directory Home', 'staff-profiles-theme' ); ?></a></li>
                        <li><a href="<?php echo esc_url( home_url( '/profiles/' ) ); ?>"><?php esc_html_e( 'Staff Profiles', 'staff-profiles-theme' ); ?></a></li>
                        <?php if ( function_exists( 'sp_can_register_profile' ) && sp_can_register_profile() ) : ?>
                            <li><a href="<?php echo esc_url( home_url( '/register-profile/' ) ); ?>"><?php esc_html_e( 'Register Profile', 'staff-profiles-theme' ); ?></a></li>
                        <?php endif; ?>
                        <?php if ( is_user_logged_in() ) : ?>
                            <li><a href="<?php echo esc_url( home_url( '/edit-profile/' ) ); ?>"><?php esc_html_e( 'Self-Editing Portal', 'staff-profiles-theme' ); ?></a></li>
                        <?php endif; ?>
                        <?php if ( ! empty( $main_web_url ) ) : ?>
                            <li><a href="<?php echo esc_url( $main_web_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Main Website', 'staff-profiles-theme' ); ?></a></li>
                        <?php endif; ?>
                        <?php if ( ! empty( $staff_portal ) ) : ?>
                            <li><a href="<?php echo esc_url( $staff_portal ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Staff Portal', 'staff-profiles-theme' ); ?></a></li>
                        <?php endif; ?>
                    </ul>
                </div>

                <!-- Col 3: Support & Resources -->
                <div class="sp-footer-col">
                    <h4><?php esc_html_e( 'Resources', 'staff-profiles-theme' ); ?></h4>
                    <ul class="sp-footer-links">
                        <li><a href="<?php echo esc_url( home_url( '/profiles/' ) ); ?>"><?php esc_html_e( 'Browse Faculty & Staff', 'staff-profiles-theme' ); ?></a></li>
                        <li><a href="<?php echo esc_url( home_url( '/login/' ) ); ?>"><?php esc_html_e( 'Staff Sign-In', 'staff-profiles-theme' ); ?></a></li>
                        <?php if ( current_user_can( 'manage_options' ) ) : ?>
                            <li><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=staff_profile&page=sp-institution-setup' ) ); ?>"><?php esc_html_e( 'Institution Setup', 'staff-profiles-theme' ); ?></a></li>
                        <?php endif; ?>
                    </ul>
                </div>

                <!-- Col 4: Staff Portal Standalone Link -->
                <div class="sp-footer-col">
                    <h4><?php esc_html_e( 'Staff Portal', 'staff-profiles-theme' ); ?></h4>
                    <p>
                        <?php esc_html_e( 'Authorized staff and faculty can sign in to update biographies, manage publications, and maintain teaching schedules.', 'staff-profiles-theme' ); ?>
                    </p>
                    <div style="margin-top: 18px;">
                        <?php if ( is_user_logged_in() ) : ?>
                            <a href="<?php echo esc_url( home_url( '/edit-profile/' ) ); ?>" class="sp-btn sp-btn-red" style="padding: 10px 20px; width: 100%;">
                                <i class="dashicons dashicons-admin-users"></i> <?php esc_html_e( 'Manage My Profile', 'staff-profiles-theme' ); ?>
                            </a>
                        <?php else : ?>
                            <a href="<?php echo esc_url( home_url( '/login/' ) ); ?>" class="sp-btn sp-btn-red" style="padding: 10px 20px; width: 100%;">
                                <i class="dashicons dashicons-lock"></i> <?php esc_html_e( 'Staff Login', 'staff-profiles-theme' ); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </div>

        <!-- Bottom Copyright Bar -->
        <div class="sp-copyright-bar">
            <div class="sp-container sp-copyright-inner">
                <div>
                    &copy; <?php echo esc_html( date( 'Y' ) ); ?> <strong><?php echo esc_html( $inst_name ); ?></strong>. <?php esc_html_e( 'All Rights Reserved.', 'staff-profiles-theme' ); ?>
                </div>
                <div>
                    <?php printf( esc_html__( 'Managed by %s', 'staff-profiles-theme' ), esc_html( $support_office ) ); ?>
                </div>
            </div>
        </div>
    </footer>

</div><!-- #page -->

<?php wp_footer(); ?>
</body>
</html>
