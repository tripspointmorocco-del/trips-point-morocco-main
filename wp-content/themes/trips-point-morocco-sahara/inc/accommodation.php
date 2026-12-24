<?php
/**
 * Creates the Accommodation page once, as a draft, from its block pattern. The owner adds
 * photos, checks the wording and publishes; after that it is an ordinary page.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function tpm9_create_accommodation_page() {
    if ( get_option( 'tpm9_accommodation_created' ) || ! current_user_can( 'publish_pages' ) ) {
        return;
    }
    if ( ! get_page_by_path( 'accommodation' ) ) {
        ob_start();
        require TPM9_THEME_DIR . '/patterns/page-accommodation.php';
        $id = wp_insert_post( wp_slash( array(
            'post_type'    => 'page',
            'post_status'  => 'draft',
            'post_name'    => 'accommodation',
            'post_title'   => __( 'Accommodation', 'mde' ),
            'post_content' => trim( ob_get_clean() ),
        ) ) );
        if ( ! $id || is_wp_error( $id ) ) {
            return; // Try again on the next admin visit.
        }
    }
    update_option( 'tpm9_accommodation_created', 1 );
}
add_action( 'admin_init', 'tpm9_create_accommodation_page' );
