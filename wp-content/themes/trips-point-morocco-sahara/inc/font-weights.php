<?php
/**
 * Font weight warnings for the Customizer.
 *
 * The theme's CSS asks for many weights (300 to 820). Each font choice can only draw some of
 * them: the bundled fonts cover 300 to 700, and the system and web-safe fonts have only regular
 * (400) and bold (700). A weight the font lacks is drawn as the nearest one, so two different
 * weights can look the same. The Customizer says so next to the font controls. It only warns:
 * every font choice stays available.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * What each font choice can draw: a continuous range (variable font file) or fixed weights.
 *
 * @return array<string, array{type:string, min?:int, max?:int, weights?:int[]}>
 */
function tpm9_font_weight_support() {
    $static = array( 'type' => 'static', 'weights' => array( 400, 700 ) );
    return array(
        'dm-sans'   => array( 'type' => 'range', 'min' => 300, 'max' => 700 ),
        'cormorant' => array( 'type' => 'range', 'min' => 300, 'max' => 700 ),
        'system'    => $static,
        'arial'     => $static,
        'verdana'   => $static,
        'georgia'   => $static,
        'times'     => $static,
    );
}

/**
 * Every font weight the built stylesheets ask for, ascending. Cached until the files change.
 *
 * @return int[]
 */
function tpm9_css_font_weights() {
    $files = array( 'main.min.css', 'tour.min.css', 'catalog.min.css' );
    $stamp = '';
    foreach ( $files as $file ) {
        $path   = TPM9_THEME_DIR . '/assets/dist/' . $file;
        $stamp .= is_readable( $path ) ? filemtime( $path ) : '0';
    }
    $key    = 'tpm9_css_weights_' . md5( $stamp );
    $cached = get_transient( $key );
    if ( is_array( $cached ) ) {
        return $cached;
    }
    $weights = array();
    foreach ( $files as $file ) {
        $path = TPM9_THEME_DIR . '/assets/dist/' . $file;
        if ( ! is_readable( $path ) ) {
            continue;
        }
        // @font-face rules also have a font-weight (a range); only plain numbers count here.
        if ( preg_match_all( '/font-weight:\s*(\d{3})\s*[;}!]/', (string) file_get_contents( $path ), $m ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
            foreach ( $m[1] as $w ) {
                $weights[ (int) $w ] = true;
            }
        }
    }
    $weights = array_keys( $weights );
    sort( $weights );
    set_transient( $key, $weights, DAY_IN_SECONDS );
    return $weights;
}

/**
 * Weights the theme asks for that a font choice cannot draw as asked.
 *
 * @return int[]
 */
function tpm9_font_missing_weights( $font ) {
    $support = tpm9_font_weight_support();
    if ( ! isset( $support[ $font ] ) ) {
        return array();
    }
    $s       = $support[ $font ];
    $missing = array();
    foreach ( tpm9_css_font_weights() as $w ) {
        if ( 'range' === $s['type'] ) {
            if ( $w < $s['min'] || $w > $s['max'] ) {
                $missing[] = $w;
            }
        } elseif ( ! in_array( $w, $s['weights'], true ) ) {
            $missing[] = $w;
        }
    }
    return $missing;
}

/**
 * Plain-language warning for a font choice, or ''.
 */
function tpm9_font_weight_warning( $font ) {
    $missing = tpm9_font_missing_weights( $font );
    if ( ! $missing ) {
        return '';
    }
    $support = tpm9_font_weight_support()[ $font ];
    $list    = implode( ', ', $missing );
    if ( 'static' === $support['type'] ) {
        /* translators: %s: list of font weights, for example "500, 600". */
        return sprintf( __( 'This font has only regular and bold. The weights %s will be drawn as regular or bold, so some headings and labels will look less distinct.', 'mde' ), $list );
    }
    /* translators: 1: list of font weights, 2: lightest weight, 3: heaviest weight. */
    return sprintf( __( 'This font only draws weights %2$d to %3$d. The weights %1$s will be drawn as the nearest one.', 'mde' ), $list, $support['min'], $support['max'] );
}

/**
 * Show the warning under the body and heading font controls, and update it as the choice changes.
 */
function tpm9_font_weight_notes( $wp_customize ) {
    foreach ( array( 'mde_body_font', 'mde_heading_font' ) as $id ) {
        $control = $wp_customize->get_control( $id );
        if ( $control ) {
            $control->description = __( 'Fonts are limited to the ones bundled with the theme or installed on every device.', 'mde' );
        }
    }
}
add_action( 'customize_register', 'tpm9_font_weight_notes', 30 );

function tpm9_font_weight_enqueue() {
    $warnings = array();
    foreach ( array_keys( tpm9_font_weight_support() ) as $font ) {
        $warnings[ $font ] = tpm9_font_weight_warning( $font );
    }
    wp_add_inline_script( 'tpm9-design-controls', 'window.TPM9FontWarnings = ' . wp_json_encode( array(
        'controls' => array( 'mde_body_font', 'mde_heading_font' ),
        'warnings' => $warnings,
    ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';', 'before' );
}
add_action( 'customize_controls_enqueue_scripts', 'tpm9_font_weight_enqueue', 20 );
