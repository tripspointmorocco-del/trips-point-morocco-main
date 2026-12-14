<?php
/**
 * Page header for the current page: breadcrumbs, title and excerpt as the intro.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
tpm9_page_header( array(
    'title'  => get_the_title(),
    'intro'  => has_excerpt() ? esc_html( get_the_excerpt() ) : '',
    'crumbs' => array(
        array( get_theme_mod( 'mde_label_home', __( 'Home', 'trips-point-morocco-native' ) ), tpm9_localized_home_url() ),
        array( get_the_title(), '' ),
    ),
) );
