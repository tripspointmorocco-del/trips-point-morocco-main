<?php

namespace Hostinger\AiAssistant\Mcp\Abilities\Tools\GlobalStyles;

use WP_Error;
use WP_REST_Request;
use WP_Theme_JSON_Resolver;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class UserGlobalStyles {
    public function get_post_id(): ?int {
        $post = $this->get_post();

        return empty( $post['ID'] ) ? null : (int) $post['ID'];
    }

    /**
     * Each preset is {slug, name, color, origin}. A theme-origin color is written to the custom origin
     * when the theme keeps its palette elsewhere, so no stale copy of the theme palette is stored.
     * Synced colors replace the color of user entries that already hold one of those slugs.
     **/
    public function update( array $settings, array $styles, array $presets, bool $theme_palette_is_managed, array $synced_colors = array() ): ?WP_Error {
        $config  = $this->get_config();
        $current = $this->get_palette( $config['settings'] );
        $palette = $this->sync_colors( $current, $synced_colors );

        if ( empty( $settings ) && empty( $styles ) && empty( $presets ) && $palette === $current ) {
            return null;
        }

        $settings = $this->merge( $config['settings'], $settings );
        $merged   = WP_Theme_JSON_Resolver::get_merged_data()->get_settings()['color']['palette'] ?? array();
        $palette  = $this->sync_colors( $this->get_palette( $settings ), $synced_colors );

        foreach ( $presets as $preset ) {
            $origin             = $preset['origin'] === 'theme' && $theme_palette_is_managed ? 'custom' : $preset['origin'];
            $entries            = $palette[ $origin ] ?? $merged[ $origin ] ?? array();
            $palette[ $origin ] = $this->set_color( $entries, $preset );
        }

        if ( ! empty( $palette ) ) {
            $settings['color']['palette'] = $palette;
        }

        return $this->save( $settings, $this->merge( $config['styles'], $styles ) );
    }

    private function get_post(): array {
        return WP_Theme_JSON_Resolver::get_user_data_from_wp_global_styles( wp_get_theme() );
    }

    private function get_config(): array {
        $config = json_decode( $this->get_post()['post_content'] ?? '', true );

        return array(
            'settings' => is_array( $config['settings'] ?? null ) ? $config['settings'] : array(),
            'styles'   => is_array( $config['styles'] ?? null ) ? $config['styles'] : array(),
        );
    }

    private function get_palette( array $settings ): array {
        $palette = $settings['color']['palette'] ?? array();

        if ( ! is_array( $palette ) ) {
            return array();
        }

        return array_is_list( $palette ) && ! empty( $palette ) ? array( 'custom' => $palette ) : $palette;
    }

    private function sync_colors( array $palette, array $colors ): array {
        foreach ( $palette as $origin => $entries ) {
            foreach ( (array) $entries as $index => $entry ) {
                if ( isset( $colors[ $entry['slug'] ?? '' ] ) ) {
                    $palette[ $origin ][ $index ]['color'] = $colors[ $entry['slug'] ];
                }
            }
        }

        return $palette;
    }

    private function set_color( array $entries, array $preset ): array {
        foreach ( $entries as $index => $entry ) {
            if ( ( $entry['slug'] ?? null ) === $preset['slug'] ) {
                $entries[ $index ]['color'] = $preset['color'];

                return $entries;
            }
        }

        $entries[] = array(
            'slug'  => $preset['slug'],
            'name'  => $preset['name'],
            'color' => $preset['color'],
        );

        return $entries;
    }

    private function merge( array $current, array $changes ): array {
        foreach ( $changes as $key => $value ) {
            $current[ $key ] = is_array( $value ) && ! array_is_list( $value ) && is_array( $current[ $key ] ?? null ) ? $this->merge( $current[ $key ], $value ) : $value;
        }

        return $current;
    }

    private function save( array $settings, array $styles ): ?WP_Error {
        $post_id = WP_Theme_JSON_Resolver::get_user_global_styles_post_id();

        if ( empty( $post_id ) ) {
            return new WP_Error( 'global_styles_not_found', __( 'Could not find or create the global styles of the active theme.', 'hostinger-ai-assistant' ), array( 'status' => 500 ) );
        }

        $request = new WP_REST_Request( 'POST', '/wp/v2/global-styles/' . $post_id );
        $config  = array(
            'settings' => $settings,
            'styles'   => $styles,
        );

        foreach ( array_filter( $config ) as $key => $value ) {
            $request->set_param( $key, $value );
        }

        $response = rest_do_request( $request );

        if ( $response->is_error() ) {
            return $response->as_error();
        }

        wp_clean_theme_json_cache();

        return null;
    }
}
