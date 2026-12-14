<?php
/**
 * Fallback template, also used for search results.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
get_header();
get_template_part( 'template-parts/content/index' );
get_footer();
