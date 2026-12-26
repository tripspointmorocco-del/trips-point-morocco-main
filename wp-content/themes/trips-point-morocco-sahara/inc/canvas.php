<?php
/**
 * Canvas: edit a tour or a page on its own address (?tpm9_canvas=1) and save it there.
 * This file opens it and holds the tour parts; page parts are in canvas-page.php.
 *
 * Templates call the small helpers below. They print markers for the canvas script only for an
 * editor in canvas mode; visitors get the same markup as before.
 *
 * @package TripsPoint
 */

defined( 'ABSPATH' ) || exit;

const TPM9_CANVAS_UNDO = '_tpm9_canvas_undo';

/** The tour or page open in the canvas, or 0. */
function tpm9_canvas_id() {
    static $id = null;
    if ( null === $id ) {
        if ( ! did_action( 'wp' ) ) {
            return 0;
        }
        $id = isset( $_GET['tpm9_canvas'] ) && is_singular( array( 'mde_tour', 'page' ) ) && ! is_customize_preview() && current_user_can( 'edit_post', get_queried_object_id() ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only opens the canvas.
            ? get_queried_object_id() : 0;
    }
    return $id;
}

/** The tour open in the canvas, or 0. */
function tpm9_canvas_tour() {
    return 'mde_tour' === get_post_type( tpm9_canvas_id() ?: null ) ? tpm9_canvas_id() : 0;
}

/** The page open in the canvas, or 0. */
function tpm9_canvas_page() {
    return tpm9_canvas_id() && ! tpm9_canvas_tour() ? tpm9_canvas_id() : 0;
}

/** Escaped text; in the canvas, wrapped so it can be edited. */
function tpm9_canvas_text( $key, $value ) {
    $text = esc_html( $value );
    return tpm9_canvas_tour() ? '<span data-tpm9-text="' . esc_attr( $key ) . '">' . $text . '</span>' : $text;
}

/** Marks a list whose items can be edited, added, moved and removed. */
function tpm9_canvas_list( $key ) {
    return tpm9_canvas_tour() ? ' data-tpm9-list="' . esc_attr( $key ) . '"' : '';
}

/** An empty list gets one blank item in the canvas, so there is something to click. */
function tpm9_canvas_fill( $lines, $blank = ' ' ) {
    return ! $lines && tpm9_canvas_tour() ? array( $blank ) : $lines;
}

/** One timeline step's fields, each editable by itself. Type, day and links travel with the item. */
function tpm9_canvas_step( $step ) {
    $data = array( 'type' => $step['type'], 'day' => $step['day'], 'links' => $step['links'] ?? array() );
    return '<span data-tpm9-step="' . esc_attr( wp_json_encode( $data ) ) . '" hidden></span>'
        . '<strong data-tpm9-part="title">' . esc_html( trim( $step['title'] ) ) . '</strong>'
        . '<small data-tpm9-part="detail">' . tpm9_inline_html( $step['detail'] ) . '</small>'
        . '<small data-tpm9-part="duration">' . esc_html( $step['duration'] ) . '</small>';
}

/* Description blocks ---------------------------------------------------- */

/**
 * Calls $change with each paragraph, heading and list line, numbered in page order. It returns
 * the block's new HTML, or null to leave it alone.
 */
function tpm9_canvas_walk( $blocks, $change, &$n = 0 ) {
    foreach ( $blocks as $i => $block ) {
        if ( in_array( $block['blockName'], array( 'core/paragraph', 'core/heading', 'core/list-item' ), true ) && ! $block['innerBlocks'] ) {
            $html = $change( $n++, $block['innerHTML'] );
            if ( null !== $html ) {
                $blocks[ $i ]['innerHTML']    = $html;
                $blocks[ $i ]['innerContent'] = array( $html );
            }
        }
        $blocks[ $i ]['innerBlocks'] = tpm9_canvas_walk( $block['innerBlocks'], $change, $n );
    }
    return $blocks;
}

/** Text from before the block editor (or none yet) is edited as one piece, unless a shortcode would be lost. */
function tpm9_canvas_is_classic( $content ) {
    return ! has_blocks( $content ) && strip_shortcodes( $content ) === $content;
}

add_filter( 'the_content', static function ( $content ) {
    if ( ! tpm9_canvas_tour() || get_the_ID() !== tpm9_canvas_tour() ) {
        return $content;
    }
    if ( tpm9_canvas_is_classic( $content ) ) {
        return "<div data-tpm9-block=\"all\">\n\n$content\n\n</div>";
    }
    return serialize_blocks( tpm9_canvas_walk( parse_blocks( $content ), static function ( $n, $html ) {
        $tag = new WP_HTML_Tag_Processor( $html );
        if ( ! $tag->next_tag() ) {
            return null;
        }
        $tag->set_attribute( 'data-tpm9-block', (string) $n );
        return $tag->get_updated_html();
    } ) );
}, 1 );

/* Opening the canvas ---------------------------------------------------- */

/** Address of the tour, page or tour list being viewed when it can be opened in the canvas, else ''. */
function tpm9_canvas_offer() {
    if ( is_admin() || tpm9_canvas_id() || tpm9_canvas_listing() ) {
        return '';
    }
    if ( is_singular( array( 'mde_tour', 'page' ) ) ) {
        return current_user_can( 'edit_post', get_queried_object_id() ) ? get_permalink( get_queried_object_id() ) : '';
    }
    return tpm9_listing_here()['url'] ?? '';
}

add_action( 'admin_bar_menu', static function ( $bar ) {
    $url = tpm9_canvas_offer();
    if ( ! $url ) {
        return;
    }
    $bar->add_node( array(
        'id'    => 'tpm9-canvas',
        'title' => esc_html__( 'Open canvas', 'mde' ),
        'href'  => add_query_arg( 'tpm9_canvas', '1', $url ),
    ) );
}, 89 );

// On phones the toolbar has room for one edit link: the canvas, which itself shows "Edit this page".
add_action( 'wp_enqueue_scripts', static function () {
    if ( is_admin_bar_showing() && tpm9_canvas_offer() ) {
        wp_add_inline_style( 'admin-bar', '@media screen and (max-width:782px){#wpadminbar #wp-toolbar li#wp-admin-bar-tpm9-canvas{display:block}#wpadminbar #wp-toolbar li#wp-admin-bar-tpm9-canvas>.ab-item{font-size:14px;padding:0 10px}#wpadminbar #wp-toolbar li#wp-admin-bar-tpm9-edit{display:none}}' );
    }
}, 20 );

add_action( 'template_redirect', static function () {
    if ( tpm9_canvas_id() || tpm9_canvas_listing() ) {
        nocache_headers();
        defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true );
        remove_action( 'wp_head', 'print_emoji_detection_script', 7 ); // It would swap emoji for images in edited text.
    }
} );

/** Photos in order, cover first; the page itself shows only the first eight. */
function tpm9_canvas_photos( $id ) {
    $ids = array_merge( array( (int) get_post_thumbnail_id( $id ) ), wp_parse_id_list( tpm9_tour_meta( $id, 'gallery_ids' ) ) );
    return array_values( array_unique( array_filter( $ids ) ) );
}

/** What the canvas script needs to know about this tour or page. */
function tpm9_canvas_config( $id, $photos ) {
    $post = get_post( $id );
    $undo = get_post_meta( $id, TPM9_CANVAS_UNDO, true );
    $page = tpm9_canvas_page() ? tpm9_page_config( $post ) : null;
    return array(
        'url'      => rest_url( 'tpm9/v1/canvas/' . $id ),
        'exit'     => get_permalink( $id ),
        'modified' => $post->post_modified_gmt,
        'undo'     => is_array( $undo ) && ( $undo['modified'] ?? '' ) === $post->post_modified_gmt,
        'page'     => $page,
        'photos'   => $page ? $page['photos'] : ( $photos ? tpm9_canvas_photos( $id ) : null ),
        'style'    => $page ? null : tpm9_tour_style_config( $id ),
        'price'    => $page ? null : array(
            'price'          => (string) tpm9_tour_meta( $id, 'price' ),
            'old_price'      => (string) tpm9_tour_meta( $id, 'old_price' ),
            'currency'       => (string) tpm9_tour_meta( $id, 'currency', 'EUR' ),
            'private_shared' => (string) tpm9_tour_meta( $id, 'private_shared' ),
            'languages'      => (string) tpm9_tour_meta( $id, 'languages' ),
            'rows'           => tpm9_group_prices( $id ),
        ),
    );
}

add_action( 'wp_enqueue_scripts', static function () {
    $id      = tpm9_canvas_id();
    $listing = tpm9_canvas_listing();
    if ( ! $id && ! $listing ) {
        return;
    }
    $photos = current_user_can( 'upload_files' );
    if ( $photos ) { // Also for the logo.
        wp_enqueue_media( $id ? array( 'post' => $id ) : array() );
    }
    $own = $listing ? tpm9_listing_config( $listing ) : tpm9_canvas_config( $id, $photos );
    tpm9_enqueue_style( 'tpm9-canvas', 'assets/css/canvas.css' );
    wp_enqueue_script( 'tpm9-canvas', get_theme_file_uri( 'assets/js/canvas.js' ), array(), tpm9_asset_version( 'assets/js/canvas.js' ), true );
    wp_add_inline_script( 'tpm9-canvas', 'window.tpm9Canvas=' . wp_json_encode( $own + array(
        'nonce'    => wp_create_nonce( 'wp_rest' ),
        'page'     => null,
        'photos'   => null,
        'style'    => null,
        'price'    => null,
        'site'     => tpm9_site_config(),
        'types'    => tpm9_timeline_types(),
        'day'      => tpm9_format_mod( 'mde_label_day', __( 'Day %d', 'mde' ) ),
        'maxRows'  => TPM9_GROUP_PRICE_ROWS,
        'text'     => array(
            'write'     => __( 'Click to write', 'mde' ),
            'detail'    => __( 'Details', 'mde' ),
            'duration'  => __( 'Duration', 'mde' ),
            'hint'      => __( 'Click any outlined text to change it.', 'mde' ),
            'unsaved'   => __( 'Changes not saved yet', 'mde' ),
            'saving'    => __( 'Saving…', 'mde' ),
            'saved'     => __( 'Saved. Visitors see it now.', 'mde' ),
            'undone'    => __( 'The last save was undone.', 'mde' ),
            'failed'    => __( 'Not saved. Your changes are still here; check your connection and try again.', 'mde' ),
            'save'      => __( 'Save', 'mde' ),
            'exit'      => __( 'Exit', 'mde' ),
            'undo'      => __( 'Undo last save', 'mde' ),
            'price'     => __( 'Price', 'mde' ),
            'photos'    => __( 'Photos', 'mde' ),
            'photo'     => __( 'Change photo', 'mde' ),
            'section'   => __( 'Section', 'mde' ),
            'addTitle'  => __( 'Add a section', 'mde' ),
            'addBelow'  => __( 'Add a section below', 'mde' ),
            'copy'      => __( 'Make a copy', 'mde' ),
            'removeAll' => __( 'Remove section', 'mde' ),
            'removed'   => __( 'Section removed. Visitors still see it until you save.', 'mde' ),
            'putBack'   => __( 'Put back', 'mde' ),
            'itemGone'  => __( 'Removed. Visitors still see it until you save.', 'mde' ),
            'added'     => __( 'Section added. Write in it, then save.', 'mde' ),
            'adding'    => __( 'Adding…', 'mde' ),
            'nothing'   => __( 'That section has nothing to show yet, so it was not added.', 'mde' ),
            'addFailed' => __( 'The section could not be added. Check your connection and try again.', 'mde' ),
            'close'     => __( 'Close', 'mde' ),
            'cover'     => __( 'Title photo', 'mde' ),
            'coverOff'  => $listing ? __( 'Use a photo from the tours', 'mde' ) : __( 'Remove title photo', 'mde' ),
            'photosSet' => __( 'Photos chosen. Save to see them on the page.', 'mde' ),
            'bold'      => __( 'Bold', 'mde' ),
            'italic'    => __( 'Italic', 'mde' ),
            'link'      => __( 'Link', 'mde' ),
            'buttonAsk' => __( 'Web address this button opens', 'mde' ),
            'linkAsk'   => __( 'Web address for the selected words (leave empty to remove the link)', 'mde' ),
            'up'        => __( 'Move up', 'mde' ),
            'down'      => __( 'Move down', 'mde' ),
            'add'       => __( 'Add below', 'mde' ),
            'remove'    => __( 'Remove', 'mde' ),
            'type'      => __( 'Step type', 'mde' ),
            'day'       => __( 'Day', 'mde' ),
            'adult'     => __( 'Price per adult', 'mde' ),
            'old'       => __( 'Earlier price (only if really charged)', 'mde' ),
            'currency'  => __( 'Currency', 'mde' ),
            'style'     => __( 'Private or Shared', 'mde' ),
            'languages' => __( 'Guide languages, separated by commas', 'mde' ),
            'groups'    => __( 'Price per adult by group size (private tours)', 'mde' ),
            'from'      => __( 'From', 'mde' ),
            'to'        => __( 'To', 'mde' ),
            'note'      => __( 'These are the prices used for booking requests.', 'mde' ),
            'done'      => __( 'Done', 'mde' ),
        ),
    ), JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
}, 30 );

/* Saving ---------------------------------------------------------------- */

add_action( 'rest_api_init', static function () {
    register_rest_route( 'tpm9/v1', '/canvas/(?P<id>\d+)', array(
        'methods'             => 'POST',
        'callback'            => 'tpm9_canvas_save',
        'permission_callback' => static function ( $request ) {
            return in_array( get_post_type( (int) $request['id'] ), array( 'mde_tour', 'page' ), true ) && current_user_can( 'edit_post', (int) $request['id'] );
        },
    ) );
} );

/** A stored value exactly as saved (the site filters some tour fields when they are read), or null. */
function tpm9_canvas_raw_meta( $id, $key ) {
    $all = get_post_meta( $id );
    return isset( $all[ $key ][0] ) ? maybe_unserialize( $all[ $key ][0] ) : null;
}

/** A theme setting (or the site name or tagline) exactly as saved, or null when it was never set. */
function tpm9_canvas_raw_setting( $key ) {
    return tpm9_site_is_option( $key ) ? get_option( $key ) : get_theme_mods()[ $key ] ?? null;
}

function tpm9_canvas_put_setting( $key, $value ) {
    if ( tpm9_site_is_option( $key ) ) {
        update_option( $key, $value );
    } elseif ( null === $value ) {
        remove_theme_mod( $key );
    } else {
        set_theme_mod( $key, $value );
    }
}

function tpm9_canvas_put_meta( $id, $key, $value ) {
    if ( null === $value || array() === $value ) {
        delete_post_meta( $id, $key );
    } else {
        update_post_meta( $id, $key, wp_slash( $value ) );
    }
}

/** @param WP_REST_Request $request Only the parts that were edited. */
function tpm9_canvas_save( $request ) {
    $id   = (int) $request['id'];
    $data = (array) $request->get_json_params();
    $post = get_post( $id );
    if ( ( $data['modified'] ?? '' ) !== $post->post_modified_gmt ) {
        return new WP_Error( 'tpm9_changed', __( 'This page was changed somewhere else since you opened it. Copy anything you need, then reload the page.', 'mde' ), array( 'status' => 409 ) );
    }

    if ( ! empty( $data['undo'] ) ) {
        $undo = get_post_meta( $id, TPM9_CANVAS_UNDO, true );
        if ( ! is_array( $undo ) || $undo['modified'] !== $post->post_modified_gmt ) {
            return new WP_Error( 'tpm9_no_undo', __( 'There is no save to undo.', 'mde' ), array( 'status' => 409 ) );
        }
        if ( isset( $undo['shared'] ) && get_option( TPM9_TOUR_STYLE_OPTION ) !== $undo['shared']['new'] ) {
            return new WP_Error( 'tpm9_no_undo', __( 'The style for all tours was changed again since that save, so it cannot be undone.', 'mde' ), array( 'status' => 409 ) );
        }
        foreach ( $undo['settings']['new'] ?? array() as $key => $value ) {
            if ( tpm9_canvas_raw_setting( $key ) !== $value ) {
                return new WP_Error( 'tpm9_no_undo', __( 'Something in that save was changed again somewhere else, so it cannot be undone.', 'mde' ), array( 'status' => 409 ) );
            }
        }
        $settings = $undo['settings']['old'] ?? array();
        $meta   = $undo['meta'];
        $fields = $undo['post'];
        $shared = $undo['shared']['old'] ?? null;
        delete_post_meta( $id, TPM9_CANVAS_UNDO );
    } else {
        $change = 'page' === $post->post_type ? tpm9_page_changes( $post, $data ) : tpm9_canvas_changes( $post, $data );
        if ( is_wp_error( $change ) ) {
            return $change;
        }
        list( $meta, $fields, $shared ) = $change;
        $site = tpm9_site_changes( $data );
        if ( is_wp_error( $site ) ) {
            return $site;
        }
        $settings = ( $change[3] ?? array() ) + $site;
        $undo = array( 'post' => array() );
        foreach ( $fields as $key => $value ) {
            $undo['post'][ $key ] = $post->$key;
        }
    }

    $now = array();
    foreach ( $meta as $key => $value ) {
        $now[ $key ] = tpm9_canvas_raw_meta( $id, $key );
        tpm9_canvas_put_meta( $id, $key, $value );
    }
    // Always update the post, so page caches and the tour list refresh.
    $result = wp_update_post( wp_slash( array( 'ID' => $id ) + $fields ), true );
    if ( is_wp_error( $result ) ) {
        foreach ( $now as $key => $value ) {
            tpm9_canvas_put_meta( $id, $key, $value );
        }
        if ( ! empty( $data['undo'] ) ) {
            tpm9_canvas_put_meta( $id, TPM9_CANVAS_UNDO, $undo );
        }
        return $result;
    }
    if ( null !== $shared ) {
        if ( empty( $data['undo'] ) ) {
            $undo['shared'] = array( 'old' => get_option( TPM9_TOUR_STYLE_OPTION, array() ), 'new' => $shared );
        }
        update_option( TPM9_TOUR_STYLE_OPTION, $shared );
        do_action( 'litespeed_purge_all' ); // Does nothing without LiteSpeed Cache.
    }
    if ( $settings ) {
        $old = array();
        foreach ( $settings as $key => $value ) {
            $old[ $key ] = tpm9_canvas_raw_setting( $key );
            tpm9_canvas_put_setting( $key, $value );
        }
        if ( empty( $data['undo'] ) ) {
            $undo['settings'] = array( 'old' => $old, 'new' => $settings );
        }
        do_action( 'litespeed_purge_all' );
    }
    if ( empty( $data['undo'] ) ) {
        $undo['meta']     = $now;
        $undo['modified'] = get_post( $id )->post_modified_gmt;
        tpm9_canvas_put_meta( $id, TPM9_CANVAS_UNDO, $undo );
    }
    return array( 'saved' => true );
}

/**
 * Cleans the edited parts the same way the tour editor does.
 *
 * @return array{0:array,1:array,2:?array}|WP_Error Meta values, post fields and the shared tour style to write.
 */
function tpm9_canvas_changes( $post, $data ) {
    $meta   = array();
    $fields = array();
    $shared = null;
    $string = static function ( $value ) {
        return is_scalar( $value ) ? (string) $value : '';
    };

    foreach ( array( 'location', 'duration', 'group_size', 'transport', 'cancellation' ) as $key ) {
        if ( isset( $data['text'][ $key ] ) ) {
            $meta[ '_mde_' . $key ] = sanitize_text_field( $string( $data['text'][ $key ] ) );
        }
    }

    foreach ( array( 'highlights', 'included', 'excluded', 'important_info', 'not_suitable' ) as $key ) {
        if ( isset( $data['lists'][ $key ] ) && is_array( $data['lists'][ $key ] ) ) {
            $lines = array();
            foreach ( $data['lists'][ $key ] as $line ) {
                $line = trim( tpm9_inline_html( preg_replace( '/\s+/u', ' ', $string( $line ) ) ) );
                if ( '' !== trim( wp_strip_all_tags( $line ) ) ) {
                    $lines[] = $line;
                }
            }
            $meta[ '_mde_' . $key ] = implode( "\n", $lines );
        }
    }

    if ( isset( $data['lists']['faq'] ) && is_array( $data['lists']['faq'] ) ) {
        if ( ! function_exists( 'tpmtours3_serialize_tour_rows' ) ) {
            return new WP_Error( 'tpm9_no_plugin', __( 'Questions need the TPM Tours & Booking plugin.', 'mde' ), array( 'status' => 500 ) );
        }
        $meta['_mde_faq'] = tpmtours3_serialize_tour_rows( $data['lists']['faq'], 'faq' );
    }

    if ( isset( $data['lists']['timeline'] ) && is_array( $data['lists']['timeline'] ) ) {
        $meta[ TPM9_TIMELINE_META ] = tpm9_timeline_clean( $data['lists']['timeline'] );
    }

    if ( isset( $data['price'] ) && is_array( $data['price'] ) ) {
        $price = $data['price'];
        foreach ( array( 'price', 'old_price', 'currency', 'private_shared', 'languages' ) as $key ) {
            $meta[ '_mde_' . $key ] = sanitize_text_field( $string( $price[ $key ] ?? '' ) );
        }
        $meta['_mde_currency']  = strtoupper( $meta['_mde_currency'] );
        // Bookings read this text again and take '1,250' for 1.25, so keep a plain number.
        foreach ( array( '_mde_price', '_mde_old_price' ) as $key ) {
            $number       = tpm9_price_number( $meta[ $key ] );
            $meta[ $key ] = $number > 0 ? (string) $number : '';
        }
        $meta['_mde_price_num'] = tpm9_price_number( $meta['_mde_price'] );
        if ( ! preg_match( '/^[A-Z]{3}$/', $meta['_mde_currency'] ) ) {
            return new WP_Error( 'tpm9_currency', __( 'Write the currency as three letters, such as EUR.', 'mde' ), array( 'status' => 400 ) );
        }
        require_once TPM9_THEME_DIR . '/inc/admin/tour-group-prices.php';
        $meta['_mde_group_prices'] = tpm9_group_prices_clean( $price['rows'] ?? array() );
    }

    if ( isset( $data['photos'] ) && is_array( $data['photos'] ) && current_user_can( 'upload_files' ) ) {
        $ids = array_values( array_filter( wp_parse_id_list( $data['photos'] ), 'wp_attachment_is_image' ) );
        if ( ! $ids ) {
            return new WP_Error( 'tpm9_photos', __( 'Keep at least one photo.', 'mde' ), array( 'status' => 400 ) );
        }
        $meta['_thumbnail_id']    = (string) array_shift( $ids );
        $meta['_mde_gallery_ids'] = implode( ',', $ids );
    }

    if ( isset( $data['style'] ) && is_array( $data['style'] ) ) {
        $style = tpm9_tour_style_clean( $data['style'] );
        $scope = $data['style']['scope'] ?? 'tour';
        if ( 'all' === $scope ) {
            if ( ! current_user_can( 'edit_theme_options' ) ) {
                return new WP_Error( 'tpm9_style', __( 'You may change the style of this tour only.', 'mde' ), array( 'status' => 403 ) );
            }
            $shared = $style;
        }
        $meta[ TPM9_TOUR_STYLE_META ] = 'tour' === $scope ? $style : null; // Without its own style a tour follows the shared one.
    }

    $blocks = parse_blocks( $post->post_content );
    $before = serialize_blocks( $blocks );
    if ( isset( $data['title'] ) ) {
        $title = sanitize_text_field( $string( $data['title'] ) );
        if ( '' === $title ) {
            return new WP_Error( 'tpm9_title', __( 'A tour needs a title.', 'mde' ), array( 'status' => 400 ) );
        }
        // A tour may show its own heading, separate from its name in lists and search results.
        $own = false;
        foreach ( $blocks as $i => $block ) {
            if ( 'tpm/tour-title' === $block['blockName'] && '' !== trim( $block['attrs']['text'] ?? '' ) ) {
                $blocks[ $i ]['attrs']['text'] = esc_html( $title );
                $own = true;
            }
        }
        if ( ! $own ) {
            $fields['post_title'] = $title;
        }
    }
    if ( ! empty( $data['blocks'] ) && is_array( $data['blocks'] ) ) {
        $edits  = $data['blocks'];
        $blocks = tpm9_canvas_walk( $blocks, static function ( $n, $html ) use ( $edits, $string ) {
            if ( ! isset( $edits[ $n ] ) || ! preg_match( '~^(\s*<([a-z0-9]+)\b[^>]*>).*(</\2>\s*)$~is', $html, $m ) ) {
                return null;
            }
            return $m[1] . trim( wp_kses_post( $string( $edits[ $n ] ) ) ) . $m[3];
        } );
    }
    $after = serialize_blocks( $blocks );
    if ( isset( $data['blocks']['all'] ) && tpm9_canvas_is_classic( $post->post_content ) ) {
        $fields['post_content'] = trim( wp_kses_post( $string( $data['blocks']['all'] ) ) );
    } elseif ( $after !== $before ) {
        $fields['post_content'] = $after;
    }
    return array( $meta, $fields, $shared );
}
