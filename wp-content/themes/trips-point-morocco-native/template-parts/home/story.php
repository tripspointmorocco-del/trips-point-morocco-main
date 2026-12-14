<?php
/**
 * Homepage section: company story with photo and optional figures.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$tpm9_image = absint( get_theme_mod( 'mde_story_image' ) ) ?: tpm9_first_tour_image_id( 1 );
$tpm9_media = $tpm9_image ? wp_get_attachment_image( $tpm9_image, 'large', false, array( 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(min-width: 900px) 50vw, 100vw' ) ) : '';
$tpm9_count = post_type_exists( 'tour' ) ? (int) wp_count_posts( 'tour' )->publish : 0;
$tpm9_stats = array();
for ( $tpm9_i = 1; $tpm9_i <= 4; $tpm9_i++ ) {
    $tpm9_value = trim( (string) get_theme_mod( 'mde_story_stat_' . $tpm9_i . '_value', '' ) );
    if ( 1 === $tpm9_i && ( '' === $tpm9_value || '—' === $tpm9_value ) && $tpm9_count > 1 ) {
        $tpm9_value = number_format_i18n( $tpm9_count );
    }
    if ( '' === $tpm9_value || '—' === $tpm9_value ) {
        continue;
    }
    $tpm9_stats[] = array( $tpm9_value, get_theme_mod( 'mde_story_stat_' . $tpm9_i . '_label', array( __( 'Tour itineraries', 'trips-point-morocco-native' ), __( 'Years of experience', 'trips-point-morocco-native' ), __( 'Destinations', 'trips-point-morocco-native' ), __( 'Starting price', 'trips-point-morocco-native' ) )[ $tpm9_i - 1 ] ) );
}
?>
<section class="tp-story<?php echo $tpm9_media ? '' : ' tp-story--no-media'; ?>" aria-labelledby="tp-story-title">
    <?php if ( $tpm9_media ) : ?>
        <div class="tp-story__media">
            <?php echo $tpm9_media; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </div>
    <?php endif; ?>
    <div class="tp-story__body">
        <?php if ( tpm9_mod( 'mde_story_kicker' ) ) : ?>
            <p class="tp-kicker"><?php echo esc_html( tpm9_mod( 'mde_story_kicker' ) ); ?></p>
        <?php endif; ?>
        <h2 class="tp-story__title" id="tp-story-title"><?php echo esc_html( tpm9_mod( 'mde_story_title' ) ); ?></h2>
        <p class="tp-story__text"><?php echo esc_html( tpm9_mod( 'mde_story_text' ) ); ?></p>
        <?php if ( $tpm9_stats ) : ?>
            <dl class="tp-story__stats">
                <?php foreach ( $tpm9_stats as $tpm9_stat ) : ?>
                    <div><dt><?php echo esc_html( $tpm9_stat[1] ); ?></dt><dd><?php echo esc_html( $tpm9_stat[0] ); ?></dd></div>
                <?php endforeach; ?>
            </dl>
        <?php endif; ?>
        <?php
        $tpm9_story_url = get_theme_mod( 'mde_story_link_url' ) ?: tpm9_page_url( get_page_by_path( 'about-us' ) ? 'about-us' : 'about' );
        // No "Read our story" button on the page it points to (the section is reused on About Us).
        if ( ! is_singular() || untrailingslashit( $tpm9_story_url ) !== untrailingslashit( (string) get_permalink() ) ) {
            echo tpm9_button( get_theme_mod( 'mde_story_link_label', __( 'Read our story', 'trips-point-morocco-native' ) ), $tpm9_story_url, 'outline' ); // phpcs:ignore
        }
        ?>
    </div>
</section>
