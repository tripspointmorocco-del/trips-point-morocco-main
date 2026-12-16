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
$tpm9_count = tpm9_tour_count();
$tpm9_stats = array();
for ( $tpm9_i = 1; $tpm9_i <= 4; $tpm9_i++ ) {
    $tpm9_value = trim( (string) get_theme_mod( 'mde_story_stat_' . $tpm9_i . '_value', '' ) );
    if ( 1 === $tpm9_i && ( '' === $tpm9_value || '—' === $tpm9_value ) && $tpm9_count > 1 ) {
        $tpm9_value = number_format_i18n( $tpm9_count );
    }
    if ( '' === $tpm9_value || '—' === $tpm9_value ) {
        continue;
    }
    $tpm9_stats[] = array( $tpm9_value, get_theme_mod( 'mde_story_stat_' . $tpm9_i . '_label', array( __( 'Tour itineraries', 'mde' ), __( 'Years of experience', 'mde' ), __( 'Destinations', 'mde' ), __( 'Starting price', 'mde' ) )[ $tpm9_i - 1 ] ) );
}
$tpm9_title = trim( (string) tpm9_mod( 'mde_story_title' ) );
$tpm9_text  = trim( (string) tpm9_mod( 'mde_story_text' ) );
$tpm9_show_main = ! ( '' === $tpm9_title && '' === $tpm9_text && ! $tpm9_stats );

// Extra story blocks (Customizer → Home sections): image, title and text, all optional per block.
$tpm9_more = array();
for ( $tpm9_i = 1; $tpm9_i <= tpm9_story_more_max(); $tpm9_i++ ) {
    $tpm9_more_title = trim( (string) get_theme_mod( 'mde_story_more_' . $tpm9_i . '_title', '' ) );
    $tpm9_more_text  = trim( (string) get_theme_mod( 'mde_story_more_' . $tpm9_i . '_text', '' ) );
    $tpm9_more_image = absint( get_theme_mod( 'mde_story_more_' . $tpm9_i . '_image' ) );
    if ( '' === $tpm9_more_title && '' === $tpm9_more_text ) {
        continue; // An image on its own says nothing; fill in a title or text to show the block.
    }
    $tpm9_more[] = array(
        'id'    => $tpm9_i,
        'title' => $tpm9_more_title,
        'paras' => preg_split( '/\R{2,}/', $tpm9_more_text, -1, PREG_SPLIT_NO_EMPTY ),
        'media' => $tpm9_more_image ? wp_get_attachment_image( $tpm9_more_image, 'large', false, array( 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(min-width: 900px) 50vw, 100vw' ) ) : '',
    );
}
if ( ! $tpm9_show_main && ! $tpm9_more ) {
    return;
}
?>
<?php if ( $tpm9_show_main ) : ?>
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
        <h2 class="tp-story__title" id="tp-story-title"><?php echo esc_html( $tpm9_title ); ?></h2>
        <?php if ( '' !== $tpm9_text ) : ?>
            <p class="tp-story__text"><?php echo esc_html( $tpm9_text ); ?></p>
        <?php endif; ?>
        <?php if ( $tpm9_stats ) : ?>
            <dl class="tp-story__stats">
                <?php foreach ( $tpm9_stats as $tpm9_stat ) : ?>
                    <div><dt><?php echo esc_html( $tpm9_stat[1] ); ?></dt><dd><?php echo esc_html( $tpm9_stat[0] ); ?></dd></div>
                <?php endforeach; ?>
            </dl>
        <?php endif; ?>
        <?php echo tpm9_button( get_theme_mod( 'mde_story_link_label', __( 'Read our story', 'mde' ) ), get_theme_mod( 'mde_story_link_url' ) ?: tpm9_page_url( 'about' ), 'outline' ); // phpcs:ignore ?>
    </div>
</section>
<?php endif; ?>
<?php foreach ( $tpm9_more as $tpm9_index => $tpm9_block ) : ?>
    <section class="tp-story tp-story--more<?php echo $tpm9_block['media'] ? '' : ' tp-story--no-media'; ?><?php echo 1 === $tpm9_index % 2 ? ' tp-story--flip' : ''; ?>"<?php if ( '' !== $tpm9_block['title'] ) : ?> aria-labelledby="tp-story-more-<?php echo esc_attr( (string) $tpm9_block['id'] ); ?>"<?php endif; ?>>
        <?php if ( $tpm9_block['media'] ) : ?>
            <div class="tp-story__media">
                <?php echo $tpm9_block['media']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </div>
        <?php endif; ?>
        <div class="tp-story__body">
            <?php if ( '' !== $tpm9_block['title'] ) : ?>
                <h3 class="tp-story__title" id="tp-story-more-<?php echo esc_attr( (string) $tpm9_block['id'] ); ?>"><?php echo esc_html( $tpm9_block['title'] ); ?></h3>
            <?php endif; ?>
            <?php foreach ( $tpm9_block['paras'] as $tpm9_para ) : ?>
                <p class="tp-story__text"><?php echo esc_html( trim( $tpm9_para ) ); ?></p>
            <?php endforeach; ?>
        </div>
    </section>
<?php endforeach; ?>
