<?php
/**
 * Posts page (Settings → Reading → Posts page).
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
get_header();
get_template_part( 'template-parts/blog/landing', null, array( 'query' => $GLOBALS['wp_query'], 'custom_query' => false ) );
get_footer();
