<?php
/**
 * Website editing and management tabs in the Trips Point dashboard.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function tpm9_dashboard_url( $tab = 'overview' ) {
    return add_query_arg( array( 'page' => TPM9_DASHBOARD_SLUG, 'tab' => $tab ), admin_url( 'admin.php' ) );
}

function tpm9_dashboard_tabs() {
    $tabs = array();
    if ( current_user_can( 'edit_theme_options' ) ) {
        $tabs['website'] = __( 'Website', 'trips-point-morocco-native' );
    }
    $tabs['content'] = __( 'Content', 'trips-point-morocco-native' );
    if ( current_user_can( 'manage_options' ) ) {
        $tabs['settings'] = __( 'Settings', 'trips-point-morocco-native' );
        $tabs['setup'] = __( 'Setup & Migration', 'trips-point-morocco-native' );
    }
    return $tabs;
}

/**
 * Labels for the quick-edit fields, grouped by where WordPress stores them.
 */
function tpm9_dashboard_website_fields() {
    $fields = array();
    if ( current_user_can( 'manage_options' ) ) {
        $fields['identity'] = array(
            'blogname'        => __( 'Site name', 'trips-point-morocco-native' ),
            'blogdescription' => __( 'Tagline below the site name', 'trips-point-morocco-native' ),
        );
    }
    if ( current_user_can( 'edit_theme_options' ) ) {
        $fields['hero'] = array(
            'mde_hero_title'    => __( 'Main heading', 'trips-point-morocco-native' ),
            'mde_hero_accent'   => __( 'Accent heading', 'trips-point-morocco-native' ),
            'mde_hero_subtitle' => __( 'Homepage subtitle', 'trips-point-morocco-native' ),
        );
        $fields['gallery'] = array(
            'mde_home_gallery_title' => __( 'Gallery heading', 'trips-point-morocco-native' ),
            'mde_home_gallery_ids'   => __( 'Gallery image IDs', 'trips-point-morocco-native' ),
        );
    }
    return $fields;
}

function tpm9_dashboard_save_website() {
    if ( ! current_user_can( 'edit_posts' ) || ! current_user_can( 'edit_theme_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to edit this website.', 'trips-point-morocco-native' ), '', array( 'response' => 403 ) );
    }

    $group  = isset( $_POST['group'] ) && is_string( $_POST['group'] ) ? sanitize_key( wp_unslash( $_POST['group'] ) ) : '';
    $groups = tpm9_dashboard_website_fields();
    if ( ! isset( $groups[ $group ] ) ) {
        wp_die( esc_html__( 'You do not have permission to edit these settings.', 'trips-point-morocco-native' ), '', array( 'response' => 403 ) );
    }
    check_admin_referer( 'tpm9_save_website_' . $group );

    // Validate the whole submission before changing any settings.
    $values = array();
    foreach ( $groups[ $group ] as $key => $label ) {
        if ( ! isset( $_POST[ $key ] ) || ! is_string( $_POST[ $key ] ) ) {
            wp_die( esc_html__( 'A required settings field was missing.', 'trips-point-morocco-native' ), '', array( 'response' => 400 ) );
        }
        $value = wp_unslash( $_POST[ $key ] );
        $values[ $key ] = 'mde_home_gallery_ids' === $key ? implode( ',', tpm9_home_gallery_ids( $value ) ) : sanitize_text_field( $value );
    }
    if ( isset( $values['blogname'] ) && '' === $values['blogname'] ) {
        wp_safe_redirect( add_query_arg( 'status', 'empty-name', tpm9_dashboard_url( 'website' ) ) );
        exit;
    }
    foreach ( $values as $key => $value ) {
        if ( 'identity' === $group ) {
            update_option( $key, $value );
        } elseif ( $value !== tpm9_mod( $key ) ) {
            set_theme_mod( $key, $value );
        }
    }

    wp_safe_redirect( add_query_arg( 'status', 'saved', tpm9_dashboard_url( 'website' ) ) );
    exit;
}
add_action( 'admin_post_tpm9_save_website', 'tpm9_dashboard_save_website' );

/**
 * Print a group of links to the native settings and content editors.
 *
 * @param string $title Group heading.
 * @param array  $links Entries with a label, URL and description.
 */
function tpm9_dashboard_editor_links( $title, $links ) {
    if ( ! $links ) {
        return;
    }
    ?>
    <section class="tpd-card tpd-editors">
        <header class="tpd-card__head"><h2><?php echo esc_html( $title ); ?></h2></header>
        <ul class="tpd-editor-list">
            <?php foreach ( $links as list( $label, $url, $description ) ) : ?>
                <li>
                    <a href="<?php echo esc_url( $url ); ?>">
                        <strong><?php echo esc_html( $label ); ?></strong>
                        <span class="tpd-sub"><?php echo esc_html( $description ); ?></span>
                        <span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php
}

function tpm9_dashboard_website() {
    $titles = array(
        'identity' => __( 'Site identity', 'trips-point-morocco-native' ),
        'hero'     => __( 'Homepage hero text', 'trips-point-morocco-native' ),
        'gallery'  => __( 'Homepage photo gallery', 'trips-point-morocco-native' ),
    );
    $previews = array(
        'identity' => array( 'title_tagline', __( 'Logo and identity preview', 'trips-point-morocco-native' ) ),
        'hero'     => array( 'mde_hero', __( 'Hero photos and preview', 'trips-point-morocco-native' ) ),
        'gallery'  => array( 'mde_home_layout', __( 'Gallery position and visibility', 'trips-point-morocco-native' ) ),
    );
    $status = isset( $_GET['status'] ) && is_string( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
    if ( 'saved' === $status || 'empty-name' === $status ) {
        $saved = 'saved' === $status;
        ?>
        <div class="notice notice-<?php echo $saved ? 'success' : 'error'; ?>" role="status"><p>
            <?php echo esc_html( $saved ? __( 'Website settings saved.', 'trips-point-morocco-native' ) : __( 'Enter a site name before saving.', 'trips-point-morocco-native' ) ); ?>
        </p></div>
        <?php
    }
    ?>
    <div class="tpd-control-grid">
        <?php foreach ( tpm9_dashboard_website_fields() as $group => $fields ) : ?>
            <section class="tpd-card">
                <header class="tpd-card__head"><h2><?php echo esc_html( $titles[ $group ] ); ?></h2></header>
                <form class="tpd-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                    <input type="hidden" name="action" value="tpm9_save_website">
                    <input type="hidden" name="group" value="<?php echo esc_attr( $group ); ?>">
                    <?php wp_nonce_field( 'tpm9_save_website_' . $group ); ?>
                    <?php foreach ( $fields as $key => $label ) : ?>
                        <label for="<?php echo esc_attr( 'tpd-' . $key ); ?>"><?php echo esc_html( $label ); ?></label>
                        <input type="text" id="<?php echo esc_attr( 'tpd-' . $key ); ?>" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( 'identity' === $group ? get_option( $key ) : tpm9_mod( $key ) ); ?>" <?php if ( 'blogname' === $key ) : ?>required<?php endif; ?> <?php if ( 'mde_home_gallery_ids' === $key ) : ?>data-tpm9-gallery<?php endif; ?>>
                    <?php endforeach; ?>
                    <div class="tpd-form__actions">
                        <button type="submit" class="button button-primary"><?php esc_html_e( 'Save changes', 'trips-point-morocco-native' ); ?></button>
                        <a href="<?php echo esc_url( tpm9_customizer_url( $previews[ $group ][0] ) ); ?>"><?php echo esc_html( $previews[ $group ][1] ); ?></a>
                    </div>
                </form>
            </section>
        <?php endforeach; ?>
    </div>
    <?php
    tpm9_dashboard_editor_links( __( 'Design and layout', 'trips-point-morocco-native' ), array(
        array( __( 'Homepage layout', 'trips-point-morocco-native' ), tpm9_customizer_url( 'mde_home_layout' ), __( 'Reorder sections and choose a page to show on the homepage.', 'trips-point-morocco-native' ) ),
        array( __( 'Homepage sections', 'trips-point-morocco-native' ), tpm9_customizer_url( 'mde_home_sections' ), __( 'Edit section copy, images, links, and visibility.', 'trips-point-morocco-native' ) ),
        array( __( 'Typography', 'trips-point-morocco-native' ), tpm9_customizer_url( 'mde_typography' ), __( 'Choose body and heading fonts and preview text sizes.', 'trips-point-morocco-native' ) ),
        array( __( 'Colors and corners', 'trips-point-morocco-native' ), tpm9_customizer_url( 'mde_brand' ), __( 'Change site colors and the shape of cards and buttons.', 'trips-point-morocco-native' ) ),
        array( __( 'Header and mobile menu', 'trips-point-morocco-native' ), tpm9_customizer_url( 'mde_navigation' ), __( 'Change header buttons, language controls, and the fallback menu.', 'trips-point-morocco-native' ) ),
        array( __( 'Navigation menus', 'trips-point-morocco-native' ), admin_url( 'nav-menus.php' ), __( 'Edit links and assign the primary and footer menus.', 'trips-point-morocco-native' ) ),
        array( __( 'Footer and social links', 'trips-point-morocco-native' ), tpm9_customizer_url( 'mde_footer' ), __( 'Edit footer text, social profiles, and floating buttons.', 'trips-point-morocco-native' ) ),
    ) );
    $text_links = array(
        array( __( 'Tour and contact inquiry forms', 'trips-point-morocco-native' ), tpm9_customizer_url( 'tpm_native_inquiries' ), __( 'Set the inquiry inbox and edit form labels and status messages.', 'trips-point-morocco-native' ) ),
        array( __( 'Contact and booking links', 'trips-point-morocco-native' ), tpm9_customizer_url( 'mde_contact' ), __( 'Update phone, WhatsApp, email, and the booking button.', 'trips-point-morocco-native' ) ),
        array( __( 'Blog, archives, and 404', 'trips-point-morocco-native' ), tpm9_customizer_url( 'mde_page_text' ), __( 'Change listing text, filters, and the page-not-found message.', 'trips-point-morocco-native' ) ),
        array( __( 'Tour labels and booking messages', 'trips-point-morocco-native' ), tpm9_customizer_url( 'mde_labels' ), __( 'Edit shared text across tour pages and booking forms.', 'trips-point-morocco-native' ) ),
        array( __( 'Accessibility and interface messages', 'trips-point-morocco-native' ), tpm9_customizer_url( 'mde_accessibility' ), __( 'Edit screen reader labels, menu labels, and other interface copy.', 'trips-point-morocco-native' ) ),
    );
    if ( current_user_can( 'edit_css' ) ) {
        $text_links[] = array( __( 'Additional CSS', 'trips-point-morocco-native' ), tpm9_customizer_url( 'custom_css' ), __( 'Preview and publish advanced visual changes.', 'trips-point-morocco-native' ) );
    }
    tpm9_dashboard_editor_links( __( 'Site text and links', 'trips-point-morocco-native' ), $text_links );
}

function tpm9_dashboard_content() {
    $links = array();
    $home = absint( get_option( 'page_on_front' ) );
    if ( $home && current_user_can( 'edit_post', $home ) ) {
        $links[] = array( __( 'Edit Home page', 'trips-point-morocco-native' ), get_edit_post_link( $home, 'raw' ), __( 'Edit the page body in your chosen WordPress editor.', 'trips-point-morocco-native' ) );
    }
    $types = array(
        'page'     => __( 'Edit pages such as About and Contact.', 'trips-point-morocco-native' ),
        'post'     => __( 'Edit blog posts, travel guides, featured images, and galleries.', 'trips-point-morocco-native' ),
        'tour' => __( 'Edit itineraries, galleries, pricing, and tour details.', 'trips-point-morocco-native' ),
        'mde_faq'  => __( 'Publish and organize frequently asked questions.', 'trips-point-morocco-native' ),
    );
    foreach ( $types as $type => $description ) {
        $object = get_post_type_object( $type );
        if ( $object && $object->show_ui && current_user_can( $object->cap->edit_posts ) ) {
            $links[] = array( $object->labels->name, admin_url( 'edit.php?post_type=' . $type ), $description );
        }
    }
    foreach ( array( 'mde_destination', 'mde_tour_type', 'tour_duration' ) as $taxonomy ) {
        $object = get_taxonomy( $taxonomy );
        if ( $object && $object->show_ui && current_user_can( $object->cap->manage_terms ) ) {
            $links[] = array( $object->labels->name, admin_url( 'edit-tags.php?taxonomy=' . $taxonomy . '&post_type=tour' ), __( 'Organize tours and manage listing filters.', 'trips-point-morocco-native' ) );
        }
    }
    if ( current_user_can( 'upload_files' ) ) {
        $links[] = array( __( 'Media Library', 'trips-point-morocco-native' ), admin_url( 'upload.php' ), __( 'Manage photos, videos, and other uploads.', 'trips-point-morocco-native' ) );
    }
    if ( current_user_can( 'moderate_comments' ) ) {
        $links[] = array( __( 'Comments and tour reviews', 'trips-point-morocco-native' ), admin_url( 'edit-comments.php' ), __( 'Approve, reply to, and moderate comments.', 'trips-point-morocco-native' ) );
    }
    tpm9_dashboard_editor_links( __( 'Content editors', 'trips-point-morocco-native' ), $links );
    $blog = array();
    if ( current_user_can( get_post_type_object( 'post' )->cap->create_posts ) ) {
        $blog[] = array( __( 'Write a blog post', 'trips-point-morocco-native' ), admin_url( 'post-new.php' ), __( 'Add text, images, and Gallery blocks in the WordPress editor.', 'trips-point-morocco-native' ) );
    }
    foreach ( array( 'category', 'post_tag' ) as $taxonomy ) {
        $object = get_taxonomy( $taxonomy );
        if ( $object && current_user_can( $object->cap->manage_terms ) ) {
            $blog[] = array( $object->labels->name, admin_url( 'edit-tags.php?taxonomy=' . $taxonomy ), __( 'Organize blog posts and travel guides.', 'trips-point-morocco-native' ) );
        }
    }
    if ( current_user_can( 'edit_theme_options' ) ) {
        $blog[] = array( __( 'Blog layout and text', 'trips-point-morocco-native' ), tpm9_customizer_url( 'mde_page_text' ), __( 'Edit the blog heading, introductory text, and posts per page.', 'trips-point-morocco-native' ) );
    }
    tpm9_dashboard_editor_links( __( 'Blog', 'trips-point-morocco-native' ), $blog );
}

function tpm9_dashboard_settings() {
    $links = array(
        array( __( 'General settings', 'trips-point-morocco-native' ), admin_url( 'options-general.php' ), __( 'Manage site identity, the administrator email, and timezone.', 'trips-point-morocco-native' ) ),
        array( __( 'Writing settings', 'trips-point-morocco-native' ), admin_url( 'options-writing.php' ), __( 'Set publishing defaults for blog posts.', 'trips-point-morocco-native' ) ),
        array( __( 'Reading settings', 'trips-point-morocco-native' ), admin_url( 'options-reading.php' ), __( 'Choose the homepage and posts page and manage search visibility.', 'trips-point-morocco-native' ) ),
        array( __( 'Permalinks', 'trips-point-morocco-native' ), admin_url( 'options-permalink.php' ), __( 'Manage the URL structure for the site.', 'trips-point-morocco-native' ) ),
        array( __( 'Discussion settings', 'trips-point-morocco-native' ), admin_url( 'options-discussion.php' ), __( 'Set comment and moderation defaults.', 'trips-point-morocco-native' ) ),
        array( __( 'Media settings', 'trips-point-morocco-native' ), admin_url( 'options-media.php' ), __( 'Set image sizes and upload organization.', 'trips-point-morocco-native' ) ),
    );
    if ( current_user_can( 'manage_privacy_options' ) ) {
        $links[] = array( __( 'Privacy settings', 'trips-point-morocco-native' ), admin_url( 'options-privacy.php' ), __( 'Set the site’s privacy policy page.', 'trips-point-morocco-native' ) );
    }
    if ( function_exists( 'pll_languages_list' ) ) {
        $links[] = array( __( 'Languages', 'trips-point-morocco-native' ), admin_url( 'admin.php?page=mlang' ), __( 'Manage your site’s languages in Polylang.', 'trips-point-morocco-native' ) );
        $links[] = array( __( 'String translations', 'trips-point-morocco-native' ), admin_url( 'admin.php?page=mlang_strings' ), __( 'Translate shared site text and labels.', 'trips-point-morocco-native' ) );
    }
    tpm9_dashboard_editor_links( __( 'WordPress settings', 'trips-point-morocco-native' ), $links );

    $maintenance = array();
    if ( current_user_can( 'list_users' ) ) {
        $maintenance[] = array( __( 'Users', 'trips-point-morocco-native' ), admin_url( 'users.php' ), __( 'Manage users and their WordPress roles.', 'trips-point-morocco-native' ) );
    }
    if ( current_user_can( 'activate_plugins' ) ) {
        $maintenance[] = array( __( 'Plugins', 'trips-point-morocco-native' ), admin_url( 'plugins.php' ), __( 'Manage installed plugins.', 'trips-point-morocco-native' ) );
    }
    if ( current_user_can( 'switch_themes' ) ) {
        $maintenance[] = array( __( 'Themes', 'trips-point-morocco-native' ), admin_url( 'themes.php' ), __( 'Manage installed WordPress themes.', 'trips-point-morocco-native' ) );
    }
    if ( current_user_can( 'update_core' ) || current_user_can( 'update_plugins' ) || current_user_can( 'update_themes' ) ) {
        $maintenance[] = array( __( 'Updates', 'trips-point-morocco-native' ), admin_url( 'update-core.php' ), __( 'Check WordPress, plugin, and theme updates.', 'trips-point-morocco-native' ) );
    }
    if ( current_user_can( 'view_site_health_checks' ) ) {
        $maintenance[] = array( __( 'Site Health', 'trips-point-morocco-native' ), admin_url( 'site-health.php' ), __( 'Review WordPress diagnostics and server information.', 'trips-point-morocco-native' ) );
    }
    if ( current_user_can( 'export' ) ) {
        $maintenance[] = array( __( 'Export content', 'trips-point-morocco-native' ), admin_url( 'export.php' ), __( 'Download a WordPress content export.', 'trips-point-morocco-native' ) );
    }
    tpm9_dashboard_editor_links( __( 'Administration', 'trips-point-morocco-native' ), $maintenance );
}

/**
 * Use the native media library on the Website tab and in the tour editor.
 */
function tpm9_gallery_editor_assets( $hook ) {
    $screen = get_current_screen();
    $tab = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only used to scope assets.
    $website = current_user_can( 'edit_theme_options' ) && (
        'appearance_page_tpm9-site-content' === $hook ||
        ( 'toplevel_page_' . TPM9_DASHBOARD_SLUG === $hook && 'website' === $tab )
    );
    $tour = $screen && 'post' === $screen->base && 'tour' === $screen->post_type;
    $destination = $screen && 'term' === $screen->base && 'mde_destination' === $screen->taxonomy;
    if ( ! current_user_can( 'upload_files' ) || ( ! $website && ! $tour && ! $destination ) ) {
        return;
    }

    wp_enqueue_media();
    wp_enqueue_script( 'tpm9-gallery-editor', get_theme_file_uri( 'assets/js/gallery-editor.js' ), array( 'media-editor' ), tpm9_asset_version( 'assets/js/gallery-editor.js' ), true );
    wp_localize_script( 'tpm9-gallery-editor', 'TPM9GalleryEditor', array(
        'choose' => __( 'Choose gallery images', 'trips-point-morocco-native' ),
        'choosePhoto' => __( 'Choose a photo', 'trips-point-morocco-native' ),
        'clear'  => __( 'Clear selection', 'trips-point-morocco-native' ),
    ) );
}
add_action( 'admin_enqueue_scripts', 'tpm9_gallery_editor_assets' );
