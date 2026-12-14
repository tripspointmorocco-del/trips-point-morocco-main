<?php

namespace Hostinger\AiAssistant\Mcp\Abilities\Tools;

use Hostinger\AiAssistant\Mcp\Abilities\Tools\GlobalStyles\HostingerThemeColors;
use Hostinger\AiAssistant\Mcp\Abilities\Tools\GlobalStyles\UserGlobalStyles;
use WP_Error;
use WP_Theme_JSON_Resolver;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class GlobalStylesTools {
    private const CUSTOMIZER_TOOL = 'hostinger-ai/customizer-settings-search';

    private const ORIGINS = array( 'default', 'theme', 'custom' );

    private const ELEMENTOR_HINT = 'Pages built with Elementor take their colors and fonts from the Elementor kit instead.';

    private HostingerThemeColors $theme_colors;

    private UserGlobalStyles $user_styles;

    public function __construct( ?HostingerThemeColors $theme_colors = null, ?UserGlobalStyles $user_styles = null ) {
        $this->theme_colors = $theme_colors ?? new HostingerThemeColors();
        $this->user_styles  = $user_styles ?? new UserGlobalStyles();
    }

    public function register(): void {
        wp_register_ability(
            'hostinger-ai/global-styles-get',
            array(
                'label'               => __( 'Get Global Styles', 'hostinger-ai-assistant' ),
                'description'         => 'Get the site-wide design of a block theme: the color palette (slug, name, color and the origin that set it), font families, font sizes and top-level styles. Use before changing site colors or fonts, to find the palette slug that holds the color to change, since slugs differ per theme. When `colors_managed_by_hostinger_ai_theme` is true, palette changes go to the Hostinger AI theme color settings, where `color3` is the main color. ' . self::ELEMENTOR_HINT,
                'category'            => 'hostinger-ai-assistant',
                'input_schema'        => array(
                    'type' => 'object',
                ),
                'execute_callback'    => array( $this, 'get_global_styles' ),
                'permission_callback' => array( $this, 'can_manage' ),
                'meta'                => $this->get_meta(
                    array(
                        'readOnlyHint'  => true,
                        'openWorldHint' => false,
                    )
                ),
            )
        );

        wp_register_ability(
            'hostinger-ai/global-styles-update',
            array(
                'label'               => __( 'Update Global Styles', 'hostinger-ai-assistant' ),
                'description'         => 'Change the site-wide design of a block theme: palette colors by slug, and global `styles` or `settings` in theme.json format. Only the palette slugs and keys you pass change; everything else is kept. Use when asked to change the main, background or text color, or site-wide fonts and spacing. ' . self::ELEMENTOR_HINT . ' Needs `palette` slugs from `hostinger-ai/global-styles-get`.',
                'category'            => 'hostinger-ai-assistant',
                'input_schema'        => array(
                    'type'       => 'object',
                    'properties' => array(
                        'palette'  => array(
                            'type'                 => 'object',
                            'description'          => 'Palette slug to hex color, e.g. {"accent-1": "#1E40AF"}.',
                            'additionalProperties' => array( 'type' => 'string' ),
                        ),
                        'styles'   => array(
                            'type'        => 'object',
                            'description' => 'Partial theme.json `styles`, merged into the current ones, e.g. {"typography": {"fontSize": "18px"}}.',
                        ),
                        'settings' => array(
                            'type'        => 'object',
                            'description' => 'Partial theme.json `settings`, merged into the current ones. Use `palette` for palette colors.',
                        ),
                    ),
                ),
                'execute_callback'    => array( $this, 'update_global_styles' ),
                'permission_callback' => array( $this, 'can_manage' ),
                'meta'                => $this->get_meta(
                    array(
                        'readOnlyHint'    => false,
                        'destructiveHint' => false,
                        'idempotentHint'  => true,
                        'openWorldHint'   => false,
                    )
                ),
            )
        );
    }

    public function can_manage(): bool {
        return current_user_can( 'manage_options' );
    }

    public function get_global_styles(): WP_Error|array {
        $theme_error = $this->check_theme();

        if ( $theme_error !== null ) {
            return $theme_error;
        }

        $merged   = WP_Theme_JSON_Resolver::get_merged_data();
        $settings = $merged->get_settings();
        $styles   = $merged->get_raw_data()['styles'] ?? array();

        return array(
            'theme'                                => get_stylesheet(),
            'user_global_styles_id'                => $this->user_styles->get_post_id(),
            'colors_managed_by_hostinger_ai_theme' => $this->theme_colors->manages_palette(),
            'palette'                              => array_values( $this->get_palette( $settings ) ),
            'font_families'                        => array_values( $this->get_presets( $settings, array( 'typography', 'fontFamilies' ), 'fontFamily', true ) ),
            'font_sizes'                           => array_values( $this->get_presets( $settings, array( 'typography', 'fontSizes' ), 'size', $this->shows_defaults( $settings, 'typography', 'defaultFontSizes' ) ) ),
            'styles'                               => array_diff_key( $styles, array( 'blocks' => true ) ),
        );
    }

    public function update_global_styles( array $input ): WP_Error|array {
        $palette  = (array) ( $input['palette'] ?? array() );
        $styles   = (array) ( $input['styles'] ?? array() );
        $settings = (array) ( $input['settings'] ?? array() );
        $error    = $this->check_theme() ?? $this->theme_colors->check( $palette ) ?? $this->check_update( $palette, $styles, $settings );

        if ( $error !== null ) {
            return $error;
        }

        $theme_palette = $this->theme_colors->take_palette( $palette );
        $user_palette  = array_diff_key( $palette, $theme_palette );
        $error         = $this->save_theme_palette( $theme_palette ) ?? $this->save_user_styles( $user_palette, $styles, $settings, $theme_palette );

        if ( $error !== null ) {
            return $error;
        }

        $updated = array(
            'hostinger_ai_theme_colors' => array_keys( $theme_palette ),
            'user_global_styles'        => array_keys( array_filter( $user_palette + compact( 'styles', 'settings' ) ) ),
        );

        return array_merge( array( 'updated' => $updated ), $this->get_global_styles() );
    }

    private function check_theme(): ?WP_Error {
        if ( wp_is_block_theme() ) {
            return null;
        }

        $message = __( 'The active theme is a classic theme, so it has no global styles. Its design is set in the Customizer.', 'hostinger-ai-assistant' );

        if ( wp_has_ability( self::CUSTOMIZER_TOOL ) ) {
            /* translators: %s: name of the tool that lists Customizer settings */
            $message = sprintf( __( 'The active theme is a classic theme, so it has no global styles. Change its design with %s instead.', 'hostinger-ai-assistant' ), self::CUSTOMIZER_TOOL );
        }

        return new WP_Error( 'theme_not_block', $message, array( 'status' => 400 ) );
    }

    private function check_update( array $palette, array $styles, array $settings ): ?WP_Error {
        if ( empty( $palette ) && empty( $styles ) && empty( $settings ) ) {
            return new WP_Error( 'no_changes', __( 'Pass `palette`, `styles` or `settings` to change.', 'hostinger-ai-assistant' ), array( 'status' => 400 ) );
        }

        foreach ( $palette as $slug => $color ) {
            if ( ! is_string( $color ) || empty( sanitize_hex_color( $color ) ) ) {
                /* translators: 1: palette slug, 2: color value */
                return new WP_Error( 'invalid_color', sprintf( __( 'The color for %1$s must be a hex color such as #1E40AF, got %2$s.', 'hostinger-ai-assistant' ), $slug, wp_json_encode( $color ) ), array( 'status' => 400 ) );
            }
        }

        $known      = array_keys( $this->get_palette( WP_Theme_JSON_Resolver::get_merged_data()->get_settings() ) );
        $user_slugs = array_keys( array_diff_key( $palette, $this->theme_colors->take_palette( $palette ) ) );
        $unknown    = array_diff( array_map( 'strval', $user_slugs ), $known );

        if ( empty( $unknown ) ) {
            return null;
        }

        /* translators: 1: unknown palette slugs, 2: palette slugs of the active theme */
        $message = sprintf( __( 'Unknown palette slug: %1$s. The palette slugs of the active theme are: %2$s.', 'hostinger-ai-assistant' ), implode( ', ', $unknown ), implode( ', ', $known ) );

        return new WP_Error( 'unknown_palette_slug', $message, array( 'status' => 400 ) );
    }

    private function save_user_styles( array $palette, array $styles, array $settings, array $theme_palette ): ?WP_Error {
        $known   = $this->get_palette( WP_Theme_JSON_Resolver::get_merged_data()->get_settings() );
        $presets = array();

        foreach ( $palette as $slug => $color ) {
            $presets[] = array_merge( $known[ $slug ], array( 'color' => $color ) );
        }

        return $this->user_styles->update( $settings, $styles, $presets, $this->theme_colors->is_theme_active(), $this->theme_colors->expand_to_shared_slugs( $theme_palette ) );
    }

    private function save_theme_palette( array $palette ): ?WP_Error {
        if ( empty( $palette ) ) {
            return null;
        }

        return $this->theme_colors->set( $palette );
    }

    private function get_meta( array $annotations ): array {
        return array(
            'show_in_rest' => true,
            'mcp'          => array(
                'public' => true,
                'type'   => 'tool',
            ),
            'annotations'  => $annotations,
        );
    }

    private function get_palette( array $settings ): array {
        return $this->get_presets( $settings, array( 'color', 'palette' ), 'color', $this->shows_defaults( $settings, 'color', 'defaultPalette' ) );
    }

    private function shows_defaults( array $settings, string $section, string $flag ): bool {
        return ( $settings[ $section ][ $flag ] ?? true ) !== false;
    }

    private function get_presets( array $settings, array $path, string $value_key, bool $include_default ): array {
        $by_origin = _wp_array_get( $settings, $path, array() );
        $presets   = array();

        foreach ( self::ORIGINS as $origin ) {
            if ( ( $origin === 'default' && ! $include_default ) || ! is_array( $by_origin[ $origin ] ?? null ) ) {
                continue;
            }

            foreach ( $by_origin[ $origin ] as $preset ) {
                if ( ! isset( $preset['slug'] ) ) {
                    continue;
                }

                $presets[ $preset['slug'] ] = array(
                    'slug'     => $preset['slug'],
                    'name'     => $preset['name'] ?? $preset['slug'],
                    $value_key => $preset[ $value_key ] ?? null,
                    'origin'   => $origin,
                );
            }
        }

        return $presets;
    }
}
