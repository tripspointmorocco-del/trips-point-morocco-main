<?php
/**
 * Template Name: Travel Guide
 * Template Post Type: page
 *
 * Also used automatically for pages with the slug `travel-guide` or `blogs`
 * (see tpm9_blog_page_template_include()).
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
get_header();
get_template_part( 'template-parts/blog/page' );
wp_reset_postdata();
get_footer();
