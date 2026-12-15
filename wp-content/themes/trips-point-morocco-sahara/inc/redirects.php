<?php
/**
 * Permanent redirects for retired URLs.
 *
 * Runs only when a request would otherwise be a 404, after WordPress's own
 * old-slug redirect, so it never overrides a real page.
 *
 * - Exact paths come from the `tpm9_redirects` option: an array of
 *   '/old/path/' => '/new/path/' (or a full URL on this site). The Stage 2b
 *   migration fills it; there are no hardcoded URLs here.
 * - '/fr/…', '/es/…' (any language listed under Settings → Language links)
 *   go to that language's site, or to the home page when it has no URL yet.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Normalised request path with leading and trailing slashes, e.g. '/travel-guide/x/'.
 *
 * @return string
 */
function tpm9_request_path() {
    $path = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
    // Slugs are lowercase, so /Travel-Guide/X/ matches /travel-guide/x/.
    $path = trim( strtolower( rawurldecode( $path ) ), '/' );
    return '' === $path ? '/' : '/' . $path . '/';
}

/**
 * Where a retired path now lives, or '' when it is not a known retired path.
 *
 * @param string $path Path from tpm9_request_path().
 * @return string Root-relative path or absolute URL.
 */
function tpm9_redirect_target( $path ) {
    $map = get_option( 'tpm9_redirects', array() );
    if ( is_array( $map ) && isset( $map[ $path ] ) && is_string( $map[ $path ] ) && '' !== $map[ $path ] ) {
        return $map[ $path ];
    }
    if ( preg_match( '~^/([a-z]{2,3})/~', $path, $match ) ) {
        foreach ( tpm9_subdomain_languages() as $language ) {
            if ( strtolower( $language['code'] ) === $match[1] ) {
                return '' !== $language['url'] ? $language['url'] : '/';
            }
        }
    }
    return '';
}

/**
 * Send a 301 for retired URLs that would 404.
 */
function tpm9_legacy_redirect() {
    if ( ! is_404() || ! in_array( $_SERVER['REQUEST_METHOD'] ?? '', array( 'GET', 'HEAD' ), true ) ) {
        return;
    }
    $target = tpm9_redirect_target( tpm9_request_path() );
    if ( '' === $target ) {
        return;
    }
    if ( 0 === strpos( $target, '/' ) ) {
        $target = home_url( $target );
    }
    // Language sites are subdomains validated on save; allow their hosts.
    add_filter( 'allowed_redirect_hosts', 'tpm9_language_redirect_hosts' );
    if ( wp_safe_redirect( $target, 301, 'Trips Point Morocco' ) ) {
        exit;
    }
}
add_action( 'template_redirect', 'tpm9_legacy_redirect', 20 );

/**
 * Hosts of the language sites listed under Settings → Language links.
 *
 * @param string[] $hosts Allowed hosts.
 * @return string[]
 */
function tpm9_language_redirect_hosts( $hosts ) {
    foreach ( tpm9_subdomain_languages() as $language ) {
        $host = wp_parse_url( $language['url'], PHP_URL_HOST );
        if ( $host ) {
            $hosts[] = $host;
        }
    }
    return $hosts;
}
