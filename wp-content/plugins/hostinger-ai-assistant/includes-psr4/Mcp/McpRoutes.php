<?php

namespace Hostinger\AiAssistant\Mcp;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class McpRoutes {
    public const DEFAULT_SERVER_ID    = 'mcp-adapter-default-server';
    public const DEFAULT_SERVER_ROUTE = 'mcp/mcp-adapter-default-server';

    public static function get_server_url(): string {
        return rest_url( self::get_server_route() );
    }

    public static function is_mcp_request_uri( string $request_uri ): bool {
        if ( str_contains( $request_uri, self::get_server_route() ) ) {
            return true;
        }

        return str_contains( $request_uri, self::DEFAULT_SERVER_ROUTE );
    }

    public static function is_mcp_route( string $route ): bool {
        $route = strtolower( '/' . trim( $route, '/' ) );

        return in_array( $route, array( '/' . self::get_server_route(), '/' . self::DEFAULT_SERVER_ROUTE ), true );
    }

    private static function get_server_route(): string {
        return HOSTINGER_AI_ASSISTANT_REST_API_BASE . '/mcp';
    }
}
