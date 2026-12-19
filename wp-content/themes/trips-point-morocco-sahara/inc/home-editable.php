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

/**
 * The comparison table markup. One source for the template part and the editable block, so the
 * two cannot drift. The cells carry data-label for the phone card layout.
 *
 * @param array<int,array<int,string>> $rows Rows: feature, then one value per column.
 * @param string[]                     $cols Column headings.
 */
function tpm9_comparison_table_html( $rows, $cols ) {
    $html  = '<div class="tp-compare"><table class="tp-compare__table">';
    $html .= '<caption class="screen-reader-text">' . esc_html( tpm9_mod( 'mde_comparison_title' ) ) . '</caption>';
    $html .= '<thead><tr><th scope="col">' . esc_html( get_theme_mod( 'mde_comparison_feature_label', __( 'Compare', 'mde' ) ) ) . '</th>';
    foreach ( $cols as $col ) {
        $html .= '<th scope="col">' . esc_html( $col ) . '</th>';
    }
    $html .= '</tr></thead><tbody>';
    foreach ( $rows as $row ) {
        $html .= '<tr><th scope="row">' . esc_html( $row[0] ?? '' ) . '</th>';
        for ( $c = 1; $c <= 3; $c++ ) {
            $html .= '<td data-label="' . esc_attr( $cols[ $c - 1 ] ?? '' ) . '">' . esc_html( $row[ $c ] ?? '' ) . '</td>';
        }
        $html .= '</tr>';
    }
    return $html . '</tbody></table></div>';
}

/**
 * Section heading blocks (kicker, title, intro) in the same wrapper tpm9_section_head() prints.
 */
function tpm9_head_blocks( $kicker, $title, $intro, $anchor, $extra_class = '', $aside_html = '' ) {
    $text = array();
    if ( '' !== trim( (string) $kicker ) ) {
        $text[] = tpm9_blk_para( 'tp-kicker', esc_html( trim( $kicker ) ) );
    }
    if ( '' !== trim( (string) $title ) ) {
        $text[] = tpm9_blk_heading( 2, 'tp-section-head__title', esc_html( trim( $title ) ), $anchor );
    }
    if ( '' !== trim( (string) $intro ) ) {
        $text[] = tpm9_blk_para( 'tp-section-head__intro', esc_html( trim( $intro ) ) );
    }
    if ( ! $text ) {
        return null;
    }
    $parts = array( tpm9_blk_group( array( 'className' => 'tp-section-head__text' ), 'div', $text ) );
    if ( '' !== trim( (string) $aside_html ) ) {
        $parts[] = tpm9_blk_group( array( 'className' => 'tp-section-head__aside' ), 'div', array( tpm9_blk_leaf( 'core/html', array(), $aside_html ) ) );
    }
    return tpm9_blk_group( array( 'tagName' => 'header', 'className' => trim( 'tp-section-head tp-section-head--start ' . $extra_class ) ), 'header', $parts );
}

/**
 * Desert comparison: heading blocks plus the table in an HTML block (edit the cells there; the
 * table keeps its phone card layout).
 */
function tpm9_comparison_editable_markup() {
    $rows = tpm9_ref_comparison_rows();
    if ( ! $rows ) {
        return '';
    }
    $cols = array(
        get_theme_mod( 'mde_compare_col_1', 'Merzouga' ),
        get_theme_mod( 'mde_compare_col_2', 'Zagora' ),
        get_theme_mod( 'mde_compare_col_3', 'Erg Chigaga' ),
    );
    $inner = array();
    $head  = tpm9_head_blocks( tpm9_mod( 'mde_comparison_kicker' ), tpm9_mod( 'mde_comparison_title' ), tpm9_mod( 'mde_comparison_intro' ), 'tp-compare-title' );
    if ( $head ) {
        $inner[] = $head;
    }
    $inner[] = tpm9_blk_leaf( 'core/html', array(), tpm9_comparison_table_html( $rows, $cols ) );

    return serialize_blocks( array(
        tpm9_blk_group( array( 'tagName' => 'section', 'className' => 'tp-section tp-section--sand' ), 'section', array(
            tpm9_blk_group( array( 'className' => 'tp-container' ), 'div', $inner ),
        ) ),
    ) );
}

/**
 * Photo gallery: a heading and a gallery block with one image block per photo.
 */
function tpm9_gallery_editable_markup() {
    $ids = tpm9_home_gallery_ids();
    if ( ! $ids ) {
        return '';
    }
    $images = array();
    foreach ( $ids as $id ) {
        $url = wp_get_attachment_image_url( $id, 'medium_large' );
        if ( ! $url ) {
            continue;
        }
        $alt      = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
        $images[] = tpm9_blk_leaf( 'core/image', array( 'id' => (int) $id, 'sizeSlug' => 'medium_large', 'linkDestination' => 'none' ),
            '<figure class="wp-block-image size-medium_large"><img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" class="wp-image-' . (int) $id . '"/></figure>' );
    }
    if ( ! $images ) {
        return '';
    }
    $open    = '<figure class="wp-block-gallery has-nested-images columns-default tp-home-gallery">';
    $content = array( $open );
    foreach ( $images as $unused ) {
        $content[] = null;
    }
    $content[] = '</figure>';
    $gallery   = array(
        'blockName'    => 'core/gallery',
        'attrs'        => array( 'linkTo' => 'none', 'imageCrop' => false, 'className' => 'tp-home-gallery' ),
        'innerBlocks'  => $images,
        'innerHTML'    => $open . '</figure>',
        'innerContent' => $content,
    );
    $title = trim( (string) tpm9_mod( 'mde_home_gallery_title' ) ) ?: __( 'Photo gallery', 'mde' );

    return serialize_blocks( array(
        tpm9_blk_group( array( 'tagName' => 'section', 'className' => 'tp-section tp-section--paper', 'anchor' => 'photo-gallery' ), 'section', array(
            tpm9_blk_group( array( 'className' => 'tp-container' ), 'div', array(
                tpm9_blk_group( array( 'tagName' => 'header', 'className' => 'tp-section-head' ), 'header',
                    array( tpm9_blk_heading( 2, 'tp-section-head__title', esc_html( $title ), 'tp-home-gallery-title' ) ) ),
                $gallery,
            ) ),
        ) ),
    ) );
}

/**
 * Paragraphs from plain answer text: blank lines split paragraphs, safe inline HTML is kept.
 *
 * @return array<int,array> Paragraph blocks.
 */
function tpm9_blk_paragraphs( $text ) {
    $out = array();
    foreach ( preg_split( '/\R{2,}/', trim( (string) $text ), -1, PREG_SPLIT_NO_EMPTY ) as $chunk ) {
        $html  = str_replace( array( "\r\n", "\r", "\n" ), '<br>', wp_kses_post( trim( $chunk ) ) );
        $out[] = tpm9_blk_leaf( 'core/paragraph', array(), '<p>' . $html . '</p>' );
    }
    return $out;
}

/**
 * Traveller reviews: the latest approved reviews copied into quote blocks. After converting, the
 * reviews are fixed text on the page and no longer update when new reviews are approved.
 */
function tpm9_reviews_editable_markup() {
    if ( ! post_type_exists( 'mde_tour' ) ) {
        return '';
    }
    $reviews = get_comments( array(
        'status'    => 'approve',
        'number'    => tpm9_display_count( 'mde_home_review_count', 3 ),
        'post_type' => 'mde_tour',
        'meta_key'  => 'mde_rating', // phpcs:ignore WordPress.DB.SlowDBQuery
    ) );
    if ( ! $reviews ) {
        return '';
    }
    $cards = array();
    foreach ( $reviews as $review ) {
        $stars   = max( 1, min( 5, (int) get_comment_meta( $review->comment_ID, 'mde_rating', true ) ) );
        $quote_p = tpm9_blk_leaf( 'core/paragraph', array(), '<p>' . esc_html( wp_trim_words( $review->comment_content, 42 ) ) . '</p>' );
        $quote   = array(
            'blockName'    => 'core/quote',
            'attrs'        => array(),
            'innerBlocks'  => array( $quote_p ),
            'innerHTML'    => '<blockquote class="wp-block-quote"></blockquote>',
            'innerContent' => array( '<blockquote class="wp-block-quote">', null, '</blockquote>' ),
        );
        $caption = '<figcaption><span class="tp-quote__avatar" aria-hidden="true">' . esc_html( mb_strtoupper( mb_substr( $review->comment_author, 0, 1 ) ) ) . '</span>'
            . '<span><strong>' . esc_html( $review->comment_author ) . '</strong><a href="' . esc_url( get_permalink( $review->comment_post_ID ) ) . '">' . esc_html( get_the_title( $review->comment_post_ID ) ) . '</a></span></figcaption>';
        $cards[] = tpm9_blk_group( array( 'className' => 'tp-quote' ), 'div', array(
            tpm9_blk_leaf( 'core/html', array(), tpm9_rating_html( $stars ) ),
            $quote,
            tpm9_blk_leaf( 'core/html', array(), $caption ),
        ) );
    }

    $rating = tpm9_site_rating();
    $head   = tpm9_head_blocks( tpm9_mod( 'mde_reviews_kicker' ), tpm9_mod( 'mde_reviews_title' ), tpm9_mod( 'mde_reviews_intro' ), 'tp-reviews-title',
        '', tpm9_rating_html( (float) $rating['average'], (int) $rating['count'] ) );
    $inner  = array();
    if ( $head ) {
        $inner[] = $head;
    }
    $inner[] = tpm9_blk_group( array( 'className' => 'tp-grid tp-grid--cards' ), 'div', $cards );

    return serialize_blocks( array(
        tpm9_blk_group( array( 'tagName' => 'section', 'className' => 'tp-section tp-section--paper' ), 'section', array(
            tpm9_blk_group( array( 'className' => 'tp-container' ), 'div', $inner ),
        ) ),
    ) );
}

/**
 * FAQ: the general questions copied into details (accordion) blocks. After converting, the
 * questions are typed on the page and no longer follow the FAQ list in the dashboard.
 */
function tpm9_faq_editable_markup() {
    if ( ! post_type_exists( 'mde_faq' ) ) {
        return '';
    }
    $count = tpm9_display_count( 'mde_home_faq_count', 7 );
    $faqs  = get_posts( array(
        'post_type'    => 'mde_faq',
        'numberposts'  => $count + 12,
        'post_status'  => 'publish',
        'has_password' => false,
        'orderby'      => 'menu_order title',
        'order'        => 'ASC',
    ) );
    $faqs = array_slice( tpm9_unique_by_title( $faqs ), 0, $count );
    if ( ! $faqs ) {
        return '';
    }
    $items = array();
    foreach ( $faqs as $faq ) {
        $open  = '<details class="wp-block-details tp-accordion__item" name="tp-home-faq"><summary>' . esc_html( $faq->post_title ) . '</summary>';
        $body  = tpm9_blk_paragraphs( $faq->post_content );
        $cont  = array( $open );
        foreach ( $body as $unused ) {
            $cont[] = null;
        }
        $cont[]  = '</details>';
        $items[] = array(
            'blockName'    => 'core/details',
            'attrs'        => array( 'name' => 'tp-home-faq', 'className' => 'tp-accordion__item' ),
            'innerBlocks'  => $body,
            'innerHTML'    => $open . '</details>',
            'innerContent' => $cont,
        );
    }

    $aside = array();
    $head  = tpm9_head_blocks( tpm9_mod( 'mde_faq_kicker' ), tpm9_mod( 'mde_faq_title' ), tpm9_mod( 'mde_faq_intro' ), 'tp-faq-title' );
    if ( $head ) {
        $aside[] = $head;
    }
    $image = absint( get_theme_mod( 'mde_faq_image' ) );
    $url   = $image ? wp_get_attachment_image_url( $image, 'mde-card' ) : '';
    if ( $url ) {
        $alt     = trim( (string) get_post_meta( $image, '_wp_attachment_image_alt', true ) );
        $aside[] = tpm9_blk_group( array( 'className' => 'tp-split__media' ), 'div', array(
            tpm9_blk_leaf( 'core/image', array( 'id' => $image, 'sizeSlug' => 'mde-card', 'linkDestination' => 'none' ),
                '<figure class="wp-block-image size-mde-card"><img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" class="wp-image-' . $image . '"/></figure>' ),
        ) );
    }
    $wa = tpm9_destination( 'faq_chat', tpm9_whatsapp_chat_url() );
    if ( $wa ) {
        $aside[] = tpm9_blk_para( 'tp-split__more', esc_html( get_theme_mod( 'mde_faq_more_text', __( 'Something else on your mind?', 'mde' ) ) )
            . ' <a href="' . esc_url( $wa ) . '" target="_blank" rel="noopener">' . esc_html( get_theme_mod( 'mde_faq_more_link', __( 'Ask us on WhatsApp', 'mde' ) ) ) . '</a>' );
    }

    return serialize_blocks( array(
        tpm9_blk_group( array( 'tagName' => 'section', 'className' => 'tp-section tp-section--sand' ), 'section', array(
            tpm9_blk_group( array( 'className' => 'tp-container tp-split' ), 'div', array(
                tpm9_blk_group( array( 'className' => 'tp-split__aside' ), 'div', $aside ),
                tpm9_blk_group( array( 'className' => 'tp-accordion' ), 'div', $items ),
            ) ),
        ) ),
    ) );
}

/**
 * Tours by category: heading, optional note and section anchor become blocks. The tabs, the tour
 * cards and the two buttons stay live in the Tour explorer block, so they keep filtering and keep
 * following your tours.
 */
function tpm9_tours_editable_markup() {
    $inner = array();
    $head  = tpm9_head_blocks( tpm9_mod( 'mde_tours_kicker' ), tpm9_mod( 'mde_tours_title' ), tpm9_mod( 'mde_tours_intro' ), 'tp-tours-title' );
    if ( $head ) {
        $inner[] = $head;
    }
    $glance = trim( (string) get_theme_mod( 'mde_glance_text', '' ) );
    if ( $glance && get_theme_mod( 'mde_show_glance', true ) ) {
        $inner[] = tpm9_blk_group( array( 'className' => 'tp-note' ), 'div', tpm9_blk_paragraphs( $glance ) );
    }
    $inner[] = array(
        'blockName'    => 'tpm/tour-explorer',
        'attrs'        => array( 'perTab' => tpm9_display_count( 'mde_home_tour_count', 3 ) ),
        'innerBlocks'  => array(),
        'innerHTML'    => '',
        'innerContent' => array(),
    );

    return serialize_blocks( array(
        tpm9_blk_group( array( 'tagName' => 'section', 'className' => 'tp-section tp-section--paper', 'anchor' => 'tours' ), 'section', array(
            tpm9_blk_group( array( 'className' => 'tp-container' ), 'div', $inner ),
        ) ),
    ) );
}

/**
 * Travel guides: heading and "All travel guides" button become blocks. The post cards stay live in
 * the Latest travel guides block, so new posts keep appearing.
 */
function tpm9_blog_editable_markup() {
    $head  = tpm9_head_blocks( tpm9_mod( 'mde_blog_kicker' ), tpm9_mod( 'mde_blog_title' ), tpm9_mod( 'mde_blog_intro' ), 'tp-blog-title', '',
        tpm9_button( get_theme_mod( 'mde_blog_all_label', __( 'All travel guides', 'mde' ) ), tpm9_destination( 'home_guides', tpm9_travel_guide_url() ), 'text', array( 'icon' => 'arrow-right' ) ) );
    $inner = array();
    if ( $head ) {
        $inner[] = $head;
    }
    $inner[] = array(
        'blockName'    => 'tpm/latest-guides',
        'attrs'        => array( 'count' => tpm9_display_count( 'mde_home_post_count', 3 ) ),
        'innerBlocks'  => array(),
        'innerHTML'    => '',
        'innerContent' => array(),
    );

    return serialize_blocks( array(
        tpm9_blk_group( array( 'tagName' => 'section', 'className' => 'tp-section tp-section--paper' ), 'section', array(
            tpm9_blk_group( array( 'className' => 'tp-container' ), 'div', $inner ),
        ) ),
    ) );
}
