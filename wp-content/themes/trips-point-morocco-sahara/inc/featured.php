<?php
/**
 * Data for the "We are featured in" strip, managed in Trips Point → Featured logos.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

const TPM9_FEATURED_OPTION = 'tpm9_featured';

/**
 * Heading and platforms. Until the screen is first saved, this is what the
 * earlier Customizer settings held, so nothing already entered is lost.
 *
 * @return array{title:string,accent:string,items:array}
 */
function tpm9_featured() {
    $saved = get_option( TPM9_FEATURED_OPTION, null );
    if ( is_array( $saved ) && isset( $saved['items'] ) ) {
        return $saved;
    }
    $defaults = tpm9_featured_defaults();
    $items    = array();
    for ( $i = 1; $i <= 6; $i++ ) {
        $item = array(
            'name' => trim( (string) get_theme_mod( 'mde_featured_' . $i . '_name', $defaults[ $i ] ?? '' ) ),
            'logo' => absint( get_theme_mod( 'mde_featured_' . $i . '_logo', 0 ) ),
            'url'  => (string) get_theme_mod( 'mde_featured_' . $i . '_url', '' ),
        );
        if ( '' !== $item['name'] || $item['logo'] ) {
            $items[] = $item;
        }
    }
    return array(
        'title'  => (string) get_theme_mod( 'mde_featured_title', '' ),
        'accent' => (string) get_theme_mod( 'mde_featured_title_accent', '' ),
        'items'  => $items,
    );
}

/** Clean the screen's form (unslashed input). Rows with no name and no logo are dropped. */
function tpm9_featured_sanitize( array $input ) {
    $text  = static function ( $value ) {
        return is_string( $value ) ? trim( sanitize_text_field( $value ) ) : '';
    };
    $items = array();
    foreach ( isset( $input['items'] ) && is_array( $input['items'] ) ? $input['items'] : array() as $row ) {
        if ( ! is_array( $row ) ) {
            continue;
        }
        $item = array(
            'name' => $text( $row['name'] ?? '' ),
            'logo' => absint( $row['logo'] ?? 0 ),
            'url'  => is_string( $row['url'] ?? null ) ? esc_url_raw( trim( $row['url'] ), array( 'http', 'https' ) ) : '',
        );
        if ( '' !== $item['name'] || $item['logo'] ) {
            $items[] = $item;
        }
    }
    return array(
        'title'  => $text( $input['title'] ?? '' ),
        'accent' => $text( $input['accent'] ?? '' ),
        'items'  => $items,
    );
}
