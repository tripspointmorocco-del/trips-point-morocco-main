<?php
/**
 * Homepage panel: edit the homepage sections from Pages → (front page), in the
 * block editor's sidebar, instead of only in the Customizer.
 *
 * It reads and writes the same theme settings the Customizer uses (theme mods),
 * so the public homepage template is untouched and both screens stay in sync.
 * Only users who can edit theme options may use it, and only the fields listed
 * in tpm9_home_panel_schema() can be saved.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The editable fields, grouped. Types: text, textarea, url, image, number, toggle.
 *
 * @return array<int, array<string, mixed>>
 */
function tpm9_home_panel_schema() {
    $f = static function ( $id, $label, $type = 'text', $default = null ) {
        return array( 'id' => $id, 'label' => $label, 'type' => $type, 'default' => $default );
    };
    // A link field saves a reference (page, tour, category...) as an explicit override. Without one,
    // the older address setting or the built-in destination is used.
    $link = static function ( $id, $label, $legacy, $built_in ) use ( $f ) {
        $field                 = $f( $id, $label, 'link' );
        $field['legacy']       = (string) get_theme_mod( $legacy, '' );
        $field['built_in']     = $built_in;
        return $field;
    };
    $kit = static function ( $prefix, $title ) use ( $f ) {
        return array(
            $f( "mde_{$prefix}_kicker", __( 'Small label above the title', 'mde' ) ),
            $f( "mde_{$prefix}_title", $title ),
            $f( "mde_{$prefix}_intro", __( 'Introduction', 'mde' ), 'textarea' ),
        );
    };

    $hero = array(
        $f( 'mde_hero_eyebrow', __( 'Small line above the headline', 'mde' ) ),
        $f( 'mde_hero_title', __( 'Headline', 'mde' ) ),
        $f( 'mde_hero_accent', __( 'Second headline line', 'mde' ) ),
        $f( 'mde_hero_subtitle', __( 'Subtitle', 'mde' ), 'textarea' ),
        $f( 'mde_hero_cta', __( 'Main button label', 'mde' ) ),
        $link( 'mde_hero_cta_ref', __( 'Main button link', 'mde' ), 'mde_hero_cta_url', __( 'Browse tours (the tours page)', 'mde' ) ),
        $f( 'mde_hero_cta2', __( 'Second button label', 'mde' ) ),
        $link( 'mde_hero_cta2_ref', __( 'Second button link', 'mde' ), 'mde_hero_cta2_url', __( 'Plan your trip page', 'mde' ) ),
        $f( 'mde_scroll_label', __( 'Scroll-down label', 'mde' ) ),
        $f( 'mde_home_featured_trips_label', __( 'Hero screen reader label', 'mde' ) ),
        $f( 'mde_hero_finder', __( 'Show the tour finder instead of the two buttons', 'mde' ), 'toggle', false ),
        $f( 'mde_hero_autoplay', __( 'Autoplay the photo slider', 'mde' ), 'toggle', true ),
    );
    for ( $i = 1; $i <= 4; $i++ ) {
        /* translators: %d: photo number. */
        $hero[] = $f( "mde_hero_slide_{$i}_image", sprintf( __( 'Slider photo %d', 'mde' ), $i ), 'image' );
        // Details for this photo, shown under it in a collapsed "Photo details" box.
        $detail = static function ( $id, $label, $type, $extra = array() ) use ( $f ) {
            return array_merge( $f( $id, $label, $type ), array( 'details' => true ), $extra );
        };
        $hero[] = $detail( "mde_hero_slide_{$i}_focus", __( 'Focal point (what stays in view when the photo is cropped)', 'mde' ), 'focus', array( 'image_field' => "mde_hero_slide_{$i}_image" ) );
        $hero[] = $detail( "mde_hero_slide_{$i}_focus_m", __( 'Phone focal point (blank = same as above)', 'mde' ), 'focus', array( 'image_field' => "mde_hero_slide_{$i}_image", 'mobile' => true ) );
        $hero[] = $detail( "mde_hero_slide_{$i}_mobile", __( 'Different photo on phones (optional)', 'mde' ), 'image' );
        $hero[] = $detail( "mde_hero_slide_{$i}_alt", __( 'Photo description (alt text; blank = the one in the Media Library)', 'mde' ), 'text' );
        $hero[] = $detail( "mde_hero_slide_{$i}_decor", __( 'Decorative: screen readers skip this photo', 'mde' ), 'toggle' );
    }

    $trust = array( $f( 'mde_trust_heading', __( 'Trust bar screen reader heading', 'mde' ) ) );
    for ( $i = 1; $i <= 4; $i++ ) {
        $trust[] = $f( "mde_trust_{$i}_title", sprintf( __( 'Trust item %d — title', 'mde' ), $i ) );
        $trust[] = $f( "mde_trust_{$i}_text", sprintf( __( 'Trust item %d — text', 'mde' ), $i ) );
    }
    foreach ( tpm9_trust_fallback_fields() as $id => $label ) {
        $trust[] = $f( $id, $label );
    }

    $story = array(
        $f( 'mde_story_kicker', __( 'Small label above the heading', 'mde' ) ),
        $f( 'mde_story_heading', __( 'Section heading', 'mde' ) ),
        $f( 'mde_story_flip', __( 'Put the first photo on the right', 'mde' ), 'toggle', false ),
        $f( 'mde_story_title', __( 'Row 1 — title', 'mde' ) ),
        $f( 'mde_story_text', __( 'Text', 'mde' ), 'textarea' ),
        $f( 'mde_story_image', __( 'Row 1 — photo', 'mde' ), 'image' ),
        $f( 'mde_story_alt', __( 'Row 1 — photo description (alt text)', 'mde' ) ),
        $f( 'mde_story_mask', __( 'Row 1 — brush shape (1, 2 or 3)', 'mde' ), 'number', 1 ),
        $f( 'mde_story_link_label', __( 'Link label', 'mde' ) ),
        $f( 'mde_story_link_url', __( 'Link address (blank = About page)', 'mde' ), 'url' ),
    );
    for ( $i = 1; $i <= 4; $i++ ) {
        /* translators: %d: figure number. */
        $story[] = $f( "mde_story_stat_{$i}_value", sprintf( __( 'Figure %d — number (empty hides it)', 'mde' ), $i ) );
        /* translators: %d: figure number. */
        $story[] = $f( "mde_story_stat_{$i}_label", sprintf( __( 'Figure %d — label', 'mde' ), $i ) );
    }
    $more_max = function_exists( 'tpm9_story_more_max' ) ? tpm9_story_more_max() : 3;
    for ( $i = 1; $i <= $more_max; $i++ ) {
        /* translators: %d: block number. */
        $story[] = $f( "mde_story_more_{$i}_image", sprintf( __( 'Extra block %d — photo', 'mde' ), $i ), 'image' );
        /* translators: %d: block number. */
        $story[] = $f( "mde_story_more_{$i}_title", sprintf( __( 'Extra block %d — title (leave title and text empty to hide)', 'mde' ), $i ) );
        /* translators: %d: block number. */
        $story[] = $f( "mde_story_more_{$i}_text", sprintf( __( 'Extra block %d — text (a blank line starts a new paragraph)', 'mde' ), $i ), 'textarea' );
        $story[] = $f( "mde_story_more_{$i}_alt", sprintf( __( 'Extra block %d — photo description (alt text)', 'mde' ), $i ) );
        $story[] = $f( "mde_story_more_{$i}_mask", sprintf( __( 'Extra block %d — brush shape (1, 2 or 3)', 'mde' ), $i ), 'number', ( $i % 3 ) + 1 );
        $story[] = $f( "mde_story_more_{$i}_link_label", sprintf( __( 'Extra block %d — link label (empty hides it)', 'mde' ), $i ) );
        $story[] = $f( "mde_story_more_{$i}_link_url", sprintf( __( 'Extra block %d — link address', 'mde' ), $i ), 'url' );
        $story[] = $f( "mde_story_more_{$i}_show", sprintf( __( 'Extra block %d — show this block', 'mde' ), $i ), 'toggle', true );
    }

    $why = array(
        $f( 'mde_why_kicker', __( 'Small label above the title', 'mde' ) ),
        $f( 'mde_why_title', __( 'Title', 'mde' ) ),
        $f( 'mde_why_intro', __( 'Introduction', 'mde' ), 'textarea' ),
    );
    for ( $i = 1; $i <= 4; $i++ ) {
        /* translators: %d: item number. */
        $why[] = $f( "mde_why_{$i}_metric", sprintf( __( 'Reason %d — highlight figure (optional)', 'mde' ), $i ) );
        /* translators: %d: item number. */
        $why[] = $f( "mde_why_{$i}_title", sprintf( __( 'Reason %d — title', 'mde' ), $i ) );
        /* translators: %d: item number. */
        $why[] = $f( "mde_why_{$i}_text", sprintf( __( 'Reason %d — text', 'mde' ), $i ), 'textarea' );
    }

    $tours = $kit( 'tours', __( 'Title', 'mde' ) );
    $tours[] = $f( 'mde_tours_request_label', __( 'Custom itinerary link label', 'mde' ) );
    $tours[] = $f( 'mde_tours_request_url', __( 'Custom itinerary link address (blank = WhatsApp/contact)', 'mde' ), 'url' );
    $tours[] = $f( 'mde_tours_discover_label', __( 'Discover button label (blank = category name)', 'mde' ) );

    $faq = $kit( 'faq', __( 'Title', 'mde' ) );
    $faq[] = $f( 'mde_faq_more_text', __( 'Text below the questions', 'mde' ) );
    $faq[] = $f( 'mde_faq_more_link', __( 'WhatsApp link label', 'mde' ) );

    $blog = $kit( 'blog', __( 'Title', 'mde' ) );
    $blog[] = $f( 'mde_blog_all_label', __( '“All guides” link label', 'mde' ) );

    $final = array(
        $f( 'mde_final_title', __( 'Title', 'mde' ) ),
        $f( 'mde_final_text', __( 'Text', 'mde' ), 'textarea' ),
        $f( 'mde_final_label', __( 'Main button label', 'mde' ) ),
        $f( 'mde_final_url', __( 'Main button link (blank = tours page)', 'mde' ), 'url' ),
        $f( 'mde_final_secondary_label', __( 'Second button label', 'mde' ) ),
        $f( 'mde_final_secondary_url', __( 'Second button link (blank = WhatsApp/contact)', 'mde' ), 'url' ),
    );

    $layout = array();
    $layout[] = $f( 'mde_show_hero', __( 'Show: Hero', 'mde' ), 'toggle', true );
    foreach ( tpm9_home_panel_sections() as $slug => $label ) {
        if ( 'content' === $slug || 'gallery' === $slug ) {
            continue; // Content has no switch (choose its page in the Customizer); gallery is added below.
        }
        /* translators: %s: section name. */
        $layout[] = $f( 'mde_show_' . $slug, sprintf( __( 'Show: %s', 'mde' ), $label ), 'toggle', true );
    }
    $layout[] = $f( 'mde_show_gallery', __( 'Show: Photo gallery', 'mde' ), 'toggle', true );
    $layout[] = $f( 'mde_home_tour_count', __( 'Tours per category', 'mde' ), 'number', 3 );
    $layout[] = $f( 'mde_home_review_count', __( 'Reviews shown', 'mde' ), 'number', 3 );
    $layout[] = $f( 'mde_home_faq_count', __( 'Questions shown', 'mde' ), 'number', 7 );
    $layout[] = $f( 'mde_home_post_count', __( 'Travel guides shown', 'mde' ), 'number', 3 );

    return array(
        array( 'id' => 'hero', 'title' => __( 'Hero', 'mde' ), 'fields' => $hero ),
        array( 'id' => 'trust', 'title' => __( 'Trust bar', 'mde' ), 'fields' => $trust ),
        array( 'id' => 'story', 'title' => __( 'Our story (with extra blocks)', 'mde' ), 'fields' => $story ),
        array( 'id' => 'why', 'title' => __( 'Why book direct', 'mde' ), 'fields' => $why ),
        array( 'id' => 'tours', 'title' => __( 'Tours', 'mde' ), 'fields' => $tours ),
        array( 'id' => 'reviews', 'title' => __( 'Reviews', 'mde' ), 'fields' => $kit( 'reviews', __( 'Title', 'mde' ) ) ),
        array( 'id' => 'faq', 'title' => __( 'Questions (FAQ)', 'mde' ), 'fields' => $faq ),
        array( 'id' => 'blog', 'title' => __( 'Travel guides', 'mde' ), 'fields' => $blog ),
        array( 'id' => 'final', 'title' => __( 'Final call to action', 'mde' ), 'fields' => $final ),
        array( 'id' => 'layout', 'title' => __( 'Show, hide and counts', 'mde' ), 'fields' => $layout ),
    );
}

/**
 * Homepage sections that can be shown, hidden and reordered (slug => label).
 */
function tpm9_home_panel_sections() {
    return array(
        'trust'      => __( 'Trust bar', 'mde' ),
        'tours'      => __( 'Tours', 'mde' ),
        'comparison' => __( 'Desert comparison', 'mde' ),
        'why'        => __( 'Why book direct', 'mde' ),
        'story'      => __( 'Our story', 'mde' ),
        'gallery'    => __( 'Photo gallery', 'mde' ),
        'faq'        => __( 'Questions (FAQ)', 'mde' ),
        'reviews'    => __( 'Reviews', 'mde' ),
        'blog'       => __( 'Travel guides', 'mde' ),
        'content'    => __( 'Content from a page', 'mde' ),
        'final'      => __( 'Final call to action', 'mde' ),
    );
}

/**
 * Field id => field definition, for validation.
 */
function tpm9_home_panel_fields_by_id() {
    $map = array();
    foreach ( tpm9_home_panel_schema() as $group ) {
        foreach ( $group['fields'] as $field ) {
            $map[ $field['id'] ] = $field;
        }
    }
    return $map;
}

/**
 * Clean one value the same way the Customizer does for that kind of field.
 */
function tpm9_home_panel_sanitize( $type, $value ) {
    switch ( $type ) {
        case 'textarea':
            return sanitize_textarea_field( (string) $value );
        case 'url':
            return esc_url_raw( (string) $value );
        case 'focus':
            return function_exists( 'tpm9_sanitize_focus' ) ? tpm9_sanitize_focus( (string) $value ) : '';
        case 'link':
            return function_exists( 'tpm9_link_ref_sanitize' ) ? tpm9_link_ref_sanitize( $value ) : '';
        case 'image':
        case 'number':
            return absint( $value );
        case 'toggle':
            return wp_validate_boolean( $value );
        default:
            return sanitize_text_field( (string) $value );
    }
}

/**
 * Current values, as the visitor sees them (copy defaults included).
 */
function tpm9_home_panel_values() {
    $values = array();
    foreach ( tpm9_home_panel_fields_by_id() as $id => $field ) {
        switch ( $field['type'] ) {
            case 'toggle':
                $values[ $id ] = (bool) get_theme_mod( $id, (bool) $field['default'] );
                break;
            case 'number':
                $values[ $id ] = absint( get_theme_mod( $id, (int) $field['default'] ) );
                break;
            case 'image':
                $values[ $id ] = absint( get_theme_mod( $id, 0 ) );
                break;
            case 'focus':
                $values[ $id ] = function_exists( 'tpm9_sanitize_focus' ) ? tpm9_sanitize_focus( (string) get_theme_mod( $id, '' ) ) : '';
                break;
            case 'link':
                $values[ $id ] = function_exists( 'tpm9_link_ref_sanitize' ) ? ( tpm9_link_ref_sanitize( get_theme_mod( $id, '' ) ) ?: null ) : null;
                break;
            default:
                if ( preg_match( '/^mde_story_stat_(\d)_label$/', $id, $m ) ) {
                    $stat_defaults = array( __( 'Tour itineraries', 'mde' ), __( 'Years of experience', 'mde' ), __( 'Destinations', 'mde' ), __( 'Starting price', 'mde' ) );
                    $values[ $id ] = (string) get_theme_mod( $id, $stat_defaults[ (int) $m[1] - 1 ] ?? '' );
                    break;
                }
                $values[ $id ] = function_exists( 'tpm9_mod' ) ? (string) tpm9_mod( $id ) : (string) get_theme_mod( $id, '' );
        }
    }
    return $values;
}

function tpm9_home_panel_can_edit() {
    return current_user_can( 'edit_theme_options' );
}

function tpm9_home_panel_register_routes() {
    register_rest_route( 'tpm9/v1', '/home', array(
        array(
            'methods'             => 'GET',
            'permission_callback' => 'tpm9_home_panel_can_edit',
            'callback'            => static function () {
                return rest_ensure_response( array(
                    'schema'   => tpm9_home_panel_schema(),
                    'values'   => tpm9_home_panel_values(),
                    'order'    => function_exists( 'tpm9_home_section_order' ) ? tpm9_home_section_order() : array_keys( tpm9_home_panel_sections() ),
                    'sections' => tpm9_home_panel_sections(),
                    'mode'     => tpm9_home_panel_mode(),
                ) );
            },
        ),
        array(
            'methods'             => 'POST',
            'permission_callback' => 'tpm9_home_panel_can_edit',
            'callback'            => static function ( WP_REST_Request $request ) {
                $fields = tpm9_home_panel_fields_by_id();
                $input  = $request->get_param( 'values' );
                $saved  = array();
                if ( is_array( $input ) ) {
                    foreach ( $input as $id => $value ) {
                        if ( ! isset( $fields[ $id ] ) ) {
                            continue; // Only known homepage fields can be saved.
                        }
                        set_theme_mod( $id, tpm9_home_panel_sanitize( $fields[ $id ]['type'], $value ) );
                        $saved[] = $id;
                    }
                }
                $order = $request->get_param( 'order' );
                if ( is_array( $order ) && function_exists( 'tpm9_sanitize_home_section_order' ) ) {
                    set_theme_mod( 'mde_home_section_order', tpm9_sanitize_home_section_order( implode( ', ', array_map( 'sanitize_key', $order ) ) ) );
                    $saved[] = 'mde_home_section_order';
                }
                return rest_ensure_response( array(
                    'saved'  => $saved,
                    'values' => tpm9_home_panel_values(),
                    'order'  => function_exists( 'tpm9_home_section_order' ) ? tpm9_home_section_order() : array(),
                ) );
            },
        ),
    ) );
}
add_action( 'rest_api_init', 'tpm9_home_panel_register_routes' );

/**
 * "blocks" when the Home page holds section blocks, otherwise "classic".
 */
function tpm9_home_panel_mode() {
    return function_exists( 'tpm9_home_uses_blocks' ) && tpm9_home_uses_blocks( (int) get_option( 'page_on_front' ) ) ? 'blocks' : 'classic';
}

function tpm9_home_panel_register_layout_route() {
    register_rest_route( 'tpm9/v1', '/home/layout', array(
        'methods'             => 'POST',
        'permission_callback' => static function () {
            $front = (int) get_option( 'page_on_front' );
            return tpm9_home_panel_can_edit() && $front && current_user_can( 'edit_post', $front );
        },
        'args'                => array(
            'action' => array( 'required' => true, 'type' => 'string', 'enum' => array( 'build', 'reset' ) ),
        ),
        'callback'            => static function ( WP_REST_Request $request ) {
            $mode = tpm9_home_switch_layout( $request->get_param( 'action' ) );
            if ( is_wp_error( $mode ) ) {
                return $mode;
            }
            return rest_ensure_response( array( 'mode' => $mode ) );
        },
    ) );
}
add_action( 'rest_api_init', 'tpm9_home_panel_register_layout_route' );

/**
 * Load the panel script on the front page's edit screen only.
 */
function tpm9_home_panel_enqueue() {
    if ( ! tpm9_home_panel_can_edit() ) {
        return;
    }
    $front_id = (int) get_option( 'page_on_front' );
    $post     = get_post();
    if ( ! $front_id || ! $post || (int) $post->ID !== $front_id ) {
        return;
    }
    $handle = 'tpm9-home-panel';
    wp_enqueue_script( $handle, get_theme_file_uri( 'assets/js/home-panel-editor.js' ), array(
        'wp-plugins', 'wp-editor', 'wp-edit-post', 'wp-components', 'wp-element', 'wp-data', 'wp-api-fetch', 'wp-i18n', 'wp-block-editor',
    ), function_exists( 'tpm9_asset_version' ) ? tpm9_asset_version( 'assets/js/home-panel-editor.js' ) : TPM9_THEME_VERSION, true );
    wp_add_inline_script( $handle, 'window.TPM9HomePanel = ' . wp_json_encode( array(
        'frontPageId'  => $front_id,
        'homeUrl'      => home_url( '/' ),
        'customizeUrl' => add_query_arg( array(
            'autofocus[section]' => 'mde_home_sections',
            'url'                => rawurlencode( home_url( '/' ) ),
        ), admin_url( 'customize.php' ) ),
    ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';', 'before' );
}
add_action( 'enqueue_block_editor_assets', 'tpm9_home_panel_enqueue' );
