<?php
/**
 * Homepage section: trust bar (four short promises under the hero).
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$tpm9_data  = tpm9_trust_data();
$tpm9_items = $tpm9_data['items'];
?>
<section data-tpm9-part="trust" class="tp-trust" aria-labelledby="tp-trust-title">
    <h2 class="screen-reader-text" id="tp-trust-title"><?php echo esc_html( $tpm9_data['heading'] ); ?></h2>
    <ul class="tp-container tp-trust__list">
        <?php foreach ( $tpm9_items as $tpm9_i => $tpm9_item ) : ?>
            <li class="tp-trust__item">
                <span class="tp-trust__icon"><?php echo tpm9_icon( $tpm9_item[0], 24 ); // phpcs:ignore ?></span>
                <span><strong><?php echo esc_html( $tpm9_item[1] ); ?></strong><?php echo esc_html( $tpm9_item[2] ); ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
