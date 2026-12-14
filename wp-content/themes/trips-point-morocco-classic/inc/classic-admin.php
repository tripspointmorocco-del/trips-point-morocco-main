<?php
/** Native Classic Editor panels and a scoped content conversion tool. */
defined( 'ABSPATH' ) || exit;

add_action( 'add_meta_boxes', static function ( $type, $post ) {
    if ( ! in_array( $type, array( 'page', 'post' ), true ) ) {
        return;
    }
    $home = 'page' === $type && in_array( (int) $post->ID, tpm_classic_home_ids(), true );
    add_meta_box(
        'tpm-classic-content',
        $home ? __( 'Homepage sections', 'mde' ) : __( 'Page heading options', 'mde' ),
        'tpm_classic_meta_box',
        $type,
        'normal',
        'high',
        array( 'home' => $home )
    );
}, 10, 2 );

add_action( 'admin_enqueue_scripts', static function ( $hook ) {
    if ( 'post.php' !== $hook || ! in_array( (int) ( $_GET['post'] ?? 0 ), tpm_classic_home_ids(), true ) ) {
        return;
    }
    wp_enqueue_media();
    wp_enqueue_script( 'tpm-classic-fields', get_theme_file_uri( 'assets/js/classic-fields.js' ), array( 'media-editor' ), tpm9_asset_version( 'assets/js/classic-fields.js' ), true );
    wp_localize_script( 'tpm-classic-fields', 'tpmClassicMedia', array(
        'title' => __( 'Choose photos', 'mde' ),
        'select' => __( 'Use selected photos', 'mde' ),
    ) );
} );

function tpm_classic_meta_box( $post, $box ) {
    wp_nonce_field( 'tpm_classic_fields_' . $post->ID, 'tpm_classic_nonce' );
    if ( empty( $box['args']['home'] ) ) {
        $fields = tpm_classic_post_fields( $post->ID );
        tpm_classic_control( 'kicker', array( __( 'Small heading above the title', 'mde' ) ), $fields );
        tpm_classic_control( 'intro', array( __( 'Introduction under the title', 'mde' ), 'html' ), $fields );
        return;
    }
    $fields = tpm_classic_post_fields( $post->ID, '_tpm_classic_home' );
    echo '<p>' . esc_html__( 'Edit the sections for this language. Clear a field to use the shared theme setting. Use the order field to move sections below the hero.', 'mde' ) . '</p>';
    foreach ( tpm_classic_home_schema() as $section => $controls ) {
        echo '<details class="tpm-classic-group" style="padding:.75em 0;border-top:1px solid #dcdcde"><summary><strong>' . esc_html( $section ) . '</strong></summary>';
        foreach ( $controls as $key => $config ) {
            tpm_classic_control( $key, $config, $fields, true );
        }
        echo '</details>';
    }
}

function tpm_classic_control( $key, $config, $fields, $homepage = false ) {
    $name = 'tpm_classic[' . $key . ']';
    $id = 'tpm-classic-' . $key;
    $type = $config[1] ?? 'text';
    $value = (string) ( $fields[ $key ] ?? '' );
    $shared = $homepage ? get_theme_mod( 'mde_' . $key, null ) : null;
    if ( 'order' === $type && null === $shared ) {
        $shared = implode( ', ', tpm9_home_section_order() );
    }
    $hint = is_scalar( $shared ) ? (string) $shared : '';
    if ( $homepage && '' === $hint && 'text' === $type ) {
        $hint = tpm9_mod( 'mde_' . $key );
    }

    printf( '<div style="margin:1em 0"><label for="%s"><strong>%s</strong></label><br>', esc_attr( $id ), esc_html( $config[0] ) );
    if ( in_array( $type, array( 'gallery', 'image' ), true ) ) {
        printf( '<div data-tpm-media="%s"><input type="hidden" id="%s" name="%s" value="%s">', esc_attr( $type ), esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
        echo '<div data-tpm-media-preview style="display:flex;flex-wrap:wrap;gap:8px;margin:8px 0">';
        $ids = wp_parse_id_list( '' !== $value ? $value : $hint );
        foreach ( array_slice( $ids, 0, 50 ) as $attachment ) {
            echo wp_get_attachment_image( $attachment, 'thumbnail', false, array( 'width' => 72, 'height' => 72, 'style' => 'object-fit:cover' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress attachment markup.
        }
        echo '</div>';
        echo '<button type="button" class="button" data-tpm-media-choose>' . esc_html__( 'Choose photos', 'mde' ) . '</button> ';
        echo '<button type="button" class="button" data-tpm-media-clear>' . esc_html__( 'Use shared photos', 'mde' ) . '</button></div>';
    } elseif ( 'toggle' === $type ) {
        printf( '<select id="%s" name="%s">', esc_attr( $id ), esc_attr( $name ) );
        foreach ( array( '' => __( 'Use shared setting', 'mde' ), '1' => __( 'Yes', 'mde' ), '0' => __( 'No', 'mde' ) ) as $choice => $label ) {
            printf( '<option value="%s"%s>%s</option>', esc_attr( $choice ), selected( $value, (string) $choice, false ), esc_html( $label ) );
        }
        echo '</select>';
    } elseif ( 'page' === $type ) {
        wp_dropdown_pages( array( 'name' => $name, 'id' => $id, 'selected' => absint( $value ), 'show_option_none' => __( 'Use shared setting', 'mde' ), 'option_none_value' => '', 'post_status' => 'publish' ) );
    } elseif ( 'html' === $type ) {
        wp_editor( $value, str_replace( '-', '_', $id ), array(
            'textarea_name' => $name,
            'textarea_rows' => 5,
            'media_buttons' => false,
        ) );
        if ( $hint ) {
            echo '<p class="description">' . esc_html( wp_trim_words( wp_strip_all_tags( $hint ), 32 ) ) . '</p>';
        }
    } elseif ( 'textarea' === $type ) {
        printf( '<textarea rows="3" class="widefat" id="%s" name="%s" placeholder="%s">%s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_attr( wp_strip_all_tags( $hint ) ), esc_textarea( $value ) );
    } else {
        printf( '<input class="widefat" type="%s" id="%s" name="%s" value="%s" placeholder="%s">', 'number' === $type ? 'number' : 'text', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ), esc_attr( $hint ) );
    }
    echo '</div>';
}

function tpm_classic_sanitize_field( $type, $value ) {
    switch ( $type ) {
        case 'url':
            return esc_url_raw( $value );
        case 'textarea':
            return sanitize_textarea_field( $value );
        case 'html':
            return wp_kses_post( $value );
        case 'toggle':
            return in_array( $value, array( '0', '1' ), true ) ? (int) $value : '';
        case 'number':
            return absint( $value );
        case 'page':
            $page = get_post( absint( $value ) );
            return $page && 'page' === $page->post_type && 'publish' === $page->post_status ? $page->ID : '';
        case 'image':
            $id = absint( $value );
            return $id && wp_attachment_is_image( $id ) ? $id : '';
        case 'gallery':
            return implode( ',', array_slice( tpm9_home_gallery_ids( $value ), 0, 50 ) );
        case 'order':
            return tpm9_sanitize_home_section_order( $value );
        default:
            return sanitize_text_field( $value );
    }
}

add_action( 'save_post', static function ( $id, $post ) {
    $nonce = $_POST['tpm_classic_nonce'] ?? '';
    if ( ! in_array( $post->post_type, array( 'post', 'page' ), true )
        || wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE )
        || ! is_string( $nonce ) || ! wp_verify_nonce( wp_unslash( $nonce ), 'tpm_classic_fields_' . $id )
        || ! current_user_can( 'edit_post', $id ) || ! isset( $_POST['tpm_classic'] ) || ! is_array( $_POST['tpm_classic'] ) ) {
        return;
    }
    $home = 'page' === $post->post_type && in_array( (int) $id, tpm_classic_home_ids(), true );
    $meta_key = $home ? '_tpm_classic_home' : '_tpm_classic_page';
    $groups = $home ? tpm_classic_home_schema() : array( array( 'kicker' => array( '' ), 'intro' => array( '', 'html' ) ) );
    $posted = wp_unslash( $_POST['tpm_classic'] );
    $values = tpm_classic_post_fields( $id, $meta_key );
    foreach ( $groups as $group ) {
        foreach ( $group as $key => $config ) {
            if ( ! isset( $posted[ $key ] ) || ! is_string( $posted[ $key ] ) ) {
                continue;
            }
            $value = '' === trim( $posted[ $key ] ) ? '' : tpm_classic_sanitize_field( $config[1] ?? 'text', $posted[ $key ] );
            if ( '' === $value ) {
                unset( $values[ $key ] );
            } else {
                $values[ $key ] = $value;
            }
        }
    }
    update_post_meta( $id, $meta_key, wp_slash( $values ) );
}, 10, 2 );

/**
 * Retain content only when its blocks have an equivalent Classic representation.
 * Unknown or plugin-specific blocks make the whole post ineligible for conversion.
 */
function tpm_classic_convert_blocks( $blocks, $commerce = '' ) {
    $html = '';
    foreach ( $blocks as $block ) {
        switch ( $block['blockName'] ) {
            case null:
            case 'core/paragraph':
            case 'core/heading':
            case 'core/shortcode':
            case 'core/separator':
                $html .= $block['innerHTML'];
                break;
            case 'core/post-title':
                if ( ! $commerce ) {
                    return null;
                }
                // The PHP page template renders the same title.
                break;
            case 'woocommerce/cart':
            case 'woocommerce/checkout':
                if ( 'woocommerce/' . $commerce !== $block['blockName'] ) {
                    return null;
                }
                $html .= "\n[woocommerce_" . $commerce . "]\n";
                break;
            default:
                return null;
        }
    }
    return trim( $html );
}

function tpm_classic_migration_candidates() {
    $pages = get_pages( array( 'post_status' => 'publish' ) );
    $posts = get_posts( array( 'posts_per_page' => -1, 'post_type' => 'post', 'has_password' => false ) );
    $cart = (int) get_option( 'woocommerce_cart_page_id' );
    $checkout = (int) get_option( 'woocommerce_checkout_page_id' );
    $candidates = array();
    foreach ( array_merge( $pages, $posts ) as $post ) {
        if ( ! current_user_can( 'edit_post', $post->ID ) || '' !== $post->post_password || ! has_blocks( $post ) ) {
            continue;
        }
        $commerce = $cart === $post->ID ? 'cart' : ( $checkout === $post->ID ? 'checkout' : '' );
        $converted = tpm_classic_convert_blocks( parse_blocks( $post->post_content ), $commerce );
        if ( null !== $converted && '' !== $converted && $converted !== $post->post_content ) {
            $candidates[ $post->ID ] = array( $post, $converted );
        }
    }
    return $candidates;
}

add_action( 'admin_menu', static function () {
    add_theme_page( __( 'Classic content migration', 'mde' ), __( 'Classic content migration', 'mde' ), 'edit_theme_options', 'tpm-classic-migration', 'tpm_classic_migration_screen' );
} );

function tpm_classic_migration_screen() {
    echo '<div class="wrap"><h1>' . esc_html__( 'Classic content migration', 'mde' ) . '</h1>';
    if ( isset( $_GET['converted'] ) ) {
        echo '<div class="notice notice-success"><p>' . esc_html( sprintf( __( 'Converted %s items. Original content is retained in a backup and available through revisions where enabled.', 'mde' ), number_format_i18n( absint( $_GET['converted'] ) ) ) ) . '</p></div>';
    }
    $candidates = tpm_classic_migration_candidates();
    if ( ! $candidates ) {
        echo '<p>' . esc_html__( 'No eligible published pages or posts were found.', 'mde' ) . '</p></div>';
        return;
    }
    echo '<p>' . esc_html__( 'Choose existing pages and posts to convert into Classic Editor content. Cart and Checkout use their WooCommerce shortcodes. This changes the selected pages immediately.', 'mde' ) . '</p>';
    echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="tpm_classic_convert">';
    wp_nonce_field( 'tpm_classic_convert' );
    foreach ( $candidates as $id => $item ) {
        printf( '<p><label><input type="checkbox" name="items[]" value="%d"> %s</label></p>', (int) $id, esc_html( get_the_title( $item[0] ) ) );
    }
    submit_button( __( 'Convert selected content', 'mde' ) );
    echo '</form></div>';
}

add_action( 'admin_post_tpm_classic_convert', static function () {
    if ( ! current_user_can( 'edit_theme_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to convert content.', 'mde' ), '', array( 'response' => 403 ) );
    }
    check_admin_referer( 'tpm_classic_convert' );
    $selected = wp_parse_id_list( wp_unslash( $_POST['items'] ?? array() ) );
    $converted = 0;
    foreach ( tpm_classic_migration_candidates() as $id => $item ) {
        if ( ! in_array( $id, $selected, true ) || wp_check_post_lock( $id ) ) {
            continue;
        }
        list( $post, $html ) = $item;
        if ( ! add_post_meta( $id, '_tpm_classic_original_content', wp_slash( $post->post_content ), true )
            && ! metadata_exists( 'post', $id, '_tpm_classic_original_content' ) ) {
            continue;
        }
        $updated = wp_update_post( wp_slash( array( 'ID' => $id, 'post_content' => $html ) ), true );
        if ( ! is_wp_error( $updated ) && $updated ) {
            ++$converted;
        }
    }
    wp_safe_redirect( add_query_arg( array( 'page' => 'tpm-classic-migration', 'converted' => $converted ), admin_url( 'themes.php' ) ) );
    exit;
} );
