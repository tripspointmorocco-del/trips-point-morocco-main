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

    static $memo = array();
    if ( isset( $memo[ $offset ] ) ) {
        return $memo[ $offset ];
    }

    $ids = get_posts( array(
        'post_type'      => 'mde_tour',
        'post_status'    => 'publish',
        'posts_per_page' => 8,
        'fields'         => 'ids',
        'no_found_rows'  => true,
        'meta_query'     => array( array( 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ) ),
    ) );

    $memo[ $offset ] = isset( $ids[ $offset ] ) ? (int) get_post_thumbnail_id( $ids[ $offset ] ) : 0;
    return $memo[ $offset ];
}

/**
 * Number of days a tour lasts, from its duration text ("3 Days / 2 Nights" is 3; "Full day" is 1).
 *
 * @param int $id Tour ID.
 * @return int 0 when the text gives no number.
 */
function tpm9_tour_days( $id ) {
    $text = strtolower( (string) tpm9_tour_meta( $id, 'duration' ) );
    if ( preg_match( '/(\d+)\s*-?\s*days?/', $text, $match ) ) {
        return (int) $match[1];
    }
    return preg_match( '/\b(?:full|half)[ -]day\b|\bday trip\b/', $text ) ? 1 : 0;
}

/**
 * Related-tour IDs for "You may also like": published, public tours other than the current one,
 * ranked by how close they are to it, then by the site's own tour order. Each shared tour type
 * counts 3, each shared destination 2, the same length in days 2 (one day apart 1) and the same
 * departure city 1. The result is cached until a tour or review changes (tpm9_catalog_generation()).
 *
 * @param int $exclude_id Tour to leave out (the current one).
 * @param int $limit      How many IDs to return.
 * @return int[]
 */
function tpm9_related_tour_ids( $exclude_id = 0, $limit = 3 ) {
    $exclude_id = absint( $exclude_id );
    $limit      = max( 1, min( 12, (int) $limit ) );
    $cache_key  = 'tpm9_related_' . md5( tpm9_catalog_generation() . '|' . $exclude_id . '|' . $limit );

    $cached = get_transient( $cache_key );
    if ( is_array( $cached ) ) {
        return $cached;
    }

    $ids = get_posts( array(
        'post_type'      => 'mde_tour',
        'post_status'    => 'publish',
        'has_password'   => false,
        'posts_per_page' => 100,
        'fields'         => 'ids',
        'orderby'        => 'menu_order date',
        'order'          => 'ASC',
        'no_found_rows'  => true,
        'post__not_in'   => $exclude_id ? array( $exclude_id ) : array(),
    ) );
    $ids = array_values( array_unique( array_map( 'absint', $ids ) ) );

    if ( $exclude_id && count( $ids ) > 1 ) {
        update_object_term_cache( array_merge( $ids, array( $exclude_id ) ), 'mde_tour' );
        update_meta_cache( 'post', array_merge( $ids, array( $exclude_id ) ) );
        $weights = array( 'mde_tour_type' => 3, 'mde_destination' => 2 );
        $terms_of = static function ( $id, $taxonomy ) {
            $terms = taxonomy_exists( $taxonomy ) ? get_the_terms( $id, $taxonomy ) : false;
            return $terms && ! is_wp_error( $terms ) ? wp_list_pluck( $terms, 'term_id' ) : array();
        };
        $city_of = static function ( $id ) {
            $parts = preg_split( '/\s*(?:→|->|–| to )\s*/iu', html_entity_decode( (string) tpm9_tour_meta( $id, 'location' ), ENT_QUOTES, 'UTF-8' ) );
            return count( $parts ) > 1 ? strtolower( trim( $parts[0] ) ) : '';
        };
        $mine = array(
            'tax'  => array(),
            'days' => tpm9_tour_days( $exclude_id ),
            'city' => $city_of( $exclude_id ),
        );
        foreach ( array_keys( $weights ) as $taxonomy ) {
            $mine['tax'][ $taxonomy ] = $terms_of( $exclude_id, $taxonomy );
        }
        $score = array();
        foreach ( $ids as $id ) {
            $points = 0;
            foreach ( $weights as $taxonomy => $weight ) {
                $points += $weight * count( array_intersect( $mine['tax'][ $taxonomy ], $terms_of( $id, $taxonomy ) ) );
            }
            $days = tpm9_tour_days( $id );
            if ( $mine['days'] && $days ) {
                $points += max( 0, 2 - abs( $mine['days'] - $days ) );
            }
            if ( '' !== $mine['city'] && $mine['city'] === $city_of( $id ) ) {
                ++$points;
            }
            $score[ $id ] = $points;
        }
        // Stable: equal scores keep the site's tour order.
        $order = array_flip( $ids );
        usort( $ids, static function ( $a, $b ) use ( $score, $order ) {
            return $score[ $b ] <=> $score[ $a ] ?: $order[ $a ] <=> $order[ $b ];
        } );
    }

    $ids = array_slice( $ids, 0, $limit );
    set_transient( $cache_key, $ids, DAY_IN_SECONDS );
    return $ids;
}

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
