<?php
/** Private tour pricing and its hero link. */
defined( 'ABSPATH' ) || exit;

$id = (int) $args['tour_id'];
$style = trim( (string) tpm9_tour_meta( $id, 'private_shared' ) );
if ( post_password_required( $id ) || preg_match( '/\bshared\b/i', $style )
    || ( ! preg_match( '/^private\b/i', $style )
        && ! has_term( array( 'private-desert-tours', 'private-desert-tours-en', 'private-tours' ), 'mde_tour_type', $id ) ) ) {
    return;
}

if ( ! empty( $args['link'] ) ) {
    ?>
    <a class="tp-btn tp-btn--primary tp-btn--sm tp-prices-link" href="#tour-prices"><?php esc_html_e( 'View prices', 'mde' ); ?></a>
    <?php
    return;
}

$rate = tpm9_price_number( tpm9_tour_meta( $id, 'price' ) );
$currency = strtoupper( tpm9_tour_meta( $id, 'currency', 'EUR' ) );
$limit = min( 6, max( 1, (int) tpm9_tour_meta( $id, 'capacity', 12 ) ) );
?>
<section class="tp-container tp-prices" id="tour-prices" tabindex="-1" aria-labelledby="tour-prices-title">
    <p class="tp-kicker tp-prices__kicker"><?php echo esc_html( get_theme_mod( 'mde_label_prices_kicker', __( 'Private tour', 'mde' ) ) ); ?></p>
    <h2 id="tour-prices-title"><?php echo esc_html( get_theme_mod( 'mde_label_prices_title', __( 'Prices by group size', 'mde' ) ) ); ?></h2>
    <?php if ( $rate > 0 ) : ?>
        <div class="tp-prices__card">
        <table aria-labelledby="tour-prices-title">
            <thead><tr>
                <th scope="col"><?php esc_html_e( 'Adults', 'mde' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Per adult', 'mde' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Estimated total', 'mde' ); ?></th>
            </tr></thead>
            <tbody>
            <?php for ( $count = 1; $count <= $limit; $count++ ) : ?>
                <tr>
                    <th scope="row"><?php echo (int) $count; ?></th>
                    <td><?php echo esc_html( tpm9_money( $rate, $currency ) ); ?></td>
                    <td><?php echo esc_html( tpm9_money( $count * $rate, $currency ) ); ?></td>
                </tr>
            <?php endfor; ?>
            </tbody>
        </table>
        </div>
        <p class="tp-prices__note"><?php echo esc_html( get_theme_mod( 'mde_label_prices_note', __( 'Totals are estimates for adults. We confirm the final price for your dates when you book.', 'mde' ) ) ); ?></p>
    <?php else : ?>
        <p><?php echo esc_html( get_theme_mod( 'mde_label_price_on_request', __( 'Price on request', 'mde' ) ) ); ?></p>
    <?php endif; ?>
</section>
