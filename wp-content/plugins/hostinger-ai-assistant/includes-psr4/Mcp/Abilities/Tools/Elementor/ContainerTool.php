<?php

namespace Hostinger\AiAssistant\Mcp\Abilities\Tools\Elementor;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

/**
 * Common helpers and schema fragments for Elementor Container tools.
 */
abstract class ContainerTool extends BaseElementorTool {
    use ElementTree;

    /**
     * Background content keys that are cleared before applying a new background,
     * so switching background type never leaves stale data behind.
     */
    private const BACKGROUND_CONTENT_KEYS = array(
        'background_color',
        'background_color_b',
        'background_color_stop',
        'background_color_b_stop',
        'background_gradient_type',
        'background_gradient_angle',
        'background_gradient_position',
        'background_image',
        'background_video_link',
        'background_video_fallback',
        'background_video_start',
        'background_video_end',
    );

    protected function schema_background(): array {
        return array(
            'background' => array(
                'type'        => 'object',
                'description' => 'Full background; replaces the existing one and takes precedence over background_color. Fill the fields of the chosen type; type "none" removes it.',
                'properties'  => array(
                    'type'               => array(
                        'type' => 'string',
                        'enum' => array( 'color', 'image', 'gradient', 'video', 'none' ),
                    ),
                    'color'              => array(
                        'type'        => 'string',
                        'description' => 'Color, or the gradient start color; color_b is the end color',
                    ),
                    'color_b'            => array( 'type' => 'string' ),
                    'gradient_type'      => array(
                        'type'    => 'string',
                        'enum'    => array( 'linear', 'radial' ),
                        'default' => 'linear',
                    ),
                    'gradient_angle'     => array(
                        'type'        => 'number',
                        'description' => 'Linear gradient angle in degrees',
                    ),
                    'image_url'          => array( 'type' => 'string' ),
                    'image_id'           => array( 'type' => 'integer' ),
                    'video_link'         => array(
                        'type'        => 'string',
                        'description' => 'Self-hosted mp4, YouTube or Vimeo URL',
                    ),
                    'video_fallback_url' => array( 'type' => 'string' ),
                ),
                'required'    => array( 'type' ),
            ),
        );
    }

    protected function apply_background( array &$settings, array $bg ): array {
        foreach ( self::BACKGROUND_CONTENT_KEYS as $key ) {
            unset( $settings[ $key ] );
        }

        $type = $bg['type'] ?? '';

        if ( $type === '' || $type === 'none' ) {
            $settings['background_background'] = '';

            return array( 'type' => 'none' );
        }

        $applied = array( 'type' => $type );

        switch ( $type ) {
            case 'color':
                $settings['background_background'] = 'classic';
                if ( ! empty( $bg['color'] ) ) {
                    $settings['background_color'] = $bg['color'];
                    $applied['color']             = $bg['color'];
                }
                break;

            case 'image':
                $settings['background_background'] = 'classic';
                if ( ! empty( $bg['image_url'] ) ) {
                    $settings['background_image'] = array(
                        'url' => $bg['image_url'],
                        'id'  => $bg['image_id'] ?? '',
                    );
                    $applied['image_url']         = $bg['image_url'];
                }
                break;

            case 'gradient':
                $settings['background_background']    = 'gradient';
                $gradient_type                        = $bg['gradient_type'] ?? 'linear';
                $settings['background_gradient_type'] = $gradient_type;
                $applied['gradient_type']             = $gradient_type;

                if ( ! empty( $bg['color'] ) ) {
                    $settings['background_color'] = $bg['color'];
                    $applied['color']             = $bg['color'];
                }
                if ( ! empty( $bg['color_b'] ) ) {
                    $settings['background_color_b'] = $bg['color_b'];
                    $applied['color_b']             = $bg['color_b'];
                }
                if ( $gradient_type === 'linear' && isset( $bg['gradient_angle'] ) ) {
                    $settings['background_gradient_angle'] = array(
                        'unit' => 'deg',
                        'size' => (float) $bg['gradient_angle'],
                    );
                    $applied['gradient_angle']             = (float) $bg['gradient_angle'];
                }
                break;

            case 'video':
                $settings['background_background'] = 'video';
                if ( ! empty( $bg['video_link'] ) ) {
                    $settings['background_video_link'] = $bg['video_link'];
                    $applied['video_link']             = $bg['video_link'];
                }
                if ( ! empty( $bg['video_fallback_url'] ) ) {
                    $settings['background_video_fallback'] = array(
                        'url' => $bg['video_fallback_url'],
                        'id'  => '',
                    );
                    $applied['video_fallback_url']         = $bg['video_fallback_url'];
                }
                break;
        }

        return $applied;
    }

    protected function schema_container_target(): array {
        return array(
            'container_id' => array(
                'type'        => 'string',
                'description' => 'The ID of the target container',
            ),
        );
    }

    protected function schema_layout_settings(): array {
        return array(
            'layout'        => array(
                'type'        => 'string',
                'enum'        => array( 'flex', 'grid' ),
                'description' => 'Container layout type',
            ),
            'direction'     => array(
                'type'        => 'string',
                'enum'        => array( 'row', 'column' ),
                'description' => 'Flex direction (row or column). Applies to flex layout.',
            ),
            'content_width' => array(
                'type'        => 'string',
                'enum'        => array( 'boxed', 'full' ),
                'description' => 'Content width behavior for the container',
            ),
            'css_class'     => array(
                'type'        => 'string',
                'description' => 'Optional CSS class to assign/update on the container',
            ),
        );
    }

    protected function schema_alignment_and_gaps(): array {
        return array(
            'align_items'     => array(
                'type'        => 'string',
                'enum'        => array( 'flex-start', 'center', 'flex-end', 'stretch', 'baseline' ),
                'description' => 'Cross-axis alignment of the children of a flex container',
            ),
            'justify_content' => array(
                'type'        => 'string',
                'enum'        => array( 'flex-start', 'center', 'flex-end', 'space-between', 'space-around', 'space-evenly' ),
                'description' => 'Main-axis alignment of the children of a flex container',
            ),
            'gap'             => array(
                'type'        => 'number',
                'minimum'     => 0,
                'description' => 'Gap between child items in px, for both rows and columns',
            ),
            'row_gap'         => array(
                'type'        => 'number',
                'minimum'     => 0,
                'description' => 'Gap between rows in px; overrides gap',
            ),
            'column_gap'      => array(
                'type'        => 'number',
                'minimum'     => 0,
                'description' => 'Gap between columns in px; overrides gap',
            ),
        );
    }

    protected function schema_columns_simple(): array {
        return array(
            'columns' => array(
                'type'        => 'integer',
                'minimum'     => 1,
                'maximum'     => 12,
                'description' => 'Number of inner columns (containers)',
            ),
        );
    }

    protected function schema_columns_manage(): array {
        return array(
            'columns'             => array(
                'type'        => 'integer',
                'minimum'     => 1,
                'maximum'     => 12,
                'description' => 'Target number of inner columns (containers)',
            ),
            'preserve_children'   => array(
                'type'        => 'boolean',
                'default'     => true,
                'description' => 'When reducing columns, keep removed columns’ children by moving them into a remaining column',
            ),
            'distribute_children' => array(
                'type'        => 'string',
                'enum'        => array( 'first', 'last', 'even' ),
                'default'     => 'even',
                'description' => 'If preserving children, where to place them into remaining columns',
            ),
        );
    }

    protected function make_container( string $layout, string $direction, string $content_width, string $css_class, int $columns ): array {
        $id       = $this->gen_id();
        $settings = array( 'content_width' => $content_width );

        if ( $layout === 'flex' ) {
            $settings['flex_direction'] = ( $direction !== '' ) ? $direction : 'row';
        } else {
            $settings['container_type'] = 'grid';
        }

        if ( ! empty( $css_class ) ) {
            $settings['_css_classes'] = $css_class;
        }

        $container = array(
            'id'       => $id,
            'elType'   => 'container',
            'settings' => $settings,
            'elements' => array(),
        );

        if ( $columns > 1 ) {
            for ( $i = 0; $i < $columns; $i++ ) {
                $container['elements'][] = $this->make_inner_column();
            }
        }

        return $container;
    }

    protected function make_inner_column(): array {
        return array(
            'id'       => $this->gen_id(),
            'elType'   => 'container',
            'settings' => array(),
            'elements' => array(),
            'isInner'  => true,
        );
    }
}
