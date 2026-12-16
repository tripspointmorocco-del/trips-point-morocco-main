<?php
/**
 * Single tour section: traveller reviews.
 *
 * Markup moved unchanged from single-mde_tour.php. It reads the tour variables that
 * template prepares (passed as $args['ctx']); keep the `tpm92-` classes and ids, which
 * assets/js/tour.js uses.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
if ( empty( $args['ctx'] ) || ! is_array( $args['ctx'] ) ) {
    return;
}
extract( $args['ctx'], EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract -- Variables prepared by single-mde_tour.php.
?>
<section id="reviews" class="tpm92-section tpm92-reviews" aria-labelledby="reviews-title">
    <h2 id="reviews-title"><?php echo esc_html( get_theme_mod( 'mde_label_customer_reviews', __( 'Traveller reviews', 'mde' ) ) ); ?></h2>
    <?php comments_template(); ?>
</section>
