<?php
/**
 * Choices on a tour, set in the tour editor and priced per person: where to stay (pick one)
 * and extras such as activities or meals (pick any). A tour with none entered shows nothing.
 */
defined( 'ABSPATH' ) || exit;

/** "Name | price" lines to activities; lines without a name and a price are dropped. */
function tpm9_parse_activities( $text ) {
    $out = array();
    foreach ( preg_split( '/\R/', (string) $text ) as $line ) {
        $parts = explode( '|', $line, 2 );
        $name  = sanitize_text_field( $parts[0] );
        $price = isset( $parts[1] ) ? tpm9_price_number( $parts[1] ) : 0;
        if ( '' !== $name && $price > 0 ) {
            $out[ $name ] = round( $price, 2 );
        }
    }
    return $out;
}

/** "Name | price" lines to stay choices; a line with no price is included in the tour. */
function tpm9_parse_stays( $text ) {
    $out = array();
    foreach ( preg_split( '/\R/', (string) $text ) as $line ) {
        $parts = explode( '|', $line, 2 );
        $name  = sanitize_text_field( $parts[0] );
        if ( '' !== $name ) {
            $out[ $name ] = isset( $parts[1] ) ? round( tpm9_price_number( $parts[1] ), 2 ) : 0.0;
        }
    }
    return $out;
}

/** A tour's stay choices. Tours saved before the list existed keep their Standard and Luxury camp. */
function tpm9_tour_stays( $tour_id ) {
    $text = (string) get_post_meta( $tour_id, '_tpm9_stays', true );
    $camp = (float) get_post_meta( $tour_id, '_tpm9_camp_upgrade', true );
    if ( '' !== $text || $camp <= 0 ) {
        return tpm9_parse_stays( $text );
    }
    return array(
        get_theme_mod( 'mde_label_camp_standard', __( 'Standard desert camp', 'mde' ) ) => 0.0,
        get_theme_mod( 'mde_label_camp_luxury', __( 'Luxury desert camp', 'mde' ) )     => $camp,
    );
}

/** The stay the customer picked; the first one when nothing valid was posted. */
function tpm9_picked_stay( $stays, $source ) {
    $pick = sanitize_text_field( wp_unslash( $source['camp'] ?? '' ) );
    if ( isset( $stays[ $pick ] ) ) {
        return $pick;
    }
    // Pages cached before the list existed still post "luxury".
    if ( 'luxury' === $pick && array_filter( $stays ) ) {
        return (string) array_key_first( array_filter( $stays ) );
    }
    return (string) array_key_first( $stays );
}

/** @return array{stays: array<string, float>, activities: array<string, float>} */
function tpm9_tour_extras( $tour_id ) {
    return array(
        'stays'      => tpm9_tour_stays( $tour_id ),
        'activities' => tpm9_parse_activities( get_post_meta( $tour_id, '_tpm9_activities', true ) ),
    );
}

/** The posted choices that this tour really offers, as label => price per person. */
function tpm9_chosen_extras( $tour_id, $source = null ) {
    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The booking handlers check the nonce first.
    $source = null === $source ? $_POST : $source;
    $extras = tpm9_tour_extras( $tour_id );
    $chosen = array();
    // phpcs:disable WordPress.Security.NonceVerification.Missing -- The booking handlers check the nonce first.
    $stay = tpm9_picked_stay( $extras['stays'], $source );
    if ( ( $extras['stays'][ $stay ] ?? 0 ) > 0 ) {
        $chosen[ $stay ] = $extras['stays'][ $stay ];
    }
    $posted = isset( $source['activities'] ) && is_array( $source['activities'] )
        ? array_map( 'sanitize_text_field', wp_unslash( $source['activities'] ) )
        : array();
    // phpcs:enable
    return $chosen + array_intersect_key( $extras['activities'], array_flip( $posted ) );
}

// After group prices (10) and the offer (20): extras are never discounted by an offer.
add_filter( 'tpmtours3_adult_price', static function ( $price, $tour_id ) {
    return (float) $price + array_sum( tpm9_chosen_extras( $tour_id ) );
}, 30, 2 );

// Coupons come off the tour price only, never the extras.
add_filter( 'tpmtours3_discountable_subtotal', static function ( $subtotal, $tour_id, $adults ) {
    return (float) $subtotal - $adults * array_sum( tpm9_chosen_extras( $tour_id ) );
}, 10, 3 );

/** Keep what was chosen on the booking, for the team and the emails. */
add_action( 'added_post_meta', static function ( $meta_id, $booking_id, $key ) {
    if ( '_tpm_total' !== $key || 'tpm_booking' !== get_post_type( $booking_id ) ) {
        return;
    }
    $tour_id = (int) get_post_meta( $booking_id, '_tpm_tour_id', true );
    $lines   = array();
    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked by the booking handler.
    $stays = tpm9_tour_extras( $tour_id )['stays'];
    $stay  = tpm9_picked_stay( $stays, $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
    if ( '' !== $stay && $stays[ $stay ] <= 0 ) {
        $lines[] = $stay . ' (' . __( 'included', 'mde' ) . ')';
    }
    foreach ( tpm9_chosen_extras( $tour_id ) as $name => $price ) {
        $lines[] = $name . ' (+' . $price . ' / person)';
    }
    if ( $lines ) {
        update_post_meta( $booking_id, '_tpm9_extras', wp_slash( implode( "\n", $lines ) ) );
    }
}, 10, 3 );

/** The rest of the booking, added under the plugin's own email text. */
add_filter( 'tpmtours3_booking_email_extra', static function ( $text, $booking_id, $reader = 'team' ) {
    $get  = static function ( $key ) use ( $booking_id ) {
        return (string) get_post_meta( $booking_id, $key, true );
    };
    $rows = array();
    // The team's message already names the travellers, language and total.
    if ( 'customer' === $reader ) {
        $rows[ __( 'Travellers', 'mde' ) ]     = $get( '_tpm_guests' );
        $rows[ __( 'Guide language', 'mde' ) ] = $get( '_tpm_language' );
        $rows[ __( 'Estimated total', 'mde' ) ] = trim( $get( '_tpm_total' ) . ' ' . $get( '_tpm_currency' ) );
        $rows[ __( 'Email', 'mde' ) ]          = $get( '_tpm_email' );
    }
    $rows[ __( 'Phone', 'mde' ) ]            = $get( '_tpm_phone' );
    $rows[ __( 'Hotel pickup', 'mde' ) ]     = '1' === $get( '_tpm_hotel_pickup' ) ? ( $get( '_tpm_pickup_location' ) ?: __( 'Yes', 'mde' ) ) : '';
    $rows[ __( 'Special requests', 'mde' ) ] = $get( '_tpm_special_requests' );
    foreach ( array_filter( $rows ) as $label => $value ) {
        $text .= "\n" . $label . ': ' . $value;
    }
    $extras = $get( '_tpm9_extras' );
    return '' === $extras ? $text . "\n" : $text . "\n\n" . __( 'Accommodation and activities:', 'mde' ) . "\n" . $extras . "\n";
}, 10, 3 );

add_action( 'add_meta_boxes_tpm_booking', static function ( $post ) {
    $extras = (string) get_post_meta( $post->ID, '_tpm9_extras', true );
    if ( '' === $extras ) {
        return;
    }
    add_meta_box( 'tpm9-booking-extras', __( 'Chosen extras', 'mde' ), static function () use ( $extras ) {
        echo '<p>' . nl2br( esc_html( $extras ) ) . '</p>';
    }, 'tpm_booking', 'side', 'high' );
} );

/* Tour editor ----------------------------------------------------------- */

add_action( 'add_meta_boxes_mde_tour', static function () {
    add_meta_box( 'tpm9-tour-extras', __( 'Accommodation and extra activities', 'mde' ), static function ( $post ) {
        wp_nonce_field( 'tpm9_tour_extras_' . $post->ID, 'tpm9_tour_extras_nonce' );
        $lines = '';
        foreach ( tpm9_tour_stays( $post->ID ) as $name => $price ) {
            $lines .= $name . ( $price > 0 ? ' | ' . $price : '' ) . "\n";
        }
        ?>
        <p><label for="tpm9-stays"><strong><?php esc_html_e( 'Where to stay (hotel, riad, camp)', 'mde' ); ?></strong></label><br>
        <textarea id="tpm9-stays" class="large-text" rows="4" name="tpm9_stays"><?php echo esc_textarea( trim( $lines ) ); ?></textarea><br>
        <span class="description"><?php esc_html_e( 'The customer picks one. Leave the price empty when it is included; the first one is selected to start.', 'mde' ); ?></span></p>
        <p><label for="tpm9-activities"><strong><?php esc_html_e( 'Extras (activities, meals, restaurants)', 'mde' ); ?></strong></label><br>
        <textarea id="tpm9-activities" class="large-text" rows="5" name="tpm9_activities"><?php echo esc_textarea( (string) get_post_meta( $post->ID, '_tpm9_activities', true ) ); ?></textarea><br>
        <span class="description"><?php esc_html_e( 'One per line: name | price per person. Example: Quad biking | 35', 'mde' ); ?></span></p>
        <?php
    }, 'mde_tour', 'normal', 'high' );
} );

add_action( 'save_post_mde_tour', static function ( $tour_id ) {
    $nonce = isset( $_POST['tpm9_tour_extras_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['tpm9_tour_extras_nonce'] ) ) : '';
    if ( ! wp_verify_nonce( $nonce, 'tpm9_tour_extras_' . $tour_id ) || ! current_user_can( 'edit_post', $tour_id ) ) {
        return;
    }
    tpm9_save_extras(
        $tour_id,
        sanitize_textarea_field( wp_unslash( $_POST['tpm9_stays'] ?? '' ) ),
        sanitize_textarea_field( wp_unslash( $_POST['tpm9_activities'] ?? '' ) )
    );
} );

/** Store both lists; an empty one removes the choice from the tour. */
function tpm9_save_extras( $tour_id, $stays, $text ) {
    '' !== $stays ? update_post_meta( $tour_id, '_tpm9_stays', wp_slash( $stays ) ) : delete_post_meta( $tour_id, '_tpm9_stays' );
    // The list replaces the old single camp price, which would otherwise bring Standard and Luxury back.
    delete_post_meta( $tour_id, '_tpm9_camp_upgrade' );
    '' !== $text ? update_post_meta( $tour_id, '_tpm9_activities', wp_slash( $text ) ) : delete_post_meta( $tour_id, '_tpm9_activities' );
}

/* Saving from the dashboard editor --------------------------------------- */

add_action( 'wp_ajax_tpm9_save_extras', static function () {
    $tour_id = isset( $_POST['tour_id'] ) ? absint( $_POST['tour_id'] ) : 0;
    check_ajax_referer( 'tpm9_extras_' . $tour_id, 'nonce' );
    if ( 'mde_tour' !== get_post_type( $tour_id ) || ! current_user_can( 'edit_post', $tour_id ) ) {
        wp_send_json_error( null, 403 );
    }
    $lines = static function ( $names, $prices ) {
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked above.
        $names  = array_map( 'sanitize_text_field', (array) wp_unslash( $_POST[ $names ] ?? array() ) );
        $prices = array_map( 'sanitize_text_field', (array) wp_unslash( $_POST[ $prices ] ?? array() ) );
        // phpcs:enable
        $out = array();
        foreach ( $names as $i => $name ) {
            $out[] = str_replace( '|', '/', $name ) . ' | ' . ( $prices[ $i ] ?? '' );
        }
        return $out;
    };
    tpm9_save_extras(
        $tour_id,
        // Stays need a name; activities need a name and a price.
        implode( "\n", array_filter( $lines( 'stay_names', 'stay_prices' ), 'tpm9_parse_stays' ) ),
        implode( "\n", array_filter( $lines( 'names', 'prices' ), 'tpm9_parse_activities' ) )
    );
    do_action( 'litespeed_purge_post', $tour_id );
    wp_send_json_success();
} );

/* Dashboard page for every tour ----------------------------------------- */

add_action( 'admin_menu', static function () {
    add_submenu_page( 'edit.php?post_type=mde_tour', __( 'Stays and extras', 'mde' ), __( 'Stays and extras', 'mde' ), 'edit_posts', 'tpm9-extras', 'tpm9_extras_page' );
} );

function tpm9_extras_page() {
    $tours = get_posts( array(
        'post_type'      => 'mde_tour',
        'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
        'posts_per_page' => -1,
        'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
    ) );
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'Stays and extras', 'mde' ); ?></h1>
        <p class="description"><?php esc_html_e( 'Open a tour, set where to stay and its extras, then save it. A tour with nothing entered offers no extras.', 'mde' ); ?></p>
        <style>
            .tpm92-extras-edit { max-width: 34rem; margin-bottom: 8px; padding: 12px; }
            .tpm92-extras-edit summary { font-weight: 600; cursor: pointer; }
            .tpm92-extras-edit label { display: grid; gap: 4px; }
            .tpm92-extras-edit__row { display: grid; grid-template-columns: minmax(0, 1fr) 6rem 2.5rem; gap: 8px; margin-bottom: 8px; }
        </style>
        <?php
        foreach ( $tours as $tour ) {
            get_template_part( 'template-parts/tours/extras-editor', null, array( 'id' => $tour->ID, 'title' => get_the_title( $tour ), 'stay' => true ) );
        }
        ?>
    </div>
    <?php
}
