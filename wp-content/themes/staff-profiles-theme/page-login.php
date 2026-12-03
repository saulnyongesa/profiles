<?php
/**
 * Template Name: Staff Portal Login
 * Description: Dedicated standalone login page for staff and administrators.
 *
 * @package Staff_Profiles_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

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

$inst_name        = sp_theme_setting( 'institution_name', 'Staff Profiles Website' );
$support_office   = sp_theme_setting( 'support_office', 'IT Support Office' );
$reset_disabled   = function_exists( 'sp_is_password_reset_disabled' ) ? sp_is_password_reset_disabled() : true;

$login_failed = isset( $_GET['login'] ) && 'failed' === $_GET['login'];
$failed_user  = isset( $_GET['user'] ) ? sanitize_text_field( wp_unslash( $_GET['user'] ) ) : '';
$notice_code  = isset( $_GET['notice'] ) ? sanitize_key( wp_unslash( $_GET['notice'] ) ) : '';

$is_locked    = false;
$lockout_mins = 0;
$limit_key    = function_exists( 'sp_get_rate_limit_key' ) ? sp_get_rate_limit_key( $failed_user ) : '';
if ( ! empty( $failed_user ) && ! empty( $limit_key ) ) {
    $lockout_time = get_transient( 'sp_login_lockout_' . $limit_key );
    if ( $lockout_time ) {
        $is_locked    = true;
        $lockout_mins = max( 1, ceil( ( $lockout_time - time() ) / 60 ) );
    }
}

$error_message = '';

if ( $login_failed ) {
    if ( ! empty( $limit_key ) ) {
        $cached_err = get_transient( 'sp_login_err_' . $limit_key );
        if ( $cached_err ) {
            delete_transient( 'sp_login_err_' . $limit_key );
            $error_message = $cached_err;
        }
    }
    if ( empty( $error_message ) ) {
        $error_message = __( '<strong>Authentication Failed:</strong> Invalid institutional username/email or password. Please verify your credentials and try again.', 'staff-profiles-theme' );
    }
}

get_header();
?>

<div class="sp-login-page-wrap">
    <div class="sp-container">
        <div class="sp-standalone-login-card">

            <div class="sp-login-card-header">
                <img src="<?php echo esc_url( sp_get_logo_url() ); ?>" alt="<?php echo esc_attr( $inst_name . ' Logo' ); ?>" class="sp-login-logo" />
                <h1 class="sp-login-title"><?php esc_html_e( 'Staff & Faculty Portal', 'staff-profiles-theme' ); ?></h1>
                <p class="sp-login-subtitle"><?php esc_html_e( 'Sign in to manage your profile, publications, and teaching courses.', 'staff-profiles-theme' ); ?></p>
            </div>

            <?php if ( $is_locked ) : ?>
                <div class="sp-alert sp-alert-error" style="margin-bottom: 22px; text-align: left;">
                    <div style="display:flex; align-items:flex-start; gap:10px;">
                        <span class="dashicons dashicons-shield-alt" style="color:var(--sp-accent, #980000); font-size:26px; width:26px; height:26px; flex-shrink:0; margin-top:2px;"></span>
                        <div>
                            <div style="font-weight:700; color:var(--sp-accent, #980000); font-size:15px; margin-bottom:6px;">
                                <?php esc_html_e( 'Security Lockout Active', 'staff-profiles-theme' ); ?>
                            </div>
                            <div style="font-size:13.5px; color:#7f1d1d; line-height:1.5; margin-bottom:8px;">
                                <?php printf( esc_html__( 'Too many consecutive failed login attempts detected. Access is temporarily locked for %d minute(s) to protect institutional accounts.', 'staff-profiles-theme' ), $lockout_mins ); ?>
                            </div>
                            <div style="font-size:12.5px; color:#991b1b; border-top:1px solid #fecaca; padding-top:6px;">
                                <strong><?php esc_html_e( 'Need immediate assistance?', 'staff-profiles-theme' ); ?></strong> <?php printf( esc_html__( 'Contact %s.', 'staff-profiles-theme' ), '<strong>' . esc_html( $support_office ) . '</strong>' ); ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php elseif ( ! empty( $error_message ) ) : ?>
                <div class="sp-alert sp-alert-error" style="margin-bottom: 22px; text-align: left;">
                    <div style="display:flex; align-items:flex-start; gap:10px;">
                        <span class="dashicons dashicons-warning" style="color:var(--sp-accent, #980000); font-size:22px; width:22px; height:22px; flex-shrink:0; margin-top:2px;"></span>
                        <div>
                            <div style="font-weight:600; color:var(--sp-accent, #980000); margin-bottom:6px;">
                                <?php echo wp_kses_post( $error_message ); ?>
                            </div>
                            <div style="font-size:12.5px; color:#7f1d1d; border-top:1px solid #fecaca; padding-top:6px; line-height:1.4;">
                                <?php printf( esc_html__( 'If you have forgotten your password, please contact %s.', 'staff-profiles-theme' ), '<strong>' . esc_html( $support_office ) . '</strong>' ); ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ( 'no_reset' === $notice_code && ! $is_locked ) : ?>
                <div class="sp-alert sp-alert-warning" style="margin-bottom: 22px; text-align: left;">
                    <p style="margin: 0; font-size: 13px;">
                        <i class="dashicons dashicons-info" style="vertical-align: middle;"></i>
                        <strong><?php printf( esc_html__( 'Password self-reset is disabled. Please contact %s to verify your identity and request a password reset.', 'staff-profiles-theme' ), esc_html( $support_office ) ); ?></strong>
                    </p>
                </div>
            <?php endif; ?>

            <div class="sp-standalone-login-form">
                <?php
                wp_login_form( array(
                    'echo'           => true,
                    'redirect'       => home_url( '/edit-profile/' ),
                    'form_id'        => 'sp-standalone-loginform',
                    'label_username' => __( 'Institutional Username or Email', 'staff-profiles-theme' ),
                    'label_password' => __( 'Password', 'staff-profiles-theme' ),
                    'label_remember' => __( 'Keep me signed in', 'staff-profiles-theme' ),
                    'label_log_in'   => __( 'Sign In to Portal', 'staff-profiles-theme' ),
                    'value_username' => $failed_user,
                    'remember'       => true,
                ) );
                ?>
            </div>

            <div class="sp-login-card-footer">
                <?php if ( $reset_disabled ) : ?>
                    <p style="font-size: 12.5px; color: var(--sp-muted); margin: 0; line-height: 1.5;">
                        <i class="dashicons dashicons-lock" style="color: var(--sp-accent); vertical-align: middle; font-size: 16px;"></i>
                        <?php printf( esc_html__( 'Password self-reset is disabled. For password assistance, contact %s.', 'staff-profiles-theme' ), esc_html( $support_office ) ); ?>
                    </p>
                <?php else : ?>
                    <a href="<?php echo esc_url( wp_lostpassword_url() ); ?>" class="sp-forgot-link">
                        <?php esc_html_e( 'Forgot your password?', 'staff-profiles-theme' ); ?>
                    </a>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<?php
get_footer();
