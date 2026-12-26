<?php
/**
 * Single tour section: good to know.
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
<?php if ( $has_info ) : ?>
    <section id="info" class="tpm92-section" aria-labelledby="info-title">
        <h2 id="info-title"><?php echo esc_html( get_theme_mod( 'mde_label_important', __( 'Good to know', 'mde' ) ) ); ?></h2>
        <div class="tpm92-info-grid">
            <?php if ( ! empty( $info_cancellation ) ) : ?>
                <div class="tpm92-info tpm92-info--wide">
                    <h3><?php echo tpm9_icon( 'check', 20 ); // phpcs:ignore ?><?php echo esc_html( get_theme_mod( 'mde_label_free_cancellation', __( 'Free cancellation', 'mde' ) ) ); ?></h3>
                    <p><?php echo esc_html( $info_cancellation ); ?></p>
                </div>
            <?php endif; ?>
            <?php if ( $important ) : ?>
                <div class="tpm92-info">
                    <h3><?php echo tpm9_icon( 'compass', 20 ); // phpcs:ignore ?><?php echo esc_html( get_theme_mod( 'mde_label_bring', __( 'What to bring and know', 'mde' ) ) ); ?></h3>
                    <ul<?php echo tpm9_canvas_list( 'important_info' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php foreach ( $important as $x ) : ?><li><?php echo tpm9_inline_html( $x ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Passed through wp_kses. ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>
            <?php if ( $not_suitable ) : ?>
                <div class="tpm92-info">
                    <h3><?php echo tpm9_icon( 'info', 20 ); // phpcs:ignore ?><?php echo esc_html( get_theme_mod( 'mde_label_not_suitable', __( 'Not suitable for', 'mde' ) ) ); ?></h3>
                    <ul<?php echo tpm9_canvas_list( 'not_suitable' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php foreach ( $not_suitable as $x ) : ?><li><?php echo tpm9_inline_html( $x ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Passed through wp_kses. ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>
