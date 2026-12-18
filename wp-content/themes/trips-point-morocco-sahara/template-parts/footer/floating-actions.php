<?php
/**
 * Floating WhatsApp link and back-to-top button.
 *
 * Single tours keep only back-to-top: their booking card has its own WhatsApp link and,
 * on phones, the sticky booking bar sits where the WhatsApp button would be.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$tpm9_wa       = tpm9_destination( 'floating', tpm9_whatsapp_chat_url() );
$tpm9_wa_label = trim( (string) get_theme_mod( 'mde_whatsapp_label', __( 'WhatsApp', 'mde' ) ) ) ?: __( 'WhatsApp', 'mde' );
$tpm9_wa_sub   = trim( (string) get_theme_mod( 'mde_whatsapp_subtitle', __( 'Chat with us', 'mde' ) ) );
?>
<div class="tp-floating<?php echo is_singular( 'mde_tour' ) ? ' tp-floating--tour' : ''; ?>">
    <?php if ( get_theme_mod( 'mde_show_back_to_top', true ) ) : ?>
        <button class="tp-backtop" type="button" data-backtop hidden>
            <?php echo tpm9_icon( 'arrow-up', 20 ); // phpcs:ignore ?>
            <span class="screen-reader-text"><?php echo esc_html( get_theme_mod( 'mde_ui_back_top', __( 'Back to top', 'mde' ) ) ); ?></span>
        </button>
    <?php endif; ?>
    <?php if ( $tpm9_wa && get_theme_mod( 'mde_show_floating_whatsapp', true ) && ! is_singular( 'mde_tour' ) ) : ?>
        <a class="tp-wa-float" aria-label="<?php echo esc_attr( trim( $tpm9_wa_label . ' ' . $tpm9_wa_sub ) ); ?>" href="<?php echo esc_url( $tpm9_wa ); ?>" target="_blank" rel="noopener">
            <span class="tp-wa-float__icon"><?php echo tpm9_icon( 'whatsapp', 26 ); // phpcs:ignore ?></span>
            <span class="tp-wa-float__text"><strong><?php echo esc_html( $tpm9_wa_label ); ?></strong><?php if ( $tpm9_wa_sub ) : ?><small><?php echo esc_html( $tpm9_wa_sub ); ?></small><?php endif; ?></span>
        </a>
    <?php endif; ?>
</div>
