<?php
/** Tour summary between the facts and section navigation. */
defined( 'ABSPATH' ) || exit;

$title = get_the_title( $args['id'] );
$chat  = tpm9_whatsapp_chat_url();
if ( $chat ) {
    $message = strtr( tpm9_mod( 'mde_tour_strip_whatsapp_draft' ), array(
        '{tour}' => wp_strip_all_tags( $title ),
        '{url}'  => get_permalink( $args['id'] ),
    ) );
    $chat = add_query_arg( 'text', rawurlencode( $message ), $chat );
}
$chat = tpm9_destination( 'strip_chat', $chat );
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
    <?php $offer = tpm9_tour_offer( $args['id'] ); ?>
    <?php if ( $offer && ( 'percent' !== $offer['type'] || $args['price'] > 0 ) ) : ?>
        <p class="tp-offer-note">
            <?php if ( tpm9_offer_label( $offer ) ) : ?><strong><?php echo esc_html( tpm9_offer_label( $offer ) ); ?></strong><?php endif; ?>
            <?php if ( 'perk' === $offer['type'] ) : ?><span><?php echo esc_html( $offer['perk'] ); ?></span><?php endif; ?>
            <?php if ( tpm9_offer_ends_text( $offer ) ) : ?><span><?php echo esc_html( tpm9_offer_ends_text( $offer ) ); ?></span><?php endif; ?>
        </p>
    <?php endif; ?>
    <div class="tpm92-booking-strip__actions">
        <?php get_template_part( 'template-parts/tours/prices', null, array( 'tour_id' => (int) $args['id'], 'link' => true ) ); ?>
        <a class="tp-btn tp-btn--primary" href="<?php echo esc_url( tpm9_destination( 'strip_book', tpm9_header_book_url() ) ); ?>"><?php echo esc_html( tpm9_opt( 'book_label', __( 'Book now', 'mde' ) ) ); ?></a>
        <?php if ( $chat ) : ?>
            <a class="tp-btn tp-btn--light" href="<?php echo esc_url( $chat ); ?>" target="_blank" rel="noopener"><?php echo tpm9_icon( 'whatsapp', 18 ); ?> <?php echo esc_html( tpm9_mod( 'mde_tour_strip_whatsapp_label' ) ); ?></a>
        <?php endif; ?>
    </div>
</div>
