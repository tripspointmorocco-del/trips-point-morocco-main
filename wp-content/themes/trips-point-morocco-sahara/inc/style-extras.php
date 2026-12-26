<?php
/**
 * Site-wide card style and button hover colour (Customizer → Brand & Design).
 * Every default leaves the current design untouched.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function tpm9_card_shadows() {
    return array(
        ''       => __( 'Current', 'mde' ),
        'none'   => __( 'No shadow', 'mde' ),
        'strong' => __( 'Stronger', 'mde' ),
    );
}

function tpm9_sanitize_card_shadow( $value ) {
    return isset( tpm9_card_shadows()[ $value ] ) ? $value : '';
}

/**
 * CSS variables for the chosen card style; empty when nothing is chosen.
 *
 * @return array<string, string>
 */
function tpm9_card_tokens() {
    $css    = array();
    $shadow = tpm9_sanitize_card_shadow( get_theme_mod( 'mde_card_shadow', '' ) );
    if ( 'none' === $shadow ) {
        $css['--tp-shadow-card']       = 'none';
        $css['--tp-shadow-card-hover'] = 'none';
    } elseif ( 'strong' === $shadow ) {
        $css['--tp-shadow-card']       = '0 18px 46px -12px rgb(15 45 52 / 0.34), 0 10px 20px rgb(15 45 52 / 0.14)';
        $css['--tp-shadow-card-hover'] = '0 26px 60px -12px rgb(15 45 52 / 0.4), 0 14px 26px rgb(15 45 52 / 0.16)';
    }
    $border = min( 4, absint( get_theme_mod( 'mde_card_border', 0 ) ) );
    if ( $border ) {
        $css['--tp-card-border'] = $border . 'px solid var(--tp-line)';
    }
    $background = sanitize_hex_color( (string) get_theme_mod( 'mde_card_bg', '' ) );
    if ( $background ) {
        $css['--tp-card-bg'] = $background;
    }
    return $css;
}

/**
 * Hover, focus and pressed colours for buttons; focus and pressed follow hover
 * unless given their own. '' when nothing is chosen.
 */
function tpm9_button_hover_css() {
    $hover = sanitize_hex_color( (string) get_theme_mod( 'mde_button_hover', '' ) );
    $css   = '';
    foreach ( array( ':hover' => '', ':focus-visible' => 'mde_button_focus', ':active' => 'mde_button_pressed' ) as $state => $mod ) {
        $color = $mod ? sanitize_hex_color( (string) get_theme_mod( $mod, '' ) ) : '';
        $color = $color ? $color : $hover;
        if ( ! $color ) {
            continue;
        }
        $text = tpm9_contrast( $color, '#000000' ) >= tpm9_contrast( $color, '#ffffff' ) ? '#000000' : '#ffffff';
        $css .= '.tp-btn' . $state . ',.wp-block-button__link' . $state . '{background:' . $color . ' !important;border-color:' . $color . ' !important;color:' . $text . ' !important}';
    }
    return $css;
}

function tpm9_print_button_hover_css() {
    $css = tpm9_button_hover_css();
    if ( '' !== $css ) {
        echo '<style id="tpm9-button-hover">' . $css . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed selectors and hex colours.
    }
}
add_action( 'wp_head', 'tpm9_print_button_hover_css', 21 );

/**
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function tpm9_style_extras_customize( $wp_customize ) {
    $wp_customize->add_setting( 'mde_card_shadow', array( 'default' => '', 'sanitize_callback' => 'tpm9_sanitize_card_shadow' ) );
    $wp_customize->add_control( 'mde_card_shadow', array( 'label' => __( 'Card shadow', 'mde' ), 'section' => 'mde_brand', 'type' => 'select', 'choices' => tpm9_card_shadows() ) );
    $wp_customize->add_setting( 'mde_card_border', array( 'default' => 0, 'sanitize_callback' => 'absint' ) );
    $wp_customize->add_control( 'mde_card_border', array( 'label' => __( 'Tour card border (px)', 'mde' ), 'description' => __( '0 is the current thin border.', 'mde' ), 'section' => 'mde_brand', 'type' => 'number', 'input_attrs' => array( 'min' => 0, 'max' => 4 ) ) );
    foreach ( array(
        'mde_card_bg'      => __( 'Tour card background (empty = current)', 'mde' ),
        'mde_button_hover'   => __( 'Button hover colour (empty = current)', 'mde' ),
        'mde_button_focus'   => __( 'Button keyboard focus colour (empty = same as hover)', 'mde' ),
        'mde_button_pressed' => __( 'Button pressed colour (empty = same as hover)', 'mde' ),
    ) as $id => $label ) {
        $wp_customize->add_setting( $id, array( 'default' => '', 'sanitize_callback' => 'sanitize_hex_color' ) );
        $wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, $id, array( 'label' => $label, 'section' => 'mde_brand' ) ) );
    }
}
add_action( 'customize_register', 'tpm9_style_extras_customize', 20 ); // After the section exists.
