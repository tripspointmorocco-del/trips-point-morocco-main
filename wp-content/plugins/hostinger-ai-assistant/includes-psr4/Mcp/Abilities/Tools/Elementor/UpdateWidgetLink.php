<?php

namespace Hostinger\AiAssistant\Mcp\Abilities\Tools\Elementor;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class UpdateWidgetLink extends BaseElementorTool {
    public function register(): void {
        $this->register_ability(
            'hostinger-ai/elementor-widgets-link-update',
            array(
                'label'               => __( 'Update Elementor Widget Link', 'hostinger-ai-assistant' ),
                'description'         => 'Update the link URL of a button or other link-capable Elementor widget, including its external and nofollow attributes. Use when asked to change where a button or link points. Needs `post_id` from `hostinger-ai/elementor-pages-search` and `widget_id` from `hostinger-ai/elementor-pages-structure-get`.',
                'category'            => $this->category,
                'input_schema'        => array(
                    'type'       => 'object',
                    'properties' => array(
                        'post_id'     => array(
                            'type'        => 'integer',
                            'description' => 'The ID of the post/page containing the widget',
                        ),
                        'widget_id'   => array(
                            'type'        => 'string',
                            'description' => 'The unique ID of the widget to update',
                        ),
                        'url'         => array(
                            'type'        => 'string',
                            'description' => 'The new link URL',
                        ),
                        'is_external' => array(
                            'type'        => 'boolean',
                            'description' => 'Optional: Open link in new tab',
                            'default'     => false,
                        ),
                        'nofollow'    => array(
                            'type'        => 'boolean',
                            'description' => 'Optional: Add nofollow attribute',
                            'default'     => false,
                        ),
                    ),
                    'required'   => array( 'post_id', 'widget_id', 'url' ),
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
        $post_id     = $input['post_id'];
        $widget_id   = $input['widget_id'];
        $url         = $input['url'];
        $is_external = $input['is_external'] ?? false;
        $nofollow    = $input['nofollow'] ?? false;

        $old_url = '';

        $error = $this->edit_element(
            (int) $post_id,
            $widget_id,
            'widget',
            function ( &$widget ) use ( $url, $is_external, $nofollow, &$old_url ) {
                $widget_type = $widget['widgetType'] ?? '';

                if ( $widget_type !== 'button' ) {
                    return array(
                        'error_code' => 'UNSUPPORTED_WIDGET_TYPE',
                        /* translators: %s: widget type  */
                        'message'    => sprintf( __( "Element is a '%s'; links can only be updated on button widgets", 'hostinger-ai-assistant' ), $widget_type ),
                    );
                }

                $link_field = 'link';
                if ( isset( $widget['settings'][ $link_field ] ) && is_array( $widget['settings'][ $link_field ] ) ) {
                    $old_url = $widget['settings'][ $link_field ]['url'] ?? '';
                } else {
                    $old_url = $widget['settings'][ $link_field ] ?? '';
                }

                $widget['settings'][ $link_field ] = array(
                    'url'         => $url,
                    'is_external' => $is_external ? 'on' : '',
                    'nofollow'    => $nofollow ? 'on' : '',
                );

                return null;
            }
        );

        if ( $error !== null ) {
            return $error;
        }

        return array(
            'success'   => true,
            'widget_id' => $widget_id,
            'old_url'   => $old_url,
            'new_url'   => $url,
        );
    }
}
