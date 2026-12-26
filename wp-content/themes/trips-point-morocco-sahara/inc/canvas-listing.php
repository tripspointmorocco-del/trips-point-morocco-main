<?php
/**
 * Tour lists in the canvas: the main Tours page, tour types and destinations.
 *
 * Every text is saved where the site already reads it: the title and photo in the page that shares
 * the list's address (else on the type or destination), the introduction on the type or destination
 * (for the main list in the theme settings), and shared headings in the theme settings.
 *
 * @package TripsPoint
 */

defined( 'ABSPATH' ) || exit;

const TPM9_LISTING_UNDO  = 'tpm9_canvas_listing_undo';
const TPM9_LISTING_WORDS = 35; // The introduction is cut after this many words.

/** A tour list: a type's or destination's term id, or 0 for the main list. Null when there is none. */
function tpm9_listing( $id ) {
    $term = $id ? get_term( $id ) : null;
    if ( $id && ( ! $term instanceof WP_Term || ! in_array( $term->taxonomy, array( 'mde_tour_type', 'mde_destination' ), true ) ) ) {
        return null;
    }
    $url  = $term ? get_term_link( $term ) : get_post_type_archive_link( 'mde_tour' );
    $path = trim( (string) wp_parse_url( (string) $url, PHP_URL_PATH ), '/' );
    $page = $path ? get_page_by_path( $path ) : null; // The same page as in tpm9_listing_hero().
    return array( 'id' => (int) $id, 'term' => $term, 'url' => $url, 'page' => $page && 'trash' !== $page->post_status ? $page : null );
}

function tpm9_listing_allowed( $listing ) {
    return $listing && current_user_can( 'edit_theme_options' )
        && ( ! $listing['term'] || current_user_can( 'edit_term', $listing['id'] ) )
        && ( ! $listing['page'] || current_user_can( 'edit_post', $listing['page']->ID ) );
}

/** The tour list on this address that this person may edit, or null. Filtered results are not a list of their own. */
function tpm9_listing_here() {
    static $here = false;
    if ( false === $here ) {
        if ( ! did_action( 'wp' ) ) {
            return null;
        }
        $here = null;
        // The older catalog plugin draws its own header, which has no marks.
        if ( ! is_customize_preview() && ! function_exists( 'tpm_catalog_hero' ) ) {
            if ( is_tax( array( 'mde_tour_type', 'mde_destination' ) ) ) {
                $here = tpm9_listing( get_queried_object_id() );
            } elseif ( is_post_type_archive( 'mde_tour' ) && ! array_filter( tpm9_tour_archive_filters() ) ) {
                $here = tpm9_listing( 0 );
            }
        }
        $here = tpm9_listing_allowed( $here ) ? $here : null;
    }
    return $here;
}

/** The tour list open in the canvas, or null. */
function tpm9_canvas_listing() {
    return isset( $_GET['tpm9_canvas'] ) ? tpm9_listing_here() : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only opens the canvas.
}

/** Marks a text of the list for the canvas; prints nothing for visitors. */
function tpm9_listing_mark( $key, $label = '' ) {
    if ( tpm9_canvas_listing() ) {
        echo ' data-tpm9-text="' . esc_attr( $key ) . '" data-tpm9-label="' . esc_attr( $label ) . '"' . ( 'answer' === $key ? ' data-tpm9-rich' : '' );
    }
}

/* Where each text is kept ------------------------------------------------ */

/** Text => its place: "meta:" on the term, "set:" in the theme settings, "desc" the term's description. */
function tpm9_listing_places( $listing ) {
    return $listing['term']
        ? array( 'title' => 'meta:tpm_hero_title', 'photo' => 'meta:tpm_landscape_image', 'intro' => 'desc', 'kicker' => 'meta:tpm_intro_kicker', 'heading' => 'meta:tpm_intro_heading', 'answer' => 'meta:tpm_quick_answer' )
        : array( 'title' => 'set:mde_tour_archive_title', 'intro' => 'set:mde_tour_archive_intro', 'kicker' => 'set:mde_tour_archive_intro_kicker', 'heading' => 'set:mde_tour_archive_intro_heading', 'answer' => 'set:mde_tour_archive_quick_answer' );
}

/** What is stored in a place now, or null. */
function tpm9_listing_get( $listing, $place ) {
    list( $kind, $key ) = explode( ':', $place . ':' );
    if ( 'page' === $kind ) {
        return get_post( $listing['page']->ID )->post_content;
    }
    if ( 'desc' === $kind ) {
        return get_term( $listing['id'] )->description;
    }
    if ( 'meta' === $kind ) {
        return metadata_exists( 'term', $listing['id'], $key ) ? get_term_meta( $listing['id'], $key, true ) : null;
    }
    return tpm9_canvas_raw_setting( $key );
}

/** @return true|WP_Error */
function tpm9_listing_put( $listing, $place, $value ) {
    list( $kind, $key ) = explode( ':', $place . ':' );
    if ( 'page' === $kind ) {
        $result = wp_update_post( wp_slash( array( 'ID' => $listing['page']->ID, 'post_content' => $value ) ), true );
    } elseif ( 'desc' === $kind ) {
        $result = wp_update_term( $listing['id'], $listing['term']->taxonomy, array( 'description' => wp_slash( $value ) ) );
    } elseif ( 'meta' === $kind ) {
        $result = null === $value || '' === $value ? delete_term_meta( $listing['id'], $key ) : update_term_meta( $listing['id'], $key, wp_slash( $value ) );
    } else {
        $result = tpm9_canvas_put_setting( $key, $value );
    }
    return is_wp_error( $result ) ? $result : true;
}

/** Changes when any text of this list changes, so an older tab cannot overwrite a newer save. */
function tpm9_listing_version( $listing ) {
    $places = array_values( tpm9_listing_places( $listing ) );
    if ( $listing['page'] ) {
        $places[] = 'page';
    }
    return md5( serialize( array_map( static function ( $place ) use ( $listing ) {
        return tpm9_listing_get( $listing, $place );
    }, $places ) ) );
}

/** The last save of this list, or null when there is none or something in it changed again. */
function tpm9_listing_undo( $listing ) {
    $undo = get_option( TPM9_LISTING_UNDO, array() )[ $listing['id'] ] ?? null;
    foreach ( $undo['new'] ?? array() as $place => $value ) {
        if ( ( 'page' === $place && ! $listing['page'] ) || tpm9_listing_get( $listing, $place ) !== $value ) {
            return null;
        }
    }
    return $undo;
}

/* Opening ---------------------------------------------------------------- */

/** Headings of the sections under the tours: selector => setting, and for a button its address setting. */
function tpm9_listing_shared() {
    $out = array( '[data-tpm9-part="why"] .tp-section-head__title' => array( 'mde_catalog_glance_title' ) );
    foreach ( array( 'reviews', 'faq', 'final' ) as $part ) {
        foreach ( tpm9_page_settings()[ 'tpm/home-' . $part ] as $class => $names ) {
            if ( 'tp-kicker' !== $class ) { // Here the small label is the list's own name.
                $out[ '[data-tpm9-part="' . $part . '"] .' . $class ] = $names;
            }
        }
    }
    return $out;
}

/** What the canvas script needs to know about this list. */
function tpm9_listing_config( $listing ) {
    $cover = null;
    if ( current_user_can( 'upload_files' ) && ( $listing['page'] || $listing['term'] ) ) {
        $cover = tpm9_listing_hero( $listing['url'] )['image'];
        $cover = $cover ? $cover : ( $listing['term'] ? absint( get_term_meta( $listing['id'], 'tpm_landscape_image', true ) ) : 0 );
    }
    return array(
        'url'      => rest_url( 'tpm9/v1/canvas-list/' . $listing['id'] ),
        'exit'     => $listing['url'],
        'modified' => tpm9_listing_version( $listing ),
        'undo'     => (bool) tpm9_listing_undo( $listing ),
        'cover'    => $cover,
        'marks'    => tpm9_listing_shared(),
        'shared'   => __( 'Shown on every tour list, and on the homepage where it uses the same text.', 'mde' ),
    );
}

/* Saving ----------------------------------------------------------------- */

add_action( 'rest_api_init', static function () {
    register_rest_route( 'tpm9/v1', '/canvas-list/(?P<id>\d+)', array(
        'methods'             => 'POST',
        'callback'            => 'tpm9_listing_save',
        'permission_callback' => static function ( $request ) {
            return tpm9_listing_allowed( tpm9_listing( (int) $request['id'] ) );
        },
    ) );
} );

/** @param WP_REST_Request $request Only the parts that were edited. */
function tpm9_listing_save( $request ) {
    $listing = tpm9_listing( (int) $request['id'] );
    $data    = (array) $request->get_json_params();
    if ( ( $data['modified'] ?? '' ) !== tpm9_listing_version( $listing ) ) {
        return new WP_Error( 'tpm9_changed', __( 'This page was changed somewhere else since you opened it. Copy anything you need, then reload the page.', 'mde' ), array( 'status' => 409 ) );
    }
    $undoing = ! empty( $data['undo'] );
    if ( $undoing ) {
        $undo = tpm9_listing_undo( $listing );
        if ( ! $undo ) {
            return new WP_Error( 'tpm9_no_undo', __( 'There is no save to undo.', 'mde' ), array( 'status' => 409 ) );
        }
        $new = $undo['old'];
    } else {
        $new = tpm9_listing_changes( $listing, $data );
        if ( is_wp_error( $new ) ) {
            return $new;
        }
    }

    $old = array();
    foreach ( $new as $place => $value ) {
        $old[ $place ] = tpm9_listing_get( $listing, $place );
        $result        = tpm9_listing_put( $listing, $place, $value );
        if ( is_wp_error( $result ) ) {
            foreach ( $old as $done => $was ) {
                tpm9_listing_put( $listing, $done, $was );
            }
            return $result;
        }
    }
    $saves = get_option( TPM9_LISTING_UNDO, array() );
    unset( $saves[ $listing['id'] ] );
    if ( ! $undoing && $new ) {
        $now = array();
        foreach ( $new as $place => $value ) {
            $now[ $place ] = tpm9_listing_get( $listing, $place ); // As stored, which WordPress may have cleaned.
        }
        $saves[ $listing['id'] ] = array( 'old' => $old, 'new' => $now );
    }
    update_option( TPM9_LISTING_UNDO, $saves, false );
    do_action( 'litespeed_purge_all' ); // Does nothing without LiteSpeed Cache.
    return array( 'saved' => true );
}

/** @return array|WP_Error Place => new value. */
function tpm9_listing_changes( $listing, $data ) {
    $error = static function ( $message ) {
        return new WP_Error( 'tpm9_listing', $message, array( 'status' => 400 ) );
    };
    $places = tpm9_listing_places( $listing );
    $texts  = isset( $data['text'] ) && is_array( $data['text'] ) ? array_filter( array_intersect_key( $data['text'], $places ), 'is_scalar' ) : array();
    $out    = array();
    foreach ( $texts as $key => $value ) {
        $texts[ $key ] = 'answer' === $key ? trim( tpm9_quick_answer_kses( $value ) ) : sanitize_text_field( $value );
    }
    unset( $texts['photo'] ); // Sent as the cover, and checked there.
    if ( '' === ( $texts['title'] ?? null ) ) {
        return $error( __( 'A page needs a title.', 'mde' ) );
    }
    if ( count( preg_split( '/\s+/u', $texts['intro'] ?? '' ) ) > TPM9_LISTING_WORDS ) {
        /* translators: %d: number of words. */
        return $error( sprintf( __( 'Keep the introduction to %d words; the rest would be cut off on the page.', 'mde' ), TPM9_LISTING_WORDS ) );
    }

    // The title and photo sit in the page's header block, and the shared headings are checked as on a page.
    $part = array_intersect_key( $data, array( 'settings' => 1, 'links' => 1, 'cover' => 1 ) );
    $page = $listing['page'] ? clone $listing['page'] : new WP_Post( (object) array( 'ID' => 0, 'post_content' => '' ) );
    if ( $listing['page'] ) {
        if ( isset( $texts['title'] ) ) {
            $part['title'] = $texts['title'];
            unset( $texts['title'] );
        }
        if ( null === tpm9_find_block_attributes( parse_blocks( $page->post_content ), 'tpm/page-header' ) ) {
            $page->post_content = "<!-- wp:tpm/page-header /-->\n\n" . $page->post_content;
        }
    }
    $change = tpm9_page_changes( $page, $part );
    if ( is_wp_error( $change ) ) {
        return $change;
    }
    if ( $listing['page'] && isset( $change[1]['post_content'] ) ) {
        $out['page'] = $change[1]['post_content'];
    }
    // Without a page the photo is the term's own; removing the photo removes both.
    if ( $listing['term'] && isset( $data['cover'] ) && is_scalar( $data['cover'] ) && current_user_can( 'upload_files' ) && ( ! $listing['page'] || ! absint( $data['cover'] ) ) ) {
        $out[ $places['photo'] ] = absint( $data['cover'] ) ? (string) absint( $data['cover'] ) : null;
    }
    foreach ( $texts as $key => $value ) {
        $out[ $places[ $key ] ] = $value;
    }
    $site = tpm9_site_changes( $data );
    if ( is_wp_error( $site ) ) {
        return $site;
    }
    foreach ( $change[3] + $site as $key => $value ) {
        $out[ 'set:' . $key ] = $value;
    }
    return $out;
}
