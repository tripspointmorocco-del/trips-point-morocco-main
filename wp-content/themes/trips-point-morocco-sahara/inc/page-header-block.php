<?php
/**
 * Editable title and background for the theme's page and article headers.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function tpm9_register_page_header_block() {
    $script = 'tpm9-page-header-editor';
    wp_register_script( $script, get_theme_file_uri( 'assets/js/page-header-editor.js' ), array(
        'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-data', 'wp-element', 'wp-html-entities', 'wp-i18n',
    ), tpm9_asset_version( 'assets/js/page-header-editor.js' ), true );

    register_block_type( 'tpm/page-header', array(
        'api_version'     => 3,
        'title'           => __( 'Page Header', 'mde' ),
        'category'        => 'theme',
        'attributes'      => array(
            'text'            => array( 'type' => 'string', 'default' => '' ),
            'textAlign'       => array( 'type' => 'string', 'enum' => array( '', 'left', 'center', 'right' ), 'default' => '' ),
            'background'      => array( 'type' => 'string', 'enum' => array( '', 'sand', 'paper', 'night' ), 'default' => '' ),
            'backgroundImage' => array( 'type' => 'integer', 'default' => 0 ),
        ),
        'supports'        => array( 'html' => false, 'multiple' => false, 'customClassName' => false ),
        'editor_script'   => $script,
        'render_callback' => '__return_empty_string', // Output is handled by the existing header, outside the article body.
    ) );
}
add_action( 'init', 'tpm9_register_page_header_block' );

function tpm9_page_header_block_template( $args, $post_type ) {
    if ( in_array( $post_type, array( 'page', 'post' ), true ) && empty( $args['template'] ) ) {
        $args['template'] = array(
            array( 'tpm/page-header', array( 'lock' => array( 'move' => true, 'remove' => true ) ) ),
            array( 'core/paragraph' ),
        );
    }
    return $args;
}
add_filter( 'register_post_type_args', 'tpm9_page_header_block_template', 10, 2 );

function tpm9_page_header_settings( $post, $default_title, $default_tone = 'sand' ) {
    $attrs = $post instanceof WP_Post && ! post_password_required( $post )
        ? ( tpm9_find_block_attributes( parse_blocks( $post->post_content ), 'tpm/page-header' ) ?? array() )
        : array();
    $text  = trim( html_entity_decode( wp_strip_all_tags( $attrs['text'] ?? '' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
    $align = $attrs['textAlign'] ?? '';
    $tone  = $attrs['background'] ?? '';
    $image = absint( $attrs['backgroundImage'] ?? 0 );

    $is_custom = in_array( $tone, array( 'sand', 'paper', 'night' ), true );
    return array(
        'title' => '' === $text ? $default_title : $text,
        'align' => in_array( $align, array( 'left', 'center', 'right' ), true ) ? ' has-text-align-' . $align : '',
        'tone'  => $is_custom ? $tone : ( 'night' === $default_tone ? 'night' : 'sand' ),
        'dark'  => $is_custom && 'night' === $tone,
        'image' => $image && wp_attachment_is_image( $image ) ? wp_get_attachment_image( $image, 'full', false, array(
            'class'    => 'tp-page-header__background',
            'alt'      => '',
            'loading'  => 'eager',
            'decoding' => 'async',
            'sizes'    => '100vw',
        ) ) : '',
    );
}

function tpm9_page_header_class( $header ) {
    return 'tp-page-header tp-page-header--' . $header['tone'] . ( $header['dark'] ? ' tp-page-header--dark' : '' ) . ( $header['image'] ? ' tp-page-header--image' : '' );
}

/**
 * The Page Header settings of the page that shares an address with a tour listing, e.g. the
 * "desert-tours" page for /desert-tours/. Drafts count: the listing, not the page, is public.
 *
 * @return array{title: string, image: int}
 */
function tpm9_listing_hero( $url ) {
    $path  = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
    $page  = $path ? get_page_by_path( $path ) : null;
    $attrs = $page && 'trash' !== $page->post_status
        ? ( tpm9_find_block_attributes( parse_blocks( $page->post_content ), 'tpm/page-header' ) ?? array() )
        : array();
    $image = absint( $attrs['backgroundImage'] ?? 0 );
    return array(
        'title' => trim( html_entity_decode( wp_strip_all_tags( $attrs['text'] ?? '' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ),
        'image' => $image && wp_attachment_is_image( $image ) ? $image : 0,
    );
}

/**
 * One time: put the Page Header block on existing pages, and add a draft page for each tour
 * listing that has none, so every hero can be edited under Pages.
 */
function tpm9_add_page_headers() {
    if ( get_option( 'tpm9_page_headers_added' ) || ! current_user_can( 'unfiltered_html' ) ) {
        return;
    }
    update_option( 'tpm9_page_headers_added', 1, false );
    $block = "<!-- wp:tpm/page-header /-->\n\n";
    // The home page has its own hero blocks; the accommodation page has no hero.
    $skip = array( (int) get_option( 'page_on_front' ) );
    foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => -1 ) ) as $page ) {
        $content = $page->post_content;
        if ( in_array( $page->ID, $skip, true ) || 'accommodation' === $page->post_name || false !== strpos( $content, 'wp:tpm/page-header' ) ) {
            continue;
        }
        // Once a page holds blocks WordPress stops adding paragraphs to classic text, so add them now.
        if ( '' !== trim( $content ) && ! has_blocks( $content ) ) {
            $content = wpautop( $content );
        }
        wp_update_post( wp_slash( array( 'ID' => $page->ID, 'post_content' => $block . $content ) ) );
    }

    $listings = array( 'tours' => __( 'All tours', 'mde' ) );
    foreach ( tpm9_tour_type_short_paths() as $slug => $path ) {
        $term = get_term_by( 'slug', $slug, 'mde_tour_type' );
        if ( $term && $term->count ) {
            $listings[ $path ] = $term->name;
        }
    }
    foreach ( $listings as $path => $name ) {
        if ( ! get_page_by_path( $path ) ) {
            wp_insert_post( wp_slash( array(
                'post_type'    => 'page',
                'post_status'  => 'draft',
                'post_name'    => $path,
                /* translators: %s: tour listing name. */
                'post_title'   => sprintf( __( 'Hero: %s', 'mde' ), $name ),
                'post_content' => trim( $block ),
            ) ) );
        }
    }
}
add_action( 'admin_init', 'tpm9_add_page_headers', 30 );

// A listing is cached under its own address, so saving its page must clear the cache.
add_action( 'save_post_page', static function ( $id, $post ) {
    if ( false !== strpos( $post->post_content, 'wp:tpm/page-header' ) ) {
        do_action( 'litespeed_purge_all' );
    }
}, 10, 2 );
