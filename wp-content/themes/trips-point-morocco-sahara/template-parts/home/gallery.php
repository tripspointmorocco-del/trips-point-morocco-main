<?php
/**
 * Homepage photo gallery configured in the Trips Point dashboard.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$tpm9_gallery = $args['images'] ?? tpm9_home_gallery_ids();
if ( ! $tpm9_gallery ) {
    return;
}
$tpm9_gallery_title = $args['title'] ?? tpm9_mod( 'mde_home_gallery_title' );
?>
<section class="tp-section tp-section--paper" id="photo-gallery" aria-labelledby="tp-home-gallery-title">
    <div class="tp-container">
        <header class="tp-section-head">
            <h2 class="tp-section-head__title" id="tp-home-gallery-title"><?php echo esc_html( $tpm9_gallery_title ?: __( 'Photo gallery', 'mde' ) ); ?></h2>
        </header>
        <ul class="tp-home-gallery">
            <?php foreach ( $tpm9_gallery as $tpm9_image_id ) : ?>
                <?php $tpm9_image = wp_get_attachment_image( $tpm9_image_id, 'medium_large', false, array( 'sizes' => '(min-width: 950px) 33vw, (min-width: 520px) 50vw, 100vw' ) ); ?>
                <?php if ( $tpm9_image ) : ?>
                    <li><?php echo $tpm9_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup from WordPress. ?></li>
                <?php endif; ?>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
