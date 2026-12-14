<?php
/**
 * Theme setup: supports, menus, image sizes, companion-plugin detection and
 * opt-in starter content.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Register theme supports, menus and image sizes.
 */
function tpm9_theme_setup() {
    load_theme_textdomain( 'mde', TPM9_THEME_DIR . '/languages' );

    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'responsive-embeds' );
    add_theme_support( 'wp-block-styles' );
    add_theme_support( 'align-wide' );
    add_theme_support( 'automatic-feed-links' );
    add_theme_support( 'custom-logo', array( 'height' => 120, 'width' => 260, 'flex-height' => true, 'flex-width' => true ) );
    add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
    add_theme_support( 'woocommerce' );
    add_theme_support( 'editor-styles' );
    add_editor_style( 'assets/dist/editor.min.css' );

    register_nav_menus( array(
        'primary'      => __( 'Primary Menu', 'mde' ),
        'footer_tours' => __( 'Footer — Tours', 'mde' ),
        'footer_trips' => __( 'Footer — Experiences', 'mde' ),
        'footer_links' => __( 'Footer — Company', 'mde' ),
        'footer_legal' => __( 'Footer — Legal', 'mde' ),
    ) );

    add_image_size( 'mde-card', 720, 540, true );
    add_image_size( 'mde-hero', 1920, 1080, true );
}
add_action( 'after_setup_theme', 'tpm9_theme_setup' );

/**
 * Content width for embeds and full-size images.
 */
function tpm9_content_width() {
    $GLOBALS['content_width'] = 760;
}
add_action( 'after_setup_theme', 'tpm9_content_width', 0 );

/**
 * Body classes used by the stylesheet.
 *
 * @param string[] $classes Classes.
 * @return string[]
 */
function tpm9_body_classes( $classes ) {
    $classes[] = 'tp-site';
    if ( is_front_page() ) {
        $classes[] = 'tp-has-hero';
    }
    return $classes;
}
add_filter( 'body_class', 'tpm9_body_classes' );

/**
 * Wrap excerpts with a plain ellipsis instead of "[…]".
 *
 * @return string
 */
function tpm9_excerpt_more() {
    return '…';
}
add_filter( 'excerpt_more', 'tpm9_excerpt_more' );

/* Companion plugins -------------------------------------------------------- */

/**
 * Whether the booking plugin is active.
 *
 * @return bool
 */
function tpm9_booking_available() {
    return post_type_exists( 'tpm_booking' ) || function_exists( 'tpmtours3_create_demo_tours' );
}

/**
 * Companion plugin status for notices and the dashboard checklist.
 *
 * @return array<string, array{name:string,active:bool}>
 */
function tpm9_companion_plugin_status() {
    return array(
        'mde-tour-manager'  => array(
            'name'   => __( 'MDE Tour Manager', 'mde' ),
            'active' => post_type_exists( 'mde_tour' ),
        ),
        'tpm-tours-booking' => array(
            'name'   => __( 'TPM Tours & Booking V3', 'mde' ),
            'active' => tpm9_booking_available(),
        ),
    );
}

/* Starter content (opt-in) ------------------------------------------------- */

/**
 * Flag a one-time starter-content check after the theme is activated.
 */
function tpm9_after_switch_theme() {
    update_option( 'tpm9_try_starter_content', 1, false );
}
add_action( 'after_switch_theme', 'tpm9_after_switch_theme' );

/**
 * Install demo tours once, only when the site opts in through the
 * `tpmtours3_auto_seed_demo` filter (demo tours carry sample prices).
 */
function tpm9_maybe_install_starter_content() {
    if ( ! get_option( 'tpm9_try_starter_content' ) ) {
        return;
    }
    $count = post_type_exists( 'mde_tour' ) ? (int) wp_count_posts( 'mde_tour' )->publish : 0;
    if ( 0 === $count && apply_filters( 'tpmtours3_auto_seed_demo', false ) && function_exists( 'tpmtours3_create_demo_tours' ) ) {
        tpmtours3_create_demo_tours();
        if ( function_exists( 'tpmtours3_create_demo_blogs' ) ) {
            tpmtours3_create_demo_blogs();
        }
        if ( function_exists( 'tpmtours3_create_demo_faqs' ) ) {
            tpmtours3_create_demo_faqs();
        }
    }
    delete_option( 'tpm9_try_starter_content' );
}
add_action( 'init', 'tpm9_maybe_install_starter_content', 80 );
