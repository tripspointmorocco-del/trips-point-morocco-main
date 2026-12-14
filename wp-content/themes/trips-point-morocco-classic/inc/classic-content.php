<?php
/** Homepage and page fields consumed by the classic PHP templates. */
defined( 'ABSPATH' ) || exit;

function tpm_classic_home_schema() {
    $sections = array(
        'Layout' => array(
            'home_section_order' => array( 'Section order (comma-separated)', 'order' ),
            'show_content' => array( 'Show Additional content', 'toggle' ),
            'classic_home_body' => array( 'Use this Home page’s editor text in Additional content', 'toggle' ),
            'home_content_page' => array( 'Use another page for Additional content', 'page' ),
        ),
        'Hero slideshow' => array(
            'hero_eyebrow' => array( 'Small heading' ),
            'hero_title' => array( 'Main heading' ),
            'hero_accent' => array( 'Accent heading' ),
            'hero_subtitle' => array( 'Description', 'textarea' ),
            'hero_cta' => array( 'First button text' ),
            'hero_cta_url' => array( 'First button link', 'url' ),
            'hero_cta2' => array( 'Second button text' ),
            'hero_cta2_url' => array( 'Second button link', 'url' ),
            'hero_image' => array( 'First slideshow photo', 'image' ),
            'hero_autoplay' => array( 'Play slideshow automatically', 'toggle' ),
            'hero_interval' => array( 'Time per slide (milliseconds)', 'number' ),
            'hero_finder' => array( 'Show tour finder', 'toggle' ),
            'scroll_label' => array( 'Scroll link text' ),
        ),
        'Trust strip' => array( 'trust_heading' => array( 'Section heading for screen readers' ) ),
        'Tours' => array(
            'home_tour_count' => array( 'Tours in each tab', 'number' ),
            'tours_discover_label' => array( 'Browse tours link text' ),
            'tours_request_label' => array( 'Custom itinerary link text' ),
            'tours_request_url' => array( 'Custom itinerary link', 'url' ),
            'show_glance' => array( 'Show At a glance', 'toggle' ),
            'glance_text' => array( 'At a glance description', 'html' ),
        ),
        'Desert comparison' => array(
            'comparison_feature_label' => array( 'First column heading' ),
            'compare_col_1' => array( 'Second column heading' ),
            'compare_col_2' => array( 'Third column heading' ),
            'compare_col_3' => array( 'Fourth column heading' ),
            'comparison_rows' => array( 'Table rows (separate the four cells with |)', 'textarea' ),
        ),
        'Why book with us' => array(),
        'Story' => array(
            'story_text' => array( 'Story text', 'textarea' ),
            'story_image' => array( 'Story photo', 'image' ),
            'story_link_label' => array( 'Story button text' ),
            'story_link_url' => array( 'Story button link', 'url' ),
        ),
        'Gallery' => array(
            'home_gallery_title' => array( 'Heading' ),
            'home_gallery_ids' => array( 'Gallery photos', 'gallery' ),
        ),
        'Reviews' => array( 'home_review_count' => array( 'Number of reviews', 'number' ) ),
        'FAQ' => array(
            'faq_image' => array( 'Side photo', 'image' ),
            'home_faq_count' => array( 'Number of questions', 'number' ),
            'faq_more_text' => array( 'Text after questions' ),
            'faq_more_link' => array( 'WhatsApp link text' ),
        ),
        'Travel guides' => array(
            'home_post_count' => array( 'Number of guides', 'number' ),
            'blog_all_label' => array( 'Browse all guides link text' ),
        ),
        'Final call to action' => array(
            'final_title' => array( 'Heading' ),
            'final_text' => array( 'Description', 'textarea' ),
            'final_label' => array( 'First button text' ),
            'final_url' => array( 'First button link', 'url' ),
            'final_secondary_label' => array( 'Second button text' ),
            'final_secondary_url' => array( 'Second button link', 'url' ),
        ),
    );
    $keys = array(
        'Hero slideshow' => 'hero', 'Trust strip' => 'trust', 'Tours' => 'tours',
        'Desert comparison' => 'comparison', 'Why book with us' => 'why', 'Story' => 'story',
        'Gallery' => 'gallery', 'Reviews' => 'reviews', 'FAQ' => 'faq',
        'Travel guides' => 'blog', 'Final call to action' => 'final',
    );
    foreach ( $keys as $group => $section ) {
        $sections[ $group ] = array( 'show_' . $section => array( 'Show this section', 'toggle' ) ) + $sections[ $group ];
        if ( in_array( $section, array( 'tours', 'comparison', 'why', 'story', 'reviews', 'faq', 'blog' ), true ) ) {
            $head = array( $section . '_kicker' => array( 'Small heading' ), $section . '_title' => array( 'Heading' ) );
            if ( 'story' !== $section ) {
                $head[ $section . '_intro' ] = array( 'Description', 'textarea' );
            }
            $sections[ $group ] = $head + $sections[ $group ];
        }
    }
    for ( $i = 1; $i <= 4; $i++ ) {
        $sections['Hero slideshow'][ 'hero_slide_' . $i . '_image' ] = array( 'Additional photo ' . $i, 'image' );
        $sections['Trust strip'][ 'trust_' . $i . '_title' ] = array( 'Item ' . $i . ' heading' );
        $sections['Trust strip'][ 'trust_' . $i . '_text' ] = array( 'Item ' . $i . ' text' );
        $sections['Why book with us'][ 'why_' . $i . '_title' ] = array( 'Item ' . $i . ' heading' );
        $sections['Why book with us'][ 'why_' . $i . '_text' ] = array( 'Item ' . $i . ' text', 'textarea' );
        $sections['Why book with us'][ 'why_' . $i . '_metric' ] = array( 'Item ' . $i . ' highlight figure' );
        $sections['Story'][ 'story_stat_' . $i . '_label' ] = array( 'Figure ' . $i . ' label' );
        $sections['Story'][ 'story_stat_' . $i . '_value' ] = array( 'Figure ' . $i . ' value' );
    }
    return $sections;
}

function tpm_classic_home_ids() {
    $id = (int) get_option( 'page_on_front' );
    if ( ! $id || 'page' !== get_option( 'show_on_front' ) ) {
        return array();
    }
    $ids = function_exists( 'pll_get_post_translations' ) ? pll_get_post_translations( $id ) : array();
    $ids[] = $id;
    return array_unique( array_map( 'absint', $ids ) );
}

function tpm_classic_post_fields( $id, $key = '_tpm_classic_page' ) {
    $value = get_post_meta( $id, $key, true );
    return is_array( $value ) ? $value : array();
}

function tpm_classic_home_overrides() {
    if ( ! is_front_page() || ! is_page() || post_password_required( get_queried_object_id() ) ) {
        return;
    }
    foreach ( tpm_classic_post_fields( get_queried_object_id(), '_tpm_classic_home' ) as $field => $value ) {
        add_filter( 'theme_mod_mde_' . $field, static function () use ( $value ) {
            return $value;
        } );
    }
}
add_action( 'wp', 'tpm_classic_home_overrides' );

function tpm_classic_crumbs() {
    $crumbs = array( array( __( 'Home', 'mde' ), tpm9_localized_home_url() ) );
    if ( is_singular( 'post' ) ) {
        $crumbs[] = array( __( 'Travel guide', 'mde' ), tpm9_travel_guide_url() );
    }
    $crumbs[] = array( get_the_title(), '' );
    return $crumbs;
}

// Select the original Travel Guide landing for existing pages and translations.
add_filter( 'page_template_hierarchy', static function ( $templates ) {
    $page = get_queried_object();
    if ( ! $page instanceof WP_Post ) {
        return $templates;
    }
    $assigned = get_page_template_slug( $page );
    if ( 'page-no-title' === $assigned ) {
        array_unshift( $templates, 'page-no-title.php' );
        return $templates;
    }
    $original_id = function_exists( 'pll_default_language' ) && function_exists( 'pll_get_post' ) ? pll_get_post( $page->ID, pll_default_language() ) : 0;
    $slug = $original_id ? get_post_field( 'post_name', $original_id ) : $page->post_name;
    if ( in_array( $slug, array( 'travel-guide', 'blogs' ), true ) || 'travel-guide' === $assigned ) {
        array_unshift( $templates, 'page-blog.php' );
    }
    return $templates;
} );

add_filter( 'use_block_editor_for_post_type', '__return_false', 100 );
add_filter( 'use_block_editor_for_post', '__return_false', 100 );
add_action( 'pre_get_posts', static function ( $query ) {
    if ( ! is_admin() && $query->is_main_query() && $query->is_search() ) {
        $query->set( 'post__not_in', array_unique( array_merge( (array) $query->get( 'post__not_in' ), tpm_classic_home_ids() ) ) );
    }
} );
add_action( 'init', static function () {
    register_post_meta( 'page', '_tpm_classic_home', array( 'type' => 'object', 'single' => true, 'show_in_rest' => false, 'revisions_enabled' => true ) );
    foreach ( array( 'page', 'post' ) as $type ) {
        register_post_meta( $type, '_tpm_classic_page', array( 'type' => 'object', 'single' => true, 'show_in_rest' => false, 'revisions_enabled' => true ) );
    }
}, 20 );

add_action( 'wp_enqueue_scripts', static function () {
    tpm9_enqueue_style( 'tpm-classic', 'assets/dist/classic.css', array( 'tpm9-main' ) );
}, 21 );

// Keep the source theme's values and original record IDs on the first switch.
add_action( 'after_switch_theme', static function () {
    $stylesheet = get_stylesheet();
    if ( get_option( 'tpm_classic_imported_' . $stylesheet ) ) {
        return;
    }
    $source = 'trips-point-morocco-sahara';
    $from = (array) get_option( 'theme_mods_' . $source, array() );
    $to = (array) get_option( 'theme_mods_' . $stylesheet, array() );
    if ( $from ) {
        $mapped = (array) ( $to['nav_menu_locations'] ?? array() );
        foreach ( (array) ( $from['nav_menu_locations'] ?? array() ) as $location => $menu ) {
            if ( $menu && ! empty( $mapped[ $location ] ) ) {
                continue;
            }
            $mapped[ $location ] = $menu;
        }
        if ( $mapped ) {
            $to['nav_menu_locations'] = $mapped;
        }
        update_option( 'theme_mods_' . $stylesheet, $to + $from );
    }
    if ( function_exists( 'PLL' ) && isset( PLL()->options['nav_menus'] ) ) {
        $menus = PLL()->options['nav_menus'];
        if ( ! empty( $menus[ $source ] ) && empty( $menus[ $stylesheet ] ) ) {
            $menus[ $stylesheet ] = $menus[ $source ];
            PLL()->options['nav_menus'] = $menus;
        }
    }
    update_option( 'tpm_classic_imported_' . $stylesheet, true, false );
}, 99 );
