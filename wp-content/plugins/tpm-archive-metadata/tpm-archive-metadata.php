<?php
/**
 * Plugin Name: Trips Point Morocco Archive Metadata
 * Description: Repairs social metadata on the Travel Guide and supplies a useful Tours archive description.
 * Version: 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * The theme serves the Travel Guide index from a custom route outside the usual page query.
 */
function tpm_archive_metadata_is_guide() {
    $requested_url  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
    $requested_path = wp_parse_url( $requested_url, PHP_URL_PATH );
    $guide_path     = wp_parse_url( home_url( '/travel-guide/' ), PHP_URL_PATH );

    return is_string( $requested_path ) && is_string( $guide_path )
        && untrailingslashit( $requested_path ) === untrailingslashit( $guide_path );
}

function tpm_archive_metadata_guide_title( $title ) {
    return tpm_archive_metadata_is_guide() ? 'Morocco travel guide – Trips Point Morocco' : $title;
}

function tpm_archive_metadata_description( $description ) {
    if ( tpm_archive_metadata_is_guide() && '' === trim( (string) $description ) ) {
        return 'Plan your Morocco trip with our Marrakech team’s guides to Sahara routes, the Atlas Mountains, coastal day trips, and when to travel.';
    }

    $current_description = trim( (string) $description );
    if ( is_post_type_archive( 'mde_tour' ) && in_array( $current_description, array( '', 'Tours Archive - TRIPS POINT MOROCCO' ), true ) ) {
        return 'Compare private and shared Sahara desert tours, Atlas Mountains day trips, and coastal excursions from Marrakech and Fes. Explore routes and prices.';
    }

    return $description;
}

function tpm_archive_metadata_guide_url( $url ) {
    return tpm_archive_metadata_is_guide() && ! $url ? home_url( '/travel-guide/' ) : $url;
}

add_filter( 'rank_math/frontend/title', 'tpm_archive_metadata_guide_title', 20 );
add_filter( 'rank_math/opengraph/facebook/og_title', 'tpm_archive_metadata_guide_title', 20 );
add_filter( 'rank_math/opengraph/twitter/twitter_title', 'tpm_archive_metadata_guide_title', 20 );
add_filter( 'rank_math/frontend/description', 'tpm_archive_metadata_description', 20 );
add_filter( 'rank_math/opengraph/facebook/og_description', 'tpm_archive_metadata_description', 20 );
add_filter( 'rank_math/opengraph/twitter/twitter_description', 'tpm_archive_metadata_description', 20 );
add_filter( 'rank_math/frontend/canonical', 'tpm_archive_metadata_guide_url', 20 );
add_filter( 'rank_math/opengraph/url', 'tpm_archive_metadata_guide_url', 20 );
