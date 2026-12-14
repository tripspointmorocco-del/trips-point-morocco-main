<?php
/**
 * Shop and account pages when WooCommerce is inactive.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$tpm9_pages = array(
    'shop'     => array(
        __( 'Compare trips before you decide', 'mde' ),
        __( 'Each tour page lists the planned stops, duration, sample price and included services. Open a route below or use the full catalog to filter by destination and travel style.', 'mde' ),
    ),
    'cart'     => array(
        __( 'Review your tour selection', 'mde' ),
        __( 'Open the tour you want and choose a date and group size. You can review the estimated total and change your selection in the booking panel.', 'mde' ),
    ),
    'checkout' => array(
        __( 'Send a booking request', 'mde' ),
        __( 'Choose your departure on the tour page, review the trip details, and enter your contact information in the booking panel. This demo uses tour enquiries in place of online checkout.', 'mde' ),
    ),
    'account'  => array(
        __( 'Find information about your trip', 'mde' ),
        __( 'Keep the tour name, travel date and any booking reference together. Visit Contact Us for guidance on questions about an itinerary or booking request.', 'mde' ),
    ),
);
$tpm9_page = $tpm9_pages[ $args['page'] ];
?>
<section class="wp-block-group is-style-article-callout">
    <h2><?php echo esc_html( $tpm9_page[0] ); ?></h2>
    <p><?php echo esc_html( $tpm9_page[1] ); ?></p>
</section>
<div class="wp-block-buttons">
    <div class="wp-block-button">
        <a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( tpm9_tours_archive_url() ); ?>"><?php esc_html_e( 'Browse tours', 'mde' ); ?></a>
    </div>
    <div class="wp-block-button">
        <a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( tpm9_page_url( 'contact' ) ); ?>"><?php esc_html_e( 'Contact us', 'mde' ); ?></a>
    </div>
</div>
