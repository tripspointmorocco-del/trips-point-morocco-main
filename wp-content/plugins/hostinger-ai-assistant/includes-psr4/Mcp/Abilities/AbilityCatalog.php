<?php

namespace Hostinger\AiAssistant\Mcp\Abilities;

use WP_Ability;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

/**
 * Single source of truth for which abilities this plugin's MCP server exposes.
 *
 * Both the server's component lists and the discovery meta-tools resolve scope through here, so
 * the two can never drift apart and start exposing different sets of abilities.
 */
class AbilityCatalog {
    public const EXPOSED_FILTER = 'hostinger_ai_assistant_mcp_ability_exposed';

    public const MCP_TYPE_TOOL     = 'tool';
    public const MCP_TYPE_RESOURCE = 'resource';

    /**
     * Old tool names still resolve here after a rename, but discovery lists only the new ones.
     * Direct mode (discovery off) advertises tools by their new names only.
     */
    public const RENAMED_TOOLS = array(
        'hostinger-ai/categories-list'                 => 'hostinger-ai/categories-search',
        'hostinger-ai/cpt-list-types'                  => 'hostinger-ai/cpt-types-list',
        'hostinger-ai/elementor-assign-global-color'   => 'hostinger-ai/elementor-global-colors-assign',
        'hostinger-ai/elementor-containers-delete'     => 'hostinger-ai/elementor-elements-delete',
        'hostinger-ai/elementor-create-container'      => 'hostinger-ai/elementor-containers-create',
        'hostinger-ai/elementor-delete-container'      => 'hostinger-ai/elementor-elements-delete',
        'hostinger-ai/elementor-edit-container'        => 'hostinger-ai/elementor-containers-styles-update',
        'hostinger-ai/elementor-find-widgets'          => 'hostinger-ai/elementor-widgets-search',
        'hostinger-ai/elementor-get-active-kit'        => 'hostinger-ai/elementor-kits-active-get',
        'hostinger-ai/elementor-get-kit-by-id'         => 'hostinger-ai/elementor-kits-get',
        'hostinger-ai/elementor-get-page-structure'    => 'hostinger-ai/elementor-pages-structure-get',
        'hostinger-ai/elementor-get-widget-by-id'      => 'hostinger-ai/elementor-widgets-get',
        'hostinger-ai/elementor-list-pages'            => 'hostinger-ai/elementor-pages-search',
        'hostinger-ai/elementor-list-templates'        => 'hostinger-ai/elementor-templates-search',
        'hostinger-ai/elementor-update-container'      => 'hostinger-ai/elementor-containers-layout-update',
        'hostinger-ai/elementor-update-global-styles'  => 'hostinger-ai/elementor-global-styles-update',
        'hostinger-ai/elementor-update-widget-content' => 'hostinger-ai/elementor-widgets-content-update',
        'hostinger-ai/elementor-update-widget-image'   => 'hostinger-ai/elementor-widgets-image-update',
        'hostinger-ai/elementor-update-widget-link'    => 'hostinger-ai/elementor-widgets-link-update',
        'hostinger-ai/elementor-update-widget-styles'  => 'hostinger-ai/elementor-widgets-styles-update',
        'hostinger-ai/litespeed-cache-preset'          => 'hostinger-ai/litespeed-cache-presets-apply',
        'hostinger-ai/media-get-file'                  => 'hostinger-ai/media-file-get',
        'hostinger-ai/navigation-create'               => 'hostinger-ai/navigations-create',
        'hostinger-ai/navigation-delete'               => 'hostinger-ai/navigations-delete',
        'hostinger-ai/navigation-get'                  => 'hostinger-ai/navigations-get',
        'hostinger-ai/navigation-search'               => 'hostinger-ai/navigations-search',
        'hostinger-ai/navigation-update'               => 'hostinger-ai/navigations-update',
        'hostinger-ai/plugin-activate'                 => 'hostinger-ai/plugins-activate',
        'hostinger-ai/plugin-deactivate'               => 'hostinger-ai/plugins-deactivate',
        'hostinger-ai/plugin-delete'                   => 'hostinger-ai/plugins-delete',
        'hostinger-ai/plugin-install'                  => 'hostinger-ai/plugins-install',
        'hostinger-ai/plugin-list'                     => 'hostinger-ai/plugins-list',
        'hostinger-ai/plugin-update'                   => 'hostinger-ai/plugins-update',
        'hostinger-ai/tags-list'                       => 'hostinger-ai/tags-search',
        'hostinger-ai/template-part-assign-navigation' => 'hostinger-ai/template-parts-navigation-assign',
        'hostinger-ai/template-part-delete'            => 'hostinger-ai/template-parts-delete',
        'hostinger-ai/template-part-get'               => 'hostinger-ai/template-parts-get',
        'hostinger-ai/template-part-update'            => 'hostinger-ai/template-parts-update',
        'hostinger-ai/theme-activate'                  => 'hostinger-ai/themes-activate',
        'hostinger-ai/theme-deactivate'                => 'hostinger-ai/themes-deactivate',
        'hostinger-ai/theme-delete'                    => 'hostinger-ai/themes-delete',
        'hostinger-ai/theme-install'                   => 'hostinger-ai/themes-install',
        'hostinger-ai/theme-update'                    => 'hostinger-ai/themes-update',
        'hostinger-ai/users-get-current'               => 'hostinger-ai/users-current-get',
        'hostinger-ai/users-update-current'            => 'hostinger-ai/users-current-update',
        'hostinger-ai/wc-product-brands-list'          => 'hostinger-ai/wc-product-brands-search',
        'hostinger-ai/wc-product-categories-list'      => 'hostinger-ai/wc-product-categories-search',
        'hostinger-ai/wc-product-tags-list'            => 'hostinger-ai/wc-product-tags-search',
    );

    /**
     * Parameters a renamed tool took under its old name, mapped to their new names, so old calls still run.
     */
    public const RENAMED_PARAMETERS = array(
        'hostinger-ai/elementor-containers-delete' => array( 'container_id' => 'element_id' ),
        'hostinger-ai/elementor-delete-container'  => array( 'container_id' => 'element_id' ),
    );

    public static function upgrade_parameters( string $name, array $parameters ): array {
        foreach ( self::RENAMED_PARAMETERS[ $name ] ?? array() as $old_key => $new_key ) {
            if ( array_key_exists( $old_key, $parameters ) && ! array_key_exists( $new_key, $parameters ) ) {
                $parameters[ $new_key ] = $parameters[ $old_key ];
            }

            unset( $parameters[ $old_key ] );
        }

        return $parameters;
    }

    public static function get_names_by_type( string $mcp_type ): array {
        $names = array();

        foreach ( self::get_by_type( $mcp_type ) as $ability ) {
            $names[] = $ability->get_name();
        }

        return $names;
    }

    /**
     * @return WP_Ability[]
     */
    public static function get_by_type( string $mcp_type ): array {
        $abilities = array();

        foreach ( wp_get_abilities() as $ability ) {
            if ( self::is_exposed( $ability, $mcp_type ) ) {
                $abilities[] = $ability;
            }
        }

        return $abilities;
    }

    public static function get_tool( string $name ): WP_Ability|WP_Error {
        $name = self::RENAMED_TOOLS[ $name ] ?? $name;

        if ( empty( $name ) ) {
            return new WP_Error(
                'missing_ability_name',
                __( 'A tool name is required.', 'hostinger-ai-assistant' ),
                array( 'status' => 400 )
            );
        }

        $message = sprintf(
            /* translators: %s: requested tool name */
            __( 'No tool named "%s" is available on this server.', 'hostinger-ai-assistant' ),
            $name
        );

        if ( ! wp_has_ability( $name ) ) {
            return new WP_Error(
                'ability_not_found',
                $message,
                array( 'status' => 404 )
            );
        }

        $ability = wp_get_ability( $name );

        if ( ! $ability instanceof WP_Ability || ! self::is_exposed( $ability, self::MCP_TYPE_TOOL ) ) {
            return new WP_Error(
                'ability_not_found',
                $message,
                array( 'status' => 404 )
            );
        }

        return $ability;
    }

    public static function get_mcp_type( WP_Ability $ability ): string {
        return (string) ( $ability->get_meta()['mcp']['type'] ?? self::MCP_TYPE_TOOL );
    }

    public static function is_own_ability( WP_Ability $ability ): bool {
        return $ability->get_category() === AbilitiesRegistry::CATEGORY && self::is_public( $ability );
    }

    /**
     * Other plugins opt in the same way the MCP adapter's own server expects: by marking the ability public for MCP.
     */
    public static function is_other_plugin_ability( WP_Ability $ability ): bool {
        $category = $ability->get_category();

        if ( $category === AbilitiesRegistry::CATEGORY || $category === AbilitiesRegistry::DISCOVERY_CATEGORY ) {
            return false;
        }

        return self::is_public( $ability );
    }

    private static function is_exposed( WP_Ability $ability, string $mcp_type ): bool {
        $is_exposable = ( self::is_own_ability( $ability ) || self::is_other_plugin_ability( $ability ) )
            && self::get_mcp_type( $ability ) === $mcp_type;

        /**
         * Filters whether the MCP server exposes an ability. Use it to narrow the default set.
         *
         * @param bool       $is_exposed Whether the ability is exposed by default.
         * @param WP_Ability $ability    The ability being checked.
         * @param string     $mcp_type   The MCP component type being resolved: tool or resource.
         */
        return (bool) apply_filters( self::EXPOSED_FILTER, $is_exposable, $ability, $mcp_type );
    }

    private static function is_public( WP_Ability $ability ): bool {
        return ! empty( $ability->get_meta()['mcp']['public'] );
    }
}
