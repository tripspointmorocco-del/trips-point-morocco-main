<?php
/**
 * Archive body: page header and post cards.
 *
 * Rendered by archive.php and by the Sahara Blocks child theme's blocks.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<main id="primary" tabindex="-1" class="tp-main">
    <?php
    tpm9_page_header( array(
        'kicker' => get_theme_mod( 'mde_archive_kicker', __( 'Travel guide', 'trips-point-morocco-native' ) ),
        'title'  => wp_strip_all_tags( get_the_archive_title() ),
        'intro'  => get_the_archive_description(),
        'crumbs' => array(
            array( get_theme_mod( 'mde_label_home', __( 'Home', 'trips-point-morocco-native' ) ), tpm9_localized_home_url() ),
            array( get_theme_mod( 'mde_post_guide_label', __( 'Travel guide', 'trips-point-morocco-native' ) ), tpm9_travel_guide_url() ),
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
                <?php tpm9_empty_state( get_theme_mod( 'mde_archive_no_results', __( 'No articles here yet', 'trips-point-morocco-native' ) ), '', tpm9_travel_guide_url(), __( 'See all travel guides', 'trips-point-morocco-native' ) ); ?>
            <?php endif; ?>
        </div>
    </section>
</main>
