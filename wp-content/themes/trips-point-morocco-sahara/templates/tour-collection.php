<?php
/**
 * Template Name: Tour Collection
 * Template Post Type: page
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

load_template( get_theme_file_path( 'page.php' ), true, array( 'tour_collection' => true ) );
