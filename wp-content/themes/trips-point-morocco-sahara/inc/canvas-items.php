<?php
/**
 * Items inside a page section in the canvas: one more question, column, card, list line or button.
 *
 * An item is a block among others of its kind. The canvas sends the new order of the items in a
 * block: { n } kept, { copy, id } added as an empty copy of item n. One that is not in the list is removed.
 *
 * @package TripsPoint
 */

defined( 'ABSPATH' ) || exit;

/**
 * The items directly inside a block.
 *
 * @param int   $n    The block's number on the page.
 * @param int[] $skip Numbers of the page's sections, which have their own panel.
 * @return array<int,int> Place among the inner blocks => number on the page.
 */
function tpm9_page_items( $block, $n, $skip = array() ) {
    $kinds = array();
    $next  = $n + 1;
    foreach ( $block['innerBlocks'] as $i => $child ) {
        $name  = $child['blockName'];
        $class = strtok( (string) ( $child['attrs']['className'] ?? '' ), ' ' );
        if ( 'core/group' === $name && $class ) {
            $kinds[ $class ][ $i ] = $next;
        } elseif ( in_array( $name, array( 'core/details', 'core/column', 'core/list-item', 'core/button' ), true ) ) {
            $kinds[ $name ][ $i ] = $next;
        }
        $next += tpm9_section_size( $child );
    }
    foreach ( $kinds as $kind => $items ) {
        $named = 0 === strpos( $kind, 'core/' ) || preg_match( '/__(item|card|feature|row)$/', $kind );
        // They must follow each other, and groups must look alike unless their name says what they are.
        if ( ( $named || count( $items ) > 1 ) && array_key_last( $items ) - array_key_first( $items ) + 1 === count( $items ) && ! array_intersect( $items, $skip ) ) {
            return $items;
        }
    }
    return array();
}

/** Marks an item in the page's HTML with "block:item", for the canvas script. */
function tpm9_page_mark_item( $block, $key ) {
    $first = true;
    return tpm9_page_html( $block, static function ( $html ) use ( $key, &$first ) {
        $tag = new WP_HTML_Tag_Processor( $html );
        if ( $first && $tag->next_tag() ) {
            $first = false;
            $tag->set_attribute( 'data-tpm9-item', $key );
        }
        return $tag->get_updated_html();
    } );
}

/**
 * Puts the items of a block in the wanted order.
 *
 * @param array    $block  The block with its edits.
 * @param array    $source The block as saved.
 * @param callable $edit   Applies the edits: ( blocks, first number, key prefix ) => blocks.
 * @return array|WP_Error
 */
function tpm9_page_put_items( $block, $source, $n, $wanted, $skip, $edit ) {
    $error = new WP_Error( 'tpm9_items', __( 'These items do not match the saved page. Reload the page and try again.', 'mde' ), array( 'status' => 400 ) );
    $items = tpm9_page_items( $source, $n, $skip );
    $place = array_flip( $items );
    $used  = array();
    $out   = array();
    if ( ! $items || ! is_array( $wanted ) ) {
        return $error;
    }
    foreach ( $wanted as $entry ) {
        $from = is_array( $entry ) ? $entry['n'] ?? $entry['copy'] ?? null : null;
        if ( ! is_int( $from ) || ! isset( $place[ $from ] ) ) {
            return $error;
        }
        if ( isset( $entry['n'] ) ) {
            if ( isset( $used[ $from ] ) ) {
                return $error;
            }
            $used[ $from ] = true;
            $out[]         = $block['innerBlocks'][ $place[ $from ] ];
            continue;
        }
        if ( ! is_string( $entry['id'] ?? null ) || ! preg_match( '/^i\d{1,4}$/', $entry['id'] ) ) {
            return $error;
        }
        $copy = tpm9_section_without_ids( $edit( array( $source['innerBlocks'][ $place[ $from ] ] ), $from, $entry['id'] . '_' ) )[0];
        // Nothing written in it: not added.
        if ( '' !== trim( str_replace( "\xc2\xa0", ' ', html_entity_decode( wp_strip_all_tags( serialize_block( $copy ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ) ) {
            $out[] = tpm9_section_prune( $copy );
        }
    }
    if ( ! $out ) {
        return new WP_Error( 'tpm9_items', __( 'Keep at least one item in the section.', 'mde' ), array( 'status' => 400 ) );
    }

    // Story rows have their photo left and right in turn.
    $flip = 'tp-ourstory__row--flip';
    $odd  = false !== strpos( $source['innerBlocks'][ array_key_first( $items ) ]['attrs']['className'] ?? '', $flip ) ? 0 : 1;
    foreach ( $out as $i => $item ) {
        $class = $item['attrs']['className'] ?? '';
        if ( 0 !== strpos( $class, 'tp-ourstory__row' ) || ( $i % 2 === $odd ) === ( false !== strpos( $class, $flip ) ) ) {
            continue;
        }
        $new                              = $i % 2 === $odd ? $class . ' ' . $flip : trim( str_replace( $flip, '', $class ) );
        $out[ $i ]                        = tpm9_page_html( $item, static function ( $html ) use ( $class, $new ) {
            return str_replace( 'wp-block-group ' . $class . '"', 'wp-block-group ' . $new . '"', $html );
        } );
        $out[ $i ]['attrs']['className'] = $new;
    }

    // The HTML around the items stays; what stood between the first two goes between all of them.
    $first  = array_key_first( $items );
    $last   = array_key_last( $items );
    $slot   = -1;
    $before = array();
    $after  = array();
    $gap    = array();
    foreach ( $block['innerContent'] as $piece ) {
        $slot += null === $piece ? 1 : 0;
        if ( $slot < $first ) {
            $before[] = $piece;
        } elseif ( $slot > $last || ( $slot === $last && null !== $piece ) ) {
            $after[] = $piece;
        } elseif ( $slot === $first && null !== $piece ) {
            $gap[] = $piece;
        }
    }
    $middle = array();
    foreach ( $out as $i => $item ) {
        array_push( $middle, ...( $i ? $gap : array() ), ...array( null ) );
    }
    $block['innerContent'] = array_merge( $before, $middle, $after );
    $block['innerHTML']    = implode( '', array_filter( $block['innerContent'], 'is_string' ) );
    $block['innerBlocks']  = array_merge( array_slice( $block['innerBlocks'], 0, $first ), $out, array_slice( $block['innerBlocks'], $last + 1 ) );
    return $block;
}
