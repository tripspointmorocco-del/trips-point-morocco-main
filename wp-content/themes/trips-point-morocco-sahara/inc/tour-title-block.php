<?php
/**
 * Editable hero heading for Tours.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function tpm9_register_tour_title_block() {
    $script = 'tpm9-tour-title-editor';
    wp_register_script( $script, get_theme_file_uri( 'assets/js/tour-title-editor.js' ), array(
        'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-data', 'wp-element', 'wp-html-entities', 'wp-i18n',
    ), tpm9_asset_version( 'assets/js/tour-title-editor.js' ), true );

    register_block_type( 'tpm/tour-title', array(
        'api_version'     => 3,
        'title'           => __( 'Tour Title', 'mde' ),
        'category'        => 'theme',
        'attributes'      => array(
            'text'      => array( 'type' => 'string', 'default' => '' ),
            'textAlign' => array( 'type' => 'string', 'enum' => array( '', 'left', 'center', 'right' ), 'default' => '' ),
        ),
        'supports'        => array( 'html' => false, 'multiple' => false, 'inserter' => false, 'customClassName' => false ),
        'editor_script'   => $script,
        'uses_context'    => array( 'postId', 'postType' ),
        'render_callback' => 'tpm9_render_tour_title_block',
    ) );
}
add_action( 'init', 'tpm9_register_tour_title_block' );

function tpm9_tour_title_template( $args, $post_type ) {
    if ( 'mde_tour' === $post_type && empty( $args['template'] ) ) {
        $args['template'] = array(
            array( 'tpm/tour-title', array( 'lock' => array( 'move' => true, 'remove' => true ) ) ),
            array( 'core/paragraph' ),
            array( 'tpm/tour-planning' ),
        );
    }
    return $args;
}
add_filter( 'register_post_type_args', 'tpm9_tour_title_template', 10, 2 );

function tpm9_tour_title_heading( $post, $attrs ) {
    $text  = trim( html_entity_decode( wp_strip_all_tags( $attrs['text'] ?? '' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
    $align = $attrs['textAlign'] ?? '';
    $class = in_array( $align, array( 'left', 'center', 'right' ), true ) ? ' has-text-align-' . $align : '';

    return '<h1 class="tpm92-title' . esc_attr( $class ) . '">' . esc_html( '' === $text ? get_the_title( $post ) : $text ) . '</h1>';
}

function tpm9_render_tour_title_block( $attrs, $content, $block ) {
    $post = get_post( $block->context['postId'] ?? 0 );
    // The Single Tour header renders the title. Keep it out of the overview.
    if ( ! $post || 'mde_tour' !== $post->post_type || doing_filter( 'the_content' ) ) {
        return '';
    }
    return tpm9_tour_title_heading( $post, $attrs );
}
