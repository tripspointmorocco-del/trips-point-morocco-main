<?php
/**
 * Trips Point → Offers: add, edit, switch off and delete tour offers.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

const TPM9_OFFERS_SLUG = 'tpm9-offers';

function tpm9_offers_menu() {
    add_submenu_page( TPM9_DASHBOARD_SLUG, __( 'Offers', 'mde' ), __( 'Offers', 'mde' ), 'edit_others_posts', TPM9_OFFERS_SLUG, 'tpm9_offers_screen' );
}
add_action( 'admin_menu', 'tpm9_offers_menu', 20 );

function tpm9_offers_url( $args = array() ) {
    return add_query_arg( array( 'page' => TPM9_OFFERS_SLUG ) + $args, admin_url( 'admin.php' ) );
}

/** Save one offer, or delete it. */
function tpm9_offers_handle() {
    if ( ! current_user_can( 'edit_others_posts' ) ) {
        wp_die( esc_html__( 'You do not have permission to change offers.', 'mde' ), '', array( 'response' => 403 ) );
    }
    check_admin_referer( 'tpm9_offer' );
    $offers = tpm9_offers();
    $input  = isset( $_POST['offer'] ) && is_array( $_POST['offer'] ) ? wp_unslash( $_POST['offer'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- tpm9_offer_sanitize().
    $offer  = tpm9_offer_sanitize( $input );
    $index  = array_search( $offer['id'], array_column( $offers, 'id' ), true );

    if ( isset( $_POST['delete'] ) ) {
        if ( false !== $index ) {
            array_splice( $offers, $index, 1 );
            tpm9_offers_save( $offers );
        }
        wp_safe_redirect( tpm9_offers_url( array( 'done' => 'deleted' ) ) );
        exit;
    }

    $problem = tpm9_offer_problem( $offer );
    if ( '' !== $problem ) {
        // Keep what was typed, so nothing has to be entered twice.
        set_transient( 'tpm9_offer_draft_' . get_current_user_id(), array( $offer, $problem ), 5 * MINUTE_IN_SECONDS );
        wp_safe_redirect( tpm9_offers_url( array( 'edit' => false === $index ? 'new' : $offer['id'] ) ) );
        exit;
    }
    if ( false === $index ) {
        $offer['id'] = strtolower( wp_generate_password( 10, false ) );
        $offers[]    = $offer;
    } else {
        $offers[ $index ] = $offer;
    }
    tpm9_offers_save( $offers );
    wp_safe_redirect( tpm9_offers_url( array( 'done' => 'saved' ) ) );
    exit;
}
add_action( 'admin_post_tpm9_offer', 'tpm9_offers_handle' );

/** Names of the earlier live offers that take some of this offer's tours. */
function tpm9_offer_clashes( array $offer, array $offers ) {
    $names = array();
    foreach ( $offers as $other ) {
        if ( $other['id'] === $offer['id'] ) {
            break;
        }
        if ( 'live' === tpm9_offer_status( $other ) && array_intersect( $other['tours'], $offer['tours'] ) ) {
            $names[] = tpm9_offer_label( $other ) ?: $other['perk'];
        }
    }
    return $names;
}

function tpm9_offers_screen() {
    $offers = tpm9_offers();
    $edit   = isset( $_GET['edit'] ) ? sanitize_key( wp_unslash( $_GET['edit'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $done   = isset( $_GET['done'] ) ? sanitize_key( wp_unslash( $_GET['done'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $draft  = get_transient( 'tpm9_offer_draft_' . get_current_user_id() );
    $error  = '';

    $current = array( 'id' => '', 'on' => true, 'type' => 'percent', 'label' => '', 'percent' => 10, 'perk' => '', 'start' => '', 'end' => '', 'tours' => array() );
    foreach ( $offers as $offer ) {
        if ( $offer['id'] === $edit ) {
            $current = $offer;
        }
    }
    if ( $draft && '' !== $edit ) {
        list( $current, $error ) = $draft;
        delete_transient( 'tpm9_offer_draft_' . get_current_user_id() );
    }

    $tours  = get_posts( array( 'post_type' => 'mde_tour', 'post_status' => array( 'publish', 'draft', 'future', 'private' ), 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
    $status = array(
        'live'      => __( 'Live', 'mde' ),
        'scheduled' => __( 'Not started', 'mde' ),
        'ended'     => __( 'Ended', 'mde' ),
        'off'       => __( 'Off', 'mde' ),
    );
    $types  = array(
        'percent' => __( 'Percentage off the price', 'mde' ),
        'perk'    => __( 'Something included free', 'mde' ),
        'label'   => __( 'Label only, price unchanged', 'mde' ),
    );
    ?>
    <div class="wrap">
        <h1 class="wp-heading-inline"><?php esc_html_e( 'Offers', 'mde' ); ?></h1>
        <a class="page-title-action" href="<?php echo esc_url( tpm9_offers_url( array( 'edit' => 'new' ) ) ); ?>"><?php esc_html_e( 'Add offer', 'mde' ); ?></a>
        <hr class="wp-header-end">
        <?php if ( 'saved' === $done || 'deleted' === $done ) : ?>
            <div class="notice notice-success is-dismissible"><p><?php echo esc_html( 'saved' === $done ? __( 'Offer saved.', 'mde' ) : __( 'Offer deleted.', 'mde' ) ); ?></p></div>
        <?php endif; ?>
        <?php if ( $error ) : ?>
            <div class="notice notice-error" role="alert"><p><?php echo esc_html( $error ); ?></p></div>
        <?php endif; ?>

        <?php if ( '' === $edit ) : ?>
            <?php if ( ! $offers ) : ?>
                <p><?php esc_html_e( 'No offers yet. Add one to show a label, a reduced price or a free extra on tour cards.', 'mde' ); ?></p>
            <?php else : ?>
                <table class="widefat striped">
                    <thead><tr>
                        <th scope="col"><?php esc_html_e( 'Offer', 'mde' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'Status', 'mde' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'Tours', 'mde' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'Dates', 'mde' ); ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ( $offers as $offer ) : ?>
                        <?php $clashes = tpm9_offer_clashes( $offer, $offers ); ?>
                        <tr>
                            <td>
                                <a href="<?php echo esc_url( tpm9_offers_url( array( 'edit' => $offer['id'] ) ) ); ?>"><strong><?php echo esc_html( tpm9_offer_label( $offer ) ?: $offer['perk'] ); ?></strong></a><br>
                                <?php echo esc_html( $types[ $offer['type'] ] ); ?>
                            </td>
                            <td>
                                <?php echo esc_html( $status[ tpm9_offer_status( $offer ) ] ); ?>
                                <?php if ( $clashes ) : ?>
                                    <br><em><?php echo esc_html( sprintf( /* translators: %s: offer names. */ __( 'Some of its tours already show: %s', 'mde' ), implode( ', ', $clashes ) ) ); ?></em>
                                <?php endif; ?>
                            </td>
                            <td><?php echo esc_html( number_format_i18n( count( $offer['tours'] ) ) ); ?></td>
                            <td><?php echo esc_html( ( $offer['start'] ?: __( 'now', 'mde' ) ) . ' – ' . ( $offer['end'] ?: __( 'no end', 'mde' ) ) ); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <p><?php esc_html_e( 'When a tour is in two live offers, the one higher in this list shows.', 'mde' ); ?></p>
            <?php endif; ?>
        <?php else : ?>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="tpm9-offer-form">
                <input type="hidden" name="action" value="tpm9_offer">
                <input type="hidden" name="offer[id]" value="<?php echo esc_attr( $current['id'] ); ?>">
                <?php wp_nonce_field( 'tpm9_offer' ); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><?php esc_html_e( 'Status', 'mde' ); ?></th>
                        <td><label><input type="checkbox" name="offer[on]" value="1" <?php checked( $current['on'] ); ?>> <?php esc_html_e( 'Offer is on', 'mde' ); ?></label></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="tpm9-offer-type"><?php esc_html_e( 'Offer type', 'mde' ); ?></label></th>
                        <td><select id="tpm9-offer-type" name="offer[type]">
                            <?php foreach ( $types as $value => $name ) : ?>
                                <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current['type'], $value ); ?>><?php echo esc_html( $name ); ?></option>
                            <?php endforeach; ?>
                        </select></td>
                    </tr>
                    <tr data-only="percent">
                        <th scope="row"><label for="tpm9-offer-percent"><?php esc_html_e( 'Percent off', 'mde' ); ?></label></th>
                        <td><input type="number" id="tpm9-offer-percent" name="offer[percent]" min="0" max="70" value="<?php echo (int) $current['percent']; ?>" class="small-text">
                            <p class="description"><?php esc_html_e( 'Comes off the adult price on the card, the tour page and the booking total. Children and infants keep their prices. Coupon codes still apply on top.', 'mde' ); ?></p></td>
                    </tr>
                    <tr data-only="perk">
                        <th scope="row"><label for="tpm9-offer-perk"><?php esc_html_e( 'What is included free', 'mde' ); ?></label></th>
                        <td><input type="text" id="tpm9-offer-perk" name="offer[perk]" maxlength="70" class="regular-text" value="<?php echo esc_attr( $current['perk'] ); ?>"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="tpm9-offer-label"><?php esc_html_e( 'Red label on the photo', 'mde' ); ?></label></th>
                        <td><input type="text" id="tpm9-offer-label" name="offer[label]" maxlength="24" class="regular-text" value="<?php echo esc_attr( $current['label'] ); ?>">
                            <p class="description"><?php esc_html_e( 'For a percentage offer, leave empty to show "10% off".', 'mde' ); ?></p></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="tpm9-offer-start"><?php esc_html_e( 'Starts on', 'mde' ); ?></label></th>
                        <td><input type="date" id="tpm9-offer-start" name="offer[start]" value="<?php echo esc_attr( $current['start'] ); ?>"> <span class="description"><?php esc_html_e( 'Empty = now', 'mde' ); ?></span></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="tpm9-offer-end"><?php esc_html_e( 'Ends on', 'mde' ); ?></label></th>
                        <td><input type="date" id="tpm9-offer-end" name="offer[end]" value="<?php echo esc_attr( $current['end'] ); ?>"> <span class="description"><?php esc_html_e( 'Empty = no end. The dates are when people book, not when they travel.', 'mde' ); ?></span></td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e( 'Tours', 'mde' ); ?></th>
                        <td><fieldset style="max-height:18rem;overflow:auto">
                            <legend class="screen-reader-text"><?php esc_html_e( 'Tours in this offer', 'mde' ); ?></legend>
                            <p><label><input type="checkbox" id="tpm9-offer-all"> <strong><?php esc_html_e( 'Select all', 'mde' ); ?></strong></label></p>
                            <?php foreach ( $tours as $tour ) : ?>
                                <label style="display:block;margin-bottom:6px">
                                    <input type="checkbox" name="offer[tours][]" value="<?php echo (int) $tour->ID; ?>" <?php checked( in_array( (int) $tour->ID, $current['tours'], true ) ); ?>>
                                    <?php echo esc_html( $tour->post_title . ( 'publish' === $tour->post_status ? '' : ' (' . __( 'not published', 'mde' ) . ')' ) ); ?>
                                </label>
                            <?php endforeach; ?>
                        </fieldset></td>
                    </tr>
                </table>
                <p class="submit">
                    <button type="submit" class="button button-primary"><?php esc_html_e( 'Save offer', 'mde' ); ?></button>
                    <a class="button" href="<?php echo esc_url( tpm9_offers_url() ); ?>"><?php esc_html_e( 'Cancel', 'mde' ); ?></a>
                    <?php if ( $current['id'] ) : ?>
                        <button type="submit" name="delete" value="1" class="button button-link-delete" onclick="return confirm(<?php echo esc_attr( wp_json_encode( __( 'Delete this offer?', 'mde' ) ) ); ?>)"><?php esc_html_e( 'Delete offer', 'mde' ); ?></button>
                    <?php endif; ?>
                </p>
            </form>
            <script>
            (function () {
                var form = document.getElementById('tpm9-offer-form');
                var type = document.getElementById('tpm9-offer-type');
                function sync() {
                    form.querySelectorAll('[data-only]').forEach(function (row) { row.hidden = row.dataset.only !== type.value; });
                }
                type.addEventListener('change', sync);
                document.getElementById('tpm9-offer-all').addEventListener('change', function (e) {
                    form.querySelectorAll('[name="offer[tours][]"]').forEach(function (box) { box.checked = e.target.checked; });
                });
                sync();
            })();
            </script>
        <?php endif; ?>
    </div>
    <?php
}
