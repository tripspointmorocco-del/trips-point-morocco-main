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
function tpm9_visual_layout_any( $type, $lang = '' ) {
    $found = get_posts( array(
        'post_type'        => 'tpm_layout',
        'post_status'      => array( 'publish', 'draft', 'pending', 'private' ),
        'meta_key'         => '_tpm9_layout_type', // phpcs:ignore WordPress.DB.SlowDBQuery
        'meta_value'       => $type, // phpcs:ignore WordPress.DB.SlowDBQuery
        'posts_per_page'   => 20,
        'no_found_rows'    => true,
        'suppress_filters' => true,
    ) );
    foreach ( $found as $post ) {
        if ( (string) get_post_meta( $post->ID, '_tpm9_layout_lang', true ) === $lang ) {
            return $post;
        }
    }
    return null;
}

/**
 * Language slug from the request, only if it is a real site language ('' otherwise).
 */
function tpm9_visual_request_lang() {
    $lang = isset( $_GET['lang'] ) && is_string( $_GET['lang'] ) ? sanitize_key( wp_unslash( $_GET['lang'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    return isset( tpm9_layout_langs()[ $lang ] ) ? $lang : '';
}

/**
 * "builtin" (no layout), "draft" (saved but not live) or "live".
 */
function tpm9_visual_layout_state( $type, $lang = '' ) {
    $post = tpm9_visual_layout_any( $type, $lang );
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
    $lang = tpm9_visual_request_lang();
    $post = tpm9_visual_layout_any( $type, $lang );
    if ( ! $post ) {
        // A language version starts as a copy of the shared layout, if there is one.
        $shared  = '' !== $lang ? tpm9_visual_layout_any( $type, '' ) : null;
        $content = $shared ? $shared->post_content : tpm9_layout_default_markup( $type );
        $title   = sprintf( /* translators: %s: page type, for example "Single tour". */ __( '%s layout', 'mde' ), tpm9_layout_types()[ $type ] );
        if ( '' !== $lang ) {
            $title .= ' (' . tpm9_layout_langs()[ $lang ] . ')';
        }
        $id = wp_insert_post( wp_slash( array(
            'post_type'    => 'tpm_layout',
            'post_status'  => 'draft',
            'post_title'   => $title,
            'post_content' => $content,
        ) ), true );
        if ( is_wp_error( $id ) ) {
            wp_die( esc_html( $id->get_error_message() ) );
        }
        update_post_meta( $id, '_tpm9_layout_type', $type );
        update_post_meta( $id, '_tpm9_layout_lang', $lang );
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
    $post = tpm9_visual_layout_any( $type, tpm9_visual_request_lang() );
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
    if ( $front && function_exists( 'tpm9_home_front_ids' ) ) {
        $names = tpm9_layout_langs();
        foreach ( array_slice( tpm9_home_front_ids(), 1 ) as $page_id ) {
            $slug     = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $page_id ) : '';
            $items[]  = array(
                'label'  => sprintf( /* translators: %s: language name. */ __( 'Homepage (%s)', 'mde' ), $names[ $slug ] ?? $slug ),
                'text'   => __( 'This language has its own homepage page. Open it to build it from blocks and translate each section.', 'mde' ),
                'state'  => tpm9_home_uses_blocks( $page_id ) ? 'live' : 'builtin',
                'edit'   => get_edit_post_link( $page_id, 'raw' ),
                'action' => __( 'Edit the homepage', 'mde' ),
            );
        }
    }
    $items[] = array(
        'label'  => __( 'Single pages', 'mde' ),
        'text'   => __( 'Every page is edited in the block editor. Use the + button, then the "Trips Point sections" patterns and blocks.', 'mde' ),
        'state'  => 'always',
        'edit'   => admin_url( 'edit.php?post_type=page' ),
        'action' => __( 'Choose a page', 'mde' ),
    );
    foreach ( array(
        'about'                => array( __( 'About page', 'mde' ), __( 'The About text, photos, the six-point grid and buttons. Click any text to change it.', 'mde' ) ),
        'contact'              => array( __( 'Contact page', 'mde' ), __( 'The help cards and the text beside the form. The form itself is the enquiry shortcode block; its phone and email come from the Customizer.', 'mde' ) ),
        'terms-and-conditions' => array( __( 'Terms and Conditions', 'mde' ), __( 'Booking, payment and cancellation terms. Click any paragraph to change it.', 'mde' ) ),
        'checkout'             => array( __( 'Checkout page', 'mde' ), __( 'How to book, what you pay and when, and the cancellation box.', 'mde' ) ),
    ) as $slug => $data ) {
        $page = get_page_by_path( $slug, OBJECT, 'page' );
        if ( ! $page ) {
            continue;
        }
        $items[] = array(
            'label'  => $data[0],
            'text'   => $data[1],
            'state'  => 'always',
            'edit'   => get_edit_post_link( $page->ID, 'raw' ),
            'action' => __( 'Edit this page', 'mde' ),
        );
    }
    $items[] = array(
        'label'  => __( 'Site design', 'mde' ),
        'text'   => __( 'Colours, fonts, text sizes, corner radius, button shape, page width and space between sections, for the whole site at once. Opens the live preview.', 'mde' ),
        'state'  => 'always',
        'edit'   => function_exists( 'tpm9_customizer_url' ) ? tpm9_customizer_url( 'mde_brand' ) : admin_url( 'customize.php' ),
        'action' => __( 'Change the look', 'mde' ),
    );
    foreach ( array(
        'blog-listing' => __( 'The Travel Guide listing: header, posts and closing call to action. Reorder or remove them, or add other sections.', 'mde' ),
        'post'         => __( 'The layout every blog post shares: place sections before or after the article, or remove the related guides. Each post\'s own text is edited in the post.', 'mde' ),
        'tour'         => __( 'The sections every tour page shares: overview, itinerary, included, good to know, FAQ and reviews. The booking card stays in place. Each tour\'s own text is edited in the tour.', 'mde' ),
        'tours'        => __( 'The Tours page, tour type and destination pages: hero, tour list and filters, category text and closing call to action. Headings for a type or destination are edited under Tours.', 'mde' ),
        'header'       => __( 'The bar at the top of every page: logo, main menu and the language, Book now and menu buttons. Reorder them or add your own blocks between. The menu button always stays. Menu links are edited in Appearance → Menus.', 'mde' ),
        'footer'       => __( 'The footer on every page, as ordinary blocks: about text, contact, link columns and the legal line. The logo and language switcher stay live. The floating WhatsApp button is not part of it.', 'mde' ),
        'announcement' => __( 'A slim message above the header on every page, with a close button. Set dates and whether it shows only on the homepage in the Show settings box. Starts as a sample; nothing shows until you publish.', 'mde' ),
        'popup'        => __( 'A popup that opens after a few seconds, as a centred window or a corner card. Set the style, delay, how long before it returns after being closed, dates and pages in the Show settings box. Nothing shows until you publish.', 'mde' ),
    ) as $type => $text ) {
        $items[] = array(
            'label'  => tpm9_layout_types()[ $type ],
            'text'   => $text,
            'state'  => tpm9_visual_layout_state( $type ),
            'type'   => $type,
            'lang'   => '',
            'edit'   => wp_nonce_url( add_query_arg( array( 'action' => 'tpm9_open_layout', 'type' => $type ), admin_url( 'admin-post.php' ) ), 'tpm9_layout_' . $type ),
            'action' => __( 'Edit the layout', 'mde' ),
        );
        // With several languages, each can have its own version; without one, visitors get the shared layout above.
        foreach ( tpm9_layout_langs() as $slug => $name ) {
            $own     = tpm9_visual_layout_state( $type, $slug );
            $items[] = array(
                'label'  => tpm9_layout_types()[ $type ] . ' (' . $name . ')',
                'text'   => sprintf( /* translators: %s: language name. */ __( 'A separate version for %s visitors. Starts as a copy of the layout above. Until it is published, they see that layout.', 'mde' ), $name ),
                'state'  => 'builtin' === $own ? 'shared' : $own,
                'type'   => $type,
                'lang'   => $slug,
                'edit'   => wp_nonce_url( add_query_arg( array( 'action' => 'tpm9_open_layout', 'type' => $type, 'lang' => $slug ), admin_url( 'admin-post.php' ) ), 'tpm9_layout_' . $type ),
                'action' => __( 'Edit this language', 'mde' ),
            );
        }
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
        'shared'  => __( 'Uses the shared layout', 'mde' ),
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
                        <a class="button button-secondary" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'tpm9_use_builtin_layout', 'type' => $item['type'], 'lang' => $item['lang'] ?? '' ), admin_url( 'admin-post.php' ) ), 'tpm9_builtin_' . $item['type'] ) ); ?>"><?php echo esc_html( '' !== ($item['lang'] ?? '') ? __( 'Use the shared layout', 'mde' ) : __( 'Use built-in layout', 'mde' ) ); ?></a>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <p><a class="button button-secondary" href="<?php echo esc_url( admin_url( 'edit.php?post_type=mde_tour&page=tpm9-extras' ) ); ?>"><?php esc_html_e( 'Edit camp and activities for tours', 'mde' ); ?></a></p>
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
    wp_enqueue_script( 'tpm9-layout-editor', get_theme_file_uri( 'assets/js/layout-editor.js' ), array( 'wp-data', 'wp-i18n', 'wp-dom-ready', 'wp-notices' ), function_exists( 'tpm9_asset_version' ) ? tpm9_asset_version( 'assets/js/layout-editor.js' ) : TPM9_THEME_VERSION, true );
    wp_add_inline_script( 'tpm9-layout-editor', 'window.TPM9LayoutEditor = ' . wp_json_encode( array( 'dashboard' => tpm9_dashboard_url( 'visual' ) ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';', 'before' );
}
add_action( 'enqueue_block_editor_assets', 'tpm9_visual_layout_notice' );
