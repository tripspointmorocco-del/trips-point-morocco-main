<?php
/**
 * Plugin Name: Trips Point Catalog Display
 * Description: Public listings, navigation, mobile titles and WhatsApp.
 * Version: 2.5.1
 */
defined( 'ABSPATH' ) || exit;

function tpmcd_pairs( $type ) {
    static $cache = array();
    if ( isset( $cache[ $type ] ) ) {
        return $cache[ $type ];
    }
    $pairs = array( 453 => 47, 460 => 422, 462 => 461 );
    if ( 'mde_tour' === $type ) {
        $pairs = array();
        foreach ( array(
            'private-3-day-marrakech-to-merzouga-desert-tour',
            'atlas-mountains-imlil-day-experience',
            'essaouira-atlantic-coast-day-trip',
            'ait-ben-haddou-ouarzazate-day-trip',
            '2-day-zagora-desert-tour-from-marrakech',
            'shared-3-day-sahara-tour-from-marrakech',
            'fes-to-marrakech-desert-tour-via-sahara',
            '4-day-merzouga-desert-tour',
        ) as $slug ) {
            $first = get_page_by_path( $slug, OBJECT, array( $type ) );
            $second = get_page_by_path( $slug . '-2', OBJECT, array( $type ) );
            if ( $first && $second ) {
                if ( '4-day-merzouga-desert-tour' === $slug ) {
                    $pairs[ $first->ID ] = $second->ID;
                } else {
                    $pairs[ $second->ID ] = $first->ID;
                }
            }
        }
    }
    $cache[ $type ] = array();
    foreach ( $pairs as $copy => $original ) {
        $a = get_post( $copy );
        $b = get_post( $original );
        if ( ! $a || ! $b || $a->post_type !== $type || $b->post_type !== $type ||
            'publish' !== $a->post_status || 'publish' !== $b->post_status || trim( html_entity_decode( $a->post_title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) !== trim( html_entity_decode( $b->post_title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ) {
            continue;
        }
        if ( 'mde_faq' === $type && function_exists( 'pll_get_post_language' ) && pll_get_post_language( $copy ) !== pll_get_post_language( $original ) ) {
            continue;
        }
        $cache[ $type ][ $copy ] = $original;
    }
    return $cache[ $type ];
}

add_action( 'pre_get_posts', static function ( $query ) {
    $type = $query->get( 'post_type' );
    if ( is_admin() || $query->is_singular() || $query->get( 'post__in' ) ||
        ! in_array( $type, array( 'mde_tour', 'mde_faq' ), true ) ) {
        return;
    }
    if ( $query->is_main_query() && $query->is_post_type_archive( 'mde_tour' ) ) {
        $filters = $query->get( 'tax_query' );
        if ( is_array( $filters ) ) {
            foreach ( $filters as &$filter ) {
                if ( 'mde_tour_type' === ( $filter['taxonomy'] ?? '' ) && 'desert-tours' === ( $filter['terms'] ?? '' ) ) {
                    $filter['terms'] = array( 'desert-tours', 'private-desert-tours-en', 'shared-desert-tours-en' );
                }
            }
            unset( $filter );
            $query->set( 'tax_query', $filters );
        }
    }
    $query->set( 'post__not_in', array_merge( (array) $query->get( 'post__not_in' ), array_keys( tpmcd_pairs( $type ) ) ) );
}, 50 );

add_action( 'template_redirect', static function () {
    if ( is_singular( 'mde_tour' ) && ! is_preview() && 'GET' === $_SERVER['REQUEST_METHOD'] && empty( $_GET ) ) {
        $target = tpmcd_pairs( 'mde_tour' )[ get_queried_object_id() ] ?? 0;
        if ( $target && wp_safe_redirect( get_permalink( $target ), 302 ) ) {
            exit;
        }
    }
} );

function tpmcd_url( $label, $url ) {
    $links = array(
        'desert tours' => 'tours/?type=desert-tours',
        'day trips' => 'tours/?type=day-trips-en',
        'trekking' => 'tours/atlas-mountains-imlil-day-experience/',
    );
    $key = strtolower( trim( $label ) );
    if ( isset( $links[ $key ] ) && in_array( untrailingslashit( $url ), array( 'tours', '/tours', home_url( '/tours' ) ), true ) ) {
        return home_url( '/' . $links[ $key ] );
    }
    return $url;
}

add_action( 'wp', static function () {
    if ( is_admin() || ! function_exists( 'tpm9_tour_meta' ) ) {
        return;
    }
    add_filter( 'wp_count_posts', static function ( $counts, $type ) {
        if ( 'mde_tour' === $type && is_front_page() ) {
            $counts = clone $counts;
            $counts->publish = max( 0, $counts->publish - count( tpmcd_pairs( $type ) ) );
        }
        return $counts;
    }, 30, 2 );
    add_filter( 'theme_mod_mde_whatsapp', static function ( $value ) {
        return empty( $value ) || '212600000000' === preg_replace( '/[^0-9]/', '', $value ) ? '212688878684' : $value;
    } );
    add_filter( 'theme_mod_mde_show_floating_whatsapp', '__return_true' );
    add_filter( 'theme_mod_mde_menu_fallback', static function ( $menu ) {
        $lines = explode( "\n", $menu );
        foreach ( $lines as &$line ) {
            $parts = explode( '|', $line, 2 );
            if ( isset( $parts[1] ) ) {
                $line = $parts[0] . '|' . tpmcd_url( $parts[0], trim( $parts[1] ) );
            }
        }
        return implode( "\n", $lines );
    } );
    add_filter( 'nav_menu_link_attributes', static function ( $atts, $item ) {
        if ( isset( $atts['href'] ) ) {
            $atts['href'] = tpmcd_url( $item->title, $atts['href'] );
        }
        return $atts;
    }, 10, 2 );
    add_filter( 'get_post_metadata', static function ( $value, $id, $key ) {
        return '_tpm9_demo_reviews' === $key ? '' : $value;
    }, 10, 3 );
    add_filter( 'get_the_excerpt', static function ( $text, $post ) {
        if ( 'mde_tour' === $post->post_type && false !== stripos( $text, 'editable demo Morocco experience' ) ) {
            return 'View the itinerary, departure dates and inclusions for ' . $post->post_title . '.';
        }
        return $text;
    }, 20, 2 );
    add_filter( 'the_content', static function ( $html ) {
        if ( 'mde_tour' !== get_post_type() ) {
            return $html;
        }
        return str_replace( ' This is editable demo content for the Trips Point Morocco theme. Replace timings, accommodation, meals, pickup rules and policies with your real operational details before accepting customers.', '', $html );
    }, 20 );
    add_action( 'wp_head', static function () {
        echo '<style>.tp-archive-bar{display:none!important}</style>';
        if ( is_singular( 'mde_tour' ) ) {
            echo '<style>@media(max-width:719px){.tpm92-head .tpm92-title{font-size:calc(clamp(1.375rem,6.4vw,2rem) * var(--tp-heading-scale,1));line-height:1.15}}</style>';
        }
    }, 100 );
} );



add_action( 'after_setup_theme', static function () {
    if ( ! function_exists( 'tpm_catalog_hero' ) && function_exists( 'tpm9_tour_card' ) ) {
        require_once __DIR__ . '/inc/catalog-hero.php';
    }
}, 99 );