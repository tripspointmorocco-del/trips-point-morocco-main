<?php
/**
 * Plugin Name: TPM92 Mobile Tour Tabs
 * Description: Keeps the active tour tab in view when the navigation overflows.
 * Version: 1.0.1
 */

defined( 'ABSPATH' ) || exit;

function tpm92_mobile_tabs_enqueue() {
    if ( ! is_singular( 'mde_tour' ) ) {
        return;
    }

    wp_enqueue_script(
        'tpm92-mobile-tabs',
        plugin_dir_url( __FILE__ ) . 'assets/mobile-tabs.js',
        array(),
        '1.0.1',
        true
    );
}
add_action( 'wp_enqueue_scripts', 'tpm92_mobile_tabs_enqueue' );
