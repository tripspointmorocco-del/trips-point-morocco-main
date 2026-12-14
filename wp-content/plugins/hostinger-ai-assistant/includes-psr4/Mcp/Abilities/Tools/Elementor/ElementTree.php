<?php

namespace Hostinger\AiAssistant\Mcp\Abilities\Tools\Elementor;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

/**
 * Adding, moving and removing elements in an Elementor page tree, for tools extending BaseElementorTool.
 **/
trait ElementTree {
    protected function schema_parent_and_position(): array {
        return array(
            'parent_id'  => array(
                'type'        => 'string',
                'description' => 'Container to place it in. Omit with before/after to use the sibling\'s container. Omitted with start/end/index it means the page root, which only takes containers.',
            ),
            'position'   => array(
                'type'        => 'string',
                'enum'        => array( 'start', 'end', 'before', 'after', 'index' ),
                'default'     => 'end',
                'description' => 'Where among the container\'s children: start/end, before/after sibling_id, or at index.',
            ),
            'sibling_id' => array(
                'type'        => 'string',
                'description' => 'Required when position is before/after. The sibling element ID.',
            ),
            'index'      => array(
                'type'        => 'integer',
                'minimum'     => 0,
                'description' => 'Zero-based index to insert at when position is index.',
            ),
        );
    }

    protected function gen_id(): string {
        $id = substr( str_replace( array( '/', '+', '=' ), '', base64_encode( random_bytes( 6 ) ) ), 0, 8 );
        return strtolower( $id );
    }

    /**
     * Inserts $element into the container $target['parent_id'], or the page root without one. With position
     * before/after and no parent_id, it goes next to $target['sibling_id'] in whatever container holds it.
     * Returns the parent_id, position and index it landed at, or the error.
     **/
    protected function place_element( array &$elementor_data, array $element, array $target ): array {
        $parent_id  = (string) ( $target['parent_id'] ?? '' );
        $position   = (string) ( $target['position'] ?? 'end' );
        $sibling_id = (string) ( $target['sibling_id'] ?? '' );
        $index      = isset( $target['index'] ) ? (int) $target['index'] : null;
        $relative   = in_array( $position, array( 'before', 'after' ), true );

        if ( $relative && $sibling_id === '' ) {
            return $this->error( 'SIBLING_ID_REQUIRED', __( 'Position before/after needs sibling_id.', 'hostinger-ai-assistant' ) );
        }

        if ( $position === 'index' && $index === null ) {
            return $this->error( 'INDEX_REQUIRED', __( 'Position index needs index.', 'hostinger-ai-assistant' ) );
        }

        if ( $relative && $parent_id === '' ) {
            $sibling = $this->find_element_by_id( $elementor_data, $sibling_id, array() );
            if ( $sibling === null ) {
                /* translators: %s: element id */
                return $this->error( 'SIBLING_NOT_FOUND', sprintf( __( "Sibling element with ID '%s' not found", 'hostinger-ai-assistant' ), $sibling_id ) );
            }

            $parent_id = (string) ( $sibling['parent_id'] ?? '' );
        }

        $is_container = ( $element['elType'] ?? '' ) === 'container';
        if ( $parent_id === '' && ! $is_container ) {
            return $this->error( 'PARENT_REQUIRED', __( 'Widgets must go inside a container: pass parent_id, or a sibling_id with position before/after.', 'hostinger-ai-assistant' ) );
        }

        if ( $is_container ) {
            $element['isInner'] = $parent_id !== '';
        }

        $insert_index = null;
        $insert       = function ( array &$elements ) use ( $element, $position, $sibling_id, $index, $parent_id, &$insert_index ): ?array {
            $insert_index = $this->resolve_insert_index( $elements, $position, $sibling_id, $index );
            if ( $insert_index === null ) {
                return $this->error(
                    'SIBLING_NOT_IN_PARENT',
                    /* translators: %1$s: sibling element id, %2$s: container id */
                    sprintf( __( "Element '%1\$s' is not directly inside '%2\$s'; omit parent_id to use the sibling's container.", 'hostinger-ai-assistant' ), $sibling_id, $parent_id === '' ? 'the page root' : $parent_id )
                );
            }

            array_splice( $elements, $insert_index, 0, array( $element ) );

            return null;
        };

        $error = $parent_id === ''
            ? $insert( $elementor_data )
            : $this->update_element_in_tree(
                $elementor_data,
                $parent_id,
                'container',
                function ( &$parent_element ) use ( $insert ) {
                    if ( ! isset( $parent_element['elements'] ) || ! is_array( $parent_element['elements'] ) ) {
                        $parent_element['elements'] = array();
                    }

                    return $insert( $parent_element['elements'] );
                }
            );

        if ( $error !== null ) {
            return $error;
        }

        return array(
            'parent_id' => $parent_id === '' ? null : $parent_id,
            'position'  => $position,
            'index'     => $insert_index,
        );
    }

    /**
     * Takes the element out of the tree. Returns it with the parent_id ('' for the page root) and index
     * it was at, or null when it isn't there.
     **/
    protected function detach_element( array &$elements, string $element_id, string $parent_id = '' ): ?array {
        foreach ( $elements as $index => $element ) {
            if ( ( $element['id'] ?? null ) === $element_id ) {
                array_splice( $elements, $index, 1 );

                return array(
                    'element'   => $element,
                    'parent_id' => $parent_id,
                    'index'     => $index,
                );
            }

            if ( isset( $element['elements'] ) && is_array( $element['elements'] ) ) {
                $detached = $this->detach_element( $elements[ $index ]['elements'], $element_id, (string) ( $element['id'] ?? '' ) );
                if ( $detached !== null ) {
                    return $detached;
                }
            }
        }

        return null;
    }

    protected function element_not_found( string $element_id ): array {
        /* translators: %s: element id */
        return $this->error( 'ELEMENT_NOT_FOUND', sprintf( __( "Element with ID '%s' not found", 'hostinger-ai-assistant' ), $element_id ) );
    }

    private function resolve_insert_index( array $items, string $position, string $sibling_id, ?int $index ): ?int {
        if ( $position === 'start' ) {
            return 0;
        }

        if ( $position === 'index' ) {
            return max( 0, min( (int) $index, count( $items ) ) );
        }

        if ( ! in_array( $position, array( 'before', 'after' ), true ) ) {
            return count( $items );
        }

        $sibling_index = array_search( $sibling_id, array_column( $items, 'id' ), true );
        if ( $sibling_index === false ) {
            return null;
        }

        return $position === 'before' ? $sibling_index : $sibling_index + 1;
    }
}
