<?php
/**
 * Single tour section: overview and who the tour suits.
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
<section id="overview" class="tpm92-section" aria-labelledby="overview-title">
    <h2 id="overview-title"><?php echo esc_html( get_theme_mod( 'mde_label_overview', __( 'Overview', 'mde' ) ) ); ?></h2>
    <div class="tp-prose tpm92-prose"><?php tpm9_tour_overview( '' !== $itinerary_map ); ?></div>
    <?php if ( $highlights ) : ?>
        <div class="tpm92-highlights">
            <h3><?php echo esc_html( get_theme_mod( 'mde_label_highlights', __( 'Highlights', 'mde' ) ) ); ?></h3>
            <ul class="tp-checklist">
                <?php foreach ( $highlights as $h ) : ?>
                    <li><?php echo tpm9_icon( 'check', 18 ); // phpcs:ignore ?><span><?php echo esc_html( $h ); ?></span></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
</section>

<?php if ( '' !== $trip_fit ) : ?>
    <section class="tpm92-fit" aria-labelledby="trip-fit-title">
        <h2 id="trip-fit-title"><?php echo esc_html( tpm9_mod( 'mde_tour_fit_heading' ) ); ?></h2>
        <p><?php echo esc_html( $trip_fit ); ?></p>
    </section>
<?php endif; ?>
