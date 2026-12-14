<?php
/**
 * Front-end query filters.
 *
 * Keeps archive filtering, price sorting and blog pagination out of the
 * templates so the same logic applies to every view that needs it.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Read a scalar query-string value safely.
 *
 * @param string $key     Query-string key.
 * @param string $default Default value.
 * @return string
 */
function tpm9_get_query_value( $key, $default = '' ) {
    if ( ! isset( $_GET[ $key ] ) ) {
        return $default;
    }
    return sanitize_text_field( wp_unslash( $_GET[ $key ] ) );
}

function tpm9_get_tour_sort() {
    $sort = sanitize_key( tpm9_get_query_value( 'sort' ) );

    return in_array( $sort, array( 'top_rated', 'price_asc', 'price_desc', 'newest' ), true ) ? $sort : '';
}

/**
 * Apply the tour archive filters to the main query.
 *
 * Supported parameters:
 * - destination (mde_destination slug)
 * - type        (mde_tour_type slug)
 * - min_price   (numeric, compared against _mde_price_num)
 * - sort        (top_rated | price_asc | price_desc | newest)
 *
 * Taxonomy views keep their own term; only price and sorting are applied there.
 *
 * @param WP_Query $query Query object.
 */
function tpm9_archive_filter_query( $query ) {
    if ( is_admin() || ! $query instanceof WP_Query || ! $query->is_main_query() ) {
        return;
    }

    $is_tour_archive = $query->is_post_type_archive( 'tour' );
    $is_tour_tax     = $query->is_tax( array( 'mde_destination', 'mde_tour_type', 'tour_duration' ) );

    if ( ! $is_tour_archive && ! $is_tour_tax ) {
        return;
    }

    $tax_query = (array) $query->get( 'tax_query' );
    $tax_query = array_filter(
        $tax_query,
        static function ( $clause, $key ) {
            return 'relation' === $key || is_array( $clause );
        },
        ARRAY_FILTER_USE_BOTH
    );

    if ( $is_tour_archive ) {
        $page_size = absint( get_theme_mod( 'mde_archive_tour_count', 0 ) );
        $query->set( 'posts_per_page', $page_size ? min( 48, $page_size ) : (int) get_option( 'posts_per_page' ) );

        $destination = sanitize_title( tpm9_get_query_value( 'destination' ) );
        if ( $destination && taxonomy_exists( 'mde_destination' ) ) {
            $tax_query[] = array(
                'taxonomy' => 'mde_destination',
                'field'    => 'slug',
                'terms'    => $destination,
            );
        }

        $duration = sanitize_title( tpm9_get_query_value( 'duration' ) );
        if ( $duration ) {
            $tax_query[] = array( 'taxonomy' => 'tour_duration', 'field' => 'slug', 'terms' => $duration );
        }

        $type = sanitize_title( tpm9_get_query_value( 'type' ) );
        if ( $type && taxonomy_exists( 'mde_tour_type' ) ) {
            $tax_query[] = array(
                'taxonomy' => 'mde_tour_type',
                'field'    => 'slug',
                'terms'    => $type,
            );
        }
    }

    if ( count( $tax_query ) > 1 ) {
        $tax_query['relation'] = 'AND';
    }
    if ( $tax_query ) {
        $query->set( 'tax_query', $tax_query );
    }

    $meta_query = (array) $query->get( 'meta_query' );
    $meta_query = array_filter(
        $meta_query,
        static function ( $clause, $key ) {
            return 'relation' === $key || is_array( $clause );
        },
        ARRAY_FILTER_USE_BOTH
    );

    $min_price = tpm9_price_number( tpm9_get_query_value( 'min_price', '0' ) );
    if ( $min_price > 0 ) {
        // `_mde_price_num` is the parsed number; `_mde_price` is free text ("€195").
        $meta_query[] = array(
            'key'     => '_mde_price_num',
            'value'   => $min_price,
            'compare' => '>=',
            'type'    => 'DECIMAL(12,2)',
        );
    }

    $sort = tpm9_get_tour_sort();

    switch ( $sort ) {
        case 'price_asc':
        case 'price_desc':
            // A named clause keeps price sorting combined with any price filter
            // instead of overwriting the meta query.
            // NOT EXISTS gives a key-scoped LEFT JOIN to order by; the OR keeps
            // tours without a price in the list (they sort as unpriced).
            $meta_query[] = array(
                'relation'   => 'OR',
                'tpm9_price' => array(
                    'key'     => '_mde_price_num',
                    'compare' => 'NOT EXISTS',
                    'type'    => 'DECIMAL(12,2)',
                ),
                array(
                    'key'     => '_mde_price_num',
                    'compare' => 'EXISTS',
                ),
            );
            $query->set( 'orderby', array(
                'tpm9_price' => 'price_asc' === $sort ? 'ASC' : 'DESC',
                'title'      => 'ASC',
            ) );
            break;

        case 'newest':
            $query->set( 'orderby', 'date' );
            $query->set( 'order', 'DESC' );
            break;

        case 'top_rated':
            // NOT EXISTS provides a key-scoped LEFT JOIN for ordering, while
            // the OR includes both rated tours and tours without a mirror yet.
            $meta_query[] = array(
                'relation'    => 'OR',
                'tpm9_rating' => array(
                    'key'     => '_tpm9_rating_avg',
                    'compare' => 'NOT EXISTS',
                    'type'    => 'DECIMAL(3,2)',
                ),
                array(
                    'key'     => '_tpm9_rating_avg',
                    'compare' => 'EXISTS',
                ),
            );
            $query->set( 'orderby', array(
                'tpm9_rating' => 'DESC',
                'date'        => 'DESC',
            ) );
            break;

        default:
            if ( $is_tour_archive && ! $query->get( 'orderby' ) ) {
                $query->set( 'orderby', array( 'menu_order' => 'ASC', 'date' => 'DESC' ) );
            }
            break;
    }

    if ( $meta_query ) {
        // A price filter/sort must combine with existing clauses, not OR with them.
        if ( $min_price > 0 || in_array( $sort, array( 'price_asc', 'price_desc', 'top_rated' ), true ) ) {
            $meta_query['relation'] = 'AND';
        }
        $query->set( 'meta_query', $meta_query );
    }
}
add_action( 'pre_get_posts', 'tpm9_archive_filter_query' );

/**
 * Taxonomy filters available on the dashboard Tours list.
 */
function tpm9_admin_tour_taxonomies() {
    return array_filter(
        array( 'mde_destination', 'mde_tour_type', 'tour_duration' ),
        static function ( $taxonomy ) {
            return is_object_in_taxonomy( 'tour', $taxonomy );
        }
    );
}

/**
 * Render destination and type dropdowns alongside the list's Filter button.
 */
function tpm9_admin_tour_filter_controls( $post_type, $which ) {
    if ( 'tour' !== $post_type || 'top' !== $which ) {
        return;
    }

    foreach ( tpm9_admin_tour_taxonomies() as $taxonomy ) {
        $name = 'tpm9_filter_' . $taxonomy;
        $labels = get_taxonomy( $taxonomy )->labels;

        wp_dropdown_categories(
            array(
                'taxonomy'        => $taxonomy,
                'name'            => $name,
                'id'              => $name,
                'aria_label'      => $labels->singular_name,
                'show_option_all' => $labels->all_items,
                'value_field'     => 'slug',
                'selected'        => sanitize_title( tpm9_get_query_value( $name ) ),
                'orderby'         => 'name',
                'hierarchical'    => is_taxonomy_hierarchical( $taxonomy ),
                'hide_empty'      => false,
            )
        );
    }
}
add_action( 'restrict_manage_posts', 'tpm9_admin_tour_filter_controls', 10, 2 );

/**
 * Apply the selected filters only to the dashboard's main Tours list query.
 */
function tpm9_admin_tour_filter_query( $query ) {
    if ( ! is_admin() || ! $query->is_main_query() || 'tour' !== $query->get( 'post_type' ) ) {
        return;
    }

    $screen = get_current_screen();
    if ( ! $screen || 'edit-mde_tour' !== $screen->id ) {
        return;
    }

    $filters = array();
    foreach ( tpm9_admin_tour_taxonomies() as $taxonomy ) {
        $slug = sanitize_title( tpm9_get_query_value( 'tpm9_filter_' . $taxonomy ) );
        if ( '' !== $slug && '0' !== $slug ) {
            $filters[] = array(
                'taxonomy' => $taxonomy,
                'field'    => 'slug',
                'terms'    => $slug,
            );
        }
    }

    if ( $filters ) {
        $existing = $query->get( 'tax_query' );
        if ( ! empty( $existing ) ) {
            $filters[] = $existing;
        }
        $filters['relation'] = 'AND';
        $query->set( 'tax_query', $filters );
    }
}
add_action( 'pre_get_posts', 'tpm9_admin_tour_filter_query' );

/**
 * Route the extra blog-landing slugs to the one canonical template.
 *
 * `page-blog.php` is the single blog landing template (P3-1). The `/blogs/`
 * and `/travel-guide/` pages keep working through this filter instead of two
 * duplicated template files. A page that has its own template assigned wins.
 *
 * @param string $template Template path selected by WordPress.
 * @return string
 */
function tpm9_blog_page_template_include( $template ) {
    if ( ! is_page() ) {
        return $template;
    }
    if ( get_page_template_slug() ) {
        return $template;
    }
    $object = get_queried_object();
    $slug   = $object instanceof WP_Post ? (string) $object->post_name : '';
    if ( in_array( $slug, array( 'blogs', 'travel-guide' ), true ) ) {
        $canonical = get_template_directory() . '/page-blog.php';
        if ( is_readable( $canonical ) ) {
            return $canonical;
        }
    }
    return $template;
}
add_filter( 'template_include', 'tpm9_blog_page_template_include' );


/**
 * Secondary query used by the blog page templates.
 * Static pages cannot switch their main query to posts without breaking the
 * page template hierarchy, so the blog landing pages use one shared secondary
 * query. Pagination uses the `paged` query argument and therefore works with
 * both plain and pretty permalinks.
 *
 * @return WP_Query
 */
function tpm9_blog_page_query() {
    $paged = max( 1, (int) get_query_var( 'paged' ) );
    $configured_count = max( 1, min( 24, absint( get_theme_mod( 'mde_archive_guide_count', 9 ) ) ) );
    $per_page = max( 1, (int) apply_filters( 'tpm9_blog_posts_per_page', $configured_count ) );

    return new WP_Query( array(
        'post_type'           => 'post',
        'post_status'         => 'publish',
        'posts_per_page'      => $per_page,
        'paged'               => $paged,
        'ignore_sticky_posts' => false,
    ) );
}
