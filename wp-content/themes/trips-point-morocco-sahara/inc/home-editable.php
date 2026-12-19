<?php
/**
 * "Convert to editable blocks" for the homepage hero, "Why book direct" and the final call to action.
 *
 * Each builder prints the same classes as the section's template part, so the page looks the same
 * after the conversion. Text, buttons and the closing artwork become ordinary blocks.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Paragraph holding one or two button links. Links keep the theme's button classes.
 *
 * @param string                              $class   Wrapper class.
 * @param array<int,array{0:string,1:string,2:string,3:bool}> $buttons Label, URL, variant, opens in a new tab.
 */
function tpm9_blk_buttons( $class, $buttons ) {
    $html = '';
    foreach ( $buttons as $b ) {
        if ( '' === trim( (string) $b[0] ) ) {
            continue;
        }
        $html .= '<a class="tp-btn tp-btn--' . esc_attr( $b[2] ) . ' tp-btn--lg" href="' . esc_url( $b[1] ) . '"' . ( ! empty( $b[3] ) ? ' target="_blank" rel="noopener"' : '' ) . '>' . esc_html( $b[0] ) . '</a>';
    }
    if ( '' === $html ) {
        return null;
    }
    return tpm9_blk_leaf( 'core/paragraph', array( 'className' => $class ), '<p class="' . esc_attr( $class ) . '">' . $html . '</p>' );
}

function tpm9_blk_heading( $level, $class, $inner_html, $anchor = '' ) {
    $attrs = array( 'level' => $level, 'className' => $class );
    if ( 2 === $level ) {
        unset( $attrs['level'] );
    }
    if ( '' !== $anchor ) {
        $attrs['anchor'] = $anchor;
    }
    $id = '' !== $anchor ? ' id="' . esc_attr( $anchor ) . '"' : '';
    return tpm9_blk_leaf( 'core/heading', $attrs, '<h' . $level . $id . ' class="wp-block-heading ' . esc_attr( $class ) . '">' . $inner_html . '</h' . $level . '>' );
}

function tpm9_blk_para( $class, $html ) {
    return tpm9_blk_leaf( 'core/paragraph', array( 'className' => $class ), '<p class="' . esc_attr( $class ) . '">' . $html . '</p>' );
}

/**
 * Why book direct: heading block plus one group per reason.
 */
function tpm9_why_editable_markup() {
    $icons = array( 'shield', 'star', 'money', 'whatsapp' );
    $items = array();
    for ( $i = 1; $i <= 4; $i++ ) {
        $title = trim( (string) tpm9_mod( 'mde_why_' . $i . '_title' ) );
        if ( '' === $title ) {
            continue;
        }
        $text   = trim( (string) tpm9_mod( 'mde_why_' . $i . '_text' ) );
        $metric = trim( (string) get_theme_mod( 'mde_why_' . $i . '_metric', '' ) );
        $inner  = array();
        if ( '' !== $metric ) {
            $inner[] = tpm9_blk_para( 'tp-why__metric', esc_html( $metric ) );
        } else {
            $inner[] = tpm9_blk_leaf( 'core/html', array(), '<span class="tp-why__icon">' . tpm9_icon( $icons[ $i - 1 ], 26 ) . '</span>' );
        }
        $inner[] = tpm9_blk_heading( 3, 'tp-why__item-title', esc_html( $title ) );
        if ( '' !== $text ) {
            $inner[] = tpm9_blk_para( 'tp-why__item-text', esc_html( $text ) );
        }
        $items[] = tpm9_blk_group( array( 'className' => 'tp-why__item' ), 'div', $inner );
    }
    if ( ! $items ) {
        return '';
    }

    $head_text = array();
    $kicker    = trim( (string) tpm9_mod( 'mde_why_kicker' ) );
    $title     = trim( (string) tpm9_mod( 'mde_why_title' ) );
    $intro     = trim( (string) tpm9_mod( 'mde_why_intro' ) );
    if ( '' !== $kicker ) {
        $head_text[] = tpm9_blk_para( 'tp-kicker', esc_html( $kicker ) );
    }
    if ( '' !== $title ) {
        $head_text[] = tpm9_blk_heading( 2, 'tp-section-head__title', esc_html( $title ), 'tp-why-title' );
    }
    if ( '' !== $intro ) {
        $head_text[] = tpm9_blk_para( 'tp-section-head__intro', esc_html( $intro ) );
    }

    $container = array();
    if ( $head_text ) {
        $container[] = tpm9_blk_group( array( 'tagName' => 'header', 'className' => 'tp-section-head tp-section-head--start tp-why__head' ), 'header',
            array( tpm9_blk_group( array( 'className' => 'tp-section-head__text' ), 'div', $head_text ) ) );
    }
    $container[] = tpm9_blk_group( array( 'className' => 'tp-why__list' ), 'div', $items );

    return serialize_blocks( array(
        tpm9_blk_group( array( 'tagName' => 'section', 'className' => 'tp-section tp-section--night' ), 'section', array(
            tpm9_blk_group( array( 'className' => 'tp-container tp-why' ), 'div', $container ),
        ) ),
    ) );
}

/**
 * Final call to action: title, text, two buttons and the dune artwork.
 */
function tpm9_final_editable_markup() {
    $title = trim( (string) tpm9_mod( 'mde_final_title' ) );
    $text  = trim( (string) tpm9_mod( 'mde_final_text' ) );
    if ( '' === $title ) {
        return '';
    }
    $inner   = array( tpm9_blk_heading( 2, 'tp-final__title', esc_html( $title ), 'tp-final-title' ) );
    if ( '' !== $text ) {
        $inner[] = tpm9_blk_para( 'tp-final__text', esc_html( $text ) );
    }
    $buttons = tpm9_blk_buttons( 'tp-final__actions', array(
        array( get_theme_mod( 'mde_final_label', __( 'Browse all tours', 'mde' ) ), get_theme_mod( 'mde_final_url' ) ?: tpm9_tours_archive_url(), 'primary', false ),
        array( get_theme_mod( 'mde_final_secondary_label', __( 'Talk to a local expert', 'mde' ) ), get_theme_mod( 'mde_final_secondary_url' ) ?: tpm9_whatsapp_url(), 'light', true ),
    ) );
    if ( $buttons ) {
        $inner[] = $buttons;
    }
    $dunes = '<svg class="tp-final__dunes" viewBox="0 0 1440 220" preserveAspectRatio="none" aria-hidden="true"><path d="M0 160c180-70 330-92 520-48s300 40 470-20 300-58 450 0v128H0z"/><path d="M0 196c240-40 420-44 640-10s420 18 800-24v58H0z"/></svg>';

    return serialize_blocks( array(
        tpm9_blk_group( array( 'tagName' => 'section', 'className' => 'tp-final' ), 'section', array(
            tpm9_blk_group( array( 'className' => 'tp-container tp-final__inner' ), 'div', $inner ),
            tpm9_blk_leaf( 'core/html', array(), $dunes ),
        ) ),
    ) );
}

/**
 * Hero: the slideshow block with its headline, lead and buttons as inner blocks.
 */
function tpm9_hero_editable_markup() {
    $ids = array();
    for ( $i = 1; $i <= 4; $i++ ) {
        $ids[] = absint( get_theme_mod( 'mde_hero_slide_' . $i . '_image' ) );
    }
    array_unshift( $ids, absint( get_theme_mod( 'mde_hero_image' ) ) );
    $ids = array_values( array_unique( array_filter( $ids, 'wp_attachment_is_image' ) ) );
    if ( ! $ids && tpm9_first_tour_image_id( 0 ) ) {
        $ids = array( tpm9_first_tour_image_id( 0 ) );
    }

    $finder  = (bool) get_theme_mod( 'mde_hero_finder', false );
    $inner   = array();
    $eyebrow = trim( (string) tpm9_mod( 'mde_hero_eyebrow' ) );
    $line1   = trim( (string) tpm9_mod( 'mde_hero_title' ) );
    $line2   = trim( (string) tpm9_mod( 'mde_hero_accent' ) );
    $lead    = trim( (string) tpm9_mod( 'mde_hero_subtitle' ) );
    if ( '' !== $eyebrow ) {
        $inner[] = tpm9_blk_para( 'tp-hero__kicker', esc_html( $eyebrow ) );
    }
    $title_html = '<span>' . esc_html( $line1 ) . '</span>' . ( '' !== $line2 ? '<span>' . esc_html( $line2 ) . '</span>' : '' );
    $inner[]    = tpm9_blk_heading( 1, 'tp-hero__title', $title_html, 'tp-hero-title' );
    if ( '' !== $lead ) {
        $inner[] = tpm9_blk_para( 'tp-hero__lead', esc_html( $lead ) );
    }
    if ( ! $finder ) {
        $archive = tpm9_tours_archive_url();
        $buttons = tpm9_blk_buttons( 'tp-hero__actions', array(
            array( tpm9_mod( 'mde_hero_cta' ), tpm9_menu_tour_type_link( get_theme_mod( 'mde_hero_cta_url' ) ?: $archive ) ?: $archive, 'primary', false ),
            array( tpm9_mod( 'mde_hero_cta2' ), get_theme_mod( 'mde_hero_cta2_url' ) ?: tpm9_page_url( 'plan-your-trip' ), 'light', false ),
        ) );
        if ( $buttons ) {
            $inner[] = $buttons;
        }
    }

    $content = array();
    foreach ( $inner as $unused ) {
        $content[] = null;
    }
    $block = array(
        'blockName'    => 'tpm/hero',
        'attrs'        => array(
            'ids'         => $ids,
            'autoplay'    => (bool) get_theme_mod( 'mde_hero_autoplay', true ),
            'interval'    => absint( get_theme_mod( 'mde_hero_interval', 6500 ) ),
            'scrollLabel' => (string) tpm9_mod( 'mde_scroll_label', __( 'Scroll', 'mde' ) ),
            'finder'      => $finder,
        ),
        'innerBlocks'  => $inner,
        'innerHTML'    => '',
        'innerContent' => $content,
    );
    return serialize_blocks( array( $block ) );
}
