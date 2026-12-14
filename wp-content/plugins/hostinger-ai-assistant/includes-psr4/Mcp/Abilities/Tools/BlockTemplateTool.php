<?php

namespace Hostinger\AiAssistant\Mcp\Abilities\Tools;

use Hostinger\AiAssistant\Mcp\Dto\RestOperationConfig;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

abstract class BlockTemplateTool extends RestEndpointTool {
    protected const EXPANDED_CONTENT_HINT = 'Registered pattern references (`core/pattern` blocks) in the content are replaced by the blocks they contain, so the text they show is visible; synced patterns (`core/block` with a `ref`) keep their text in a separate post.';

    protected const DYNAMIC_BLOCKS_HINT = 'Blocks such as `core/site-title`, `core/site-tagline` and `core/navigation` show data stored elsewhere and hold no text in the content; to change only what this shows, replace such a block with a `core/paragraph` holding the new text.';

    protected function execute_operation( RestOperationConfig $config, array $input ): WP_Error|array {
        $theme_error = $this->check_theme();

        if ( $theme_error !== null ) {
            return $theme_error;
        }

        $result = parent::execute_operation( $config, $input );

        if ( is_wp_error( $result ) ) {
            return $result;
        }

        return $config->get_operation() === 'list' ? $this->remove_list_content( $result ) : $result;
    }

    protected function check_theme(): ?WP_Error {
        return null;
    }

    protected function get_id_schema( string $example_id, string $search_tool ): array {
        return array(
            'type'        => 'string',
            'description' => "ID in the theme//slug format (e.g. {$example_id}), as returned by `{$search_tool}`.",
        );
    }

    protected function format_route_id( mixed $id ): string {
        return is_scalar( $id ) ? preg_replace( '/[^\w.\-\/]/', '', (string) $id ) : '';
    }

    private function remove_list_content( array $result ): array {
        if ( ! is_array( $result['data'] ?? null ) ) {
            return $result;
        }

        $result['data'] = array_map(
            fn( $item ) => is_array( $item ) ? array_diff_key( $item, array( 'content' => true ) ) : $item,
            $result['data']
        );

        return $result;
    }
}
