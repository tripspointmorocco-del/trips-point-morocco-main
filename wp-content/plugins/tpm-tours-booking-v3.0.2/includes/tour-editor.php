<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

function tpmtours3_enqueue_tour_editor( $hook ) {
    if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || 'mde_tour' !== get_current_screen()->post_type ) {
        return;
    }

    wp_enqueue_editor();
    if ( current_user_can( 'upload_files' ) ) {
        wp_enqueue_media( array( 'post' => get_post() ) );
    }
    $url = plugin_dir_url( TPM_TOURS_PRO_DIR . 'tpm-tours-booking.php' );
    wp_enqueue_style( 'tpmtours-editor', $url . 'assets/editor.css', array(), TPM_TOURS_PRO_VERSION );
    wp_enqueue_script( 'tpmtours-editor', $url . 'assets/editor.js', array( 'editor' ), TPM_TOURS_PRO_VERSION, true );
}
add_action( 'admin_enqueue_scripts', 'tpmtours3_enqueue_tour_editor' );

function tpmtours3_use_block_editor( $enabled, $post_type ) {
    return in_array( $post_type, array( 'mde_tour', 'page' ), true ) ? true : $enabled;
}
add_filter( 'use_block_editor_for_post_type', 'tpmtours3_use_block_editor', 110, 2 );

function tpmtours3_use_tour_block_editor( $enabled, $post ) {
    return tpmtours3_use_block_editor( $enabled, $post->post_type );
}
add_filter( 'use_block_editor_for_post', 'tpmtours3_use_tour_block_editor', 110, 2 );

function tpmtours3_render_gallery( $post ) {
    $raw = (string) tpmtours3_field_value( $post->ID, 'gallery_ids' );
    $ids = wp_parse_id_list( $raw );
    $can_upload = current_user_can( 'upload_files' );
    // Seed the modal from the saved gallery, including images filtered out of library queries.
    $photos = $can_upload ? array_values( array_filter( array_map( 'wp_prepare_attachment_for_js', array_filter( $ids, 'wp_attachment_is_image' ) ) ) ) : array();
    ?>
    <div data-tpm-gallery data-tpm-photos="<?php echo esc_attr( wp_json_encode( $photos, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) ); ?>">
        <p><?php esc_html_e( 'Set the cover in Featured image. Use the gallery to add, remove, and order additional photos.', 'tpm-tours' ); ?></p>
        <ul class="tpmtours-gallery" data-tpm-gallery-preview>
            <?php foreach ( $ids as $id ) : ?>
                <?php $image = wp_get_attachment_image( $id, 'thumbnail' ); ?>
                <?php if ( $image ) : ?><li><?php echo $image; // WordPress generates and escapes the markup. ?></li><?php endif; ?>
            <?php endforeach; ?>
        </ul>
        <?php if ( $can_upload ) : ?>
            <input type="hidden" name="tpmtours3_gallery_ids" value="<?php echo esc_attr( implode( ',', $ids ) ); ?>" data-tpm-gallery-ids>
            <input type="hidden" name="tpmtours3_gallery_changed" value="0" data-tpm-gallery-changed>
            <p class="tpmtours-actions">
                <button type="button" class="button" data-tpm-gallery-open hidden><?php esc_html_e( 'Choose or reorder photos', 'tpm-tours' ); ?></button>
                <button type="button" class="button" data-tpm-gallery-clear hidden><?php esc_html_e( 'Clear gallery', 'tpm-tours' ); ?></button>
            </p>
        <?php endif; ?>
    </div>
    <?php
}

function tpmtours3_tour_rows( $value, $kind ) {
    $rows = array();
    foreach ( preg_split( '/\r\n|\r|\n/', (string) $value ) as $line ) {
        if ( '' === trim( $line ) ) {
            continue;
        }
        $parts = array_map( 'trim', explode( '|', $line, 'itinerary' === $kind ? 3 : 2 ) );
        $rows[] = array(
            'title' => str_replace( '&#124;', '|', $parts[0] ),
            'body'  => $parts[1] ?? '',
            'note'  => str_replace( '&#124;', '|', $parts[2] ?? '' ),
        );
    }
    return $rows;
}

function tpmtours3_render_itinerary( $post ) {
    tpmtours3_render_tour_rows( $post->ID, 'itinerary' );
}

function tpmtours3_render_faq( $post ) {
    tpmtours3_render_tour_rows( $post->ID, 'faq' );
}

function tpmtours3_render_tour_rows( $post_id, $kind ) {
    $itinerary = 'itinerary' === $kind;
    $new_label = $itinerary ? __( 'Add a day or stop', 'tpm-tours' ) : __( 'Add a question', 'tpm-tours' );
    $rows = tpmtours3_tour_rows( tpmtours3_field_value( $post_id, $kind ), $kind );
    ?>
    <div data-tpm-rows>
        <div class="tpmtours-rows" data-tpm-row-list>
            <?php foreach ( $rows as $index => $row ) : ?>
                <?php tpmtours3_render_tour_row( $kind, $index, $row ); ?>
            <?php endforeach; ?>
        </div>
        <template data-tpm-row-template>
            <?php tpmtours3_render_tour_row( $kind, '__INDEX__', array( 'title' => '', 'body' => '', 'note' => '' ) ); ?>
        </template>
        <p><button class="button" type="button" data-tpm-add-row hidden><?php echo esc_html( $new_label ); ?></button></p>
    </div>
    <input type="hidden" name="tpmtours3_<?php echo esc_attr( $kind ); ?>_submitted" value="1">
    <?php
}

function tpmtours3_render_tour_row( $kind, $index, $row ) {
    $itinerary = 'itinerary' === $kind;
    $name      = 'tpmtours3_' . $kind . '_rows[' . $index . ']';
    $id        = 'tpmtours3-' . $kind . '-' . $index;
    $title     = $itinerary ? __( 'Day or stop title', 'tpm-tours' ) : __( 'Question', 'tpm-tours' );
    $body      = $itinerary ? __( 'Description', 'tpm-tours' ) : __( 'Answer', 'tpm-tours' );
    ?>
    <details class="tpmtours-row" data-tpm-row>
        <summary><span data-tpm-row-label data-empty="<?php echo esc_attr( $title ); ?>"><?php echo esc_html( $row['title'] ?: $title ); ?></span></summary>
        <div class="tpmtours-row-body">
            <p>
                <label class="tpmtours-label" for="<?php echo esc_attr( $id . '-title' ); ?>"><?php echo esc_html( $title ); ?></label>
                <input type="text" class="widefat" id="<?php echo esc_attr( $id . '-title' ); ?>" name="<?php echo esc_attr( $name . '[title]' ); ?>" value="<?php echo esc_attr( $row['title'] ); ?>" data-tpm-row-title>
            </p>
            <label class="tpmtours-label" for="<?php echo esc_attr( $id . '-body' ); ?>"><?php echo esc_html( $body ); ?></label>
            <textarea class="widefat" rows="5" id="<?php echo esc_attr( $id . '-body' ); ?>" name="<?php echo esc_attr( $name . '[body]' ); ?>" data-tpm-rich><?php echo esc_textarea( $row['body'] ); ?></textarea>
            <?php if ( $itinerary ) : ?>
                <p>
                    <label class="tpmtours-label" for="<?php echo esc_attr( $id . '-note' ); ?>"><?php esc_html_e( 'Short note', 'tpm-tours' ); ?></label>
                    <input type="text" class="widefat" id="<?php echo esc_attr( $id . '-note' ); ?>" name="<?php echo esc_attr( $name . '[note]' ); ?>" value="<?php echo esc_attr( $row['note'] ); ?>">
                </p>
            <?php endif; ?>
            <p class="tpmtours-actions" data-tpm-row-actions hidden>
                <button type="button" class="button" data-tpm-up><?php esc_html_e( 'Move up', 'tpm-tours' ); ?></button>
                <button type="button" class="button" data-tpm-down><?php esc_html_e( 'Move down', 'tpm-tours' ); ?></button>
                <button type="button" class="button" data-tpm-remove><?php esc_html_e( 'Remove', 'tpm-tours' ); ?></button>
            </p>
        </div>
    </details>
    <?php
}

function tpmtours3_serialize_tour_rows( $rows, $kind ) {
    $lines = array();
    foreach ( $rows as $row ) {
        if ( ! is_array( $row ) ) {
            continue;
        }
        $title = isset( $row['title'] ) && is_string( $row['title'] ) ? sanitize_text_field( $row['title'] ) : '';
        $body  = isset( $row['body'] ) && is_string( $row['body'] ) ? trim( wp_kses_post( $row['body'] ) ) : '';
        $note  = 'itinerary' === $kind && isset( $row['note'] ) && is_string( $row['note'] ) ? sanitize_text_field( $row['note'] ) : '';
        if ( '' === $title && '' === $body && '' === $note ) {
            continue;
        }

        // One stored line per row lets existing themes keep parsing this field.
        // Paragraphs and lists retain their tags. Only preformatted text needs literal line breaks.
        $body  = preg_replace_callback( '~<pre\b[^>]*>.*?</pre>|\r\n|\r|\n~is', static function ( $match ) {
            return '<' === $match[0][0] ? str_replace( array( "\r\n", "\r", "\n" ), '&#010;', $match[0] ) : ' ';
        }, trim( wpautop( $body ) ) );
        $parts = array_map( static function ( $part ) {
            return str_replace( '|', '&#124;', $part );
        }, array( $title, $body, $note ) );
        $lines[] = implode( ' | ', array_slice( $parts, 0, 'itinerary' === $kind ? 3 : 2 ) );
    }
    return implode( "\n", $lines );
}

function tpmtours3_save_editor_fields( $post_id ) {
    if ( current_user_can( 'upload_files' ) && '1' === ( $_POST['tpmtours3_gallery_changed'] ?? '' ) && isset( $_POST['tpmtours3_gallery_ids'] ) && is_string( $_POST['tpmtours3_gallery_ids'] ) ) {
        $ids = array_filter( wp_parse_id_list( wp_unslash( $_POST['tpmtours3_gallery_ids'] ) ), 'wp_attachment_is_image' );
        update_post_meta( $post_id, '_mde_gallery_ids', implode( ',', $ids ) );
    }

    foreach ( array( 'itinerary', 'faq' ) as $kind ) {
        if ( '1' !== ( $_POST[ 'tpmtours3_' . $kind . '_submitted' ] ?? '' ) ) {
            continue;
        }
        $rows = $_POST[ 'tpmtours3_' . $kind . '_rows' ] ?? array();
        if ( ! is_array( $rows ) ) {
            continue;
        }
        $old_rows = tpmtours3_tour_rows( tpmtours3_field_value( $post_id, $kind ), $kind );
        $value    = tpmtours3_serialize_tour_rows( wp_unslash( $rows ), $kind );
        if ( $value !== tpmtours3_serialize_tour_rows( $old_rows, $kind ) ) {
            update_post_meta( $post_id, '_mde_' . $kind, wp_slash( $value ) );
        }
    }
}
