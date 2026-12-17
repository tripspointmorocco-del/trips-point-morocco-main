<?php
/**
 * Layout editor: preview the single tour sections with a real tour.
 *
 * The Single tour layout is shared by every tour. To show what a change looks like, the
 * editor asks this endpoint for one section rendered from a chosen sample tour, through the
 * same template parts and data the public page uses. The endpoint only reads: it never saves,
 * books, sends a message or prints a script, and it needs permission to edit that tour, so
 * drafts and private tours are not exposed to other users.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Tours the current user may preview, newest first. Private tours are included for editors.
 *
 * @return array<int, array{id:int, title:string, status:string, edit:string, url:string}>
 */
function tpm9_tour_preview_samples() {
    $posts = get_posts( array(
        'post_type'        => 'mde_tour',
        'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
        'posts_per_page'   => 100,
        'orderby'          => 'modified',
        'order'            => 'DESC',
        'no_found_rows'    => true,
        'suppress_filters' => true,
    ) );
    $out = array();
    foreach ( $posts as $post ) {
        if ( ! current_user_can( 'edit_post', $post->ID ) ) {
            continue;
        }
        $out[] = array(
            'id'     => (int) $post->ID,
            'title'  => get_the_title( $post ),
            'status' => $post->post_status,
            'edit'   => (string) get_edit_post_link( $post->ID, 'raw' ),
            'url'    => (string) get_permalink( $post ),
        );
    }
    return $out;
}

/**
 * Sample tour chosen when the editor has not picked one: the Marrakech to Merzouga tour
 * if there is one (the reference journey), otherwise the most recently edited tour.
 */
function tpm9_tour_preview_default( $samples ) {
    foreach ( $samples as $sample ) {
        if ( false !== stripos( $sample['title'], 'merzouga' ) ) {
            return $sample['id'];
        }
    }
    return $samples ? $samples[0]['id'] : 0;
}

/**
 * Section slugs the preview can render.
 *
 * @return string[]
 */
function tpm9_tour_preview_sections() {
    $slugs = array();
    foreach ( tpm9_section_block_defs() as $slug => $def ) {
        if ( 'tour' === $def['group'] ) {
            $slugs[] = $slug;
        }
    }
    return $slugs;
}

/**
 * Render one tour section for a tour, outside the public template.
 *
 * @return string|WP_Error
 */
function tpm9_tour_preview_html( $tour_id, $slug ) {
    $post = get_post( $tour_id );
    if ( ! $post || 'mde_tour' !== $post->post_type ) {
        return new WP_Error( 'tpm9_bad_tour', __( 'Choose a tour to preview.', 'mde' ), array( 'status' => 404 ) );
    }
    $part = 'template-parts/tour/section-' . ( 'tour-traveller-reviews' === $slug ? 'reviews' : substr( $slug, 5 ) );

    $previous = isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null;
    $GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
    setup_postdata( $post );
    try {
        $ctx = tpm9_tour_context( $post->ID );
        ob_start();
        get_template_part( $part, null, array( 'ctx' => $ctx ) );
        $html = trim( (string) ob_get_clean() );
    } finally {
        $GLOBALS['post'] = $previous; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
        if ( $previous ) {
            setup_postdata( $previous );
        } else {
            wp_reset_postdata();
        }
    }
    // A preview never runs scripts, and its forms are inert in the editor.
    return preg_replace( '#<script\b[^>]*>.*?</script>#is', '', $html );
}

function tpm9_tour_preview_register_route() {
    register_rest_route( 'tpm9/v1', '/tour-preview', array(
        'methods'             => 'GET',
        'permission_callback' => static function ( WP_REST_Request $request ) {
            $tour = (int) $request->get_param( 'tour' );
            return $tour > 0 && current_user_can( 'edit_post', $tour );
        },
        'args'                => array(
            'tour'    => array( 'required' => true, 'type' => 'integer', 'sanitize_callback' => 'absint' ),
            'section' => array( 'required' => true, 'type' => 'string', 'enum' => tpm9_tour_preview_sections() ),
        ),
        'callback'            => static function ( WP_REST_Request $request ) {
            $html = tpm9_tour_preview_html( (int) $request['tour'], (string) $request['section'] );
            if ( is_wp_error( $html ) ) {
                return $html;
            }
            return rest_ensure_response( array( 'html' => $html ) );
        },
    ) );
}
add_action( 'rest_api_init', 'tpm9_tour_preview_register_route' );
