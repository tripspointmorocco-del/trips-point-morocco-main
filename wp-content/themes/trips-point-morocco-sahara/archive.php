<?php
/**
 * Post archives: categories, tags, authors and dates.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
get_header();
?>
<main id="primary" tabindex="-1" class="tp-main">
    <?php
    tpm9_page_header( array(
        'kicker' => get_theme_mod( 'mde_archive_kicker', __( 'Travel guide', 'mde' ) ),
        'title'  => wp_strip_all_tags( get_the_archive_title() ),
        'intro'  => get_the_archive_description(),
        'crumbs' => array(
            array( get_theme_mod( 'mde_label_home', __( 'Home', 'mde' ) ), tpm9_localized_home_url() ),
            array( get_theme_mod( 'mde_post_guide_label', __( 'Travel guide', 'mde' ) ), tpm9_travel_guide_url() ),
            array( wp_strip_all_tags( get_the_archive_title() ), '' ),
        ),
    ) );
    ?>
    <section class="tp-section tp-section--paper">
        <div class="tp-container">
            <?php if ( have_posts() ) : ?>
                <div class="tp-grid tp-grid--cards">
                    <?php while ( have_posts() ) : the_post(); ?>
                        <?php tpm9_post_card( get_post(), array( 'heading' => 'h2' ) ); ?>
                    <?php endwhile; ?>
                </div>
                <?php tpm9_pagination(); ?>
            <?php else : ?>
                <?php tpm9_empty_state( get_theme_mod( 'mde_archive_no_results', __( 'No articles here yet', 'mde' ) ), '', tpm9_destination( 'guide_return', tpm9_travel_guide_url() ), tpm9_mod( 'mde_guide_archive_return_label' ) ); ?>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php
get_footer();
