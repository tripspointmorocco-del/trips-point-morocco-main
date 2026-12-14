<?php
/**
 * Gutenberg styles for travel-guide content.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function tpm9_article_block_styles() {
    register_block_style( 'core/group', array(
        'name'  => 'article-section',
        'label' => __( 'Article section', 'mde' ),
    ) );
    register_block_style( 'core/group', array(
        'name'  => 'article-callout',
        'label' => __( 'Article callout', 'mde' ),
    ) );
    register_block_style( 'core/table', array(
        'name'  => 'scrollable-table',
        'label' => __( 'Scrollable table', 'mde' ),
    ) );
    register_block_style( 'core/details', array(
        'name'  => 'travel-faq',
        'label' => __( 'Travel FAQ', 'mde' ),
    ) );
}
add_action( 'init', 'tpm9_article_block_styles' );

/**
 * Open travel-guide posts in Gutenberg when Classic Editor is active.
 */
function tpm9_travel_guide_editor( $use_blocks, $post ) {
    return $use_blocks || ( 'post' === $post->post_type && 'templates/travel-guide.php' === get_page_template_slug( $post ) );
}
add_filter( 'use_block_editor_for_post', 'tpm9_travel_guide_editor', 110, 2 );
