<?php
/**
 * Template Name: Staff Profiles Directory Homepage
 *
 * @package Staff_Profiles_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

$inst_name        = function_exists( 'sp_theme_setting' ) ? sp_theme_setting( 'institution_name', 'Staff Profiles Website' ) : 'Staff Profiles Website';
$inst_motto       = function_exists( 'sp_theme_setting' ) ? sp_theme_setting( 'institution_motto', 'Academic & Research Excellence' ) : 'Academic & Research Excellence';
$default_hero_img = function_exists( 'sp_get_default_hero_image_url' )
    ? sp_get_default_hero_image_url()
    : get_template_directory_uri() . '/assets/images/hero-bg.svg';

// 1. Fetch News posts for Auto-Scrolling Hero Slider
$news_args  = array(
    'post_type'      => 'post',
    'category_name'  => 'news',
    'posts_per_page' => 5,
    'post_status'    => 'publish',
);
$news_query = new WP_Query( $news_args );

// 2. Fetch Staff Profiles for Grid (Homepage displays 6 preview profiles)
$staff_args  = array(
    'post_type'      => 'staff_profile',
    'post_status'    => 'publish',
    'posts_per_page' => 6,
    'orderby'        => 'title',
    'order'          => 'ASC',
);
$staff_query = new WP_Query( $staff_args );
?>

<div class="sp-front-page-wrap">

    <!-- 1. HERO SECTION -->
    <section class="sp-hero-slider-section" aria-label="<?php esc_attr_e( 'Institution Highlights', 'staff-profiles-theme' ); ?>">
        <?php if ( $news_query->have_posts() ) : ?>
            <div class="sp-slider" id="spNewsSlider">
                <div class="sp-slider-track">
                    <?php
                    $slide_index = 0;
                    while ( $news_query->have_posts() ) :
                        $news_query->the_post();
                        $bg_image = has_post_thumbnail() ? get_the_post_thumbnail_url( get_the_ID(), 'full' ) : $default_hero_img;
                        ?>
                        <div class="sp-slide <?php echo 0 === $slide_index ? 'active' : ''; ?>" style="background-image: linear-gradient(rgba(0,0,0,0.55), rgba(0,0,0,0.75)), url('<?php echo esc_url( $bg_image ); ?>');">
                            <div class="sp-container sp-slide-content">
                                <span class="sp-slide-tag"><?php esc_html_e( 'News & Updates', 'staff-profiles-theme' ); ?></span>
                                <h2 class="sp-slide-title"><?php the_title(); ?></h2>
                                <p class="sp-slide-excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 24 ) ); ?></p>
                                <a href="<?php the_permalink(); ?>" class="sp-btn sp-btn-red"><?php esc_html_e( 'Read Full Story', 'staff-profiles-theme' ); ?> &rarr;</a>
                            </div>
                        </div>
                        <?php
                        $slide_index++;
                    endwhile;
                    wp_reset_postdata();
                    ?>
                </div>

                <button class="sp-slider-nav sp-prev" aria-label="<?php esc_attr_e( 'Previous Slide', 'staff-profiles-theme' ); ?>">&lang;</button>
                <button class="sp-slider-nav sp-next" aria-label="<?php esc_attr_e( 'Next Slide', 'staff-profiles-theme' ); ?>">&rang;</button>
                <div class="sp-slider-dots">
                    <?php for ( $i = 0; $i < $slide_index; $i++ ) : ?>
                        <button class="sp-dot <?php echo 0 === $i ? 'active' : ''; ?>" data-slide="<?php echo esc_attr( $i ); ?>" aria-label="<?php printf( esc_attr__( 'Slide %d', 'staff-profiles-theme' ), $i + 1 ); ?>"></button>
                    <?php endfor; ?>
                </div>
            </div>
        <?php else : ?>
            <div class="sp-static-hero" style="background: linear-gradient(rgba(0, 77, 0, 0.72), rgba(0, 100, 0, 0.85)), url('<?php echo esc_url( $default_hero_img ); ?>') center/cover no-repeat; color: #ffffff; padding: 110px 0; text-align: center;">
                <div class="sp-container">
                    <?php if ( ! empty( $inst_motto ) ) : ?>
                        <span style="display:inline-block; background-color:var(--sp-accent); color:#ffffff; padding:6px 16px; border-radius:4px; font-size:13px; font-weight:700; text-transform:uppercase; letter-spacing:1px; margin-bottom:18px;">
                            <?php echo esc_html( $inst_motto ); ?>
                        </span>
                    <?php endif; ?>
                    <h1 style="font-size: 46px; font-weight: 800; margin: 0 0 14px; color: #ffffff; text-shadow: 0 2px 8px rgba(0,0,0,0.4);">
                        <?php echo esc_html( $inst_name ); ?>
                    </h1>
                    <p style="font-size: 20px; color: #f1f5f9; max-width: 750px; margin: 0 auto 30px; line-height: 1.5; text-shadow: 0 1px 4px rgba(0,0,0,0.3);">
                        <?php
                        printf(
                            esc_html__( 'Welcome to %s. Explore staff and faculty profiles, academic backgrounds, research portfolios, publications, and teaching schedules.', 'staff-profiles-theme' ),
                            esc_html( $inst_name )
                        );
                        ?>
                    </p>
                    <div style="display: flex; gap: 14px; justify-content: center; flex-wrap: wrap;">
                        <a href="#staff-directory" class="sp-btn sp-btn-red" style="font-size: 15px; padding: 12px 28px;">
                            <i class="dashicons dashicons-search"></i> <?php esc_html_e( 'Browse Staff Directory', 'staff-profiles-theme' ); ?>
                        </a>
                        <?php if ( function_exists( 'sp_can_register_profile' ) && sp_can_register_profile() ) : ?>
                            <a href="<?php echo esc_url( home_url( '/register-profile/' ) ); ?>" class="sp-btn sp-btn-secondary" style="font-size: 15px; padding: 12px 28px;">
                                <i class="dashicons dashicons-plus-alt2"></i> <?php esc_html_e( 'Register Profile', 'staff-profiles-theme' ); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <!-- 2. STAFF DIRECTORY GRID SECTION -->
    <section class="sp-directory-section" id="staff-directory">
        <div class="sp-container">
            <div class="sp-directory-header">
                <div>
                    <h2 class="sp-directory-title"><?php esc_html_e( 'Staff & Faculty Directory', 'staff-profiles-theme' ); ?></h2>
                    <p class="sp-directory-subtitle"><?php esc_html_e( 'Explore profiles, qualifications, research interests, and publications of our staff and faculty.', 'staff-profiles-theme' ); ?></p>
                </div>
                <div class="sp-directory-search-box">
                    <form action="<?php echo esc_url( home_url( '/profiles/' ) ); ?>" method="get" class="sp-home-search-form" id="spHomeSearchForm">
                        <div class="sp-search-input-group">
                            <input type="text" name="s" id="spStaffFilter" placeholder="<?php esc_attr_e( 'Search by name or department...', 'staff-profiles-theme' ); ?>" class="sp-filter-input" autocomplete="off" />
                            <button type="submit" class="sp-search-submit-btn" aria-label="<?php esc_attr_e( 'Search', 'staff-profiles-theme' ); ?>">
                                <i class="dashicons dashicons-search"></i>
                                <span><?php esc_html_e( 'Search', 'staff-profiles-theme' ); ?></span>
                            </button>
                        </div>
                    </form>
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

                <div class="sp-more-profiles-wrap" style="text-align: center; margin: 35px 0 10px;">
                    <a href="<?php echo esc_url( home_url( '/profiles/' ) ); ?>" class="sp-btn sp-btn-red sp-btn-large">
                        <i class="dashicons dashicons-groups"></i> <?php esc_html_e( 'More Profiles', 'staff-profiles-theme' ); ?> &rarr;
                    </a>
                </div>
                <?php wp_reset_postdata(); ?>
            <?php else : ?>
                <div class="sp-page-card" style="text-align: center; padding: 50px 20px;">
                    <h3 style="color:var(--sp-primary); margin-bottom: 12px;"><?php esc_html_e( 'Staff Directory', 'staff-profiles-theme' ); ?></h3>
                    <p style="color:var(--sp-muted); margin-bottom: 24px;"><?php esc_html_e( 'Directory profiles will appear here as staff profiles are published.', 'staff-profiles-theme' ); ?></p>
                    <?php if ( function_exists( 'sp_can_register_profile' ) && sp_can_register_profile() ) : ?>
                        <a href="<?php echo esc_url( home_url( '/register-profile/' ) ); ?>" class="sp-btn sp-btn-red">
                            <?php esc_html_e( 'Register First Profile', 'staff-profiles-theme' ); ?> &rarr;
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php
get_footer();
