<?php
/**
 * Shop and account pages when WooCommerce is inactive.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$tpm9_copy_key = 'mde_commerce_' . $args['page'];
?>
<section class="wp-block-group is-style-article-callout">
    <h2><?php echo esc_html( tpm9_mod( $tpm9_copy_key . '_title' ) ); ?></h2>
    <p><?php echo esc_html( tpm9_mod( $tpm9_copy_key . '_text' ) ); ?></p>
</section>
<div class="wp-block-buttons">
    <div class="wp-block-button">
        <a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( tpm9_destination( 'shop_tours', tpm9_tours_archive_url() ) ); ?>"><?php echo esc_html( tpm9_mod( 'mde_commerce_browse_label' ) ); ?></a>
    </div>
    <div class="wp-block-button">
        <a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( tpm9_destination( 'shop_contact', tpm9_page_url( 'contact' ) ) ); ?>"><?php echo esc_html( tpm9_mod( 'mde_commerce_contact_label' ) ); ?></a>
    </div>
</div>
