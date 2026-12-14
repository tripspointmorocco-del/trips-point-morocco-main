<?php

namespace Hostinger\AiAssistant\Mcp\Abilities\Tools;

use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class TemplatesTools extends BlockTemplateTool {
    public const CUSTOMIZER_TOOL = 'hostinger-ai/customizer-settings-search';
    private const ROUTE          = '/wp/v2/templates';
    private const SEARCH_TOOL    = 'hostinger-ai/templates-search';

    public function register(): void {
        $id_schema = array(
            'properties' => array(
                'id' => $this->get_id_schema( 'twentytwentyfive//404', self::SEARCH_TOOL ),
            ),
        );

        $this->register_operations(
            array(
                'list'   => array(
                    'tool_name'   => self::SEARCH_TOOL,
                    'label'       => __( 'List Templates', 'hostinger-ai-assistant' ),
                    'description' => 'List the templates of a block theme, such as the front page, single post, page, archive and 404 templates, without their content. Use when you need a template ID before changing what every page of a type shows. Headers and footers are template parts: use `hostinger-ai/template-parts-search` for them. Text of a single page or post lives in its own content: use `hostinger-ai/pages-update` or `hostinger-ai/posts-update` for it.',
                    'meta'        => array(
                        'annotations' => array(
                            'readOnlyHint'  => true,
                            'openWorldHint' => false,
                        ),
                    ),
                ),
                'get'    => array(
                    'tool_name'                  => 'hostinger-ai/templates-get',
                    'label'                      => __( 'Get Template', 'hostinger-ai-assistant' ),
                    'description'                => 'Get one template by ID with its content. ' . self::EXPANDED_CONTENT_HINT . ' Use when you need the current layout or text of a template, such as the 404 page heading. Needs `id` from `hostinger-ai/templates-search`.',
                    'input_schema_modifications' => $id_schema,
                    'meta'                       => array(
                        'annotations' => array(
                            'readOnlyHint'  => true,
                            'openWorldHint' => false,
                        ),
                    ),
                ),
                'update' => array(
                    'tool_name'                  => 'hostinger-ai/templates-update',
                    'label'                      => __( 'Update Template', 'hostinger-ai-assistant' ),
                    'description'                => 'Update the content or title of a template. Send the full content from `hostinger-ai/templates-get` with your changes, since it replaces the whole template. ' . self::DYNAMIC_BLOCKS_HINT . ' Use when asked to change the layout or text of a block theme template, such as the 404 page. Needs `id` from `hostinger-ai/templates-search`.',
                    'input_schema_modifications' => $id_schema,
                    'meta'                       => array(
                        'annotations' => array(
                            'readOnlyHint'    => false,
                            'destructiveHint' => false,
                            'idempotentHint'  => true,
                            'openWorldHint'   => false,
                        ),
                    ),
                ),
            ),
            'WP_REST_Templates_Controller',
            self::ROUTE,
            'wp_template'
        );
    }

    protected function check_theme(): ?WP_Error {
        if ( wp_is_block_theme() ) {
            return null;
        }

        $message = __( 'The active theme is a classic theme, so it has no block templates. Its design is set in the Customizer.', 'hostinger-ai-assistant' );

        if ( wp_has_ability( self::CUSTOMIZER_TOOL ) ) {
            /* translators: %s: name of the tool that changes Customizer settings */
            $message = sprintf( __( 'The active theme is a classic theme, so it has no block templates. Change its design with %s instead.', 'hostinger-ai-assistant' ), self::CUSTOMIZER_TOOL );
        }

        return new WP_Error( 'theme_not_block', $message, array( 'status' => 400 ) );
    }
}
