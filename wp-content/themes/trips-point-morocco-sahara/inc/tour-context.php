<?php
/**
 * Tour page data, shared by the single tour template and the layout editor's sample preview.
 *
 * Moved unchanged from single-mde_tour.php so both read the same booking data, timeline and
 * labels. Nothing here writes; it only prepares values for template-parts/tour/section-*.php.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Variables the tour sections read (`$args['ctx']`).
 *
 * @param int $id Tour post ID.
 * @return array<string, mixed>
 */
function tpm9_tour_context( $id ) {
    $id            = (int) $id;
    $tour_blocks   = parse_blocks( get_post( $id )->post_content );
    $planning      = tpm9_find_block_attributes( $tour_blocks, 'tpm/tour-planning' ) ?? array();
    $trip_fit      = sanitize_textarea_field( $planning['fit'] ?? '' );
    $route_stops   = tpm9_tour_route_stops( $planning['stops'] ?? '' );
    $has_route     = count( $route_stops ) >= 2;
    $map_images    = tpm9_tour_map_images( $id );
    $map_attrs     = tpm9_find_block_attributes( $tour_blocks, 'tpm/route-map' );
    $itinerary_map = '';
    if ( ! empty( $map_attrs['inItinerary'] ) && ! post_password_required( $id ) && function_exists( 'TripsPoint\\BlockPack\\RouteMap\\render' ) ) {
        $itinerary_map = \TripsPoint\BlockPack\RouteMap\render( $map_attrs['route'] ?? array() );
    }
    $booking       = tpm9_booking_available();
    $chat_url      = tpm9_whatsapp_chat_url();
    $contact_url   = $chat_url ?: tpm9_page_url( 'contact' );
    $contact_label = get_theme_mod( 'mde_label_contact_team', __( 'Contact us', 'mde' ) );
    $currency      = strtoupper( (string) tpm92_meta( $id, 'currency', 'EUR' ) );
    $price         = tpm92_num( tpm92_meta( $id, 'price' ) );
    $old_price     = tpm92_num( tpm92_meta( $id, 'old_price' ) );
    $price_label   = $price > 0 ? tpm92_money( $price, $currency ) : get_theme_mod( 'mde_label_price_on_request', __( 'Price on request', 'mde' ) );
    // Facts are shown only when the tour defines them: nothing is invented.
    $duration      = (string) tpm92_meta( $id, 'duration' );
    $route         = (string) tpm92_meta( $id, 'location' );
    $style         = (string) tpm92_meta( $id, 'private_shared' );
    $group_size    = (string) tpm92_meta( $id, 'group_size' );
    $transport     = (string) tpm92_meta( $id, 'transport' );
    $languages     = (string) tpm92_meta( $id, 'languages' );
    $lang_options  = array_values( array_filter( array_map( 'trim', preg_split( '/[,|]/', $languages ) ) ) );

    $cancellation  = (string) tpm92_meta( $id, 'cancellation' );
    $coupons       = '' !== trim( (string) get_option( 'tpmtours3_coupon_codes', '' ) );
    $sellout       = '1' === tpm92_meta( $id, 'likely_sellout' );
    $rating        = tpm92_rating( $id );
    $gallery       = array_values( array_filter( tpm92_gallery( $id ), 'wp_attachment_is_image' ) );
    $highlights    = tpm92_lines( tpm92_meta( $id, 'highlights' ) );
    $itinerary     = tpm9_tour_list( $id, 'itinerary' );
    $accommodation = $itinerary ? (array) get_post_meta( $id, '_tpm9_itinerary_accommodation', true ) : array();
    $timeline      = tpm9_tour_timeline( $id );
    $has_itinerary = $itinerary || $timeline || $map_images || $has_route || '' !== $itinerary_map;
    $included      = tpm9_tour_list( $id, 'included' );
    $excluded      = tpm9_tour_list( $id, 'excluded' );
    $important     = tpm92_lines( tpm92_meta( $id, 'important_info' ) );
    $not_suitable  = tpm92_lines( tpm92_meta( $id, 'not_suitable' ) );
    $faq           = tpm9_tour_list( $id, 'faq' );
    $has_info      = $important || $not_suitable || $languages;
    $has_included  = $included || $excluded;
    $facts         = array_filter( array(
        array( 'clock', get_theme_mod( 'mde_label_duration', __( 'Duration', 'mde' ) ), $duration ),
        array( 'users', get_theme_mod( 'mde_label_group_size', __( 'Group size', 'mde' ) ), $group_size ),
        array( 'car', get_theme_mod( 'mde_label_transport', __( 'Transport', 'mde' ) ), $transport ),
        array( 'shield', get_theme_mod( 'mde_label_cancellation', __( 'Cancellation', 'mde' ) ), $cancellation ),
    ), static function ( $fact ) {
        return '' !== trim( (string) $fact[2] );
    } );
    $tabs = array_filter( array(
        'overview'  => get_theme_mod( 'mde_label_overview', __( 'Overview', 'mde' ) ),
        'itinerary' => $has_itinerary ? get_theme_mod( 'mde_label_itinerary', __( 'Itinerary', 'mde' ) ) : '',
        'included'  => $has_included ? get_theme_mod( 'mde_label_included', __( 'Included', 'mde' ) ) : '',
        'info'      => $has_info ? get_theme_mod( 'mde_label_info', __( 'Good to know', 'mde' ) ) : '',
        'faq'       => $faq ? get_theme_mod( 'mde_label_faq_short', __( 'FAQ', 'mde' ) ) : '',
        // Reviews are added by the team (Trips Point → Tour Content) and approved under Comments.
        // The section is always shown; before the first review it explains that none are published yet.
        'reviews'   => get_theme_mod( 'mde_label_reviews', __( 'Reviews', 'mde' ) ),
    ) );
    return get_defined_vars();
}
