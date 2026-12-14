<?php

namespace Hostinger\AiAssistant\Settings;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class SettingsRepository {
    public const OPTION = 'hostinger_ai_assistant_settings';

    public const MCP_ACCESS_ENABLED         = 'mcp_access_enabled';
    public const DISABLED_AREAS             = 'disabled_areas';
    public const DISABLED_PLUGIN_CATEGORIES = 'disabled_plugin_categories';
    public const ASK_AI_BUTTON              = 'ask_ai_button';

    public const ASK_AI_BUTTON_ADMIN_AND_SITE = 'admin_and_site';
    public const ASK_AI_BUTTON_ADMIN_ONLY     = 'admin_only';
    public const ASK_AI_BUTTON_OFF            = 'off';

    public const ASK_AI_BUTTON_OPTIONS = array(
        self::ASK_AI_BUTTON_ADMIN_AND_SITE,
        self::ASK_AI_BUTTON_ADMIN_ONLY,
        self::ASK_AI_BUTTON_OFF,
    );

    private const DEFAULTS = array(
        self::MCP_ACCESS_ENABLED         => true,
        self::DISABLED_AREAS             => array(),
        self::DISABLED_PLUGIN_CATEGORIES => array(),
        self::ASK_AI_BUTTON              => self::ASK_AI_BUTTON_ADMIN_AND_SITE,
    );

    private ?array $settings = null;

    public function get(): array {
        if ( $this->settings === null ) {
            $saved          = get_option( self::OPTION, array() );
            $this->settings = $this->sanitize( array_merge( self::DEFAULTS, is_array( $saved ) ? $saved : array() ) );
        }

        return $this->settings;
    }

    public function save( array $changes ): array {
        $settings = $this->sanitize( array_merge( $this->get(), array_intersect_key( $changes, self::DEFAULTS ) ) );

        update_option( self::OPTION, $settings );
        $this->settings = $settings;

        return $settings;
    }

    public function is_mcp_access_enabled(): bool {
        return $this->get()[ self::MCP_ACCESS_ENABLED ];
    }

    public function is_area_disabled( string $area ): bool {
        return in_array( $area, $this->get()[ self::DISABLED_AREAS ], true );
    }

    public function is_plugin_category_disabled( string $category ): bool {
        return in_array( $category, $this->get()[ self::DISABLED_PLUGIN_CATEGORIES ], true );
    }

    public function is_ask_ai_button_shown( bool $is_on_site ): bool {
        $ask_ai_button = $this->get()[ self::ASK_AI_BUTTON ];

        return $is_on_site ? $ask_ai_button === self::ASK_AI_BUTTON_ADMIN_AND_SITE : $ask_ai_button !== self::ASK_AI_BUTTON_OFF;
    }

    private function sanitize( array $settings ): array {
        $ask_ai_button = (string) $settings[ self::ASK_AI_BUTTON ];

        return array(
            self::MCP_ACCESS_ENABLED         => (bool) $settings[ self::MCP_ACCESS_ENABLED ],
            self::DISABLED_AREAS             => $this->sanitize_keys( $settings[ self::DISABLED_AREAS ] ),
            self::DISABLED_PLUGIN_CATEGORIES => $this->sanitize_keys( $settings[ self::DISABLED_PLUGIN_CATEGORIES ] ),
            self::ASK_AI_BUTTON              => in_array( $ask_ai_button, self::ASK_AI_BUTTON_OPTIONS, true ) ? $ask_ai_button : self::DEFAULTS[ self::ASK_AI_BUTTON ],
        );
    }

    private function sanitize_keys( mixed $keys ): array {
        if ( ! is_array( $keys ) ) {
            return array();
        }

        return array_values( array_unique( array_filter( array_map( 'sanitize_key', array_map( 'strval', $keys ) ) ) ) );
    }
}
