<?php
/**
 * Tour reviews: ratings, breakdowns, helpful votes and sorting.
 *
 * Reviews are WordPress comments on tours with an `mde_rating` comment meta.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function tpm9_tour_rating( $post_id ) {
    $post_id = absint( $post_id );
    if ( ! $post_id ) {
        return array( 'average' => 0, 'count' => 0 );
    }

    $cache_key = 'tpm9_tour_rating_' . $post_id;
    $cached    = get_transient( $cache_key );
    if ( is_array( $cached ) && isset( $cached['average'], $cached['count'] ) ) {
        return $cached;
    }

    $comments = get_comments( array(
        'post_id'  => $post_id,
        'status'   => 'approve',
        'type'     => 'comment',
        'meta_key' => 'mde_rating',
        'number'   => 0,
    ) );
    $total = 0;
    $count = 0;
    foreach ( $comments as $comment ) {
        $rating = (int) get_comment_meta( $comment->comment_ID, 'mde_rating', true );
        if ( $rating >= 1 && $rating <= 5 ) {
            $total += $rating;
            $count++;
        }
    }

    $result = array(
        'average' => $count ? round( $total / $count, 1 ) : 0,
        'count'   => $count,
    );

    // Mirror the aggregate onto the tour so the archive can sort by rating
    // with a single meta query instead of re-aggregating comments.
    update_post_meta( $post_id, '_tpm9_rating_avg', $result['average'] );
    update_post_meta( $post_id, '_tpm9_rating_count', $result['count'] );

    set_transient( $cache_key, $result, DAY_IN_SECONDS );
    return $result;
}

/**
 * 5★→1★ rating breakdown for the review summary block.
 *
 * One grouped query (not one query per star, not one per comment) so a tour
 * with 0 or 50+ reviews costs the same. Cached in a transient and flushed with
 * the other rating caches.
 *
 * @param int $post_id Tour post ID.
 * @return array{counts: array<int, int>, total: int, average: float}
 */
function tpm9_review_breakdown( $post_id ) {
    global $wpdb;

    $post_id = absint( $post_id );
    $empty   = array(
        'counts'  => array( 1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0 ),
        'total'   => 0,
        'average' => 0,
    );
    if ( ! $post_id ) {
        return $empty;
    }

    static $memo = array();
    if ( isset( $memo[ $post_id ] ) ) {
        return $memo[ $post_id ];
    }

    $cache_key = 'tpm9_review_breakdown_' . $post_id;
    $cached    = get_transient( $cache_key );
    if ( is_array( $cached ) && isset( $cached['counts'], $cached['total'] ) ) {
        $memo[ $post_id ] = $cached;
        return $cached;
    }

    $rows = $wpdb->get_results( $wpdb->prepare(
        "SELECT CAST(cm.meta_value AS UNSIGNED) AS rating, COUNT(*) AS cnt
         FROM {$wpdb->comments} c
         INNER JOIN {$wpdb->commentmeta} cm
            ON cm.comment_id = c.comment_ID
           AND cm.meta_key = 'mde_rating'
         WHERE c.comment_post_ID = %d
           AND c.comment_approved = '1'
         GROUP BY CAST(cm.meta_value AS UNSIGNED)",
        $post_id
    ) );

    $result = $empty;
    foreach ( (array) $rows as $row ) {
        $rating = (int) $row->rating;
        if ( $rating < 1 || $rating > 5 ) {
            continue;
        }
        $result['counts'][ $rating ] = (int) $row->cnt;
        $result['total']            += (int) $row->cnt;
    }
    if ( $result['total'] > 0 ) {
        $sum = 0;
        foreach ( $result['counts'] as $star => $count ) {
            $sum += $star * $count;
        }
        $result['average'] = round( $sum / $result['total'], 1 );
    }

    set_transient( $cache_key, $result, DAY_IN_SECONDS );
    $memo[ $post_id ] = $result;
    return $result;
}

function tpm9_site_rating() {
    if ( ! post_type_exists( 'mde_tour' ) ) {
        return array( 'average' => 0, 'count' => 0 );
    }

    static $memo = null;
    if ( null !== $memo ) {
        return $memo;
    }

    $cached = get_transient( 'tpm9_site_rating' );
    if ( is_array( $cached ) && isset( $cached['average'], $cached['count'] ) ) {
        $memo = $cached;
        return $memo;
    }

    $comments = get_comments( array(
        'status'    => 'approve',
        'post_type' => 'mde_tour',
        'meta_key'  => 'mde_rating',
        'number'    => 0,
    ) );
    $total = 0;
    $count = 0;
    foreach ( $comments as $comment ) {
        $rating = (int) get_comment_meta( $comment->comment_ID, 'mde_rating', true );
        if ( $rating >= 1 && $rating <= 5 ) {
            $total += $rating;
            $count++;
        }
    }

    $memo = array(
        'average' => $count ? round( $total / $count, 1 ) : 0,
        'count'   => $count,
    );

    set_transient( 'tpm9_site_rating', $memo, DAY_IN_SECONDS );
    return $memo;
}

/**
 * Clear rating caches whenever a review is created, edited, deleted or its
 * status changes. Keeps the aggregate numbers honest without hourly queries.
 *
 * @param int             $comment_id Comment ID.
 * @param WP_Comment|null $comment    Comment object supplied after deletion.
 */
function tpm9_flush_rating_cache( $comment_id, $comment = null ) {
    $comment = $comment instanceof WP_Comment ? $comment : get_comment( $comment_id );
    if ( $comment instanceof WP_Comment ) {
        $post_id = (int) $comment->comment_post_ID;
        delete_transient( 'tpm9_tour_rating_' . $post_id );
        delete_transient( 'tpm9_review_breakdown_' . $post_id );
        // Recompute immediately so the sorting mirror stays accurate.
        if ( 'mde_tour' === get_post_type( $post_id ) ) {
            tpm9_tour_rating( $post_id );
        }
    }
    delete_transient( 'tpm9_site_rating' );
}
add_action( 'comment_post', 'tpm9_flush_rating_cache', 20 );
add_action( 'edit_comment', 'tpm9_flush_rating_cache' );
add_action( 'deleted_comment', 'tpm9_flush_rating_cache', 10, 2 );
add_action( 'wp_set_comment_status', 'tpm9_flush_rating_cache' );

/**
 * "Was this helpful?" vote. One vote per visitor (cookie), additive comment
 * meta only — no companion-plugin dependency.
 * This lightweight, cookie-based counter is non-authoritative and not abuse-proof.
 */
function tpm9_review_helpful_ajax() {
    check_ajax_referer( 'tpm9_helpful', 'nonce' );

    $comment_id = isset( $_POST['comment_id'] ) ? absint( $_POST['comment_id'] ) : 0;
    if ( ! $comment_id || ! get_comment( $comment_id ) || 'approved' !== wp_get_comment_status( $comment_id ) ) {
        wp_send_json_error( array( 'message' => get_theme_mod( 'mde_ui_vote_failed', __( 'Could not record your vote.', 'mde' ) ) ), 400 );
    }

    $cookie = 'tpm9_helpful_' . $comment_id;
    $count  = (int) get_comment_meta( $comment_id, 'tpm9_helpful', true );

    if ( empty( $_COOKIE[ $cookie ] ) ) {
        $count++;
        $saved = update_comment_meta( $comment_id, 'tpm9_helpful', $count );
        if ( ! $saved ) {
            // Degrade: no vote recorded, the UI hides the control.
            wp_send_json_error( array( 'message' => get_theme_mod( 'mde_ui_voting_unavailable', __( 'Voting is unavailable right now.', 'mde' ) ) ), 500 );
        }
        if ( ! headers_sent() ) {
            setcookie( $cookie, '1', time() + MONTH_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
        }
        wp_send_json_success( array( 'count' => $count ) );
    }

    wp_send_json_success( array( 'count' => $count, 'already' => true ) );
}
add_action( 'wp_ajax_tpm9_review_helpful', 'tpm9_review_helpful_ajax' );
add_action( 'wp_ajax_nopriv_tpm9_review_helpful', 'tpm9_review_helpful_ajax' );

/**
 * Languages a review can be written in: code => name. Stored on the review as the
 * `mde_review_lang` comment meta and offered in the tour page's language filter.
 *
 * @return array<string, string>
 */
function tpm9_review_languages() {
    return apply_filters( 'tpm9_review_languages', array(
        'en' => tpm9_mod( 'mde_review_language_en' ),
        'fr' => tpm9_mod( 'mde_review_language_fr' ),
        'es' => tpm9_mod( 'mde_review_language_es' ),
        'de' => tpm9_mod( 'mde_review_language_de' ),
        'it' => tpm9_mod( 'mde_review_language_it' ),
        'nl' => tpm9_mod( 'mde_review_language_nl' ),
        'pt' => tpm9_mod( 'mde_review_language_pt' ),
        'ar' => tpm9_mod( 'mde_review_language_ar' ),
    ) );
}

/**
 * Number of approved reviews of a tour per language, only for languages in use.
 *
 * @param int $post_id Tour post ID.
 * @return array<string, int> Language code => count, in tpm9_review_languages() order.
 */
function tpm9_review_language_counts( $post_id ) {
    global $wpdb;
    static $memo = array();
    $post_id = absint( $post_id );
    if ( isset( $memo[ $post_id ] ) ) {
        return $memo[ $post_id ];
    }
    $rows = $wpdb->get_results( $wpdb->prepare(
        "SELECT cm.meta_value AS lang, COUNT(*) AS cnt
         FROM {$wpdb->comments} c
         INNER JOIN {$wpdb->commentmeta} cm
            ON cm.comment_id = c.comment_ID
           AND cm.meta_key = 'mde_review_lang'
         WHERE c.comment_post_ID = %d
           AND c.comment_approved = '1'
         GROUP BY cm.meta_value",
        $post_id
    ) );
    $found = array();
    foreach ( (array) $rows as $row ) {
        $found[ (string) $row->lang ] = (int) $row->cnt;
    }
    $counts = array();
    foreach ( array_keys( tpm9_review_languages() ) as $code ) {
        if ( ! empty( $found[ $code ] ) ) {
            $counts[ $code ] = $found[ $code ];
        }
    }
    $memo[ $post_id ] = $counts;
    return $counts;
}

/**
 * The review filters requested in the URL (?review_sort=, ?review_rating=, ?review_lang=),
 * validated. Unknown values fall back to "all" / most recent.
 *
 * @return array{sort: string, rating: int, lang: string}
 */
function tpm9_review_filters() {
    // phpcs:disable WordPress.Security.NonceVerification -- read-only listing filters.
    $sort   = isset( $_GET['review_sort'] ) ? sanitize_key( wp_unslash( $_GET['review_sort'] ) ) : 'recent';
    $rating = isset( $_GET['review_rating'] ) ? absint( $_GET['review_rating'] ) : 0;
    $lang   = isset( $_GET['review_lang'] ) ? sanitize_key( wp_unslash( $_GET['review_lang'] ) ) : '';
    // phpcs:enable
    return array(
        'sort'   => in_array( $sort, array( 'recent', 'highest', 'lowest', 'oldest' ), true ) ? $sort : 'recent',
        'rating' => $rating >= 1 && $rating <= 5 ? $rating : 0,
        'lang'   => isset( tpm9_review_languages()[ $lang ] ) ? $lang : '',
    );
}

/**
 * Review sort and filters (rating, language) on the tour page's review list.
 *
 * Hooked to comments_template_query_args, which shapes exactly the query behind the
 * tour's review list. (WP_Comment_Query has no set() method, so a pre_get_comments
 * callback calling $query->set() silently does nothing.)
 *
 * @param array $args WP_Comment_Query arguments built by comments_template().
 * @return array
 */
function tpm9_review_query_args( $args ) {
    if ( is_admin() || ! is_singular( 'mde_tour' ) || (int) ( $args['post_id'] ?? 0 ) !== get_queried_object_id() ) {
        return $args;
    }
    // All of a tour's reviews load at once; the page shows four and "Show more reviews" reveals
    // the rest. WordPress comment paging would count unfiltered reviews and can land a filtered
    // list on an empty page, so it is switched off here.
    unset( $args['number'], $args['offset'] );

    $filters = tpm9_review_filters();
    $meta    = array();
    if ( $filters['rating'] ) {
        $meta[] = array(
            'key'   => 'mde_rating',
            'value' => $filters['rating'],
            'type'  => 'NUMERIC',
        );
    }
    if ( $filters['lang'] ) {
        $meta[] = array(
            'key'   => 'mde_review_lang',
            'value' => $filters['lang'],
        );
    }

    if ( 'highest' === $filters['sort'] || 'lowest' === $filters['sort'] ) {
        $meta['tpm9_rating_order'] = array(
            'key'     => 'mde_rating',
            'compare' => 'EXISTS',
            'type'    => 'NUMERIC',
        );
        $args['orderby'] = array( 'tpm9_rating_order' => 'highest' === $filters['sort'] ? 'DESC' : 'ASC', 'comment_date_gmt' => 'DESC' );
        unset( $args['order'] );
    } else {
        $args['orderby'] = 'comment_date_gmt';
        $args['order']   = 'oldest' === $filters['sort'] ? 'ASC' : 'DESC';
    }

    if ( $meta ) {
        $meta['relation']   = 'AND';
        $args['meta_query'] = $meta; // phpcs:ignore WordPress.DB.SlowDBQuery
    }
    return $args;
}
add_filter( 'comments_template_query_args', 'tpm9_review_query_args' );
