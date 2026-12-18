<?php
/** Quote options for an individual tour. */
defined( 'ABSPATH' ) || exit;

$chat = tpm9_whatsapp_chat_url();
if ( $chat ) {
    $message = strtr( tpm9_mod( 'mde_tour_quote_whatsapp_draft' ), array(
        '{tour}' => wp_strip_all_tags( get_the_title( $args['tour_id'] ) ),
        '{url}'  => get_permalink( $args['tour_id'] ),
    ) );
    $chat = add_query_arg( 'text', rawurlencode( $message ), $chat );
}
$chat = tpm9_destination( 'quote_chat', $chat );
?>
<section class="tp-container tp-tour-quote" aria-labelledby="tour-quote-title">
    <h2 id="tour-quote-title"><?php echo esc_html( tpm9_mod( 'mde_tour_quote_title' ) ); ?></h2>
    <p><?php echo esc_html( tpm9_mod( 'mde_tour_quote_intro' ) ); ?></p>
    <div class="tp-tour-quote__actions">
        <a class="tp-btn tp-btn--lg tp-tour-quote__request" href="<?php echo esc_url( tpm9_destination( 'quote', add_query_arg( 'tour_id', absint( $args['tour_id'] ), tpm9_page_url( 'plan-your-trip' ) ) ) ); ?>">
            <?php echo esc_html( tpm9_mod( 'mde_tour_quote_label' ) ); ?>
            <?php echo tpm9_icon( 'arrow-right', 18 ); ?>
        </a>
        <?php if ( $chat ) : ?>
            <a class="tp-btn tp-btn--lg tp-btn--light" href="<?php echo esc_url( $chat ); ?>" target="_blank" rel="noopener">
                <?php echo tpm9_icon( 'whatsapp', 21 ); ?>
                <?php echo esc_html( tpm9_mod( 'mde_tour_quote_whatsapp_label' ) ); ?>
            </a>
        <?php endif; ?>
    </div>
</section>
