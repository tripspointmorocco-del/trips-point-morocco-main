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

/**
 * Shadow strength: key => [label, multiplier of the built-in shadow opacity; null = none].
 */
function tpm9_shadow_choices() {
    return array(
        'none'     => array( __( 'None', 'mde' ), null ),
        'soft'     => array( __( 'Soft', 'mde' ), 0.5 ),
        'standard' => array( __( 'Standard (current)', 'mde' ), 1 ),
        'strong'   => array( __( 'Strong', 'mde' ), 1.6 ),
    );
}

/**
 * Button shapes: key => [label, radius].
 */
function tpm9_button_shape_choices() {
    return array(
        'standard' => array( __( 'Standard (current)', 'mde' ), '8px' ),
        'pill'     => array( __( 'Pill', 'mde' ), '999px' ),
        'square'   => array( __( 'Square', 'mde' ), '2px' ),
    );
}

function tpm9_sanitize_shadow( $value ) {
    return isset( tpm9_shadow_choices()[ $value ] ) ? $value : 'standard';
}

function tpm9_sanitize_button_shape( $value ) {
    return isset( tpm9_button_shape_choices()[ $value ] ) ? $value : 'standard';
}

function tpm9_sanitize_button_case( $value ) {
    return 'normal' === $value ? 'normal' : 'uppercase';
}

function tpm9_sanitize_focus_width( $value ) {
    return max( 2, min( 5, absint( $value ) ) );
}

/**
 * The saved focus colour, or '' when none is set or it is too faint to see against the page.
 * Keyboard users depend on the ring, so a colour under 3:1 on the page background is ignored.
 */
function tpm9_focus_color() {
    $hex = sanitize_hex_color( (string) get_theme_mod( 'mde_focus_color', '' ) );
    if ( ! $hex || ! function_exists( 'tpm9_contrast' ) || ! function_exists( 'tpm9_color' ) ) {
        return $hex ?: '';
    }
    return tpm9_contrast( $hex, tpm9_color( 'mde_color_cream' ) ) >= 3 ? $hex : '';
}

/**
 * Card padding: key => [label, multiplier of the built-in padding].
 */
function tpm9_card_padding_choices() {
    return array(
        'compact'  => array( __( 'Compact', 'mde' ), 0.8 ),
        'standard' => array( __( 'Standard (current)', 'mde' ), 1 ),
        'roomy'    => array( __( 'Roomy', 'mde' ), 1.25 ),
    );
}

function tpm9_sanitize_card_padding( $value ) {
    return isset( tpm9_card_padding_choices()[ $value ] ) ? $value : 'standard';
}

/**
 * Screens that can override the desktop value: key => [label, max width in px].
 * Phone is read after tablet, so an empty phone value follows tablet, then desktop.
 */
function tpm9_override_screens() {
    return array(
        'tablet' => array( __( 'Tablet', 'mde' ), 959 ),
        'phone'  => array( __( 'Phone', 'mde' ), 639 ),
    );
}

/**
 * Settings that can be overridden per screen: base setting => [label, choices callback, token builder].
 */
function tpm9_override_settings() {
    return array(
        'mde_section_spacing' => array( __( 'Space between sections', 'mde' ), 'tpm9_section_spacing_choices', 'tpm9_section_spacing_token' ),
        'mde_card_padding'    => array( __( 'Card inner spacing', 'mde' ), 'tpm9_card_padding_choices', 'tpm9_card_padding_token' ),
    );
}

function tpm9_section_spacing_token( $key ) {
    $factor = tpm9_section_spacing_choices()[ $key ][1];
    return array( '--tp-section', 'calc(clamp(4rem, 2.8rem + 4.5vw, 7rem) * ' . $factor . ')' );
}

function tpm9_card_padding_token( $key ) {
    return array( '--tp-card-pad', (string) tpm9_card_padding_choices()[ $key ][1] );
}

/**
 * Sanitiser for a per-screen value: a valid choice of the base setting, or 'inherit'.
 */
function tpm9_sanitize_override( $value, $setting ) {
    $base    = preg_replace( '/_(tablet|phone)$/', '', $setting->id );
    $choices = tpm9_override_settings()[ $base ][1]();
    return isset( $choices[ $value ] ) ? $value : 'inherit';
}

/**
 * Media queries for tablet and phone values that differ from "inherit". '' when none are set.
 */
function tpm9_design_responsive_css() {
    $out = '';
    foreach ( tpm9_override_screens() as $screen => $data ) {
        $vars = '';
        foreach ( tpm9_override_settings() as $base => $setting ) {
            $key     = (string) get_theme_mod( $base . '_' . $screen, 'inherit' );
            $choices = $setting[1]();
            if ( 'inherit' === $key || ! isset( $choices[ $key ] ) ) {
                continue;
            }
            list( $prop, $value ) = $setting[2]( $key );
            $vars .= $prop . ':' . $value . ';';
        }
        if ( $vars ) {
            $out .= '@media (max-width:' . (int) $data[1] . 'px){:root{' . $vars . '}}';
        }
    }
    return $out;
}

/**
 * Component colours: setting => [CSS token, label, description].
 * Each is optional and ignored unless it reads at 4.5:1 on every background it sits on, so a
 * price or link can never become hard to read.
 */
function tpm9_component_color_settings() {
    return array(
        'mde_price_color' => array( '--tp-price-color', __( 'Price colour. Every price.', 'mde' ), __( 'Leave empty to follow the accent colour.', 'mde' ) ),
        'mde_link_color'  => array( '--tp-link', __( 'Link colour in page and article text', 'mde' ), __( 'Leave empty for the current dark teal. Buttons and menus are not affected.', 'mde' ) ),
    );
}

/**
 * Backgrounds a component colour must read on: page, soft section band and white.
 *
 * @return string[]
 */
function tpm9_component_color_backgrounds() {
    return array( tpm9_color( 'mde_color_cream' ), tpm9_color( 'mde_color_sand' ), '#ffffff' );
}

/**
 * A saved component colour, or '' if empty, invalid or too faint on any of its backgrounds.
 */
function tpm9_component_color( $setting ) {
    $hex = sanitize_hex_color( (string) get_theme_mod( $setting, '' ) );
    if ( ! $hex ) {
        return '';
    }
    foreach ( tpm9_component_color_backgrounds() as $bg ) {
        if ( tpm9_contrast( $hex, $bg ) < 4.5 ) {
            return '';
        }
    }
    return $hex;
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
    foreach ( tpm9_component_color_settings() as $setting => $data ) {
        $hex = tpm9_component_color( $setting );
        if ( $hex ) {
            $out[ $data[0] ] = $hex;
        }
    }
    $pad = tpm9_card_padding_choices()[ tpm9_sanitize_card_padding( get_theme_mod( 'mde_card_padding', 'standard' ) ) ][1];
    if ( 1 !== $pad ) {
        $out['--tp-card-pad'] = (string) $pad;
    }
    $shadow = tpm9_sanitize_shadow( get_theme_mod( 'mde_shadow', 'standard' ) );
    if ( 'standard' !== $shadow ) {
        $f = tpm9_shadow_choices()[ $shadow ][1];
        if ( null === $f ) {
            $out['--tp-shadow-sm'] = 'none';
            $out['--tp-shadow']    = 'none';
            $out['--tp-shadow-lg'] = 'none';
        } else {
            $out['--tp-shadow-sm'] = '0 2px 12px rgb(15 45 52 / ' . round( 0.07 * $f, 3 ) . ')';
            $out['--tp-shadow']    = '0 8px 32px rgb(15 45 52 / ' . round( 0.12 * $f, 3 ) . ')';
            $out['--tp-shadow-lg'] = '0 20px 60px rgb(15 45 52 / ' . round( 0.22 * $f, 3 ) . ')';
        }
    }
    $shape = tpm9_sanitize_button_shape( get_theme_mod( 'mde_button_shape', 'standard' ) );
    if ( 'standard' !== $shape ) {
        $out['--tp-btn-radius'] = tpm9_button_shape_choices()[ $shape ][1];
    }
    if ( 'normal' === tpm9_sanitize_button_case( get_theme_mod( 'mde_button_case', 'uppercase' ) ) ) {
        $out['--tp-btn-case']     = 'none';
        $out['--tp-btn-tracking'] = '0.01em';
    }
    $focus = tpm9_focus_color();
    if ( $focus ) {
        $out['--tp-focus'] = $focus;
    }
    $focus_w = tpm9_sanitize_focus_width( get_theme_mod( 'mde_focus_width', 3 ) );
    if ( 3 !== $focus_w ) {
        $out['--tp-focus-width'] = $focus_w . 'px';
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

    foreach ( tpm9_component_color_settings() as $id => $data ) {
        $wp_customize->add_setting( $id, array( 'default' => '', 'sanitize_callback' => 'sanitize_hex_color' ) );
        $wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, $id, array( 'label' => $data[1], 'description' => $data[2], 'section' => 'mde_design_controls' ) ) );
    }
    $wp_customize->add_setting( 'mde_card_padding', array( 'default' => 'standard', 'sanitize_callback' => 'tpm9_sanitize_card_padding' ) );
    $wp_customize->add_control( 'mde_card_padding', array(
        'label' => __( 'Card inner spacing. Tour, blog and call-to-action cards.', 'mde' ),
        'description' => __( 'The booking card keeps its own spacing.', 'mde' ),
        'section' => 'mde_design_controls', 'type' => 'select',
        'choices' => wp_list_pluck( tpm9_card_padding_choices(), 0 ),
    ) );
    foreach ( tpm9_override_settings() as $base => $setting ) {
        $choices = array( 'inherit' => __( 'Same as larger screens', 'mde' ) ) + wp_list_pluck( $setting[1](), 0 );
        foreach ( tpm9_override_screens() as $screen => $data ) {
            $id = $base . '_' . $screen;
            $wp_customize->add_setting( $id, array( 'default' => 'inherit', 'sanitize_callback' => 'tpm9_sanitize_override' ) );
            $wp_customize->add_control( $id, array(
                /* translators: 1: setting name, 2: screen name (Tablet or Phone). */
                'label'   => sprintf( __( '%1$s on %2$s', 'mde' ), $setting[0], strtolower( $data[0] ) ),
                'section' => 'mde_design_controls',
                'type'    => 'select',
                'choices' => $choices,
            ) );
        }
    }
    $wp_customize->add_setting( 'mde_shadow', array( 'default' => 'standard', 'sanitize_callback' => 'tpm9_sanitize_shadow' ) );
    $wp_customize->add_control( 'mde_shadow', array(
        'label' => __( 'Card and button shadows. Entire site.', 'mde' ), 'section' => 'mde_design_controls', 'type' => 'select',
        'choices' => wp_list_pluck( tpm9_shadow_choices(), 0 ),
    ) );
    $wp_customize->add_setting( 'mde_button_shape', array( 'default' => 'standard', 'sanitize_callback' => 'tpm9_sanitize_button_shape' ) );
    $wp_customize->add_control( 'mde_button_shape', array(
        'label' => __( 'Button shape. All buttons.', 'mde' ), 'section' => 'mde_design_controls', 'type' => 'select',
        'choices' => wp_list_pluck( tpm9_button_shape_choices(), 0 ),
    ) );
    $wp_customize->add_setting( 'mde_button_case', array( 'default' => 'uppercase', 'sanitize_callback' => 'tpm9_sanitize_button_case' ) );
    $wp_customize->add_control( 'mde_button_case', array(
        'label' => __( 'Button text. All buttons.', 'mde' ), 'section' => 'mde_design_controls', 'type' => 'select',
        'choices' => array( 'uppercase' => __( 'UPPERCASE (current)', 'mde' ), 'normal' => __( 'Normal case', 'mde' ) ),
    ) );
    $wp_customize->add_setting( 'mde_focus_color', array( 'default' => '', 'sanitize_callback' => 'sanitize_hex_color' ) );
    $wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'mde_focus_color', array(
        'label' => __( 'Keyboard focus ring colour. Entire site.', 'mde' ),
        'description' => __( 'Leave empty to follow the accent colour. A colour that is too faint on the page background (under 3:1) is ignored so keyboard users can always see where they are.', 'mde' ),
        'section' => 'mde_design_controls',
    ) ) );
    $wp_customize->add_setting( 'mde_focus_width', array( 'default' => 3, 'sanitize_callback' => 'tpm9_sanitize_focus_width' ) );
    $wp_customize->add_control( 'mde_focus_width', array(
        'label' => __( 'Keyboard focus ring thickness (px)', 'mde' ), 'section' => 'mde_design_controls', 'type' => 'number',
        'input_attrs' => array( 'min' => 2, 'max' => 5, 'step' => 1 ),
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
    $override_ids = array_merge( array(), ...array_map( static function ( $base ) {
            return array( $base . '_tablet', $base . '_phone' );
        }, array_keys( tpm9_override_settings() ) ) );
    wp_localize_script( 'tpm9-design-controls', 'TPM9DesignControls', array(
        'defaults' => array( 'bg' => '#082b33', 'accent' => '#e3c27a', 'cream' => tpm9_color( 'mde_color_cream' ), 'sand' => tpm9_color( 'mde_color_sand' ) ),
        'componentColors' => array_keys( tpm9_component_color_settings() ),
        'overrides' => $override_ids,
        'resetLabel' => __( 'Reset tablet and phone overrides', 'mde' ),
        'resetDone'  => __( 'Tablet and phone now follow the desktop design. Publish to keep this.', 'mde' ),
        'text'     => array(
            'textLow'   => __( 'Warning: white footer text on this background is below 4.5:1 contrast and may be hard to read.', 'mde' ),
            'componentLow' => __( 'This colour is too faint to read on the page background (under 4.5:1) and will be ignored.', 'mde' ),
            'accentLow' => __( 'Warning: this accent on the footer background is below 4.5:1 contrast. Titles and icons may be hard to see.', 'mde' ),
        ),
    ) );
}
add_action( 'customize_controls_enqueue_scripts', 'tpm9_design_controls_enqueue' );
