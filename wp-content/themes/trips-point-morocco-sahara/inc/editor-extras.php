<?php
/**
 * Visual editor extras: tour card layout and parts, "Duplicate" for pages and tours,
 * a page check (missing photo descriptions, empty links) in the block editor, and a
 * broken-link check under Trips Point.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Card parts the owner can hide: setting suffix => array( label, selector ). */
function tpm9_card_parts() {
    return array(
        'image'   => array( __( 'Photo', 'mde' ), '.tp-tour-card__media' ),
        'badge'   => array( __( 'Label on the photo (offers stay)', 'mde' ), '.tp-tour-card__badge:not(.tp-tour-card__badge--offer)' ),
        'meta'    => array( __( 'Duration and tour style', 'mde' ), '.tp-tour-card__meta' ),
        'route'   => array( __( 'Route', 'mde' ), '.tp-tour-card__route' ),
        'excerpt' => array( __( 'Short description', 'mde' ), '.tp-tour-card__excerpt' ),
        'price'   => array( __( 'Price', 'mde' ), '.tp-tour-card__foot .tp-price' ),
        'rating'  => array( __( 'Rating', 'mde' ), '.tp-tour-card__foot .tp-rating' ),
    );
}

/** Screen sizes, matching the editor's show/hide choices. */
function tpm9_card_screens() {
    return array(
        'desktop' => array( __( 'Cards per row on computers', 'mde' ), '(min-width: 1024px)' ),
        'tablet'  => array( __( 'Cards per row on tablets', 'mde' ), '(min-width: 768px) and (max-width: 1023px)' ),
        'phone'   => array( __( 'Cards per row on phones', 'mde' ), '(max-width: 767px)' ),
    );
}

/** '' when every card setting is left as it is. */
function tpm9_card_layout_css() {
    $css = '';
    foreach ( tpm9_card_screens() as $screen => $data ) {
        $count = min( 'phone' === $screen ? 2 : 4, absint( get_theme_mod( 'mde_cards_' . $screen, 0 ) ) );
        if ( $count ) {
            $css .= '@media ' . $data[1] . '{.tp-grid--cards:has(.tp-tour-card){grid-template-columns:repeat(' . $count . ',minmax(0,1fr))}}';
        }
    }
    foreach ( tpm9_card_parts() as $part => $data ) {
        if ( ! get_theme_mod( 'mde_card_show_' . $part, true ) ) {
            $css .= $data[1] . '{display:none}';
        }
    }
    return $css;
}

add_action( 'wp_head', static function () {
    $css = tpm9_card_layout_css();
    if ( '' !== $css ) {
        echo '<style id="tpm9-card-layout">' . $css . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed selectors and integers.
    }
}, 22 );

add_action( 'customize_register', static function ( $wp_customize ) {
    $wp_customize->add_section( 'mde_cards', array( 'title' => __( 'Tour cards', 'mde' ), 'panel' => 'mde_panel' ) );
    foreach ( tpm9_card_screens() as $screen => $data ) {
        $choices = array( 0 => __( 'Automatic', 'mde' ), 1 => '1', 2 => '2' );
        if ( 'phone' !== $screen ) {
            $choices += array( 3 => '3', 4 => '4' );
        }
        $wp_customize->add_setting( 'mde_cards_' . $screen, array( 'default' => 0, 'sanitize_callback' => 'absint' ) );
        $wp_customize->add_control( 'mde_cards_' . $screen, array( 'label' => $data[0], 'section' => 'mde_cards', 'type' => 'select', 'choices' => $choices ) );
    }
    foreach ( tpm9_card_parts() as $part => $data ) {
        $wp_customize->add_setting( 'mde_card_show_' . $part, array( 'default' => true, 'sanitize_callback' => 'wp_validate_boolean' ) );
        /* translators: %s: part of a tour card. */
        $wp_customize->add_control( 'mde_card_show_' . $part, array( 'label' => sprintf( __( 'Show: %s', 'mde' ), $data[0] ), 'section' => 'mde_cards', 'type' => 'checkbox' ) );
    }
}, 30 );

/* Duplicate ----------------------------------------------------------- */

function tpm9_can_duplicate( $post ) {
    if ( ! $post || ! in_array( $post->post_type, array( 'page', 'post', 'mde_tour', 'tpm_layout' ), true ) ) {
        return false;
    }
    $type = get_post_type_object( $post->post_type );
    return $type && current_user_can( $type->cap->edit_posts ) && current_user_can( 'edit_post', $post->ID );
}

function tpm9_duplicate_link( $actions, $post ) {
    if ( tpm9_can_duplicate( $post ) && 'trash' !== $post->post_status ) {
        $url = wp_nonce_url( admin_url( 'admin-post.php?action=tpm9_duplicate&post=' . $post->ID ), 'tpm9_duplicate_' . $post->ID );
        $actions['tpm9_duplicate'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Duplicate', 'mde' ) . '</a>';
    }
    return $actions;
}
add_filter( 'page_row_actions', 'tpm9_duplicate_link', 10, 2 );
add_filter( 'post_row_actions', 'tpm9_duplicate_link', 10, 2 );

/**
 * A draft copy with the same content, fields and categories.
 *
 * @return int New post ID, or 0.
 */
function tpm9_duplicate_post( $post ) {
    $copy = wp_insert_post( wp_slash( array(
        'post_type'    => $post->post_type,
        'post_status'  => 'draft',
        /* translators: %s: title of the page being copied. */
        'post_title'   => sprintf( __( '%s (copy)', 'mde' ), $post->post_title ),
        'post_content' => $post->post_content,
        'post_excerpt' => $post->post_excerpt,
        'post_parent'  => $post->post_parent,
        'menu_order'   => $post->menu_order,
    ) ) );
    if ( ! $copy || is_wp_error( $copy ) ) {
        return 0;
    }
    foreach ( get_post_meta( $post->ID ) as $key => $values ) {
        if ( in_array( $key, array( '_edit_lock', '_edit_last', '_wp_old_slug', '_wp_old_date' ), true ) ) {
            continue;
        }
        foreach ( $values as $value ) {
            add_post_meta( $copy, $key, wp_slash( maybe_unserialize( $value ) ) );
        }
    }
    foreach ( get_object_taxonomies( $post->post_type ) as $taxonomy ) {
        // Polylang's translation group must not be shared with the copy.
        if ( 'post_translations' !== $taxonomy ) {
            wp_set_object_terms( $copy, wp_get_object_terms( $post->ID, $taxonomy, array( 'fields' => 'ids' ) ), $taxonomy );
        }
    }
    return (int) $copy;
}

add_action( 'admin_post_tpm9_duplicate', static function () {
    $id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
    check_admin_referer( 'tpm9_duplicate_' . $id );
    $post = get_post( $id );
    if ( ! tpm9_can_duplicate( $post ) ) {
        wp_die( esc_html__( 'You are not allowed to copy this.', 'mde' ), '', array( 'response' => 403 ) );
    }
    $copy = tpm9_duplicate_post( $post );
    if ( ! $copy ) {
        wp_die( esc_html__( 'The copy could not be created.', 'mde' ) );
    }
    wp_safe_redirect( get_edit_post_link( $copy, 'raw' ) );
    exit;
} );

/* Page check ---------------------------------------------------------- */

add_action( 'enqueue_block_editor_assets', static function () {
    wp_enqueue_script( 'tpm9-editor-checks', get_theme_file_uri( 'assets/js/editor-checks.js' ),
        array( 'wp-plugins', 'wp-editor', 'wp-data', 'wp-element', 'wp-i18n' ), tpm9_asset_version( 'assets/js/editor-checks.js' ), true );
} );

/* Broken links -------------------------------------------------------- */

/** Full URL to check, or '' for anchors, e-mail, phone and other non-web links. */
function tpm9_link_url( $href ) {
    $href = trim( html_entity_decode( (string) $href ) );
    $href = explode( '#', $href )[0];
    if ( '' === $href ) {
        return '';
    }
    if ( 0 === strpos( $href, '//' ) ) {
        return 'https:' . $href;
    }
    if ( '/' === $href[0] ) {
        $home = wp_parse_url( home_url() );
        return $home['scheme'] . '://' . $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' ) . $href;
    }
    return preg_match( '~^https?://~i', $href ) ? $href : '';
}

/** Links in published content and menus: URL => titles of where it is used. */
function tpm9_collect_links() {
    $links = array();
    $add   = static function ( $href, $where ) use ( &$links ) {
        $url = tpm9_link_url( $href );
        if ( '' !== $url ) {
            $links[ $url ][ $where ] = true;
        }
    };
    $posts = get_posts( array( 'post_type' => array( 'page', 'post', 'mde_tour', 'tpm_layout' ), 'post_status' => 'publish', 'numberposts' => -1, 'suppress_filters' => true ) );
    foreach ( $posts as $post ) {
        preg_match_all( '~<(?:a|img)\s[^>]*?(?:href|src)=(["\'])(.*?)\1~is', $post->post_content, $found );
        foreach ( $found[2] as $href ) {
            $add( $href, $post->post_title );
        }
    }
    foreach ( wp_get_nav_menus() as $menu ) {
        foreach ( (array) wp_get_nav_menu_items( $menu ) as $item ) {
            /* translators: %s: menu name. */
            $add( $item->url, sprintf( __( 'Menu: %s', 'mde' ), $menu->name ) );
        }
    }
    return $links;
}

/** Why a link is broken, or '' when it answers. 401, 403 and 429 are usually sites refusing robots. */
function tpm9_link_problem( $url ) {
    $args     = array( 'timeout' => 5, 'redirection' => 5 );
    $response = wp_safe_remote_head( $url, $args );
    if ( ! is_wp_error( $response ) && in_array( wp_remote_retrieve_response_code( $response ), array( 405, 501 ), true ) ) {
        $response = wp_safe_remote_get( $url, $args + array( 'limit_response_size' => 1024 ) );
    }
    if ( is_wp_error( $response ) ) {
        return $response->get_error_message();
    }
    $code = (int) wp_remote_retrieve_response_code( $response );
    /* translators: %d: HTTP status code. */
    return 404 === $code || 410 === $code || $code >= 500 ? sprintf( __( 'Error %d', 'mde' ), $code ) : '';
}

function tpm9_link_check_screen() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    echo '<div class="wrap"><h1>' . esc_html__( 'Broken links', 'mde' ) . '</h1><p>' . esc_html__( 'Checks the links and pictures in published pages, posts, tours, layouts and menus.', 'mde' ) . '</p><form method="post">';
    wp_nonce_field( 'tpm9_links' );
    // shortcut: each run checks what fits in 25 seconds and remembers working links for an hour; move to a background job if the site outgrows that.
    submit_button( __( 'Check links', 'mde' ), 'primary', 'tpm9_links_check' );
    echo '</form>';
    if ( isset( $_POST['tpm9_links_check'] ) ) {
        check_admin_referer( 'tpm9_links' );
        $good  = (array) get_transient( 'tpm9_good_links' );
        $links = tpm9_collect_links();
        $stop  = time() + 25;
        $left  = 0;
        $rows  = '';
        foreach ( $links as $url => $where ) {
            if ( isset( $good[ $url ] ) ) {
                continue;
            }
            if ( time() >= $stop ) {
                $left++;
                continue;
            }
            $problem = tpm9_link_problem( $url );
            if ( '' === $problem ) {
                $good[ $url ] = true;
                continue;
            }
            $rows .= '<tr><td><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $url ) . '</a></td><td>' . esc_html( $problem ) . '</td><td>' . esc_html( implode( ', ', array_keys( $where ) ) ) . '</td></tr>';
        }
        set_transient( 'tpm9_good_links', $good, HOUR_IN_SECONDS );
        if ( $rows ) {
            echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Link', 'mde' ) . '</th><th>' . esc_html__( 'Problem', 'mde' ) . '</th><th>' . esc_html__( 'Used on', 'mde' ) . '</th></tr></thead><tbody>' . $rows . '</tbody></table>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where built.
        } else {
            echo '<p>' . esc_html__( 'No broken links found in what was checked.', 'mde' ) . '</p>';
        }
        if ( $left ) {
            /* translators: %d: number of links. */
            echo '<p><strong>' . esc_html( sprintf( __( '%d links not checked yet. Press Check links again.', 'mde' ), $left ) ) . '</strong></p>';
        }
    }
    echo '</div>';
}

add_action( 'admin_menu', static function () {
    add_submenu_page( TPM9_DASHBOARD_SLUG, __( 'Broken links', 'mde' ), __( 'Broken links', 'mde' ), 'manage_options', 'tpm9-links', 'tpm9_link_check_screen' );
}, 20 );
