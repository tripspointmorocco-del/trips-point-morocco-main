<?php
/**
 * Tour editor box: price per adult for each group size on private tours.
 *
 * @package TripsPoint
 */
defined( 'ABSPATH' ) || exit;

function tpm9_group_prices_box() {
    add_meta_box( 'tpm9-group-prices', __( 'Private tour prices', 'mde' ), 'tpm9_group_prices_fields', 'mde_tour', 'normal', 'high' );
}
add_action( 'add_meta_boxes_mde_tour', 'tpm9_group_prices_box' );

/**
 * @param WP_Post $post Tour being edited.
 */
function tpm9_group_prices_fields( $post ) {
    $rows     = tpm9_group_prices( $post->ID );
    $currency = strtoupper( (string) tpm9_tour_meta( $post->ID, 'currency', 'EUR' ) );
    wp_nonce_field( 'tpm9_group_prices_' . $post->ID, 'tpm9_group_prices_nonce' );
    ?>
    <p class="description"><?php esc_html_e( 'One row per column of the price table on private tours. Example: from 7 to 9 adults, 575. For a single group size, fill only “From” or put the same number in both. Bookings charge each adult the price of the row that matches the group. Leave a row empty to remove it; with no rows, the table shows the standard price.', 'mde' ); ?></p>
    <table class="widefat striped" style="max-width:36rem;margin-top:8px">
        <thead><tr>
            <th scope="col"><?php esc_html_e( 'From (adults)', 'mde' ); ?></th>
            <th scope="col"><?php esc_html_e( 'To (adults)', 'mde' ); ?></th>
            <?php /* translators: %s: currency code. */ ?>
            <th scope="col"><?php echo esc_html( sprintf( __( 'Price per adult (%s)', 'mde' ), $currency ) ); ?></th>
        </tr></thead>
        <tbody>
        <?php for ( $i = 0; $i < TPM9_GROUP_PRICE_ROWS; $i++ ) : ?>
            <?php
            $row  = $rows[ $i ] ?? null;
            $name = 'tpm9_group_prices[' . $i . ']';
            /* translators: %d: row number. */
            $label = sprintf( __( 'Price row %d', 'mde' ), $i + 1 );
            ?>
            <tr>
                <td><input class="small-text" type="number" min="1" step="1" name="<?php echo esc_attr( $name ); ?>[min]" value="<?php echo $row ? (int) $row['min'] : ''; ?>" aria-label="<?php echo esc_attr( $label . ' — ' . __( 'from', 'mde' ) ); ?>"></td>
                <td><input class="small-text" type="number" min="1" step="1" name="<?php echo esc_attr( $name ); ?>[max]" value="<?php echo $row && $row['max'] !== $row['min'] ? (int) $row['max'] : ''; ?>" aria-label="<?php echo esc_attr( $label . ' — ' . __( 'to', 'mde' ) ); ?>"></td>
                <td><input class="regular-text" style="width:8rem" type="number" min="0" step="0.01" inputmode="decimal" name="<?php echo esc_attr( $name ); ?>[price]" value="<?php echo $row ? esc_attr( $row['price'] + 0 ) : ''; ?>" aria-label="<?php echo esc_attr( $label . ' — ' . __( 'price per adult', 'mde' ) ); ?>"></td>
            </tr>
        <?php endfor; ?>
        </tbody>
    </table>
    <?php
}

/**
 * @param int $post_id Tour ID.
 */
function tpm9_group_prices_save( $post_id ) {
    if ( ! isset( $_POST['tpm9_group_prices_nonce'] )
        || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tpm9_group_prices_nonce'] ) ), 'tpm9_group_prices_' . $post_id )
        || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE )
        || wp_is_post_revision( $post_id )
        || ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }
    $input = isset( $_POST['tpm9_group_prices'] ) && is_array( $_POST['tpm9_group_prices'] ) ? wp_unslash( $_POST['tpm9_group_prices'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is cast to a number below.
    $rows  = array();
    foreach ( array_slice( $input, 0, TPM9_GROUP_PRICE_ROWS ) as $row ) {
        $min   = isset( $row['min'] ) ? absint( $row['min'] ) : 0;
        $max   = isset( $row['max'] ) ? absint( $row['max'] ) : 0;
        $price = isset( $row['price'] ) ? tpm9_price_number( $row['price'] ) : 0;
        if ( $min >= 1 && $price > 0 ) {
            $rows[] = array( 'min' => $min, 'max' => max( $min, $max ), 'price' => round( $price, 2 ) );
        }
    }
    if ( $rows ) {
        usort( $rows, static function ( $a, $b ) {
            return $a['min'] <=> $b['min'];
        } );
        update_post_meta( $post_id, '_mde_group_prices', $rows );
    } else {
        delete_post_meta( $post_id, '_mde_group_prices' );
    }
}
add_action( 'save_post_mde_tour', 'tpm9_group_prices_save' );
