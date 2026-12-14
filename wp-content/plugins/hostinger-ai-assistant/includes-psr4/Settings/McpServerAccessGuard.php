<?php

namespace Hostinger\AiAssistant\Settings;

use WP_Ability;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

/**
 * Applies the Settings page choices to every MCP server on the site, not only this plugin's, so an
 * AI client connected through another server (such as the MCP adapter's default server, also served
 * over WP-CLI) can't list or run abilities that are switched off. Other plugins keep calling their
 * own abilities outside MCP as usual.
 */
class McpServerAccessGuard {
    public const DISABLED_ERROR_CODE = 'hostinger_ai_mcp_ability_disabled';

    private const DISCOVER_ABILITY = 'mcp-adapter/discover-abilities';

    private const PROXY_ABILITIES = array(
        'mcp-adapter/execute-ability',
        'mcp-adapter/get-ability-info',
    );

    private AbilityAccess $access;

    public function __construct( AbilityAccess $access ) {
        $this->access = $access;
    }

    public function init(): void {
        add_filter( 'mcp_adapter_tools_list', array( $this, 'filter_tools_list' ), 10, 2 );
        add_filter( 'mcp_adapter_pre_tool_call', array( $this, 'guard_tool_call' ), 10, 3 );
        add_filter( 'mcp_adapter_tool_call_result', array( $this, 'filter_discovered_abilities' ), 10, 4 );
        add_filter( 'mcp_adapter_resources_list', array( $this, 'filter_resources_list' ), 10, 2 );
        add_filter( 'mcp_adapter_pre_resource_read', array( $this, 'guard_resource_read' ), 10, 3 );
    }

    public function filter_tools_list( mixed $tools, mixed $server ): mixed {
        if ( ! is_array( $tools ) || ! is_object( $server ) || ! method_exists( $server, 'get_mcp_tool' ) ) {
            return $tools;
        }

        return array_values(
            array_filter(
                $tools,
                fn ( $tool ) => ! is_object( $tool ) || ! method_exists( $tool, 'getName' ) || $this->is_component_allowed( $server->get_mcp_tool( $tool->getName() ) )
            )
        );
    }

    public function guard_tool_call( mixed $args, mixed $tool_name, mixed $mcp_tool ): mixed {
        if ( is_wp_error( $args ) ) {
            return $args;
        }

        $ability_name = $this->get_component_ability_name( $mcp_tool );

        if ( in_array( $ability_name, self::PROXY_ABILITIES, true ) ) {
            $ability_name = is_array( $args ) && is_string( $args['ability_name'] ?? null ) ? $args['ability_name'] : '';
        }

        if ( $this->is_ability_name_allowed( $ability_name ) ) {
            return $args;
        }

        return $this->get_disabled_error( $ability_name );
    }

    public function filter_discovered_abilities( mixed $result, mixed $args, mixed $tool_name, mixed $mcp_tool ): mixed {
        if ( $this->get_component_ability_name( $mcp_tool ) !== self::DISCOVER_ABILITY || ! is_array( $result['abilities'] ?? null ) ) {
            return $result;
        }

        $result['abilities'] = array_values(
            array_filter(
                $result['abilities'],
                fn ( $ability ) => ! is_string( $ability['name'] ?? null ) || $this->is_ability_name_allowed( $ability['name'] )
            )
        );

        return $result;
    }

    public function filter_resources_list( mixed $resources, mixed $server ): mixed {
        if ( ! is_array( $resources ) || ! is_object( $server ) || ! method_exists( $server, 'get_mcp_resource' ) ) {
            return $resources;
        }

        return array_values(
            array_filter(
                $resources,
                fn ( $record ) => ! is_object( $record ) || ! method_exists( $record, 'getUri' ) || $this->is_component_allowed( $server->get_mcp_resource( $record->getUri() ) )
            )
        );
    }

    public function guard_resource_read( mixed $params, mixed $uri, mixed $mcp_resource ): mixed {
        if ( is_wp_error( $params ) ) {
            return $params;
        }

        $ability_name = $this->get_component_ability_name( $mcp_resource );

        if ( $this->is_ability_name_allowed( $ability_name ) ) {
            return $params;
        }

        return $this->get_disabled_error( $ability_name );
    }

    private function is_component_allowed( mixed $component ): bool {
        return $this->is_ability_name_allowed( $this->get_component_ability_name( $component ) );
    }

    private function is_ability_name_allowed( string $ability_name ): bool {
        if ( $ability_name === '' || ! function_exists( 'wp_has_ability' ) || ! wp_has_ability( $ability_name ) ) {
            return true;
        }

        $ability = wp_get_ability( $ability_name );

        return ! $ability instanceof WP_Ability || $this->access->is_ability_allowed( $ability );
    }

    /**
     * MCP adapter tools and resources built from an ability carry its name in their observability context.
     */
    private function get_component_ability_name( mixed $component ): string {
        if ( ! is_object( $component ) || ! method_exists( $component, 'get_observability_context' ) ) {
            return '';
        }

        $ability_name = $component->get_observability_context()['ability_name'] ?? '';

        return is_string( $ability_name ) ? $ability_name : '';
    }

    private function get_disabled_error( string $ability_name ): WP_Error {
        return new WP_Error(
            self::DISABLED_ERROR_CODE,
            sprintf(
                /* translators: %s: ability name */
                __( 'The tool "%s" is turned off in the Hostinger AI settings.', 'hostinger-ai-assistant' ),
                $ability_name
            ),
            array( 'status' => 403 )
        );
    }
}
