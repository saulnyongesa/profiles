<?php
/**
 * Main Index / Fallback Template
 *
 * @package Staff_Profiles_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();
?>

<div class="sp-page-container">
    <div class="sp-container">
        <h1 class="sp-page-title"><?php esc_html_e( 'Latest Updates & News', 'staff-profiles-theme' ); ?></h1>

        <?php if ( have_posts() ) : ?>
            <div class="sp-staff-grid" style="grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));">
                <?php
                while ( have_posts() ) :
                    the_post();
                    ?>
                    <article id="post-<?php the_ID(); ?>" <?php post_class( 'sp-staff-card' ); ?> style="text-align:left;">
                        <?php if ( has_post_thumbnail() ) : ?>
                            <a href="<?php the_permalink(); ?>">
                                <?php the_post_thumbnail( 'medium', array( 'style' => 'width:100%; height:200px; object-fit:cover; border-radius:8px 8px 0 0;' ) ); ?>
                            </a>
                        <?php endif; ?>

                        <div class="sp-card-body">
                            <span style="font-size:12px; color:var(--sp-accent); font-weight:700;"><?php echo get_the_date(); ?></span>
                            <h3 style="margin:6px 0 10px; font-size:18px;">
                                <a href="<?php the_permalink(); ?>" style="color:var(--sp-text);"><?php the_title(); ?></a>
                            </h3>
                            <p style="color:var(--sp-muted); font-size:14px; margin-bottom:16px;">
                                <?php echo esc_html( wp_trim_words( get_the_excerpt(), 18 ) ); ?>
                            </p>
                            <a href="<?php the_permalink(); ?>" class="sp-btn sp-btn-red sp-card-btn">
                                <?php esc_html_e( 'Read More', 'staff-profiles-theme' ); ?> &rarr;
                            </a>
                        </div>
                    </article>
                <?php endwhile; ?>
            </div>

            <div class="sp-pagination">
                <?php
                the_posts_pagination( array(
                    'prev_text' => '&laquo; Previous',
                    'next_text' => 'Next &raquo;',
                ) );
                ?>
            </div>
        <?php else : ?>
            <div class="sp-page-card">
                <p><?php esc_html_e( 'No posts found.', 'staff-profiles-theme' ); ?></p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
get_footer();
