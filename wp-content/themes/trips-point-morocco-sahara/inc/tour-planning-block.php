<?php
/**
 * Editor fields and map links for the Single Tour planning sections.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function tpm9_register_tour_planning_block() {
    $script = 'tpm9-tour-planning-editor';
    wp_register_script( $script, get_theme_file_uri( 'assets/js/tour-planning-editor.js' ), array(
        'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n',
    ), tpm9_asset_version( 'assets/js/tour-planning-editor.js' ), true );

    register_block_type( 'tpm/tour-planning', array(
        'api_version'     => 3,
        'title'           => __( 'Tour Planning', 'mde' ),
        'category'        => 'theme',
        'attributes'      => array(
            'fit'   => array( 'type' => 'string', 'default' => '' ),
            'stops' => array( 'type' => 'string', 'default' => '' ),
        ),
        'supports'        => array( 'html' => false, 'multiple' => false, 'customClassName' => false ),
        'editor_script'   => $script,
        'render_callback' => '__return_empty_string', // The Single Tour template places these fields outside the overview.
    ) );
}
add_action( 'init', 'tpm9_register_tour_planning_block' );

function tpm9_tour_planning_inserter( $allowed, $context ) {
    if ( false === $allowed || ! isset( $context->post ) || 'mde_tour' === $context->post->post_type ) {
        return $allowed;
    }
    if ( true === $allowed ) {
        $allowed = array_keys( WP_Block_Type_Registry::get_instance()->get_all_registered() );
    }
    return array_values( array_diff( $allowed, array( 'tpm/tour-planning' ) ) );
}
add_filter( 'allowed_block_types_all', 'tpm9_tour_planning_inserter', 20, 2 );

function tpm9_tour_map_images( $post_id ) {
    $images = array();
    foreach ( wp_parse_id_list( get_post_meta( $post_id, '_tpm9_itinerary_map_ids', true ) ) as $id ) {
        if ( ! wp_attachment_is_image( $id ) ) {
            continue;
        }
        $image = wp_get_attachment_image( $id, 'large', false, array(
            'class'   => 'tpm92-route__illustration',
            'loading' => 'lazy',
        ) );
        if ( $image ) {
            $images[] = $image;
        }
    }
    return $images;
}

function tpm9_tour_route_stops( $value ) {
    if ( ! is_string( $value ) ) {
        return array();
    }
    $stops = array();
    foreach ( tpm9_lines( $value ) as $line ) {
        $parts = array_map( 'trim', explode( '|', $line ) );
        if ( 3 !== count( $parts ) || ! is_numeric( $parts[1] ) || ! is_numeric( $parts[2] ) ) {
            continue;
        }
        $name = sanitize_text_field( $parts[0] );
        $lat  = (float) $parts[1];
        $lon  = (float) $parts[2];
        if ( '' === $name || abs( $lat ) > 85 || abs( $lon ) > 180 ) {
            continue;
        }
        $stops[] = array( 'name' => $name, 'lat' => $lat, 'lon' => $lon );
        // The Google Maps browser URL supports three intermediate waypoints on mobile.
        if ( 5 === count( $stops ) ) {
            break;
        }
    }
    return $stops;
}

function tpm9_tour_overview( $map_in_itinerary ) {
    if ( ! $map_in_itinerary ) {
        the_content();
        return;
    }

    // The single-tour template already renders the map above the itinerary.
    $skip_map = static function ( $pre_render, $block ) {
        return 'tpm/route-map' === $block['blockName'] && ! empty( $block['attrs']['inItinerary'] ) ? '' : $pre_render;
    };
    add_filter( 'pre_render_block', $skip_map, 10, 2 );
    try {
        the_content();
    } finally {
        remove_filter( 'pre_render_block', $skip_map, 10 );
    }
}

function tpm9_tour_directions_url( $stops ) {
    $coordinates = array_map( static function ( $stop ) {
        return $stop['lat'] . ',' . $stop['lon'];
    }, $stops );
    $query = array(
        'api'         => 1,
        'origin'      => $coordinates[0],
        'destination' => $coordinates[ count( $coordinates ) - 1 ],
        'travelmode'  => 'driving',
    );
    $waypoints = array_slice( $coordinates, 1, -1 );
    if ( $waypoints ) {
        $query['waypoints'] = implode( '|', $waypoints );
    }

    return 'https://www.google.com/maps/dir/?' . http_build_query( $query, '', '&', PHP_QUERY_RFC3986 );
}
