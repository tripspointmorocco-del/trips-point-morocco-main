<?php
/**
 * Single tour section: included and excluded.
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
<?php if ( $has_included ) : ?>
    <section id="included" class="tpm92-section" aria-labelledby="included-title">
        <h2 id="included-title"><?php echo esc_html( get_theme_mod( 'mde_label_whats_included', __( 'What’s included', 'mde' ) ) ); ?></h2>
        <div class="tpm92-inclusions">
            <?php if ( $included ) : ?>
                <div>
                    <h3><?php echo esc_html( get_theme_mod( 'mde_label_included', __( 'Included', 'mde' ) ) ); ?></h3>
                    <ul class="tp-checklist"<?php echo tpm9_canvas_list( 'included' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
                        <?php foreach ( $included as $x ) : ?>
                            <li><?php echo tpm9_icon( 'check', 18 ); // phpcs:ignore ?><span><?php echo tpm9_inline_html( $x ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Passed through wp_kses. ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            <?php if ( $excluded ) : ?>
                <div>
                    <h3><?php echo esc_html( get_theme_mod( 'mde_label_not_included', __( 'Not included', 'mde' ) ) ); ?></h3>
                    <ul class="tp-checklist tp-checklist--no"<?php echo tpm9_canvas_list( 'excluded' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
                        <?php foreach ( $excluded as $x ) : ?>
                            <li><?php echo tpm9_icon( 'close', 18 ); // phpcs:ignore ?><span><?php echo tpm9_inline_html( $x ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Passed through wp_kses. ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>
