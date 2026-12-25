<?php
/**
 * Full-screen view for template-parts/gallery.php. Kept apart so the gallery's next sibling
 * stays the facts or tabs, which tour.css relies on.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$gallery = $args['ids'];
?>
            <?php if ( $gallery ) : ?>
                <dialog class="tpm92-lightbox" data-gallery-modal aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_photo_gallery', __( 'Photo gallery', 'mde' ) ) ); ?>">
                    <button type="button" class="tp-icon-btn tp-icon-btn--glass tpm92-lightbox-close" data-gallery-close aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_close_gallery', __( 'Close gallery', 'mde' ) ) ); ?>"><?php echo tpm9_icon( 'close', 22 ); // phpcs:ignore ?></button>
                    <div class="tpm92-lightbox-inner">
                        <?php foreach ( $gallery as $gid ) : ?>
                            <?php echo wp_get_attachment_image( $gid, 'large', false, array( 'loading' => 'lazy', 'decoding' => 'async' ) ); ?>
                        <?php endforeach; ?>
                    </div>
                </dialog>
            <?php endif; ?>
