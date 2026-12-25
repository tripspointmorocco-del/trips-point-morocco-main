<?php
/**
 * Tour editor: visual rows for the list fields and a tidier layout for the boxes.
 *
 * @package TripsPoint
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_enqueue_scripts', static function () {
    $screen = get_current_screen();
    if ( ! $screen || 'post' !== $screen->base || 'mde_tour' !== $screen->post_type ) {
        return;
    }
    $dir = TPM9_THEME_DIR;
    $uri = TPM9_THEME_URI;
    wp_enqueue_style( 'tpm9-tour-fields', $uri . '/assets/css/tour-fields-editor.css', array( 'dashicons' ), filemtime( $dir . '/assets/css/tour-fields-editor.css' ) );
    wp_enqueue_script( 'tpm9-tour-fields', $uri . '/assets/js/tour-fields-editor.js', array(), filemtime( $dir . '/assets/js/tour-fields-editor.js' ), true );
} );
