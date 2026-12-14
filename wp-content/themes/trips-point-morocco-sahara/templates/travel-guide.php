<?php
/**
 * Template Name: Travel Guide
 * Template Post Type: post
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

load_template( get_theme_file_path( 'single.php' ), true, array( 'travel_guide' => true ) );
