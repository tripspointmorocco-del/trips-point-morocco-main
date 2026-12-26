<?php
/**
 * Sections of a page in the canvas: move, copy, remove and add.
 *
 * A section is a top-level block. When the whole page sits in one plain group (About, Contact),
 * the blocks inside that group are the sections.
 *
 * @package TripsPoint
 */

defined( 'ABSPATH' ) || exit;

/** How many numbers a block takes in the page's numbering (itself and everything inside it). */
function tpm9_section_size( $block ) {
    return 1 + array_sum( array_map( 'tpm9_section_size', $block['innerBlocks'] ) );
}

/**
 * Where the sections are.
 *
 * @return array{path:int[],list:array,items:array<int,int>} Way to the group holding them, its
 *         blocks, and for each section its place in that list => its number on the page.
 */
function tpm9_page_sections( $blocks ) {
    $path  = array();
    $list  = $blocks;
    $start = 0;
    while ( true ) {
        $items = array();
        $n     = $start;
        foreach ( $list as $i => $block ) {
            if ( 'tpm/page-header' !== $block['blockName'] && ( null !== $block['blockName'] || '' !== trim( $block['innerHTML'] ) ) ) {
                $items[ $i ] = $n;
            }
            $n += tpm9_section_size( $block );
        }
        $i    = array_key_first( $items );
        $only = 1 === count( $items ) ? $list[ $i ] : null;
        if ( ! $only || 'core/group' !== $only['blockName'] || 'div' !== ( $only['attrs']['tagName'] ?? 'div' ) || count( $only['innerBlocks'] ) < 2
            || '' !== trim( implode( '', array_filter( array_slice( $only['innerContent'], 1, -1 ), 'is_string' ) ) ) ) {
            return array( 'path' => $path, 'list' => $list, 'items' => $items );
        }
        $path[] = $i;
        $list   = $only['innerBlocks'];
        $start  = $items[ $i ] + 1;
    }
}

/** Puts a new list of sections (blocks, with plain HTML strings between them) where the old ones were. */
function tpm9_page_put_sections( $blocks, $path, $list ) {
    if ( ! $path ) {
        return array_map( static function ( $item ) {
            return is_string( $item ) ? array( 'blockName' => null, 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => $item, 'innerContent' => array( $item ) ) : $item;
        }, $list );
    }
    $i     = array_shift( $path );
    $group = $blocks[ $i ];
    if ( $path ) {
        $group['innerBlocks'] = tpm9_page_put_sections( $group['innerBlocks'], $path, $list );
    } else {
        $pieces = array( $group['innerContent'][0] );
        foreach ( $list as $item ) {
            $pieces[] = is_string( $item ) ? $item : null;
        }
        $pieces[]              = end( $group['innerContent'] );
        $group['innerContent'] = $pieces;
        $group['innerHTML']    = implode( '', array_filter( $pieces, 'is_string' ) );
        $group['innerBlocks']  = array_values( array_filter( $list, 'is_array' ) );
    }
    $blocks[ $i ] = $group;
    return $blocks;
}

/** Marks where each section starts, for the canvas script. It works for live sections too, which print their own HTML. */
function tpm9_page_mark_sections( $blocks, $marked ) {
    $at   = tpm9_page_sections( $blocks );
    $list = $marked;
    foreach ( $at['path'] as $i ) {
        $list = $list[ $i ]['innerBlocks'];
    }
    $out = array();
    foreach ( $list as $i => $block ) {
        if ( isset( $at['items'][ $i ] ) ) {
            $out[] = '<template data-tpm9-section="' . $at['items'][ $i ] . '"' . ( 0 === strpos( (string) $block['blockName'], 'tpm/' ) ? '' : ' data-tpm9-copy' )
                . ' data-tpm9-look="' . esc_attr( wp_json_encode( (object) tpm9_style_row_clean( $block['attrs'][ TPM9_LOOK ] ?? null ) ) ) . '"></template>';
        }
        $out[] = $block;
    }
    $out[] = '<template data-tpm9-end></template>';
    return tpm9_page_put_sections( $marked, $at['path'], $out );
}

/* New sections ----------------------------------------------------------- */

/**
 * Sections that can be added: type => name, explanation and block markup. Texts start empty; the
 * canvas shows where to write, and what is still empty on saving is left out.
 */
function tpm9_new_sections( $post ) {
    $image = tpm9_first_tour_image_id( 0 );
    if ( ! $image ) {
        $latest = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 1, 'fields' => 'ids' ) );
        $image  = $latest ? (int) $latest[0] : 0;
    }
    $front   = in_array( $post->ID, tpm9_home_front_ids(), true );
    $title   = tpm9_blk_heading( 2, 'tp-section-head__title', '' );
    $para    = tpm9_blk_leaf( 'core/paragraph', array(), '<p></p>' );
    $wrap    = static function ( $name, $open, $close, $inner, $attrs = array() ) {
        return array( 'blockName' => $name, 'attrs' => $attrs, 'innerBlocks' => $inner, 'innerHTML' => $open . $close, 'innerContent' => array_merge( array( $open ), array_fill( 0, count( $inner ), null ), array( $close ) ) );
    };
    $section = static function ( $inner ) use ( $front ) {
        // The homepage has no margins of its own, so its sections bring theirs.
        $inner = $front ? array( tpm9_blk_group( array( 'className' => 'tp-container' ), 'div', $inner ) ) : $inner;
        return serialize_block( tpm9_blk_group( array( 'tagName' => 'section', 'className' => $front ? 'tp-section tp-section--paper tpm9-new-section' : 'tpm9-new-section' ), 'section', $inner ) );
    };
    $button  = $wrap( 'core/buttons', '<div class="wp-block-buttons">', '</div>', array(
        tpm9_blk_leaf( 'core/button', array(), '<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url( tpm9_tours_archive_url() ) . '">' . esc_html( get_theme_mod( 'mde_final_label', __( 'Browse all tours', 'mde' ) ) ) . '</a></div>' ), // WordPress does not show a button without words.
    ) );
    $columns = array_fill( 0, 3, $wrap( 'core/column', '<div class="wp-block-column">', '</div>', array( tpm9_blk_leaf( 'core/heading', array( 'level' => 3 ), '<h3 class="wp-block-heading"></h3>' ), $para ) ) );
    $asks    = array_fill( 0, 3, $wrap( 'core/details', '<details class="wp-block-details tp-accordion__item"><summary></summary>', '</details>', array( $para ), array( 'className' => 'tp-accordion__item' ) ) );

    $new = array(
        'text' => array( __( 'Text', 'mde' ), __( 'A title and a paragraph.', 'mde' ), $section( array( $title, $para ) ) ),
    );
    if ( $image ) {
        $large = esc_url( wp_get_attachment_image_url( $image, 'large' ) );
        $full  = esc_url( wp_get_attachment_url( $image ) );
        $alt   = esc_attr( trim( (string) get_post_meta( $image, '_wp_attachment_image_alt', true ) ) );
        $new  += array(
            'photo-text' => array( __( 'Photo and text', 'mde' ), __( 'A photo with a title and text beside it.', 'mde' ), $section( array(
                $wrap( 'core/media-text', '<div class="wp-block-media-text is-stacked-on-mobile"><figure class="wp-block-media-text__media"><img src="' . $large . '" alt="' . $alt . '" class="wp-image-' . $image . ' size-large"/></figure><div class="wp-block-media-text__content">', '</div></div>',
                    array( $title, $para, $button ), array( 'mediaId' => $image, 'mediaType' => 'image', 'mediaSizeSlug' => 'large' ) ),
            ) ) ),
            'photo'      => array( __( 'Photo', 'mde' ), __( 'One wide photo.', 'mde' ), $section( array(
                tpm9_blk_leaf( 'core/image', array( 'id' => $image, 'sizeSlug' => 'large', 'linkDestination' => 'none' ), '<figure class="wp-block-image size-large"><img src="' . $large . '" alt="' . $alt . '" class="wp-image-' . $image . '"/></figure>' ),
            ) ) ),
            'banner'     => array( __( 'Banner', 'mde' ), __( 'A large photo with a title, text and button on it.', 'mde' ), $section( array(
                $wrap( 'core/cover', '<div class="wp-block-cover"><img class="wp-block-cover__image-background wp-image-' . $image . '" alt="' . $alt . '" src="' . $full . '" data-object-fit="cover"/><span aria-hidden="true" class="wp-block-cover__background has-background-dim"></span><div class="wp-block-cover__inner-container">', '</div></div>',
                    array( $title, $para, $button ), array( 'url' => $full, 'id' => $image, 'alt' => $alt, 'dimRatio' => 50 ) ),
            ) ) ),
        );
    }
    $new += array(
        'columns'   => array( __( 'Three columns', 'mde' ), __( 'Three short texts side by side.', 'mde' ), $section( array( $title, $wrap( 'core/columns', '<div class="wp-block-columns">', '</div>', $columns ) ) ) ),
        'questions' => array( __( 'Questions', 'mde' ), __( 'Three questions that open to show the answer.', 'mde' ), $section( array( $title, tpm9_blk_group( array( 'className' => 'tp-accordion' ), 'div', $asks ) ) ) ),
        'button'    => array( __( 'Button', 'mde' ), __( 'One button.', 'mde' ), $section( array( $button ) ) ),
    );
    // Live sections, each once per page. The hero belongs at the top and "content" copies another page.
    foreach ( tpm9_section_block_defs() as $slug => $def ) {
        if ( 'home' === $def['group'] && ! in_array( $slug, array( 'home-hero', 'home-content' ), true ) && ! has_block( 'tpm/' . $slug, $post ) ) {
            $new[ $slug ] = array( $def['title'], $def['description'], '<!-- wp:tpm/' . $slug . ' /-->' );
        }
    }
    return $new;
}

/** Leaves out what was not filled in. Returns null when nothing is left. */
function tpm9_section_prune( $block ) {
    $name  = (string) $block['blockName'];
    $blank = '' === trim( str_replace( "\xc2\xa0", ' ', html_entity_decode( wp_strip_all_tags( $block['innerHTML'] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
    if ( in_array( $name, array( 'core/paragraph', 'core/heading', 'core/button' ), true ) || ( 'core/list-item' === $name && ! $block['innerBlocks'] ) ) {
        return $blank ? null : $block;
    }
    if ( ! $block['innerBlocks'] ) {
        return $block;
    }
    $kept   = array();
    $pieces = array();
    $i      = 0;
    foreach ( $block['innerContent'] as $piece ) {
        if ( null === $piece ) {
            $child = tpm9_section_prune( $block['innerBlocks'][ $i++ ] );
            if ( ! $child ) {
                continue;
            }
            $kept[] = $child;
        }
        $pieces[] = $piece;
    }
    $block['innerBlocks']  = $kept;
    $block['innerContent'] = $pieces;
    return $kept || in_array( $name, array( 'core/cover', 'core/media-text' ), true ) || ( 'core/details' === $name && ! $blank ) ? $block : null;
}

/** A copy may not repeat the link targets (ids) of the original. */
function tpm9_section_without_ids( $blocks ) {
    return tpm9_page_blocks( $blocks, static function ( $n, $block ) {
        $id = $block['attrs']['anchor'] ?? '';
        if ( '' === $id ) {
            return $block;
        }
        unset( $block['attrs']['anchor'] );
        return tpm9_page_html( $block, static function ( $html ) use ( $id ) {
            $tag = new WP_HTML_Tag_Processor( $html );
            while ( $tag->next_tag() ) {
                if ( $id === $tag->get_attribute( 'id' ) ) {
                    $tag->remove_attribute( 'id' );
                }
            }
            return $tag->get_updated_html();
        } );
    } );
}

/**
 * Rebuilds the page from the canvas's list of sections: { n } kept, { copy, id } copied, { new, id }
 * added. Each may carry 'look', its colours and spacing. A section that is not in the list is removed.
 *
 * @param callable $edit Applies the edits: ( blocks, first number, key prefix ) => blocks.
 * @return array|WP_Error The page's blocks.
 */
function tpm9_page_arrange( $post, $blocks, $wanted, $edit ) {
    $at     = tpm9_page_sections( $blocks );
    $place  = array_flip( $at['items'] );
    $edited = $edit( $blocks, 0, '' );
    $list   = $edited;
    foreach ( $at['path'] as $i ) {
        $list = $list[ $i ]['innerBlocks'];
    }
    $error = new WP_Error( 'tpm9_sections', __( 'These sections do not match the saved page. Reload the page and try again.', 'mde' ), array( 'status' => 400 ) );
    $out   = array_values( array_filter( $list, static function ( $block ) {
        return 'tpm/page-header' === $block['blockName'];
    } ) );
    $types = null;
    $used  = array();
    $count = 0;
    foreach ( $wanted as $entry ) {
        $id = is_array( $entry ) && isset( $entry['id'] ) && is_string( $entry['id'] ) ? $entry['id'] : '';
        if ( isset( $entry['n'] ) && is_int( $entry['n'] ) && isset( $place[ $entry['n'] ] ) ) {
            $id    = 'n' . $entry['n'];
            $found = array( $list[ $place[ $entry['n'] ] ] );
        } elseif ( ! preg_match( '/^c\d{1,4}$/', $id ) ) {
            return $error;
        } elseif ( isset( $entry['copy'] ) && is_int( $entry['copy'] ) && isset( $place[ $entry['copy'] ] ) ) {
            $found = tpm9_section_without_ids( $edit( array( $at['list'][ $place[ $entry['copy'] ] ] ), $entry['copy'], $id . '_' ) );
        } elseif ( isset( $entry['new'] ) && is_string( $entry['new'] ) ) {
            $types = $types ?? tpm9_new_sections( $post );
            if ( ! isset( $types[ $entry['new'] ] ) ) {
                return $error;
            }
            $found = array_filter( array_map( 'tpm9_section_prune', $edit( parse_blocks( $types[ $entry['new'] ][2] ), 0, $id . '_' ) ) );
        } else {
            return $error;
        }
        if ( isset( $used[ $id ] ) ) {
            return $error;
        }
        $used[ $id ] = true;
        foreach ( $found as $block ) {
            $block = isset( $entry['look'] ) ? tpm9_look_set( $block, $entry['look'] ) : $block;
            array_push( $out, "\n\n", $block );
            ++$count;
        }
    }
    if ( ! $count && $place ) {
        return new WP_Error( 'tpm9_sections', __( 'Keep at least one section.', 'mde' ), array( 'status' => 400 ) );
    }
    $out = is_string( $out[0] ?? null ) ? array_slice( $out, 1 ) : $out;
    $new = tpm9_page_put_sections( $edited, $at['path'], $out );
    // Without a homepage block the front page goes back to its old built-in layout.
    if ( in_array( $post->ID, tpm9_home_front_ids(), true ) && tpm9_blocks_have_home_section( $blocks ) && ! tpm9_blocks_have_home_section( $new ) ) {
        return new WP_Error( 'tpm9_sections', __( 'Keep the photo slideshow or one of the live sections (tours, reviews, travel guides) on the homepage.', 'mde' ), array( 'status' => 400 ) );
    }
    return $new;
}

/** Shows a new section in the canvas before anything is saved. */
add_action( 'rest_api_init', static function () {
    register_rest_route( 'tpm9/v1', '/canvas/(?P<id>\d+)/section', array(
        'methods'             => 'POST',
        'permission_callback' => static function ( $request ) {
            return 'page' === get_post_type( (int) $request['id'] ) && current_user_can( 'edit_post', (int) $request['id'] );
        },
        'callback'            => static function ( $request ) {
            $types = tpm9_new_sections( get_post( (int) $request['id'] ) );
            $type  = $request['type'];
            $key   = $request['key'];
            if ( ! is_string( $type ) || ! isset( $types[ $type ] ) || ! is_string( $key ) || ! preg_match( '/^c\d{1,4}$/', $key ) ) {
                return new WP_Error( 'tpm9_sections', __( 'That section cannot be added.', 'mde' ), array( 'status' => 400 ) );
            }
            tpm9_canvas_previewing( true );
            list( $blocks, $raw ) = tpm9_page_mark( parse_blocks( $types[ $type ][2] ), false, $key . '_' );
            return array( 'html' => trim( do_blocks( serialize_blocks( $blocks ) ) ), 'raw' => (object) $raw );
        },
    ) );
} );

/** Whether a new section is being shown to the canvas (there is no page then, only the request). */
function tpm9_canvas_previewing( $set = false ) {
    static $on = false;
    $on = $on || $set;
    return $on;
}

// WordPress loads a block's styles only on pages that use it; a section added here may be the first.
add_action( 'wp_enqueue_scripts', static function () {
    if ( tpm9_canvas_page() ) {
        foreach ( array( 'cover', 'media-text', 'columns', 'image', 'buttons', 'button', 'details', 'group', 'heading', 'paragraph' ) as $name ) {
            wp_enqueue_style( 'wp-block-' . $name );
        }
    }
}, 30 );
