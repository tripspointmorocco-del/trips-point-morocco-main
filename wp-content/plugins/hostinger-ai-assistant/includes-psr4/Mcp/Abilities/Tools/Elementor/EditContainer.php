<?php

namespace Hostinger\AiAssistant\Mcp\Abilities\Tools\Elementor;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

/**
 * Elementor: Edit container styles (backgrounds, spacing, borders, effects) with responsive device targeting.
 */
class EditContainer extends ContainerTool {
    public function register(): void {
        $this->register_ability(
            'hostinger-ai/elementor-containers-styles-update',
            array(
                'label'               => __( 'Edit Elementor Container Styles', 'hostinger-ai-assistant' ),
                'description'         => 'Update the styling of an Elementor container: background (color, image, gradient or video via the "background" object), padding/margin, border (radius/width/color/style) and z-index, with responsive device targeting. Padding, margin, border_radius and border_width each take a number in px for all sides, or an object with top, right, bottom, left and unit. Setting any background replaces the existing one, so check the current background with `hostinger-ai/elementor-pages-structure-get` first. Use when asked to restyle a section; for layout use `hostinger-ai/elementor-containers-layout-update`. Needs `post_id` from `hostinger-ai/elementor-pages-search` and `container_id` from `hostinger-ai/elementor-pages-structure-get`.',
                'category'            => $this->category,
                'input_schema'        => array(
                    'type'       => 'object',
                    'properties' => array_merge(
                        $this->schema_post_id(),
                        $this->schema_container_target(),
                        $this->schema_background(),
                        $this->schema_device(),
                        array(
                            'background_color' => array(
                                'type'        => 'string',
                                'description' => 'Solid background color; replaces any existing background. Ignored when `background` is set.',
                            ),
                            'padding'          => $this->schema_number_or_sides( array( 'px', 'em', 'rem', '%' ) ),
                            'margin'           => $this->schema_number_or_sides( array( 'px', 'em', 'rem', '%' ), non_negative: false ),
                            'border_radius'    => $this->schema_number_or_sides( array( 'px', '%' ) ),
                            'border_width'     => $this->schema_number_or_sides( array( 'px' ) ),
                            'border_color'     => array( 'type' => 'string' ),
                            'border_style'     => array(
                                'type' => 'string',
                                'enum' => array( 'none', 'solid', 'dashed', 'dotted', 'double' ),
                            ),
                            'z_index'          => array(
                                'type' => 'integer',
                            ),
                            'css_class'        => array( 'type' => 'string' ),
                        )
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
        $applied      = array();

        $error = $this->edit_element(
            $post_id,
            $container_id,
            'container',
            function ( &$container ) use ( $input, &$applied ) {
                $applied = $this->apply_styles( $container['settings'], $input );

                if ( empty( $applied ) ) {
                    return array(
                        'error_code' => 'NO_CHANGES',
                        'message'    => __( 'No style settings were provided to update', 'hostinger-ai-assistant' ),
                    );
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
            'updated'      => $applied,
        );
    }

    private function apply_styles( array &$settings, array $input ): array {
        $suffix  = $this->device_suffix( $input );
        $applied = array();

        if ( isset( $input['background'] ) && is_array( $input['background'] ) ) {
            $applied['background'] = $this->apply_background( $settings, $input['background'] );
        } elseif ( isset( $input['background_color'] ) && $input['background_color'] !== '' ) {
            $settings['background_background']        = 'classic';
            $settings[ 'background_color' . $suffix ] = $input['background_color'];
            $applied['background_color']              = $input['background_color'];
        }

        foreach ( array( 'padding', 'margin', 'border_radius', 'border_width' ) as $property ) {
            if ( ! array_key_exists( $property, $input ) ) {
                continue;
            }

            $sides = $this->to_sides( $input[ $property ] );
            if ( $sides !== null ) {
                $settings[ $property . $suffix ] = $sides;
            }
            $applied[ $property ] = true;
        }

        if ( isset( $input['border_color'] ) && $input['border_color'] !== '' ) {
            $settings['border_color'] = $input['border_color'];
            $applied['border_color']  = $input['border_color'];
        }

        if ( isset( $input['border_style'] ) && $input['border_style'] !== '' ) {
            $settings['border_border'] = $input['border_style'];
            $applied['border_style']   = $input['border_style'];
        } elseif ( ( isset( $applied['border_width'] ) || isset( $applied['border_color'] ) ) && empty( $settings['border_border'] ) ) {
            $settings['border_border'] = 'solid';
            $applied['border_style']   = 'solid';
        }

        if ( isset( $input['z_index'] ) ) {
            $settings[ 'z_index' . $suffix ] = (int) $input['z_index'];
            $applied['z_index']              = (int) $input['z_index'];
        }

        if ( isset( $input['css_class'] ) && $input['css_class'] !== '' ) {
            $settings['_css_classes'] = $input['css_class'];
            $applied['css_class']     = $input['css_class'];
        }

        return $applied;
    }

    private function to_sides( mixed $value ): ?array {
        if ( is_numeric( $value ) ) {
            $value = array_fill_keys( array( 'top', 'right', 'bottom', 'left' ), $value );
        }

        if ( ! is_array( $value ) ) {
            return null;
        }

        $sides = array( 'unit' => $value['unit'] ?? 'px' );
        foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
            $sides[ $side ] = isset( $value[ $side ] ) ? (float) $value[ $side ] : null;
        }

        return $sides;
    }

    private function schema_number_or_sides( array $units, bool $non_negative = true ): array {
        $side = array( 'type' => 'number' );

        if ( $non_negative ) {
            $side['minimum'] = 0;
        }

        $schema                       = $side;
        $schema['type']               = array( 'number', 'object' );
        $schema['properties']         = array_fill_keys( array( 'top', 'right', 'bottom', 'left' ), $side );
        $schema['properties']['unit'] = $this->schema_enum( $units );

        return $schema;
    }
}
