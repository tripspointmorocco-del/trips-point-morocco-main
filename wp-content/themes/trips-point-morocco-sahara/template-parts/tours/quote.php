<?php
/** Quote options for an individual tour. */
defined( 'ABSPATH' ) || exit;

$chat = tpm9_whatsapp_chat_url();
if ( $chat ) {
    /* translators: 1: tour title, 2: tour URL. */
    $message = sprintf( __( 'Hi, could I get a quote for %1$s? %2$s', 'mde' ), wp_strip_all_tags( get_the_title( $args['tour_id'] ) ), get_permalink( $args['tour_id'] ) );
    $chat = add_query_arg( 'text', rawurlencode( $message ), $chat );
}
?>
<section class="tp-container tp-tour-quote" aria-labelledby="tour-quote-title">
    <h2 id="tour-quote-title"><?php esc_html_e( 'Want to make this trip your own?', 'mde' ); ?></h2>
    <p><?php esc_html_e( 'Tell us your travel dates, group size and what you’d like to change. We’ll check availability and send you a personalised quote.', 'mde' ); ?></p>
    <div class="tp-tour-quote__actions">
        <a class="tp-btn tp-btn--lg tp-tour-quote__request" href="<?php echo esc_url( add_query_arg( 'tour_id', absint( $args['tour_id'] ), tpm9_page_url( 'plan-your-trip' ) ) ); ?>">
            <?php esc_html_e( 'Request a quote', 'mde' ); ?>
            <?php echo tpm9_icon( 'arrow-right', 18 ); ?>
        </a>
        <?php if ( $chat ) : ?>
            <a class="tp-btn tp-btn--lg tp-btn--light" href="<?php echo esc_url( $chat ); ?>" target="_blank" rel="noopener">
                <?php echo tpm9_icon( 'whatsapp', 21 ); ?>
                <?php esc_html_e( 'Chat on WhatsApp', 'mde' ); ?>
            </a>
        <?php endif; ?>
    </div>
</section>
