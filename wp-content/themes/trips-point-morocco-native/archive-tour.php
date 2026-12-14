<?php
/**
 * Tours archive with destination, type and sort filters.
 *
 * Filtering runs in tpm9_archive_filter_query() (inc/template-filters.php).
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
get_header();
get_template_part( 'template-parts/tour/archive' );
get_footer();
