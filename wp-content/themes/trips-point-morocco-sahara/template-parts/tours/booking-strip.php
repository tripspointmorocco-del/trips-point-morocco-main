<?php
/** Tour summary between the facts and section navigation. */
defined( 'ABSPATH' ) || exit;

$title = get_the_title( $args['id'] );
$chat  = $args['chat_url'];
if ( $chat ) {
    /* translators: 1: tour name, 2: link to the tour. */
    $message = sprintf( __( 'Hi, I’m interested in %1$s. %2$s', 'mde' ), wp_strip_all_tags( $title ), get_permalink( $args['id'] ) );
    $chat = add_query_arg( 'text', rawurlencode( $message ), $chat );
}
?>
<div class="tpm92-booking-strip">
    <span class="tpm92-booking-strip__title"><?php echo esc_html( $title ); ?></span>
    <span class="tpm92-booking-strip__price">
        <?php if ( $args['price'] > 0 ) : ?>
            <?php echo esc_html( get_theme_mod( 'mde_label_from', __( 'From', 'mde' ) ) ); ?>
            <strong><?php echo esc_html( $args['price_label'] ); ?></strong>
            <?php echo esc_html( get_theme_mod( 'mde_label_per_person', __( 'per person', 'mde' ) ) ); ?>
        <?php else : ?>
            <?php echo esc_html( $args['price_label'] ); ?>
        <?php endif; ?>
    </span>
    <div class="tpm92-booking-strip__actions">
        <a class="tp-btn tp-btn--primary" href="<?php echo esc_url( tpm9_header_book_url() ); ?>"><?php echo esc_html( tpm9_opt( 'book_label', __( 'Book now', 'mde' ) ) ); ?></a>
        <?php if ( $chat ) : ?>
            <a class="tp-btn tp-btn--light" href="<?php echo esc_url( $chat ); ?>" target="_blank" rel="noopener"><?php echo tpm9_icon( 'whatsapp', 18 ); ?> WhatsApp</a>
        <?php endif; ?>
    </div>
</div>
