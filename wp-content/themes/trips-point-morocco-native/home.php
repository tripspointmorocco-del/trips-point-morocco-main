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
get_template_part( 'template-parts/blog/home' );
get_footer();
