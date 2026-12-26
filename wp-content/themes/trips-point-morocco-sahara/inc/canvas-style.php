<?php
/**
 * Style and order of the tour page sections, set in the tour canvas.
 *
 * Saved for one tour (post meta) or for all tours (option). A tour with its own style ignores the
 * shared one. Nothing is printed until something is set.
 *
 * @package TripsPoint
 */

defined( 'ABSPATH' ) || exit;

const TPM9_TOUR_STYLE_META   = '_tpm9_tour_style';
const TPM9_TOUR_STYLE_OPTION = 'tpm9_tour_style';

/** Sections that can move, in their built-in order. */
const TPM9_TOUR_SECTIONS = array( 'overview', 'itinerary', 'included', 'info', 'faq', 'reviews' );

/** Every part of the tour page that can be styled: key => selector and name. */
function tpm9_tour_style_parts() {
    return array(
        'head'      => array( '.tpm92-head', __( 'Title', 'mde' ) ),
        'facts'     => array( '.tpm92-facts', __( 'Facts', 'mde' ) ),
        'strip'     => array( '.tpm92-booking-strip', __( 'Booking strip', 'mde' ) ),
        'overview'  => array( '#overview', __( 'Overview', 'mde' ) ),
        'itinerary' => array( '#itinerary', __( 'Itinerary', 'mde' ) ),
        'included'  => array( '#included', __( 'Included', 'mde' ) ),
        'info'      => array( '#info', __( 'Good to know', 'mde' ) ),
        'faq'       => array( '#faq', __( 'Questions', 'mde' ) ),
        'reviews'   => array( '#reviews', __( 'Reviews', 'mde' ) ),
        'prices'    => array( '#tour-prices', __( 'Price table', 'mde' ) ),
        'quote'     => array( '.tp-tour-quote', __( 'Quote', 'mde' ) ),
        'related'   => array( '.tpm92-tour > section:has(#related-title)', __( 'Related tours', 'mde' ) ),
    );
}

/**
 * CSS for each setting. {s} is the section's selector, {k} its key and {v} the value.
 * The canvas script fills in the same rules, so the preview is what visitors get.
 */
function tpm9_tour_style_rules() {
    $own = array( '.tp-accordion__icon', '.tpm9-cv-handle' );
    foreach ( array( '.tp-btn:not(.tp-btn--light)', '.tpm92-timeline__link', '.tpm-route-map-frame', '.tpm-route-map-key', '.tp-prices__card', '.tp-tour-card' ) as $box ) {
        array_push( $own, $box, $box . ' *' );
    }
    $own = implode( ',', $own );
    return array(
        // Cards inside the section show the section's own colour.
        'bg'    => '{s}{background:{v}!important;padding-inline:clamp(1rem,3vw,2rem)!important}'
            . '{s} :is(.tpm92-overview-card,.tpm92-highlights,.tpm92-info,.tp-review-summary,.tpm92-facts>div){background:transparent!important;box-shadow:none!important}'
            . '{s}.tp-prices{padding-block:clamp(1.5rem,3vw,2.5rem)}',
        // Solid buttons, and boxes with their own background (map, price table, tour cards), keep their own text colour.
        'color' => '{s},{s} :not(' . $own . '),{s} li:not(.tpm-route-map-key *)::marker{color:{v}!important}'
            . '{s} .tp-btn--light{border-color:{v}!important}'
            . '{s} :is(.tpm-route-map-frame,.tpm-route-map-key,.tp-prices__card,.tp-tour-card){color:var(--tp-ink)}',
        'size'  => '{s}{zoom:{v}%}',
        'pad'   => '{s}{padding-block:{v}px!important}',
        'hide'  => '@media(max-width:719px){{s},.tpm92-tabs li:has([href="#{k}"]){display:none!important}}',
    );
}

/** One section's settings with only known names and safe values. */
function tpm9_style_row_clean( $in ) {
    $row = array();
    if ( ! is_array( $in ) ) {
        return $row;
    }
    foreach ( array( 'bg', 'color' ) as $name ) {
        $hex = isset( $in[ $name ] ) && is_string( $in[ $name ] ) ? sanitize_hex_color( $in[ $name ] ) : '';
        if ( $hex ) {
            $row[ $name ] = $hex;
        }
    }
    foreach ( array( 'size' => array( 80, 150 ), 'pad' => array( 0, 160 ) ) as $name => $range ) {
        if ( isset( $in[ $name ] ) && is_numeric( $in[ $name ] ) ) {
            $row[ $name ] = max( $range[0], min( $range[1], (int) $in[ $name ] ) );
        }
    }
    if ( ! empty( $in['hide'] ) ) {
        $row['hide'] = 1;
    }
    return $row;
}

/** Words for the style controls, on tours and pages. */
function tpm9_style_texts() {
    return array(
        'style'   => __( 'Style', 'mde' ),
        'bg'      => __( 'Background', 'mde' ),
        'color'   => __( 'Text colour', 'mde' ),
        'size'    => __( 'Text size', 'mde' ),
        'pad'     => __( 'Space above and below', 'mde' ),
        'hide'    => __( 'Hide on phones', 'mde' ),
        'current' => __( 'as designed', 'mde' ),
        'clear'   => __( 'Clear', 'mde' ),
        'reset'   => __( 'Reset section', 'mde' ),
        'close'   => __( 'Close', 'mde' ),
    );
}

/** @return array{order:string[],sections:array<string,array>} */
function tpm9_tour_style_clean( $style ) {
    $style = is_array( $style ) ? $style : array();
    $order = array_filter( (array) ( $style['order'] ?? array() ), 'is_string' );
    $order = array_values( array_unique( array_intersect( $order, TPM9_TOUR_SECTIONS ) ) );
    $order = array_merge( $order, array_values( array_diff( TPM9_TOUR_SECTIONS, $order ) ) );
    $clean = array( 'order' => $order, 'sections' => array() );
    foreach ( array_keys( tpm9_tour_style_parts() ) as $key ) {
        $row = tpm9_style_row_clean( $style['sections'][ $key ] ?? null );
        if ( $row ) {
            $clean['sections'][ $key ] = $row;
        }
    }
    return $clean;
}

/** The style a tour shows: its own, else the shared one. */
function tpm9_tour_style( $id ) {
    $own = get_post_meta( $id, TPM9_TOUR_STYLE_META, true );
    return tpm9_tour_style_clean( is_array( $own ) ? $own : get_option( TPM9_TOUR_STYLE_OPTION ) );
}

/** The section tabs in display order. */
function tpm9_tour_sort_tabs( $id, $tabs ) {
    return array_merge( array_intersect_key( array_flip( tpm9_tour_style( $id )['order'] ), $tabs ), $tabs );
}

add_action( 'wp_head', static function () {
    if ( ! is_singular( 'mde_tour' ) || tpm9_canvas_tour() ) { // The canvas prints its own preview.
        return;
    }
    $css   = '';
    $parts = tpm9_tour_style_parts();
    $rules = tpm9_tour_style_rules();
    foreach ( tpm9_tour_style( get_queried_object_id() )['sections'] as $key => $row ) {
        foreach ( $row as $name => $value ) {
            $css .= strtr( $rules[ $name ], array( '{s}' => 'body ' . $parts[ $key ][0] . ':not(#_)', '{k}' => $key, '{v}' => $value ) );
        }
    }
    if ( '' !== $css ) {
        echo '<style id="tpm9-tour-style">' . $css . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed rules with cleaned colours and numbers.
    }
}, 101 );

/** What the canvas script needs. */
function tpm9_tour_style_config( $id ) {
    $own    = get_post_meta( $id, TPM9_TOUR_STYLE_META, true );
    $shared = get_option( TPM9_TOUR_STYLE_OPTION );
    $parts  = tpm9_tour_style_parts();
    $json   = static function ( $style ) {
        $style             = tpm9_tour_style_clean( $style );
        $style['sections'] = (object) $style['sections'];
        return $style;
    };
    return array(
        'scope'    => is_array( $own ) || ! is_array( $shared ) ? 'tour' : 'shared',
        'current'  => $json( tpm9_tour_style( $id ) ),
        'shared'   => $json( $shared ),
        'all'      => current_user_can( 'edit_theme_options' ),
        'movable'  => tpm9_layout_block_names( 'tour' ) ? array() : TPM9_TOUR_SECTIONS, // A saved page layout sets its own order.
        'parts'    => $parts,
        'rules'    => array_replace( tpm9_tour_style_rules(), array( 'hide' => '{s}{opacity:.45}' ) ), // Still there to edit, but faded.
        'text'     => tpm9_style_texts() + array(
            'scope'   => __( 'Use this style and order on', 'mde' ),
            'tour'    => __( 'This tour only', 'mde' ),
            'allOpt'  => __( 'All tours', 'mde' ),
            'shared'  => __( 'Same as the other tours', 'mde' ),
            'allNote' => __( 'Tours that have their own style keep it.', 'mde' ),
        ),
    );
}
