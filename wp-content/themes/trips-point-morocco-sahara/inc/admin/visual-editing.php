<?php
/**
 * Dashboard tab "Visual editing": one place to open the visual editor for each page type.
 *
 * - Homepage: opens Pages → Home (blocks and the Homepage panel).
 * - Single page: pages are always edited in the block editor; this links to the list.
 * - Blog listing, blog posts and single tour: opens that page type's layout (a `tpm_layout`
 *   record), creating it from the current built-in layout the first time. A layout is a
 *   draft until the owner publishes it, and "Use built-in layout" puts it back to draft.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Who may open and switch layouts. Editors can still edit a layout's blocks once it exists.
 */
function tpm9_visual_can_manage() {
    return current_user_can( 'edit_theme_options' );
}

/**
 * Layout post for a page type in any state (live, draft), or null.
 */
function tpm9_visual_layout_any( $type ) {
    $found = get_posts( array(
        'post_type'        => 'tpm_layout',
        'post_status'      => array( 'publish', 'draft', 'pending', 'private' ),
        'meta_key'         => '_tpm9_layout_type', // phpcs:ignore WordPress.DB.SlowDBQuery
        'meta_value'       => $type, // phpcs:ignore WordPress.DB.SlowDBQuery
        'posts_per_page'   => 1,
        'no_found_rows'    => true,
        'suppress_filters' => true,
    ) );
    return $found ? $found[0] : null;
}

/**
 * "builtin" (no layout), "draft" (saved but not live) or "live".
 */
function tpm9_visual_layout_state( $type ) {
    $post = tpm9_visual_layout_any( $type );
    if ( ! $post ) {
        return 'builtin';
    }
    return 'publish' === $post->post_status ? 'live' : 'draft';
}

/**
 * Open a page type's layout in the block editor, creating it (as a draft) on first use.
 */
function tpm9_visual_open_layout() {
    $type = isset( $_GET['type'] ) && is_string( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    check_admin_referer( 'tpm9_layout_' . $type );
    if ( ! tpm9_visual_can_manage() || ! isset( tpm9_layout_types()[ $type ] ) ) {
        wp_die( esc_html__( 'You do not have permission to do that.', 'mde' ), '', array( 'response' => 403 ) );
    }
    $post = tpm9_visual_layout_any( $type );
    if ( ! $post ) {
        $id = wp_insert_post( wp_slash( array(
            'post_type'    => 'tpm_layout',
            'post_status'  => 'draft',
            /* translators: %s: page type, for example "Single tour". */
            'post_title'   => sprintf( __( '%s layout', 'mde' ), tpm9_layout_types()[ $type ] ),
            'post_content' => tpm9_layout_default_markup( $type ),
        ) ), true );
        if ( is_wp_error( $id ) ) {
            wp_die( esc_html( $id->get_error_message() ) );
        }
        update_post_meta( $id, '_tpm9_layout_type', $type );
        $post = get_post( $id );
    }
    wp_safe_redirect( get_edit_post_link( $post->ID, 'raw' ) );
    exit;
}
add_action( 'admin_post_tpm9_open_layout', 'tpm9_visual_open_layout' );

/**
 * Put a page type back on its built-in layout (the layout is kept as a draft).
 */
function tpm9_visual_use_builtin() {
    $type = isset( $_GET['type'] ) && is_string( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    check_admin_referer( 'tpm9_builtin_' . $type );
    if ( ! tpm9_visual_can_manage() || ! isset( tpm9_layout_types()[ $type ] ) ) {
        wp_die( esc_html__( 'You do not have permission to do that.', 'mde' ), '', array( 'response' => 403 ) );
    }
    $post = tpm9_visual_layout_any( $type );
    if ( $post && 'publish' === $post->post_status ) {
        wp_update_post( array( 'ID' => $post->ID, 'post_status' => 'draft' ) );
    }
    wp_safe_redirect( add_query_arg( 'status', 'builtin', tpm9_dashboard_url( 'visual' ) ) );
    exit;
}
add_action( 'admin_post_tpm9_use_builtin_layout', 'tpm9_visual_use_builtin' );

/**
 * The page types listed on the tab.
 *
 * @return array<int, array<string, mixed>>
 */
function tpm9_visual_items() {
    $front = (int) get_option( 'page_on_front' );
    $items = array();

    $home_mode = $front && function_exists( 'tpm9_home_uses_blocks' ) && tpm9_home_uses_blocks( $front ) ? 'live' : 'builtin';
    $items[]   = array(
        'label'  => __( 'Homepage', 'mde' ),
        'text'   => $front
            ? __( 'Add, remove and reorder sections. Open Pages → Home, then use the Homepage panel to build it from blocks and edit text and photos.', 'mde' )
            : __( 'Choose a static front page in Settings → Reading first.', 'mde' ),
        'state'  => $front ? $home_mode : 'none',
        'edit'   => $front ? get_edit_post_link( $front, 'raw' ) : admin_url( 'options-reading.php' ),
        'action' => $front ? __( 'Edit the homepage', 'mde' ) : __( 'Open reading settings', 'mde' ),
    );
    $items[] = array(
        'label'  => __( 'Single pages', 'mde' ),
        'text'   => __( 'Every page is edited in the block editor. Use the + button, then the "Trips Point sections" patterns and blocks.', 'mde' ),
        'state'  => 'always',
        'edit'   => admin_url( 'edit.php?post_type=page' ),
        'action' => __( 'Choose a page', 'mde' ),
    );
    foreach ( array(
        'blog-listing' => __( 'The Travel Guide listing: header, posts and closing call to action. Reorder or remove them, or add other sections.', 'mde' ),
        'post'         => __( 'The layout every blog post shares: place sections before or after the article, or remove the related guides. Each post\'s own text is edited in the post.', 'mde' ),
        'tour'         => __( 'The sections every tour page shares: overview, itinerary, included, good to know, FAQ and reviews. The booking card stays in place. Each tour\'s own text is edited in the tour.', 'mde' ),
    ) as $type => $text ) {
        $items[] = array(
            'label'  => tpm9_layout_types()[ $type ],
            'text'   => $text,
            'state'  => tpm9_visual_layout_state( $type ),
            'type'   => $type,
            'edit'   => wp_nonce_url( add_query_arg( array( 'action' => 'tpm9_open_layout', 'type' => $type ), admin_url( 'admin-post.php' ) ), 'tpm9_layout_' . $type ),
            'action' => __( 'Edit the layout', 'mde' ),
        );
    }
    return $items;
}

/**
 * Human label for a state.
 */
function tpm9_visual_state_label( $state ) {
    $labels = array(
        'live'    => __( 'Custom layout is live', 'mde' ),
        'draft'   => __( 'Custom layout saved, not live', 'mde' ),
        'builtin' => __( 'Using the built-in layout', 'mde' ),
        'always'  => __( 'Always editable', 'mde' ),
        'none'    => __( 'Not set up', 'mde' ),
    );
    return $labels[ $state ] ?? '';
}

function tpm9_dashboard_visual() {
    if ( ! tpm9_visual_can_manage() ) {
        wp_die( esc_html__( 'You do not have permission to view this section.', 'mde' ), '', array( 'response' => 403 ) );
    }
    $status = isset( $_GET['status'] ) && is_string( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    if ( 'builtin' === $status ) {
        echo '<div class="notice notice-success" role="status"><p>' . esc_html__( 'The page now uses its built-in layout. Your custom layout is kept as a draft.', 'mde' ) . '</p></div>';
    }
    ?>
    <section class="tpd-card tpd-editors">
        <header class="tpd-card__head"><h2><?php esc_html_e( 'Edit pages visually', 'mde' ); ?></h2></header>
        <p class="tpd-lede"><?php esc_html_e( 'Open the visual editor for each kind of page. Nothing changes on the site until you publish a layout, and you can go back to the built-in layout at any time.', 'mde' ); ?></p>
        <ul class="tpd-editor-list">
            <?php foreach ( tpm9_visual_items() as $item ) : ?>
                <li>
                    <a href="<?php echo esc_url( $item['edit'] ); ?>">
                        <strong><?php echo esc_html( $item['label'] ); ?> — <?php echo esc_html( $item['action'] ); ?></strong>
                        <span class="tpd-sub"><?php echo esc_html( $item['text'] ); ?></span>
                        <span class="tpd-sub"><em><?php echo esc_html( tpm9_visual_state_label( $item['state'] ) ); ?></em></span>
                        <span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
                    </a>
                    <?php if ( 'live' === $item['state'] && ! empty( $item['type'] ) ) : ?>
                        <a class="button button-secondary" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'tpm9_use_builtin_layout', 'type' => $item['type'] ), admin_url( 'admin-post.php' ) ), 'tpm9_builtin_' . $item['type'] ) ); ?>"><?php esc_html_e( 'Use built-in layout', 'mde' ); ?></a>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php
}

/**
 * In a layout's editor, explain what publishing does.
 */
function tpm9_visual_layout_notice() {
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
    if ( ! $screen || 'tpm_layout' !== $screen->post_type || ! tpm9_visual_can_manage() ) {
        return;
    }
    $post = get_post();
    $type = $post ? (string) get_post_meta( $post->ID, '_tpm9_layout_type', true ) : '';
    $scopes = array(
        'tour'         => __( 'Editing: all tours.', 'mde' ),
        'post'         => __( 'Editing: all blog posts.', 'mde' ),
        'blog-listing' => __( 'Editing: the Travel Guide listing.', 'mde' ),
    );
    wp_enqueue_script( 'tpm9-layout-editor', get_theme_file_uri( 'assets/js/layout-editor.js' ), array( 'wp-data', 'wp-i18n', 'wp-dom-ready', 'wp-notices', 'wp-plugins', 'wp-components', 'wp-element', 'wp-editor', 'wp-edit-post' ), function_exists( 'tpm9_asset_version' ) ? tpm9_asset_version( 'assets/js/layout-editor.js' ) : TPM9_THEME_VERSION, true );
    $samples = 'tour' === $type && function_exists( 'tpm9_tour_preview_samples' ) ? tpm9_tour_preview_samples() : array();
    wp_add_inline_script( 'tpm9-layout-editor', 'window.TPM9LayoutEditor = ' . wp_json_encode( array(
        'dashboard' => tpm9_dashboard_url( 'visual' ),
        'type'      => $type,
        'scope'     => $scopes[ $type ] ?? '',
        'samples'   => $samples,
    ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';', 'before' );
}
add_action( 'enqueue_block_editor_assets', 'tpm9_visual_layout_notice' );

/**
 * On a tour's editor, offer a way back to the layout it was opened from, with the same
 * section selected. The layout is checked, so the link cannot point at something the user
 * may not edit.
 */
function tpm9_visual_return_notice() {
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
    if ( ! $screen || 'mde_tour' !== $screen->post_type ) {
        return;
    }
    $layout = isset( $_GET['tpm9_return'] ) ? absint( wp_unslash( $_GET['tpm9_return'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    if ( ! $layout || 'tpm_layout' !== get_post_type( $layout ) || ! current_user_can( 'edit_post', $layout ) ) {
        return;
    }
    $block = isset( $_GET['tpm9_select'] ) && is_string( $_GET['tpm9_select'] ) ? sanitize_text_field( wp_unslash( $_GET['tpm9_select'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $url   = get_edit_post_link( $layout, 'raw' );
    if ( preg_match( '#^tpm/[a-z0-9-]+$#', $block ) ) {
        $url = add_query_arg( 'tpm9_select', rawurlencode( $block ), $url );
    }
    $data = wp_json_encode( array( 'url' => $url, 'label' => __( 'Back to the tour layout', 'mde' ), 'text' => __( 'You are editing this tour only. Save it, then go back to the layout.', 'mde' ) ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
    wp_add_inline_script( 'wp-edit-post', '(function(d){wp.domReady(function(){wp.data.dispatch("core/notices").createInfoNotice(d.text,{isDismissible:true,actions:[{label:d.label,url:d.url}]});});})(' . $data . ');', 'after' );
}
add_action( 'enqueue_block_editor_assets', 'tpm9_visual_return_notice' );
