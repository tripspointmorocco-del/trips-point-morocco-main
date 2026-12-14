<?php

namespace Hostinger\AiAssistant\AiSuite;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class AiSuitePage {
    public const MENU_SLUG           = 'hostinger-ai-suite';
    public const CAPABILITY          = 'publish_posts';
    public const SETTINGS_CAPABILITY = 'manage_options';
    public const MOUNT_ID            = 'hostinger-ai-suite-app';

    public const LEGACY_MENU_SLUG = 'hostinger-ai-assistant';

    public const CONTENT_WRITER_ROUTE = '/ai-content-writer';

    private const MENU_ORDER = 10;

    public function init(): void {
        add_filter( 'hostinger_menu_subpages', array( $this, 'add_menu_item' ), 40 );
        add_action( 'admin_page_access_denied', array( $this, 'redirect_legacy_page' ) );
    }

    public function add_menu_item( array $submenus ): array {
        $submenus[] = array(
            'page_title' => __( 'AI Suite', 'hostinger-ai-assistant' ),
            'menu_title' => __( 'AI Suite', 'hostinger-ai-assistant' ),
            'capability' => self::CAPABILITY,
            'menu_slug'  => self::MENU_SLUG,
            'callback'   => array( $this, 'render' ),
            'menu_order' => self::MENU_ORDER,
        );

        return $submenus;
    }

    public function redirect_legacy_page(): void {
        $page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

        if ( $page !== self::LEGACY_MENU_SLUG ) {
            return;
        }

        wp_safe_redirect( self::get_url( self::CONTENT_WRITER_ROUTE ) );
        exit;
    }

    public function render(): void {
        if ( ! current_user_can( self::CAPABILITY ) ) {
            wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'hostinger-ai-assistant' ), '', array( 'response' => 403 ) );
        }

        echo '<div id="' . esc_attr( self::MOUNT_ID ) . '"></div>';
    }

    public function is_current_page(): bool {
        $page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

        return $page === self::MENU_SLUG;
    }

    public static function get_url( string $route = '' ): string {
        $url = admin_url( 'admin.php?page=' . self::MENU_SLUG );

        return $route === '' ? $url : $url . '#' . $route;
    }
}
