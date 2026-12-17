<?php
/** Private tour prices by group size, and the hero link to them. */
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

$currency = strtoupper( tpm9_tour_meta( $id, 'currency', 'EUR' ) );
$rows     = tpm9_group_prices( $id );
$rate     = tpm9_price_number( tpm9_tour_meta( $id, 'price' ) );
if ( ! $rows && $rate > 0 ) {
    // No group prices yet: one column with the standard price for any group.
    $rows = array( array( 'min' => 1, 'max' => max( 1, (int) tpm9_tour_meta( $id, 'capacity', 12 ) ), 'price' => $rate ) );
}
$best = $rows ? min( wp_list_pluck( $rows, 'price' ) ) : 0;
// "Tour *pricing*" shows the starred word in italics.
$title = preg_replace( '/\*([^*]+)\*/', '<em>$1</em>', esc_html( get_theme_mod( 'mde_label_prices_title', __( 'Tour *pricing*', 'mde' ) ) ) );
$lead  = get_theme_mod( 'mde_label_prices_lead', __( 'Price per person for your group size.', 'mde' ) );
?>
<section class="tp-container tp-prices" id="tour-prices" tabindex="-1" aria-labelledby="tour-prices-title">
    <p class="tp-prices__kicker"><?php echo esc_html( get_theme_mod( 'mde_label_prices_kicker', __( 'Tour price', 'mde' ) ) ); ?></p>
    <h2 id="tour-prices-title"><?php echo wp_kses( $title, array( 'em' => array() ) ); ?></h2>
    <?php if ( $lead ) : ?>
        <p class="tp-prices__lead"><?php echo esc_html( $lead ); ?></p>
    <?php endif; ?>
    <?php if ( $rows ) : ?>
        <div class="tp-prices__card" role="region" tabindex="0" aria-labelledby="tour-prices-title">
            <table style="--tp-price-rows: <?php echo count( $rows ) + 1; ?>">
                <tr>
                    <th scope="row"><?php echo esc_html( get_theme_mod( 'mde_label_prices_participants', __( 'Participants', 'mde' ) ) ); ?></th>
                    <?php foreach ( $rows as $row ) : ?>
                        <th scope="col"<?php echo count( $rows ) > 1 && $row['price'] === $best ? ' class="is-best"' : ''; ?>>
                            <?php echo esc_html( $row['min'] === $row['max'] ? $row['min'] : $row['min'] . '–' . $row['max'] ); ?>
                        </th>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <th scope="row"><?php echo esc_html( get_theme_mod( 'mde_label_prices_per_person', __( 'Price / person', 'mde' ) ) ); ?></th>
                    <?php foreach ( $rows as $row ) : ?>
                        <td<?php echo count( $rows ) > 1 && $row['price'] === $best ? ' class="is-best"' : ''; ?>><?php echo esc_html( tpm9_money( $row['price'], $currency ) ); ?></td>
                    <?php endforeach; ?>
                </tr>
            </table>
        </div>
        <?php $note = get_theme_mod( 'mde_label_prices_note', __( 'We confirm the final price for your dates when you book.', 'mde' ) ); ?>
        <?php if ( $note ) : ?>
            <p class="tp-prices__note"><?php echo esc_html( $note ); ?></p>
        <?php endif; ?>
    <?php else : ?>
        <p><?php echo esc_html( get_theme_mod( 'mde_label_price_on_request', __( 'Price on request', 'mde' ) ) ); ?></p>
    <?php endif; ?>
</section>
