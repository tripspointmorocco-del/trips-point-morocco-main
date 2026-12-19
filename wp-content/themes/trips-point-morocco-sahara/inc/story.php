<?php
/**
 * Our Story: one source of truth for the homepage story rows.
 *
 * The template part prints the rows from these settings. "Convert to editable blocks" in
 * the block editor turns the same rows into ordinary heading, paragraph, image and link
 * blocks, so the text can be typed straight into the page.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Block array builders shared by the "Convert to editable blocks" serialisers.
 */
function tpm9_blk_leaf( $name, $attrs, $html ) {
    return array( 'blockName' => $name, 'attrs' => $attrs, 'innerBlocks' => array(), 'innerHTML' => $html, 'innerContent' => array( $html ) );
}

function tpm9_blk_group( $attrs, $tag, $inner ) {
    $id      = ! empty( $attrs['anchor'] ) ? ' id="' . esc_attr( $attrs['anchor'] ) . '"' : '';
    $open    = '<' . $tag . $id . ' class="wp-block-group ' . esc_attr( $attrs['className'] ) . '">';
    $content = array( $open );
    foreach ( $inner as $unused ) {
        $content[] = null;
    }
    $content[] = '</' . $tag . '>';
    return array( 'blockName' => 'core/group', 'attrs' => $attrs, 'innerBlocks' => $inner, 'innerHTML' => $open . '</' . $tag . '>', 'innerContent' => $content );
}

/**
 * Story rows from the Customizer / Homepage panel settings.
 *
 * @return array{heading:string,kicker:string,start:int,rows:array<int,array<string,mixed>>}
 */
function tpm9_story_data() {
    $rows = array();

    // Row 1: the main story, with its optional figures.
    $count = tpm9_tour_count();
    $stats = array();
    for ( $i = 1; $i <= 4; $i++ ) {
        $value = trim( (string) get_theme_mod( 'mde_story_stat_' . $i . '_value', '' ) );
        if ( 1 === $i && ( '' === $value || '—' === $value ) && $count > 1 ) {
            $value = number_format_i18n( $count );
        }
        if ( '' === $value || '—' === $value ) {
            continue;
        }
        $stats[] = array( $value, get_theme_mod( 'mde_story_stat_' . $i . '_label', array( __( 'Tour itineraries', 'mde' ), __( 'Years of experience', 'mde' ), __( 'Destinations', 'mde' ), __( 'Starting price', 'mde' ) )[ $i - 1 ] ) );
    }
    $title = trim( (string) tpm9_mod( 'mde_story_title' ) );
    $text  = trim( (string) tpm9_mod( 'mde_story_text' ) );
    if ( '' !== $title || '' !== $text || $stats ) {
        $rows[] = array(
            'title'      => $title,
            'paras'      => preg_split( '/\R{2,}/', $text, -1, PREG_SPLIT_NO_EMPTY ),
            'image'      => absint( get_theme_mod( 'mde_story_image' ) ) ?: tpm9_first_tour_image_id( 1 ),
            'alt'        => trim( (string) get_theme_mod( 'mde_story_alt', '' ) ),
            'mask'       => (int) get_theme_mod( 'mde_story_mask', 1 ),
            'stats'      => $stats,
            'link_label' => trim( (string) get_theme_mod( 'mde_story_link_label', '' ) ),
            'link_url'   => trim( (string) get_theme_mod( 'mde_story_link_url', '' ) ) ?: tpm9_page_url( 'about' ),
        );
    }

    // Rows 2 and up: extra story blocks. A row shows when it has a title or text and is switched on.
    for ( $i = 1; $i <= tpm9_story_more_max(); $i++ ) {
        $key   = 'mde_story_more_' . $i . '_';
        $title = trim( (string) tpm9_mod( $key . 'title' ) );
        $text  = trim( (string) tpm9_mod( $key . 'text' ) );
        if ( ( '' === $title && '' === $text ) || ! get_theme_mod( $key . 'show', true ) ) {
            continue;
        }
        $rows[] = array(
            'title'      => $title,
            'paras'      => preg_split( '/\R{2,}/', $text, -1, PREG_SPLIT_NO_EMPTY ),
            'image'      => absint( get_theme_mod( $key . 'image' ) ) ?: tpm9_first_tour_image_id( $i + 1 ),
            'alt'        => trim( (string) get_theme_mod( $key . 'alt', '' ) ),
            'mask'       => (int) get_theme_mod( $key . 'mask', ( $i % 3 ) + 1 ),
            'stats'      => array(),
            'link_label' => trim( (string) tpm9_mod( $key . 'link_label' ) ),
            'link_url'   => trim( (string) get_theme_mod( $key . 'link_url', '' ) ) ?: tpm9_page_url( 'plan-your-trip' ),
        );
    }

    return array(
        'heading' => trim( (string) tpm9_mod( 'mde_story_heading' ) ),
        'kicker'  => trim( (string) tpm9_mod( 'mde_story_kicker' ) ),
        'start'   => get_theme_mod( 'mde_story_flip', false ) ? 1 : 0, // 1 = first photo on the right.
        'rows'    => $rows,
    );
}

/**
 * The story as ordinary block markup (groups, heading, paragraphs, images, links).
 * Classes match the section's own CSS, so the page looks the same.
 */
function tpm9_story_editable_markup() {
    $data = tpm9_story_data();
    if ( ! $data['rows'] ) {
        return '';
    }

    $leaf  = 'tpm9_blk_leaf';
    $group = 'tpm9_blk_group';
    $heading = static function ( $level, $class, $text, $anchor = '' ) use ( $leaf ) {
        $attrs = array( 'level' => $level, 'className' => $class );
        if ( '' !== $anchor ) {
            $attrs['anchor'] = $anchor;
        }
        if ( 2 === $level ) {
            unset( $attrs['level'] );
        }
        $id = '' !== $anchor ? ' id="' . esc_attr( $anchor ) . '"' : '';
        return $leaf( 'core/heading', $attrs, '<h' . $level . $id . ' class="wp-block-heading ' . esc_attr( $class ) . '">' . esc_html( $text ) . '</h' . $level . '>' );
    };
    $para = static function ( $class, $html ) use ( $leaf ) {
        return $leaf( 'core/paragraph', array( 'className' => $class ), '<p class="' . esc_attr( $class ) . '">' . $html . '</p>' );
    };

    $head = array();
    $head[] = $leaf( 'core/separator', array( 'className' => 'tp-ourstory__rule' ), '<hr class="wp-block-separator has-alpha-channel-opacity tp-ourstory__rule"/>' );
    if ( '' !== $data['kicker'] ) {
        $head[] = $para( 'tp-ourstory__eyebrow', esc_html( $data['kicker'] ) );
    }
    if ( '' !== $data['heading'] ) {
        $head[] = $heading( 2, 'tp-ourstory__title', $data['heading'], 'tp-story-title' );
    }

    $rows = array();
    foreach ( $data['rows'] as $index => $row ) {
        $flip  = 1 === ( $index + $data['start'] ) % 2;
        $mask  = min( 3, max( 1, (int) $row['mask'] ) );
        $inner = array();
        if ( $row['image'] ) {
            $url = wp_get_attachment_image_url( $row['image'], 'large' );
            if ( $url ) {
                $alt = $row['alt'];
                if ( '' === $alt ) {
                    $alt = trim( (string) get_post_meta( $row['image'], '_wp_attachment_image_alt', true ) ) ?: $row['title'];
                }
                $class   = 'tp-ourstory__media tp-ourstory__media--brush-' . $mask;
                $inner[] = $leaf( 'core/image', array( 'id' => (int) $row['image'], 'sizeSlug' => 'large', 'linkDestination' => 'none', 'className' => $class ),
                    '<figure class="wp-block-image size-large ' . $class . '"><img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" class="wp-image-' . (int) $row['image'] . '"/></figure>' );
            }
        }
        $body = array();
        if ( '' !== $row['title'] ) {
            $body[] = $heading( 3, 'tp-ourstory__row-title', $row['title'] );
        }
        foreach ( $row['paras'] as $p ) {
            $body[] = $para( 'tp-ourstory__text', esc_html( trim( $p ) ) );
        }
        if ( '' !== $row['link_label'] ) {
            $body[] = $para( 'tp-ourstory__more', '<a class="tp-ourstory__link" href="' . esc_url( $row['link_url'] ) . '">' . esc_html( $row['link_label'] ) . ' →</a>' );
        }
        $inner[] = $group( array( 'className' => 'tp-ourstory__body' ), 'div', $body );
        $rows[]  = $group( array( 'className' => 'tp-ourstory__row' . ( $flip ? ' tp-ourstory__row--flip' : '' ) ), 'div', $inner );
    }

    $blocks = array(
        $group( array( 'tagName' => 'section', 'className' => 'tp-ourstory' ), 'section', array(
            $group( array( 'className' => 'tp-ourstory__inner' ), 'div', array(
                $group( array( 'className' => 'tp-ourstory__head' ), 'div', $head ),
                $group( array( 'className' => 'tp-ourstory__rows' ), 'div', $rows ),
            ) ),
        ) ),
    );
    return serialize_blocks( $blocks );
}

/**
 * REST: the editable markup for a section, used by "Convert to editable blocks".
 */
function tpm9_story_register_routes() {
    register_rest_route( 'tpm9/v1', '/editable/(?P<section>[a-z-]+)', array(
        'methods'             => 'GET',
        'permission_callback' => static function () {
            return current_user_can( 'edit_pages' );
        },
        'callback'            => static function ( WP_REST_Request $request ) {
            $builders = array(
                'story' => 'tpm9_story_editable_markup',
                'trust' => 'tpm9_trust_editable_markup',
                'why'   => 'tpm9_why_editable_markup',
                'final' => 'tpm9_final_editable_markup',
                'hero'  => 'tpm9_hero_editable_markup',
                'comparison' => 'tpm9_comparison_editable_markup',
                'gallery'    => 'tpm9_gallery_editable_markup',
                'reviews'    => 'tpm9_reviews_editable_markup',
                'faq'        => 'tpm9_faq_editable_markup',
                'tours'      => 'tpm9_tours_editable_markup',
                'blog'       => 'tpm9_blog_editable_markup',
            );
            if ( ! isset( $builders[ $request['section'] ] ) || ! is_callable( $builders[ $request['section'] ] ) ) {
                return new WP_Error( 'tpm9_unknown_section', __( 'This section cannot be converted yet.', 'mde' ), array( 'status' => 404 ) );
            }
            return rest_ensure_response( array( 'markup' => call_user_func( $builders[ $request['section'] ] ) ) );
        },
    ) );
}
add_action( 'rest_api_init', 'tpm9_story_register_routes' );
