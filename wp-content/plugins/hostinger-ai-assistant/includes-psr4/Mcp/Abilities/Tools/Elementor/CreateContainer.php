<?php

namespace Hostinger\AiAssistant\Mcp\Abilities\Tools\Elementor;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class CreateContainer extends ContainerTool {
    public function register(): void {
        $this->register_ability(
            'hostinger-ai/elementor-containers-create',
            array(
                'label'               => __( 'Create Elementor Container', 'hostinger-ai-assistant' ),
                'description'         => 'Create an Elementor container (section) at the root of a page or inside a parent container, optionally with inner columns. Use when asked to add a new section or column layout. Needs `post_id` from `hostinger-ai/elementor-pages-search`, and `parent_id` from `hostinger-ai/elementor-pages-structure-get` when nesting.',
                'category'            => $this->category,
                'input_schema'        => array(
                    'type'       => 'object',
                    'properties' => array_merge(
                        $this->schema_post_id(),
                        $this->schema_parent_and_position(),
                        $this->schema_layout_settings(),
                        $this->schema_columns_simple()
                    ),
                    'required'   => array( 'post_id' ),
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
                        'idempotentHint'  => false,
                        'openWorldHint'   => false,
                    ),
                ),
            )
        );
    }

    public function execute( array $input ): array {
        $columns       = isset( $input['columns'] ) ? max( 1, (int) $input['columns'] ) : 1;
        $new_container = $this->make_container(
            $input['layout'] ?? 'flex',
            $input['direction'] ?? 'row',
            $input['content_width'] ?? 'boxed',
            $input['css_class'] ?? '',
            $columns
        );

        $placed = $this->edit_page(
            (int) $input['post_id'],
            fn( array &$elementor_data ) => $this->place_element( $elementor_data, $new_container, $input )
        );

        if ( isset( $placed['error_code'] ) ) {
            return $placed;
        }

        return array(
            'success'         => true,
            'post_id'         => (int) $input['post_id'],
            'parent_id'       => $placed['parent_id'],
            'position'        => $placed['position'],
            'insert_index'    => $placed['index'],
            'container_id'    => $new_container['id'],
            'created_columns' => $columns,
        );
    }
}
