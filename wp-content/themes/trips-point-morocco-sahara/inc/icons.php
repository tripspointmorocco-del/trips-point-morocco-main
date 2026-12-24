<?php
/**
 * Inline SVG icon set.
 *
 * One stroke-based set (24px grid, `currentColor`) used everywhere, so icons
 * inherit text colour and need no extra HTTP request or icon font.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * SVG path data per icon name.
 *
 * @return array<string, string>
 */
function tpm9_icon_paths() {
    return array(
        'arrow-right' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'arrow-up'    => '<path d="M12 19V5M6 11l6-6 6 6"/>',
        'bed'         => '<path d="M3 18v-8a2 2 0 0 1 2-2h3v5M8 13h10a3 3 0 0 1 3 3v2M3 16h18M3 18v2M21 18v2"/><path d="M8 13V9h8a3 3 0 0 1 3 3v1"/>',
        'calendar'    => '<rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/>',
        'car'         => '<path d="m5 11 2-5h10l2 5"/><rect x="3" y="11" width="18" height="6" rx="2"/><path d="M6 17v2M18 17v2M7 14h.01M17 14h.01"/>',
        'check'       => '<path d="m5 12.5 4.2 4.2L19 7"/>',
        'chevron'     => '<path d="m6 9 6 6 6-6"/>',
        'clock'       => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'close'       => '<path d="M6 6l12 12M18 6 6 18"/>',
        'compass'     => '<circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5z"/>',
        'coffee'      => '<path d="M4 9h13v6a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5V9ZM17 10h2a2 2 0 0 1 0 4h-2M7 3v3M11 3v3M15 3v3"/>',
        'globe'       => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.4 2.5 3.6 5.5 3.6 9s-1.2 6.5-3.6 9M12 3C9.6 5.5 8.4 8.5 8.4 12s1.2 6.5 3.6 9"/>',
        'heart'       => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0l-1 1-1-1a5.5 5.5 0 0 0-7.8 7.8l8.8 8.8 8.8-8.8a5.5 5.5 0 0 0 0-7.8Z"/>',
        'house'       => '<path d="m3 11 9-8 9 8M5 9.5V21h14V9.5M9 21v-7h6v7"/>',
        'lang'        => '<path d="M4 5h9M8.5 3v2M6 5c.8 3 3 5.4 6 6.6M11 5c-.8 3.4-3.2 6.2-6.5 7.6"/><path d="m12 21 4.5-10L21 21M13.6 17.5h5.8"/>',
        'mail'        => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/>',
        'info'        => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
        'image'       => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8" cy="9" r="1.5"/><path d="m3 17 4-4 4 4 5-6 5 5"/>',
        'menu'        => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'minus'       => '<path d="M5 12h14"/>',
        'money'       => '<rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6.5 9.5h.01M17.5 14.5h.01"/>',
        'next'        => '<path d="m9 5 7 7-7 7"/>',
        'phone'       => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
        'pin'         => '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'plus'        => '<path d="M12 5v14M5 12h14"/>',
        'previous'    => '<path d="m15 5-7 7 7 7"/>',
        'search'      => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'share'       => '<path d="M12 15V3M8 7l4-4 4 4M7 10H5a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7a2 2 0 0 0-2-2h-2"/>',
        'shield'      => '<path d="M12 22s7-3 7-10V5l-7-3-7 3v7c0 7 7 10 7 10Z"/><path d="m9 12 2 2 4-4"/>',
        'star'        => '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>',
        'sun'         => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        'tent'        => '<path d="m12 3 9 16H3L12 3Zm0 9 4 7H8l4-7Z"/>',
        'utensils'    => '<path d="M4 3v5a3 3 0 0 0 6 0V3M7 3v18M10 6H4M19 3c-3 2-4 5-4 8h4M19 3v18"/>',
        'users'       => '<circle cx="9" cy="8" r="3.2"/><path d="M3 20v-1.5A4.5 4.5 0 0 1 7.5 14h3a4.5 4.5 0 0 1 4.5 4.5V20M16 4.6a3.2 3.2 0 0 1 0 6.3M21 20v-1.5a4.5 4.5 0 0 0-3-4.2"/>',
        'whatsapp'    => '<path d="M21 12a9 9 0 0 1-13.4 7.9L3 21l1.2-4.5A9 9 0 1 1 21 12Z"/><path d="M8.6 7.6c.4 0 .6.1.8.6l.9 2.1c.1.3 0 .5-.2.8l-.6.7c.8 1.6 2 2.8 3.6 3.6l.8-.9c.2-.3.5-.4.8-.2l2 1c.4.2.5.4.4.8-.2 1.2-1.1 1.9-2.4 1.9-3.3 0-8-4.1-8-7.6 0-1.3.7-2.6 1.9-2.6Z"/>',
        'facebook'    => '<path d="M14 21v-8h3l.5-3.5H14V7.6c0-1 .3-1.6 1.7-1.6h1.9V3a25 25 0 0 0-2.8-.1c-2.8 0-4.6 1.7-4.6 4.8v2.8H7V13h3.2v8"/>',
        'instagram'   => '<rect x="3.5" y="3.5" width="17" height="17" rx="4.5"/><circle cx="12" cy="12" r="4"/><path d="M17.3 6.7h.01"/>',
        'youtube'     => '<rect x="2.5" y="5.5" width="19" height="13" rx="3.5"/><path d="m10.3 9 5 3-5 3z"/>',
        'tripadvisor' => '<circle cx="7" cy="13" r="4.2"/><circle cx="17" cy="13" r="4.2"/><circle cx="7" cy="13" r="1.4"/><circle cx="17" cy="13" r="1.4"/><path d="M2 8.5h4a10 10 0 0 1 12 0h4l-1.8 2.2M12 17.5l-1.5-1.8"/>',
    );
}

/**
 * Render an icon.
 *
 * @param string $name  Icon name from tpm9_icon_paths().
 * @param int    $size  Rendered size in px.
 * @param string $class Extra class names.
 * @return string SVG markup (decorative, hidden from assistive tech).
 */
function tpm9_icon( $name, $size = 20, $class = '' ) {
    $paths = tpm9_icon_paths();
    if ( ! isset( $paths[ $name ] ) ) {
        return '';
    }
    $size = absint( $size );
    return sprintf(
        '<svg class="tp-icon tp-icon--%1$s%2$s" width="%3$d" height="%3$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%4$s</svg>',
        esc_attr( $name ),
        $class ? ' ' . esc_attr( $class ) : '',
        $size,
        $paths[ $name ]
    );
}

/* Backwards-compatible wrappers used by older templates and child themes. */

function tpm9_whatsapp_svg( $size = 18 ) {
    return tpm9_icon( 'whatsapp', $size );
}

function tpm9_social_icon( $platform ) {
    return tpm9_icon( $platform, 20 );
}

function tpm9_trust_icon( $name ) {
    return tpm9_icon( $name, 22 );
}

function tpm9_ref_icon( $name, $size = 22 ) {
    return tpm9_icon( $name, $size );
}

function tpm9_tour_icon( $name, $size = 22 ) {
    return tpm9_icon( $name, $size );
}

function tpm92_icon( $name ) {
    $map = array( 'x' => 'close' );
    return tpm9_icon( $map[ $name ] ?? $name, 20 );
}
