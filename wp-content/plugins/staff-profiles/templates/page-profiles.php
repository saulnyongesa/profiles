<?php
/**
 * Template Name: All Staff Profiles Directory
 * Description: Dedicated page template for browsing all staff profiles with search and pagination.
 *
 * @package Staff_Profiles_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

$inst_name = function_exists( 'sp_theme_setting' ) ? sp_theme_setting( 'institution_name', 'Staff Profiles Website' ) : 'Staff Profiles Website';

// 1. Sanitize search and pagination parameters
$search_query = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
$current_page = max( 1, intval( $_GET['paged'] ?? ( get_query_var( 'paged' ) ?: ( get_query_var( 'page' ) ?: 1 ) ) ) );

// 2. Build Query Arguments
$staff_args = array(
    'post_type'      => 'staff_profile',
    'post_status'    => 'publish',
    'posts_per_page' => 12,
    'paged'          => $current_page,
    'orderby'        => 'title',
    'order'          => 'ASC',
);

// 3. Search across Name, Department, Position, and Institutional Email
if ( ! empty( $search_query ) ) {
    global $wpdb;
    $like = '%' . $wpdb->esc_like( $search_query ) . '%';

    $title_ids = $wpdb->get_col( $wpdb->prepare(
        "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'staff_profile' AND post_status = 'publish' AND post_title LIKE %s",
        $like
    ) );

    $meta_ids = $wpdb->get_col( $wpdb->prepare(
        "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key IN ('_staff_department', '_staff_position', '_staff_institutional_email') AND meta_value LIKE %s",
        $like
    ) );

    $matching_ids = array_unique( array_merge( (array) $title_ids, (array) $meta_ids ) );
    if ( empty( $matching_ids ) ) {
        $staff_args['post__in'] = array( 0 );
    } else {
        $staff_args['post__in'] = $matching_ids;
    }
}

$staff_query = new WP_Query( $staff_args );
$base_url    = home_url( '/profiles/' );
?>

<div class="sp-profiles-page-wrap">

    <!-- Header Banner -->
    <section class="sp-directory-banner" style="background: linear-gradient(135deg, var(--sp-primary-dark, #004d00) 0%, var(--sp-primary, #006400) 100%); color: #ffffff; padding: 45px 0 35px; border-bottom: 3px solid var(--sp-primary-dark, #004d00);">
        <div class="sp-container">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
                <div>
                    <span style="display: inline-block; background-color: var(--sp-accent, #980000); color: #ffffff; padding: 4px 14px; border-radius: 4px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px;">
                        <?php esc_html_e( 'Staff Directory', 'staff-profiles-theme' ); ?>
                    </span>
                    <h1 style="font-size: 34px; font-weight: 800; margin: 0 0 6px; color: #ffffff; letter-spacing: -0.5px;">
                        <?php esc_html_e( 'All Staff & Faculty Profiles', 'staff-profiles-theme' ); ?>
                    </h1>
                    <p style="font-size: 15.5px; color: #e2f5e2; margin: 0; max-width: 680px; line-height: 1.5;">
                        <?php printf( esc_html__( 'Browse, search, and connect with staff, researchers, and faculty across %s.', 'staff-profiles-theme' ), esc_html( $inst_name ) ); ?>
                    </p>
                </div>
                <?php if ( function_exists( 'sp_can_register_profile' ) && sp_can_register_profile() ) : ?>
                    <div>
                        <a href="<?php echo esc_url( home_url( '/register-profile/' ) ); ?>" class="sp-btn sp-btn-red" style="font-size: 14px; padding: 11px 22px;">
                            <i class="dashicons dashicons-plus-alt2"></i> <?php esc_html_e( 'Register Profile', 'staff-profiles-theme' ); ?>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Main Directory Section -->
    <section class="sp-directory-section" id="staff-directory" style="padding: 40px 0 60px;">
        <div class="sp-container">

            <div class="sp-directory-header" style="margin-bottom: 30px;">
                <div class="sp-directory-count-box">
                    <p style="margin: 0; font-size: 15px; color: var(--sp-muted, #64748b); font-weight: 600;">
                        <?php
                        if ( ! empty( $search_query ) ) {
                            printf(
                                esc_html__( 'Found %1$d profile(s) matching "%2$s"', 'staff-profiles-theme' ),
                                (int) $staff_query->found_posts,
                                esc_html( $search_query )
                            );
                        } else {
                            printf(
                                esc_html__( 'Showing %1$d of %2$d profile(s) &bull; Page %3$d of %4$d', 'staff-profiles-theme' ),
                                (int) $staff_query->post_count,
                                (int) $staff_query->found_posts,
                                (int) $current_page,
                                max( 1, (int) $staff_query->max_num_pages )
                            );
                        }
                        ?>
                    </p>
                </div>
                <div class="sp-directory-search-box">
                    <form action="<?php echo esc_url( $base_url ); ?>" method="get" class="sp-directory-search-form" id="spProfilesSearchForm">
                        <div class="sp-search-input-group">
                            <input type="text" name="s" id="spStaffFilter" value="<?php echo esc_attr( $search_query ); ?>" placeholder="<?php esc_attr_e( 'Search by name, department, title...', 'staff-profiles-theme' ); ?>" class="sp-filter-input" autocomplete="off" />
                            <button type="submit" class="sp-search-submit-btn" aria-label="<?php esc_attr_e( 'Search', 'staff-profiles-theme' ); ?>">
                                <i class="dashicons dashicons-search"></i>
                                <span><?php esc_html_e( 'Search', 'staff-profiles-theme' ); ?></span>
                            </button>
                        </div>
                    </form>
                    <?php if ( ! empty( $search_query ) ) : ?>
                        <div class="sp-search-active-pill-wrap">
                            <span class="sp-search-active-label"><?php esc_html_e( 'Active Filter:', 'staff-profiles-theme' ); ?> <strong><?php echo esc_html( $search_query ); ?></strong></span>
                            <a href="<?php echo esc_url( $base_url ); ?>" class="sp-search-clear-link" title="<?php esc_attr_e( 'Clear search filter', 'staff-profiles-theme' ); ?>">
                                &times; <?php esc_html_e( 'Clear', 'staff-profiles-theme' ); ?>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ( $staff_query->have_posts() ) : ?>
                <div class="sp-staff-grid" id="spStaffGrid">
                    <?php
                    while ( $staff_query->have_posts() ) :
                        $staff_query->the_post();
                        $profile_id   = get_the_ID();
                        $p_position   = get_post_meta( $profile_id, '_staff_position', true );
                        $p_department = get_post_meta( $profile_id, '_staff_department', true );
                        $p_address    = get_post_meta( $profile_id, '_staff_address', true );
                        ?>
                        <article class="sp-staff-card" data-name="<?php echo esc_attr( strtolower( get_the_title() ) ); ?>" data-dept="<?php echo esc_attr( strtolower( $p_department . ' ' . $p_position ) ); ?>">
                            <div class="sp-card-avatar-wrap">
                                <?php if ( has_post_thumbnail() ) : ?>
                                    <?php the_post_thumbnail( 'sp_staff_headshot', array( 'class' => 'sp-card-img', 'alt' => get_the_title() ) ); ?>
                                <?php else : ?>
                                    <div class="sp-card-img-placeholder">
                                        <span><?php echo esc_html( mb_substr( get_the_title(), 0, 1 ) ); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="sp-card-body">
                                <h3 class="sp-card-name"><?php the_title(); ?></h3>

                                <?php if ( ! empty( $p_position ) ) : ?>
                                    <div class="sp-card-position-wrap">
                                        <span class="sp-card-position-pill"><?php echo esc_html( $p_position ); ?></span>
                                    </div>
                                <?php endif; ?>

                                <?php if ( ! empty( $p_department ) ) : ?>
                                    <p class="sp-card-dept"><?php echo esc_html( $p_department ); ?></p>
                                <?php endif; ?>

                                <?php if ( ! empty( $p_address ) ) : ?>
                                    <p class="sp-card-address"><?php echo esc_html( $p_address ); ?></p>
                                <?php endif; ?>

                                <div class="sp-card-actions-wrap">
                                    <a href="<?php the_permalink(); ?>" class="sp-btn sp-btn-red sp-card-btn" style="flex:1;">
                                        <?php esc_html_e( 'View Profile', 'staff-profiles-theme' ); ?> &rarr;
                                    </a>
                                    <?php if ( function_exists( 'sp_can_edit_profile' ) && sp_can_edit_profile( $profile_id ) ) : ?>
                                        <a href="<?php echo esc_url( add_query_arg( 'profile_id', $profile_id, home_url( '/edit-profile/' ) ) ); ?>" class="sp-btn sp-btn-secondary" style="padding:10px 12px; font-size:13px;" title="<?php esc_attr_e( 'Edit Profile', 'staff-profiles-theme' ); ?>">
                                            <i class="dashicons dashicons-edit"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    <?php endwhile; ?>
                </div>

                <!-- Numbered Pagination -->
                <div class="sp-pagination">
                    <?php
                    $pagination_args = array(
                        'base'      => add_query_arg( 'paged', '%#%', $base_url ),
                        'format'    => '?paged=%#%',
                        'total'     => $staff_query->max_num_pages,
                        'current'   => $current_page,
                        'prev_text' => '&laquo; Previous',
                        'next_text' => 'Next &raquo;',
                    );
                    if ( ! empty( $search_query ) ) {
                        $pagination_args['add_args'] = array( 's' => rawurlencode( $search_query ) );
                    }
                    echo paginate_links( $pagination_args );
                    ?>
                </div>
                <?php wp_reset_postdata(); ?>

            <?php else : ?>
                <div class="sp-page-card" style="text-align: center; padding: 60px 20px;">
                    <div style="font-size: 48px; color: var(--sp-muted, #94a3b8); margin-bottom: 16px;">
                        <i class="dashicons dashicons-search"></i>
                    </div>
                    <?php if ( ! empty( $search_query ) ) : ?>
                        <h3 style="color:var(--sp-primary, #006400); margin-bottom: 12px; font-size: 22px;">
                            <?php esc_html_e( 'No Matching Profiles Found', 'staff-profiles-theme' ); ?>
                        </h3>
                        <p style="color:var(--sp-muted, #64748b); margin-bottom: 24px; font-size: 15px;">
                            <?php printf( esc_html__( 'No staff profiles matched your search for "%s". Try another name, department, or job title.', 'staff-profiles-theme' ), esc_html( $search_query ) ); ?>
                        </p>
                        <a href="<?php echo esc_url( $base_url ); ?>" class="sp-btn sp-btn-red">
                            <?php esc_html_e( 'View All Profiles', 'staff-profiles-theme' ); ?> &rarr;
                        </a>
                    <?php else : ?>
                        <h3 style="color:var(--sp-primary, #006400); margin-bottom: 12px; font-size: 22px;">
                            <?php esc_html_e( 'Staff Directory', 'staff-profiles-theme' ); ?>
                        </h3>
                        <p style="color:var(--sp-muted, #64748b); margin-bottom: 24px; font-size: 15px;">
                            <?php esc_html_e( 'Directory profiles will appear here as staff profiles are published.', 'staff-profiles-theme' ); ?>
                        </p>
                        <?php if ( function_exists( 'sp_can_register_profile' ) && sp_can_register_profile() ) : ?>
                            <a href="<?php echo esc_url( home_url( '/register-profile/' ) ); ?>" class="sp-btn sp-btn-red">
                                <?php esc_html_e( 'Register First Profile', 'staff-profiles-theme' ); ?> &rarr;
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        </div>
    </section>
</div>

<?php
get_footer();
