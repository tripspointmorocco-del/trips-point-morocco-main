<?php
/**
 * Homepage section: trust bar (four short promises under the hero).
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$tpm9_rating = tpm9_site_rating();
$tpm9_items  = array(
    array( 'shield', tpm9_opt( 'license' ) ?: __( 'Morocco-based team', 'trips-point-morocco-native' ), __( 'Planned and supported locally', 'trips-point-morocco-native' ) ),
    array( 'star', $tpm9_rating['count'] ? sprintf( /* translators: %s: average rating */ __( '%s out of 5', 'trips-point-morocco-native' ), number_format_i18n( (float) $tpm9_rating['average'], 1 ) ) : __( 'Small groups', 'trips-point-morocco-native' ), $tpm9_rating['count'] ? sprintf( /* translators: %s: review count */ _n( 'From %s traveller review', 'From %s traveller reviews', (int) $tpm9_rating['count'], 'trips-point-morocco-native' ), number_format_i18n( (int) $tpm9_rating['count'] ) ) : __( 'Private trips on request', 'trips-point-morocco-native' ) ),
    array( 'money', __( 'Clear prices', 'trips-point-morocco-native' ), __( 'Per person, with inclusions listed', 'trips-point-morocco-native' ) ),
    array( 'whatsapp', __( 'Quick answers', 'trips-point-morocco-native' ), __( 'On WhatsApp and email', 'trips-point-morocco-native' ) ),
);
?>
<section class="tp-trust" aria-labelledby="tp-trust-title">
    <h2 class="screen-reader-text" id="tp-trust-title"><?php echo esc_html( get_theme_mod( 'mde_trust_heading', __( 'Why travel with us', 'trips-point-morocco-native' ) ) ); ?></h2>
    <ul class="tp-container tp-trust__list">
        <?php foreach ( $tpm9_items as $tpm9_i => $tpm9_item ) : ?>
            <?php
            $tpm9_n     = $tpm9_i + 1;
            $tpm9_title = trim( (string) get_theme_mod( 'mde_trust_' . $tpm9_n . '_title', '' ) ) ?: $tpm9_item[1];
            $tpm9_text  = trim( (string) get_theme_mod( 'mde_trust_' . $tpm9_n . '_text', '' ) ) ?: $tpm9_item[2];
            ?>
            <li class="tp-trust__item">
                <span class="tp-trust__icon"><?php echo tpm9_icon( $tpm9_item[0], 24 ); // phpcs:ignore ?></span>
                <span><strong><?php echo esc_html( $tpm9_title ); ?></strong><?php echo esc_html( $tpm9_text ); ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
