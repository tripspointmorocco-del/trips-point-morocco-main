<?php

namespace Hostinger\AiAssistant\Mcp\Abilities\Tools\Elementor;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class AssignGlobalColor extends BaseElementorTool {
    public function register(): void {
        $this->register_ability(
            'hostinger-ai/elementor-global-colors-assign',
            array(
                'label'               => __( 'Assign Elementor Global Color', 'hostinger-ai-assistant' ),
                'description'         => 'Assign a global color from the active Elementor kit to a widget color property, such as title_color (heading color), text_color (paragraph color), background_color, button_background_color, button_text_color, border_color or hover_color. This creates a dynamic link: when the global color changes in the kit, every widget using it updates. Use when a widget should use a brand color. Needs `post_id` from `hostinger-ai/elementor-pages-search`, `widget_id` from `hostinger-ai/elementor-pages-structure-get` and `global_color_id` from `hostinger-ai/elementor-kits-active-get`.',
                'category'            => $this->category,
                'input_schema'        => array(
                    'type'       => 'object',
                    'properties' => array(
                        'post_id'         => array(
                            'type'        => 'integer',
                            'description' => 'The ID of the post/page containing the widget',
                        ),
                        'widget_id'       => array(
                            'type'        => 'string',
                            'description' => 'The unique ID of the widget to update',
                        ),
                        'property'        => array(
                            'type'        => 'string',
                            'description' => 'The color property to assign. Common properties: title_color (for headings), text_color (for text), background_color, button_background_color, button_text_color, border_color, hover_color, icon_color',
                            'enum'        => array(
                                'title_color',
                                'text_color',
                                'background_color',
                                'button_background_color',
                                'button_text_color',
                                'border_color',
                                'hover_color',
                                'icon_color',
                                'description_color',
                                'heading_color',
                            ),
                        ),
                        'global_color_id' => array(
                            'type'        => 'string',
                            'description' => 'The global color ID from the active kit, as returned by `hostinger-ai/elementor-kits-active-get`. Common system colors: primary, secondary, text, accent. Custom colors have unique IDs like "09cc561".',
                        ),
                    ),
                    'required'   => array( 'post_id', 'widget_id', 'property', 'global_color_id' ),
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
        $post_id         = $input['post_id'];
        $widget_id       = $input['widget_id'];
        $property        = $input['property'];
        $global_color_id = $input['global_color_id'];

        $kit_result = $this->get_active_kit_colors();
        if ( isset( $kit_result['error_code'] ) ) {
            return $kit_result;
        }

        $system_colors = $kit_result['colors']['system'] ?? array();
        $custom_colors = $kit_result['colors']['custom'] ?? array();
        $colors        = array_merge( $system_colors, $custom_colors );
        $color_ids     = array_column( $colors, 'id' );
        $color_exists  = in_array( $global_color_id, $color_ids, true );

        if ( ! $color_exists ) {
            return array(
                'success'    => false,
                'error_code' => 'COLOR_NOT_FOUND',
                /* translators: %s: global color id  */
                'message'    => sprintf( __( "Global color with ID '%s' not found in active kit", 'hostinger-ai-assistant' ), $global_color_id ),
            );
        }

        $previous_value = null;

        $error = $this->edit_element(
            (int) $post_id,
            $widget_id,
            '',
            function ( &$widget ) use ( $property, $global_color_id, &$previous_value ) {
                $this->apply_global_color_to_widget( $widget, $property, $global_color_id, $previous_value );
            }
        );

        if ( $error !== null ) {
            return $error;
        }

        return array(
            'success'         => true,
            'widget_id'       => $widget_id,
            'property'        => $property,
            'global_color_id' => $global_color_id,
            'previous_value'  => $previous_value,
        );
    }

    private function apply_global_color_to_widget( array &$widget, string $property, string $global_color_id, &$previous_value ): void {
        $previous_value = $widget['settings'][ $property ] ?? null;

        $global_settings                   = $widget['settings']['__globals__'] ?? array();
        $global_settings[ $property ]      = "globals/colors?id={$global_color_id}";
        $widget['settings']['__globals__'] = $global_settings;

        unset( $widget['settings'][ $property ] );
    }

    private function get_active_kit_colors(): array {
        $active_kit_id = get_option( 'elementor_active_kit' );

        if ( ! $active_kit_id ) {
            return array(
                'success'    => false,
                'error_code' => 'NO_ACTIVE_KIT',
                'message'    => __( 'No active Elementor kit found', 'hostinger-ai-assistant' ),
            );
        }

        $kit_settings = $this->get_kit_settings( (int) $active_kit_id );

        return array( 'colors' => $this->extract_kit_colors( $kit_settings ) );
    }
}
