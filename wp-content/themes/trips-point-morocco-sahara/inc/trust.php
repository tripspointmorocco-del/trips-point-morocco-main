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

function tpm9_trust_fallback_fields() {
    return array(
        'mde_trust_no_license'       => __( 'Title when no licence is set', 'mde' ),
        'mde_trust_no_reviews_title' => __( 'Title when there are no reviews', 'mde' ),
        'mde_trust_no_reviews_text'  => __( 'Text when there are no reviews', 'mde' ),
        'mde_trust_rating_title'     => __( 'Rating title ({rating} = average rating)', 'mde' ),
        'mde_trust_rating_one'       => __( 'Review line for one review ({count} = number of reviews)', 'mde' ),
        'mde_trust_rating_many'      => __( 'Review line for multiple reviews ({count} = number of reviews)', 'mde' ),
    );
}

/**
 * Shared rating text for the trust bar and the standalone rating block.
 *
 * @return array{0:string,1:string} Rating heading and review-count line.
 */
function tpm9_trust_rating_copy( $rating ) {
    $count = (int) $rating['count'];
    return array(
        strtr( tpm9_mod( 'mde_trust_rating_title' ), array( '{rating}' => number_format_i18n( (float) $rating['average'], 1 ) ) ),
        strtr( tpm9_mod( 1 === $count ? 'mde_trust_rating_one' : 'mde_trust_rating_many' ), array( '{count}' => number_format_i18n( $count ) ) ),
    );
}

/**
 * @return array{heading:string,items:array<int,array{0:string,1:string,2:string}>} Items are icon, title, text.
 */
function tpm9_trust_data() {
    $rating = tpm9_site_rating();
    list( $rating_title, $rating_text ) = $rating['count']
        ? tpm9_trust_rating_copy( $rating )
        : array( tpm9_mod( 'mde_trust_no_reviews_title' ), tpm9_mod( 'mde_trust_no_reviews_text' ) );
    $copy = tpm9_copy_defaults();
    $defaults = array(
        array( 'shield', tpm9_opt( 'license' ) ?: tpm9_mod( 'mde_trust_no_license' ), $copy['mde_trust_1_text'] ),
        array( 'star', $rating_title, $rating_text ),
        array( 'money', $copy['mde_trust_3_title'], $copy['mde_trust_3_text'] ),
        array( 'whatsapp', $copy['mde_trust_4_title'], $copy['mde_trust_4_text'] ),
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
        'heading' => tpm9_mod( 'mde_trust_heading' ),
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
