<?php
defined( 'ABSPATH' ) || exit;

function tpm_tour_explorer_html( $args = array() ) {
    $per_tab  = absint( $args['perTab'] ?? 0 ) ?: tpm9_display_count( 'mde_home_tour_count', 3 );
    $per_tab  = max( 1, min( 12, $per_tab ) );
    $max_tabs = max( 1, min( 12, absint( $args['maxTabs'] ?? 6 ) ?: 6 ) );
    $archive  = tpm9_tours_archive_url();
    $terms    = taxonomy_exists( 'mde_tour_type' ) ? get_terms( array( 'taxonomy' => 'mde_tour_type', 'hide_empty' => true ) ) : array();
    if ( is_wp_error( $terms ) ) {
        $terms = array();
    }
    $order = array( 'private-desert-tours' => 10, 'shared-desert-tours' => 20, 'private-day-trips' => 30, 'shared-day-trips' => 40, 'day-trips' => 45, 'trekking' => 50 );
    usort( $terms, static function ( $a, $b ) use ( $order ) {
        return ( $order[ $a->slug ] ?? 999 ) <=> ( $order[ $b->slug ] ?? 999 ) ?: strcmp( $a->name, $b->name );
    } );
    $tabs     = array_slice( $terms, 0, $max_tabs );
    $override = trim( (string) ( $args['discoverLabel'] ?? '' ) ) ?: trim( (string) get_theme_mod( 'mde_tours_discover_label', '' ) );
    $format   = trim( (string) get_theme_mod( 'mde_label_discover_all' ) ) ?: __( 'See all %s', 'mde' ); /* translators: %s: tour type name. */
    $base     = array(
        'post_type'      => 'mde_tour',
        'post_status'    => 'publish',
        'posts_per_page' => $per_tab,
        'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC', 'ID' => 'DESC' ),
        'no_found_rows'  => true,
        'fields'         => 'ids',
    );
    $ids = array();
    if ( post_type_exists( 'mde_tour' ) ) {
        if ( $tabs ) {
            foreach ( $tabs as $term ) {
                $ids = array_merge( $ids, get_posts( $base + array( 'tax_query' => array( array( 'taxonomy' => 'mde_tour_type', 'terms' => $term->term_id, 'include_children' => false ) ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
            }
            $ids = array_values( array_unique( $ids ) );
        } else {
            $ids = get_posts( $base );
        }
    }
    $label_for = static function ( $term ) use ( $override, $format ) {
        return '' !== $override ? $override : strtr( $format, array( '%s' => $term->name, '%1$s' => $term->name, '%%' => '%' ) );
    };
    $first   = $tabs ? $tabs[0] : null;
    $all_url = $first ? add_query_arg( 'type', $first->slug, $archive ) : $archive;
    $all_lbl = $first ? $label_for( $first ) : ( $override ?: get_theme_mod( 'mde_label_discover_all_tours', __( 'See all tours', 'mde' ) ) );

    if ( ! $ids && ! current_user_can( 'edit_posts' ) ) {
        return '';
    }

    ob_start();
    if ( count( $tabs ) > 1 && $ids ) {
        echo '<div class="tp-tabs" role="group" aria-label="' . esc_attr( get_theme_mod( 'mde_label_filter_type', __( 'Tour type', 'mde' ) ) ) . '" data-tour-filter>';
        foreach ( $tabs as $i => $term ) {
            printf(
                '<button type="button" class="tp-tabs__tab" aria-pressed="%s" data-filter="%s" data-archive-url="%s" data-archive-label="%s">%s</button>',
                0 === $i ? 'true' : 'false',
                esc_attr( $term->slug ),
                esc_url( add_query_arg( 'type', $term->slug, $archive ) ),
                esc_attr( $label_for( $term ) ),
                esc_html( $term->name )
            );
        }
        echo '</div>';
    }
    if ( $ids ) {
        echo '<div class="tp-grid tp-grid--cards" data-tour-grid data-per-tab="' . esc_attr( (string) $per_tab ) . '" data-initial-filter="' . esc_attr( $first ? $first->slug : 'all' ) . '" data-reveal-group aria-live="polite">';
        foreach ( $ids as $id ) {
            $card_terms = get_the_terms( $id, 'mde_tour_type' );
            $slugs      = $card_terms && ! is_wp_error( $card_terms ) ? wp_list_pluck( $card_terms, 'slug' ) : array();
            echo '<div class="tp-grid__item" data-types="' . esc_attr( implode( ' ', $slugs ) ) . '">';
            tpm9_tour_card( $id );
            echo '</div>';
        }
        echo '</div>';
        if ( ! isset( $args['showActions'] ) || $args['showActions'] ) {
            $request_label = trim( (string) ( $args['requestLabel'] ?? '' ) ) ?: get_theme_mod( 'mde_tours_request_label', __( 'Ask for a custom itinerary', 'mde' ) );
            $request_url   = trim( (string) ( $args['requestUrl'] ?? '' ) ) ?: ( get_theme_mod( 'mde_tours_request_url' ) ?: tpm9_whatsapp_url() );
            echo '<div class="tp-section__actions">';
            echo tpm9_button( $all_lbl, $all_url, 'dark', array( 'icon' => 'arrow-right', 'attrs' => array( 'data-tour-discover' => true ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo tpm9_button( $request_label, $request_url, 'outline' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo '</div>';
        }
    } else {
        tpm9_empty_state( tpm9_mod( 'mde_tours_empty_title' ), tpm9_mod( 'mde_tours_empty_text' ), admin_url( 'post-new.php?post_type=mde_tour' ), get_theme_mod( 'mde_tours_empty_button', __( 'Add a tour', 'mde' ) ) );
    }
    return (string) ob_get_clean();
}
