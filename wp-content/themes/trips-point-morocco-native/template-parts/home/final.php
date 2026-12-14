<?php
/**
 * Homepage section: closing call to action.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

?>
<section class="tp-final" aria-labelledby="tp-final-title">
    <div class="tp-container tp-final__inner">
        <h2 class="tp-final__title" id="tp-final-title"><?php echo esc_html( tpm9_mod( 'mde_final_title' ) ); ?></h2>
        <p class="tp-final__text"><?php echo esc_html( tpm9_mod( 'mde_final_text' ) ); ?></p>
        <div class="tp-final__actions">
            <?php echo tpm9_button( get_theme_mod( 'mde_final_label', __( 'Browse all tours', 'trips-point-morocco-native' ) ), get_theme_mod( 'mde_final_url' ) ?: tpm9_tours_archive_url(), 'primary', array( 'size' => 'lg' ) ); // phpcs:ignore ?>
            <?php echo tpm9_button( get_theme_mod( 'mde_final_secondary_label', __( 'Talk to a local expert', 'trips-point-morocco-native' ) ), get_theme_mod( 'mde_final_secondary_url' ) ?: tpm9_whatsapp_url(), 'light', array( 'size' => 'lg', 'external' => true ) ); // phpcs:ignore ?>
        </div>
    </div>
    <svg class="tp-final__dunes" viewBox="0 0 1440 220" preserveAspectRatio="none" aria-hidden="true"><path d="M0 160c180-70 330-92 520-48s300 40 470-20 300-58 450 0v128H0z"/><path d="M0 196c240-40 420-44 640-10s420 18 800-24v58H0z"/></svg>
</section>
