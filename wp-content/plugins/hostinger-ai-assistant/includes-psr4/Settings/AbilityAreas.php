<?php

namespace Hostinger\AiAssistant\Settings;

use Hostinger\AiAssistant\Mcp\Abilities\AbilityCatalog;
use WP_Ability;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

/**
 * Groups the abilities the MCP server can expose: this plugin's own into areas by their name, and
 * every other plugin's into one group per ability category. New abilities land in a group by
 * themselves, so nothing has to be listed by hand when a plugin adds one.
 */
class AbilityAreas {
    public const SITE_INFORMATION   = 'site_information';
    public const CONTENT            = 'content';
    public const MEDIA              = 'media';
    public const DESIGN             = 'design';
    public const PLUGINS_AND_THEMES = 'plugins_and_themes';
    public const STORE              = 'store';
    public const USERS              = 'users';
    public const SITE_SETTINGS      = 'site_settings';
    public const SEO                = 'seo';
    public const PERFORMANCE        = 'performance';
    public const OTHER              = 'other';

    public const AREAS = array(
        self::SITE_INFORMATION,
        self::CONTENT,
        self::MEDIA,
        self::DESIGN,
        self::PLUGINS_AND_THEMES,
        self::STORE,
        self::USERS,
        self::SITE_SETTINGS,
        self::SEO,
        self::PERFORMANCE,
        self::OTHER,
    );

    public const LOCKED_AREAS = array( self::SITE_INFORMATION );

    public const SENSITIVE_AREAS = array( self::USERS );

    private const OWN_NAMESPACE = 'hostinger-ai/';

    private const PREFIX_AREAS = array(
        'site'        => self::SITE_INFORMATION,
        'posts'       => self::CONTENT,
        'pages'       => self::CONTENT,
        'categories'  => self::CONTENT,
        'tags'        => self::CONTENT,
        'revisions'   => self::CONTENT,
        'comments'    => self::CONTENT,
        'cpt'         => self::CONTENT,
        'media'       => self::MEDIA,
        'menu'        => self::DESIGN,
        'menus'       => self::DESIGN,
        'navigations' => self::DESIGN,
        'template'    => self::DESIGN,
        'templates'   => self::DESIGN,
        'global'      => self::DESIGN,
        'elementor'   => self::DESIGN,
        'plugins'     => self::PLUGINS_AND_THEMES,
        'themes'      => self::PLUGINS_AND_THEMES,
        'hostinger'   => self::PLUGINS_AND_THEMES,
        'wc'          => self::STORE,
        'users'       => self::USERS,
        'wp'          => self::SITE_SETTINGS,
        'seo'         => self::SEO,
        'litespeed'   => self::PERFORMANCE,
    );

    private PluginCategoryTracker $tracker;

    public function __construct( PluginCategoryTracker $tracker ) {
        $this->tracker = $tracker;
    }

    public static function get_toggleable_areas(): array {
        return array_values( array_diff( self::AREAS, self::LOCKED_AREAS ) );
    }

    public function get_area( WP_Ability $ability ): string {
        return $this->get_area_by_name( $ability->get_name(), AbilityCatalog::get_mcp_type( $ability ) );
    }

    public function get_area_by_name( string $name, string $mcp_type ): string {
        $name   = str_starts_with( $name, self::OWN_NAMESPACE ) ? substr( $name, strlen( self::OWN_NAMESPACE ) ) : $name;
        $prefix = strtok( $name, '-' );

        if ( isset( self::PREFIX_AREAS[ $prefix ] ) ) {
            return self::PREFIX_AREAS[ $prefix ];
        }

        return $mcp_type === AbilityCatalog::MCP_TYPE_RESOURCE ? self::SITE_INFORMATION : self::OTHER;
    }

    /**
     * @return array<int, array{key: string, label: string, description: string, is_locked: bool, is_sensitive: bool, abilities: array}>
     */
    public function get_areas(): array {
        $grouped = array_fill_keys( self::AREAS, array() );

        foreach ( $this->get_abilities() as $ability ) {
            if ( AbilityCatalog::is_own_ability( $ability ) ) {
                $grouped[ $this->get_area( $ability ) ][] = $this->describe_ability( $ability );
            }
        }

        $labels = $this->get_area_labels();
        $areas  = array();

        foreach ( $grouped as $key => $abilities ) {
            if ( empty( $abilities ) ) {
                continue;
            }

            $areas[] = array(
                'key'          => $key,
                'label'        => $labels[ $key ]['label'],
                'description'  => $labels[ $key ]['description'],
                'is_locked'    => in_array( $key, self::LOCKED_AREAS, true ),
                'is_sensitive' => in_array( $key, self::SENSITIVE_AREAS, true ),
                'abilities'    => $abilities,
            );
        }

        return $areas;
    }

    /**
     * @return array<int, array{category: string, label: string, description: string, is_new: bool, abilities: array}>
     */
    public function get_plugin_groups(): array {
        $grouped = array();

        foreach ( $this->get_abilities() as $ability ) {
            if ( AbilityCatalog::is_other_plugin_ability( $ability ) ) {
                $grouped[ $ability->get_category() ][] = $this->describe_ability( $ability );
            }
        }

        $groups = array();

        foreach ( $grouped as $slug => $abilities ) {
            $category = function_exists( 'wp_get_ability_category' ) ? wp_get_ability_category( $slug ) : null;

            $groups[] = array(
                'category'    => $slug,
                'label'       => $category ? $category->get_label() : $slug,
                'description' => $category ? $category->get_description() : '',
                'abilities'   => $abilities,
            );
        }

        usort( $groups, fn ( array $first, array $second ) => strcasecmp( $first['label'], $second['label'] ) );

        return $this->tracker->mark_new( $groups );
    }

    /**
     * @return WP_Ability[]
     */
    private function get_abilities(): array {
        if ( ! function_exists( 'wp_get_abilities' ) ) {
            return array();
        }

        return wp_get_abilities();
    }

    private function describe_ability( WP_Ability $ability ): array {
        return array(
            'name'  => $ability->get_name(),
            'label' => $ability->get_label(),
        );
    }

    private function get_area_labels(): array {
        return array(
            self::SITE_INFORMATION   => array(
                'label'       => __( 'Site information', 'hostinger-ai-assistant' ),
                'description' => __( 'Site name, URL and what\'s installed. Tools need this to recognize your site.', 'hostinger-ai-assistant' ),
            ),
            self::CONTENT            => array(
                'label'       => __( 'Content', 'hostinger-ai-assistant' ),
                'description' => __( 'Posts, pages, categories, tags, comments and revisions.', 'hostinger-ai-assistant' ),
            ),
            self::MEDIA              => array(
                'label'       => __( 'Media library', 'hostinger-ai-assistant' ),
                'description' => __( 'Upload, browse and organize images and files.', 'hostinger-ai-assistant' ),
            ),
            self::DESIGN             => array(
                'label'       => __( 'Design and navigation', 'hostinger-ai-assistant' ),
                'description' => __( 'Elementor pages, menus and template parts.', 'hostinger-ai-assistant' ),
            ),
            self::PLUGINS_AND_THEMES => array(
                'label'       => __( 'Plugins and themes', 'hostinger-ai-assistant' ),
                'description' => __( 'Install, activate and update plugins and themes.', 'hostinger-ai-assistant' ),
            ),
            self::STORE              => array(
                'label'       => __( 'Store', 'hostinger-ai-assistant' ),
                'description' => __( 'WooCommerce products, orders and coupons.', 'hostinger-ai-assistant' ),
            ),
            self::USERS              => array(
                'label'       => __( 'Users', 'hostinger-ai-assistant' ),
                'description' => __( 'Accounts and roles, including email addresses and creating admins.', 'hostinger-ai-assistant' ),
            ),
            self::SITE_SETTINGS      => array(
                'label'       => __( 'Site settings', 'hostinger-ai-assistant' ),
                'description' => __( 'Site title, timezone and general configuration.', 'hostinger-ai-assistant' ),
            ),
            self::SEO                => array(
                'label'       => __( 'SEO', 'hostinger-ai-assistant' ),
                'description' => __( 'Titles, meta descriptions and SEO audits.', 'hostinger-ai-assistant' ),
            ),
            self::PERFORMANCE        => array(
                'label'       => __( 'Performance', 'hostinger-ai-assistant' ),
                'description' => __( 'Caching and speed tools.', 'hostinger-ai-assistant' ),
            ),
            self::OTHER              => array(
                'label'       => __( 'Other', 'hostinger-ai-assistant' ),
                'description' => __( 'Other abilities from this plugin.', 'hostinger-ai-assistant' ),
            ),
        );
    }
}
