<?php
/**
 * Front-end AJAX endpoints owned by the theme.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Fresh nonces for pages served from a full-page cache (LiteSpeed etc.).
 *
 * Nonces printed into cached HTML expire after 12–24 hours, after which every
 * booking/vote request fails with 403. The front-end scripts call this
 * uncached admin-ajax endpoint once and retry when a request is rejected.
 */
function tpm9_fresh_nonces_ajax() {
    nocache_headers();
    wp_send_json_success( array(
        'booking' => wp_create_nonce( 'tpmtours3_booking' ),
        'helpful' => wp_create_nonce( 'tpm9_helpful' ),
    ) );
}
add_action( 'wp_ajax_tpm9_fresh_nonces', 'tpm9_fresh_nonces_ajax' );
add_action( 'wp_ajax_nopriv_tpm9_fresh_nonces', 'tpm9_fresh_nonces_ajax' );
