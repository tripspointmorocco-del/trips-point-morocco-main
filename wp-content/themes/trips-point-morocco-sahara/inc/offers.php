<?php
/**
 * Tour offers, managed in Trips Point → Offers.
 *
 * Three types: a percentage off, an extra included free, or a label only. A percentage
 * lowers the adult price everywhere it is shown and in the booking total; children and
 * infants keep their own prices, as they do with group prices. An offer applies to bookings
 * made between its start and end dates (site timezone, both inclusive). When a tour is in
 * more than one live offer, the first in the list wins.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

const TPM9_OFFERS_OPTION   = 'tpm9_offers';
const TPM9_OFFERS_BOUNDARY = 'tpm9_offers_boundary';

/** Saved offers, in the order they were added. */
function tpm9_offers() {
    $offers = get_option( TPM9_OFFERS_OPTION, array() );
    return is_array( $offers ) ? $offers : array();
}

/**
 * Clean one offer from the dashboard form (unslashed input).
 *
 * @return array
 */
function tpm9_offer_sanitize( array $input ) {
    $text = static function ( $key, $length ) use ( $input ) {
        $value = isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? sanitize_text_field( $input[ $key ] ) : '';
        return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $length ) : substr( $value, 0, $length );
    };
    $date = static function ( $key ) use ( $input ) {
        $value = isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? $input[ $key ] : '';
        return preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? $value : '';
    };
    $type = isset( $input['type'] ) && in_array( $input['type'], array( 'percent', 'perk', 'label' ), true ) ? $input['type'] : 'label';

    return array(
        'id'      => isset( $input['id'] ) && is_string( $input['id'] ) ? sanitize_key( $input['id'] ) : '',
        'on'      => ! empty( $input['on'] ),
        'type'    => $type,
        'label'   => $text( 'label', 24 ),
        'percent' => max( 0, min( 70, isset( $input['percent'] ) ? (int) $input['percent'] : 0 ) ),
        'perk'    => $text( 'perk', 70 ),
        'start'   => $date( 'start' ),
        'end'     => $date( 'end' ),
        'tours'   => isset( $input['tours'] ) && is_array( $input['tours'] ) ? array_values( array_unique( array_filter( array_map( 'absint', $input['tours'] ) ) ) ) : array(),
    );
}

/** What is missing before an offer can be saved, or an empty string. */
function tpm9_offer_problem( array $offer ) {
    if ( 'percent' === $offer['type'] && $offer['percent'] < 1 ) {
        return __( 'Enter a percentage between 1 and 70.', 'mde' );
    }
    if ( 'perk' === $offer['type'] && '' === $offer['perk'] ) {
        return __( 'Say what is included free.', 'mde' );
    }
    if ( 'label' === $offer['type'] && '' === $offer['label'] ) {
        return __( 'Enter the label to show on the photo.', 'mde' );
    }
    if ( ! $offer['tours'] ) {
        return __( 'Choose at least one tour.', 'mde' );
    }
    if ( '' !== $offer['start'] && '' !== $offer['end'] && $offer['end'] < $offer['start'] ) {
        return __( 'The end date is before the start date.', 'mde' );
    }
    return '';
}

/** "off", "scheduled", "ended" or "live". */
function tpm9_offer_status( array $offer, $today = '' ) {
    $today = $today ?: wp_date( 'Y-m-d' );
    if ( empty( $offer['on'] ) ) {
        return 'off';
    }
    if ( ! empty( $offer['start'] ) && $today < $offer['start'] ) {
        return 'scheduled';
    }
    if ( ! empty( $offer['end'] ) && $today > $offer['end'] ) {
        return 'ended';
    }
    return 'live';
}

/** The live offer for a tour, or null. */
function tpm9_tour_offer( $tour_id ) {
    foreach ( tpm9_offers() as $offer ) {
        if ( 'live' === tpm9_offer_status( $offer ) && in_array( (int) $tour_id, $offer['tours'], true ) ) {
            return $offer;
        }
    }
    return null;
}

/** An adult price with the tour's live percentage offer taken off. */
function tpm9_offer_price( $tour_id, $price ) {
    $offer = tpm9_tour_offer( $tour_id );
    if ( ! $offer || 'percent' !== $offer['type'] || $price <= 0 ) {
        return $price;
    }
    return round( $price * ( 100 - $offer['percent'] ) / 100, 2 );
}

/** Text for the label on the photo; a percentage offer without one says how much. */
function tpm9_offer_label( array $offer ) {
    if ( '' !== $offer['label'] ) {
        return $offer['label'];
    }
    /* translators: %d: percentage */
    return 'percent' === $offer['type'] ? sprintf( __( '%d%% off', 'mde' ), $offer['percent'] ) : '';
}

/** "Offer ends 31 March 2027", or an empty string when there is no end date. */
function tpm9_offer_ends_text( array $offer ) {
    if ( empty( $offer['end'] ) ) {
        return '';
    }
    $date = wp_date( get_option( 'date_format', 'j F Y' ), strtotime( $offer['end'] . ' 12:00:00 UTC' ) );
    return str_replace( '{date}', $date, tpm9_mod( 'mde_offer_ends' ) );
}

/* Booking -------------------------------------------------------------- */

// After the group-price filter (priority 10), so the percentage comes off the group price too.
add_filter( 'tpmtours3_adult_price', static function ( $price, $tour_id ) {
    return tpm9_offer_price( $tour_id, (float) $price );
}, 20, 2 );

/** Note on the booking which offer the visitor saw, so the team can honour it. */
function tpm9_offer_record_booking( $meta_id, $booking_id, $key ) {
    if ( '_tpm_total' !== $key || 'tpm_booking' !== get_post_type( $booking_id ) ) {
        return;
    }
    $offer = tpm9_tour_offer( (int) get_post_meta( $booking_id, '_tpm_tour_id', true ) );
    if ( ! $offer ) {
        return;
    }
    $detail = 'percent' === $offer['type']
        ? sprintf( /* translators: %d: percentage */ __( '%d%% off the adult price', 'mde' ), $offer['percent'] )
        : ( 'perk' === $offer['type'] ? $offer['perk'] : '' );
    update_post_meta( $booking_id, '_tpm9_offer', implode( ': ', array_filter( array( tpm9_offer_label( $offer ), $detail ) ) ) );
}
add_action( 'added_post_meta', 'tpm9_offer_record_booking', 10, 3 );

add_action( 'add_meta_boxes_tpm_booking', static function ( $post ) {
    $offer = (string) get_post_meta( $post->ID, '_tpm9_offer', true );
    if ( '' === $offer ) {
        return;
    }
    add_meta_box( 'tpm9-booking-offer', __( 'Offer at time of booking', 'mde' ), static function () use ( $offer ) {
        echo '<p><strong>' . esc_html( $offer ) . '</strong></p>';
    }, 'tpm_booking', 'side', 'high' );
} );

/* Caches --------------------------------------------------------------- */

/** Forget cached totals and pages so the new prices show. */
function tpm9_offers_flush() {
    if ( function_exists( 'tpm9_catalog_bump' ) ) {
        tpm9_catalog_bump();
    }
    do_action( 'litespeed_purge_all' ); // Does nothing without LiteSpeed Cache.
}
add_action( TPM9_OFFERS_BOUNDARY, 'tpm9_offers_flush' );

/** Flush again at each coming midnight on which an offer starts or stops. */
function tpm9_offers_schedule() {
    wp_unschedule_hook( TPM9_OFFERS_BOUNDARY );
    $times = array();
    foreach ( tpm9_offers() as $offer ) {
        foreach ( array( array( $offer['start'], '' ), array( $offer['end'], ' +1 day' ) ) as list( $date, $shift ) ) {
            if ( empty( $offer['on'] ) || '' === $date ) {
                continue;
            }
            $time = ( new DateTimeImmutable( $date . ' 00:00:00', wp_timezone() ) )->modify( '+0 day' . $shift )->getTimestamp();
            if ( $time > time() ) {
                $times[ $time ] = true;
            }
        }
    }
    foreach ( array_keys( $times ) as $time ) {
        wp_schedule_single_event( $time, TPM9_OFFERS_BOUNDARY );
    }
}

/** Store the list and refresh everything that shows a price. */
function tpm9_offers_save( array $offers ) {
    update_option( TPM9_OFFERS_OPTION, array_values( $offers ), true );
    tpm9_offers_schedule();
    tpm9_offers_flush();
}
