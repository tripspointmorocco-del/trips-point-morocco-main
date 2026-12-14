<?php
/**
 * Plugin Name: TPM Tours & Booking
 * Description: Tour data, availability and booking logic for Trips Point Morocco. Front-end HTML/CSS remains controlled by the active theme.
 * Version: 3.1.1
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Text Domain: tpm-tours
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! defined( 'TPM_TOURS_PRO_VERSION' ) ) { define( 'TPM_TOURS_PRO_VERSION', '3.1.1' ); }
if ( ! defined( 'TPM_TOURS_PRO_DIR' ) ) { define( 'TPM_TOURS_PRO_DIR', plugin_dir_path( __FILE__ ) ); }

require_once TPM_TOURS_PRO_DIR . 'includes/post-types.php';
require_once TPM_TOURS_PRO_DIR . 'includes/meta-boxes.php';
require_once TPM_TOURS_PRO_DIR . 'includes/tour-editor.php';
require_once TPM_TOURS_PRO_DIR . 'includes/catalog-block.php';
require_once TPM_TOURS_PRO_DIR . 'includes/bookings.php';
require_once TPM_TOURS_PRO_DIR . 'includes/reviews.php';
require_once TPM_TOURS_PRO_DIR . 'includes/settings.php';
require_once TPM_TOURS_PRO_DIR . 'includes/demo.php';

function tpmtours3_activate() {
    tpmtours3_register_content();
    if ( ! get_option( 'tpmtours3_seed_checked' ) ) {
        update_option( 'tpmtours3_seed_pending', 1, false );
    }
    flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'tpmtours3_activate' );

function tpmtours3_deactivate() { flush_rewrite_rules(); }
register_deactivation_hook( __FILE__, 'tpmtours3_deactivate' );

/**
 * Demo content is published content (prices, policies), so it is never created
 * automatically on a real site. Use Tours → Demo Setup instead, or opt in with
 * add_filter( 'tpmtours3_auto_seed_demo', '__return_true' ).
 */
function tpmtours3_maybe_seed() {
    if ( ! get_option( 'tpmtours3_seed_pending' ) ) { return; }
    if ( ! apply_filters( 'tpmtours3_auto_seed_demo', false ) ) {
        delete_option( 'tpmtours3_seed_pending' );
        update_option( 'tpmtours3_seed_checked', 1, false );
        return;
    }
    delete_option( 'tpmtours3_seed_pending' );
    update_option( 'tpmtours3_seed_checked', 1, false );
    $count = post_type_exists( 'mde_tour' ) ? (int) wp_count_posts( 'mde_tour' )->publish : 0;
    if ( 0 === $count ) { tpmtours3_create_demo_tours(); }
    $blog_count = (int) wp_count_posts( 'post' )->publish;
    if ( 0 === $blog_count ) { tpmtours3_create_demo_blogs(); }
    tpmtours3_create_demo_faqs();
}
add_action( 'init', 'tpmtours3_maybe_seed', 80 );

function tpmtours3_legacy_cleanup() {
    // Coexist without fatal errors, but prevent duplicate old meta boxes if a legacy plugin was left active.
    if ( function_exists( 'tpmtours2_add_meta_boxes' ) ) {
        remove_action( 'add_meta_boxes_mde_tour', 'tpmtours2_add_meta_boxes' );
        remove_action( 'save_post_mde_tour', 'tpmtours2_save_tour' );
    }
    if ( function_exists( 'mde_core_add_meta_boxes' ) ) {
        remove_action( 'add_meta_boxes_mde_tour', 'mde_core_add_meta_boxes' );
    }
}
add_action( 'plugins_loaded', 'tpmtours3_legacy_cleanup', 99 );

function tpmtours3_legacy_notice() {
    if ( ! current_user_can( 'activate_plugins' ) ) { return; }
    if ( function_exists( 'tpmtours2_register_content' ) || function_exists( 'mde_core_register_content' ) ) {
        echo '<div class="notice notice-warning"><p><strong>TPM Tours & Booking:</strong> ' . esc_html__( 'A legacy tour-manager plugin is still active. No fatal conflict is expected, but disable the older tour-manager plugin to avoid duplicate admin behavior.', 'tpm-tours' ) . '</p></div>';
    }
    if ( get_option( 'tpmtours3_demo_installed' ) ) {
        echo '<div class="notice notice-info is-dismissible"><p><strong>TPM demo content:</strong> ' . esc_html__( 'Starter tours/blogs are editable demo content. Review prices, policies, descriptions and images before publishing the site to customers.', 'tpm-tours' ) . '</p></div>';
    }
}
add_action( 'admin_notices', 'tpmtours3_legacy_notice' );


/** Multilingual compatibility. Polylang can translate tours/FAQs/taxonomies; bookings stay internal. */
function tpmtours3_polylang_post_types( $types, $is_settings ) {
    $types['mde_tour'] = 'mde_tour';
    $types['mde_faq']  = 'mde_faq';
    unset( $types['tpm_booking'] );
    return $types;
}
add_filter( 'pll_get_post_types', 'tpmtours3_polylang_post_types', 10, 2 );

function tpmtours3_polylang_taxonomies( $taxonomies, $is_settings ) {
    $taxonomies['mde_destination'] = 'mde_destination';
    $taxonomies['mde_tour_type']   = 'mde_tour_type';
    return $taxonomies;
}
add_filter( 'pll_get_taxonomies', 'tpmtours3_polylang_taxonomies', 10, 2 );
