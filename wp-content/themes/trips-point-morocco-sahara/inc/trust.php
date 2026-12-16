<?php
/**
 * Trust bar: one source of truth for the four promises under the hero.
 *
 * The template part prints them from these settings. "Convert to editable blocks" turns the
 * same items into ordinary blocks (icon, bold title, short line) so they can be typed in the page.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * @return array{heading:string,items:array<int,array{0:string,1:string,2:string}>} Items are icon, title, text.
 */
function tpm9_trust_data() {
    $rating   = tpm9_site_rating();
    $defaults = array(
        array( 'shield', tpm9_opt( 'license' ) ?: __( 'Morocco-based team', 'mde' ), __( 'Planned and supported locally', 'mde' ) ),
        array( 'star', $rating['count'] ? sprintf( /* translators: %s: average rating */ __( '%s out of 5', 'mde' ), number_format_i18n( (float) $rating['average'], 1 ) ) : __( 'Small groups', 'mde' ), $rating['count'] ? sprintf( /* translators: %s: review count */ _n( 'From %s traveller review', 'From %s traveller reviews', (int) $rating['count'], 'mde' ), number_format_i18n( (int) $rating['count'] ) ) : __( 'Private trips on request', 'mde' ) ),
        array( 'money', __( 'Clear prices', 'mde' ), __( 'Per person, with inclusions listed', 'mde' ) ),
        array( 'whatsapp', __( 'Quick answers', 'mde' ), __( 'On WhatsApp and email', 'mde' ) ),
    );
    $items = array();
    foreach ( $defaults as $i => $item ) {
        $n       = $i + 1;
        $items[] = array(
            $item[0],
            trim( (string) get_theme_mod( 'mde_trust_' . $n . '_title', '' ) ) ?: $item[1],
            trim( (string) get_theme_mod( 'mde_trust_' . $n . '_text', '' ) ) ?: $item[2],
        );
    }
    return array(
        'heading' => (string) get_theme_mod( 'mde_trust_heading', __( 'Why travel with us', 'mde' ) ),
        'items'   => $items,
    );
}

/**
 * Block markup for the trust bar, with the same classes as the template part.
 */
function tpm9_trust_editable_markup() {
    $data  = tpm9_trust_data();
    $items = array();
    foreach ( $data['items'] as $item ) {
        $icon    = '<span class="tp-trust__icon">' . tpm9_icon( $item[0], 24 ) . '</span>';
        $copy    = '<p class="tp-trust__copy"><strong>' . esc_html( $item[1] ) . '</strong>' . esc_html( $item[2] ) . '</p>';
        $items[] = tpm9_blk_group( array( 'className' => 'tp-trust__item' ), 'div', array(
            tpm9_blk_leaf( 'core/html', array(), $icon ),
            tpm9_blk_leaf( 'core/paragraph', array( 'className' => 'tp-trust__copy' ), $copy ),
        ) );
    }
    $heading = tpm9_blk_leaf( 'core/heading', array( 'className' => 'screen-reader-text', 'anchor' => 'tp-trust-title' ),
        '<h2 id="tp-trust-title" class="wp-block-heading screen-reader-text">' . esc_html( $data['heading'] ) . '</h2>' );
    $blocks  = array(
        tpm9_blk_group( array( 'tagName' => 'section', 'className' => 'tp-trust' ), 'section', array(
            $heading,
            tpm9_blk_group( array( 'className' => 'tp-container tp-trust__list' ), 'div', $items ),
        ) ),
    );
    return serialize_blocks( $blocks );
}
