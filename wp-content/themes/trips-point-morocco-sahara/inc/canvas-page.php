<?php
/**
 * The canvas on pages and the homepage: text, photos and buttons.
 *
 * A page is a list of blocks. Each block gets a number in page order; the canvas sends back the
 * numbers that were edited and only those blocks change. Homepage sections that take their
 * headings from the theme settings save to those settings.
 *
 * @package TripsPoint
 */

defined( 'ABSPATH' ) || exit;

/** Calls $change( number, block ) for every block, parents first, and returns the new list. */
function tpm9_page_blocks( $blocks, $change, &$n = 0 ) {
    foreach ( $blocks as $i => $block ) {
        $block                = $change( $n++, $block );
        $block['innerBlocks'] = tpm9_page_blocks( $block['innerBlocks'], $change, $n );
        $blocks[ $i ]         = $block;
    }
    return $blocks;
}

/** Changes the block's own HTML; the text between its inner blocks is kept in separate pieces. */
function tpm9_page_html( $block, $change ) {
    foreach ( $block['innerContent'] as $i => $piece ) {
        if ( is_string( $piece ) ) {
            $block['innerContent'][ $i ] = $change( $piece );
        }
    }
    $block['innerHTML'] = implode( '', array_filter( $block['innerContent'], 'is_string' ) );
    return $block;
}

/**
 * Calls $change( key, opening tag, inner HTML ) for each editable text in a block. It returns
 * array( opening tag, inner HTML ). Text holding a shortcode is left alone.
 */
function tpm9_page_texts( $n, $block, $change ) {
    $patterns = array(
        'core/paragraph' => '~^(\s*<([a-z0-9]+)\b[^>]*>)(.*)(</\2>\s*)$~is',
        'core/button'    => '~(<(a|button)\b[^>]*wp-block-button__link[^>]*>)(.*?)(</\2>)~is',
        'core/details'   => '~(<(summary)\b[^>]*>)(.*?)(</\2>)~is',
        'core/image'     => '~(<(figcaption)\b[^>]*>)(.*?)(</\2>)~is',
        'core/table'     => '~(<(td|th)\b[^>]*>)(.*?)(</\2>)~is',
    );
    $patterns['core/heading']   = $patterns['core/paragraph'];
    $patterns['core/list-item'] = $patterns['core/paragraph'];
    $patterns['core/html']      = $patterns['core/table']; // The comparison table.

    $name = $block['blockName'];
    if ( ! isset( $patterns[ $name ] ) || ( 'core/list-item' === $name && $block['innerBlocks'] ) ) {
        return $block;
    }
    $cells = $patterns[ $name ] === $patterns['core/table'];
    $c     = 0;
    return tpm9_page_html( $block, static function ( $html ) use ( $patterns, $name, $cells, $n, $change, &$c ) {
        return preg_replace_callback( $patterns[ $name ], static function ( $m ) use ( $cells, $n, $change, &$c ) {
            $key = $cells ? $n . 'c' . $c++ : (string) $n;
            if ( strip_shortcodes( $m[3] ) !== $m[3] ) {
                return $m[0];
            }
            list( $open, $inner ) = $change( $key, $m[1], $m[3] );
            return $open . $inner . $m[4];
        }, $html );
    } );
}

/** Text from before the block editor, edited as one piece unless something in it would break. */
function tpm9_page_is_freeform( $block ) {
    $html = $block['innerHTML'];
    return in_array( $block['blockName'], array( null, 'core/freeform' ), true ) && '' !== trim( $html ) && strip_shortcodes( $html ) === $html
        && ! preg_match( '~<(script|style|form|iframe)\b~i', $html );
}

/**
 * The page's content with a marker on each editable part, and each part's saved HTML. The canvas
 * edits that saved HTML, because the page shows extras (automatic links, icons, curly quotes).
 *
 * @return array{0:string,1:array<string,string>}
 */
function tpm9_page_marked( $post ) {
    $classic = ! has_blocks( $post->post_content );
    $blocks  = parse_blocks( $post->post_content );
    list( $marked, $raw ) = tpm9_page_mark( $blocks, $classic, '', tpm9_page_sections( $blocks )['items'] );
    return array( serialize_blocks( $classic ? $marked : tpm9_page_mark_sections( $blocks, $marked ) ), $raw );
}

/** The same for a list of blocks. The prefix keeps the parts of a new section apart from the page's own. */
function tpm9_page_mark( $blocks, $classic = false, $prefix = '', $sections = array() ) {
    $raw    = array();
    $items  = array();
    $blocks = tpm9_page_blocks( $blocks, static function ( $n, $block ) use ( &$raw, &$items, $classic, $prefix, $sections ) {
        foreach ( tpm9_page_items( $block, $n, $sections ) as $item ) {
            $items[ $item ] = $prefix . $n . ':' . $item;
        }
        if ( isset( $items[ $n ] ) ) {
            $block = tpm9_page_mark_item( $block, $items[ $n ] );
        }
        if ( tpm9_page_is_freeform( $block ) ) {
            $n         = $prefix . $n;
            $raw[ $n ] = $classic ? wpautop( $block['innerHTML'] ) : $block['innerHTML'];
            return tpm9_page_html( $block, static function ( $html ) use ( $n ) {
                return "<div data-tpm9-block=\"$n\" data-tpm9-kind=\"body\">\n\n$html\n\n</div>";
            } );
        }
        if ( in_array( $block['blockName'], array( 'core/image', 'core/cover', 'core/media-text' ), true ) ) {
            $block = tpm9_page_html( $block, static function ( $html ) use ( $n, $prefix ) {
                $tag = new WP_HTML_Tag_Processor( $html );
                if ( $tag->next_tag( 'img' ) ) {
                    $tag->set_attribute( 'data-tpm9-image', $prefix . $n );
                }
                return $tag->get_updated_html();
            } );
        }
        $link = 'core/button' === $block['blockName'] ? ' data-tpm9-link="' . $prefix . $n . '"' : '';
        return tpm9_page_texts( $n, $block, static function ( $key, $open, $inner ) use ( &$raw, $link, $prefix ) {
            $key         = $prefix . $key;
            $raw[ $key ] = $inner;
            return array( substr( $open, 0, -1 ) . ' data-tpm9-block="' . $key . '"' . $link . '>', $inner );
        } );
    } );
    return array( $blocks, $raw );
}

add_filter( 'the_content', static function ( $content ) {
    $post = tpm9_canvas_page() ? get_post( tpm9_canvas_page() ) : null;
    return $post && get_the_ID() === $post->ID && $content === $post->post_content ? tpm9_page_marked( $post )[0] : $content;
}, 1 );

/* Homepage headings kept in the theme settings --------------------------- */

/** Section block => class of the text => its setting, and for a button its address setting. */
function tpm9_page_settings() {
    $map = array();
    foreach ( array( 'tours', 'comparison', 'why', 'faq', 'reviews', 'blog' ) as $section ) {
        $map[ 'tpm/home-' . $section ] = array(
            'tp-kicker'                => array( 'mde_' . $section . '_kicker' ),
            'tp-section-head__title'   => array( 'mde_' . $section . '_title' ),
            'tp-section-head__intro'   => array( 'mde_' . $section . '_intro' ),
        );
    }
    $map['tour-list'] = array( array( 'mde_catalog_glance_title' ) ); // Not a block: only on tour lists.
    $map['tpm/home-final'] = array(
        'tp-final__title' => array( 'mde_final_title' ),
        'tp-final__text'  => array( 'mde_final_text' ),
        'tp-btn--primary' => array( 'mde_final_label', 'mde_final_url' ),
        'tp-btn--light'   => array( 'mde_final_secondary_label', 'mde_final_secondary_url' ),
    );
    return $map;
}

add_filter( 'render_block', static function ( $html, $block ) {
    $parts = ( tpm9_canvas_page() || tpm9_canvas_previewing() ) && current_user_can( 'edit_theme_options' ) ? tpm9_page_settings()[ $block['blockName'] ] ?? array() : array();
    if ( ! $parts ) {
        return $html;
    }
    $tag = new WP_HTML_Tag_Processor( $html );
    while ( $parts && $tag->next_tag() ) {
        foreach ( $parts as $class => $settings ) {
            if ( $tag->has_class( $class ) ) {
                $tag->set_attribute( 'data-tpm9-setting', $settings[0] );
                if ( isset( $settings[1] ) ) {
                    $tag->set_attribute( 'data-tpm9-link', $settings[1] );
                }
                unset( $parts[ $class ] );
                break;
            }
        }
    }
    return $tag->get_updated_html();
}, 10, 2 );

/* Canvas settings and saving --------------------------------------------- */

/** What the canvas script needs to know about this page. */
function tpm9_page_config( $post ) {
    $blocks = parse_blocks( $post->post_content );
    $header = tpm9_find_block_attributes( $blocks, 'tpm/page-header' );
    $hero   = tpm9_find_block_attributes( $blocks, 'tpm/hero' );
    $upload = current_user_can( 'upload_files' );
    return array(
        'add'    => array_map( static function ( $section ) {
            return array_slice( $section, 0, 2 );
        }, tpm9_new_sections( $post ) ),
        'look'   => tpm9_look_config(),
        'raw'    => (object) tpm9_page_marked( $post )[1],
        'images' => $upload,
        'cover'  => $upload && null !== $header ? absint( $header['backgroundImage'] ?? 0 ) : null,
        'photos' => $upload && null !== $hero ? array_map( 'absint', $hero['ids'] ?? array() ) : null,
    );
}

/** Puts another photo in an image, cover or media-and-text block. */
function tpm9_page_set_image( $block, $id ) {
    $media = 'core/media-text' === $block['blockName'];
    $cover = 'core/cover' === $block['blockName'];
    $size  = $cover ? 'full' : ( $block['attrs'][ $media ? 'mediaSizeSlug' : 'sizeSlug' ] ?? 'full' );
    $src   = wp_get_attachment_image_url( $id, $size );
    $alt   = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
    $found = false;
    $to_file = 'media' === ( $block['attrs']['linkDestination'] ?? '' );
    $new   = tpm9_page_html( $block, static function ( $html ) use ( $id, $src, $alt, $to_file, &$found ) {
        $tag = new WP_HTML_Tag_Processor( $html );
        while ( ! $found && $tag->next_tag() ) {
            if ( 'A' === $tag->get_tag() && $to_file ) {
                $tag->set_attribute( 'href', wp_get_attachment_url( $id ) );
            } elseif ( 'IMG' === $tag->get_tag() ) {
                $found = true;
                $class = trim( preg_replace( '/\bwp-image-\d+\b/', '', (string) $tag->get_attribute( 'class' ) ) );
                $tag->set_attribute( 'src', $src );
                $tag->set_attribute( 'alt', $alt );
                $tag->set_attribute( 'class', trim( preg_replace( '/\s+/', ' ', $class ) . ' wp-image-' . $id ) );
                $tag->remove_attribute( 'srcset' );
                $tag->remove_attribute( 'sizes' );
            }
        }
        return $tag->get_updated_html();
    } );
    if ( ! $found ) {
        return $block;
    }
    $new['attrs'][ $media ? 'mediaId' : 'id' ] = $id;
    if ( $cover ) {
        $new['attrs']['url'] = $src;
        $new['attrs']['alt'] = $alt;
    }
    if ( isset( $new['attrs']['mediaLink'] ) ) {
        $new['attrs']['mediaLink'] = get_attachment_link( $id );
    }
    return $new;
}

/** On phones each cell of the comparison table names its column, so those names follow the headings. */
function tpm9_page_cell_labels( $html ) {
    if ( false === strpos( $html, 'data-label=' ) || ! preg_match( '~<thead\b.*?</thead>~is', $html, $head ) ) {
        return $html;
    }
    preg_match_all( '~<th\b[^>]*>(.*?)</th>~is', $head[0], $names );
    return preg_replace_callback( '~<tr\b.*?</tr>~is', static function ( $row ) use ( $names ) {
        $i = 0;
        return preg_replace_callback( '~<td\b[^>]*>~i', static function ( $cell ) use ( $names, &$i ) {
            $tag = new WP_HTML_Tag_Processor( $cell[0] );
            $tag->next_tag();
            $name = html_entity_decode( wp_strip_all_tags( $names[1][ ++$i ] ?? '' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
            if ( null !== $tag->get_attribute( 'data-label' ) && '' !== $name && $name !== $tag->get_attribute( 'data-label' ) ) {
                $tag->set_attribute( 'data-label', $name );
            }
            return $tag->get_updated_html();
        }, $row[0] );
    }, $html );
}

/**
 * Checks and applies the edited parts of a page.
 *
 * @return array{0:array,1:array,2:null,3:array}|WP_Error No meta, post fields, no tour style, theme settings.
 */
function tpm9_page_changes( $post, $data ) {
    $part = static function ( $key ) use ( $data ) {
        return isset( $data[ $key ] ) && is_array( $data[ $key ] ) ? array_filter( $data[ $key ], 'is_scalar' ) : array();
    };
    $texts    = $part( 'blocks' );
    $links    = $part( 'links' );
    $fields   = array();
    $settings = array();

    $known = array();
    foreach ( tpm9_page_settings() as $parts ) {
        foreach ( $parts as $names ) {
            $known[ $names[0] ] = 'text';
            if ( isset( $names[1] ) ) {
                $known[ $names[1] ] = 'link';
            }
        }
    }
    foreach ( $part( 'settings' ) as $key => $value ) {
        if ( 'text' === ( $known[ $key ] ?? '' ) ) {
            $settings[ $key ] = sanitize_text_field( $value );
            if ( '' === $settings[ $key ] && '_title' === substr( $key, -6 ) ) {
                return new WP_Error( 'tpm9_title', __( 'A section needs a title.', 'mde' ), array( 'status' => 400 ) );
            }
        }
    }
    foreach ( $links as $key => $url ) {
        $links[ $key ] = esc_url_raw( trim( (string) $url ) );
        if ( '' === $links[ $key ] ) {
            return new WP_Error( 'tpm9_link', __( 'That button address does not look right. Use a full address such as https://… or a path such as /contact/.', 'mde' ), array( 'status' => 400 ) );
        }
        if ( 'link' === ( $known[ $key ] ?? '' ) ) {
            $settings[ $key ] = $links[ $key ];
        }
    }
    if ( $settings && ! current_user_can( 'edit_theme_options' ) ) {
        return new WP_Error( 'tpm9_settings', __( 'Only an administrator can change this section.', 'mde' ), array( 'status' => 403 ) );
    }

    $images = array();
    $photos = null;
    $cover  = null;
    if ( current_user_can( 'upload_files' ) ) {
        $images = array_map( 'absint', $part( 'images' ) );
        $cover  = isset( $data['cover'] ) && is_scalar( $data['cover'] ) ? absint( $data['cover'] ) : null;
        if ( isset( $data['photos'] ) && is_array( $data['photos'] ) ) {
            $photos = array_values( array_filter( wp_parse_id_list( $data['photos'] ), 'wp_attachment_is_image' ) );
            if ( ! $photos ) {
                return new WP_Error( 'tpm9_photos', __( 'Keep at least one photo.', 'mde' ), array( 'status' => 400 ) );
            }
        }
        foreach ( array_filter( array_merge( $images, array( (int) $cover ) ) ) as $id ) {
            if ( ! wp_attachment_is_image( $id ) ) {
                return new WP_Error( 'tpm9_photos', __( 'That photo is no longer in the media library.', 'mde' ), array( 'status' => 400 ) );
            }
        }
    }

    $title = isset( $data['title'] ) && is_scalar( $data['title'] ) ? sanitize_text_field( $data['title'] ) : null;
    if ( '' === $title ) {
        return new WP_Error( 'tpm9_title', __( 'A page needs a title.', 'mde' ), array( 'status' => 400 ) );
    }

    // WordPress lets this user save any HTML, or cleans it, exactly as in the page editor.
    $clean = static function ( $html ) {
        return trim( current_user_can( 'unfiltered_html' ) ? (string) $html : wp_kses_post( (string) $html ) );
    };
    $blocks = parse_blocks( $post->post_content );
    $before = serialize_blocks( $blocks );
    $header = false;
    $hero   = false;
    $change = static function ( $n, $block, $prefix ) use ( $texts, $links, $images, $photos, $cover, $title, $clean, &$header, &$hero ) {
        if ( 'tpm/page-header' === $block['blockName'] && ! $header ) {
            $header = true;
            if ( null !== $title ) {
                $block['attrs']['text'] = esc_html( $title );
            }
            if ( null !== $cover ) {
                $block['attrs']['backgroundImage'] = $cover;
            }
        }
        if ( 'tpm/hero' === $block['blockName'] && ! $hero ) {
            $hero = true;
            if ( null !== $photos ) {
                $block['attrs']['ids'] = $photos;
            }
        }
        $id = $prefix . $n;
        if ( ! empty( $images[ $id ] ) ) {
            $block = tpm9_page_set_image( $block, $images[ $id ] );
        }
        if ( isset( $texts[ $id ] ) && tpm9_page_is_freeform( $block ) ) {
            return tpm9_page_html( $block, static function () use ( $texts, $id, $clean ) {
                return "\n\n" . $clean( $texts[ $id ] ) . "\n\n";
            } );
        }
        $edited = false;
        $block  = tpm9_page_texts( $n, $block, static function ( $key, $open, $inner ) use ( $texts, $links, $clean, $id, $prefix, $block, &$edited ) {
            $key = $prefix . $key;
            if ( 'core/button' === $block['blockName'] && isset( $links[ $id ] ) ) {
                $tag = new WP_HTML_Tag_Processor( $open );
                $tag->next_tag();
                $tag->set_attribute( 'href', $links[ $id ] );
                $open = $tag->get_updated_html();
            }
            if ( isset( $texts[ $key ] ) ) {
                $edited = true;
                $inner  = $clean( $texts[ $key ] );
            }
            return array( $open, $inner );
        } );
        return $edited && 'core/html' === $block['blockName'] ? tpm9_page_html( $block, 'tpm9_page_cell_labels' ) : $block;
    };
    $items    = isset( $data['items'] ) && is_array( $data['items'] ) ? $data['items'] : array();
    $sections = tpm9_page_sections( $blocks )['items'];
    $error    = null;
    $edit     = static function ( $blocks, $n, $prefix ) use ( &$edit, &$error, $change, $items, $sections ) {
        foreach ( $blocks as $i => $source ) {
            $block                = $change( $n, $source, $prefix );
            $block['innerBlocks'] = $edit( $source['innerBlocks'], $n + 1, $prefix );
            if ( isset( $items[ $prefix . $n ] ) ) {
                $put = tpm9_page_put_items( $block, $source, $n, $items[ $prefix . $n ], '' === $prefix ? $sections : array(), $edit );
                if ( is_wp_error( $put ) ) {
                    $error = $put;
                } else {
                    $block = $put;
                }
            }
            $blocks[ $i ] = $block;
            $n           += tpm9_section_size( $source );
        }
        return $blocks;
    };
    $new = isset( $data['sections'] ) && is_array( $data['sections'] ) && has_blocks( $post->post_content )
        ? tpm9_page_arrange( $post, $blocks, $data['sections'], $edit ) : $edit( $blocks, 0, '' );
    if ( $error || is_wp_error( $new ) ) {
        return $error ? $error : $new;
    }
    $after = serialize_blocks( $new );
    if ( $after !== $before ) {
        $fields['post_content'] = $after;
    }
    if ( null !== $title && ! $header ) {
        $fields['post_title'] = $title;
    }
    return array( array(), $fields, null, $settings );
}
