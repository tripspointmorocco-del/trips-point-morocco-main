<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * @link       https://hostinger.com
 * @since      1.0.0
 *
 * @package    Hostinger_Ai_Assistant
 * @subpackage Hostinger_Ai_Assistant/admin
 */

use Hostinger\AiAssistant\AiSuite\AiSuitePage;
use Hostinger\AiAssistant\Hosting\SiteUrlRepository;
use Hostinger\AiAssistant\Settings\SettingsRepository;
use Hostinger\WpHelper\Utils;

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    Hostinger_Ai_Assistant
 * @subpackage Hostinger_Ai_Assistant/admin
 * @author     Hostinger <info@hostinger.com>
 */
class Hostinger_Ai_Assistant_Admin {
    /**
     * The ID of this plugin.
     *
     * @since    1.0.0
     * @access   private
     * @var      string $plugin_name The ID of this plugin.
     */
    private string $plugin_name;

    /**
     * The version of this plugin.
     *
     * @since    1.0.0
     * @access   private
     * @var      string $version The current version of this plugin.
     */
    private string $version;
    private array $module_scripts = array();

    /**
     * Initialize the class and set its properties.
     *
     * @param string $plugin_name The name of this plugin.
     * @param string $version The version of this plugin.
     *
     * @since    1.0.0
     */
    public function __construct( string $plugin_name, string $version ) {
        $this->plugin_name = $plugin_name;
        $this->version     = $version;

        add_filter( 'script_loader_tag', array( $this, 'add_module_type_to_scripts' ), 10, 3 );
    }

    public function add_module_type_to_scripts( string $tag, string $handle, string $src ): string {
        if ( in_array( $handle, $this->module_scripts, true ) ) {
            $tag = str_replace( '<script ', '<script type="module" ', $tag );
        }

        return $tag;
    }

    /**
     * Register the stylesheets for the admin area.
     *
     * @since    1.0.0
     */
    public function enqueue_styles(): void {
        if ( class_exists( 'WooCommerce' ) ) {
            wp_enqueue_style( 'hostinger_ai_assistant_woo_styles', HOSTINGER_AI_ASSISTANT_ASSETS_URL . '/css/hostinger-woo-requests.min.css', array(), $this->version, 'all' );
        }
    }

    /**
     * Register the JavaScript for the admin area.
     *
     * @since    1.0.0
     */
    public function enqueue_scripts(): void {
        if ( class_exists( 'WooCommerce' ) ) {
            wp_enqueue_script(
                'hostinger_ai_assistant_woo_requests',
                HOSTINGER_AI_ASSISTANT_ASSETS_URL . '/js/hostinger-woo-requests.min.js',
                array(
                    'jquery',
                    'wp-i18n',
                ),
                $this->version,
                array( 'in_footer' => false )
            );
            $this->module_scripts[] = 'hostinger_ai_assistant_woo_requests';
        }

        $this->enqueue_chatbot();
    }

    public function enqueue_custom_editor_assets(): void {
        $translations  = new Hostinger_Frontend_Translations();
        $global_params = array_merge(
            $translations->get_frontend_translations(),
            array(
                'tabUrl' => AiSuitePage::get_url( AiSuitePage::CONTENT_WRITER_ROUTE ),
            )
        );

        wp_enqueue_script(
            'custom-link-in-toolbar',
            HOSTINGER_AI_ASSISTANT_ASSETS_URL . '/js/hostinger-buttons.js',
            array(
                'jquery',
                'wp-blocks',
                'wp-dom',
                'wp-i18n',
            ),
            $this->version,
            false
        );
        wp_set_script_translations( 'custom-link-in-toolbar', 'hostinger-ai-assistant' );
        wp_localize_script( 'custom-link-in-toolbar', 'hostingerAiAssistant', $global_params );
    }

    public function add_admin_bar_item( array $menu_items ): array {
        if ( ! current_user_can( AiSuitePage::CAPABILITY ) ) {
            return $menu_items;
        }

        $menu_items[] = array(
            'id'    => 'hostinger-ai-assistant-ai-suite',
            'title' => esc_html__( 'AI Suite', 'hostinger-ai-assistant' ),
            'href'  => AiSuitePage::get_url(),
        );

        return $menu_items;
    }

    public function enqueue_chatbot(): void {
        if ( empty( Utils::getApiToken() ) || ! ( new SettingsRepository() )->is_ask_ai_button_shown( ! is_admin() ) ) {
            return;
        }

        $translations = new Hostinger_Frontend_Translations();

        wp_enqueue_style(
            'hostinger_chatbot_vendor',
            HOSTINGER_AI_ASSISTANT_ASSETS_URL . '/css/chatbot-widget-vendor.min.css',
            array(),
            $this->version,
            'all'
        );

        wp_enqueue_style(
            'hostinger_chatbot',
            HOSTINGER_AI_ASSISTANT_ASSETS_URL . '/css/hostinger-chatbot.min.css',
            array( 'hostinger_chatbot_vendor' ),
            $this->version,
            'all'
        );

        wp_enqueue_script(
            'hostinger_chatbot',
            HOSTINGER_AI_ASSISTANT_ASSETS_URL . '/js/hostinger-chatbot.min.js',
            array(
                'jquery',
                'wp-i18n',
            ),
            $this->version,
            array( 'strategy' => 'defer' )
        );
        $this->module_scripts[] = 'hostinger_chatbot';

        $user                = wp_get_current_user();
        $locale              = get_user_locale();
        $site_url_repository = new SiteUrlRepository();

        wp_localize_script(
            'hostinger_chatbot',
            'hostingerChatbot',
            array_merge(
                $translations->get_chatbot_translations(),
                array(
                    'nonce'                  => wp_create_nonce( 'wp_rest' ),
                    'chatbot_uri'            => esc_url_raw( rest_url() ),
                    'ajax_nonce'             => wp_create_nonce( 'updates' ),
                    'admin_url'              => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
                    'user_id'                => ! empty( $user->ID ) ? $user->ID : 0,
                    'language'               => $locale,
                    'wordpress_auth_enabled' => $this->is_wordpress_auth_enabled() ? '1' : '0',
                    'is_https'               => $site_url_repository->is_https() ? '1' : '0',
                )
            )
        );
    }

    private function is_wordpress_auth_enabled(): bool {
        return current_user_can( 'manage_options' );
    }

    public function enqueue_chatbot_on_frontend(): void {
        if ( ! Hostinger_Ai_Assistant_Helper::should_load_frontend_chatbot() ) {
            return;
        }

        $this->enqueue_chatbot();
    }
}
