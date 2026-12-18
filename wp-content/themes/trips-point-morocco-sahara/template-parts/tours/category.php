<?php
/**
 * Trip details, reviews and FAQs from the current selection or a single tour's category.
 *
 * @package TripsPoint
 */
defined( 'ABSPATH' ) || exit;

$review_ids = $args['review_ids'] ?? array();
$ids   = $args['ids'] ?? array();
$label = $args['label'] ?? '';
if ( isset( $args['filters'] ) ) {
    $ids = wp_list_pluck( wp_list_filter( $GLOBALS['wp_query']->posts, array( 'post_password' => '' ) ), 'ID' );
    // Include matching tours on other result pages, preserving the active filters.
    if ( $ids && $GLOBALS['wp_query']->max_num_pages > 1 ) {
        $review_ids = get_posts( array_merge( $GLOBALS['wp_query']->query_vars, array(
            'fields'           => 'ids',
            'posts_per_page'   => -1,
            'nopaging'         => true,
            'has_password'     => false,
            'post_status'      => 'publish',
            'suppress_filters' => false,
        ) ) );
    }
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
    get_template_part( 'template-parts/tours/prices', null, array( 'tour_id' => $id ) );
    get_template_part( 'template-parts/tours/quote', null, array( 'tour_id' => $id ) );
    $ids = array( $id );
    foreach ( array( 'mde_tour_type', 'mde_destination' ) as $taxonomy ) {
        $terms = get_the_terms( $id, $taxonomy );
        if ( ! $terms || is_wp_error( $terms ) ) {
            continue;
        }
        $label = implode( ' · ', wp_list_pluck( $terms, 'name' ) );
        $review_ids = array_merge( $ids, get_posts( array(
            'post_type'        => 'mde_tour',
            'post_status'      => 'publish',
            'has_password'     => false,
            'posts_per_page'   => -1,
            'post__not_in'     => array( $id ),
            'suppress_filters' => false,
            'tax_query'        => array( array(
                'taxonomy' => $taxonomy,
                'terms'    => wp_list_pluck( $terms, 'term_id' ),
            ) ),
            'fields'           => 'ids',
        ) ) );
        $ids = array_slice( $review_ids, 0, 9 );
        break;
    }
}
if ( ! $ids ) {
    return;
}

$label = $label ?: tpm9_mod( 'mde_catalog_all_tours_label' );
$fields = array(
    'location'  => array( tpm9_mod( 'mde_catalog_glance_routes' ), 'pin' ),
    'duration'  => array( get_theme_mod( 'mde_label_duration', __( 'Duration', 'mde' ) ), 'clock' ),
    'transport' => array( get_theme_mod( 'mde_label_transport', __( 'Transport', 'mde' ) ), 'car' ),
    'languages' => array( get_theme_mod( 'mde_label_languages', __( 'Languages', 'mde' ) ), 'globe' ),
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
// A comparison needs at least two tours; for one, the card or the tour page already shows these facts.
if ( count( $ids ) > 1 ) {
    get_template_part( 'template-parts/home/why', null, array(
        'kicker' => $label,
        'title'  => tpm9_mod( 'mde_catalog_glance_title' ),
        'intro'  => '',
        'items'  => $items,
    ) );
}

if ( empty( $args['tour_id'] ) ) {
    get_template_part( 'template-parts/home/reviews', null, array(
        'tour_ids' => $review_ids ?: $ids,
        'kicker'   => $label,
    ) );
}

// Individual tours already show their own questions beside the itinerary.
if ( empty( $args['tour_id'] ) || ! tpm9_tour_list( $args['tour_id'], 'faq' ) ) {
    get_template_part( 'template-parts/home/faq', null, array(
        'tour_ids' => $review_ids ?: $ids,
        'kicker'   => $label,
    ) );
}
