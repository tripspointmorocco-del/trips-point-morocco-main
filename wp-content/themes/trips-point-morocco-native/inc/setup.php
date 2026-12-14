<?php
/**
 * Theme supports, navigation, widget areas and image sizes.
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
    load_theme_textdomain( 'trips-point-morocco-native', TPM9_THEME_DIR . '/languages' );

    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'responsive-embeds' );
    add_theme_support( 'wp-block-styles' );
    add_theme_support( 'align-wide' );
    add_theme_support( 'automatic-feed-links' );
    add_theme_support( 'custom-logo', array( 'height' => 120, 'width' => 260, 'flex-height' => true, 'flex-width' => true ) );
    add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
    add_theme_support( 'editor-styles' );
    add_editor_style( 'assets/dist/editor.min.css' );

    register_nav_menus( array(
        'primary'      => __( 'Primary Menu', 'trips-point-morocco-native' ),
        'footer_tours' => __( 'Footer — Tours', 'trips-point-morocco-native' ),
        'footer_trips' => __( 'Footer — Experiences', 'trips-point-morocco-native' ),
        'footer_links' => __( 'Footer — Company', 'trips-point-morocco-native' ),
        'footer_legal' => __( 'Footer — Legal', 'trips-point-morocco-native' ),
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
        if ( get_theme_mod( 'mde_show_hero', true ) && ! get_page_template_slug( get_queried_object_id() ) && ( ! is_page() || ! post_password_required( get_queried_object_id() ) ) ) {
            $classes[] = 'tp-has-hero';
        }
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


/**
 * Opt-in widget areas keep the default visual layout intact.
 */
function tpm_native_widgets() {
    foreach ( array(
        'footer-extra' => __( 'Footer extras', 'trips-point-morocco-native' ),
        'guide-sidebar' => __( 'Travel Guide sidebar', 'trips-point-morocco-native' ),
    ) as $id => $name ) {
        register_sidebar( array(
            'id' => $id,
            'name' => $name,
            'before_widget' => '<section id="%1$s" class="widget %2$s">',
            'after_widget' => '</section>',
            'before_title' => '<h2 class="tp-footer__title">',
            'after_title' => '</h2>',
        ) );
    }
}
add_action( 'widgets_init', 'tpm_native_widgets' );

add_action( 'after_switch_theme', 'flush_rewrite_rules' );
