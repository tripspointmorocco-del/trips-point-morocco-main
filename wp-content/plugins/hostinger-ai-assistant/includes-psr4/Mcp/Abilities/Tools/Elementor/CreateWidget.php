<?php

namespace Hostinger\AiAssistant\Mcp\Abilities\Tools\Elementor;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class CreateWidget extends BaseElementorTool {
    use ElementTree;

    public function register(): void {
        $this->register_ability(
            'hostinger-ai/elementor-widgets-create',
            array(
                'label'               => __( 'Create Elementor Widget', 'hostinger-ai-assistant' ),
                'description'         => 'Add a widget (heading, text, button, image, ...) inside a container of an Elementor page, at the start or end, at an index, or before/after a sibling element. Use when asked to add a button, heading, text or image to a page. Needs `post_id` from `hostinger-ai/elementor-pages-search`, and `parent_id` or `sibling_id` from `hostinger-ai/elementor-pages-structure-get`.',
                'category'            => $this->category,
                'input_schema'        => array(
                    'type'       => 'object',
                    'properties' => array_merge(
                        $this->schema_post_id(),
                        array(
                            'widget_type' => array(
                                'type'        => 'string',
                                'description' => 'Elementor widget type, e.g. heading, text-editor, button, image, icon, divider, spacer',
                            ),
                            'settings'    => array(
                                'type'        => 'object',
                                'description' => 'Elementor widget settings. heading: title, header_size (h1-h6); text-editor: editor (HTML); button: text, link {"url": "/contact"}; image: image {"url", "id"}.',
                            ),
                        ),
                        $this->schema_parent_and_position()
                    ),
                    'required'   => array( 'post_id', 'widget_type' ),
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
        $post_id = (int) $input['post_id'];
        $widget  = array(
            'id'         => $this->gen_id(),
            'elType'     => 'widget',
            'widgetType' => (string) $input['widget_type'],
            'settings'   => (array) ( $input['settings'] ?? array() ),
            'elements'   => array(),
        );

        if ( $this->unresolved_element_types( array( $widget ) ) ) {
            return $this->error(
                'UNKNOWN_WIDGET_TYPE',
                /* translators: %s: Elementor widget type */
                sprintf( __( "Elementor has no '%s' widget on this site", 'hostinger-ai-assistant' ), $widget['widgetType'] )
            );
        }

        $placed = $this->edit_page(
            $post_id,
            fn( array &$elementor_data ) => $this->place_element( $elementor_data, $widget, $input )
        );

        if ( isset( $placed['error_code'] ) ) {
            return $placed;
        }

        return array(
            'success'     => true,
            'post_id'     => $post_id,
            'widget_id'   => $widget['id'],
            'widget_type' => $widget['widgetType'],
            'parent_id'   => $placed['parent_id'],
            'index'       => $placed['index'],
        );
    }
}
