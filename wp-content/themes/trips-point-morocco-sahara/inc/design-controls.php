<?php
/**
 * Shared design controls: page width, section spacing and the footer's look.
 *
 * Every control starts at today's value and prints nothing until it is changed, so a site that
 * never touches them renders exactly as before. Footer values are scoped to `.tp-footer`, so
 * changing the footer cannot recolour the booking card or any other component.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

const TPM9_DEFAULT_MAX_WIDTH      = 1240;
const TPM9_DEFAULT_FOOTER_PATTERN = 3; // Percent opacity of the star pattern.

/**
 * Section spacing choices: key => [label, multiplier of the built-in spacing].
 */
function tpm9_section_spacing_choices() {
    return array(
        'compact'   => array( __( 'Compact', 'mde' ), 0.8 ),
        'default'   => array( __( 'Standard (current)', 'mde' ), 1 ),
        'spacious'  => array( __( 'Spacious', 'mde' ), 1.25 ),
    );
}

function tpm9_sanitize_max_width( $value ) {
    return max( 1100, min( 1440, absint( $value ) ) );
}

function tpm9_sanitize_footer_pattern( $value ) {
    return max( 0, min( 10, absint( $value ) ) );
}

function tpm9_sanitize_section_spacing( $value ) {
    return isset( tpm9_section_spacing_choices()[ $value ] ) ? $value : 'default';
}

function tpm9_sanitize_footer_logo( $value ) {
    return 'original' === $value ? 'original' : 'white';
}

/**
 * Site-wide tokens that differ from the built-in value. Empty when nothing was changed.
 *
 * @return array<string, string>
 */
function tpm9_design_root_tokens() {
    $out   = array();
    $width = tpm9_sanitize_max_width( get_theme_mod( 'mde_max_width', TPM9_DEFAULT_MAX_WIDTH ) );
    if ( TPM9_DEFAULT_MAX_WIDTH !== $width ) {
        $out['--tp-max'] = $width . 'px';
    }
    $spacing = tpm9_sanitize_section_spacing( get_theme_mod( 'mde_section_spacing', 'default' ) );
    $factor  = tpm9_section_spacing_choices()[ $spacing ][1];
    if ( 1 !== $factor ) {
        $out['--tp-section'] = 'calc(clamp(4rem, 2.8rem + 4.5vw, 7rem) * ' . $factor . ')';
    }
    return $out;
}

/**
 * Star pattern for the footer as an unquoted, fully encoded data URI.
 */
function tpm9_footer_pattern_uri( $hex, $percent ) {
    $svg = "<svg xmlns='http://www.w3.org/2000/svg' width='88' height='88' viewBox='0 0 88 88'><path fill='none' stroke='" . $hex . "' stroke-opacity='" . ( $percent / 100 ) . "' d='M44 0 57 13H75V31L88 44 75 57V75H57L44 88 31 75H13V57L0 44 13 31V13H31Z M13 13 75 75 M75 13 13 75 M44 0V88 M0 44H88'/></svg>";
    return 'url(data:image/svg+xml,' . rawurlencode( $svg ) . ')';
}

/**
 * The `.tp-footer` rule for any footer settings that were changed ('' when none).
 */
function tpm9_footer_design_css() {
    $vars   = array();
    $bg     = sanitize_hex_color( (string) get_theme_mod( 'mde_footer_bg', '' ) );
    $bar    = sanitize_hex_color( (string) get_theme_mod( 'mde_footer_bar', '' ) );
    $accent = sanitize_hex_color( (string) get_theme_mod( 'mde_footer_accent', '' ) );
    $dots   = tpm9_sanitize_footer_pattern( get_theme_mod( 'mde_footer_pattern', TPM9_DEFAULT_FOOTER_PATTERN ) );
    if ( $bg ) {
        $vars['--tp-footer-bg'] = $bg;
    }
    if ( $bar ) {
        $vars['--tp-footer-base'] = $bar;
    }
    if ( $accent ) {
        $vars['--tp-footer-accent'] = $accent;
    }
    if ( $accent || TPM9_DEFAULT_FOOTER_PATTERN !== $dots ) {
        $vars['--tp-footer-pattern'] = tpm9_footer_pattern_uri( $accent ?: '#e3c27a', $dots );
    }
    if ( 'original' === tpm9_sanitize_footer_logo( get_theme_mod( 'mde_footer_logo', 'white' ) ) ) {
        $vars['--tp-footer-logo-filter'] = 'none';
    }
    if ( ! $vars ) {
        return '';
    }
    $out = '';
    foreach ( $vars as $prop => $value ) {
        $out .= $prop . ':' . $value . ';';
    }
    return '.tp-footer{' . $out . '}';
}

function tpm9_design_controls_register( $wp_customize ) {
    $wp_customize->add_section( 'mde_design_controls', array(
        'title'       => __( 'Layout & Footer Look', 'mde' ),
        'description' => __( 'Site-wide width and spacing, and the footer\'s colours. Each starts at the current design; leave it alone to keep things as they are.', 'mde' ),
        'panel'       => 'mde_panel',
    ) );

    $wp_customize->add_setting( 'mde_max_width', array( 'default' => TPM9_DEFAULT_MAX_WIDTH, 'sanitize_callback' => 'tpm9_sanitize_max_width' ) );
    $wp_customize->add_control( 'mde_max_width', array(
        'label' => __( 'Maximum page width (px). Entire site.', 'mde' ), 'section' => 'mde_design_controls', 'type' => 'number',
        'input_attrs' => array( 'min' => 1100, 'max' => 1440, 'step' => 20 ),
    ) );

    $wp_customize->add_setting( 'mde_section_spacing', array( 'default' => 'default', 'sanitize_callback' => 'tpm9_sanitize_section_spacing' ) );
    $wp_customize->add_control( 'mde_section_spacing', array(
        'label' => __( 'Space between page sections. Entire site.', 'mde' ), 'section' => 'mde_design_controls', 'type' => 'select',
        'choices' => wp_list_pluck( tpm9_section_spacing_choices(), 0 ),
    ) );

    $colors = array(
        'mde_footer_bg'     => array( __( 'Footer background', 'mde' ), __( 'Footer only. Leave empty for the current deep petroleum.', 'mde' ) ),
        'mde_footer_bar'    => array( __( 'Footer bottom bar', 'mde' ), __( 'Footer only. Leave empty for the current dark bar.', 'mde' ) ),
        'mde_footer_accent' => array( __( 'Footer accent (titles, icons, focus, top line)', 'mde' ), __( 'Footer only. Leave empty for the current gold.', 'mde' ) ),
    );
    foreach ( $colors as $id => $data ) {
        $wp_customize->add_setting( $id, array( 'default' => '', 'sanitize_callback' => 'sanitize_hex_color' ) );
        $wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, $id, array( 'label' => $data[0], 'description' => $data[1], 'section' => 'mde_design_controls' ) ) );
    }

    $wp_customize->add_setting( 'mde_footer_pattern', array( 'default' => TPM9_DEFAULT_FOOTER_PATTERN, 'sanitize_callback' => 'tpm9_sanitize_footer_pattern' ) );
    $wp_customize->add_control( 'mde_footer_pattern', array(
        'label' => __( 'Footer star pattern strength (%)', 'mde' ), 'description' => __( '0 hides the pattern. The current look is 3.', 'mde' ),
        'section' => 'mde_design_controls', 'type' => 'number', 'input_attrs' => array( 'min' => 0, 'max' => 10, 'step' => 1 ),
    ) );

    $wp_customize->add_setting( 'mde_footer_logo', array( 'default' => 'white', 'sanitize_callback' => 'tpm9_sanitize_footer_logo' ) );
    $wp_customize->add_control( 'mde_footer_logo', array(
        'label' => __( 'Footer logo', 'mde' ), 'section' => 'mde_design_controls', 'type' => 'select',
        'choices' => array( 'white' => __( 'White (current)', 'mde' ), 'original' => __( 'Original colours', 'mde' ) ),
    ) );
}
add_action( 'customize_register', 'tpm9_design_controls_register' );

/**
 * Live contrast warnings for the footer colours, shown in the Customizer.
 */
function tpm9_design_controls_enqueue() {
    wp_enqueue_script( 'tpm9-design-controls', get_theme_file_uri( 'assets/js/design-controls.js' ), array( 'customize-controls' ), tpm9_asset_version( 'assets/js/design-controls.js' ), true );
    wp_localize_script( 'tpm9-design-controls', 'TPM9DesignControls', array(
        'defaults' => array( 'bg' => '#082b33', 'accent' => '#e3c27a' ),
        'text'     => array(
            'textLow'   => __( 'Warning: white footer text on this background is below 4.5:1 contrast and may be hard to read.', 'mde' ),
            'accentLow' => __( 'Warning: this accent on the footer background is below 4.5:1 contrast. Titles and icons may be hard to see.', 'mde' ),
        ),
    ) );
}
add_action( 'customize_controls_enqueue_scripts', 'tpm9_design_controls_enqueue' );
