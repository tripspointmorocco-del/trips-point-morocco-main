<?php
/**
 * Blog posts page (main query).
 *
 * Rendered by home.php and by the Sahara Blocks child theme's blocks.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
get_template_part( 'template-parts/blog/landing', null, array( 'query' => $GLOBALS['wp_query'], 'custom_query' => false ) );
