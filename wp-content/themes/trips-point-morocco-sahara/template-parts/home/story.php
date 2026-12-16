<?php
/**
 * Homepage section: Our story, as alternating editorial rows with painted brush-stroke photos.
 *
 * Row 1 is the main story (mde_story_*); rows 2 and up are the extra story blocks
 * (mde_story_more_N_*). Every row can have its own photo, alt text, brush shape and link.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Photo for a story row: the chosen image, else a tour photo, so the row is never blank.
 */
$tpm9_story_photo = static function ( $attachment_id, $fallback_offset, $alt, $title = '' ) {
    $attachment_id = absint( $attachment_id ) ?: tpm9_first_tour_image_id( $fallback_offset );
    if ( ! $attachment_id ) {
        return '';
    }
    $attr = array(
        'loading'  => 'lazy',
        'decoding' => 'async',
        'sizes'    => '(min-width: 1240px) 570px, (min-width: 768px) 46vw, 100vw',
    );
    if ( '' === $alt && '' === trim( (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) ) ) {
        $alt = $title; // A photo with no description of its own is described by its row title.
    }
    if ( '' !== $alt ) {
        $attr['alt'] = $alt;
    }
    return wp_get_attachment_image( $attachment_id, 'large', false, $attr );
};

$tpm9_data = tpm9_story_data();
$tpm9_rows = $tpm9_data['rows'];
foreach ( $tpm9_rows as $tpm9_k => $tpm9_r ) {
    $tpm9_rows[ $tpm9_k ]['media'] = $tpm9_story_photo( $tpm9_r['image'], 0, $tpm9_r['alt'], $tpm9_r['title'] );
}
if ( ! $tpm9_rows ) {
    return;
}

$tpm9_heading = $tpm9_data['heading'];
$tpm9_kicker  = $tpm9_data['kicker'];
$tpm9_start   = $tpm9_data['start'];
?>
<section class="tp-ourstory"<?php echo '' !== $tpm9_heading ? ' aria-labelledby="tp-story-title"' : ''; ?>>
    <div class="tp-ourstory__inner">
        <?php if ( '' !== $tpm9_heading || '' !== $tpm9_kicker ) : ?>
            <header class="tp-ourstory__head">
                <span class="tp-ourstory__rule" aria-hidden="true"></span>
                <?php if ( '' !== $tpm9_kicker ) : ?>
                    <p class="tp-ourstory__eyebrow"><?php echo esc_html( $tpm9_kicker ); ?></p>
                <?php endif; ?>
                <?php if ( '' !== $tpm9_heading ) : ?>
                    <h2 class="tp-ourstory__title" id="tp-story-title"><?php echo esc_html( $tpm9_heading ); ?></h2>
                <?php endif; ?>
            </header>
        <?php endif; ?>
        <div class="tp-ourstory__rows">
            <?php foreach ( $tpm9_rows as $tpm9_index => $tpm9_row ) :
                $tpm9_flip = 1 === ( $tpm9_index + $tpm9_start ) % 2;
                $tpm9_mask = min( 3, max( 1, $tpm9_row['mask'] ) );
                ?>
                <article class="tp-ourstory__row<?php echo $tpm9_flip ? ' tp-ourstory__row--flip' : ''; ?><?php echo $tpm9_row['media'] ? '' : ' tp-ourstory__row--no-media'; ?>" data-reveal-group>
                    <?php if ( $tpm9_row['media'] ) : ?>
                        <figure class="tp-ourstory__media" style="--tp-brush:url('<?php echo esc_url( get_theme_file_uri( 'assets/images/masks/story-brush-0' . $tpm9_mask . '.svg' ) ); ?>')">
                            <?php echo $tpm9_row['media']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </figure>
                    <?php endif; ?>
                    <div class="tp-ourstory__body">
                        <?php if ( '' !== $tpm9_row['title'] ) : ?>
                            <h3 class="tp-ourstory__row-title"><?php echo esc_html( $tpm9_row['title'] ); ?></h3>
                        <?php endif; ?>
                        <?php foreach ( $tpm9_row['paras'] as $tpm9_para ) : ?>
                            <p class="tp-ourstory__text"><?php echo esc_html( trim( $tpm9_para ) ); ?></p>
                        <?php endforeach; ?>
                        <?php if ( $tpm9_row['stats'] ) : ?>
                            <dl class="tp-story__stats">
                                <?php foreach ( $tpm9_row['stats'] as $tpm9_stat ) : ?>
                                    <div><dt><?php echo esc_html( $tpm9_stat[1] ); ?></dt><dd><?php echo esc_html( $tpm9_stat[0] ); ?></dd></div>
                                <?php endforeach; ?>
                            </dl>
                        <?php endif; ?>
                        <?php if ( '' !== $tpm9_row['link_label'] ) : ?>
                            <a class="tp-ourstory__link" href="<?php echo esc_url( $tpm9_row['link_url'] ); ?>"><?php echo esc_html( $tpm9_row['link_label'] ); ?> &rarr;</a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
