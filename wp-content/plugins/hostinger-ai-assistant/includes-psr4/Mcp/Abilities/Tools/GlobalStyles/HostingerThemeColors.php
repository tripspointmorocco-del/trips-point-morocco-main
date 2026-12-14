<?php

namespace Hostinger\AiAssistant\Mcp\Abilities\Tools\GlobalStyles;

use WP_Error;
use WP_REST_Request;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class HostingerThemeColors {
    public const ROUTE = '/hostinger-ai-plugin/v1/set-colors';

    public const OPTION = 'hostinger_ai_colors';

    private const DERIVED_SLUG = 'color2';

    /**
     * Palette slug to `hostinger_ai_colors` key, as in the theme's EnvelopeCustomization::TOKEN_MAPPINGS.
     * `color2` is left out: the theme derives it from `color3` on every save.
     **/
    private const SLUG_TO_COLOR_KEY = array(
        'color1'          => 'color1',
        'color3'          => 'color3',
        'primary'         => 'color3',
        'light'           => 'light',
        'dark'            => 'dark',
        'grey'            => 'grey',
        'page-background' => 'page_background',
        'base'            => 'page_background',
        'surface'         => 'page_background',
        'page-text'       => 'page_text',
        'contrast'        => 'page_text',
        'ink'             => 'page_text',
    );

    public function is_theme_active(): bool {
        return isset( rest_get_server()->get_routes()[ self::ROUTE ] );
    }

    public function manages_palette(): bool {
        return $this->is_theme_active() && ! empty( $this->get_colors()['color1'] );
    }

    public function check( array $palette ): ?WP_Error {
        if ( ! $this->manages_palette() || ! array_key_exists( self::DERIVED_SLUG, $palette ) ) {
            return null;
        }

        return new WP_Error(
            'derived_color',
            __( 'On the Hostinger AI theme, color2 is derived from color3 and cannot be set on its own. Change color3 instead.', 'hostinger-ai-assistant' ),
            array( 'status' => 400 )
        );
    }

    public function take_palette( array $palette ): array {
        if ( ! $this->manages_palette() ) {
            return array();
        }

        return array_intersect_key( $palette, self::SLUG_TO_COLOR_KEY );
    }

    public function expand_to_shared_slugs( array $palette ): array {
        $colors = array();

        foreach ( $palette as $slug => $color ) {
            $colors[ self::SLUG_TO_COLOR_KEY[ $slug ] ] = $color;
        }

        $expanded = array();

        foreach ( self::SLUG_TO_COLOR_KEY as $slug => $key ) {
            if ( isset( $colors[ $key ] ) ) {
                $expanded[ $slug ] = $colors[ $key ];
            }
        }

        return $expanded;
    }

    public function set( array $palette ): ?WP_Error {
        $colors = $this->get_colors();

        foreach ( $palette as $slug => $color ) {
            $colors[ self::SLUG_TO_COLOR_KEY[ $slug ] ] = $color;
        }

        $request = new WP_REST_Request( 'POST', self::ROUTE );
        $request->set_header( 'Content-Type', 'application/json' );
        $request->set_body( wp_json_encode( array( 'colors' => $colors ) ) );

        $response = rest_do_request( $request );

        if ( $response->is_error() ) {
            return $response->as_error();
        }

        $data = (array) $response->get_data();

        if ( empty( $data['data']['colors_set'] ?? $data['colors_set'] ?? false ) ) {
            return new WP_Error( 'colors_not_set', __( 'The Hostinger AI theme did not accept the new colors.', 'hostinger-ai-assistant' ), array( 'status' => 400 ) );
        }

        wp_clean_theme_json_cache();

        return null;
    }

    private function get_colors(): array {
        $colors = get_option( self::OPTION, array() );

        if ( ! is_array( $colors ) ) {
            return array();
        }

        return is_array( $colors['color_palette'] ?? null ) ? $colors['color_palette'] : $colors;
    }
}
