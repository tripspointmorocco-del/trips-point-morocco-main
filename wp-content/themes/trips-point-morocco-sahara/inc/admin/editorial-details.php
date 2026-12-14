<?php
/**
 * Optional byline and review details for travel guides.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function tpm9_editorial_details_box() {
    add_meta_box( 'tpm9-editorial-details', __( 'Editorial details', 'mde' ), 'tpm9_editorial_details_fields', 'post', 'normal' );
}
add_action( 'add_meta_boxes_post', 'tpm9_editorial_details_box' );

function tpm9_editorial_details_fields( $post ) {
    wp_nonce_field( 'tpm9_editorial_details', 'tpm9_editorial_nonce' );
    $fields = array(
        'credential' => __( 'Author credential', 'mde' ),
        'reviewer'   => __( 'Reviewed by (enter the name only after review)', 'mde' ),
        'portrait'   => __( 'Author photo (Media Library image ID)', 'mde' ),
    );
    foreach ( $fields as $key => $label ) {
        printf(
            '<p><label for="tpm9_editorial_%1$s">%2$s</label><br><input class="widefat" type="%3$s" id="tpm9_editorial_%1$s" name="tpm9_editorial[%1$s]" value="%4$s"></p>',
            esc_attr( $key ),
            esc_html( $label ),
            'portrait' === $key ? 'number' : 'text',
            esc_attr( get_post_meta( $post->ID, '_tpm9_editorial_' . $key, true ) )
        );
    }
}

function tpm9_save_editorial_details( $post_id ) {
    if ( ! isset( $_POST['tpm9_editorial_nonce'], $_POST['tpm9_editorial'] ) || ! is_array( $_POST['tpm9_editorial'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tpm9_editorial_nonce'] ) ), 'tpm9_editorial_details' ) || wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    $input = wp_unslash( $_POST['tpm9_editorial'] );
    foreach ( array( 'credential', 'reviewer', 'portrait' ) as $key ) {
        $value = sanitize_text_field( $input[ $key ] ?? '' );
        if ( 'portrait' === $key ) {
            $id    = absint( $value );
            $value = $id && wp_attachment_is_image( $id ) ? (string) $id : '';
        }
        if ( '' === $value ) {
            delete_post_meta( $post_id, '_tpm9_editorial_' . $key );
        } else {
            update_post_meta( $post_id, '_tpm9_editorial_' . $key, $value );
        }
    }
}
add_action( 'save_post_post', 'tpm9_save_editorial_details' );
