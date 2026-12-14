<?php

namespace Hostinger\AiAssistant\Mcp\Abilities\Tools\Elementor;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class UpdateContainer extends ContainerTool {
    private const LAYOUT_FIELDS = array( 'layout', 'direction', 'content_width', 'align_items', 'justify_content', 'gap', 'row_gap', 'column_gap', 'columns', 'css_class' );

    private const FLEX_KEYS = array(
        'direction'       => 'flex_direction',
        'align_items'     => 'flex_align_items',
        'justify_content' => 'flex_justify_content',
    );

    public function register(): void {
        $this->register_ability(
            'hostinger-ai/elementor-containers-layout-update',
            array(
                'label'               => __( 'Update Elementor Container', 'hostinger-ai-assistant' ),
                'description'         => 'Update the layout of an Elementor container: layout, direction, content width, alignment, gaps between children and number of inner columns. Direction, alignment and gaps can target a `device`; direction and alignment apply to flex containers only. Use when asked to change how a section is laid out; for backgrounds, padding, margin and borders use `hostinger-ai/elementor-containers-styles-update`. Needs `post_id` from `hostinger-ai/elementor-pages-search` and `container_id` from `hostinger-ai/elementor-pages-structure-get`.',
                'category'            => $this->category,
                'input_schema'        => array(
                    'type'       => 'object',
                    'properties' => array_merge(
                        $this->schema_post_id(),
                        $this->schema_container_target(),
                        $this->schema_layout_settings(),
                        $this->schema_alignment_and_gaps(),
                        $this->schema_columns_manage(),
                        $this->schema_device()
                    ),
                    'required'   => array( 'post_id', 'container_id' ),
                ),
                'permission_callback' => function () {
                    return current_user_can( 'manage_options' );
                },
                'meta'                => array(
                    'show_in_rest' => true,
                    'mcp'          => array(
                        'public' => true,
                        'type'   => $this->type,
                    ),
                    'annotations'  => array(
                        'readOnlyHint'    => false,
                        'destructiveHint' => false,
                        'idempotentHint'  => true,
                        'openWorldHint'   => false,
                    ),
                ),
            )
        );
    }

    public function execute( array $input ): array {
        $post_id      = (int) $input['post_id'];
        $container_id = (string) $input['container_id'];
        $columns      = isset( $input['columns'] ) ? (int) $input['columns'] : null;
        $updated      = array_filter(
            array_intersect_key( $input, array_flip( self::LAYOUT_FIELDS ) ),
            static fn( $value ) => $value !== null && $value !== ''
        );

        if ( empty( $updated ) ) {
            return array(
                'success'    => false,
                'error_code' => 'NO_CHANGES',
                'message'    => __( 'No layout settings were provided to update', 'hostinger-ai-assistant' ),
            );
        }

        $error = $this->edit_element(
            $post_id,
            $container_id,
            'container',
            function ( &$container ) use ( $input, $columns ) {
                $layout_error = $this->apply_layout( $container['settings'], $input );
                if ( $layout_error !== null ) {
                    return $layout_error;
                }

                if ( $columns !== null && $columns >= 1 ) {
                    $this->set_column_count( $container, $columns, $input['preserve_children'] ?? true, $input['distribute_children'] ?? 'even' );
                }

                return null;
            }
        );

        if ( $error !== null ) {
            return $error;
        }

        return array(
            'success'      => true,
            'post_id'      => $post_id,
            'container_id' => $container_id,
            'device'       => $input['device'] ?? 'desktop',
            'updated'      => $updated,
        );
    }

    private function apply_layout( array &$settings, array $input ): ?array {
        $suffix = $this->device_suffix( $input );

        if ( ! empty( $input['layout'] ) ) {
            $settings['container_type'] = $input['layout'];
            unset( $settings['layout'] );
        }

        $is_grid = ( $settings['container_type'] ?? 'flex' ) === 'grid';

        if ( $is_grid && array_filter( array_intersect_key( $input, self::FLEX_KEYS ) ) ) {
            return array(
                'error_code' => 'NOT_A_FLEX_CONTAINER',
                'message'    => __( 'direction, align_items and justify_content apply to flex containers; set layout to flex to use them', 'hostinger-ai-assistant' ),
            );
        }

        foreach ( self::FLEX_KEYS as $field => $key ) {
            if ( ! empty( $input[ $field ] ) ) {
                $settings[ $key . $suffix ] = $input[ $field ];
            }
        }

        if ( ! empty( $input['content_width'] ) ) {
            $settings['content_width'] = $input['content_width'];
        }

        if ( isset( $input['gap'] ) || isset( $input['row_gap'] ) || isset( $input['column_gap'] ) ) {
            $gap_key     = ( $is_grid ? 'grid_gaps' : 'flex_gap' ) . $suffix;
            $current_gap = is_array( $settings[ $gap_key ] ?? null ) ? $settings[ $gap_key ] : array();

            if ( $this->keeps_a_non_px_gap( $current_gap, $input ) ) {
                return array(
                    'error_code' => 'GAP_UNIT_MISMATCH',
                    /* translators: %s: CSS unit of the stored gap */
                    'message'    => sprintf( __( 'The stored gap is in %s and new gaps are in px; pass both row_gap and column_gap, or gap', 'hostinger-ai-assistant' ), $current_gap['unit'] ),
                );
            }

            $settings[ $gap_key ] = $this->make_gap( $current_gap, $input );
        }

        if ( isset( $input['css_class'] ) ) {
            $settings['_css_classes'] = $input['css_class'];
        }

        return null;
    }

    /**
     * Elementor stores one unit for both gaps, so the side the input leaves alone can only be kept when it is in px.
     **/
    private function keeps_a_non_px_gap( array $current, array $input ): bool {
        if ( isset( $input['gap'] ) || ( $current['unit'] ?? 'px' ) === 'px' ) {
            return false;
        }

        if ( ! isset( $input['row_gap'] ) ) {
            return ( $current['row'] ?? '' ) !== '';
        }

        if ( ! isset( $input['column_gap'] ) ) {
            return ( $current['column'] ?? '' ) !== '';
        }

        return false;
    }

    private function make_gap( array $current, array $input ): array {
        $row    = (string) ( $input['row_gap'] ?? $input['gap'] ?? $current['row'] ?? '' );
        $column = (string) ( $input['column_gap'] ?? $input['gap'] ?? $current['column'] ?? '' );
        $gap    = array(
            'column'   => $column,
            'row'      => $row,
            'isLinked' => $row === $column,
            'unit'     => 'px',
        );

        if ( $row === $column ) {
            $gap['size'] = (float) $row;
        }

        return $gap;
    }

    private function set_column_count( array &$container, int $columns, bool $preserve_children, string $distribute_children ): void {
        if ( ! isset( $container['elements'] ) || ! is_array( $container['elements'] ) ) {
            $container['elements'] = array();
        }

        $current = count( $container['elements'] );

        while ( $current < $columns ) {
            $container['elements'][] = $this->make_inner_column();
            ++$current;
        }

        if ( $current <= $columns ) {
            return;
        }

        $removed = array_splice( $container['elements'], $columns );
        if ( ! $preserve_children ) {
            return;
        }

        $children = array_merge( ...array_map( static fn( $column ) => $column['elements'] ?? array(), $removed ) );

        foreach ( $children as $position => $child ) {
            $target_index = match ( $distribute_children ) {
                'first' => 0,
                'last' => $columns - 1,
                default => $position % $columns,
            };

            $container['elements'][ $target_index ]['elements'][] = $child;
        }
    }
}
