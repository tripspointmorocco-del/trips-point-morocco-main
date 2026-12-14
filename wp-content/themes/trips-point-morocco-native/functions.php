<?php
/**
 * Trips Point Morocco theme bootstrap.
 *
 * Every feature lives in a focused file under inc/:
 *
 *   helpers.php       data, prices, contact links, text parsing
 *   icons.php         inline SVG icon set
 *   components.php    reusable UI components (buttons, cards, headers…)
 *   multilingual.php  Polylang / TranslatePress / WPML helpers + switcher
 *   setup.php         theme supports, menus, image sizes, starter content
 *   assets.php        styles, scripts, font preload, colour tokens
 *   reviews.php       ratings, helpful votes, review sorting
 *   tours.php         related tours, fallback images, meeting map
 *   template-filters.php  tour archive filters and sorting
 *   seo.php           meta description + TouristTrip schema fallback
 *   ajax.php          front-end AJAX endpoints
 *   customizer.php    Customizer panel and Site Content screen
 *   admin/            dashboard, notices and admin-only code
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! defined( 'TPM9_THEME_VERSION' ) ) {
    $tpm9_header_version = (string) wp_get_theme( get_template() )->get( 'Version' );
    define( 'TPM9_THEME_VERSION', $tpm9_header_version ? $tpm9_header_version : '1.0.0' );
    unset( $tpm9_header_version );
}
if ( ! defined( 'TPM9_THEME_DIR' ) ) {
    define( 'TPM9_THEME_DIR', __DIR__ );
}
if ( ! defined( 'TPM9_THEME_URI' ) ) {
    define( 'TPM9_THEME_URI', get_template_directory_uri() );
}

foreach ( array(
    'helpers',
    'content-model',
    'inquiries',
    'icons',
    'multilingual',
    'components',
    'setup',
    'assets',
    'reviews',
    'tours',
    'template-filters',
    'seo',
    'ajax',
    'customizer',
) as $tpm9_file ) {
    require_once TPM9_THEME_DIR . '/inc/' . $tpm9_file . '.php';
}
unset( $tpm9_file );

if ( is_admin() ) {
    require_once TPM9_THEME_DIR . '/inc/admin/dashboard.php';
    require_once TPM9_THEME_DIR . '/inc/admin/website-controls.php';
    require_once TPM9_THEME_DIR . '/inc/admin/import.php';
}
require_once __DIR__ . '/inc/visual.php';
