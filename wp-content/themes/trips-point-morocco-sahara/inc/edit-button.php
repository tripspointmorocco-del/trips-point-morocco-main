<?php
/**
 * "Edit this page" in the toolbar of the live site, for people who may edit what they see.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Editor for the current page and the shared layout behind it, limited to what this user may open.
 *
 * @return array{url:string, layout:string} Empty strings where there is nothing to open.
 */
function tpm9_edit_target() {
    $url    = '';
    $layout = '';
    if ( is_singular() ) {
        $url = (string) get_edit_post_link( get_queried_object_id(), 'raw' );
        if ( is_singular( 'mde_tour' ) ) {
            $layout = 'tour';
        } elseif ( is_singular( 'post' ) ) {
            $layout = 'post';
        } elseif ( is_page_template( 'page-blog.php' ) ) {
            $layout = 'blog-listing';
        }
    } elseif ( is_post_type_archive( 'mde_tour' ) ) {
        $layout = 'tours';
    } elseif ( is_tax( array( 'mde_destination', 'mde_tour_type' ) ) ) {
        // A type or destination page has its own heading and introduction on the term.
        $term   = get_queried_object();
        $url    = (string) get_edit_term_link( $term->term_id, $term->taxonomy );
        $layout = 'tours';
    } elseif ( is_home() ) {
        $url    = (string) get_edit_post_link( (int) get_option( 'page_for_posts' ), 'raw' );
        $layout = 'blog-listing';
    } elseif ( is_category() || is_tag() ) {
        $term = get_queried_object();
        $url  = (string) get_edit_term_link( $term->term_id, $term->taxonomy );
    } elseif ( is_404() && current_user_can( 'edit_theme_options' ) ) {
        $url = admin_url( 'customize.php?autofocus[section]=mde_page_text' );
    }

    // Shared layouts are opened (and created on first use) by inc/admin/visual-editing.php.
    $layout_url = '';
    if ( '' !== $layout && current_user_can( 'edit_theme_options' ) ) {
        $layout_url = wp_nonce_url( admin_url( 'admin-post.php?action=tpm9_open_layout&type=' . $layout ), 'tpm9_layout_' . $layout );
    }
    // The Tours archive has no content of its own, so its layout is the page.
    if ( '' === $url ) {
        $url        = $layout_url;
        $layout_url = '';
    }
    return array( 'url' => $url, 'layout' => $layout_url );
}

/**
 * @param WP_Admin_Bar $bar Toolbar.
 */
function tpm9_edit_button( $bar ) {
    if ( is_admin() || ! current_user_can( 'edit_posts' ) ) {
        return;
    }
    $target = tpm9_edit_target();
    if ( '' === $target['url'] ) {
        return;
    }
    $bar->remove_node( 'edit' ); // WordPress's own "Edit Page" link would say the same thing twice.
    $bar->add_node( array( 'id' => 'tpm9-edit', 'title' => esc_html__( 'Edit this page', 'mde' ), 'href' => $target['url'] ) );

    $links = array();
    if ( '' !== $target['layout'] ) {
        $links['layout'] = array( __( 'Shared layout for these pages', 'mde' ), $target['layout'] );
    }
    foreach ( array(
        'menus'    => array( __( 'Menus', 'mde' ), 'edit_theme_options', 'nav-menus.php' ),
        'offers'   => array( __( 'Offers', 'mde' ), 'edit_others_posts', 'admin.php?page=tpm9-offers' ),
        'featured' => array( __( 'Featured logos', 'mde' ), 'edit_theme_options', 'admin.php?page=tpm9-featured' ),
        'design'   => array( __( 'Design settings', 'mde' ), 'edit_theme_options', 'customize.php?autofocus[section]=mde_brand' ),
    ) as $id => $link ) {
        if ( current_user_can( $link[1] ) ) {
            $links[ $id ] = array( $link[0], admin_url( $link[2] ) );
        }
    }
    foreach ( $links as $id => $link ) {
        $bar->add_node( array( 'id' => 'tpm9-edit-' . $id, 'parent' => 'tpm9-edit', 'title' => esc_html( $link[0] ), 'href' => $link[1] ) );
    }
}
add_action( 'admin_bar_menu', 'tpm9_edit_button', 90 ); // After WordPress adds its "edit" node.

/**
 * WordPress hides extra toolbar items on phones; keep this one.
 */
function tpm9_edit_button_style() {
    if ( is_admin_bar_showing() && current_user_can( 'edit_posts' ) ) {
        wp_add_inline_style( 'admin-bar', '@media screen and (max-width:782px){#wpadminbar li#wp-admin-bar-tpm9-edit{display:block}#wpadminbar li#wp-admin-bar-tpm9-edit>.ab-item{font-size:14px;padding:0 10px}}' );
    }
}
add_action( 'wp_enqueue_scripts', 'tpm9_edit_button_style' );
