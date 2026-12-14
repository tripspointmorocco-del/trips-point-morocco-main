<?php
/**
 * Lightweight SEO fallback: meta description and TouristTrip schema. Stands down when an SEO plugin is active.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function tpm9_has_seo_plugin() {
    return defined( 'RANK_MATH_VERSION' ) || defined( 'WPSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'AIOSEO_VERSION' ) || class_exists( 'WPSEO_Options' );
}

function tpm9_meta_description() {
    if ( tpm9_has_seo_plugin() ) return;
    $description = '';
    if ( is_singular() ) {
        $post = get_queried_object();
        if ( $post instanceof WP_Post ) {
            $description = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 28, '' );
        }
    } elseif ( is_front_page() ) {
        $description = (string) get_theme_mod( 'mde_hero_subtitle', get_bloginfo( 'description' ) );
    } elseif ( is_home() ) {
        $description = get_bloginfo( 'description' );
    }
    $description = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $description ) ) );
    if ( $description ) echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
}
add_action( 'wp_head', 'tpm9_meta_description', 3 );

function tpm9_tour_schema() {
    if ( ! is_singular( 'mde_tour' ) || tpm9_has_seo_plugin() ) return;
    $id = get_queried_object_id();
    if ( ! $id ) return;
    $description = has_excerpt( $id )
        ? get_the_excerpt( $id )
        : wp_trim_words( wp_strip_all_tags( strip_shortcodes( get_post_field( 'post_content', $id ) ) ), 40, '' );
    $description = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( strip_shortcodes( $description ) ) ) );
    $schema = array(
        '@context' => 'https://schema.org',
        '@type' => 'TouristTrip',
        'name' => get_the_title( $id ),
        'description' => $description,
        'url' => get_permalink( $id ),
    );
    if ( has_post_thumbnail( $id ) ) {
        $image = wp_get_attachment_image_url( get_post_thumbnail_id( $id ), 'full' );
        if ( $image ) $schema['image'] = array( $image );
    }

    $style = (string) tpm9_tour_meta( $id, 'private_shared' );
    if ( $style ) $schema['touristType'] = $style;

    $location = (string) tpm9_tour_meta( $id, 'location' );
    if ( $location ) {
        $schema['location'] = array(
            '@type' => 'Place',
            'name'  => $location,
        );
    }

    $itinerary = tpm9_lines( tpm9_tour_meta( $id, 'itinerary' ) );
    if ( $itinerary ) {
        $items = array();
        foreach ( $itinerary as $index => $line ) {
            $parts = array_map( 'trim', explode( '|', $line, 3 ) );
            $item  = array(
                '@type'    => 'ListItem',
                'position' => $index + 1,
                'name'     => $parts[0] ?: sprintf( tpm9_format_mod( 'mde_label_day', __( 'Day %d', 'mde' ) ), $index + 1 ),
            );
            if ( ! empty( $parts[1] ) ) $item['description'] = $parts[1];
            $items[] = $item;
        }
        $schema['itinerary'] = array(
            '@type'          => 'ItemList',
            'itemListElement'=> $items,
        );
    }

    $price = tpm9_price_number( tpm9_tour_meta( $id, 'price' ) );
    $currency = strtoupper( (string) tpm9_tour_meta( $id, 'currency', 'EUR' ) );
    if ( $price > 0 ) {
        $schema['offers'] = array(
            '@type' => 'Offer',
            'price' => $price,
            'priceCurrency' => preg_match( '/^[A-Z]{3}$/', $currency ) ? $currency : 'EUR',
            'url' => tpm9_tour_booking_url( $id ),
        );

        // Only claim availability when the tour data actually exposes it.
        $availability = (string) tpm9_tour_meta( $id, 'availability' );
        if ( $availability ) {
            $schema['offers']['availability'] = preg_match( '#^https?://#i', $availability )
                ? $availability
                : 'https://schema.org/' . ltrim( $availability, '/' );
        }
    }
    $rating = tpm9_tour_rating( $id );
    if ( ! empty( $rating['count'] ) && ! empty( $rating['average'] ) ) {
        $schema['aggregateRating'] = array(
            '@type' => 'AggregateRating',
            'ratingValue' => (float) $rating['average'],
            'reviewCount' => (int) $rating['count'],
            'bestRating' => 5,
            'worstRating' => 1,
        );
    }
    echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . '</script>' . "\n";
}
add_action( 'wp_head', 'tpm9_tour_schema', 30 );
