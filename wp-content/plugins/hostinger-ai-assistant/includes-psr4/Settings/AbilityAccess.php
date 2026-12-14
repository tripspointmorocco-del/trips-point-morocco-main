<?php

namespace Hostinger\AiAssistant\Settings;

use Hostinger\AiAssistant\Mcp\Abilities\AbilitiesRegistry;
use Hostinger\AiAssistant\Mcp\Abilities\AbilityCatalog;
use WP_Ability;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

/**
 * Applies the Settings page choices. Everything is on until it is switched off, so abilities added by
 * a plugin update or a new plugin are available right away. The MCP server stops listing whatever is
 * switched off, and this plugin's own abilities also refuse to run, so other MCP servers, the Abilities
 * REST API and WP-CLI can't reach them either.
 */
class AbilityAccess {
    public const DISABLED_ERROR_CODE = 'hostinger_ai_ability_disabled';

    private SettingsRepository $settings;
    private AbilityAreas $areas;

    public function __construct( SettingsRepository $settings, AbilityAreas $areas ) {
        $this->settings = $settings;
        $this->areas    = $areas;
    }

    public function init(): void {
        add_filter( AbilityCatalog::EXPOSED_FILTER, array( $this, 'filter_exposed' ), 10, 2 );
        add_filter( 'wp_register_ability_args', array( $this, 'guard_own_ability' ), 10, 2 );
    }

    public function filter_exposed( bool $is_exposed, WP_Ability $ability ): bool {
        return $is_exposed && $this->is_allowed( $ability );
    }

    /**
     * Abilities the Settings page doesn't list, like the MCP adapter's own discovery tools, are always allowed.
     */
    public function is_ability_allowed( WP_Ability $ability ): bool {
        if ( ! AbilityCatalog::is_own_ability( $ability ) && ! AbilityCatalog::is_other_plugin_ability( $ability ) ) {
            return true;
        }

        return $this->is_allowed( $ability );
    }

    public function guard_own_ability( array $args, string $name ): array {
        if ( ! $this->is_own_ability_args( $args ) || ! is_callable( $args['permission_callback'] ?? null ) ) {
            return $args;
        }

        $permission_callback = $args['permission_callback'];
        $mcp_type            = (string) ( $args['meta']['mcp']['type'] ?? AbilityCatalog::MCP_TYPE_TOOL );

        $args['permission_callback'] = function ( ...$arguments ) use ( $permission_callback, $name, $mcp_type ) {
            if ( ! $this->is_own_ability_allowed( $name, $mcp_type ) ) {
                return new WP_Error(
                    self::DISABLED_ERROR_CODE,
                    sprintf(
                        /* translators: %s: ability name */
                        __( 'The tool "%s" is turned off in the Hostinger AI settings.', 'hostinger-ai-assistant' ),
                        $name
                    ),
                    array( 'status' => 403 )
                );
            }

            return $permission_callback( ...$arguments );
        };

        return $args;
    }

    private function is_allowed( WP_Ability $ability ): bool {
        if ( AbilityCatalog::is_other_plugin_ability( $ability ) ) {
            return $this->settings->is_mcp_access_enabled() && ! $this->settings->is_plugin_category_disabled( $ability->get_category() );
        }

        return $this->is_own_ability_allowed( $ability->get_name(), AbilityCatalog::get_mcp_type( $ability ) );
    }

    private function is_own_ability_allowed( string $name, string $mcp_type ): bool {
        if ( ! $this->settings->is_mcp_access_enabled() ) {
            return false;
        }

        $area = $this->areas->get_area_by_name( $name, $mcp_type );

        return in_array( $area, AbilityAreas::LOCKED_AREAS, true ) || ! $this->settings->is_area_disabled( $area );
    }

    /**
     * Matches AbilityCatalog::is_own_ability(), which needs a registered ability.
     */
    private function is_own_ability_args( array $args ): bool {
        return ( $args['category'] ?? '' ) === AbilitiesRegistry::CATEGORY && ! empty( $args['meta']['mcp']['public'] );
    }
}
