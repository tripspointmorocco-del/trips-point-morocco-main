<?php
/**
 * Restore the TPM blocks used by existing homepage patterns.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function tpm9_register_home_blocks() {
    $script = 'tpm9-home-blocks-editor';
    wp_register_script( $script, get_theme_file_uri( 'assets/js/home-blocks-editor.js' ), array(
        'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render',
    ), tpm9_asset_version( 'assets/js/home-blocks-editor.js' ), true );

    $definitions = array(
        'hero' => array( __( 'Homepage hero', 'mde' ), array(
            'ids'         => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'default' => array() ),
            'autoplay'    => array( 'type' => 'boolean', 'default' => true ),
            'interval'    => array( 'type' => 'integer', 'default' => 6500 ),
            'scrollLabel' => array( 'type' => 'string', 'default' => 'Scroll' ),
            'finder'      => array( 'type' => 'boolean', 'default' => false ),
            'align'       => array( 'type' => 'string' ),
        ) ),
        'icon' => array( __( 'Trips Point icon', 'mde' ), array(
            'name'      => array( 'type' => 'string', 'default' => 'sun' ),
            'size'      => array( 'type' => 'integer', 'default' => 20 ),
            'className' => array( 'type' => 'string' ),
        ) ),
        'rating-summary' => array( __( 'Rating summary', 'mde' ), array(
            'format'        => array( 'type' => 'string', 'enum' => array( 'badge', 'trust' ), 'default' => 'badge' ),
            'fallbackTitle' => array( 'type' => 'string', 'default' => '' ),
            'fallbackText'  => array( 'type' => 'string', 'default' => '' ),
        ) ),
        'tour-explorer' => array( __( 'Tour explorer', 'mde' ), array(
            'perTab' => array( 'type' => 'integer', 'default' => 3 ),
        ) ),
        'tour-count' => array( __( 'Tour count', 'mde' ), array(
            'className' => array( 'type' => 'string' ),
        ) ),
        'section' => array( __( 'Conditional section', 'mde' ), array(
            'requires' => array( 'type' => 'string', 'enum' => array( 'reviews', 'faq', 'posts' ), 'default' => 'posts' ),
        ) ),
        'tour-reviews' => array( __( 'Tour reviews', 'mde' ), array(
            'count' => array( 'type' => 'integer', 'default' => 3 ),
        ) ),
        'site-brand' => array( __( 'Site logo and name', 'mde' ), array(
            'light' => array( 'type' => 'boolean', 'default' => false ),
        ) ),
        'primary-menu' => array( __( 'Main menu', 'mde' ), array(
            'links' => array( 'type' => 'string', 'default' => '' ),
        ) ),
        'header-actions' => array( __( 'Header buttons (language, book now, menu button)', 'mde' ), array() ),
        'language-switcher' => array( __( 'Language switcher', 'mde' ), array(
            'heading' => array( 'type' => 'boolean', 'default' => false ),
        ) ),
        'footer-links' => array( __( 'Footer links (from Appearance → Menus)', 'mde' ), array(
            'location' => array( 'type' => 'string', 'enum' => array( 'footer_tours', 'footer_trips', 'footer_links' ), 'default' => 'footer_links' ),
        ) ),
        'latest-guides' => array( __( 'Latest travel guides', 'mde' ), array(
            'count' => array( 'type' => 'integer', 'default' => 3 ),
        ) ),
        'faq' => array( __( 'Tour FAQs', 'mde' ), array(
            'count' => array( 'type' => 'integer', 'default' => 7 ),
        ) ),
    );

    $editor = array();
    foreach ( $definitions as $slug => list( $title, $attributes ) ) {
        $name = 'tpm/' . $slug;
        if ( WP_Block_Type_Registry::get_instance()->is_registered( $name ) ) {
            continue;
        }
        $settings = array(
            'api_version' => 3,
            'title'       => $title,
            'category'    => 'theme',
            'attributes'  => $attributes,
            'supports'    => array( 'html' => false ),
        );
        if ( 'hero' === $slug ) {
            $settings['supports']['align'] = array( 'wide', 'full' );
        }
        register_block_type( $name, $settings + array(
            'editor_script'   => $script,
            'render_callback' => static function ( $attrs, $content ) use ( $slug ) {
                return tpm9_render_home_block( $slug, $attrs, $content );
            },
        ) );
        $editor[ $name ] = $settings;
    }

    wp_add_inline_script( $script, 'window.TPM9HomeBlocks = ' . wp_json_encode( array(
        'blocks' => $editor,
        'icons'  => array_keys( tpm9_icon_paths() ),
        'menuLines' => is_admin() ? tpm9_current_menu_lines() : '',
    ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';', 'before' );

    register_block_style( 'core/button', array( 'name' => 'tp-light', 'label' => __( 'Light outline', 'mde' ) ) );
    register_block_style( 'core/button', array( 'name' => 'tp-text', 'label' => __( 'Text link', 'mde' ) ) );
}
add_action( 'init', 'tpm9_register_home_blocks', 50 );

function tpm9_render_home_block( $slug, $attrs, $content ) {
    switch ( $slug ) {
        case 'icon':
            return tpm9_icon( $attrs['name'], min( 128, max( 1, $attrs['size'] ) ), $attrs['className'] ?? '' );
        case 'tour-count':
            $count = tpm9_tour_count(); // distinct tours, as on the archive
            return sprintf( '<span class="%s">%s</span>', esc_attr( $attrs['className'] ?? '' ), esc_html( number_format_i18n( $count ) ) );
        case 'rating-summary':
            $rating = tpm9_site_rating();
            if ( 'trust' !== $attrs['format'] ) {
                return tpm9_rating_html( (float) $rating['average'], (int) $rating['count'] );
            }
            list( $title, $text ) = $rating['count']
                ? tpm9_trust_rating_copy( $rating )
                : array( $attrs['fallbackTitle'], $attrs['fallbackText'] );
            return '<span><strong>' . esc_html( $title ) . '</strong>' . esc_html( $text ) . '</span>';
        case 'section':
            if ( 'reviews' === $attrs['requires'] ) {
                $count = tpm9_site_rating()['count'];
            } else {
                $type  = 'faq' === $attrs['requires'] ? 'mde_faq' : 'post';
                $count = post_type_exists( $type ) ? wp_count_posts( $type )->publish : 0;
            }
            return $count ? $content : '';
        case 'hero':
            $part = 'hero';
            $args = array( 'block' => $attrs + array( 'content' => $content ) );
            break;
        case 'site-brand':
            ob_start();
            tpm9_branding( ! empty( $attrs['light'] ) ? 'tp-brand tp-brand--light' : 'tp-brand', empty( $attrs['light'] ) );
            return (string) ob_get_clean();
        case 'primary-menu':
            ob_start();
            echo '<nav class="tp-header__nav" aria-label="' . esc_attr( get_theme_mod( 'mde_ui_primary_menu', __( 'Primary menu', 'mde' ) ) ) . '">';
            tpm9_primary_menu( 'desktop', (string) ( $attrs['links'] ?? '' ) );
            echo '</nav>';
            return (string) ob_get_clean();
        case 'header-actions':
            ob_start();
            get_template_part( 'template-parts/header/actions' );
            return (string) ob_get_clean();
        case 'language-switcher':
            // The catalog plugin adds its own list to the built-in footer; show the same one here.
            if ( ! empty( $attrs['heading'] ) && function_exists( 'tpm_language_choices' ) ) {
                $label = esc_html( get_theme_mod( 'mde_ui_language', __( 'Language', 'mde' ) ) );
                return '<div class="tp-footer__lang"><h2 class="tp-footer__title">' . $label . '</h2><nav aria-label="' . $label . '">' . tpm_language_choices( 'footer' ) . '</nav></div>';
            }
            ob_start();
            tpm9_language_switcher( 'footer' );
            $html = (string) ob_get_clean();
            if ( empty( $attrs['heading'] ) || '' === trim( $html ) ) {
                return $html;
            }
            return '<div class="wp-block-group tp-footer__lang"><h2 class="wp-block-heading tp-footer__title">' . esc_html( get_theme_mod( 'mde_ui_language', __( 'Language', 'mde' ) ) ) . '</h2>' . $html . '</div>';
        case 'footer-links':
            $items = '';
            foreach ( tpm9_footer_link_items( $attrs['location'] ?? 'footer_links' ) as $item ) {
                $items .= '<li><a href="' . esc_url( $item[1] ) . '">' . esc_html( $item[0] ) . '</a></li>';
            }
            return $items ? '<ul class="wp-block-list tp-footer__links">' . $items . '</ul>' : '';
        case 'latest-guides':
            $posts = get_posts( array(
                'numberposts'         => max( 1, min( 12, absint( $attrs['count'] ?? 3 ) ) ),
                'post_status'         => 'publish',
                'ignore_sticky_posts' => true,
            ) );
            if ( ! $posts ) {
                return '';
            }
            ob_start();
            echo '<div class="tp-grid tp-grid--cards" data-reveal-group>';
            foreach ( $posts as $post ) {
                tpm9_post_card( $post );
            }
            echo '</div>';
            return (string) ob_get_clean();
        case 'tour-explorer':
            $part = 'tours';
            $args = array( 'inner_only' => true, 'count' => $attrs['perTab'] );
            break;
        case 'tour-reviews':
        case 'faq':
            $part = 'faq' === $slug ? 'faq' : 'reviews';
            $args = array( 'inner_only' => true, 'count' => $attrs['count'] );
            break;
        default:
            return '';
    }

    ob_start();
    get_template_part( 'template-parts/home/' . $part, null, $args );
    return (string) ob_get_clean();
}
