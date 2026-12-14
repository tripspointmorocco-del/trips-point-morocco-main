<?php

namespace Hostinger\AiAssistant\Settings;

use Hostinger\AiAssistant\AiSuite\AiSuitePage;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class SettingsRoutes {
    public const NAMESPACE = 'hostinger-ai-assistant/v1';
    public const SETTINGS  = '/settings';

    private SettingsRepository $settings;
    private AbilityAreas $areas;

    public function __construct( SettingsRepository $settings, AbilityAreas $areas ) {
        $this->settings = $settings;
        $this->areas    = $areas;
    }

    public function register_routes(): void {
        register_rest_route(
            self::NAMESPACE,
            self::SETTINGS,
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_settings' ),
                    'permission_callback' => array( $this, 'can_manage' ),
                ),
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array( $this, 'save_settings' ),
                    'permission_callback' => array( $this, 'can_manage' ),
                    'args'                => $this->get_save_args(),
                ),
            )
        );
    }

    public function can_manage(): bool {
        return current_user_can( AiSuitePage::SETTINGS_CAPABILITY );
    }

    public function get_settings(): WP_REST_Response {
        return new WP_REST_Response(
            array(
                'data' => array(
                    'settings' => $this->settings->get(),
                    'areas'    => $this->areas->get_areas(),
                    'plugins'  => $this->areas->get_plugin_groups(),
                ),
            )
        );
    }

    public function save_settings( WP_REST_Request $request ): WP_REST_Response {
        $changes = array();

        foreach ( array_keys( $this->get_save_args() ) as $key ) {
            if ( $request->has_param( $key ) ) {
                $changes[ $key ] = $request->get_param( $key );
            }
        }

        return new WP_REST_Response( array( 'data' => array( 'settings' => $this->settings->save( $changes ) ) ) );
    }

    private function get_save_args(): array {
        return array(
            SettingsRepository::MCP_ACCESS_ENABLED         => array(
                'type' => 'boolean',
            ),
            SettingsRepository::DISABLED_AREAS             => array(
                'type'  => 'array',
                'items' => array(
                    'type' => 'string',
                    'enum' => AbilityAreas::get_toggleable_areas(),
                ),
            ),
            SettingsRepository::DISABLED_PLUGIN_CATEGORIES => array(
                'type'  => 'array',
                'items' => array(
                    'type'    => 'string',
                    'pattern' => '^[a-z0-9_-]+$',
                ),
            ),
            SettingsRepository::ASK_AI_BUTTON              => array(
                'type' => 'string',
                'enum' => SettingsRepository::ASK_AI_BUTTON_OPTIONS,
            ),
        );
    }
}
