<?php
/**
 * Standard Page Template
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
        <?php
        while ( have_posts() ) :
            the_post();
            ?>
            <article id="post-<?php the_ID(); ?>" <?php post_class( 'sp-page-card' ); ?>>
                <h1 class="sp-page-title"><?php the_title(); ?></h1>

                <div class="sp-entry-content">
                    <?php
                    the_content();

                    wp_link_pages( array(
                        'before' => '<div class="page-links">' . esc_html__( 'Pages:', 'staff-profiles-theme' ),
                        'after'  => '</div>',
                    ) );
                    ?>
                </div>
            </article>
        <?php endwhile; ?>
    </div>
</div>

<?php
get_footer();
