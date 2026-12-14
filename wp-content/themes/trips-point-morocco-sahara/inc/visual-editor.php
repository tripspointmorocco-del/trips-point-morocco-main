<?php
/**
 * Block editor support for theme layouts.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) || ( defined( 'TPM9_VISUAL_EDITOR' ) && ! TPM9_VISUAL_EDITOR ) ) {
    return;
}

/**
 * Select the block editor for the content types with editable theme headers.
 */
function tpm9_visual_editor_post_type( $use_blocks, $post_type ) {
    if ( ! in_array( $post_type, array( 'mde_tour', 'page', 'post' ), true ) ) {
        return $use_blocks;
    }

    $type = get_post_type_object( $post_type );
    return $type && $type->show_in_rest && post_type_supports( $post_type, 'editor' );
}
add_filter( 'use_block_editor_for_post_type', 'tpm9_visual_editor_post_type', 110, 2 );

/**
 * Keep the visual editor available when Classic Editor chooses per post.
 */
function tpm9_visual_editor_post( $use_blocks, $post ) {
    return tpm9_visual_editor_post_type( $use_blocks, $post->post_type );
}
add_filter( 'use_block_editor_for_post', 'tpm9_visual_editor_post', 110, 2 );
