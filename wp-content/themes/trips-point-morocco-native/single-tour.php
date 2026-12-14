<?php
/**
 * Single tour: gallery, key facts, sectioned details and the booking card.
 *
 * The booking form is driven by assets/js/tour.js through the `tpm92-`
 * classes and data attributes below; keep them when editing the markup.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();
get_template_part( 'template-parts/tour/single' );
get_footer();
