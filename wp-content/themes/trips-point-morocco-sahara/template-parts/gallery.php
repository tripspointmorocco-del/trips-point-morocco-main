<?php
/**
 * Photo gallery with thumbnails and lightbox (tour and accommodation pages).
 * assets/js/tour.js drives it.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$gallery = $args['ids'];
$alt     = $args['alt'];
$label   = $args['label'];
if ( ! $gallery ) {
    return;
}
?>
            <?php if ( $gallery ) :
                $gallery_sizes = '(max-width: 719px) calc(100vw - 2rem), ';
                if ( count( $gallery ) > 1 ) {
                    $gallery_sizes .= '(min-width: 1000px) calc(min(80vw, 1240px) - 11.75rem), ';
                }
                $gallery_sizes .= 'min(80vw, 1240px)';
                ?>
                <section class="tpm92-gallery<?php echo 1 === count( $gallery ) ? ' is-single' : ''; ?>" aria-label="<?php echo esc_attr( $label ); ?>">
                    <div class="tpm92-gallery-stage">
                        <button type="button" class="tpm92-gallery-main" data-gallery-main aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_open_photo_gallery', __( 'Open photo gallery', 'mde' ) ) ); ?>">
                            <?php echo wp_get_attachment_image( $gallery[0], 'mde-hero', false, array( 'loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async', 'alt' => $alt, 'class' => 'tpm92-hero-img', 'sizes' => $gallery_sizes ) ); ?>
                        </button>
                        <div class="tpm92-actions">
                            <button type="button" class="tp-chip-btn" data-tpm92-share><?php echo tpm9_icon( 'share', 18 ); // phpcs:ignore ?><span data-share-label aria-live="polite"><?php echo esc_html( get_theme_mod( 'mde_label_share', __( 'Share', 'mde' ) ) ); ?></span></button>
                        </div>
                        <button type="button" class="tpm92-gallery-counter" data-gallery-open aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_open_photo_gallery', __( 'Open photo gallery', 'mde' ) ) ); ?>">
                            <?php echo tpm9_icon( 'image', 16 ); // phpcs:ignore ?>
                            <span aria-live="polite"><span data-gallery-current><?php echo esc_html( number_format_i18n( 1 ) ); ?></span>/<?php echo esc_html( number_format_i18n( count( $gallery ) ) ); ?></span>
                        </button>
                        <?php if ( count( $gallery ) > 1 ) : ?>
                            <button type="button" class="tp-icon-btn tp-icon-btn--glass tpm92-gallery-nav tpm92-gallery-prev" data-gallery-step="-1" aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_previous_photo', __( 'Previous photo', 'mde' ) ) ); ?>"><?php echo tpm9_icon( 'previous', 20 ); // phpcs:ignore ?></button>
                            <button type="button" class="tp-icon-btn tp-icon-btn--glass tpm92-gallery-nav tpm92-gallery-next" data-gallery-step="1" aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_next_photo', __( 'Next photo', 'mde' ) ) ); ?>"><?php echo tpm9_icon( 'next', 20 ); // phpcs:ignore ?></button>
                            <?php foreach ( array_slice( $gallery, 1 ) as $gid ) : ?>
                                <template data-gallery-slide><?php echo wp_get_attachment_image( $gid, 'mde-hero', false, array( 'decoding' => 'async', 'class' => 'tpm92-hero-img', 'sizes' => $gallery_sizes ) ); ?></template>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <?php if ( count( $gallery ) > 1 ) : ?>
                        <div class="tpm92-gallery-side">
                            <?php foreach ( $gallery as $idx => $gid ) : ?>
                                <button type="button" class="tpm92-gallery-thumb" data-gallery-index="<?php echo esc_attr( (string) $idx ); ?>" aria-pressed="<?php echo 0 === $idx ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr( sprintf( tpm9_format_mod( 'mde_ui_show_photo', __( 'Show photo %d', 'mde' ) ), $idx + 1 ) ); ?>">
                                    <?php echo wp_get_attachment_image( $gid, 'mde-card', false, array( 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '', 'sizes' => '160px' ) ); ?>
                                </button>
                            <?php endforeach; ?>
                            <button class="tpm92-gallery-all" type="button" data-gallery-open>
                                <?php
                                echo esc_html( strtr( tpm9_mod( 'mde_tour_gallery_view_all' ), array( '{count}' => count( $gallery ) ) ) );
                                ?>
                            </button>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

