<?php
/**
 * Send old language subdomains (fr.example.com) to the language folders (example.com/fr/).
 *
 * Polylang used to put each language on its own subdomain. The site now uses folders, so a visitor
 * or a search engine arriving on an old subdomain is redirected with a 301 to the same page in the
 * folder. This only runs once Polylang is set to folders (migration 13), so it can never loop.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Redirect "<lang>.<main host>" to "<main host>/<lang>/<same path>".
 */
function tpm9_redirect_language_subdomains() {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) || empty( $_SERVER['HTTP_HOST'] ) ) {
		return;
	}
	$options = get_option( 'polylang' );
	if ( ! is_array( $options ) || 1 !== (int) ( $options['force_lang'] ?? 0 ) ) {
		return;
	}
	$home = wp_parse_url( get_option( 'home' ) );
	if ( empty( $home['host'] ) ) {
		return;
	}
	$main = strtolower( preg_replace( '/^www\./', '', $home['host'] ) );
	$host = strtolower( preg_replace( '/:\d+$/', '', wp_unslash( $_SERVER['HTTP_HOST'] ) ) );
	if ( $host === $main || $host === 'www.' . $main || substr( $host, -strlen( '.' . $main ) ) !== '.' . $main ) {
		return;
	}
	$sub = substr( $host, 0, -strlen( '.' . $main ) );
	if ( 'www' === $sub || ! preg_match( '/^[a-z]{2,3}(-[a-z]{2,4})?$/', $sub ) ) {
		return;
	}
	$known = array();
	if ( function_exists( 'pll_languages_list' ) ) {
		$known = (array) pll_languages_list( array( 'fields' => 'slug' ) );
	}
	$default = function_exists( 'pll_default_language' ) ? (string) pll_default_language() : '';
	$uri     = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
	$uri     = '/' . ltrim( $uri, '/' );
	$base    = ( ! empty( $home['scheme'] ) ? $home['scheme'] : 'https' ) . '://' . $main;
	$path    = ( in_array( $sub, $known, true ) && $sub !== $default ) ? '/' . $sub . $uri : $uri;
	wp_redirect( esc_url_raw( $base . $path ), 301, 'Trips Point' ); // phpcs:ignore WordPress.Security.SafeRedirect
	exit;
}
add_action( 'init', 'tpm9_redirect_language_subdomains', 0 );
