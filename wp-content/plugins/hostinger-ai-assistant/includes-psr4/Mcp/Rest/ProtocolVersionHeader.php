<?php

namespace Hostinger\AiAssistant\Mcp\Rest;

use Hostinger\AiAssistant\Mcp\McpRoutes;
use WP\MCP\Core\McpVersionNegotiator;
use WP\MCP\Transport\Infrastructure\McpWireOrchestrator;
use WP\MCP\Transport\Infrastructure\SessionManager;
use WP_REST_Request;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class ProtocolVersionHeader {
    public const HEADER                      = 'Mcp-Protocol-Version';
    public const SESSION_HEADER              = 'Mcp-Session-Id';
    private const BODY_PROTOCOL_VERSION_META = 'io.modelcontextprotocol/protocolVersion';

    public function init(): void {
        if ( ! $this->is_supported_adapter() ) {
            return;
        }

        add_filter( 'rest_dispatch_request', array( $this, 'add_missing_protocol_version' ), 10, 3 );
    }

    public function add_missing_protocol_version( mixed $result, WP_REST_Request $request, string $route ): mixed {
        if ( $result !== null || ! $this->is_missing_protocol_version( $request, $route ) ) {
            return $result;
        }

        $protocol_version = $this->get_session_protocol_version( (string) $request->get_header( self::SESSION_HEADER ) );
        if ( $protocol_version === null ) {
            return $result;
        }

        $request->set_header( self::HEADER, $protocol_version );

        return $result;
    }

    private function is_supported_adapter(): bool {
        return method_exists( SessionManager::class, 'get_session' )
            && method_exists( McpWireOrchestrator::class, 'negotiated_protocol_version' )
            && method_exists( McpVersionNegotiator::class, 'requires_protocol_version_header' );
    }

    private function is_missing_protocol_version( WP_REST_Request $request, string $route ): bool {
        if ( $request->get_method() !== 'POST' || ! McpRoutes::is_mcp_route( $route ) ) {
            return false;
        }

        if ( $request->get_header( self::HEADER ) !== null || empty( $request->get_header( self::SESSION_HEADER ) ) ) {
            return false;
        }

        return ! $this->declares_body_protocol_version( $request );
    }

    private function declares_body_protocol_version( WP_REST_Request $request ): bool {
        $body = json_decode( (string) $request->get_body(), true );

        return is_array( $body ) && isset( $body['params']['_meta'][ self::BODY_PROTOCOL_VERSION_META ] );
    }

    private function get_session_protocol_version( string $session_id ): ?string {
        $session = SessionManager::get_session( get_current_user_id(), $session_id );
        if ( ! is_array( $session ) || ! is_array( $session['client_params'] ?? null ) ) {
            return null;
        }

        $protocol_version = McpWireOrchestrator::negotiated_protocol_version( $session['client_params'] );
        if ( ! McpVersionNegotiator::requires_protocol_version_header( $protocol_version ) ) {
            return null;
        }

        return $protocol_version;
    }
}
