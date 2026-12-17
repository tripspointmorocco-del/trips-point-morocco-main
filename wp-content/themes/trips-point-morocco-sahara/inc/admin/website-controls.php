<?php
/**
 * Website editing and management tabs in the Trips Point dashboard.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

const TPM9_SITE_CONTENT_SLUG = 'tpm9-site-content';

function tpm9_register_site_content_screen() {
    add_pages_page( __( 'Site Content', 'mde' ), __( 'Site Content', 'mde' ), 'edit_theme_options', TPM9_SITE_CONTENT_SLUG, 'tpm9_site_content_screen' );
}
add_action( 'admin_menu', 'tpm9_register_site_content_screen' );

function tpm9_site_content_screen() {
    tpm9_dashboard_screen( 'website', true );
}

function tpm9_site_content_hook() {
    return get_plugin_page_hookname( TPM9_SITE_CONTENT_SLUG, 'edit.php?post_type=page' );
}

function tpm9_site_content_url() {
    return add_query_arg( array( 'post_type' => 'page', 'page' => TPM9_SITE_CONTENT_SLUG ), admin_url( 'edit.php' ) );
}

function tpm9_dashboard_url( $tab = 'overview' ) {
    return add_query_arg( array( 'page' => TPM9_DASHBOARD_SLUG, 'tab' => $tab ), admin_url( 'admin.php' ) );
}

function tpm9_dashboard_tabs() {
    $tabs = array( 'overview' => __( 'Overview', 'mde' ) );
    if ( current_user_can( 'edit_theme_options' ) ) {
        $tabs['website'] = __( 'Website', 'mde' );
        $tabs['visual']  = __( 'Visual editing', 'mde' );
    }
    $tabs['content'] = __( 'Content', 'mde' );
    if ( tpm9_dashboard_can_see_bookings() || ( tpm9_booking_available() && current_user_can( 'manage_options' ) ) ) {
        $tabs['bookings'] = __( 'Bookings', 'mde' );
    }
    if ( current_user_can( 'manage_options' ) ) {
        $tabs['settings'] = __( 'Settings', 'mde' );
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
            'blogname'        => __( 'Site name', 'mde' ),
            'blogdescription' => __( 'Tagline below the site name', 'mde' ),
        );
    }
    if ( current_user_can( 'edit_theme_options' ) ) {
        $fields['hero'] = array(
            'mde_hero_title'    => __( 'Main heading', 'mde' ),
            'mde_hero_accent'   => __( 'Accent heading', 'mde' ),
            'mde_hero_subtitle' => __( 'Homepage subtitle', 'mde' ),
        );
        $fields['gallery'] = array(
            'mde_home_gallery_title' => __( 'Gallery heading', 'mde' ),
            'mde_home_gallery_ids'   => __( 'Gallery image IDs', 'mde' ),
        );
        // Business details used in the header, footer, contact buttons and trust lines.
        $fields['contact'] = array(
            'mde_phone'    => __( 'Phone (as shown)', 'mde' ),
            'mde_whatsapp' => __( 'WhatsApp number, digits with country code (e.g. 212612345678)', 'mde' ),
            'mde_email'    => __( 'Contact email', 'mde' ),
            'mde_address'  => __( 'Address', 'mde' ),
            'mde_license'  => __( 'Licence or registration number (shown in the footer)', 'mde' ),
        );
        $fields['social'] = array(
            'mde_facebook'           => __( 'Facebook page', 'mde' ),
            'mde_instagram'          => __( 'Instagram profile', 'mde' ),
            'mde_youtube'            => __( 'YouTube channel', 'mde' ),
            'mde_tripadvisor'        => __( 'Tripadvisor page', 'mde' ),
            'mde_google_reviews_url' => __( 'Google reviews page', 'mde' ),
        );
    }
    return $fields;
}

/**
 * Input type of a quick-edit field: email, url, tel or text.
 *
 * @param string $key Setting name.
 * @return string
 */
function tpm9_website_field_type( $key ) {
    if ( 'mde_email' === $key ) {
        return 'email';
    }
    if ( in_array( $key, array( 'mde_facebook', 'mde_instagram', 'mde_youtube', 'mde_tripadvisor', 'mde_google_reviews_url' ), true ) ) {
        return 'url';
    }
    return in_array( $key, array( 'mde_phone', 'mde_whatsapp' ), true ) ? 'tel' : 'text';
}

/**
 * Clean a submitted quick-edit value the way the Customizer does for the same setting.
 *
 * @param string $key   Setting name.
 * @param string $value Raw (unslashed) value.
 * @return string|WP_Error
 */
function tpm9_website_field_clean( $key, $value ) {
    if ( 'mde_home_gallery_ids' === $key ) {
        return implode( ',', tpm9_home_gallery_ids( $value ) );
    }
    if ( 'mde_whatsapp' === $key ) {
        return preg_replace( '/\D+/', '', $value );
    }
    switch ( tpm9_website_field_type( $key ) ) {
        case 'email':
            $value = trim( $value );
            return '' === $value || is_email( $value ) ? sanitize_email( $value ) : new WP_Error( 'bad-email' );
        case 'url':
            return esc_url_raw( trim( $value ), array( 'http', 'https' ) );
    }
    return sanitize_text_field( $value );
}

function tpm9_dashboard_save_website() {
    if ( ! current_user_can( 'edit_posts' ) || ! current_user_can( 'edit_theme_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to edit this website.', 'mde' ), '', array( 'response' => 403 ) );
    }

    $group  = isset( $_POST['group'] ) && is_string( $_POST['group'] ) ? sanitize_key( wp_unslash( $_POST['group'] ) ) : '';
    $groups = tpm9_dashboard_website_fields();
    if ( ! isset( $groups[ $group ] ) ) {
        wp_die( esc_html__( 'You do not have permission to edit these settings.', 'mde' ), '', array( 'response' => 403 ) );
    }
    check_admin_referer( 'tpm9_save_website_' . $group );

    $return_to_pages = isset( $_POST['return_to'] ) && 'pages' === $_POST['return_to'];
    $redirect = $return_to_pages ? tpm9_site_content_url() : tpm9_dashboard_url( 'website' );

    // Validate the whole submission before changing any settings.
    $values = array();
    foreach ( $groups[ $group ] as $key => $label ) {
        if ( ! isset( $_POST[ $key ] ) || ! is_string( $_POST[ $key ] ) ) {
            wp_die( esc_html__( 'A required settings field was missing.', 'mde' ), '', array( 'response' => 400 ) );
        }
        $value = tpm9_website_field_clean( $key, wp_unslash( $_POST[ $key ] ) );
        if ( is_wp_error( $value ) ) {
            wp_safe_redirect( add_query_arg( 'status', $value->get_error_code(), $redirect ) );
            exit;
        }
        $values[ $key ] = $value;
    }
    if ( isset( $values['blogname'] ) && '' === $values['blogname'] ) {
        wp_safe_redirect( add_query_arg( 'status', 'empty-name', $redirect ) );
        exit;
    }
    foreach ( $values as $key => $value ) {
        if ( 'identity' === $group ) {
            update_option( $key, $value );
        } elseif ( $value !== tpm9_website_field_value( $key ) ) {
            set_theme_mod( $key, $value );
        }
    }

    wp_safe_redirect( add_query_arg( 'status', 'saved', $redirect ) );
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

/**
 * The value a quick-edit field shows: what the site uses now.
 *
 * @param string $key Setting name.
 * @return string
 */
function tpm9_website_field_value( $key ) {
    if ( in_array( $key, array( 'blogname', 'blogdescription' ), true ) ) {
        return (string) get_option( $key );
    }
    return array_key_exists( $key, tpm9_copy_defaults() ) ? tpm9_mod( $key ) : (string) get_theme_mod( $key, '' );
}

function tpm9_dashboard_website( $from_pages = false ) {
    $titles = array(
        'identity' => __( 'Site identity', 'mde' ),
        'hero'     => __( 'Homepage hero text', 'mde' ),
        'gallery'  => __( 'Homepage photo gallery', 'mde' ),
        'contact'  => __( 'Contact and business details', 'mde' ),
        'social'   => __( 'Social and review pages', 'mde' ),
    );
    $previews = array(
        'identity' => array( 'title_tagline', __( 'Logo and identity preview', 'mde' ) ),
        'hero'     => array( 'mde_hero', __( 'Hero photos and preview', 'mde' ) ),
        'gallery'  => array( 'mde_home_layout', __( 'Gallery position and visibility', 'mde' ) ),
        'contact'  => array( 'mde_contact', __( 'Contact and booking settings', 'mde' ) ),
        'social'   => array( 'mde_footer', __( 'Footer preview', 'mde' ) ),
    );
    $status = isset( $_GET['status'] ) && is_string( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
    $messages = array(
        'saved'      => __( 'Website settings saved.', 'mde' ),
        'empty-name' => __( 'Enter a site name before saving.', 'mde' ),
        'bad-email'  => __( 'That email address is not valid; nothing was saved.', 'mde' ),
    );
    if ( isset( $messages[ $status ] ) ) {
        $saved = 'saved' === $status;
        ?>
        <div class="notice notice-<?php echo $saved ? 'success' : 'error'; ?>" role="status"><p>
            <?php echo esc_html( $messages[ $status ] ); ?>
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
                    <?php if ( $from_pages ) : ?>
                        <input type="hidden" name="return_to" value="pages">
                    <?php endif; ?>
                    <?php wp_nonce_field( 'tpm9_save_website_' . $group ); ?>
                    <?php foreach ( $fields as $key => $label ) : ?>
                        <label for="<?php echo esc_attr( 'tpd-' . $key ); ?>"><?php echo esc_html( $label ); ?></label>
                        <input type="<?php echo esc_attr( tpm9_website_field_type( $key ) ); ?>" id="<?php echo esc_attr( 'tpd-' . $key ); ?>" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( tpm9_website_field_value( $key ) ); ?>"<?php echo 'mde_whatsapp' === $key ? ' inputmode="numeric"' : ''; ?> <?php if ( 'blogname' === $key ) : ?>required<?php endif; ?> <?php if ( 'mde_home_gallery_ids' === $key ) : ?>data-tpm9-gallery<?php endif; ?>>
                    <?php endforeach; ?>
                    <div class="tpd-form__actions">
                        <button type="submit" class="button button-primary"><?php esc_html_e( 'Save changes', 'mde' ); ?></button>
                        <a href="<?php echo esc_url( tpm9_customizer_url( $previews[ $group ][0] ) ); ?>"><?php echo esc_html( $previews[ $group ][1] ); ?></a>
                    </div>
                </form>
            </section>
        <?php endforeach; ?>
    </div>
    <?php
    tpm9_dashboard_editor_links( __( 'Design and layout', 'mde' ), array(
        array( __( 'Homepage layout', 'mde' ), tpm9_customizer_url( 'mde_home_layout' ), __( 'Reorder sections and choose a page to show on the homepage.', 'mde' ) ),
        array( __( 'Homepage sections', 'mde' ), tpm9_customizer_url( 'mde_home_sections' ), __( 'Edit section copy, images, links, and visibility.', 'mde' ) ),
        array( __( 'Typography', 'mde' ), tpm9_customizer_url( 'mde_typography' ), __( 'Choose body and heading fonts and preview text sizes.', 'mde' ) ),
        array( __( 'Colors and corners', 'mde' ), tpm9_customizer_url( 'mde_brand' ), __( 'Change site colors and the shape of cards and buttons.', 'mde' ) ),
        array( __( 'Header and mobile menu', 'mde' ), tpm9_customizer_url( 'mde_navigation' ), __( 'Change header buttons, language controls, and the fallback menu.', 'mde' ) ),
        array( __( 'Navigation menus', 'mde' ), admin_url( 'nav-menus.php' ), __( 'Edit links and assign the primary and footer menus.', 'mde' ) ),
        array( __( 'Footer and social links', 'mde' ), tpm9_customizer_url( 'mde_footer' ), __( 'Edit footer text, social profiles, and floating buttons.', 'mde' ) ),
    ) );
    $text_links = array(
        array( __( 'Contact and booking links', 'mde' ), tpm9_customizer_url( 'mde_contact' ), __( 'Update phone, WhatsApp, email, and the booking button.', 'mde' ) ),
        array( __( 'Plan Your Trip form', 'mde' ), tpm9_customizer_url( 'mde_plan_form' ), __( 'Edit form text, field labels, and the WhatsApp draft.', 'mde' ) ),
        array( __( 'Shop, Cart, Checkout & My Account', 'mde' ), tpm9_customizer_url( 'mde_commerce_copy' ), __( 'Edit the headings, messages, and buttons shown when WooCommerce is inactive.', 'mde' ) ),
        array( __( 'Homepage text', 'mde' ), tpm9_customizer_url( 'mde_home_extra_copy' ), __( 'Edit the trust bar fallback text, rating labels, and hero screen reader label.', 'mde' ) ),
        array( __( 'Travel Guide text', 'mde' ), tpm9_customizer_url( 'mde_guide_copy' ), __( 'Edit article labels, bylines, review links, and listing fallbacks.', 'mde' ) ),
        array( __( 'Blog, archives, and 404', 'mde' ), tpm9_customizer_url( 'mde_page_text' ), __( 'Change listing text, filters, and the page-not-found message.', 'mde' ) ),
        array( __( 'Tour page text', 'mde' ), tpm9_customizer_url( 'mde_tour_extra_copy' ), __( 'Edit gallery, itinerary, route map, quote, and review text.', 'mde' ) ),
        array( __( 'Tours archive text', 'mde' ), tpm9_customizer_url( 'mde_catalog_copy' ), __( 'Edit result counts, archive statistics, and category fallback text.', 'mde' ) ),
        array( __( 'Tour labels and booking messages', 'mde' ), tpm9_customizer_url( 'mde_labels' ), __( 'Edit the View prices button and other shared text across tour pages and booking forms.', 'mde' ) ),
        array( __( 'Accessibility and interface messages', 'mde' ), tpm9_customizer_url( 'mde_accessibility' ), __( 'Edit screen reader labels, menu labels, and other interface copy.', 'mde' ) ),
    );
    if ( function_exists( 'tpmtours3_booking_copy_fields' ) ) {
        $text_links[] = array( __( 'Tour booking responses', 'mde' ), tpm9_customizer_url( 'mde_booking_responses' ), __( 'Edit availability, coupon, and booking confirmation messages.', 'mde' ) );
    }
    if ( current_user_can( 'edit_css' ) ) {
        $text_links[] = array( __( 'Additional CSS', 'mde' ), tpm9_customizer_url( 'custom_css' ), __( 'Preview and publish advanced visual changes.', 'mde' ) );
    }
    tpm9_dashboard_editor_links( __( 'Site text and links', 'mde' ), $text_links );
}

function tpm9_dashboard_content() {
    $links = array();
    $types = array(
        'page'     => __( 'Edit pages such as About and Contact.', 'mde' ),
        'post'     => __( 'Edit blog posts, travel guides, featured images, and galleries.', 'mde' ),
        'mde_tour' => __( 'Edit itineraries, galleries, pricing, and tour availability.', 'mde' ),
        'mde_faq'  => __( 'Publish and organize frequently asked questions.', 'mde' ),
    );
    foreach ( $types as $type => $description ) {
        $object = get_post_type_object( $type );
        if ( $object && $object->show_ui && current_user_can( $object->cap->edit_posts ) ) {
            $links[] = array( $object->labels->name, admin_url( 'edit.php?post_type=' . $type ), $description );
        }
    }
    foreach ( array( 'mde_destination', 'mde_tour_type' ) as $taxonomy ) {
        $object = get_taxonomy( $taxonomy );
        if ( $object && $object->show_ui && current_user_can( $object->cap->manage_terms ) ) {
            $links[] = array( $object->labels->name, admin_url( 'edit-tags.php?taxonomy=' . $taxonomy . '&post_type=mde_tour' ), __( 'Organize tours and manage listing filters.', 'mde' ) );
        }
    }
    if ( current_user_can( 'upload_files' ) ) {
        $links[] = array( __( 'Media Library', 'mde' ), admin_url( 'upload.php' ), __( 'Manage photos, videos, and other uploads.', 'mde' ) );
    }
    if ( current_user_can( 'moderate_comments' ) ) {
        $links[] = array( __( 'Comments and tour reviews', 'mde' ), admin_url( 'edit-comments.php' ), __( 'Approve, reply to, and moderate comments.', 'mde' ) );
    }
    if ( current_user_can( 'edit_others_posts' ) && post_type_exists( 'mde_tour' ) ) {
        $links[] = array( __( 'Tour content and maps', 'mde' ), tpm9_tour_content_url(), __( 'Apply prepared maps and tour copy, and track real guest reviews.', 'mde' ) );
    }
    tpm9_dashboard_editor_links( __( 'Content editors', 'mde' ), $links );
    $blog = array();
    if ( current_user_can( get_post_type_object( 'post' )->cap->create_posts ) ) {
        $blog[] = array( __( 'Write a blog post', 'mde' ), admin_url( 'post-new.php' ), __( 'Add text, images, and Gallery blocks in the WordPress editor.', 'mde' ) );
    }
    foreach ( array( 'category', 'post_tag' ) as $taxonomy ) {
        $object = get_taxonomy( $taxonomy );
        if ( $object && current_user_can( $object->cap->manage_terms ) ) {
            $blog[] = array( $object->labels->name, admin_url( 'edit-tags.php?taxonomy=' . $taxonomy ), __( 'Organize blog posts and travel guides.', 'mde' ) );
        }
    }
    if ( current_user_can( 'edit_theme_options' ) ) {
        $blog[] = array( __( 'Blog layout and text', 'mde' ), tpm9_customizer_url( 'mde_page_text' ), __( 'Edit the blog heading, introductory text, and posts per page.', 'mde' ) );
    }
    tpm9_dashboard_editor_links( __( 'Blog', 'mde' ), $blog );
}

function tpm9_dashboard_bookings_screen() {
    $links = array();
    if ( tpm9_dashboard_can_see_bookings() ) {
        $links[] = array( __( 'All bookings', 'mde' ), admin_url( 'edit.php?post_type=tpm_booking' ), __( 'Open booking records and update their status.', 'mde' ) );
    }
    if ( tpm9_booking_available() && current_user_can( 'manage_options' ) ) {
        $links[] = array( __( 'Booking settings', 'mde' ), admin_url( 'edit.php?post_type=mde_tour&page=tpmtours3-settings' ), __( 'Manage booking emails, capacity, deposits, and coupons.', 'mde' ) );
    }
    tpm9_dashboard_editor_links( __( 'Manage bookings', 'mde' ), $links );
    if ( tpm9_dashboard_can_see_bookings() ) {
        tpm9_dashboard_booking_activity();
    }
}

function tpm9_dashboard_settings() {
    $links = array(
        array( __( 'General settings', 'mde' ), admin_url( 'options-general.php' ), __( 'Manage site identity, the administrator email, and timezone.', 'mde' ) ),
        array( __( 'Writing settings', 'mde' ), admin_url( 'options-writing.php' ), __( 'Set publishing defaults for blog posts.', 'mde' ) ),
        array( __( 'Reading settings', 'mde' ), admin_url( 'options-reading.php' ), __( 'Choose the homepage and posts page and manage search visibility.', 'mde' ) ),
        array( __( 'Permalinks', 'mde' ), admin_url( 'options-permalink.php' ), __( 'Manage the URL structure for the site.', 'mde' ) ),
        array( __( 'Discussion settings', 'mde' ), admin_url( 'options-discussion.php' ), __( 'Set comment and moderation defaults.', 'mde' ) ),
        array( __( 'Media settings', 'mde' ), admin_url( 'options-media.php' ), __( 'Set image sizes and upload organization.', 'mde' ) ),
    );
    if ( current_user_can( 'manage_privacy_options' ) ) {
        $links[] = array( __( 'Privacy settings', 'mde' ), admin_url( 'options-privacy.php' ), __( 'Set the site’s privacy policy page.', 'mde' ) );
    }
    if ( function_exists( 'pll_languages_list' ) ) {
        $links[] = array( __( 'Languages', 'mde' ), admin_url( 'admin.php?page=mlang' ), __( 'Manage your site’s languages in Polylang.', 'mde' ) );
        $links[] = array( __( 'String translations', 'mde' ), admin_url( 'admin.php?page=mlang_strings' ), __( 'Translate shared site text and labels.', 'mde' ) );
    }
    tpm9_dashboard_editor_links( __( 'WordPress settings', 'mde' ), $links );

    $maintenance = array();
    if ( current_user_can( 'list_users' ) ) {
        $maintenance[] = array( __( 'Users', 'mde' ), admin_url( 'users.php' ), __( 'Manage users and their WordPress roles.', 'mde' ) );
    }
    if ( current_user_can( 'activate_plugins' ) ) {
        $maintenance[] = array( __( 'Plugins', 'mde' ), admin_url( 'plugins.php' ), __( 'Manage installed plugins.', 'mde' ) );
    }
    if ( current_user_can( 'switch_themes' ) ) {
        $maintenance[] = array( __( 'Themes', 'mde' ), admin_url( 'themes.php' ), __( 'Manage installed WordPress themes.', 'mde' ) );
    }
    if ( current_user_can( 'update_core' ) || current_user_can( 'update_plugins' ) || current_user_can( 'update_themes' ) ) {
        $maintenance[] = array( __( 'Updates', 'mde' ), admin_url( 'update-core.php' ), __( 'Check WordPress, plugin, and theme updates.', 'mde' ) );
    }
    if ( current_user_can( 'view_site_health_checks' ) ) {
        $maintenance[] = array( __( 'Site Health', 'mde' ), admin_url( 'site-health.php' ), __( 'Review WordPress diagnostics and server information.', 'mde' ) );
    }
    if ( current_user_can( 'export' ) ) {
        $maintenance[] = array( __( 'Export content', 'mde' ), admin_url( 'export.php' ), __( 'Download a WordPress content export.', 'mde' ) );
    }
    tpm9_dashboard_editor_links( __( 'Administration', 'mde' ), $maintenance );
}

function tpm9_itinerary_maps_box() {
    add_meta_box( 'tpm9-itinerary-maps', __( 'Itinerary – Map images', 'mde' ), 'tpm9_itinerary_maps_fields', 'mde_tour', 'normal' );
}
add_action( 'add_meta_boxes_mde_tour', 'tpm9_itinerary_maps_box' );

function tpm9_itinerary_maps_fields( $post ) {
    $ids = wp_parse_id_list( get_post_meta( $post->ID, '_tpm9_itinerary_map_ids', true ) );
    wp_nonce_field( 'tpm9_itinerary_maps', 'tpm9_itinerary_maps_nonce' );
    ?>
    <p><?php esc_html_e( 'Map images appear in the itinerary before the day-by-day program, in the order you select.', 'mde' ); ?></p>
    <p>
        <label for="tpm9_itinerary_map_ids"><?php esc_html_e( 'Map image IDs (comma-separated)', 'mde' ); ?></label>
        <input class="widefat" type="text" id="tpm9_itinerary_map_ids" name="tpm9_itinerary_map_ids" data-tpm9-route-maps value="<?php echo esc_attr( implode( ',', $ids ) ); ?>">
    </p>
    <?php
}

function tpm9_save_itinerary_maps( $post_id ) {
    if ( ! isset( $_POST['tpm9_itinerary_maps_nonce'], $_POST['tpm9_itinerary_map_ids'] )
        || ! is_string( $_POST['tpm9_itinerary_maps_nonce'] )
        || ! is_string( $_POST['tpm9_itinerary_map_ids'] )
        || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tpm9_itinerary_maps_nonce'] ) ), 'tpm9_itinerary_maps' )
        || wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id )
        || ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    $ids = wp_parse_id_list( wp_unslash( $_POST['tpm9_itinerary_map_ids'] ) );
    $ids = array_filter( $ids, 'wp_attachment_is_image' );
    if ( $ids ) {
        update_post_meta( $post_id, '_tpm9_itinerary_map_ids', implode( ',', $ids ) );
    } else {
        delete_post_meta( $post_id, '_tpm9_itinerary_map_ids' );
    }
}
add_action( 'save_post_mde_tour', 'tpm9_save_itinerary_maps' );

function tpm9_itinerary_accommodation_box() {
    add_meta_box( 'tpm9-itinerary-accommodation', __( 'Itinerary - Accommodation', 'mde' ), 'tpm9_itinerary_accommodation_fields', 'mde_tour', 'normal' );
}
add_action( 'add_meta_boxes_mde_tour', 'tpm9_itinerary_accommodation_box' );

function tpm9_itinerary_accommodation_fields( $post ) {
    $days = tpm92_lines( tpm92_meta( $post->ID, 'itinerary' ) );
    if ( ! $days ) {
        echo '<p>' . esc_html__( 'Save the itinerary days first to add accommodation to them.', 'mde' ) . '</p>';
        return;
    }

    $saved = (array) get_post_meta( $post->ID, '_tpm9_itinerary_accommodation', true );
    wp_nonce_field( 'tpm9_itinerary_accommodation', 'tpm9_itinerary_accommodation_nonce' );
    foreach ( $days as $index => $line ) {
        $number = $index + 1;
        $title  = trim( explode( '|', $line, 2 )[0] );
        $prefix = 'tpm9-accommodation-' . $number;
        $fields = $saved[ $number ] ?? array();
        ?>
        <fieldset>
            <legend><strong><?php echo esc_html( $title ?: sprintf( __( 'Day %d', 'mde' ), $number ) ); ?></strong></legend>
            <p><label for="<?php echo esc_attr( $prefix . '-description' ); ?>"><?php esc_html_e( 'Accommodation description', 'mde' ); ?></label>
                <textarea class="widefat" id="<?php echo esc_attr( $prefix . '-description' ); ?>" name="tpm9_accommodation[<?php echo esc_attr( (string) $number ); ?>][description]" rows="2"><?php echo esc_textarea( $fields['description'] ?? '' ); ?></textarea></p>
            <p><label for="<?php echo esc_attr( $prefix . '-options' ); ?>"><?php esc_html_e( 'Accommodation options, one per line', 'mde' ); ?></label>
                <textarea class="widefat" id="<?php echo esc_attr( $prefix . '-options' ); ?>" name="tpm9_accommodation[<?php echo esc_attr( (string) $number ); ?>][options]" rows="2" placeholder="<?php esc_attr_e( 'Comfortable desert camp', 'mde' ); ?>"><?php echo esc_textarea( $fields['options'] ?? '' ); ?></textarea></p>
        </fieldset>
        <?php
    }
}

function tpm9_save_itinerary_accommodation( $post_id ) {
    $nonce = $_POST['tpm9_itinerary_accommodation_nonce'] ?? '';
    $input = $_POST['tpm9_accommodation'] ?? null;
    if ( ! is_string( $nonce ) || ! is_array( $input )
        || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $nonce ) ), 'tpm9_itinerary_accommodation' )
        || wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id )
        || ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    $saved = array();
    foreach ( wp_unslash( $input ) as $number => $fields ) {
        if ( ! is_int( $number ) || $number < 1 || ! is_array( $fields ) ) {
            continue;
        }
        $description = sanitize_textarea_field( $fields['description'] ?? '' );
        $options     = sanitize_textarea_field( $fields['options'] ?? '' );
        if ( '' !== $description || '' !== $options ) {
            $saved[ $number ] = array( 'description' => $description, 'options' => $options );
        }
    }

    if ( $saved ) {
        update_post_meta( $post_id, '_tpm9_itinerary_accommodation', wp_slash( $saved ) );
    } else {
        delete_post_meta( $post_id, '_tpm9_itinerary_accommodation' );
    }
}
add_action( 'save_post_mde_tour', 'tpm9_save_itinerary_accommodation' );

/**
 * Use the native media library on the Website tab and in the tour editor.
 */
function tpm9_gallery_editor_assets( $hook ) {
    $screen = get_current_screen();
    $tab = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only used to scope assets.
    $website = current_user_can( 'edit_theme_options' ) && (
        tpm9_site_content_hook() === $hook ||
        ( 'toplevel_page_' . TPM9_DASHBOARD_SLUG === $hook && 'website' === $tab )
    );
    $tour = $screen && 'post' === $screen->base && 'mde_tour' === $screen->post_type;
    if ( ! current_user_can( 'upload_files' ) || ( ! $website && ! $tour ) ) {
        return;
    }

    wp_enqueue_media();
    wp_enqueue_script( 'tpm9-gallery-editor', get_theme_file_uri( 'assets/js/gallery-editor.js' ), array( 'media-editor' ), tpm9_asset_version( 'assets/js/gallery-editor.js' ), true );
    wp_localize_script( 'tpm9-gallery-editor', 'TPM9GalleryEditor', array(
        'choose'     => __( 'Choose gallery images', 'mde' ),
        'clear'      => __( 'Clear gallery', 'mde' ),
        'chooseMaps' => __( 'Choose map images', 'mde' ),
        'clearMaps'  => __( 'Remove map images', 'mde' ),
    ) );
}
add_action( 'admin_enqueue_scripts', 'tpm9_gallery_editor_assets' );
