<?php
/**
 * Template Name: Edit Staff Profile
 * Description: Dedicated template for staff profile self-editing and tabbed management portal (Step 2).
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

        if ( function_exists( 'sp_render_step2_tabbed_editor' ) ) {
            echo sp_render_step2_tabbed_editor();
        } elseif ( shortcode_exists( 'staff_profile_edit_form' ) ) {
            echo do_shortcode( '[staff_profile_edit_form]' );
        }
        ?>
    </div>
</div>

<?php
get_footer();
