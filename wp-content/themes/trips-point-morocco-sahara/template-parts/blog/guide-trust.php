<?php
/**
 * Display the operator's public trust details when supplied.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$tpm9_license     = trim( (string) tpm9_opt( 'license' ) );
$tpm9_google      = esc_url( (string) tpm9_opt( 'google_reviews_url' ), array( 'https' ) );
$tpm9_tripadvisor = esc_url( (string) tpm9_opt( 'tripadvisor' ), array( 'https' ) );
$tpm9_rating      = trim( (string) tpm9_opt( 'guide_rating' ) );
$tpm9_since       = absint( tpm9_opt( 'operating_since' ) );
if ( ! $tpm9_since || $tpm9_since > (int) wp_date( 'Y' ) ) {
    $tpm9_since = 0;
}
if ( ! $tpm9_license && ! $tpm9_google && ! $tpm9_tripadvisor && ! $tpm9_since ) {
    return;
}
?>
<ul class="tp-article__trust" aria-label="<?php echo esc_attr( tpm9_mod( 'mde_guide_operator_label' ) ); ?>">
    <?php if ( $tpm9_license ) : ?>
        <li><?php echo tpm9_icon( 'shield', 16 ); ?><?php echo esc_html( $tpm9_license ); ?></li>
    <?php endif; ?>
    <?php if ( $tpm9_since ) : ?>
        <li><?php echo esc_html( strtr( tpm9_mod( 'mde_guide_operating_since' ), array( '{year}' => $tpm9_since ) ) ); ?></li>
    <?php endif; ?>
    <?php if ( $tpm9_rating && ( $tpm9_google || $tpm9_tripadvisor ) ) : ?>
        <li><?php echo esc_html( $tpm9_rating ); ?></li>
    <?php endif; ?>
    <?php if ( $tpm9_google ) : ?><li><a href="<?php echo esc_url( $tpm9_google ); ?>"><?php echo esc_html( tpm9_mod( 'mde_guide_google_reviews' ) ); ?></a></li><?php endif; ?>
    <?php if ( $tpm9_tripadvisor ) : ?><li><a href="<?php echo esc_url( $tpm9_tripadvisor ); ?>"><?php echo esc_html( tpm9_mod( 'mde_guide_tripadvisor_reviews' ) ); ?></a></li><?php endif; ?>
</ul>
