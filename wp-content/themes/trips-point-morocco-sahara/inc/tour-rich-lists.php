<?php
/**
 * Keep bold, italic and links in the tour's list fields. The booking plugin saves them as
 * plain text (priority 10), so the formatted lines are written again right after it.
 *
 * @package TripsPoint
 */

defined( 'ABSPATH' ) || exit;

add_action( 'save_post_mde_tour', static function ( $tour_id ) {
    $nonce = isset( $_POST['tpmtours3_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['tpmtours3_nonce'] ) ) : '';
    if ( ! wp_verify_nonce( $nonce, 'tpmtours3_save_tour' ) || ! current_user_can( 'edit_post', $tour_id )
        || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $tour_id ) ) {
        return;
    }
    foreach ( array( 'highlights', 'included', 'excluded', 'important_info', 'not_suitable' ) as $key ) {
        if ( isset( $_POST[ 'tpmtours3_' . $key ] ) && is_string( $_POST[ 'tpmtours3_' . $key ] ) ) {
            $lines = array_map( 'tpm9_inline_html', tpm9_lines( wp_unslash( $_POST[ 'tpmtours3_' . $key ] ) ) );
            update_post_meta( $tour_id, '_mde_' . $key, wp_slash( implode( "\n", $lines ) ) );
        }
    }
}, 20 );
