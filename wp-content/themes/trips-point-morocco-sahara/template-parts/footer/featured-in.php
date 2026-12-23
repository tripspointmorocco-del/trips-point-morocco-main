<?php
/**
 * "We are featured in" strip above the footer. Platforms are edited in Customize →
 * Footer: featured-in logos; clear a platform's name and logo to remove it.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$tpm9_items    = array();
$tpm9_defaults = tpm9_featured_defaults();
for ( $tpm9_i = 1; $tpm9_i <= 6; $tpm9_i++ ) {
    $tpm9_name = trim( (string) get_theme_mod( 'mde_featured_' . $tpm9_i . '_name', $tpm9_defaults[ $tpm9_i ] ?? '' ) );
    $tpm9_logo = absint( get_theme_mod( 'mde_featured_' . $tpm9_i . '_logo', 0 ) );
    if ( '' === $tpm9_name && ! $tpm9_logo ) {
        continue;
    }
    $tpm9_image = $tpm9_logo ? wp_get_attachment_image( $tpm9_logo, 'medium', false, array( 'alt' => $tpm9_name, 'loading' => 'lazy' ) ) : '';
    $tpm9_bundled = '' === $tpm9_image ? tpm9_featured_logo( $tpm9_name ) : null;
    if ( $tpm9_bundled ) {
        $tpm9_image = sprintf(
            '<img src="%s" alt="%s" width="%d" height="%d" loading="lazy">',
            esc_url( TPM9_THEME_URI . '/assets/img/featured/' . $tpm9_bundled[0] ),
            esc_attr( $tpm9_name ),
            $tpm9_bundled[1],
            $tpm9_bundled[2]
        );
    }
    if ( '' === $tpm9_image && '' === $tpm9_name ) {
        continue;
    }
    $tpm9_items[] = array(
        'name'  => $tpm9_name,
        'image' => $tpm9_image,
        'url'   => (string) get_theme_mod( 'mde_featured_' . $tpm9_i . '_url', '' ),
    );
}
if ( ! $tpm9_items ) {
    return;
}
$tpm9_first  = get_theme_mod( 'mde_featured_title', __( 'We Are', 'mde' ) );
$tpm9_second = get_theme_mod( 'mde_featured_title_accent', __( 'Featured In', 'mde' ) );
?>
<section class="tp-featured" aria-labelledby="tp-featured-title">
    <div class="tp-container tp-featured__inner">
        <h2 class="tp-featured__title" id="tp-featured-title">
            <?php echo esc_html( $tpm9_first ); ?> <span><?php echo esc_html( $tpm9_second ); ?></span>
        </h2>
        <ul class="tp-featured__list">
            <?php foreach ( $tpm9_items as $tpm9_item ) : ?>
                <li>
                    <?php $tpm9_url = esc_url( $tpm9_item['url'], array( 'http', 'https' ) ); ?>
                    <?php if ( $tpm9_url ) : ?><a href="<?php echo $tpm9_url; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>" target="_blank" rel="noopener"><?php else : ?><span><?php endif; ?>
                    <?php
                    if ( $tpm9_item['image'] ) {
                        echo $tpm9_item['image']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress image markup.
                    } else {
                        echo '<b>' . esc_html( $tpm9_item['name'] ) . '</b>';
                    }
                    ?>
                    <?php echo $tpm9_url ? '</a>' : '</span>'; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
