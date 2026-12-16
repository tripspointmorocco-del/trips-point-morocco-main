<?php
/**
 * Trip details and photos from the current selection or a single tour's category.
 *
 * @package TripsPoint
 */
defined( 'ABSPATH' ) || exit;

$ids   = $args['ids'] ?? array();
$label = $args['label'] ?? '';
if ( isset( $args['filters'] ) ) {
    $ids = wp_list_pluck( wp_list_filter( $GLOBALS['wp_query']->posts, array( 'post_password' => '' ) ), 'ID' );
    $labels = array();
    foreach ( $args['filters'] as $taxonomy => $slug ) {
        $term = $slug ? get_term_by( 'slug', $slug, $taxonomy ) : false;
        if ( $term ) {
            $labels[] = $term->name;
        }
    }
    $label = implode( ' · ', $labels );
} elseif ( ! empty( $args['tour_id'] ) ) {
    $id = (int) $args['tour_id'];
    if ( post_password_required( $id ) ) {
        return;
    }
    $ids = array( $id );
    foreach ( array( 'mde_tour_type', 'mde_destination' ) as $taxonomy ) {
        $terms = get_the_terms( $id, $taxonomy );
        if ( ! $terms || is_wp_error( $terms ) ) {
            continue;
        }
        $label = implode( ' · ', wp_list_pluck( $terms, 'name' ) );
        $ids = array_merge( $ids, get_posts( array(
            'post_type'        => 'mde_tour',
            'post_status'      => 'publish',
            'has_password'     => false,
            'posts_per_page'   => 8,
            'post__not_in'     => array( $id ),
            'suppress_filters' => false,
            'tax_query'        => array( array(
                'taxonomy' => $taxonomy,
                'terms'    => wp_list_pluck( $terms, 'term_id' ),
            ) ),
            'fields'           => 'ids',
        ) ) );
        break;
    }
}
if ( ! $ids ) {
    return;
}

$label = $label ?: __( 'Morocco tours', 'mde' );
$fields = array(
    'location'  => array( __( 'Routes', 'mde' ), 'pin' ),
    'duration'  => array( __( 'Duration', 'mde' ), 'clock' ),
    'transport' => array( __( 'Transport', 'mde' ), 'car' ),
    'languages' => array( __( 'Languages', 'mde' ), 'globe' ),
);
$items = array();
foreach ( $fields as $key => list( $title, $icon ) ) {
    $values = array();
    foreach ( $ids as $tour_id ) {
        $value = trim( (string) tpm9_tour_meta( $tour_id, $key ) );
        if ( '' !== $value ) {
            $values[ $value ] = $value;
        }
        if ( count( $values ) >= 3 ) {
            break;
        }
    }
    if ( $values ) {
        $items[] = array( 'title' => $title, 'icon' => $icon, 'text' => implode( ' · ', $values ), 'metric' => '' );
    }
}
get_template_part( 'template-parts/home/why', null, array(
    'kicker' => $label,
    'title'  => __( 'Trips at a glance', 'mde' ),
    'intro'  => '',
    'items'  => $items,
) );

// Take one photo per tour before filling spare slots with additional images.
$galleries = array_map( 'tpm9_tour_gallery_ids', $ids );
$photos = array();
for ( $i = 0; $i < 8; $i++ ) {
    foreach ( array_column( $galleries, $i ) as $photo ) {
        if ( ! isset( $photos[ $photo ] ) && wp_attachment_is_image( $photo ) ) {
            $photos[ $photo ] = $photo;
            if ( 6 === count( $photos ) ) {
                break 2;
            }
        }
    }
}
get_template_part( 'template-parts/home/gallery', null, array(
    'images' => $photos,
    'title'  => sprintf( __( '%s in photos', 'mde' ), $label ),
) );
