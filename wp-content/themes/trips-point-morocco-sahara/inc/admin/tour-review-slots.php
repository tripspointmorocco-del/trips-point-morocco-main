<?php
/**
 * "Guest reviews" box on the tour edit screen: as many reviews per tour as the team adds.
 *
 * Each filled slot is stored as an ordinary tour review (a comment with an `mde_rating`
 * meta), tagged with `_tpm9_review_slot` = 1–50. Ratings, the review summary, sorting,
 * the homepage reviews and the structured data therefore treat slot reviews exactly like
 * reviews added from Trips Point → Tour Content. The comment is the only copy: the box
 * reads it back, and saving the tour updates, publishes, unpublishes or deletes it.
 *
 * @package TripsPoint
 */

defined( 'ABSPATH' ) || exit;

const TPM9_REVIEW_SLOTS     = 50; // Most reviews a tour's box can hold.
const TPM9_REVIEW_SLOTS_MIN = 4;  // Empty rows always offered.

/**
 * The comment behind each slot of a tour, keyed by slot number.
 *
 * @param int $tour_id Tour ID.
 * @return array<int, WP_Comment>
 */
function tpm9_review_slot_comments( $tour_id ) {
    $comments = get_comments( array(
        'post_id'  => $tour_id,
        'status'   => 'all',
        'meta_key' => '_tpm9_review_slot', // phpcs:ignore WordPress.DB.SlowDBQuery
        'number'   => 0,
    ) );
    $slots = array();
    foreach ( $comments as $comment ) {
        $slot = (int) get_comment_meta( $comment->comment_ID, '_tpm9_review_slot', true );
        if ( $slot >= 1 && $slot <= TPM9_REVIEW_SLOTS && ! isset( $slots[ $slot ] ) ) {
            $slots[ $slot ] = $comment;
        }
    }
    return $slots;
}

function tpm9_review_slots_box() {
    if ( current_user_can( 'moderate_comments' ) ) {
        add_meta_box( 'tpm9-review-slots', __( 'Guest reviews', 'mde' ), 'tpm9_review_slots_fields', 'mde_tour', 'normal', 'low' );
    }
}
add_action( 'add_meta_boxes_mde_tour', 'tpm9_review_slots_box' );

/**
 * One review's fields. The row number is part of every field name, so reviews can be added
 * and the box still saves each one under its own slot.
 *
 * @param int|string      $i       Slot number, or the placeholder used by the "add" template.
 * @param WP_Comment|null $comment Saved review behind the slot, if any.
 */
function tpm9_review_slot_fieldset( $i, $comment = null ) {
    $name      = $comment ? $comment->comment_author : '';
    $text      = $comment ? $comment->comment_content : '';
    $rating    = $comment ? (int) get_comment_meta( $comment->comment_ID, 'mde_rating', true ) : 5;
    $date      = $comment ? mysql2date( 'Y-m-d', $comment->comment_date ) : '';
    $lang      = $comment ? (string) get_comment_meta( $comment->comment_ID, 'mde_review_lang', true ) : '';
    $source    = $comment ? (string) get_comment_meta( $comment->comment_ID, '_tpm9_review_source', true ) : '';
    $published = $comment && '1' === (string) $comment->comment_approved;
    $field     = static function ( $key ) use ( $i ) {
        return 'tpm9_review_slot[' . $i . '][' . $key . ']';
    };
    $id        = static function ( $key ) use ( $i ) {
        return 'tpm9-review-slot-' . $i . '-' . $key;
    };
    ?>
    <fieldset data-review-slot style="margin:1.25em 0 0;padding:1em 1.25em;border:1px solid #dcdcde;border-radius:4px">
        <legend style="padding:0 .4em;font-weight:600">
            <?php
            if ( is_int( $i ) ) {
                /* translators: %d: review slot number. */
                echo esc_html( sprintf( __( 'Review %d', 'mde' ), $i ) );
                if ( $comment ) {
                    echo ' — ' . esc_html( $published ? __( 'published', 'mde' ) : __( 'not published', 'mde' ) );
                }
            } else {
                esc_html_e( 'New review', 'mde' );
            }
            ?>
        </legend>
        <p style="display:flex;flex-wrap:wrap;gap:1em">
            <label for="<?php echo esc_attr( $id( 'name' ) ); ?>" style="flex:2 1 14em"><?php esc_html_e( 'Guest name', 'mde' ); ?><br>
                <input class="widefat" id="<?php echo esc_attr( $id( 'name' ) ); ?>" name="<?php echo esc_attr( $field( 'name' ) ); ?>" maxlength="245" value="<?php echo esc_attr( $name ); ?>"></label>
            <label for="<?php echo esc_attr( $id( 'rating' ) ); ?>" style="flex:0 1 8em"><?php esc_html_e( 'Rating', 'mde' ); ?><br>
                <select class="widefat" id="<?php echo esc_attr( $id( 'rating' ) ); ?>" name="<?php echo esc_attr( $field( 'rating' ) ); ?>">
                    <?php for ( $stars = 5; $stars >= 1; $stars-- ) : ?>
                        <option value="<?php echo esc_attr( (string) $stars ); ?>" <?php selected( $rating, $stars ); ?>><?php echo esc_html( str_repeat( '★', $stars ) . ' (' . $stars . ')' ); ?></option>
                    <?php endfor; ?>
                </select></label>
            <label for="<?php echo esc_attr( $id( 'date' ) ); ?>" style="flex:0 1 11em"><?php esc_html_e( 'Review date', 'mde' ); ?><br>
                <input class="widefat" type="date" id="<?php echo esc_attr( $id( 'date' ) ); ?>" name="<?php echo esc_attr( $field( 'date' ) ); ?>" max="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" value="<?php echo esc_attr( $date ); ?>"></label>
            <label for="<?php echo esc_attr( $id( 'lang' ) ); ?>" style="flex:0 1 10em"><?php esc_html_e( 'Language', 'mde' ); ?><br>
                <?php tpm9_review_language_select( $field( 'lang' ), $id( 'lang' ), $lang ); ?></label>
        </p>
        <p><label for="<?php echo esc_attr( $id( 'text' ) ); ?>"><?php esc_html_e( 'Review', 'mde' ); ?></label><br>
            <textarea class="widefat" id="<?php echo esc_attr( $id( 'text' ) ); ?>" name="<?php echo esc_attr( $field( 'text' ) ); ?>" rows="4" maxlength="65525"><?php echo esc_textarea( $text ); ?></textarea></p>
        <p><label for="<?php echo esc_attr( $id( 'source' ) ); ?>"><?php esc_html_e( 'Private source reference', 'mde' ); ?></label><br>
            <input class="widefat" id="<?php echo esc_attr( $id( 'source' ) ); ?>" name="<?php echo esc_attr( $field( 'source' ) ); ?>" maxlength="245" value="<?php echo esc_attr( $source ); ?>">
            <span class="description"><?php esc_html_e( 'Booking reference or where the feedback came from. Never shown on the site.', 'mde' ); ?></span></p>
        <p><label><input type="checkbox" name="<?php echo esc_attr( $field( 'genuine' ) ); ?>" value="1" <?php checked( $published ); ?>>
            <?php esc_html_e( 'Genuine guest feedback that the guest agreed we may publish. Untick to keep it saved but hidden.', 'mde' ); ?></label></p>
    </fieldset>
    <?php
}

/**
 * @param WP_Post $post Tour being edited.
 */
function tpm9_review_slots_fields( $post ) {
    $slots = tpm9_review_slot_comments( $post->ID );
    wp_nonce_field( 'tpm9_review_slots_' . $post->ID, 'tpm9_review_slots_nonce' );
    // Saved reviews first, then empty rows up to four; "Add another review" adds more.
    $shown = max( TPM9_REVIEW_SLOTS_MIN, $slots ? max( array_keys( $slots ) ) : 0 );
    ?>
    <p><?php esc_html_e( 'The reviews shown in the Reviews section of this tour. Use each guest’s own words and the name they agreed to show. Leave a review empty to hide it; clearing a review deletes it. Use “Add another review” for more; the tour page shows four and a “Show more reviews” button for the rest.', 'mde' ); ?></p>
    <div data-review-slots data-next="<?php echo esc_attr( (string) ( $shown + 1 ) ); ?>" data-max="<?php echo esc_attr( (string) TPM9_REVIEW_SLOTS ); ?>">
        <div data-review-list>
            <?php for ( $i = 1; $i <= $shown; $i++ ) { tpm9_review_slot_fieldset( $i, $slots[ $i ] ?? null ); } ?>
        </div>
        <template data-review-template><?php tpm9_review_slot_fieldset( '__INDEX__' ); ?></template>
        <p><button type="button" class="button button-secondary" data-review-add>+ <?php esc_html_e( 'Add another review', 'mde' ); ?></button></p>
    </div>
    <?php
}

/**
 * Save the review slots when the tour is saved.
 *
 * @param int $tour_id Tour ID.
 */
function tpm9_review_slots_save( $tour_id ) {
    $nonce = isset( $_POST['tpm9_review_slots_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['tpm9_review_slots_nonce'] ) ) : '';
    if ( ! $nonce || ! wp_verify_nonce( $nonce, 'tpm9_review_slots_' . $tour_id )
        || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $tour_id )
        || ! current_user_can( 'edit_post', $tour_id ) || ! current_user_can( 'moderate_comments' ) ) {
        return;
    }

    $input    = isset( $_POST['tpm9_review_slot'] ) && is_array( $_POST['tpm9_review_slot'] ) ? wp_unslash( $_POST['tpm9_review_slot'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each field is sanitized below.
    $existing = tpm9_review_slot_comments( $tour_id );

    // Only the rows the form sent: a review whose row is missing is never deleted by accident.
    foreach ( array_keys( $input ) as $i ) {
        $i = (int) $i;
        if ( $i < 1 || $i > TPM9_REVIEW_SLOTS ) {
            continue;
        }
        $row     = isset( $input[ $i ] ) && is_array( $input[ $i ] ) ? $input[ $i ] : array();
        $name    = sanitize_text_field( (string) ( $row['name'] ?? '' ) );
        $text    = sanitize_textarea_field( (string) ( $row['text'] ?? '' ) );
        $source  = sanitize_text_field( (string) ( $row['source'] ?? '' ) );
        $rating  = (int) ( $row['rating'] ?? 0 );
        $rating  = $rating >= 1 && $rating <= 5 ? $rating : 5;
        $genuine = '1' === (string) ( $row['genuine'] ?? '' );
        $date    = (string) ( $row['date'] ?? '' );
        $lang    = sanitize_key( (string) ( $row['lang'] ?? '' ) );
        $comment = $existing[ $i ] ?? null;

        // An emptied slot removes its review.
        if ( '' === $name && '' === $text ) {
            if ( $comment ) {
                wp_delete_comment( $comment->comment_ID, true );
            }
            continue;
        }
        // Half-filled slot: keep what is there rather than publish a review without a name or words.
        if ( '' === $name || '' === $text ) {
            continue;
        }

        $local = preg_match( '/^\d{4}-\d{2}-\d{2}$/D', $date ) && $date <= wp_date( 'Y-m-d' )
            ? $date . ' 12:00:00'
            : ( $comment ? $comment->comment_date : current_time( 'mysql' ) );
        $data = array(
            'comment_post_ID'   => $tour_id,
            'comment_author'    => $name,
            'comment_content'   => $text,
            'comment_type'      => 'comment',
            'comment_approved'  => $genuine ? 1 : 0,
            'comment_date'      => $local,
            'comment_date_gmt'  => get_gmt_from_date( $local ),
        );

        if ( $comment ) {
            $data['comment_ID'] = (int) $comment->comment_ID;
            wp_update_comment( wp_slash( $data ) );
            $comment_id = (int) $comment->comment_ID;
        } else {
            $comment_id = (int) wp_insert_comment( wp_slash( $data ) );
            if ( ! $comment_id ) {
                continue;
            }
            update_comment_meta( $comment_id, '_tpm9_review_slot', $i );
        }

        update_comment_meta( $comment_id, 'mde_rating', $rating );
        tpm9_review_save_language( $comment_id, $lang );
        if ( '' === $source ) {
            delete_comment_meta( $comment_id, '_tpm9_review_source' );
        } else {
            update_comment_meta( $comment_id, '_tpm9_review_source', wp_slash( $source ) );
        }
        update_comment_meta( $comment_id, '_tpm9_review_fingerprint', hash( 'sha256', $name . "\n" . preg_replace( '/\s+/u', ' ', $text ) ) );
        // Ratings are cached; refresh them now that the rating meta is final.
        tpm9_flush_rating_cache( $comment_id );
    }
    if ( function_exists( 'tpm9_dashboard_flush' ) ) {
        tpm9_dashboard_flush();
    }
}
add_action( 'save_post_mde_tour', 'tpm9_review_slots_save', 20 );

function tpm9_review_slots_admin_assets( $hook ) {
    $screen = get_current_screen();
    if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! $screen || 'mde_tour' !== $screen->post_type || ! current_user_can( 'moderate_comments' ) ) {
        return;
    }
    wp_enqueue_script( 'tpm9-review-slots-editor', get_theme_file_uri( 'assets/js/tour-review-slots-editor.js' ), array(), tpm9_asset_version( 'assets/js/tour-review-slots-editor.js' ), true );
}
add_action( 'admin_enqueue_scripts', 'tpm9_review_slots_admin_assets' );
