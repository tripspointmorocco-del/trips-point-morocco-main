<?php
/**
 * Tour queries and tour-page helpers.
 *
 * Related tours, fallback imagery and the meeting-point map.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function tpm9_first_tour_image_id( $offset = 0 ) {
    if ( ! post_type_exists( 'mde_tour' ) ) {
        return 0;
    }

    // Keyed by language: Polylang filters the query, and the block migration
    // builds every language's Home page in one request.
    static $memo = array();
    $key = ( function_exists( 'pll_current_language' ) ? (string) pll_current_language() : '' ) . ':' . (int) $offset;
    if ( isset( $memo[ $key ] ) ) {
        return $memo[ $key ];
    }

    $ids = get_posts( array(
        'post_type'      => 'mde_tour',
        'post_status'    => 'publish',
        'posts_per_page' => 8,
        'fields'         => 'ids',
        'no_found_rows'  => true,
        'meta_query'     => array( array( 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ) ),
    ) );

    $memo[ $key ] = isset( $ids[ $offset ] ) ? (int) get_post_thumbnail_id( $ids[ $offset ] ) : 0;
    return $memo[ $key ];
}

/**
 * Related-tour IDs: one shuffled ID list cached in a transient so the same
 * "You may also like" set stays stable across requests instead of using
 * `orderby => rand` (which is expensive and changes every page load).
 */
function tpm9_related_tour_ids( $exclude_id = 0, $limit = 3 ) {
    $exclude_id = absint( $exclude_id );
    $limit      = max( 1, min( 12, (int) $limit ) );
    $cache_key  = 'tpm9_related_tour_ids';

    $ids = get_transient( $cache_key );
    if ( ! is_array( $ids ) || ! $ids ) {
        $ids = get_posts( array(
            'post_type'      => 'mde_tour',
            'post_status'    => 'publish',
            'posts_per_page' => 100,
            'fields'         => 'ids',
            'orderby'        => 'menu_order date',
            'order'          => 'ASC',
            'no_found_rows'  => true,
        ) );
        if ( $ids ) {
            shuffle( $ids );
            set_transient( $cache_key, $ids, WEEK_IN_SECONDS );
        }
    }

    $ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $ids ) ) ) );
    $ids = array_values( array_diff( $ids, array( $exclude_id ) ) );

    // Prefer tours that share a destination or tour type with the current one:
    // that is the "travelers also booked" pattern instead of a random set.
    $shared = array();
    if ( $exclude_id ) {
        $tax_query = array( 'relation' => 'OR' );
        foreach ( array( 'mde_destination', 'mde_tour_type' ) as $taxonomy ) {
            if ( ! taxonomy_exists( $taxonomy ) ) {
                continue;
            }
            $terms = get_the_terms( $exclude_id, $taxonomy );
            if ( $terms && ! is_wp_error( $terms ) ) {
                $tax_query[] = array(
                    'taxonomy' => $taxonomy,
                    'field'    => 'term_id',
                    'terms'    => wp_list_pluck( $terms, 'term_id' ),
                );
            }
        }
        if ( count( $tax_query ) > 1 ) {
            $shared = get_posts( array(
                'post_type'      => 'mde_tour',
                'post_status'    => 'publish',
                'posts_per_page' => $limit,
                'fields'         => 'ids',
                'orderby'        => 'menu_order date',
                'order'          => 'ASC',
                'no_found_rows'  => true,
                'post__not_in'   => array( $exclude_id ),
                'tax_query'      => $tax_query,
            ) );
        }
    }

    $ordered = array_merge( array_map( 'absint', (array) $shared ), $ids );
    $ordered = array_values( array_unique( $ordered ) );
    if ( count( $ordered ) >= $limit ) {
        return array_slice( $ordered, 0, $limit );
    }

    // Cache was too small: top up with the newest tours so a small site still
    // shows related content.
    $extra = get_posts( array(
        'post_type'      => 'mde_tour',
        'post_status'    => 'publish',
        'posts_per_page' => $limit,
        'fields'         => 'ids',
        'orderby'        => 'date',
        'order'          => 'DESC',
        'no_found_rows'  => true,
        'post__not_in'   => array_merge( array( $exclude_id ), $ordered ),
    ) );
    $ordered = array_merge( $ordered, array_map( 'absint', (array) $extra ) );

    return array_slice( array_values( array_unique( $ordered ) ), 0, $limit );
}
add_action( 'save_post_mde_tour', static function () { delete_transient( 'tpm9_related_tour_ids' ); } );
add_action( 'trashed_post', static function () { delete_transient( 'tpm9_related_tour_ids' ); } );

/**
 * Meeting-point map for the tour detail page.
 *
 * Prints an OpenStreetMap embed when the value contains coordinates, otherwise
 * a plain "open in map" link built from the address. No third-party script is
 * loaded — only a lazy iframe or a link — so nothing tracks the visitor.
 *
 * @param string $meeting Meeting point text or "lat, lng".
 * @return string Empty string when there is nothing to show.
 */
function tpm9_meeting_map( $meeting ) {
    $meeting = trim( (string) $meeting );
    if ( '' === $meeting ) {
        return '';
    }

    $output = '';
    if ( preg_match( '/(-?\d{1,3}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)/', $meeting, $m ) ) {
        $lat  = (float) $m[1];
        $lon  = (float) $m[2];
        $box  = 0.02;
        $bbox = rawurlencode( sprintf( '%F,%F,%F,%F', $lon - $box, $lat - $box, $lon + $box, $lat + $box ) );
        $src  = 'https://www.openstreetmap.org/export/embed.html?bbox=' . $bbox . '&layer=mapnik&marker=' . rawurlencode( $lat . ',' . $lon );
        $link = 'https://www.openstreetmap.org/?mlat=' . rawurlencode( $lat ) . '&mlon=' . rawurlencode( $lon ) . '#map=15/' . rawurlencode( $lat ) . '/' . rawurlencode( $lon );

        $output .= '<div class="tpm92-map"><iframe title="' . esc_attr( get_theme_mod( 'mde_ui_meeting_map', __( 'Meeting point map', 'mde' ) ) ) . '" src="' . esc_url( $src ) . '" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>';
        $output .= '<a href="' . esc_url( $link ) . '" target="_blank" rel="noopener nofollow">' . esc_html( get_theme_mod( 'mde_label_open_map', __( 'Open in OpenStreetMap', 'mde' ) ) ) . ' →</a></div>';
        return $output;
    }

    $search = 'https://www.openstreetmap.org/search?query=' . rawurlencode( $meeting );
    $output .= '<div class="tpm92-map tpm92-map--link"><a href="' . esc_url( $search ) . '" target="_blank" rel="noopener nofollow">' . esc_html( get_theme_mod( 'mde_label_view_map', __( 'View meeting point on the map', 'mde' ) ) ) . ' →</a></div>';
    return $output;
}
