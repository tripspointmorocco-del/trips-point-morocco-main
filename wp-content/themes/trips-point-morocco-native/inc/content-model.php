<?php
/**
 * Native tour and FAQ content.
 *
 * @package TripsPoint
 */

defined( 'ABSPATH' ) || exit;

function tpm_native_register_content() {
    register_post_type( 'tour', array(
        'labels' => array(
            'name' => __( 'Tours', 'trips-point-morocco-native' ),
            'singular_name' => __( 'Tour', 'trips-point-morocco-native' ),
            'add_new_item' => __( 'Add New Tour', 'trips-point-morocco-native' ),
            'edit_item' => __( 'Edit Tour', 'trips-point-morocco-native' ),
        ),
        'public' => true,
        'has_archive' => 'tours',
        'rewrite' => array( 'slug' => 'tours', 'with_front' => false ),
        'show_in_rest' => true,
        'menu_icon' => 'dashicons-palmtree',
        'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'comments', 'custom-fields', 'page-attributes' ),
        'taxonomies' => array( 'mde_destination', 'mde_tour_type', 'tour_duration' ),
    ) );

    // Keep the legacy destination and tour-type keys so their relationships survive migration.
    foreach ( array(
        'mde_destination' => array( 'destinations', __( 'Destinations', 'trips-point-morocco-native' ), __( 'Destination', 'trips-point-morocco-native' ) ),
        'mde_tour_type'    => array( 'tour-type', __( 'Tour types', 'trips-point-morocco-native' ), __( 'Tour type', 'trips-point-morocco-native' ) ),
        'tour_duration'    => array( 'tour-duration', __( 'Durations', 'trips-point-morocco-native' ), __( 'Duration', 'trips-point-morocco-native' ) ),
    ) as $taxonomy => $data ) {
        register_taxonomy( $taxonomy, 'tour', array(
            'labels' => array( 'name' => $data[1], 'singular_name' => $data[2] ),
            'public' => true,
            'hierarchical' => true,
            'show_in_rest' => true,
            'show_admin_column' => true,
            'rewrite' => array( 'slug' => $data[0], 'with_front' => false ),
        ) );
    }

    if ( ! post_type_exists( 'mde_faq' ) ) {
        register_post_type( 'mde_faq', array(
            'labels' => array( 'name' => __( 'FAQs', 'trips-point-morocco-native' ), 'singular_name' => __( 'FAQ', 'trips-point-morocco-native' ) ),
            'public' => false,
            'show_ui' => true,
            'show_in_rest' => true,
            'menu_icon' => 'dashicons-editor-help',
            'supports' => array( 'title', 'editor', 'page-attributes', 'revisions' ),
        ) );
    }

    foreach ( tpm_native_tour_fields() as $key => $field ) {
        register_post_meta( 'tour', '_mde_' . $key, array(
            'type' => 'string',
            'single' => true,
            'show_in_rest' => false,
            'sanitize_callback' => static function ( $value ) use ( $field ) {
                return tpm_native_sanitize_tour_field( $value, $field[1] );
            },
            'auth_callback' => static function ( $allowed, $meta_key, $post_id, $user_id ) {
                return user_can( $user_id, 'edit_post', $post_id );
            },
        ) );
    }
}
add_action( 'init', 'tpm_native_register_content', 30 );

function tpm_native_tour_fields() {
    return array(
        'price'          => array( __( 'Price per person', 'trips-point-morocco-native' ), 'price' ),
        'old_price'      => array( __( 'Previous price', 'trips-point-morocco-native' ), 'price' ),
        'currency'       => array( __( 'Currency code (EUR, MAD, USD)', 'trips-point-morocco-native' ), 'currency' ),
        'duration'       => array( __( 'Displayed duration', 'trips-point-morocco-native' ), 'text' ),
        'location'       => array( __( 'Route or pickup city', 'trips-point-morocco-native' ), 'text' ),
        'private_shared' => array( __( 'Travel style', 'trips-point-morocco-native' ), 'text' ),
        'group_size'     => array( __( 'Group size', 'trips-point-morocco-native' ), 'text' ),
        'transport'      => array( __( 'Transport', 'trips-point-morocco-native' ), 'text' ),
        'languages'      => array( __( 'Guide languages (comma-separated)', 'trips-point-morocco-native' ), 'text' ),
        'meeting_point'  => array( __( 'Pickup or meeting point', 'trips-point-morocco-native' ), 'text' ),
        'start_time'     => array( __( 'Start time', 'trips-point-morocco-native' ), 'text' ),
        'cancellation'   => array( __( 'Cancellation policy', 'trips-point-morocco-native' ), 'text' ),
        'badge'          => array( __( 'Card badge', 'trips-point-morocco-native' ), 'text' ),
        'featured'       => array( __( 'Feature this tour', 'trips-point-morocco-native' ), 'flag' ),
        'gallery_ids'    => array( __( 'Gallery', 'trips-point-morocco-native' ), 'gallery' ),
        'highlights'     => array( __( 'Highlights (one per line)', 'trips-point-morocco-native' ), 'textarea' ),
        'itinerary'      => array( __( 'Itinerary (one Title | Description | Day label row per line)', 'trips-point-morocco-native' ), 'textarea' ),
        'included'       => array( __( 'Included (one per line)', 'trips-point-morocco-native' ), 'textarea' ),
        'excluded'       => array( __( 'Excluded (one per line)', 'trips-point-morocco-native' ), 'textarea' ),
        'important_info' => array( __( 'Good to know (one per line)', 'trips-point-morocco-native' ), 'textarea' ),
        'not_suitable'   => array( __( 'Suitability (one per line)', 'trips-point-morocco-native' ), 'textarea' ),
        'faq'            => array( __( 'FAQs (one Question | Answer row per line)', 'trips-point-morocco-native' ), 'textarea' ),
    );
}

function tpm_native_sanitize_tour_field( $value, $type ) {
    $value = is_scalar( $value ) ? (string) $value : '';
    switch ( $type ) {
        case 'gallery':
            return implode( ',', array_filter( wp_parse_id_list( $value ), 'wp_attachment_is_image' ) );
        case 'price':
            return '' === trim( $value ) ? '' : number_format( tpm9_price_number( $value ), 2, '.', '' );
        case 'currency':
            return preg_match( '/^[a-z]{3}$/iD', trim( $value ) ) ? strtoupper( trim( $value ) ) : '';
        case 'flag':
            return '1' === $value ? '1' : '';
        case 'textarea':
            return sanitize_textarea_field( $value );
        default:
            return sanitize_text_field( $value );
    }
}

add_action( 'add_meta_boxes_tour', static function () {
    add_meta_box( 'tpm-native-tour', __( 'Tour details', 'trips-point-morocco-native' ), 'tpm_native_tour_meta_box', 'tour', 'normal', 'high', array( '__block_editor_compatible_meta_box' => true ) );
} );

function tpm_native_tour_meta_box( $post ) {
    wp_nonce_field( 'tpm_save_tour_' . $post->ID, 'tpm_tour_nonce', false );
    foreach ( tpm_native_tour_fields() as $key => $field ) {
        $id = 'tpm-tour-' . $key;
        $name = 'tpm_tour[' . $key . ']';
        $value = tpm9_tour_meta( $post->ID, $key );
        if ( 'gallery' === $field[1] ) {
            $value = implode( ',', wp_parse_id_list( (string) $value ) );
        }
        ?>
        <p><label for="<?php echo esc_attr( $id ); ?>"><strong><?php echo esc_html( $field[0] ); ?></strong></label><br>
        <?php if ( 'textarea' === $field[1] ) : ?>
            <textarea class="large-text" rows="4" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>"><?php echo esc_textarea( $value ); ?></textarea>
        <?php elseif ( 'flag' === $field[1] ) : ?>
            <input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="">
            <input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( $value, '1' ); ?>>
        <?php else : ?>
            <input class="regular-text" type="text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" <?php if ( 'gallery' === $field[1] ) { echo 'data-tpm9-gallery'; } ?>>
        <?php endif; ?>
        </p>
        <?php
    }
}

function tpm_native_save_tour( $post_id ) {
    $nonce = isset( $_POST['tpm_tour_nonce'] ) && is_string( $_POST['tpm_tour_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['tpm_tour_nonce'] ) ) : '';
    if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) || ! wp_verify_nonce( $nonce, 'tpm_save_tour_' . $post_id ) || ! isset( $_POST['tpm_tour'] ) || ! is_array( $_POST['tpm_tour'] ) ) {
        return;
    }
    foreach ( tpm_native_tour_fields() as $key => $field ) {
        if ( ! isset( $_POST['tpm_tour'][ $key ] ) || ! is_string( $_POST['tpm_tour'][ $key ] ) ) {
            continue;
        }
        $value = tpm_native_sanitize_tour_field( wp_unslash( $_POST['tpm_tour'][ $key ] ), $field[1] );
        update_post_meta( $post_id, '_mde_' . $key, wp_slash( $value ) );
        if ( 'price' === $key ) {
            update_post_meta( $post_id, '_mde_price_num', tpm9_price_number( $value ) );
        }
    }
}
add_action( 'save_post_tour', 'tpm_native_save_tour' );

add_filter( 'pll_get_post_types', static function ( $post_types ) {
    return $post_types + array( 'tour' => 'tour', 'mde_faq' => 'mde_faq' );
} );
add_filter( 'pll_get_taxonomies', static function ( $taxonomies ) {
    return $taxonomies + array( 'mde_destination' => 'mde_destination', 'mde_tour_type' => 'mde_tour_type', 'tour_duration' => 'tour_duration' );
} );

add_action( 'mde_destination_edit_form_fields', static function ( $term ) {
    ?>
    <tr class="form-field">
        <th scope="row"><label for="tpm-destination-photo"><?php esc_html_e( 'Destination photo', 'trips-point-morocco-native' ); ?></label></th>
        <td>
            <?php wp_nonce_field( 'tpm_destination_photo_' . $term->term_id, '_tpm_destination_nonce', false ); ?>
            <input type="text" id="tpm-destination-photo" data-tpm9-gallery data-tpm9-single name="tpm_destination_photo" value="<?php echo esc_attr( (string) get_term_meta( $term->term_id, 'tpm_destination_image', true ) ); ?>">
        </td>
    </tr>
    <?php
} );

add_action( 'edited_mde_destination', static function ( $id ) {
    if ( ! current_user_can( 'edit_term', $id ) || ! wp_verify_nonce( tpm_native_request_value( $_POST, '_tpm_destination_nonce' ), 'tpm_destination_photo_' . $id ) ) {
        return;
    }
    $image = absint( tpm_native_request_value( $_POST, 'tpm_destination_photo' ) );
    if ( wp_attachment_is_image( $image ) ) {
        update_term_meta( $id, 'tpm_destination_image', $image );
    } else {
        delete_term_meta( $id, 'tpm_destination_image' );
    }
} );

/** Keep an existing Sahara excursions page functional with its original shortcode. */
add_shortcode( 'mde_tours', static function () {
    $tours = get_posts( array(
        'post_type' => 'tour',
        'post_status' => 'publish',
        'posts_per_page' => 12,
        'no_found_rows' => true,
    ) );
    ob_start();
    if ( $tours ) {
        echo '<div class="tp-grid tp-grid--cards">';
        foreach ( $tours as $tour ) {
            tpm9_tour_card( $tour->ID, array( 'heading' => 'h2' ) );
        }
        echo '</div>';
    }
    echo tpm9_button( get_theme_mod( 'mde_label_browse_tours', __( 'Browse tours', 'trips-point-morocco-native' ) ), tpm9_tours_archive_url(), 'primary' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
    return ob_get_clean();
} );
