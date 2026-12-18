<?php
/** Per-tour copy and links. Empty fields inherit the current site settings. */
defined( 'ABSPATH' ) || exit;

add_action( 'add_meta_boxes_mde_tour', static function () {
    add_meta_box( 'tpm9-tour-overrides', __( 'Text & links — this tour only', 'mde' ), 'tpm9_tour_overrides_box', 'mde_tour', 'normal', 'default' );
} );

function tpm9_tour_overrides_box( $post ) {
    $data = tpm9_tour_overrides( $post->ID );
    wp_nonce_field( 'tpm9_overrides_' . $post->ID, 'tpm9_overrides_nonce' );
    ?>
    <p><?php esc_html_e( 'Only fill in what should differ on this tour. Clear a field to restore its shared value. Prices and booking rules are managed separately.', 'mde' ); ?></p>
    <p><?php esc_html_e( 'Use https:// links, /local-path/ or #section. A custom link replaces the automatic destination and message. Leave it empty to keep the tour details in the booking or WhatsApp link.', 'mde' ); ?></p>
    <?php foreach ( tpm9_tour_override_groups() as $group => $fields ) : ?>
        <details>
            <summary style="cursor:pointer;padding:10px 0"><strong><?php echo esc_html( $group ); ?></strong></summary>
            <?php foreach ( $fields as $key => $label ) :
                $saved = $data[ $key ] ?? '';
                $default = tpm9_mod( 'mde_link_header_book' === $key ? 'mde_book_url' : $key ) ?: __( 'Use site default', 'mde' );
                ?>
                <p><label><?php echo esc_html( $label ); ?>
                    <input class="widefat" type="text" name="tpm9_overrides[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $saved ); ?>" placeholder="<?php echo esc_attr( $default ); ?>">
                </label></p>
            <?php endforeach; ?>
        </details>
    <?php endforeach;
}

function tpm9_save_tour_overrides( $id ) {
    if ( ! isset( $_POST['tpm9_overrides_nonce'], $_POST['tpm9_overrides'] )
        || ! is_array( $_POST['tpm9_overrides'] )
        || ! is_string( $_POST['tpm9_overrides_nonce'] )
        || wp_is_post_autosave( $id ) || wp_is_post_revision( $id )
        || ! current_user_can( 'edit_post', $id )
        || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tpm9_overrides_nonce'] ) ), 'tpm9_overrides_' . $id ) ) {
        return;
    }
    $data = tpm9_tour_overrides( $id );
    $input = wp_unslash( $_POST['tpm9_overrides'] );
    $allowed = array_merge( ...array_values( tpm9_tour_override_groups() ) );
    foreach ( array_intersect_key( $input, $allowed ) as $key => $raw ) {
        if ( ! is_string( $raw ) ) {
            continue;
        }
        if ( '' === trim( $raw ) ) {
            unset( $data[ $key ] );
            continue;
        }
        $value = 0 === strpos( $key, 'mde_link_' ) ? tpm9_clean_destination( $raw ) : sanitize_text_field( $raw );
        if ( '' !== $value ) {
            $data[ $key ] = $value;
        } else {
            add_filter( 'redirect_post_location', static function ( $url ) {
                return add_query_arg( 'tpm9_invalid_override', 1, $url );
            } );
        }
    }
    if ( $data ) {
        update_post_meta( $id, '_tpm9_tour_overrides', wp_slash( $data ) );
    } else {
        delete_post_meta( $id, '_tpm9_tour_overrides' );
    }
}
add_action( 'save_post_mde_tour', 'tpm9_save_tour_overrides' );

add_action( 'admin_notices', static function () {
    if ( isset( $_GET['tpm9_invalid_override'] ) && 'mde_tour' === get_current_screen()->post_type ) {
        echo '<div class="notice notice-warning"><p>' . esc_html__( 'Invalid text or links were skipped. Check Text & links on this tour.', 'mde' ) . '</p></div>';
    }
} );
