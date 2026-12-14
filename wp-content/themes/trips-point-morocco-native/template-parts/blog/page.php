<?php
/**
 * Travel guide page (its own query).
 *
 * Rendered by page-blog.php and by the Sahara Blocks child theme's blocks.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
get_template_part( 'template-parts/blog/landing', null, array( 'query' => tpm9_blog_page_query(), 'custom_query' => true ) );
