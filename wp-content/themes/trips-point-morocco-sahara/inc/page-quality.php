<?php
/**
 * Pages that should not reach search engines or visitors as they are (audit Stage 11):
 * WooCommerce pages left behind with WooCommerce off, pages that are still empty (a title,
 * or a shortcode from an old plugin version that prints itself as text), and pages whose
 * text is the setup instruction ("Add answers about pickup…").
 *
 * Nothing is deleted or changed in the data. Each rule stops applying on its own once the
 * page gets real content, so editing a page in WordPress is always enough to bring it back.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Whether a page is one of WooCommerce's pages while WooCommerce is not active.
 *
 * @param int $id Page ID.
 * @return bool
 */
function tpm9_is_commerce_leftover( $id ) {
    if ( class_exists( 'WooCommerce' ) || ! $id ) {
        return false;
    }
    foreach ( array( 'woocommerce_shop_page_id', 'woocommerce_cart_page_id', 'woocommerce_checkout_page_id', 'woocommerce_myaccount_page_id' ) as $option ) {
        if ( (int) get_option( $option ) === (int) $id ) {
            return true;
        }
    }
    return false;
}

/**
 * Why a page is not ready: 'empty', 'instructions' or '' (ready).
 *
 * Empty: fewer than 15 words of text and no working shortcode or dynamic block (both can
 * print a whole page from almost no stored text). Instructions: the page still holds the
 * setup text telling the owner what to write.
 *
 * @param WP_Post|int $post Page.
 * @return string
 */
function tpm9_page_placeholder_kind( $post ) {
    $post = get_post( $post );
    if ( ! $post || 'page' !== $post->post_type || post_password_required( $post ) ) {
        return '';
    }
    $id = (int) $post->ID;
    if ( $id === (int) get_option( 'page_on_front' ) || $id === (int) get_option( 'page_for_posts' ) || tpm9_is_commerce_leftover( $id ) ) {
        return '';
    }
    // Pages the theme builds itself: an assigned template, a page-{slug}.php file, or the
    // guide addresses routed to page-blog.php. Their text comes from the template.
    $template = (string) get_page_template_slug( $post );
    if ( ( '' !== $template && 'default' !== $template )
        || in_array( $post->post_name, array( 'blogs', 'blog', 'travel-guide' ), true )
        || locate_template( array( 'page-' . $post->post_name . '.php', 'page-' . $id . '.php' ) ) ) {
        return '';
    }
    $content = (string) $post->post_content;
    if ( preg_match( '/\b(?:Add answers about|Publish your (?:booking|terms|policies)|Add your (?:exact|real)|Replace this (?:text|page)|Write your (?:answers|terms))\b/i', $content ) ) {
        return 'instructions';
    }
    if ( preg_match_all( '/\[\s*([a-zA-Z0-9_-]+)/', $content, $codes ) ) {
        foreach ( $codes[1] as $code ) {
            if ( shortcode_exists( $code ) ) {
                return '';
            }
        }
    }
    if ( preg_match_all( '/<!--\s+wp:([a-z0-9-]+\/[a-z0-9-]+|[a-z0-9-]+)/', $content, $blocks ) ) {
        $registry = WP_Block_Type_Registry::get_instance();
        foreach ( $blocks[1] as $name ) {
            $name = false === strpos( $name, '/' ) ? 'core/' . $name : $name;
            // The header box is on every page and says nothing about the page's content.
            $type = 'tpm/page-header' === $name ? null : $registry->get_registered( $name );
            if ( $type && $type->is_dynamic() ) {
                return '';
            }
        }
    }
    $text = preg_replace( '/\[[^\]]*\]/', ' ', wp_strip_all_tags( preg_replace( '/<!--.*?-->/s', ' ', $content ) ) );
    return str_word_count( $text ) < 15 ? 'empty' : '';
}

/**
 * Old landing pages, still empty, and where their visitors should go instead.
 * Keys are page slugs; values are tour type slugs ('' = all tours).
 *
 * @return array<string, string>
 */
function tpm9_empty_page_targets() {
    return array(
        'private-morocco-desert-tours'  => 'private-desert-tours-en',
        'shared-marrakech-desert-tours' => 'shared-desert-tours-en',
        'private-marrakech-day-trips'   => 'day-trips-en',
        'shared-marrakech-day-trips'    => 'day-trips-en',
        'excursions'                    => '',
        'booking'                       => '',
    );
}

/**
 * Where an empty old landing page should send visitors, or '' to show it.
 *
 * @param WP_Post $post Page.
 * @return string
 */
function tpm9_empty_page_redirect( $post ) {
    $targets = tpm9_empty_page_targets();
    if ( ! $post instanceof WP_Post || ! isset( $targets[ $post->post_name ] ) || 'empty' !== tpm9_page_placeholder_kind( $post ) ) {
        return '';
    }
    $type = $targets[ $post->post_name ];
    $term = $type ? get_term_by( 'slug', $type, 'mde_tour_type' ) : false;
    $url  = $term && $term->count ? tpm9_tour_type_url( $type ) : '';
    return $url ? $url : (string) get_post_type_archive_link( 'mde_tour' );
}

add_action( 'template_redirect', static function () {
    if ( ! is_page() || is_preview() || ! in_array( $_SERVER['REQUEST_METHOD'] ?? '', array( 'GET', 'HEAD' ), true ) ) {
        return;
    }
    $url = tpm9_empty_page_redirect( get_queried_object() );
    if ( $url && wp_safe_redirect( $url, 301, 'Trips Point Morocco' ) ) {
        exit;
    }
}, 22 );

/**
 * Whether the current request is a page to keep out of search results.
 *
 * @return bool
 */
function tpm9_is_unready_page() {
    if ( ! is_page() ) {
        return false;
    }
    $id = get_queried_object_id();
    return tpm9_is_commerce_leftover( $id ) || '' !== tpm9_page_placeholder_kind( $id );
}

add_filter( 'wp_robots', static function ( $robots ) {
    if ( tpm9_is_unready_page() ) {
        $robots['noindex'] = true;
    }
    return $robots;
} );

add_filter( 'rank_math/frontend/robots', static function ( $robots ) {
    if ( tpm9_is_unready_page() ) {
        $robots['index'] = 'noindex';
    }
    return $robots;
} );

// Same pages out of Rank Math's sitemap.
// Rank Math passes a database row here, not a WP_Post.
add_filter( 'rank_math/sitemap/entry', static function ( $url, $type, $object ) {
    $page = 'post' === $type && is_object( $object ) && 'page' === ( $object->post_type ?? '' ) ? get_post( (int) $object->ID ) : null;
    if ( $page && ( tpm9_is_commerce_leftover( $page->ID ) || '' !== tpm9_page_placeholder_kind( $page ) ) ) {
        return false;
    }
    return $url;
}, 10, 3 );

// And out of WordPress's own sitemap, for when no SEO plugin is active.
add_filter( 'wp_sitemaps_posts_query_args', static function ( $args, $post_type ) {
    if ( 'page' !== $post_type ) {
        return $args;
    }
    $hide = array();
    foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 200, 'suppress_filters' => true ) ) as $page ) {
        if ( tpm9_is_commerce_leftover( $page->ID ) || '' !== tpm9_page_placeholder_kind( $page ) ) {
            $hide[] = $page->ID;
        }
    }
    if ( $hide ) {
        $args['post__not_in'] = array_merge( (array) ( $args['post__not_in'] ?? array() ), $hide );
    }
    return $args;
}, 10, 2 );

/**
 * Pages to finish, for the dashboard setup list: title => edit link.
 *
 * @return array<string, string>
 */
function tpm9_unready_pages() {
    $pages = array();
    foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 200, 'suppress_filters' => true ) ) as $page ) {
        $kind = tpm9_page_placeholder_kind( $page );
        // Empty old landing pages already send visitors on; only real gaps are listed.
        if ( 'instructions' === $kind || ( 'empty' === $kind && ! tpm9_empty_page_redirect( $page ) ) ) {
            $pages[ get_the_title( $page ) ] = (string) get_edit_post_link( $page->ID, 'url' );
        }
    }
    return $pages;
}

// Rank Math keeps built sitemaps until content changes: rebuild them once when these
// rules change, so hidden pages leave the sitemap without the owner saving anything.
add_action( 'init', static function () {
    if ( '11.2' === get_option( 'tpm9_sitemap_rules' ) || ! class_exists( '\\RankMath\\Sitemap\\Cache' ) ) {
        return;
    }
    \RankMath\Sitemap\Cache::invalidate_storage();
    update_option( 'tpm9_sitemap_rules', '11.2', false );
}, 99 );
