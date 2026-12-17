<?php
/**
 * Lightweight SEO fallback: meta description and TouristTrip schema. Stands down when an SEO plugin is active.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function tpm9_has_seo_plugin() {
    return defined( 'RANK_MATH_VERSION' ) || defined( 'WPSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'AIOSEO_VERSION' ) || class_exists( 'WPSEO_Options' );
}

/**
 * Whether an SEO plugin already prints structured data. Rank Math only does when its
 * Schema module is on; with it off (as on the live site) the theme's schema is the only one.
 */
function tpm9_seo_plugin_schema() {
    if ( defined( 'WPSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'AIOSEO_VERSION' ) || class_exists( 'WPSEO_Options' ) ) {
        return true;
    }
    return defined( 'RANK_MATH_VERSION' ) && class_exists( 'RankMath\\Helper' ) && \RankMath\Helper::is_module_active( 'rich-snippet' );
}

/**
 * Emit structured data without allowing HTML from editorial fields.
 */
function tpm9_json_ld( $schema ) {
    echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org' ) + $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . '</script>' . "\n";
}

function tpm9_english_editorial() {
    return ! function_exists( 'pll_current_language' ) || ! pll_current_language() || 'en' === pll_current_language();
}

/**
 * Whether an SEO plugin already prints this page's breadcrumb trail as structured data.
 * Yoast, SEOPress and AIOSEO do with their schema; Rank Math only when its own graph holds a
 * BreadcrumbList (its graph is printed in wp_head, before the template shows the trail), so the
 * live site, whose graph has none, gets the theme's trail instead of no trail.
 */
function tpm9_breadcrumb_schema_covered() {
    if ( defined( 'WPSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'AIOSEO_VERSION' ) || class_exists( 'WPSEO_Options' ) ) {
        return true;
    }
    return ! empty( $GLOBALS['tpm9_rank_math_breadcrumbs'] );
}

add_filter( 'rank_math/json_ld', static function ( $data ) {
    foreach ( (array) $data as $entity ) {
        if ( is_array( $entity ) && 'BreadcrumbList' === ( $entity['@type'] ?? '' ) ) {
            $GLOBALS['tpm9_rank_math_breadcrumbs'] = true;
        }
    }
    return $data;
}, 100 );

/**
 * Use the same trail that the template displays.
 */
function tpm9_breadcrumb_schema( $items ) {
    static $emitted = false;
    if ( $emitted || count( $items ) < 2 || ! is_singular() || is_front_page() || is_preview() || post_password_required() || ! tpm9_english_editorial() || tpm9_breadcrumb_schema_covered() ) {
        return;
    }
    $list = array();
    $last = count( $items ) - 1;
    foreach ( array_values( $items ) as $index => list( $label, $url ) ) {
        $list[] = array(
            '@type'    => 'ListItem',
            'position' => $index + 1,
            'name'     => wp_strip_all_tags( $label ),
            'item'     => $index === $last ? wp_get_canonical_url() : esc_url_raw( $url ),
        );
    }
    $emitted = true;
    tpm9_json_ld( array( '@type' => 'BreadcrumbList', 'itemListElement' => $list ) );
}

function tpm9_article_schema() {
    if ( ! is_singular( 'post' ) || is_preview() || post_password_required() || ! tpm9_english_editorial() || tpm9_seo_plugin_schema() ) {
        return;
    }
    $post = get_queried_object();
    $url  = wp_get_canonical_url( $post );
    $data = array(
        '@type'            => 'Article',
        '@id'              => $url . '#article',
        'mainEntityOfPage' => $url,
        'headline'         => wp_strip_all_tags( get_the_title( $post ) ),
        'datePublished'    => get_the_date( DATE_W3C, $post ),
        'dateModified'     => get_the_modified_date( DATE_W3C, $post ),
        'author'           => array(
            '@type' => 'Person',
            'name'  => get_the_author_meta( 'display_name', $post->post_author ),
            'url'   => get_author_posts_url( $post->post_author ),
        ),
    );
    $image = get_the_post_thumbnail_url( $post, 'full' );
    if ( $image ) {
        $data['image'] = array( $image );
    }
    if ( has_excerpt( $post ) ) {
        $data['description'] = wp_strip_all_tags( get_the_excerpt( $post ) );
    }
    tpm9_json_ld( $data );
}
add_action( 'wp_head', 'tpm9_article_schema', 30 );

/**
 * Collect Q&A only from opted-in Details blocks that actually render.
 */
function tpm9_collect_faq_schema( $html, $block ) {
    $style = $block['attrs']['className'] ?? '';
    if ( ! is_singular( array( 'post', 'page' ) ) || ! is_main_query() || ! in_the_loop() || get_the_ID() !== get_queried_object_id() || is_preview() || post_password_required() || ! tpm9_english_editorial() || tpm9_seo_plugin_schema() || ! preg_match( '/(?:^|\s)is-style-travel-faq(?:\s|$)/', $style ) ) {
        return $html;
    }
    if ( preg_match( '~<summary\b[^>]*>(.*?)</summary>(.*)</details>\s*$~is', $html, $parts ) ) {
        $question = trim( html_entity_decode( wp_strip_all_tags( $parts[1] ), ENT_QUOTES, 'UTF-8' ) );
        $answer   = trim( wp_kses_post( $parts[2] ) );
        if ( '' !== $question && '' !== wp_strip_all_tags( $answer, true ) ) {
            $schema = array(
                '@type'          => 'Question',
                'name'           => $question,
                'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $answer ),
            );
            add_filter( 'tpm9_faq_schema_questions', static function ( $questions ) use ( $question, $schema ) {
                $questions[ $question ] = $schema;
                return $questions;
            } );
        }
    }
    return $html;
}
add_filter( 'render_block_core/details', 'tpm9_collect_faq_schema', 10, 2 );

function tpm9_faq_schema() {
    $questions = apply_filters( 'tpm9_faq_schema_questions', array() );
    if ( $questions ) {
        tpm9_json_ld( array( '@type' => 'FAQPage', 'mainEntity' => array_values( $questions ) ) );
    }
}
add_action( 'wp_footer', 'tpm9_faq_schema' );

function tpm9_meta_description() {
    if ( tpm9_has_seo_plugin() ) return;
    $description = '';
    if ( is_singular() ) {
        $post = get_queried_object();
        if ( $post instanceof WP_Post ) {
            $description = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 28, '' );
        }
    } elseif ( is_front_page() ) {
        $description = (string) get_theme_mod( 'mde_hero_subtitle', get_bloginfo( 'description' ) );
    } elseif ( is_home() ) {
        $description = get_bloginfo( 'description' );
    }
    $description = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $description ) ) );
    if ( $description ) echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
}
add_action( 'wp_head', 'tpm9_meta_description', 3 );

/**
 * TouristTrip data for a tour, from the same fields the page shows.
 *
 * @param int $id Tour ID.
 * @return array
 */
function tpm9_tour_schema_data( $id ) {
    $description = has_excerpt( $id )
        ? get_the_excerpt( $id )
        : wp_trim_words( wp_strip_all_tags( strip_shortcodes( get_post_field( 'post_content', $id ) ) ), 40, '' );
    $description = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( strip_shortcodes( $description ) ) ) );
    $schema = array(
        '@type' => 'TouristTrip',
        '@id' => get_permalink( $id ) . '#trip',
        'name' => get_the_title( $id ),
        'description' => $description,
        'url' => get_permalink( $id ),
    );
    if ( has_post_thumbnail( $id ) ) {
        $image = wp_get_attachment_image_url( get_post_thumbnail_id( $id ), 'full' );
        if ( $image ) $schema['image'] = array( $image );
    }

    $style = (string) tpm9_tour_meta( $id, 'private_shared' );
    if ( $style ) $schema['touristType'] = $style;

    $location = (string) tpm9_tour_meta( $id, 'location' );
    if ( $location ) {
        $schema['location'] = array(
            '@type' => 'Place',
            'name'  => $location,
        );
    }

    $itinerary = tpm9_tour_list( $id, 'itinerary' );
    if ( $itinerary ) {
        $items = array();
        foreach ( $itinerary as $index => $line ) {
            $parts = array_map( 'trim', explode( '|', $line, 3 ) );
            $item  = array(
                '@type'    => 'ListItem',
                'position' => $index + 1,
                'name'     => $parts[0] ?: sprintf( tpm9_format_mod( 'mde_label_day', __( 'Day %d', 'mde' ) ), $index + 1 ),
            );
            if ( ! empty( $parts[1] ) ) $item['description'] = $parts[1];
            $items[] = $item;
        }
        $schema['itinerary'] = array(
            '@type'          => 'ItemList',
            'itemListElement'=> $items,
        );
    }

    $price = tpm9_price_number( tpm9_tour_meta( $id, 'price' ) );
    $currency = strtoupper( (string) tpm9_tour_meta( $id, 'currency', 'EUR' ) );
    if ( $price > 0 ) {
        $schema['offers'] = array(
            '@type' => 'Offer',
            'price' => $price,
            'priceCurrency' => preg_match( '/^[A-Z]{3}$/', $currency ) ? $currency : 'EUR',
            // The tour page is where it is booked: never point the offer at the tours list.
            'url' => tpm9_tour_booking_url( $id ) === tpm9_book_url() ? get_permalink( $id ) : tpm9_tour_booking_url( $id ),
        );

        // Only claim availability when the tour data actually exposes it.
        $availability = (string) tpm9_tour_meta( $id, 'availability' );
        if ( $availability ) {
            $schema['offers']['availability'] = preg_match( '#^https?://#i', $availability )
                ? $availability
                : 'https://schema.org/' . ltrim( $availability, '/' );
        }
    }
    $rating = tpm9_tour_rating( $id );
    if ( ! empty( $rating['count'] ) && ! empty( $rating['average'] ) ) {
        $schema['aggregateRating'] = array(
            '@type' => 'AggregateRating',
            'ratingValue' => (float) $rating['average'],
            'reviewCount' => (int) $rating['count'],
            'bestRating' => 5,
            'worstRating' => 1,
        );
    }
    return $schema;
}

function tpm9_tour_schema_wanted() {
    return is_singular( 'mde_tour' ) && ! is_preview() && ! post_password_required() && get_queried_object_id();
}

function tpm9_tour_schema() {
    if ( tpm9_tour_schema_wanted() && ! tpm9_seo_plugin_schema() ) {
        tpm9_json_ld( tpm9_tour_schema_data( get_queried_object_id() ) );
    }
}
add_action( 'wp_head', 'tpm9_tour_schema', 30 );

// With Rank Math's Schema module on, the trip joins Rank Math's own graph instead.
add_filter( 'rank_math/json_ld', static function ( $data ) {
    if ( tpm9_tour_schema_wanted() && is_array( $data ) ) {
        $data['TouristTrip'] = tpm9_tour_schema_data( get_queried_object_id() );
    }
    return $data;
}, 99 );

/* Rank Math corrections ------------------------------------------------------ */

/**
 * Pages are not articles. Rank Math types every page (home, About, Contact, the travel
 * guide) as an Article written by a Person (the admin's user name). Keep the WebPage,
 * give it the type that fits, and drop the article and its author (audit SEO-02).
 */
add_filter( 'rank_math/json_ld', static function ( $data ) {
    if ( ! is_array( $data ) || ! ( is_front_page() || is_page() ) ) {
        return $data;
    }
    $page_type = 'WebPage';
    $slug      = is_page() ? (string) get_post_field( 'post_name', get_queried_object_id() ) : '';
    if ( 'about' === $slug || 0 === strpos( $slug, 'about-' ) ) {
        $page_type = 'AboutPage';
    } elseif ( 'contact' === $slug || 0 === strpos( $slug, 'contact-' ) ) {
        $page_type = 'ContactPage';
    } elseif ( in_array( $slug, array( 'travel-guide', 'blog', 'blogs' ), true ) ) {
        $page_type = 'CollectionPage';
    }
    foreach ( $data as $key => $entity ) {
        $types = isset( $entity['@type'] ) ? (array) $entity['@type'] : array();
        if ( array_intersect( $types, array( 'Article', 'BlogPosting', 'NewsArticle', 'Person' ) ) ) {
            unset( $data[ $key ] );
            continue;
        }
        if ( in_array( 'WebPage', $types, true ) ) {
            unset( $data[ $key ]['author'] );
            if ( ! is_front_page() ) {
                $data[ $key ]['@type'] = $page_type;
            }
        }
    }
    return $data;
}, 100 );

/**
 * Homepage title: "Home - Site" says nothing in search results. Use the hero's one-line
 * description with the site name instead (audit SEO-04). Other titles are left to Rank Math.
 *
 * @param string $title Title from Rank Math.
 * @return string
 */
function tpm9_front_page_title( $title ) {
    $front = (int) get_option( 'page_on_front' );
    if ( ! is_front_page() || ! $front ) {
        return $title;
    }
    $page = trim( wp_strip_all_tags( get_the_title( $front ) ) );
    if ( '' === $page || 0 !== stripos( trim( (string) $title ), $page . ' ' ) || ! in_array( strtolower( $page ), array( 'home', 'homepage', 'home page', 'accueil', 'inicio' ), true ) ) {
        return $title;
    }
    $line = trim( (string) tpm9_mod( 'mde_hero_eyebrow' ) );
    $name = trim( wp_strip_all_tags( get_bloginfo( 'name' ) ) );
    return '' !== $line ? $line . ' – ' . $name : $name;
}
add_filter( 'rank_math/frontend/title', 'tpm9_front_page_title', 20 );
add_filter( 'rank_math/opengraph/facebook/og_title', 'tpm9_front_page_title', 20 );
add_filter( 'rank_math/opengraph/twitter/title', 'tpm9_front_page_title', 20 );

/**
 * Titles over 60 characters lose the end in search results anyway: there, drop the
 * " - Site name" suffix so the page's own words stay visible. Paginated lists get their
 * page number, so page 2 of the travel guide is not a copy of page 1 (audit Stage 11).
 *
 * @param string $title Title from Rank Math.
 * @return string
 */
function tpm9_tidy_title( $title ) {
    $title = (string) $title;
    $paged = max( (int) get_query_var( 'paged' ), (int) tpm9_get_query_value( 'paged' ) );
    if ( $paged > 1 && false === stripos( $title, (string) $paged ) ) {
        /* translators: 1: title, 2: page number. */
        $title = sprintf( __( '%1$s – Page %2$d', 'mde' ), $title, $paged );
    }
    if ( is_front_page() || ( function_exists( 'mb_strlen' ) ? mb_strlen( $title ) : strlen( $title ) ) <= 60 ) {
        return $title;
    }
    $name = trim( wp_strip_all_tags( get_bloginfo( 'name' ) ) );
    foreach ( array( ' - ', ' – ', ' — ', ' | ' ) as $sep ) {
        $suffix = $sep . $name;
        if ( '' !== $name && strlen( $title ) > strlen( $suffix ) && 0 === strcasecmp( substr( $title, -strlen( $suffix ) ), $suffix ) ) {
            return substr( $title, 0, -strlen( $suffix ) );
        }
    }
    return $title;
}
add_filter( 'rank_math/frontend/title', 'tpm9_tidy_title', 30 );

/**
 * Category archives without a description get one from the category itself.
 *
 * @param string $description Description from Rank Math.
 * @return string
 */
function tpm9_category_description( $description ) {
    if ( ! is_category() || '' !== trim( (string) $description ) ) {
        return $description;
    }
    $term = get_queried_object();
    $text = $term instanceof WP_Term ? trim( wp_strip_all_tags( term_description( $term ) ) ) : '';
    if ( '' === $text && $term instanceof WP_Term ) {
        /* translators: %s: category name. */
        $text = sprintf( __( '%s: Morocco travel guides from our team in Marrakech, with routes, timings and what to check before you book.', 'mde' ), $term->name );
    }
    return wp_html_excerpt( $text, 158, '…' );
}
add_filter( 'rank_math/frontend/description', 'tpm9_category_description', 20 );
