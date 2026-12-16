<?php
/**
 * Blog listing: page header with the category chips.
 *
 * @package TripsPoint
 *
 * @var array $args { query: WP_Query, custom_query: bool, page?: WP_Post }
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$tpm9_q      = isset( $args['query'] ) && $args['query'] instanceof WP_Query ? $args['query'] : $GLOBALS['wp_query'];
$tpm9_page   = ( $args['page'] ?? null ) instanceof WP_Post ? $args['page'] : null;
$tpm9_posts_page = is_home() ? (int) get_option( 'page_for_posts' ) : 0;
$tpm9_cats   = array_slice( array_values( array_filter( get_categories( array( 'hide_empty' => true, 'number' => 9, 'orderby' => 'count', 'order' => 'DESC' ) ), 'tpm9_is_topic_category' ) ), 0, 8 );

$tpm9_filter = '';
if ( count( $tpm9_cats ) > 1 ) {
    $tpm9_filter .= '<nav class="tp-chips" aria-label="' . esc_attr( get_theme_mod( 'mde_ui_guide_categories', __( 'Travel guide categories', 'mde' ) ) ) . '"><ul>';
    $tpm9_filter .= '<li><a href="' . esc_url( tpm9_travel_guide_url() ) . '" aria-current="page">' . esc_html( get_theme_mod( 'mde_blog_all_guides_label', __( 'All guides', 'mde' ) ) ) . '</a></li>';
    foreach ( $tpm9_cats as $tpm9_cat ) {
        $tpm9_filter .= '<li><a href="' . esc_url( get_category_link( $tpm9_cat ) ) . '">' . esc_html( $tpm9_cat->name ) . '</a></li>';
    }
    $tpm9_filter .= '</ul></nav>';
}

tpm9_page_header( array(
    'post'   => $tpm9_page ?: ( $tpm9_posts_page ? get_post( $tpm9_posts_page ) : null ),
    'kicker' => get_theme_mod( 'mde_blog_page_kicker', $tpm9_page ? '' : __( 'Travel guide', 'mde' ) ),
    'title'  => get_theme_mod( 'mde_blog_page_title', $tpm9_page ? get_the_title( $tpm9_page ) : __( 'Plan your Morocco trip', 'mde' ) ),
    'intro'  => esc_html( $tpm9_page && has_excerpt( $tpm9_page ) ? get_the_excerpt( $tpm9_page ) : get_theme_mod( 'mde_blog_page_intro', __( 'Destination guides, desert planning and practical advice from our team.', 'mde' ) ) ),
    'extra'  => $tpm9_filter,
) );
