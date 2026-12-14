<?php

namespace Hostinger\AiAssistant\Mcp\Abilities\Tools\Elementor;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class UpdateWidgetStyles extends BaseElementorTool {
    private const TYPOGRAPHY_SIZES = array( 'font_size', 'line_height', 'letter_spacing' );

    private const TYPOGRAPHY_KEYWORDS = array( 'font_family', 'font_weight', 'text_transform', 'font_style', 'text_decoration' );

    public function register(): void {
        $this->register_ability(
            'hostinger-ai/elementor-widgets-styles-update',
            array(
                'label'               => __( 'Update Elementor Widget Styles', 'hostinger-ai-assistant' ),
                'description'         => 'Update the visual styles of an Elementor widget: colors, typography, spacing (padding/margin), borders and alignment. Font sizes, line height, letter spacing, spacing, borders and alignment can target a `device`. Pass only the styles to change. Colors are CSS values such as "#FF0000" or "rgb(255,0,0)"; side values (top, right, bottom, left) are strings such as "10"; font_weight is "100" to "900", "normal" or "bold"; set `reset` to true to remove padding or margin. Use when asked to restyle a single widget; to link a widget to a brand color use `hostinger-ai/elementor-global-colors-assign`. Needs `post_id` from `hostinger-ai/elementor-pages-search` and `widget_id` from `hostinger-ai/elementor-pages-structure-get`.',
                'category'            => $this->category,
                'input_schema'        => array(
                    'type'       => 'object',
                    'properties' => array(
                        'post_id'   => array( 'type' => 'integer' ),
                        'widget_id' => array( 'type' => 'string' ),
                        'styles'    => array(
                            'type'       => 'object',
                            'properties' => array(
                                'colors'     => array(
                                    'type'       => 'object',
                                    'properties' => $this->schema_strings( array( 'text_color', 'title_color', 'background_color', 'border_color', 'button_text_color', 'button_background_color', 'hover_color', 'icon_color' ) ),
                                ),
                                'typography' => array(
                                    'type'       => 'object',
                                    'properties' => array(
                                        'font_family'     => array( 'type' => 'string' ),
                                        'font_size'       => $this->schema_size( array( 'px', 'em', 'rem', '%', 'vw' ) ),
                                        'font_weight'     => array( 'type' => 'string' ),
                                        'line_height'     => $this->schema_size( array( 'px', 'em', 'rem', '' ) ),
                                        'letter_spacing'  => $this->schema_size( array( 'px', 'em' ) ),
                                        'text_transform'  => $this->schema_enum( array( 'none', 'uppercase', 'lowercase', 'capitalize' ) ),
                                        'font_style'      => $this->schema_enum( array( 'normal', 'italic', 'oblique' ) ),
                                        'text_decoration' => $this->schema_enum( array( 'none', 'underline', 'overline', 'line-through' ) ),
                                    ),
                                ),
                                'padding'    => $this->schema_spacing( array( 'px', 'em', 'rem', '%', 'vw', 'vh' ) ),
                                'margin'     => $this->schema_spacing( array( 'px', 'em', 'rem', '%', 'vw', 'vh' ) ),
                                'border'     => array(
                                    'type'       => 'object',
                                    'properties' => array(
                                        'type'   => $this->schema_enum( array( 'none', 'solid', 'double', 'dotted', 'dashed', 'groove' ) ),
                                        'width'  => $this->schema_string_sides( array( 'px', 'em', 'rem' ) ),
                                        'color'  => array( 'type' => 'string' ),
                                        'radius' => $this->schema_string_sides( array( 'px', 'em', 'rem', '%' ) ),
                                    ),
                                ),
                                'alignment'  => array(
                                    'type'       => 'object',
                                    'properties' => array(
                                        'align'      => $this->schema_enum( array( 'left', 'center', 'right', 'justify' ) ),
                                        'text_align' => $this->schema_enum( array( 'left', 'center', 'right', 'justify' ) ),
                                    ),
                                ),
                            ),
                        ),
                    ) + $this->schema_device(),
                    'required'   => array( 'post_id', 'widget_id', 'styles' ),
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
        $post_id   = $input['post_id'];
        $widget_id = $input['widget_id'];
        $styles    = $input['styles'] ?? array();

        if ( empty( $styles ) ) {
            return array(
                'success'    => false,
                'error_code' => 'NO_STYLES_PROVIDED',
                'message'    => 'No style properties provided to update',
            );
        }

        $suffix          = $this->device_suffix( $input );
        $updated_styles  = array();
        $previous_values = array();

        $error = $this->edit_element(
            (int) $post_id,
            $widget_id,
            'widget',
            function ( &$widget ) use ( $styles, $suffix, &$updated_styles, &$previous_values ) {
                $this->set_color_styles( $widget, $styles, $updated_styles, $previous_values );
                $this->set_typography_styles( $widget, $styles, $suffix, $updated_styles, $previous_values );
                $this->set_spacing_style( $widget, $styles, 'padding', $suffix, $updated_styles, $previous_values );
                $this->set_spacing_style( $widget, $styles, 'margin', $suffix, $updated_styles, $previous_values );
                $this->set_border_style( $widget, $styles, $suffix, $updated_styles, $previous_values );
                $this->set_alignment_style( $widget, $styles, $suffix, $updated_styles, $previous_values );

                if ( empty( $updated_styles ) ) {
                    return array(
                        'error_code' => 'NO_CHANGES',
                        'message'    => __( 'None of the given styles could be applied; check the style names and value formats', 'hostinger-ai-assistant' ),
                    );
                }

                return null;
            }
        );

        if ( $error !== null ) {
            return $error;
        }

        return array(
            'success'         => true,
            'widget_id'       => $widget_id,
            'post_id'         => $post_id,
            'device'          => $input['device'] ?? 'desktop',
            'updated_styles'  => $updated_styles,
            'previous_values' => $previous_values,
        );
    }

    private function set_color_styles( array &$widget, array $styles, array &$updated_styles, array &$previous_values ): void {
        if ( isset( $styles['colors'] ) && is_array( $styles['colors'] ) ) {
            foreach ( $styles['colors'] as $color_prop => $color_value ) {
                if ( ! empty( $color_value ) ) {
                    $previous_values[ $color_prop ]          = $widget['settings'][ $color_prop ] ?? null;
                    $widget['settings'][ $color_prop ]       = $color_value;
                    $updated_styles['colors'][ $color_prop ] = $color_value;

                    if ( isset( $widget['settings']['__globals__'][ $color_prop ] ) ) {
                        unset( $widget['settings']['__globals__'][ $color_prop ] );
                    }
                }
            }
        }
    }

    private function set_typography_styles( array &$widget, array $styles, string $suffix, array &$updated_styles, array &$previous_values ): void {
        if ( ! isset( $styles['typography'] ) || ! is_array( $styles['typography'] ) ) {
            return;
        }

        foreach ( $styles['typography'] as $typo_prop => $typo_value ) {
            $is_size = in_array( $typo_prop, self::TYPOGRAPHY_SIZES, true );
            $applies = $is_size ? is_array( $typo_value ) : in_array( $typo_prop, self::TYPOGRAPHY_KEYWORDS, true );

            if ( ! $applies ) {
                continue;
            }

            $setting_key = "typography_{$typo_prop}" . ( $is_size ? $suffix : '' );

            $previous_values[ $setting_key ]            = $widget['settings'][ $setting_key ] ?? null;
            $widget['settings'][ $setting_key ]         = $typo_value;
            $updated_styles['typography'][ $typo_prop ] = $typo_value;
        }

        if ( isset( $updated_styles['typography'] ) ) {
            $widget['settings']['typography_typography'] = 'custom';
            unset( $widget['settings']['__globals__']['typography_typography'] );
        }
    }

    private function set_spacing_style( array &$widget, array $styles, string $property, string $suffix, array &$updated_styles, array &$previous_values ): void {
        if ( ! isset( $styles[ $property ] ) || ! is_array( $styles[ $property ] ) ) {
            return;
        }

        $spacing_settings = $styles[ $property ];
        $setting_key      = "_{$property}{$suffix}";

        if ( isset( $spacing_settings['reset'] ) && $spacing_settings['reset'] === true ) {
            $previous_values[ $setting_key ] = $widget['settings'][ $setting_key ] ?? null;
            unset( $widget['settings'][ $setting_key ] );
            $updated_styles[ $property ] = 'reset';

            return;
        }

        $spacing_data = $this->pick_sides( $spacing_settings );
        if ( empty( $spacing_data ) ) {
            return;
        }

        $previous_values[ $setting_key ]    = $widget['settings'][ $setting_key ] ?? null;
        $widget['settings'][ $setting_key ] = $spacing_data;
        $updated_styles[ $property ]        = $spacing_data;
    }

    private function set_border_style( array &$widget, array $styles, string $suffix, array &$updated_styles, array &$previous_values ): void {
        if ( ! isset( $styles['border'] ) || ! is_array( $styles['border'] ) ) {
            return;
        }

        $border_settings = $styles['border'];

        if ( isset( $border_settings['type'] ) ) {
            $previous_values['_border_border']    = $widget['settings']['_border_border'] ?? null;
            $widget['settings']['_border_border'] = $border_settings['type'];
            $updated_styles['border']['type']     = $border_settings['type'];
        }

        foreach ( array( 'width', 'radius' ) as $property ) {
            $sides = is_array( $border_settings[ $property ] ?? null ) ? $this->pick_sides( $border_settings[ $property ] ) : array();
            if ( empty( $sides ) ) {
                continue;
            }

            $setting_key                           = "_border_{$property}{$suffix}";
            $previous_values[ $setting_key ]       = $widget['settings'][ $setting_key ] ?? null;
            $widget['settings'][ $setting_key ]    = $sides;
            $updated_styles['border'][ $property ] = $sides;
        }

        if ( isset( $border_settings['color'] ) ) {
            $previous_values['_border_color']    = $widget['settings']['_border_color'] ?? null;
            $widget['settings']['_border_color'] = $border_settings['color'];
            $updated_styles['border']['color']   = $border_settings['color'];
        }

        if ( ! isset( $border_settings['type'] ) && ( isset( $updated_styles['border']['width'] ) || isset( $updated_styles['border']['color'] ) ) && empty( $widget['settings']['_border_border'] ) ) {
            $widget['settings']['_border_border'] = 'solid';
            $updated_styles['border']['type']     = 'solid';
        }
    }

    /**
     * Keeps the sides that were given plus their unit and link flag; empty when no side was given.
     **/
    private function pick_sides( array $value ): array {
        $sides = array_intersect_key( $value, array_flip( array( 'top', 'right', 'bottom', 'left' ) ) );

        if ( empty( $sides ) ) {
            return array();
        }

        return $sides + array_intersect_key( $value, array_flip( array( 'unit', 'isLinked' ) ) );
    }

    private function set_alignment_style( array &$widget, array $styles, string $suffix, array &$updated_styles, array &$previous_values ): void {
        if ( ! isset( $styles['alignment'] ) || ! is_array( $styles['alignment'] ) ) {
            return;
        }

        foreach ( array( 'align', 'text_align' ) as $property ) {
            if ( isset( $styles['alignment'][ $property ] ) ) {
                $previous_values[ $property . $suffix ]    = $widget['settings'][ $property . $suffix ] ?? null;
                $widget['settings'][ $property . $suffix ] = $styles['alignment'][ $property ];
                $updated_styles['alignment'][ $property ]  = $styles['alignment'][ $property ];
            }
        }
    }

    private function schema_strings( array $names ): array {
        return array_fill_keys( $names, array( 'type' => 'string' ) );
    }

    private function schema_size( array $units ): array {
        return array(
            'type'       => 'object',
            'properties' => array(
                'size' => array( 'type' => 'number' ),
                'unit' => $this->schema_enum( $units ),
            ),
        );
    }

    private function schema_string_sides( array $units ): array {
        return array(
            'type'       => 'object',
            'properties' => array_merge(
                $this->schema_strings( array( 'top', 'right', 'bottom', 'left' ) ),
                array( 'unit' => $this->schema_enum( $units ) )
            ),
        );
    }

    private function schema_spacing( array $units ): array {
        $schema               = $this->schema_string_sides( $units );
        $schema['properties'] = array_merge( array( 'reset' => array( 'type' => 'boolean' ) ), $schema['properties'] );

        return $schema;
    }
}
