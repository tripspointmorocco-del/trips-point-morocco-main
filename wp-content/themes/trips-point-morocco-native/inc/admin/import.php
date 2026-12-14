<?php
/**
 * Opt-in demo content and migration of the Sahara tour database.
 *
 * @package TripsPoint
 */

defined( 'ABSPATH' ) || exit;

function tpm_native_setup_screen() {
    $messages = array(
        'demo'    => __( 'Demo installed. Review sample itineraries and prices before using them publicly.', 'trips-point-morocco-native' ),
        'migrate' => __( 'Migration finished. Check the Tours list and open a few existing tour URLs.', 'trips-point-morocco-native' ),
        'partial' => __( 'Some items could not be processed. Review the notices below, then retry after correcting the issue.', 'trips-point-morocco-native' ),
        'blocked' => __( 'Disable the old tour registration on the staging copy before migrating. Keep its data in WordPress.', 'trips-point-morocco-native' ),
        'busy'    => __( 'Another setup operation is still running. Reload the page in a minute.', 'trips-point-morocco-native' ),
    );
    $status = sanitize_key( tpm_native_request_value( $_GET, 'setup_status' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
    if ( isset( $messages[ $status ] ) ) {
        $errors = get_user_meta( get_current_user_id(), '_tpm_native_setup_errors', true );
        ?>
        <div class="notice <?php echo in_array( $status, array( 'demo', 'migrate' ), true ) ? 'notice-success' : 'notice-warning'; ?>">
            <p><?php echo esc_html( $messages[ $status ] ); ?></p>
            <?php if ( 'partial' === $status && $errors ) : ?><ul><?php foreach ( (array) $errors as $error ) : ?><li><?php echo esc_html( $error ); ?></li><?php endforeach; ?></ul><?php endif; ?>
        </div>
        <?php
    }
    ?>
    <h2><?php esc_html_e( 'Import sample site', 'trips-point-morocco-native' ); ?></h2>
    <p><?php esc_html_e( 'Use this on a fresh test site. It creates editable sample pages, media, tours, FAQs and travel guides. Existing content and front-page assignments are kept.', 'trips-point-morocco-native' ); ?></p>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <input type="hidden" name="action" value="tpm_native_demo">
        <?php wp_nonce_field( 'tpm_native_demo' ); ?>
        <?php submit_button( __( 'Import Demo Content', 'trips-point-morocco-native' ), 'secondary' ); ?>
    </form>
    <h2><?php esc_html_e( 'Migrate the Sahara site', 'trips-point-morocco-native' ); ?></h2>
    <p><?php esc_html_e( 'Run on a backed-up staging copy with the old tour and booking plugins deactivated. Tour records keep their IDs, titles, URLs, custom fields and comments. The tool copies Sahara theme settings and leaves historical bookings in the database.', 'trips-point-morocco-native' ); ?></p>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <input type="hidden" name="action" value="tpm_native_migrate">
        <?php wp_nonce_field( 'tpm_native_migrate' ); ?>
        <?php submit_button( __( 'Migrate Sahara Content', 'trips-point-morocco-native' ), 'secondary' ); ?>
    </form>
    <?php
}

function tpm_native_run_setup( $operation, $callback ) {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to run setup.', 'trips-point-morocco-native' ), '', array( 'response' => 403 ) );
    }
    check_admin_referer( 'tpm_native_' . $operation );
    $lock = 'tpm_native_setup_lock';
    $status = 'busy';
    if ( add_option( $lock, time(), '', false ) ) {
        try {
            $errors = $callback();
            $status = $errors ? 'partial' : $operation;
            if ( 'blocked' === $errors ) {
                $status = 'blocked';
            } else {
                update_user_meta( get_current_user_id(), '_tpm_native_setup_errors', $errors );
            }
        } finally {
            delete_option( $lock );
        }
    }
    wp_safe_redirect( add_query_arg( 'setup_status', $status, tpm9_dashboard_url( 'setup' ) ), 303 );
    exit;
}
add_action( 'admin_post_tpm_native_demo', static function () { tpm_native_run_setup( 'demo', 'tpm_native_import_demo' ); } );
add_action( 'admin_post_tpm_native_migrate', static function () { tpm_native_run_setup( 'migrate', 'tpm_native_migrate' ); } );

function tpm_native_term( $slug, $title, $taxonomy, $description = '' ) {
    $term = get_term_by( 'slug', $slug, $taxonomy );
    if ( $term ) {
        return (int) $term->term_id;
    }
    $insert = wp_insert_term( $title, $taxonomy, array( 'slug' => $slug, 'description' => $description ) );
    if ( is_wp_error( $insert ) ) {
        return 'term_exists' === $insert->get_error_code() ? absint( $insert->get_error_data() ) : $insert;
    }
    return (int) $insert['term_id'];
}

function tpm_native_demo_media( $slug, $item ) {
    $existing = get_page_by_path( 'tpm-demo-' . $slug, OBJECT, 'attachment' );
    if ( $existing && wp_attachment_is_image( $existing->ID ) && file_exists( get_attached_file( $existing->ID ) ) ) {
        return $existing->ID;
    }
    $file = get_theme_file_path( 'demo/media/' . $item[0] );
    $bits = is_readable( $file ) ? file_get_contents( $file ) : false;
    if ( false === $bits ) {
        return new WP_Error( 'demo_media_missing', sprintf( 'Missing demo asset %s.', $item[0] ) );
    }
    $upload = wp_upload_bits( 'tpm-demo-' . $item[0], null, $bits );
    if ( $upload['error'] ) {
        return new WP_Error( 'demo_media_upload', $upload['error'] );
    }
    $insert_id = wp_insert_attachment( array(
        'post_title' => $item[1], 'post_name' => 'tpm-demo-' . $slug,
        'post_mime_type' => wp_check_filetype( $upload['file'] )['type'],
    ), $upload['file'], 0, true );
    if ( is_wp_error( $insert_id ) ) {
        wp_delete_file( $upload['file'] );
        return $insert_id;
    }
    update_post_meta( $insert_id, '_wp_attachment_image_alt', $item[1] );
    wp_update_attachment_metadata( $insert_id, wp_generate_attachment_metadata( $insert_id, $upload['file'] ) );
    return $insert_id;
}

function tpm_native_demo_post( $type, $slug, $title, $body, $extra = array() ) {
    $existing = get_page_by_path( $slug, OBJECT, $type );
    if ( $existing ) {
        return array( $existing->ID, false );
    }
    $id = wp_insert_post( wp_slash( $extra + array(
        'post_type' => $type,
        'post_name' => $slug,
        'post_status' => 'publish',
        'post_title' => $title,
        'post_content' => $body,
        'comment_status' => 'closed',
        'meta_input' => array( '_tpm_native_demo' => '1' ),
    ) ), true );
    return array( $id, ! is_wp_error( $id ) && $id > 0 );
}

function tpm_native_seed_mod( $key, $value ) {
    if ( null === get_theme_mod( $key, null ) ) {
        set_theme_mod( $key, $value );
    }
}

function tpm_native_import_demo() {
    $file = get_theme_file_path( 'demo/content.json' );
    $data = is_readable( $file ) ? json_decode( file_get_contents( $file ), true ) : null;
    if ( ! $data ) {
        return array( __( 'The packaged demo data could not be read.', 'trips-point-morocco-native' ) );
    }
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $errors = array();
    $images = array();
    foreach ( $data['media'] as $key => $item ) {
        $result = tpm_native_demo_media( $key, $item );
        if ( is_wp_error( $result ) ) {
            $errors[] = $result->get_error_message();
        } else {
            $images[ $key ] = $result;
        }
    }
    $pages = array();
    foreach ( $data['pages'] as $slug => $item ) {
        list( $result, $created ) = tpm_native_demo_post( 'page', $slug, $item[0], $item[1] );
        if ( is_wp_error( $result ) ) {
            $errors[] = $result->get_error_message();
            continue;
        }
        $pages[ $slug ] = $result;
        if ( $created && $item[2] ) {
            update_post_meta( $result, '_wp_page_template', $item[2] );
        }
    }
    foreach ( $data['destinations'] as $slug => $item ) {
        $result = tpm_native_term( $slug, $item[0], 'mde_destination', $item[1] );
        if ( is_wp_error( $result ) ) {
            $errors[] = $result->get_error_message();
        } elseif ( isset( $images[ $item[2] ] ) && ! get_term_meta( $result, 'tpm_destination_image', true ) ) {
            update_term_meta( $result, 'tpm_destination_image', $images[ $item[2] ] );
        }
    }
    foreach ( $data['tours'] as $tour ) {
        $body = '<p>' . esc_html( $tour['excerpt'] ) . '</p><p>' . esc_html( __( 'Sample itinerary and price for theme preview.', 'trips-point-morocco-native' ) ) . '</p>';
        $gallery = array_filter( array_map( static function ( $key ) use ( $images ) { return $images[ $key ] ?? 0; }, $tour['gallery'] ) );
        $fields = array(
            '_tpm_native_demo' => '1',
            '_mde_price' => $tour['price'],
            '_mde_price_num' => $tour['price'],
            '_mde_currency' => 'EUR',
            '_mde_location' => $tour['route'],
            '_mde_duration' => $tour['duration'],
            '_mde_private_shared' => $tour['style'],
            '_mde_itinerary' => $tour['itinerary'],
            '_mde_badge' => $tour['badge'],
            '_mde_featured' => $tour['featured'],
            '_mde_gallery_ids' => implode( ',', $gallery ),
            '_mde_languages' => 'English, French',
            '_mde_included' => "Transport on the listed route\nDriver or local support",
            '_mde_excluded' => "Flights\nPersonal expenses",
            '_mde_faq' => 'Can I change the pickup point? | Ask the team before departure.',
        );
        list( $id, $created ) = tpm_native_demo_post( 'tour', $tour['slug'], $tour['title'], $body, array( 'post_excerpt' => $tour['excerpt'], 'meta_input' => $fields ) );
        if ( is_wp_error( $id ) ) {
            $errors[] = $id->get_error_message();
            continue;
        }
        if ( ! $created && ! get_post_meta( $id, '_tpm_native_demo', true ) ) {
            continue;
        }
        if ( ! has_post_thumbnail( $id ) && isset( $images[ $tour['photo'] ] ) ) {
            set_post_thumbnail( $id, $images[ $tour['photo'] ] );
        }
        $terms = array(
            'mde_destination' => array( $tour['destination'], $data['destinations'][ $tour['destination'] ][0] ),
            'mde_tour_type'    => array( sanitize_title( $tour['type'] ), $tour['type'] ),
            'tour_duration'    => array( sanitize_title( $tour['days'] ), $tour['days'] ),
        );
        foreach ( $terms as $taxonomy => $term ) {
            if ( has_term( '', $taxonomy, $id ) ) {
                continue;
            }
            $term_id = tpm_native_term( $term[0], $term[1], $taxonomy );
            $assignment = is_wp_error( $term_id ) ? $term_id : wp_set_object_terms( $id, $term_id, $taxonomy );
            if ( is_wp_error( $assignment ) ) {
                $errors[] = $assignment->get_error_message();
            }
        }
        if ( ! get_post_meta( $id, '_mde_gallery_ids', true ) && $gallery ) {
            update_post_meta( $id, '_mde_gallery_ids', implode( ',', $gallery ) );
        }
    }
    foreach ( array( 'post' => $data['posts'], 'mde_faq' => $data['faqs'] ) as $type => $items ) {
        foreach ( $items as $item ) {
            list( $id, $created ) = tpm_native_demo_post( $type, $item[0], $item[1], $item[2] );
            if ( is_wp_error( $id ) ) {
                $errors[] = $id->get_error_message();
            } elseif ( isset( $item[3], $images[ $item[3] ] ) && ( $created || get_post_meta( $id, '_tpm_native_demo', true ) ) && ! has_post_thumbnail( $id ) ) {
                set_post_thumbnail( $id, $images[ $item[3] ] );
            }
        }
    }
    if ( ! get_option( 'page_on_front' ) && ! empty( $pages['home'] ) ) {
        if ( in_array( get_option( 'blogname' ), array( 'WordPress', 'My WordPress Website' ), true ) ) {
            update_option( 'blogname', 'Trips Point Morocco' );
        }
        update_option( 'page_on_front', $pages['home'] );
        update_option( 'show_on_front', 'page' );
    }
    if ( ! get_option( 'page_for_posts' ) && ! empty( $pages['travel-guide'] ) ) {
        update_option( 'page_for_posts', $pages['travel-guide'] );
    }
    foreach ( array( 'hero' => 'mde_hero_image', 'logo' => 'custom_logo', 'dunes' => 'mde_story_image' ) as $photo => $mod ) {
        if ( isset( $images[ $photo ] ) ) {
            tpm_native_seed_mod( $mod, $images[ $photo ] );
        }
    }
    if ( empty( $errors ) ) {
        $gallery = array_intersect_key( $images, array_flip( array( 'hero', 'dunes', 'atlas' ) ) );
        tpm_native_seed_mod( 'mde_home_gallery_ids', implode( ',', $gallery ) );
    }
    tpm_native_seed_mod( 'mde_archive_tour_count', 4 );
    return $errors;
}

function tpm_native_migrate() {
    if ( post_type_exists( 'mde_tour' ) ) {
        return 'blocked';
    }

    global $wpdb;
    // The old post type is deliberately unregistered. A direct read also includes trash.
    $ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s ORDER BY ID", 'mde_tour' ) );
    $errors = array();
    foreach ( $ids as $id ) {
        $post = get_post( (int) $id );
        if ( ! $post || 'mde_tour' !== $post->post_type ) {
            continue;
        }
        $conflict = $post->post_name && get_page_by_path( $post->post_name, OBJECT, 'tour' );
        if ( $conflict ) {
            $errors[] = sprintf(
                /* translators: %s: existing tour slug. */
                __( 'Tour slug already in use: %s. Give the conflicting new tour another slug and retry.', 'trips-point-morocco-native' ),
                $post->post_name
            );
            continue;
        }
        // Change only the type. Media, comments, translation and taxonomy relationships retain their original IDs.
        $updated = $wpdb->update( $wpdb->posts, array( 'post_type' => 'tour' ), array( 'ID' => $post->ID, 'post_type' => 'mde_tour' ), array( '%s' ), array( '%d', '%s' ) );
        if ( ! $updated ) {
            $errors[] = sprintf( 'Tour ID %d could not be converted.', $post->ID );
            continue;
        }
        clean_post_cache( $post->ID );
    }
    $legacy_menu_items = get_posts( array(
        'post_type' => 'nav_menu_item', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids',
        'meta_key' => '_menu_item_object', 'meta_value' => 'mde_tour',
    ) );
    foreach ( $legacy_menu_items as $menu_item ) {
        $tour_id = absint( get_post_meta( $menu_item, '_menu_item_object_id', true ) );
        if ( 'tour' === get_post_type( $tour_id ) ) {
            update_post_meta( $menu_item, '_menu_item_object', 'tour' );
        }
    }
    // Repair filters after interrupted or repeated migration and retain the existing human-readable fields.
    foreach ( get_posts( array( 'post_type' => 'tour', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids' ) ) as $id ) {
        if ( ! metadata_exists( 'post', $id, '_mde_price_num' ) ) {
            update_post_meta( $id, '_mde_price_num', tpm9_price_number( tpm9_tour_meta( $id, 'price' ) ) );
        }
        $duration = trim( (string) tpm9_tour_meta( $id, 'duration' ) );
        if ( $duration && ! has_term( '', 'tour_duration', $id ) ) {
            $term = tpm_native_term( sanitize_title( $duration ), $duration, 'tour_duration' );
            $result = is_wp_error( $term ) ? $term : wp_set_object_terms( $id, $term, 'tour_duration' );
            if ( is_wp_error( $result ) ) {
                $errors[] = $result->get_error_message();
            }
        }
    }
    foreach ( array( 'mde_destination', 'mde_tour_type', 'tour_duration' ) as $taxonomy ) {
        $terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false, 'fields' => 'tt_ids' ) );
        if ( is_array( $terms ) && $terms ) {
            wp_update_term_count_now( $terms, $taxonomy );
        }
    }
    $legacy = get_option( 'theme_mods_trips-point-morocco-sahara', array() );
    foreach ( (array) $legacy as $key => $value ) {
        if ( ! in_array( $key, array( 'custom_css_post_id', 'sidebars_widgets' ), true ) ) {
            tpm_native_seed_mod( $key, $value );
        }
    }
    $destinations = get_page_by_path( 'destinations' );
    if ( ! $destinations ) {
        list( $page, $created ) = tpm_native_demo_post( 'page', 'destinations', __( 'Destinations', 'trips-point-morocco-native' ), '', array( 'meta_input' => array() ) );
        if ( is_wp_error( $page ) ) {
            $errors[] = $page->get_error_message();
        } elseif ( $created ) {
            update_post_meta( $page, '_wp_page_template', 'page-templates/destinations.php' );
        }
    }
    foreach ( array( 'contact', 'plan-your-trip' ) as $slug ) {
        $page = get_page_by_path( $slug );
        if ( $page && '' === trim( $page->post_content ) ) {
            $result = wp_update_post( array( 'ID' => $page->ID, 'post_content' => '[tpm_contact_form]' ), true );
            if ( is_wp_error( $result ) ) {
                $errors[] = $result->get_error_message();
            }
        }
    }
    $old_css = wp_get_custom_css( 'trips-point-morocco-sahara' );
    if ( $old_css && ! wp_get_custom_css() ) {
        $result = wp_update_custom_css_post( $old_css );
        if ( is_wp_error( $result ) ) {
            $errors[] = $result->get_error_message();
        }
    }
    flush_rewrite_rules( false );
    return $errors;
}
