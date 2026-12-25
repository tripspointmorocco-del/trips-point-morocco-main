<?php
/**
 * Camp choice card on the accommodation page. The tour and the luxury price come from the tour editor
 * ("luxury camp price"), so the card never shows a price the booking form doesn't charge.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$tour  = $args['tour'];
$price = tpm9_tour_extras( $tour->ID )['camp'];
?>
<aside class="tp-stay-card tpm9-camps" aria-labelledby="tpm9-camps-title">
    <h2 id="tpm9-camps-title"><?php esc_html_e( 'Choose your desert camp', 'mde' ); ?></h2>
    <p class="tpm9-camps__tour"><?php echo esc_html( get_the_title( $tour ) ); ?></p>
    <div class="tpm9-camps__option">
        <span><?php echo esc_html( get_theme_mod( 'mde_label_camp_standard', __( 'Standard desert camp', 'mde' ) ) ); ?></span>
        <strong><?php echo esc_html( get_theme_mod( 'mde_label_included', __( 'Included', 'mde' ) ) ); ?></strong>
    </div>
    <div class="tpm9-camps__option is-upgrade">
        <span><?php echo esc_html( get_theme_mod( 'mde_label_camp_luxury', __( 'Luxury desert camp', 'mde' ) ) ); ?></span>
        <strong>+<?php echo esc_html( tpm92_money( $price ) ); ?></strong> <small><?php esc_html_e( 'per person', 'mde' ); ?></small>
    </div>
    <div class="wp-block-buttons">
        <div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( get_permalink( $tour ) . '#book' ); ?>"><?php esc_html_e( 'Choose your camp', 'mde' ); ?></a></div>
        <div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/desert-tours/' ) ); ?>"><?php esc_html_e( 'See desert tours', 'mde' ); ?></a></div>
    </div>
    <p class="tpm9-camps__note"><?php echo esc_html( get_theme_mod( 'mde_bp_2_text', __( 'Secure your place with a small deposit. You pay the balance in cash when we meet.', 'mde' ) ) ); ?></p>
</aside>
