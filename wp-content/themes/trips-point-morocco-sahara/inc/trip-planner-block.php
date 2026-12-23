<?php
/**
 * "Trip planner form" block: the [tpm_enquiry type="plan"] form, with its texts
 * edited by clicking them in the block editor. A text left untouched keeps
 * following Customizer → Plan Your Trip Form.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Text keys a block can override, each the suffix of an mde_plan_form_ setting. */
function tpm9_planner_keys() {
    $keys = array( 'title', 'intro', 'whatsapp_note', 'submit' );
    foreach ( array( 'destinations', 'duration', 'budget', 'date', 'guests', 'info', 'name', 'email' ) as $field ) {
        $keys[] = $field . '_label';
        if ( 'date' !== $field ) {
            $keys[] = $field . '_placeholder';
        }
    }
    return $keys;
}

function tpm9_render_planner_block( $attrs ) {
    $filters = array();
    foreach ( tpm9_planner_keys() as $key ) {
        if ( ! isset( $attrs[ $key ] ) ) {
            continue;
        }
        $text            = html_entity_decode( wp_strip_all_tags( (string) $attrs[ $key ] ), ENT_QUOTES, 'UTF-8' );
        $filters[ $key ] = static function () use ( $text ) {
            return $text;
        };
        add_filter( 'theme_mod_mde_plan_form_' . $key, $filters[ $key ], 99 );
    }
    $html = tpm9_enquiry_shortcode( array( 'type' => 'plan', 'heading' => empty( $attrs['showHeading'] ) ? '0' : '1' ) );
    // These texts belong to this block only.
    foreach ( $filters as $key => $filter ) {
        remove_filter( 'theme_mod_mde_plan_form_' . $key, $filter, 99 );
    }
    return $html;
}

function tpm9_register_planner_block() {
    $script = 'tpm9-trip-planner-editor';
    $file   = 'assets/js/trip-planner-editor.js';
    wp_register_script( $script, get_theme_file_uri( $file ), array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ), tpm9_asset_version( $file ), true );

    $attributes = array( 'showHeading' => array( 'type' => 'boolean', 'default' => false ) );
    $defaults   = array();
    foreach ( tpm9_planner_keys() as $key ) {
        $attributes[ $key ] = array( 'type' => 'string' );
        $defaults[ $key ]   = (string) tpm9_mod( 'mde_plan_form_' . $key );
    }
    register_block_type( 'tpm/trip-planner', array(
        'api_version'     => 3,
        'title'           => __( 'Trip planner form', 'mde' ),
        'category'        => 'tpm-sections',
        'attributes'      => $attributes,
        'editor_script'   => $script,
        'render_callback' => 'tpm9_render_planner_block',
    ) );
    wp_add_inline_script( $script, 'window.TPM9Planner = ' . wp_json_encode( array( 'attributes' => $attributes, 'defaults' => $defaults ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';', 'before' );
}
add_action( 'init', 'tpm9_register_planner_block', 56 );
