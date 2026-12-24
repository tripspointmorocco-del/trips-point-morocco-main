<?php
/**
 * The /booking-request/ page: the tour card sends the trip choices here, the traveller adds
 * their details, and the booking plugin saves it and sends the emails. No page to create in
 * WordPress and no online payment.
 */
defined( 'ABSPATH' ) || exit;

function tpm9_booking_request_url() {
    return home_url( '/booking-request/' );
}

function tpm9_is_booking_request() {
    $path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH ), '/' );
    return trim( (string) wp_parse_url( tpm9_booking_request_url(), PHP_URL_PATH ), '/' ) === $path;
}

add_action( 'template_redirect', static function () {
    if ( ! tpm9_is_booking_request() ) {
        return;
    }
    global $wp_query;
    $wp_query->is_404 = false;
    status_header( 200 );
    nocache_headers();
    // The page holds one visitor's choices and a fresh form token.
    do_action( 'litespeed_control_set_nocache', 'booking request' );

    add_filter( 'pre_get_document_title', static function () {
        return __( 'Your booking request', 'mde' ) . ' – ' . get_bloginfo( 'name' );
    }, 99 );
    add_filter( 'wp_robots', 'wp_robots_no_robots' );
    add_filter( 'body_class', static function ( $classes ) {
        $classes[] = 'tpm9-booking-request';
        return $classes;
    } );
    add_action( 'wp_enqueue_scripts', static function () {
        tpm9_enqueue_style( 'tpm9-tour', 'assets/dist/tour.min.css', array( 'tpm9-main' ) );
        tpm9_enqueue_script( 'tpm9-booking-request', 'assets/js/booking-request.js' );
    }, 30 );

    get_header();
    get_template_part( 'template-parts/booking-request' );
    get_footer();
    exit;
}, 0 );
