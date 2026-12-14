<?php

namespace Hostinger\AiAssistant\Mcp\Abilities\Tools\Elementor;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class MoveElement extends BaseElementorTool {
    use ElementTree;

    public function register(): void {
        $this->register_ability(
            'hostinger-ai/elementor-elements-move',
            array(
                'label'               => __( 'Move Elementor Element', 'hostinger-ai-assistant' ),
                'description'         => 'Move or reorder an Elementor widget or container (section): before/after another element, to the start or end of a container or the page, or to an index. Use when asked to move a section above or below another, reorder elements or move a widget into another container. Needs `post_id` from `hostinger-ai/elementor-pages-search`, and `element_id` plus `sibling_id` or `parent_id` from `hostinger-ai/elementor-pages-structure-get`.',
                'category'            => $this->category,
                'input_schema'        => array(
                    'type'       => 'object',
                    'properties' => array_merge(
                        $this->schema_post_id(),
                        array(
                            'element_id' => array(
                                'type'        => 'string',
                                'description' => 'The ID of the widget or container to move',
                            ),
                        ),
                        $this->schema_parent_and_position()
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
                        'destructiveHint' => false,
                        'idempotentHint'  => true,
                        'openWorldHint'   => false,
                    ),
                ),
            )
        );
    }

    public function execute( array $input ): array {
        $post_id    = (int) $input['post_id'];
        $element_id = (string) $input['element_id'];

        $placed = $this->edit_page(
            $post_id,
            function ( array &$elementor_data ) use ( $element_id, $input ): array {
                $detached = $this->detach_element( $elementor_data, $element_id );
                if ( $detached === null ) {
                    return $this->element_not_found( $element_id );
                }

                if ( $this->targets_own_subtree( $detached['element'], $input ) ) {
                    return $this->error( 'INVALID_DESTINATION', __( 'An element cannot be moved into itself or next to one of its own children.', 'hostinger-ai-assistant' ) );
                }

                return $this->place_element( $elementor_data, $detached['element'], $input );
            }
        );

        if ( isset( $placed['error_code'] ) ) {
            return $placed;
        }

        return array(
            'success'    => true,
            'post_id'    => $post_id,
            'element_id' => $element_id,
            'parent_id'  => $placed['parent_id'],
            'index'      => $placed['index'],
        );
    }

    private function targets_own_subtree( array $element, array $input ): bool {
        foreach ( array( 'parent_id', 'sibling_id' ) as $key ) {
            if ( ! empty( $input[ $key ] ) && $this->find_element_by_id( array( $element ), (string) $input[ $key ], array() ) !== null ) {
                return true;
            }
        }

        return false;
    }
}
