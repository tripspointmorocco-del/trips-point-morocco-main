<?php
/**
 * Homepage hero photos: focal point (desktop and phone), a separate phone photo, alt text
 * and a decorative switch, per slider photo.
 *
 * Values are theme settings, edited in the Homepage panel. With none saved the hero prints
 * the same markup as before, and the original files and attachment IDs are never changed.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * "x,y" as whole percentages (0 to 100), or '' when empty or invalid.
 */
function tpm9_sanitize_focus( $value ) {
    if ( ! is_string( $value ) || ! preg_match( '/^\s*(\d{1,3})\s*,\s*(\d{1,3})\s*$/', $value, $m ) ) {
        return '';
    }
    $x = (int) $m[1];
    $y = (int) $m[2];
    return ( $x > 100 || $y > 100 ) ? '' : $x . ',' . $y;
}

/**
 * Saved details for one slider photo (1 to 4).
 *
 * @return array{focus:string, focus_m:string, mobile:int, alt:string, decor:bool}
 */
function tpm9_hero_slot_settings( $slot ) {
    $slot = (int) $slot;
    $mobile = absint( get_theme_mod( "mde_hero_slide_{$slot}_mobile", 0 ) );
    return array(
        'focus'   => tpm9_sanitize_focus( (string) get_theme_mod( "mde_hero_slide_{$slot}_focus", '' ) ),
        'focus_m' => tpm9_sanitize_focus( (string) get_theme_mod( "mde_hero_slide_{$slot}_focus_m", '' ) ),
        'mobile'  => $mobile && wp_attachment_is_image( $mobile ) ? $mobile : 0,
        'alt'     => sanitize_text_field( (string) get_theme_mod( "mde_hero_slide_{$slot}_alt", '' ) ),
        'decor'   => (bool) get_theme_mod( "mde_hero_slide_{$slot}_decor", false ),
    );
}

/**
 * One hero photo. $slot is the slider photo number (1 to 4), or 0 for a photo with no details.
 *
 * @return string HTML.
 */
function tpm9_hero_slide_image( $attachment_id, $slot, $index ) {
    $attrs = array(
        'class'         => 'tp-hero__img',
        'loading'       => 0 === $index ? 'eager' : 'lazy',
        'fetchpriority' => 0 === $index ? 'high' : 'low',
        'decoding'      => 'async',
        'sizes'         => '100vw',
    );
    $s = $slot ? tpm9_hero_slot_settings( $slot ) : null;
    if ( ! $s ) {
        return wp_get_attachment_image( $attachment_id, 'mde-hero', false, $attrs );
    }
    if ( $s['decor'] ) {
        $attrs['alt'] = '';
    } elseif ( '' !== $s['alt'] ) {
        $attrs['alt'] = $s['alt'];
    }
    $style = '';
    if ( $s['focus'] ) {
        list( $x, $y ) = explode( ',', $s['focus'] );
        $style .= '--tp-fx:' . (int) $x . '%;--tp-fy:' . (int) $y . '%;';
    }
    if ( $s['focus_m'] ) {
        list( $x, $y ) = explode( ',', $s['focus_m'] );
        $style .= '--tp-mfx:' . (int) $x . '%;--tp-mfy:' . (int) $y . '%;';
    }
    if ( $style ) {
        $attrs['style'] = $style;
    }
    $img = wp_get_attachment_image( $attachment_id, 'mde-hero', false, $attrs );
    if ( $s['mobile'] && $img ) {
        $src    = wp_get_attachment_image_url( $s['mobile'], 'large' );
        $srcset = wp_get_attachment_image_srcset( $s['mobile'], 'large' );
        if ( $src ) {
            $source = '<source media="(max-width: 719px)" srcset="' . esc_attr( $srcset ?: $src ) . '" sizes="100vw">';
            return '<picture>' . $source . $img . '</picture>';
        }
    }
    return $img;
}
