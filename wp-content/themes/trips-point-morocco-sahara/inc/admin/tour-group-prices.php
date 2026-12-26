<?php
/**
 * Private tour prices: a box in the tour editor, and one page (Tours → Private tour
 * prices) to edit every private tour's group prices together.
 *
 * @package TripsPoint
 */
defined( 'ABSPATH' ) || exit;

/**
 * Price rows for one tour: from / to adults and the price per adult.
 *
 * @param int    $tour_id Tour ID.
 * @param string $name    Field name prefix; each row posts {$name}[n][min|max|price].
 * @param int    $count   Rows to show.
 */
function tpm9_group_prices_table( $tour_id, $name, $count = TPM9_GROUP_PRICE_ROWS ) {
    $rows     = tpm9_group_prices( $tour_id );
    $currency = strtoupper( (string) tpm9_tour_meta( $tour_id, 'currency', 'EUR' ) );
    $title    = wp_strip_all_tags( get_the_title( $tour_id ) );
    ?>
    <table class="widefat striped tpm9-group-prices">
        <thead><tr>
            <th scope="col"><?php esc_html_e( 'From (adults)', 'mde' ); ?></th>
            <th scope="col"><?php esc_html_e( 'To (adults)', 'mde' ); ?></th>
            <?php /* translators: %s: currency code. */ ?>
            <th scope="col"><?php echo esc_html( sprintf( __( 'Price per adult (%s)', 'mde' ), $currency ) ); ?></th>
        </tr></thead>
        <tbody>
        <?php for ( $i = 0; $i < $count; $i++ ) : ?>
            <?php
            $row   = $rows[ $i ] ?? null;
            $field = $name . '[' . $i . ']';
            /* translators: 1: tour name, 2: row number. */
            $label = sprintf( __( '%1$s, price row %2$d', 'mde' ), $title, $i + 1 );
            ?>
            <tr>
                <td><input class="small-text" type="number" min="1" step="1" name="<?php echo esc_attr( $field ); ?>[min]" value="<?php echo $row ? (int) $row['min'] : ''; ?>" aria-label="<?php echo esc_attr( $label . ' — ' . __( 'from', 'mde' ) ); ?>"></td>
                <td><input class="small-text" type="number" min="1" step="1" name="<?php echo esc_attr( $field ); ?>[max]" value="<?php echo $row && $row['max'] !== $row['min'] ? (int) $row['max'] : ''; ?>" aria-label="<?php echo esc_attr( $label . ' — ' . __( 'to', 'mde' ) ); ?>"></td>
                <td><input style="width:8rem" type="number" min="0" step="0.01" inputmode="decimal" name="<?php echo esc_attr( $field ); ?>[price]" value="<?php echo $row ? esc_attr( $row['price'] + 0 ) : ''; ?>" aria-label="<?php echo esc_attr( $label . ' — ' . __( 'price per adult', 'mde' ) ); ?>"></td>
            </tr>
        <?php endfor; ?>
        </tbody>
    </table>
    <?php
}

/**
 * Posted price rows, cleaned and sorted; empty rows are dropped.
 *
 * @param array $input Posted rows (unslashed).
 */
function tpm9_group_prices_clean( $input ) {
    $rows = array();
    foreach ( array_slice( is_array( $input ) ? $input : array(), 0, TPM9_GROUP_PRICE_ROWS ) as $row ) {
        $min   = isset( $row['min'] ) ? absint( $row['min'] ) : 0;
        $max   = isset( $row['max'] ) ? absint( $row['max'] ) : 0;
        $price = isset( $row['price'] ) ? tpm9_price_number( $row['price'] ) : 0;
        if ( $min >= 1 && $price > 0 ) {
            $rows[] = array( 'min' => $min, 'max' => max( $min, $max ), 'price' => round( $price, 2 ) );
        }
    }
    usort( $rows, static function ( $a, $b ) {
        return $a['min'] <=> $b['min'];
    } );
    return $rows;
}

function tpm9_group_prices_store( $tour_id, $input ) {
    $rows = tpm9_group_prices_clean( $input );
    if ( $rows ) {
        update_post_meta( $tour_id, '_mde_group_prices', $rows );
    } else {
        delete_post_meta( $tour_id, '_mde_group_prices' );
    }
}

/* Tour editor box ------------------------------------------------------- */

function tpm9_group_prices_box() {
    add_meta_box( 'tpm9-group-prices', __( 'Private tour prices', 'mde' ), 'tpm9_group_prices_fields', 'mde_tour', 'normal', 'high' );
}
add_action( 'add_meta_boxes_mde_tour', 'tpm9_group_prices_box' );

/**
 * @param WP_Post $post Tour being edited.
 */
function tpm9_group_prices_fields( $post ) {
    wp_nonce_field( 'tpm9_group_prices_' . $post->ID, 'tpm9_group_prices_nonce' );
    ?>
    <p class="description"><?php esc_html_e( 'One row per column of the price table on private tours. Example: from 7 to 9 adults, 575. For a single group size, fill only “From”. Bookings charge each adult the price of the row that matches the group. Leave a row empty to remove it; with no rows, the table shows the standard price.', 'mde' ); ?></p>
    <div style="max-width:36rem;margin-top:8px"><?php tpm9_group_prices_table( $post->ID, 'tpm9_group_prices' ); ?></div>
    <p><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=mde_tour&page=tpm9-group-prices' ) ); ?>"><?php esc_html_e( 'Edit the prices of all private tours on one page', 'mde' ); ?></a></p>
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
    tpm9_group_prices_store( $post_id, isset( $_POST['tpm9_group_prices'] ) ? wp_unslash( $_POST['tpm9_group_prices'] ) : array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is cast to a number when stored.
}
add_action( 'save_post_mde_tour', 'tpm9_group_prices_save' );

/* One page for every private tour --------------------------------------- */

function tpm9_group_prices_menu() {
    add_submenu_page( 'edit.php?post_type=mde_tour', __( 'Private tour prices', 'mde' ), __( 'Private tour prices', 'mde' ), 'edit_posts', 'tpm9-group-prices', 'tpm9_group_prices_page' );
}
add_action( 'admin_menu', 'tpm9_group_prices_menu' );

/** Private tours the current user can edit, in menu order then by title. */
function tpm9_group_prices_tours() {
    $ids = get_posts( array(
        'post_type'      => 'mde_tour',
        'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
        'posts_per_page' => -1,
        'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
        'fields'         => 'ids',
    ) );
    return array_values( array_filter( $ids, static function ( $id ) {
        return tpm9_is_private_tour( $id ) && current_user_can( 'edit_post', $id );
    } ) );
}

/** Save the all-tours page, then return to it with a notice. */
function tpm9_group_prices_page_save() {
    if ( ! isset( $_POST['tpm9_all_group_prices_nonce'] ) ) {
        return;
    }
    check_admin_referer( 'tpm9_all_group_prices', 'tpm9_all_group_prices_nonce' );
    $posted = isset( $_POST['tpm9_tour_prices'] ) && is_array( $_POST['tpm9_tour_prices'] ) ? wp_unslash( $_POST['tpm9_tour_prices'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is cast to a number when stored.
    $saved  = 0;
    foreach ( tpm9_group_prices_tours() as $id ) {
        if ( isset( $posted[ $id ] ) ) {
            tpm9_group_prices_store( $id, $posted[ $id ] );
            clean_post_cache( $id );
            ++$saved;
        }
    }
    wp_safe_redirect( add_query_arg( array( 'post_type' => 'mde_tour', 'page' => 'tpm9-group-prices', 'saved' => $saved ), admin_url( 'edit.php' ) ) );
    exit;
}
add_action( 'load-mde_tour_page_tpm9-group-prices', 'tpm9_group_prices_page_save' );

function tpm9_group_prices_page() {
    $tours = tpm9_group_prices_tours();
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'Private tour prices', 'mde' ); ?></h1>
        <?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only. ?>
            <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Prices saved.', 'mde' ); ?></p></div>
        <?php endif; ?>
        <p class="description" style="max-width:60rem"><?php esc_html_e( 'Price per adult by group size for every private tour. Each row is one column of the tour’s price table: for example from 7 to 9 adults, 575. For a single group size, fill only “From”. Bookings charge each adult the price of the matching row. Empty rows are removed; a tour with no rows shows its standard price.', 'mde' ); ?></p>
        <?php if ( ! $tours ) : ?>
            <p><?php esc_html_e( 'No private tours found. A tour counts as private when its tour style starts with “Private” or it is in a private tours category.', 'mde' ); ?></p>
        <?php else : ?>
            <form method="post">
                <?php wp_nonce_field( 'tpm9_all_group_prices', 'tpm9_all_group_prices_nonce' ); ?>
                <?php foreach ( $tours as $id ) : ?>
                    <?php
                    $rows  = tpm9_group_prices( $id );
                    $base  = tpm9_price_number( tpm9_tour_meta( $id, 'price' ) );
                    ?>
                    <details class="postbox" style="max-width:40rem;padding:0 12px" <?php echo $rows ? '' : 'open'; ?>>
                        <summary style="padding:12px 0;cursor:pointer">
                            <strong><?php echo esc_html( get_the_title( $id ) ); ?></strong>
                            <?php if ( 'publish' !== get_post_status( $id ) ) : ?>
                                — <?php echo esc_html( get_post_status_object( get_post_status( $id ) )->label ); ?>
                            <?php endif; ?>
                            <span class="description">
                                ·
                                <?php
                                if ( $rows ) {
                                    /* translators: %d: number of price rows. */
                                    echo esc_html( sprintf( _n( '%d price row', '%d price rows', count( $rows ), 'mde' ), count( $rows ) ) );
                                } else {
                                    /* translators: %s: standard price. */
                                    echo esc_html( $base > 0 ? sprintf( __( 'standard price %s for any group', 'mde' ), tpm9_money( $base, tpm9_tour_meta( $id, 'currency', 'EUR' ) ) ) : __( 'no price yet', 'mde' ) );
                                }
                                ?>
                            </span>
                        </summary>
                        <?php tpm9_group_prices_table( $id, 'tpm9_tour_prices[' . $id . ']' ); ?>
                        <p>
                            <a href="<?php echo esc_url( get_edit_post_link( $id ) ); ?>"><?php esc_html_e( 'Edit tour', 'mde' ); ?></a>
                            <?php if ( 'publish' === get_post_status( $id ) ) : ?>
                                · <a href="<?php echo esc_url( get_permalink( $id ) . '#tour-prices' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View price table', 'mde' ); ?></a>
                            <?php endif; ?>
                        </p>
                    </details>
                <?php endforeach; ?>
                <p class="submit" style="position:sticky;bottom:0;margin:0;padding:12px 0;background:#f0f0f1">
                    <?php submit_button( __( 'Save all prices', 'mde' ), 'primary', 'submit', false ); ?>
                </p>
            </form>
        <?php endif; ?>
    </div>
    <?php
}
