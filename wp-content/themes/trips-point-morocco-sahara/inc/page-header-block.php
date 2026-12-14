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
        'supports'        => array( 'html' => false, 'multiple' => false, 'inserter' => false, 'customClassName' => false ),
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
