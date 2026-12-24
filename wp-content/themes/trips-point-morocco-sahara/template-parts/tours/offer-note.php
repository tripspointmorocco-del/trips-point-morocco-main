<?php
/** The live offer on a tour, shown at the top of the booking card. */
defined( 'ABSPATH' ) || exit;
?>
<?php $offer = tpm9_tour_offer( $args['id'] ); ?>
<?php if ( $offer && ( 'percent' !== $offer['type'] || $args['price'] > 0 ) ) : ?>
    <p class="tp-offer-note">
        <?php if ( tpm9_offer_label( $offer ) ) : ?><strong><?php echo esc_html( tpm9_offer_label( $offer ) ); ?></strong><?php endif; ?>
        <?php if ( 'perk' === $offer['type'] ) : ?><span><?php echo esc_html( $offer['perk'] ); ?></span><?php endif; ?>
        <?php if ( tpm9_offer_ends_text( $offer ) ) : ?><span><?php echo esc_html( tpm9_offer_ends_text( $offer ) ); ?></span><?php endif; ?>
    </p>
<?php endif; ?>
