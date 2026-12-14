<?php
/**
 * Post archives: categories, tags, authors and dates.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
get_header();
get_template_part( 'template-parts/content/archive' );
get_footer();
