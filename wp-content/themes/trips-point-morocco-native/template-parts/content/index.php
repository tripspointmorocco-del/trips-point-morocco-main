<?php
/**
 * Fallback list body, also used for search results.
 *
 * Rendered by index.php and by the Sahara Blocks child theme's blocks.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$tpm9_title = is_search()
    /* translators: %s: search terms. */
    ? sprintf( tpm9_format_mod( 'mde_search_results_title', __( 'Results for “%s”', 'trips-point-morocco-native' ) ), get_search_query() )
    : ( is_archive() ? wp_strip_all_tags( get_the_archive_title() ) : get_bloginfo( 'name' ) );
?>
<main id="primary" tabindex="-1" class="tp-main">
    <?php
    tpm9_page_header( array(
        'title' => $tpm9_title,
        'extra' => is_search() ? get_search_form( array( 'echo' => false ) ) : '',
    ) );
    ?>
    <section class="tp-section tp-section--paper">
        <div class="tp-container">
            <?php if ( have_posts() ) : ?>
                <div class="tp-grid tp-grid--cards">
                    <?php
                    while ( have_posts() ) :
                        the_post();
                        if ( 'tour' === get_post_type() ) {
                            tpm9_tour_card( get_the_ID(), array( 'heading' => 'h2' ) );
                        } else {
                            tpm9_post_card( get_post(), array( 'heading' => 'h2' ) );
                        }
                    endwhile;
                    ?>
                </div>
                <?php tpm9_pagination(); ?>
            <?php else : ?>
                <?php tpm9_empty_state( get_theme_mod( 'mde_search_empty_title', __( 'Nothing found', 'trips-point-morocco-native' ) ), is_search() ? get_theme_mod( 'mde_search_empty_text', __( 'Try a different word, or browse all tours.', 'trips-point-morocco-native' ) ) : '', tpm9_tours_archive_url(), get_theme_mod( 'mde_label_browse_tours', __( 'Browse tours', 'trips-point-morocco-native' ) ) ); ?>
            <?php endif; ?>
        </div>
    </section>
</main>
