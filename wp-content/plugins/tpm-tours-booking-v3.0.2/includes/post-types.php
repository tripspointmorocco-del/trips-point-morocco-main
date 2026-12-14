<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

function tpmtours3_register_content() {
    if ( ! post_type_exists( 'mde_tour' ) ) {
        register_post_type( 'mde_tour', array(
            'labels' => array(
                'name' => __( 'Tours', 'tpm-tours' ),
                'singular_name' => __( 'Tour', 'tpm-tours' ),
                'add_new_item' => __( 'Add New Tour', 'tpm-tours' ),
                'edit_item' => __( 'Edit Tour', 'tpm-tours' ),
                'view_item' => __( 'View Tour', 'tpm-tours' ),
            ),
            'public' => true,
            'show_in_rest' => true,
            'menu_icon' => 'dashicons-location-alt',
            'has_archive' => 'tours',
            'rewrite' => array( 'slug' => 'tours', 'with_front' => false ),
            'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'comments', 'revisions', 'author', 'page-attributes' ),
            'taxonomies' => array( 'mde_destination', 'mde_tour_type' ),
        ) );
    }

    if ( ! taxonomy_exists( 'mde_destination' ) ) {
        register_taxonomy( 'mde_destination', 'mde_tour', array(
            'labels' => array( 'name' => __( 'Destinations', 'tpm-tours' ), 'singular_name' => __( 'Destination', 'tpm-tours' ) ),
            'public' => true,
            'show_in_rest' => true,
            'hierarchical' => true,
            'rewrite' => array( 'slug' => 'destinations' ),
        ) );
    }

    if ( ! taxonomy_exists( 'mde_tour_type' ) ) {
        register_taxonomy( 'mde_tour_type', 'mde_tour', array(
            'labels' => array( 'name' => __( 'Tour Types', 'tpm-tours' ), 'singular_name' => __( 'Tour Type', 'tpm-tours' ) ),
            'public' => true,
            'show_in_rest' => true,
            'hierarchical' => true,
            'rewrite' => array( 'slug' => 'tour-type' ),
        ) );
    }

    if ( ! post_type_exists( 'mde_faq' ) ) {
        register_post_type( 'mde_faq', array(
            'labels' => array( 'name' => __( 'FAQ', 'tpm-tours' ), 'singular_name' => __( 'FAQ Item', 'tpm-tours' ) ),
            'public' => false,
            'publicly_queryable' => false,
            'show_ui' => true,
            'show_in_rest' => true,
            'menu_icon' => 'dashicons-editor-help',
            'supports' => array( 'title', 'editor', 'page-attributes' ),
        ) );
    }

    if ( ! post_type_exists( 'tpm_booking' ) ) {
        register_post_type( 'tpm_booking', array(
            'labels' => array( 'name' => __( 'Bookings', 'tpm-tours' ), 'singular_name' => __( 'Booking', 'tpm-tours' ) ),
            'public' => false,
            'publicly_queryable' => false,
            'show_ui' => true,
            'show_in_menu' => 'edit.php?post_type=mde_tour',
            'show_in_rest' => false,
            'supports' => array( 'title' ),
            // Bookings hold customer contact details: they get their own capabilities
            // (granted to administrators and editors) instead of the generic post ones.
            'capability_type' => array( 'tpm_booking', 'tpm_bookings' ),
            'capabilities' => array( 'create_posts' => 'do_not_allow' ),
            'map_meta_cap' => true,
        ) );
    }
}
add_action( 'init', 'tpmtours3_register_content', 20 );

/** Primitive capabilities used by the tpm_booking post type. */
function tpmtours3_booking_caps() {
    return array( 'edit_tpm_bookings', 'edit_others_tpm_bookings', 'edit_published_tpm_bookings', 'edit_private_tpm_bookings', 'publish_tpm_bookings', 'read_private_tpm_bookings', 'delete_tpm_bookings', 'delete_others_tpm_bookings', 'delete_published_tpm_bookings', 'delete_private_tpm_bookings' );
}

/**
 * Grant the booking capabilities once (and again when this list changes).
 * Filter `tpmtours3_booking_roles` to give other roles access.
 */
function tpmtours3_grant_booking_caps() {
    $version = 1;
    if ( (int) get_option( 'tpmtours3_caps_version' ) >= $version ) { return; }
    foreach ( (array) apply_filters( 'tpmtours3_booking_roles', array( 'administrator', 'editor' ) ) as $role_name ) {
        $role = get_role( $role_name );
        if ( ! $role ) { continue; }
        foreach ( tpmtours3_booking_caps() as $cap ) { $role->add_cap( $cap ); }
    }
    update_option( 'tpmtours3_caps_version', $version, false );
}
add_action( 'init', 'tpmtours3_grant_booking_caps', 5 );

/** Store a numeric price for tours saved before `_mde_price_num` existed. */
function tpmtours3_backfill_price_numbers() {
    if ( get_option( 'tpmtours3_price_num_backfilled' ) || ! post_type_exists( 'mde_tour' ) ) { return; }
    $ids = get_posts( array( 'post_type' => 'mde_tour', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'no_found_rows' => true ) );
    foreach ( $ids as $id ) {
        $price = get_post_meta( $id, '_mde_price', true );
        if ( '' !== (string) $price && '' === (string) get_post_meta( $id, '_mde_price_num', true ) ) {
            update_post_meta( $id, '_mde_price_num', tpmtours3_price_number( $price ) );
        }
    }
    update_option( 'tpmtours3_price_num_backfilled', 1, false );
}
add_action( 'admin_init', 'tpmtours3_backfill_price_numbers' );

function tpmtours3_archive_filters( $query ) {
    if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive( 'mde_tour' ) || ! apply_filters( 'tpmtours3_use_archive_filters', true ) ) { return; }
    $tax_query = array( 'relation' => 'AND' );
    if ( ! empty( $_GET['destination'] ) ) {
        $tax_query[] = array( 'taxonomy' => 'mde_destination', 'field' => 'slug', 'terms' => sanitize_title( wp_unslash( $_GET['destination'] ) ) );
    }
    if ( ! empty( $_GET['type'] ) ) {
        $tax_query[] = array( 'taxonomy' => 'mde_tour_type', 'field' => 'slug', 'terms' => sanitize_title( wp_unslash( $_GET['type'] ) ) );
    }
    if ( count( $tax_query ) > 1 ) { $query->set( 'tax_query', $tax_query ); }

    if ( isset( $_GET['min_price'] ) && '' !== $_GET['min_price'] ) {
        $query->set( 'meta_query', array( array( 'key' => '_mde_price_num', 'value' => (float) $_GET['min_price'], 'compare' => '>=', 'type' => 'NUMERIC' ) ) );
    }
    $sort = isset( $_GET['sort'] ) ? sanitize_key( wp_unslash( $_GET['sort'] ) ) : '';
    if ( 'price_asc' === $sort || 'price_desc' === $sort ) {
        $query->set( 'meta_key', '_mde_price_num' );
        $query->set( 'orderby', 'meta_value_num' );
        $query->set( 'order', 'price_asc' === $sort ? 'ASC' : 'DESC' );
    } elseif ( 'newest' === $sort ) {
        $query->set( 'orderby', 'date' );
        $query->set( 'order', 'DESC' );
    } else {
        $query->set( 'orderby', array( 'menu_order' => 'ASC', 'date' => 'DESC' ) );
    }
    $query->set( 'posts_per_page', 12 );
}
add_action( 'pre_get_posts', 'tpmtours3_archive_filters' );
