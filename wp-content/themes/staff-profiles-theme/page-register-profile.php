<?php
/**
 * Template Name: Register Staff Profile
 * Description: Dedicated template for staff profile creation form (Step 1).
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
            the_content();
        endwhile;

        if ( function_exists( 'sp_render_step1_creation_form' ) ) {
            echo sp_render_step1_creation_form();
        } elseif ( shortcode_exists( 'staff_profile_creation_form' ) ) {
            echo do_shortcode( '[staff_profile_creation_form]' );
        }
        ?>
    </div>
</div>

<?php
get_footer();
