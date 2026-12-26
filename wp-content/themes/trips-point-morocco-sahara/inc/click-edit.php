<?php
/**
 * "Edit visually": the live preview with a pencil on each component (trial: header,
 * homepage hero and footer).
 *
 * A homepage built from blocks keeps its hero text in the page, not in these settings,
 * so its pencil opens the page editor instead.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Whether the homepage hero comes from the Home page's blocks. */
function tpm9_hero_is_blocks() {
    $front = (int) get_option( 'page_on_front' );
    return $front && tpm9_home_uses_blocks( $front );
}

/** Pencil id => array( CSS selector, settings; the first one is opened on click ). */
function tpm9_click_targets() {
    $targets = array(
        'brand'          => array( '.tp-header .tp-brand', array( 'blogname' ) ),
        'book'           => array( '.tp-header__book', array( 'mde_book_label', 'mde_book_url' ) ),
        'footer_about'   => array( '.tp-footer__about', array( 'mde_footer_about' ) ),
        'footer_contact' => array( '.tp-footer__contact', array( 'mde_phone', 'mde_email', 'mde_address', 'mde_hours' ) ),
        'footer_social'  => array( '.tp-footer__social', array( 'mde_facebook', 'mde_instagram', 'mde_youtube', 'mde_tripadvisor' ) ),
        'footer_rights'  => array( '.tp-footer__copy', array( 'mde_footer_rights', 'mde_license' ) ),
    );
    if ( ! tpm9_hero_is_blocks() ) {
        $targets += array(
            'hero_photo'   => array( '.tp-hero__slides', array( 'mde_hero_slide_1_image', 'mde_hero_slide_2_image', 'mde_hero_slide_3_image', 'mde_hero_slide_4_image', 'mde_hero_image' ) ),
            'hero_eyebrow' => array( '.tp-hero__kicker', array( 'mde_hero_eyebrow' ) ),
            'hero_title'   => array( '.tp-hero__title', array( 'mde_hero_title', 'mde_hero_accent' ) ),
            'hero_lead'    => array( '.tp-hero__lead', array( 'mde_hero_subtitle' ) ),
            'hero_buttons' => array( '.tp-hero__actions', array( 'mde_hero_cta', 'mde_hero_cta2', 'mde_hero_cta_url', 'mde_hero_cta2_url' ) ),
        );
    }
    return $targets;
}

add_action( 'customize_register', static function ( $wp_customize ) {
    if ( ! isset( $wp_customize->selective_refresh ) ) {
        return;
    }
    // No render callback: a change reloads the preview, so the page is always what visitors get.
    foreach ( tpm9_click_targets() as $id => $target ) {
        $wp_customize->selective_refresh->add_partial( 'tpm9_' . $id, array( 'selector' => $target[0], 'settings' => $target[1] ) );
    }
}, 200 ); // After every setting exists.

add_action( 'customize_preview_init', static function () {
    // Decided while the footer prints: the page and the signed-in user are known by then.
    add_action( 'wp_footer', static function () {
        if ( ! is_front_page() || ! tpm9_hero_is_blocks() ) {
            return;
        }
        $front = (int) get_option( 'page_on_front' );
        if ( ! current_user_can( 'edit_post', $front ) ) {
            return;
        }
        // get_edit_post_link() returns nothing inside the preview.
        $url = admin_url( 'post.php?action=edit&post=' . $front );
        ?>
        <script>
        document.querySelectorAll('.tp-hero').forEach(function (hero) {
            var button = document.createElement('button');
            button.type = 'button';
            button.textContent = <?php echo wp_json_encode( '✎ ' . __( 'Edit this section in the page editor', 'mde' ) ); ?>;
            button.style.cssText = 'position:absolute;z-index:20;top:96px;left:12px;padding:10px 14px;border:2px solid #fff;border-radius:999px;background:#0073aa;color:#fff;font:600 14px/1.2 sans-serif;cursor:pointer';
            button.addEventListener('click', function () { wp.customize.preview.send('tpm9-open-editor', <?php echo wp_json_encode( $url ); ?>); });
            hero.appendChild(button);
        });
        </script>
        <?php
    }, 100 );
} );

// The preview frame may not change the page itself, so it asks the window around it.
add_action( 'customize_controls_print_footer_scripts', static function () {
    ?>
    <script>
    wp.customize.bind('ready', function () {
        wp.customize.previewer.bind('tpm9-open-editor', function (url) { window.location.href = url; });
    });
    </script>
    <?php
}, 100 );

// WordPress's own "Customize" link already opens the preview on the current page; name it for what it does.
add_action( 'admin_bar_menu', static function ( $bar ) {
    $node = is_admin() ? null : $bar->get_node( 'customize' );
    if ( $node ) {
        $bar->add_node( array( 'id' => 'customize', 'title' => esc_html__( 'Edit visually', 'mde' ), 'href' => $node->href ) );
    }
}, 95 );
