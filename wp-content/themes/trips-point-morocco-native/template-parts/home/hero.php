<?php
/**
 * Homepage hero: photo slider, headline and the tour finder.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$tpm9_ids = array();
for ( $tpm9_i = 1; $tpm9_i <= 4; $tpm9_i++ ) {
    $tpm9_ids[] = absint( get_theme_mod( 'mde_hero_slide_' . $tpm9_i . '_image' ) );
}
array_unshift( $tpm9_ids, absint( get_theme_mod( 'mde_hero_image' ) ) );
$tpm9_ids = array_values( array_unique( array_filter( $tpm9_ids, 'wp_attachment_is_image' ) ) );
if ( ! $tpm9_ids && tpm9_first_tour_image_id( 0 ) ) {
    $tpm9_ids = array( tpm9_first_tour_image_id( 0 ) );
}

$tpm9_archive  = tpm9_tours_archive_url();
$tpm9_rating   = tpm9_site_rating();
$tpm9_interval = max( 3500, min( 12000, absint( get_theme_mod( 'mde_hero_interval', 6500 ) ) ) );
$tpm9_cta2_url = get_theme_mod( 'mde_hero_cta2_url' ) ?: tpm9_page_url( 'plan-your-trip' );

// Finder fields are rendered into a buffer so the form only appears when it has something to filter.
ob_start();
$tpm9_fields  = (int) tpm9_taxonomy_select( array(
    'name'     => 'destination',
    'taxonomy' => 'mde_destination',
    'label'    => get_theme_mod( 'mde_label_finder_destination', __( 'Where to?', 'trips-point-morocco-native' ) ),
    'all'      => get_theme_mod( 'mde_label_all_destinations', __( 'All destinations', 'trips-point-morocco-native' ) ),
) );
$tpm9_fields += (int) tpm9_taxonomy_select( array(
    'name'     => 'type',
    'taxonomy' => 'mde_tour_type',
    'label'    => get_theme_mod( 'mde_label_finder_type', __( 'Kind of trip', 'trips-point-morocco-native' ) ),
    'all'      => get_theme_mod( 'mde_label_all_tour_types', __( 'All tour types', 'trips-point-morocco-native' ) ),
) );
$tpm9_finder = ob_get_clean();
?>
<section class="tp-hero" data-hero-slider data-autoplay="<?php echo get_theme_mod( 'mde_hero_autoplay', true ) ? '1' : '0'; ?>" data-interval="<?php echo esc_attr( (string) $tpm9_interval ); ?>" aria-labelledby="tp-hero-title">
    <div class="tp-hero__slides" <?php echo count( $tpm9_ids ) > 1 ? 'aria-roledescription="' . esc_attr( get_theme_mod( 'mde_ui_carousel', __( 'carousel', 'trips-point-morocco-native' ) ) ) . '" role="group" aria-label="' . esc_attr( get_theme_mod( 'mde_ui_featured_photos', __( 'Featured photos', 'trips-point-morocco-native' ) ) ) . '"' : ''; ?>>
        <?php if ( $tpm9_ids ) : ?>
            <?php foreach ( $tpm9_ids as $tpm9_index => $tpm9_id ) : ?>
                <div class="tp-hero__slide<?php echo 0 === $tpm9_index ? ' is-active' : ''; ?>" data-hero-slide<?php echo 0 === $tpm9_index ? '' : ' aria-hidden="true"'; ?>>
                    <?php
                    echo wp_get_attachment_image( $tpm9_id, 'mde-hero', false, array(
                        'class'         => 'tp-hero__img',
                        'loading'       => 0 === $tpm9_index ? 'eager' : 'lazy',
                        'fetchpriority' => 0 === $tpm9_index ? 'high' : 'low',
                        'decoding'      => 'async',
                        'sizes'         => '100vw',
                    ) );
                    ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="tp-container tp-hero__content">
        <?php if ( $tpm9_rating['count'] ) : ?>
            <p class="tp-hero__rating">
                <?php echo tpm9_rating_html( (float) $tpm9_rating['average'], (int) $tpm9_rating['count'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </p>
        <?php endif; ?>
        <?php if ( '' !== trim( tpm9_mod( 'mde_hero_eyebrow' ) ) ) : ?>
            <p class="tp-hero__kicker"><?php echo esc_html( tpm9_mod( 'mde_hero_eyebrow' ) ); ?></p>
        <?php endif; ?>
        <h1 class="tp-hero__title" id="tp-hero-title">
            <span><?php echo esc_html( tpm9_mod( 'mde_hero_title' ) ); ?></span>
            <?php if ( '' !== trim( tpm9_mod( 'mde_hero_accent' ) ) ) : ?>
                <span><?php echo esc_html( tpm9_mod( 'mde_hero_accent' ) ); ?></span>
            <?php endif; ?>
        </h1>
        <p class="tp-hero__lead"><?php echo esc_html( tpm9_mod( 'mde_hero_subtitle' ) ); ?></p>

        <?php if ( $tpm9_fields && get_theme_mod( 'mde_hero_finder', false ) ) : ?>
            <form class="tp-finder" action="<?php echo esc_url( $tpm9_archive ); ?>" method="get" role="search" aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_find_tour', __( 'Find a tour', 'trips-point-morocco-native' ) ) ); ?>">
                <?php if ( ! get_option( 'permalink_structure' ) ) : ?>
                    <input type="hidden" name="post_type" value="tour">
                <?php endif; ?>
                <?php echo $tpm9_finder; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in tpm9_taxonomy_select(). ?>
                <button class="tp-btn tp-btn--primary tp-finder__submit" type="submit"><?php echo tpm9_icon( 'search', 20 ); // phpcs:ignore ?><span><?php echo esc_html( get_theme_mod( 'mde_label_find_tours', __( 'Find tours', 'trips-point-morocco-native' ) ) ); ?></span></button>
            </form>
            <p class="tp-hero__alt">
                <a href="<?php echo esc_url( $tpm9_cta2_url ); ?>"><?php echo esc_html( tpm9_mod( 'mde_hero_cta2' ) ); ?></a>
            </p>
        <?php else : ?>
            <div class="tp-hero__actions">
                <?php echo tpm9_button( tpm9_mod( 'mde_hero_cta' ), get_theme_mod( 'mde_hero_cta_url' ) ?: $tpm9_archive, 'primary', array( 'size' => 'lg' ) ); // phpcs:ignore ?>
                <?php echo tpm9_button( tpm9_mod( 'mde_hero_cta2' ), $tpm9_cta2_url, 'light', array( 'size' => 'lg' ) ); // phpcs:ignore ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if ( get_theme_mod( 'mde_show_tours', true ) && '' !== trim( tpm9_mod( 'mde_scroll_label', __( 'Scroll', 'trips-point-morocco-native' ) ) ) ) : ?>
        <a class="tp-hero__scroll" href="#tours">
            <span><?php echo esc_html( tpm9_mod( 'mde_scroll_label', __( 'Scroll', 'trips-point-morocco-native' ) ) ); ?></span>
            <span class="tp-hero__scroll-arrow" aria-hidden="true"></span>
        </a>
    <?php endif; ?>

    <?php if ( count( $tpm9_ids ) > 1 ) : ?>
        <div class="tp-hero__controls" data-hero-controls hidden>
            <button type="button" class="tp-icon-btn tp-icon-btn--glass" data-hero-prev aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_previous_slide', __( 'Previous slide', 'trips-point-morocco-native' ) ) ); ?>"><?php echo tpm9_icon( 'previous', 20 ); // phpcs:ignore ?></button>
            <button type="button" class="tp-icon-btn tp-icon-btn--glass" data-hero-play aria-pressed="false" aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_pause_slideshow', __( 'Pause slideshow', 'trips-point-morocco-native' ) ) ); ?>"><span class="tp-hero__pause" aria-hidden="true"></span></button>
            <button type="button" class="tp-icon-btn tp-icon-btn--glass" data-hero-next aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_next_slide', __( 'Next slide', 'trips-point-morocco-native' ) ) ); ?>"><?php echo tpm9_icon( 'next', 20 ); // phpcs:ignore ?></button>
            <span class="screen-reader-text" data-hero-status aria-live="polite"></span>
        </div>
    <?php endif; ?>
</section>
