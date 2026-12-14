<?php

namespace Hostinger\AiAssistant\Mcp\Abilities\Tools\Elementor;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class DeleteElement extends BaseElementorTool {
    use ElementTree;

    public function register(): void {
        $this->register_ability(
            'hostinger-ai/elementor-elements-delete',
            array(
                'label'               => __( 'Delete Elementor Element', 'hostinger-ai-assistant' ),
                'description'         => 'Remove any Elementor element: a widget such as a button or heading, or a container (section) with its contents, optionally moving its children to the parent (`preserve_children`). If it holds a complex subtree the call returns requires_confirmation; repeat it with `confirm` set to true. Use when asked to delete or remove something from a page. Needs `post_id` from `hostinger-ai/elementor-pages-search` and `element_id` from `hostinger-ai/elementor-pages-structure-get`.',
                'category'            => $this->category,
                'input_schema'        => array(
                    'type'       => 'object',
                    'properties' => array_merge(
                        $this->schema_post_id(),
                        array(
                            'element_id'        => array(
                                'type'        => 'string',
                                'description' => 'The ID of the widget or container to delete',
                            ),
                            'preserve_children' => array(
                                'type'        => 'boolean',
                                'description' => 'If true, move the element\'s children into the parent at the same position instead of deleting them.',
                                'default'     => false,
                            ),
                            'confirm'           => array(
                                'type'        => 'boolean',
                                'description' => 'Confirm deletion when the subtree is complex (many descendants) and children will be removed.',
                                'default'     => false,
                            ),
                        )
                    ),
                    'required'   => array( 'post_id', 'element_id' ),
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
                        'destructiveHint' => true,
                        'idempotentHint'  => true,
                        'openWorldHint'   => false,
                    ),
                ),
            )
        );
    }

    public function execute( array $input ): array {
        $post_id           = (int) ( $input['post_id'] ?? 0 );
        $element_id        = (string) ( $input['element_id'] ?? '' );
        $preserve_children = (bool) ( $input['preserve_children'] ?? false );
        $confirm           = (bool) ( $input['confirm'] ?? false );

        $result = $this->edit_page(
            $post_id,
            function ( array &$elementor_data ) use ( $element_id, $preserve_children, $confirm ): array {
                $detached = $this->detach_element( $elementor_data, $element_id );
                if ( $detached === null ) {
                    return $this->element_not_found( $element_id );
                }

                $summary = $this->compute_subtree_summary( $detached['element'] );

                if ( ! $preserve_children && ! $confirm && $this->is_complex_subtree( $summary ) ) {
                    return array(
                        'success'               => false,
                        'error_code'            => 'CONFIRMATION_REQUIRED',
                        'message'               => __( 'This deletion will remove a complex subtree. Set confirm=true to proceed or enable preserve_children to keep children.', 'hostinger-ai-assistant' ),
                        'element_id'            => $element_id,
                        'requires_confirmation' => true,
                        'summary'               => $summary,
                    );
                }

                $error = $preserve_children ? $this->restore_children( $elementor_data, $detached ) : null;

                return $error ?? array( 'summary' => $summary );
            }
        );

        if ( isset( $result['error_code'] ) ) {
            return $result;
        }

        return array(
            'success'    => true,
            'post_id'    => $post_id,
            'element_id' => $element_id,
            'deleted'    => true,
            'preserved'  => $preserve_children,
            'summary'    => $result['summary'],
        );
    }

    /**
     * Puts the deleted element's children where it was, under the same rules as a move.
     **/
    private function restore_children( array &$elementor_data, array $detached ): ?array {
        foreach ( array_values( $detached['element']['elements'] ?? array() ) as $offset => $child ) {
            $placed = $this->place_element(
                $elementor_data,
                $child,
                array(
                    'parent_id' => $detached['parent_id'],
                    'position'  => 'index',
                    'index'     => $detached['index'] + $offset,
                )
            );

            if ( ( $placed['error_code'] ?? '' ) === 'PARENT_REQUIRED' ) {
                return $this->error( 'PARENT_REQUIRED', __( 'Its children include widgets, which can\'t sit on the page root: delete without preserve_children, or move the widgets into another container first.', 'hostinger-ai-assistant' ) );
            }

            if ( isset( $placed['error_code'] ) ) {
                return $placed;
            }
        }

        return null;
    }

    private function compute_subtree_summary( array $element ): array {
        $summary = array(
            'total_nodes' => 0,
            'containers'  => 0,
            'widgets'     => 0,
            'max_depth'   => 0,
        );

        $this->walk_subtree( $element, 0, $summary );

        return $summary;
    }

    private function walk_subtree( array $node, int $depth, array &$summary ): void {
        ++$summary['total_nodes'];
        $summary['max_depth'] = max( $summary['max_depth'], $depth );

        $type = $node['elType'] ?? '';
        if ( $type === 'container' ) {
            ++$summary['containers'];
        } elseif ( isset( $node['widgetType'] ) ) {
            ++$summary['widgets'];
        }

        if ( isset( $node['elements'] ) && is_array( $node['elements'] ) ) {
            foreach ( $node['elements'] as $child ) {
                $this->walk_subtree( $child, $depth + 1, $summary );
            }
        }
    }

    private function is_complex_subtree( array $summary ): bool {
        return $summary['total_nodes'] >= 6 || $summary['widgets'] >= 3 || $summary['max_depth'] >= 3;
    }
}
