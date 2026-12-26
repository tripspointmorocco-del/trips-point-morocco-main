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
 *   catalog.php       tours archive photo hero, term hero images
 *   seo.php           meta description + TouristTrip schema fallback
 *   ajax.php          front-end AJAX endpoints
 *   customizer.php    Customizer panel
 *   admin/            dashboard, notices and admin-only code
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! defined( 'TPM9_THEME_VERSION' ) ) {
    $tpm9_header_version = (string) wp_get_theme( get_template() )->get( 'Version' );
    define( 'TPM9_THEME_VERSION', $tpm9_header_version ? $tpm9_header_version : '10.1.1' );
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
    'icons',
    'multilingual',
    'components',
    'setup',
    'assets',
    'article-blocks',
    'home-blocks',
    'visual-editor',
    'tour-title-block',
    'tour-planning-block',
    'tour-timeline',
    'page-header-block',
    'reviews',
    'tours',
    'tour-meta',
    'template-filters',
    'catalog',
    'redirects',
    'page-quality',
    'enquiry',
    'trip-planner-block',
    'seo',
    'ajax',
    'customizer',
    'editorial-links',
    'section-blocks',
    'story',
    'trust',
    'home-editable',
    'site-notices',
    'language-subdomains',
    'booking-popup',
    'tour-copy',
    'tour-rich-lists',
    'offers',
    'featured',
    'accommodation',
    'tour-extras',
    'booking-request',
    'edit-button',
    'style-extras',
    'form-fields',
    'editor-extras',
    'click-edit',
    'canvas',
    'canvas-style',
    'canvas-page',
    'canvas-sections',
    'canvas-site',
    'canvas-look',
    'canvas-items',
    'canvas-listing',
) as $tpm9_file ) {
    require_once TPM9_THEME_DIR . '/inc/' . $tpm9_file . '.php';
}
unset( $tpm9_file );

// Registers a REST route, so it must load on REST requests too (they are not is_admin()).
require_once TPM9_THEME_DIR . '/inc/admin/home-panel.php';

if ( is_admin() ) {
    require_once TPM9_THEME_DIR . '/inc/admin/editorial-details.php';
    require_once TPM9_THEME_DIR . '/inc/admin/notices.php';
    require_once TPM9_THEME_DIR . '/inc/admin/dashboard.php';
    require_once TPM9_THEME_DIR . '/inc/admin/website-controls.php';
    require_once TPM9_THEME_DIR . '/inc/admin/visual-editing.php';
    require_once TPM9_THEME_DIR . '/inc/admin/tour-content.php';
    require_once TPM9_THEME_DIR . '/inc/admin/offers.php';
    require_once TPM9_THEME_DIR . '/inc/admin/featured.php';
    require_once TPM9_THEME_DIR . '/inc/admin/redirects-screen.php';
    require_once TPM9_THEME_DIR . '/inc/admin/tour-reviews.php';
    require_once TPM9_THEME_DIR . '/inc/admin/tour-review-slots.php';
    require_once TPM9_THEME_DIR . '/inc/admin/tour-group-prices.php';
    require_once TPM9_THEME_DIR . '/inc/admin/tour-overrides.php';
    require_once TPM9_THEME_DIR . '/inc/admin/tour-fields.php';
    require_once TPM9_THEME_DIR . '/inc/admin/language-links.php';
    require_once TPM9_THEME_DIR . '/inc/admin/migrations.php';
}
