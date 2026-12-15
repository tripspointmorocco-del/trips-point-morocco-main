<?php
/**
 * Add guest reviews to the normal WordPress moderation queue.
 *
 * @package TripsPoint
 */

defined( 'ABSPATH' ) || exit;

function tpm9_tour_review_import_form( $tours ) {
    ?>
    <h2><?php esc_html_e( 'Add a guest review', 'mde' ); ?></h2>
    <p><?php esc_html_e( 'Use the guest’s own wording, chosen display name and rating. The review will be held for approval in Comments.', 'mde' ); ?></p>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <?php wp_nonce_field( 'tpm9_add_tour_review' ); ?>
        <input type="hidden" name="action" value="tpm9_add_tour_review">
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="tpm9-review-tour"><?php esc_html_e( 'Tour', 'mde' ); ?></label></th>
                <td><select id="tpm9-review-tour" name="tour_id" required>
                    <option value=""><?php esc_html_e( 'Choose a tour', 'mde' ); ?></option>
                    <?php foreach ( $tours as $tour ) : ?>
                        <option value="<?php echo esc_attr( (string) $tour->ID ); ?>"><?php echo esc_html( $tour->post_title . ' (' . $tour->post_name . ')' ); ?></option>
                    <?php endforeach; ?>
                </select></td>
            </tr>
            <tr>
                <th scope="row"><label for="tpm9-review-author"><?php esc_html_e( 'Guest display name', 'mde' ); ?></label></th>
                <td><input class="regular-text" id="tpm9-review-author" name="guest_name" maxlength="245" required></td>
            </tr>
            <tr>
                <th scope="row"><label for="tpm9-review-rating"><?php esc_html_e( 'Rating', 'mde' ); ?></label></th>
                <td><input id="tpm9-review-rating" name="rating" type="number" min="1" max="5" required></td>
            </tr>
            <tr>
                <th scope="row"><label for="tpm9-review-lang"><?php esc_html_e( 'Language', 'mde' ); ?></label></th>
                <td><?php tpm9_review_language_select( 'review_lang', 'tpm9-review-lang', '' ); ?></td>
            </tr>
            <tr>
                <th scope="row"><label for="tpm9-review-text"><?php esc_html_e( 'Guest review', 'mde' ); ?></label></th>
                <td><textarea class="large-text" id="tpm9-review-text" name="review_text" rows="4" maxlength="65525" required></textarea></td>
            </tr>
            <tr>
                <th scope="row"><label for="tpm9-review-source"><?php esc_html_e( 'Private source reference', 'mde' ); ?></label></th>
                <td><input class="regular-text" id="tpm9-review-source" name="review_source" maxlength="245" required>
                    <p class="description"><?php esc_html_e( 'Enter a booking reference or a note identifying the original feedback. This stays in the dashboard.', 'mde' ); ?></p></td>
            </tr>
        </table>
        <p><label><input type="checkbox" name="guest_permission" value="1" required> <?php esc_html_e( 'This is genuine guest feedback that we may share publicly.', 'mde' ); ?></label></p>
        <?php submit_button( __( 'Send review to moderation', 'mde' ) ); ?>
    </form>
    <?php
}

function tpm9_tour_review_value( $key ) {
    return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : '';
}

function tpm9_add_tour_review_action() {
    if ( ! current_user_can( 'edit_others_posts' ) || ! current_user_can( 'moderate_comments' ) ) {
        wp_die( esc_html__( 'You do not have permission to add tour reviews.', 'mde' ), '', array( 'response' => 403 ) );
    }
    check_admin_referer( 'tpm9_add_tour_review' );
    $tour_id = absint( tpm9_tour_review_value( 'tour_id' ) );
    $tour = get_post( $tour_id );
    if ( ! $tour_id || ! $tour || 'mde_tour' !== $tour->post_type || 'trash' === $tour->post_status || ! current_user_can( 'edit_post', $tour_id ) ) {
        tpm9_tour_content_notice( __( 'Choose an editable tour.', 'mde' ), true );
    }

    $author = sanitize_text_field( tpm9_tour_review_value( 'guest_name' ) );
    $source = sanitize_text_field( tpm9_tour_review_value( 'review_source' ) );
    $body = sanitize_textarea_field( tpm9_tour_review_value( 'review_text' ) );
    $rating = tpm9_tour_review_value( 'rating' );
    if ( '' === $author || '' === $source || '' === $body || ! preg_match( '/^[1-5]$/D', $rating ) || '1' !== tpm9_tour_review_value( 'guest_permission' ) ) {
        tpm9_tour_content_notice( __( 'Provide the guest name, review, rating, and source, and confirm permission to share it.', 'mde' ), true );
    }

    $fingerprint = hash( 'sha256', $author . "\n" . preg_replace( '/\s+/u', ' ', $body ) );
    $existing = get_comments( array(
        'post_id'    => $tour_id,
        'status'     => 'all',
        'meta_key'   => '_tpm9_review_fingerprint',
        'meta_value' => $fingerprint,
        'number'     => 1,
        'fields'     => 'ids',
    ) );
    if ( $existing ) {
        tpm9_tour_content_notice( __( 'This guest review is already in WordPress for the selected tour.', 'mde' ), true );
    }

    $comment_id = wp_insert_comment( wp_slash( array(
        'comment_post_ID'  => $tour_id,
        'comment_author'   => $author,
        'comment_content'  => $body,
        'comment_type'     => 'comment',
        'comment_approved' => 0,
        'comment_meta'     => array(
            'mde_rating'               => (int) $rating,
            '_tpm9_review_source'      => $source,
            '_tpm9_review_fingerprint' => $fingerprint,
        ),
    ) ) );
    if ( $comment_id ) {
        tpm9_review_save_language( $comment_id, sanitize_key( tpm9_tour_review_value( 'review_lang' ) ) );
    }
    if ( ! $comment_id ) {
        tpm9_tour_content_notice( __( 'The review could not be saved.', 'mde' ), true );
    }
    tpm9_dashboard_flush();
    tpm9_tour_content_notice( __( 'Guest review saved. Open Comments to review and approve it.', 'mde' ) );
}
add_action( 'admin_post_tpm9_add_tour_review', 'tpm9_add_tour_review_action' );

function tpm9_tour_review_meta_box( $comment ) {
    if ( current_user_can( 'moderate_comments' ) && 'mde_tour' === get_post_type( $comment->comment_post_ID ) ) {
        add_meta_box( 'tpm9-tour-review', __( 'Tour Review', 'mde' ), 'tpm9_tour_review_meta_fields', 'comment', 'normal' );
    }
}
add_action( 'add_meta_boxes_comment', 'tpm9_tour_review_meta_box' );

function tpm9_tour_review_meta_fields( $comment ) {
    $rating = (int) get_comment_meta( $comment->comment_ID, 'mde_rating', true );
    $source = get_comment_meta( $comment->comment_ID, '_tpm9_review_source', true );
    $lang   = (string) get_comment_meta( $comment->comment_ID, 'mde_review_lang', true );
    wp_nonce_field( 'tpm9_save_review_' . $comment->comment_ID, 'tpm9_review_nonce' );
    ?>
    <p><label for="tpm9-edit-rating"><?php esc_html_e( 'Guest rating', 'mde' ); ?></label>
        <select id="tpm9-edit-rating" name="tpm9_guest_rating">
            <option value="0"><?php esc_html_e( 'No rating', 'mde' ); ?></option>
            <?php for ( $stars = 1; $stars <= 5; ++$stars ) : ?>
                <option value="<?php echo esc_attr( (string) $stars ); ?>" <?php selected( $rating, $stars ); ?>><?php echo esc_html( (string) $stars ); ?></option>
            <?php endfor; ?>
        </select>
    </p>
    <p><label for="tpm9-edit-review-lang"><?php esc_html_e( 'Language', 'mde' ); ?></label>
        <?php tpm9_review_language_select( 'tpm9_review_lang', 'tpm9-edit-review-lang', $lang ); ?>
    </p>
    <p><label for="tpm9-edit-review-source"><?php esc_html_e( 'Private source reference', 'mde' ); ?></label>
        <input class="widefat" id="tpm9-edit-review-source" name="tpm9_review_source" maxlength="245" value="<?php echo esc_attr( $source ); ?>">
    </p>
    <?php
}

function tpm9_tour_review_save_meta( $comment_id ) {
    $comment = get_comment( $comment_id );
    if ( ! $comment || ! current_user_can( 'moderate_comments' ) || ! current_user_can( 'edit_comment', $comment_id )
        || 'mde_tour' !== get_post_type( $comment->comment_post_ID )
        || ! wp_verify_nonce( tpm9_tour_review_value( 'tpm9_review_nonce' ), 'tpm9_save_review_' . $comment_id ) ) {
        return;
    }

    $rating = tpm9_tour_review_value( 'tpm9_guest_rating' );
    if ( '0' === $rating ) {
        delete_comment_meta( $comment_id, 'mde_rating' );
    } elseif ( preg_match( '/^[1-5]$/D', $rating ) ) {
        update_comment_meta( $comment_id, 'mde_rating', (int) $rating );
    }

    tpm9_review_save_language( $comment_id, sanitize_key( tpm9_tour_review_value( 'tpm9_review_lang' ) ) );

    $source = sanitize_text_field( tpm9_tour_review_value( 'tpm9_review_source' ) );
    if ( '' === $source ) {
        delete_comment_meta( $comment_id, '_tpm9_review_source' );
    } else {
        update_comment_meta( $comment_id, '_tpm9_review_source', wp_slash( $source ) );
    }
}
add_action( 'edit_comment', 'tpm9_tour_review_save_meta', 5 );

/**
 * Language dropdown for a review (empty = not set).
 *
 * @param string $name     Field name.
 * @param string $id       Field id.
 * @param string $selected Current language code.
 */
function tpm9_review_language_select( $name, $id, $selected ) {
    echo '<select class="widefat" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
    echo '<option value="">' . esc_html__( '— Not set —', 'mde' ) . '</option>';
    foreach ( tpm9_review_languages() as $code => $label ) {
        echo '<option value="' . esc_attr( $code ) . '"' . selected( $selected, $code, false ) . '>' . esc_html( $label ) . '</option>';
    }
    echo '</select>';
}

/**
 * Store a review's language, or remove it when empty or unknown.
 *
 * @param int    $comment_id Review (comment) ID.
 * @param string $lang       Language code.
 */
function tpm9_review_save_language( $comment_id, $lang ) {
    if ( isset( tpm9_review_languages()[ $lang ] ) ) {
        update_comment_meta( $comment_id, 'mde_review_lang', $lang );
    } else {
        delete_comment_meta( $comment_id, 'mde_review_lang' );
    }
}
