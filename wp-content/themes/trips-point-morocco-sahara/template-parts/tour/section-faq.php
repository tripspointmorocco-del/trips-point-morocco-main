<?php
/**
 * Single tour section: frequently asked questions.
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
<?php if ( $faq ) : ?>
    <section id="faq" class="tpm92-section" aria-labelledby="faq-title">
        <h2 id="faq-title"><?php echo esc_html( get_theme_mod( 'mde_label_faq', __( 'Frequently asked questions', 'mde' ) ) ); ?></h2>
        <div class="tp-accordion tpm92-faq"<?php echo tpm9_canvas_list( 'faq' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
            <?php foreach ( $faq as $line ) : ?>
                <?php $p = array_map( 'trim', explode( '|', $line, 2 ) ); ?>
                <details class="tp-accordion__item" name="tpm92-faq">
                    <summary><span><?php echo esc_html( $p[0] ); ?></span><?php echo tpm9_icon( 'plus', 20, 'tp-accordion__icon' ); // phpcs:ignore ?></summary>
                    <div class="tp-accordion__body tp-prose"><?php echo wp_kses_post( wpautop( $p[1] ?? '' ) ); ?></div>
                </details>
            <?php endforeach; ?>
        </div>
        <p class="tpm92-ask">
            <?php echo esc_html( get_theme_mod( 'mde_label_have_question', __( 'Have another question?', 'mde' ) ) ); ?>
            <a href="<?php echo esc_url( tpm9_destination( 'tour_faq', $contact_url ) ); ?>"<?php echo $chat_url ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $chat_url ? get_theme_mod( 'mde_label_ask_anything', __( 'Ask us on WhatsApp', 'mde' ) ) : $contact_label ); ?></a>
        </p>
    </section>
<?php endif; ?>
