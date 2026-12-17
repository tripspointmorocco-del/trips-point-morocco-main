<?php
/**
 * Link destinations stored by reference.
 *
 * A button's destination is saved as a small reference (a page, tour or category by ID, an
 * anchor, WhatsApp, an email address and so on), not a copied web address, so it keeps working
 * when a slug changes and an editor can tell when its target has gone. A reference is an
 * explicit override. With none saved, the older address setting or the built-in destination
 * is used, exactly as before.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Destination types the picker offers: type => label.
 */
function tpm9_link_ref_types() {
    return array(
        'page'     => __( 'Page', 'mde' ),
        'tour'     => __( 'Tour', 'mde' ),
        'category' => __( 'Category', 'mde' ),
        'section'  => __( 'Section of this page', 'mde' ),
        'booking'  => __( 'Booking form', 'mde' ),
        'whatsapp' => __( 'WhatsApp', 'mde' ),
        'email'    => __( 'Email', 'mde' ),
        'phone'    => __( 'Phone', 'mde' ),
        'url'      => __( 'Web address', 'mde' ),
    );
}

/**
 * Anchors a button can jump to on the homepage: anchor => label.
 */
function tpm9_link_ref_sections() {
    return array(
        'tours'         => __( 'Tours', 'mde' ),
        'photo-gallery' => __( 'Photo gallery', 'mde' ),
    );
}

/**
 * Taxonomies a category reference may use.
 *
 * @return string[]
 */
function tpm9_link_ref_taxonomies() {
    return array_values( array_filter( array( 'mde_tour_type', 'mde_destination', 'category' ), 'taxonomy_exists' ) );
}

/**
 * Clean a reference from the editor. Returns '' for an empty or unknown one, so nothing
 * unvalidated is ever stored.
 *
 * @param mixed $value Array or JSON string.
 * @return array<string, mixed>|string
 */
function tpm9_link_ref_sanitize( $value ) {
    if ( is_string( $value ) && '' !== $value ) {
        $value = json_decode( $value, true );
    }
    if ( ! is_array( $value ) || empty( $value['type'] ) || ! isset( tpm9_link_ref_types()[ $value['type'] ] ) ) {
        return '';
    }
    $type = $value['type'];
    switch ( $type ) {
        case 'page':
        case 'tour':
            $id = absint( $value['id'] ?? 0 );
            return $id ? array( 'type' => $type, 'id' => $id ) : '';
        case 'category':
            $id  = absint( $value['id'] ?? 0 );
            $tax = sanitize_key( $value['tax'] ?? '' );
            return $id && in_array( $tax, tpm9_link_ref_taxonomies(), true ) ? array( 'type' => $type, 'id' => $id, 'tax' => $tax ) : '';
        case 'section':
            $anchor = sanitize_key( $value['value'] ?? '' );
            return isset( tpm9_link_ref_sections()[ $anchor ] ) ? array( 'type' => $type, 'value' => $anchor ) : '';
        case 'booking':
        case 'whatsapp':
            return array( 'type' => $type );
        case 'email':
            $email = sanitize_email( (string) ( $value['value'] ?? '' ) );
            return $email ? array( 'type' => $type, 'value' => $email ) : '';
        case 'phone':
            $phone = preg_replace( '/[^0-9+]/', '', (string) ( $value['value'] ?? '' ) );
            return strlen( $phone ) >= 5 ? array( 'type' => $type, 'value' => $phone ) : '';
        case 'url':
            $url = esc_url_raw( (string) ( $value['value'] ?? '' ), array( 'http', 'https' ) );
            return $url ? array( 'type' => $type, 'value' => $url ) : '';
    }
    return '';
}

/**
 * Where a reference leads now.
 *
 * @param mixed $ref Saved reference.
 * @return array{url:string, status:string, label:string} status: ok, missing or empty.
 */
function tpm9_link_ref_resolve( $ref ) {
    $ref = tpm9_link_ref_sanitize( $ref );
    $out = array( 'url' => '', 'status' => 'empty', 'label' => '' );
    if ( ! $ref ) {
        return $out;
    }
    $missing = static function ( $label ) use ( $out ) {
        return array( 'url' => '', 'status' => 'missing', 'label' => $label );
    };
    switch ( $ref['type'] ) {
        case 'page':
        case 'tour':
            $post = get_post( $ref['id'] );
            $want = 'tour' === $ref['type'] ? 'mde_tour' : 'page';
            if ( ! $post || $want !== $post->post_type || 'publish' !== $post->post_status ) {
                return $missing( __( 'This page is not published or no longer exists.', 'mde' ) );
            }
            $id = $post->ID;
            if ( function_exists( 'pll_get_post' ) ) {
                $translated = pll_get_post( $id );
                if ( $translated && 'publish' === get_post_status( $translated ) ) {
                    $id = $translated;
                }
            }
            return array( 'url' => (string) get_permalink( $id ), 'status' => 'ok', 'label' => get_the_title( $id ) );
        case 'category':
            $term = get_term( $ref['id'], $ref['tax'] );
            if ( ! $term || is_wp_error( $term ) ) {
                return $missing( __( 'This category no longer exists.', 'mde' ) );
            }
            $link = get_term_link( $term );
            return is_wp_error( $link ) ? $missing( __( 'This category has no page.', 'mde' ) ) : array( 'url' => $link, 'status' => 'ok', 'label' => $term->name );
        case 'section':
            return array( 'url' => '#' . $ref['value'], 'status' => 'ok', 'label' => tpm9_link_ref_sections()[ $ref['value'] ] );
        case 'booking':
            return array( 'url' => '#book', 'status' => 'ok', 'label' => __( 'Booking form', 'mde' ) );
        case 'whatsapp':
            $chat = function_exists( 'tpm9_whatsapp_chat_url' ) ? tpm9_whatsapp_chat_url() : '';
            return $chat ? array( 'url' => $chat, 'status' => 'ok', 'label' => __( 'WhatsApp chat', 'mde' ) ) : $missing( __( 'No WhatsApp number is set in the Customizer.', 'mde' ) );
        case 'email':
            return array( 'url' => 'mailto:' . $ref['value'], 'status' => 'ok', 'label' => $ref['value'] );
        case 'phone':
            return array( 'url' => 'tel:' . $ref['value'], 'status' => 'ok', 'label' => $ref['value'] );
        case 'url':
            return array( 'url' => $ref['value'], 'status' => 'ok', 'label' => $ref['value'] );
    }
    return $out;
}

/**
 * The destination for a button: its saved reference if that still resolves, otherwise the
 * fallback (the older address setting or the built-in destination).
 *
 * @param string $setting  Theme mod holding the reference.
 * @param string $fallback Destination used with no reference, or when it is broken.
 */
function tpm9_link_ref_url( $setting, $fallback = '' ) {
    $resolved = tpm9_link_ref_resolve( get_theme_mod( $setting, '' ) );
    return 'ok' === $resolved['status'] ? $resolved['url'] : $fallback;
}

/**
 * Destinations the picker can search: published pages, tours and categories by name.
 *
 * @return array<int, array{id:int, title:string, tax?:string}>
 */
function tpm9_link_ref_search( $type, $query ) {
    $query = sanitize_text_field( $query );
    $out   = array();
    if ( 'page' === $type || 'tour' === $type ) {
        $posts = get_posts( array(
            'post_type'      => 'tour' === $type ? 'mde_tour' : 'page',
            'post_status'    => 'publish',
            's'              => $query,
            'posts_per_page' => 20,
            'orderby'        => 'title',
            'order'          => 'ASC',
            'no_found_rows'  => true,
        ) );
        foreach ( $posts as $post ) {
            $out[] = array( 'id' => (int) $post->ID, 'title' => get_the_title( $post ) );
        }
    } elseif ( 'category' === $type ) {
        foreach ( tpm9_link_ref_taxonomies() as $tax ) {
            $terms = get_terms( array( 'taxonomy' => $tax, 'name__like' => $query, 'number' => 20, 'hide_empty' => false ) );
            foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
                $out[] = array( 'id' => (int) $term->term_id, 'title' => $term->name, 'tax' => $tax );
            }
        }
    }
    return $out;
}

function tpm9_link_ref_register_routes() {
    $can = static function () {
        return current_user_can( 'edit_theme_options' );
    };
    register_rest_route( 'tpm9/v1', '/link-search', array(
        'methods'             => 'GET',
        'permission_callback' => $can,
        'args'                => array(
            'type' => array( 'required' => true, 'type' => 'string', 'enum' => array( 'page', 'tour', 'category' ) ),
            'q'    => array( 'type' => 'string', 'default' => '' ),
        ),
        'callback'            => static function ( WP_REST_Request $request ) {
            return rest_ensure_response( tpm9_link_ref_search( $request['type'], (string) $request['q'] ) );
        },
    ) );
    register_rest_route( 'tpm9/v1', '/link-resolve', array(
        'methods'             => 'POST',
        'permission_callback' => $can,
        'callback'            => static function ( WP_REST_Request $request ) {
            return rest_ensure_response( tpm9_link_ref_resolve( $request->get_param( 'ref' ) ) );
        },
    ) );
}
add_action( 'rest_api_init', 'tpm9_link_ref_register_routes' );
