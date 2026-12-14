<?php
/**
 * Destinations from native tour terms.
 *
 * @package TripsPoint
 */

defined( 'ABSPATH' ) || exit;

$tpm_native_terms = get_terms( array( 'taxonomy' => 'mde_destination', 'hide_empty' => true, 'number' => 6 ) );
if ( is_wp_error( $tpm_native_terms ) || ! $tpm_native_terms ) {
    return;
}
?>
<section class="tp-section tp-section--paper" aria-labelledby="tp-destination-heading">
    <div class="tp-container">
        <?php tpm9_section_head( array(
            'title' => get_theme_mod( 'tpm_destination_title', __( 'Explore Morocco by destination', 'trips-point-morocco-native' ) ),
            'intro' => get_theme_mod( 'tpm_destination_intro', '' ),
            'id'    => 'tp-destination-heading',
        ) ); ?>
        <div class="tp-grid tp-grid--cards">
            <?php foreach ( $tpm_native_terms as $tpm_native_term ) : ?>
                <?php
                $tpm_native_link = get_term_link( $tpm_native_term );
                if ( is_wp_error( $tpm_native_link ) ) {
                    continue;
                }
                $tpm_native_photo = absint( get_term_meta( $tpm_native_term->term_id, 'tpm_destination_image', true ) );
                ?>
                <article class="tp-tour-card">
                    <?php if ( $tpm_native_photo ) : ?>
                        <div class="tp-tour-card__media"><?php echo wp_get_attachment_image( $tpm_native_photo, 'mde-card', false, array( 'loading' => 'lazy' ) ); ?></div>
                    <?php endif; ?>
                    <div class="tp-tour-card__body">
                        <h3 class="tp-tour-card__title"><a class="tp-stretched-link" href="<?php echo esc_url( $tpm_native_link ); ?>"><?php echo esc_html( $tpm_native_term->name ); ?></a></h3>
                        <?php if ( $tpm_native_term->description ) : ?><p><?php echo esc_html( wp_trim_words( $tpm_native_term->description, 22 ) ); ?></p><?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
