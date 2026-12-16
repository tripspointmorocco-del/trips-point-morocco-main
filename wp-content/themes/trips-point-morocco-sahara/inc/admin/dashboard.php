<?php
/**
 * Trips Point admin dashboard.
 *
 * The Trips Point website and operations dashboard, plus a compact WordPress
 * Dashboard widget.
 *
 * Booking figures are shown only to users who can edit bookings
 * (`edit_tpm_bookings`, granted to administrators and editors).
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

const TPM9_DASHBOARD_SLUG = 'tpm9-dashboard';

/**
 * Register the top-level menu.
 */
function tpm9_dashboard_menu() {
    add_menu_page(
        __( 'Trips Point', 'mde' ),
        __( 'Trips Point', 'mde' ),
        'edit_posts',
        TPM9_DASHBOARD_SLUG,
        'tpm9_dashboard_screen',
        'dashicons-palmtree',
        3
    );
}
add_action( 'admin_menu', 'tpm9_dashboard_menu', 9 );

/**
 * Customizer URL focused on the theme panel.
 *
 * @param string $section Optional section id to open.
 * @return string
 */
function tpm9_customizer_url( $section = '' ) {
    $args = $section ? array( 'autofocus[section]' => $section ) : array( 'autofocus[panel]' => 'mde_panel' );
    return add_query_arg( $args, 'customize.php' );
}

/**
 * Whether the current user may see booking data.
 *
 * @return bool
 */
function tpm9_dashboard_can_see_bookings() {
    return post_type_exists( 'tpm_booking' ) && current_user_can( 'edit_tpm_bookings' );
}

/* Data --------------------------------------------------------------------- */

/**
 * Count bookings matching extra WP_Query args.
 *
 * @param array $args Query args.
 * @return int
 */
function tpm9_dashboard_count_bookings( $args ) {
    $query = new WP_Query( array_merge( array(
        'post_type'              => 'tpm_booking',
        'post_status'            => 'any',
        'posts_per_page'         => 1,
        'fields'                 => 'ids',
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false,
    ), $args ) );
    return (int) $query->found_posts;
}

/**
 * Key figures, cached for five minutes and cleared when a booking changes.
 *
 * @return array{tours:int,month:int,pending:int,revenue:array<string,float>,reviews:int}
 */
function tpm9_dashboard_stats() {
    $cached = get_transient( 'tpm9_dashboard_stats' );
    if ( is_array( $cached ) ) {
        return $cached;
    }

    $month_start = wp_date( 'Y-m-01 00:00:00' );
    $stats       = array(
        'tours'   => post_type_exists( 'mde_tour' ) ? (int) wp_count_posts( 'mde_tour' )->publish : 0,
        'month'   => 0,
        'pending' => 0,
        'revenue' => array(),
        'reviews' => post_type_exists( 'mde_tour' ) ? (int) get_comments( array( 'post_type' => 'mde_tour', 'status' => 'hold', 'count' => true ) ) : 0,
    );

    if ( post_type_exists( 'tpm_booking' ) ) {
        $stats['month']   = tpm9_dashboard_count_bookings( array( 'date_query' => array( array( 'after' => $month_start, 'inclusive' => true ) ) ) );
        $stats['pending'] = tpm9_dashboard_count_bookings( array( 'meta_key' => '_tpm_status', 'meta_value' => 'pending' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery

        $paid = get_posts( array(
            'post_type'      => 'tpm_booking',
            'post_status'    => 'any',
            'posts_per_page' => 500,
            'fields'         => 'ids',
            'date_query'     => array( array( 'after' => $month_start, 'inclusive' => true ) ),
            'meta_query'     => array( array( 'key' => '_tpm_status', 'value' => array( 'paid', 'confirmed' ), 'compare' => 'IN' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
        ) );
        foreach ( $paid as $id ) {
            $currency = strtoupper( (string) get_post_meta( $id, '_tpm_currency', true ) ) ?: 'EUR';
            $stats['revenue'][ $currency ] = ( $stats['revenue'][ $currency ] ?? 0 ) + (float) get_post_meta( $id, '_tpm_total', true );
        }
    }

    set_transient( 'tpm9_dashboard_stats', $stats, 5 * MINUTE_IN_SECONDS );
    return $stats;
}

/**
 * Clear cached figures when bookings, tours or reviews change.
 */
function tpm9_dashboard_flush() {
    delete_transient( 'tpm9_dashboard_stats' );
}
add_action( 'save_post_tpm_booking', 'tpm9_dashboard_flush' );
add_action( 'save_post_mde_tour', 'tpm9_dashboard_flush' );
add_action( 'updated_post_meta', static function ( $meta_id, $post_id, $key ) {
    if ( '_tpm_status' === $key ) {
        tpm9_dashboard_flush();
    }
}, 10, 3 );
add_action( 'transition_comment_status', 'tpm9_dashboard_flush' );
add_action( 'deleted_post', 'tpm9_dashboard_flush' );

/**
 * Bookings for a list.
 *
 * @param string $kind upcoming | recent.
 * @param int    $limit Rows.
 * @return int[]
 */
function tpm9_dashboard_bookings( $kind, $limit = 8 ) {
    $args = array(
        'post_type'      => 'tpm_booking',
        'post_status'    => 'any',
        'posts_per_page' => $limit,
        'fields'         => 'ids',
        'no_found_rows'  => true,
    );
    if ( 'upcoming' === $kind ) {
        $args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
            'relation' => 'AND',
            'date'     => array( 'key' => '_tpm_date', 'value' => array( wp_date( 'Y-m-d' ), wp_date( 'Y-m-d', time() + 14 * DAY_IN_SECONDS ) ), 'compare' => 'BETWEEN', 'type' => 'DATE' ),
            array( 'key' => '_tpm_status', 'value' => array( 'pending', 'paid', 'confirmed' ), 'compare' => 'IN' ),
        );
        $args['orderby'] = array( 'date' => 'ASC' );
    } else {
        $args['orderby'] = 'date';
        $args['order']   = 'DESC';
    }
    return get_posts( $args );
}

/**
 * Pages linked from theme CTAs that do not exist yet.
 *
 * @return array<string, string> slug => label
 */
function tpm9_missing_required_pages() {
    $required = array(
        'about'          => __( 'About Us', 'mde' ),
        'contact'        => __( 'Contact', 'mde' ),
        'travel-guide'   => __( 'Travel Guide', 'mde' ),
        'plan-your-trip' => __( 'Plan Your Trip', 'mde' ),
    );
    $missing = array();
    foreach ( $required as $slug => $label ) {
        if ( ! get_page_by_path( $slug ) ) {
            $missing[ $slug ] = $label;
        }
    }
    // The blog may live on the posts page instead of /travel-guide/.
    if ( isset( $missing['travel-guide'] ) && (int) get_option( 'page_for_posts' ) ) {
        unset( $missing['travel-guide'] );
    }
    return $missing;
}

/**
 * Setup checklist.
 *
 * @return array<int, array{label:string,done:bool,url:string,hint:string}>
 */
function tpm9_dashboard_checklist() {
    $menus   = get_nav_menu_locations();
    $missing = tpm9_missing_required_pages();
    $hero    = false;
    for ( $i = 1; $i <= 4; $i++ ) {
        if ( get_theme_mod( 'mde_hero_slide_' . $i . '_image' ) ) {
            $hero = true;
            break;
        }
    }
    if ( ! $hero && get_theme_mod( 'mde_hero_image' ) ) {
        $hero = true;
    }

    $items = array(
        array(
            'label' => __( 'Add your logo', 'mde' ),
            'done'  => has_custom_logo(),
            'url'   => tpm9_customizer_url( 'title_tagline' ),
            'hint'  => __( 'Shown in the header and on mobile.', 'mde' ),
        ),
        array(
            'label' => __( 'Add a phone or WhatsApp number', 'mde' ),
            'done'  => ! in_array( tpm9_phone_raw(), array( '', '212600000000' ), true ),
            'url'   => tpm9_customizer_url( 'mde_contact' ),
            'hint'  => __( 'Powers every WhatsApp and call button.', 'mde' ),
        ),
        array(
            'label' => __( 'Set a contact email', 'mde' ),
            'done'  => is_email( (string) get_theme_mod( 'mde_email', '' ) ) && false === strpos( (string) get_theme_mod( 'mde_email', '' ), '@example.' ),
            'url'   => tpm9_customizer_url( 'mde_contact' ),
            'hint'  => __( 'Shown in the footer and contact links.', 'mde' ),
        ),
        array(
            'label' => __( 'Choose hero photos', 'mde' ),
            'done'  => $hero,
            'url'   => tpm9_customizer_url( 'mde_hero' ),
            'hint'  => __( 'Without photos the hero uses the first tour image.', 'mde' ),
        ),
        array(
            'label' => __( 'Assign the main menu', 'mde' ),
            'done'  => ! empty( $menus['primary'] ),
            'url'   => admin_url( 'nav-menus.php?action=locations' ),
            'hint'  => __( 'A default menu is shown until you assign one.', 'mde' ),
        ),
        array(
            'label' => __( 'Publish your first tour', 'mde' ),
            'done'  => post_type_exists( 'mde_tour' ) && (int) wp_count_posts( 'mde_tour' )->publish > 0,
            'url'   => post_type_exists( 'mde_tour' ) ? admin_url( 'post-new.php?post_type=mde_tour' ) : admin_url( 'plugins.php' ),
            'hint'  => __( 'Tours appear on the homepage and the tours page.', 'mde' ),
        ),
        array(
            'label' => $missing
                /* translators: %s: comma-separated page names. */
                ? sprintf( __( 'Create the linked pages: %s', 'mde' ), implode( ', ', $missing ) )
                : __( 'Create the pages your buttons link to', 'mde' ),
            'done'  => ! $missing,
            'url'   => admin_url( 'post-new.php?post_type=page' ),
            'hint'  => __( 'Prevents visitors from reaching a missing page.', 'mde' ),
        ),
    );

    $items = array_merge( $items, tpm9_dashboard_content_checks() );

    if ( tpm9_booking_available() && current_user_can( 'manage_options' ) ) {
        $items[] = array(
            'label' => __( 'Set the booking notification email', 'mde' ),
            'done'  => '' !== (string) get_option( 'tpmtours3_booking_email', '' ),
            'url'   => admin_url( 'edit.php?post_type=mde_tour&page=tpmtours3-settings' ),
            'hint'  => __( 'Where new booking requests are sent.', 'mde' ),
        );
    }
    return $items;
}

/**
 * A short list of names for a checklist line: "A, B, C and 2 more".
 *
 * @param string[] $names Names.
 * @return string
 */
function tpm9_dashboard_name_list( $names ) {
    $names = array_values( array_unique( $names ) );
    $shown = array_slice( $names, 0, 3 );
    $more  = count( $names ) - count( $shown );
    /* translators: 1: comma-separated names, 2: number of further items. */
    return $more ? sprintf( __( '%1$s and %2$d more', 'mde' ), implode( ', ', $shown ), $more ) : implode( ', ', $shown );
}

/**
 * Content checks for the setup list: sample text, missing or repeated tour photos, leftover
 * Additional CSS, an unbacked licence claim and editor plugins nothing uses. Each line only
 * appears while there is something to do, so a finished site shows a short list.
 *
 * @return array<int, array{label:string,done:bool,url:string,hint:string}>
 */
function tpm9_dashboard_content_checks() {
    $items = array();
    $tours = post_type_exists( 'mde_tour' ) ? get_posts( array(
        'post_type'        => 'mde_tour',
        'post_status'      => 'publish',
        'numberposts'      => 300,
        'fields'           => 'ids',
        'suppress_filters' => true,
    ) ) : array();

    $sample = array();
    $no_photo = array();
    $covers = array();
    foreach ( $tours as $id ) {
        foreach ( array( 'itinerary', 'included', 'faq' ) as $key ) {
            if ( tpm9_lines( tpm9_tour_meta( $id, $key ) ) && ! tpm9_tour_list( $id, $key ) ) {
                $sample[ $id ] = get_the_title( $id );
            }
        }
        $cover = (int) get_post_thumbnail_id( $id );
        if ( ! $cover && ! array_filter( tpm9_tour_gallery_ids( $id ), 'wp_attachment_is_image' ) ) {
            $no_photo[ $id ] = get_the_title( $id );
        } elseif ( $cover ) {
            $covers[ $cover ][] = get_the_title( $id );
        }
    }
    $shared = array_merge( array(), ...array_values( array_filter( $covers, static function ( $titles ) {
        return count( $titles ) > 1;
    } ) ) );

    if ( $sample ) {
        $items[] = array(
            /* translators: %s: tour names. */
            'label' => sprintf( __( 'Replace the sample itinerary, inclusions or FAQ: %s', 'mde' ), tpm9_dashboard_name_list( $sample ) ),
            'done'  => false,
            'url'   => get_edit_post_link( (int) array_key_first( $sample ), 'url' ),
            'hint'  => __( 'These sections are hidden on the tour page until they hold your real text.', 'mde' ),
        );
    }
    if ( $no_photo ) {
        $items[] = array(
            /* translators: %s: tour names. */
            'label' => sprintf( __( 'Add a photo to: %s', 'mde' ), tpm9_dashboard_name_list( $no_photo ) ),
            'done'  => false,
            'url'   => get_edit_post_link( (int) array_key_first( $no_photo ), 'url' ),
            'hint'  => __( 'Tour cards without a photo show a plain drawing.', 'mde' ),
        );
    }
    if ( $shared ) {
        $items[] = array(
            /* translators: %s: tour names. */
            'label' => sprintf( __( 'Give these tours their own cover photo: %s', 'mde' ), tpm9_dashboard_name_list( $shared ) ),
            'done'  => false,
            'url'   => admin_url( 'edit.php?post_type=mde_tour' ),
            'hint'  => __( 'They use the same featured image, so their cards look alike.', 'mde' ),
        );
    }

    $unready = function_exists( 'tpm9_unready_pages' ) ? tpm9_unready_pages() : array();
    if ( $unready ) {
        $items[] = array(
            /* translators: %s: page titles. */
            'label' => sprintf( __( 'Write these pages: %s', 'mde' ), tpm9_dashboard_name_list( array_keys( $unready ) ) ),
            'done'  => false,
            'url'   => reset( $unready ),
            'hint'  => __( 'They still show setup text or nothing at all, so they are kept out of Google until you do.', 'mde' ),
        );
    }

    $css = trim( (string) wp_get_custom_css() );
    if ( strlen( $css ) > 1024 && current_user_can( 'edit_css' ) ) {
        $items[] = array(
            /* translators: %s: size such as "4 KB". */
            'label' => sprintf( __( 'Additional CSS holds %s of rules', 'mde' ), size_format( strlen( $css ) ) ),
            'done'  => false,
            'url'   => tpm9_customizer_url( 'custom_css' ),
            'hint'  => __( 'Rules there can hide content and override the theme. Ask your developer to move them into the theme.', 'mde' ),
        );
    }

    if ( preg_match( '/licen[cs]ed|registered/i', (string) get_option( 'blogdescription' ) ) ) {
        $items[] = array(
            'label' => __( 'Add your licence number', 'mde' ),
            'done'  => '' !== trim( (string) tpm9_opt( 'license' ) ),
            'url'   => tpm9_dashboard_url( 'website' ),
            'hint'  => __( 'The tagline says the company is licensed; the number shows in the footer so visitors can check it.', 'mde' ),
        );
    }

    if ( current_user_can( 'activate_plugins' ) ) {
        global $wpdb;
        if ( defined( 'UAGB_VER' ) ) {
            $uses = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status IN ('publish','draft','private','future') AND post_content LIKE '%<!-- wp:uagb/%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            if ( ! $uses ) {
                $items[] = array(
                    'label' => __( 'Deactivate Spectra: no page uses its blocks', 'mde' ),
                    'done'  => false,
                    'url'   => admin_url( 'plugins.php' ),
                    'hint'  => __( 'It still loads its code on the site. Reactivate it if you want to build with its blocks.', 'mde' ),
                );
            }
        }
        if ( class_exists( 'Classic_Editor' ) ) {
            $blocks = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status IN ('publish','draft','private','future') AND post_type IN ('post','page','mde_tour') AND post_content LIKE '%<!-- wp:%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            if ( $blocks ) {
                $items[] = array(
                    /* translators: %d: number of posts, pages and tours. */
                    'label' => sprintf( _n( 'Deactivate Classic Editor: %d entry is built with blocks', 'Deactivate Classic Editor: %d entries are built with blocks', $blocks, 'mde' ), $blocks ),
                    'done'  => false,
                    'url'   => admin_url( 'plugins.php' ),
                    'hint'  => __( 'Tours, guides and page headers use the theme’s blocks; Classic Editor shows them as code.', 'mde' ),
                );
            }
        }
    }
    return $items;
}

/* Rendering ---------------------------------------------------------------- */

/**
 * Format a revenue array as "€1,200 + $300".
 *
 * @param array<string, float> $revenue Totals by currency.
 * @return string
 */
function tpm9_dashboard_revenue_text( $revenue ) {
    if ( ! $revenue ) {
        return tpm9_money( 0, 'EUR' );
    }
    $parts = array();
    foreach ( $revenue as $currency => $amount ) {
        $parts[] = tpm9_money( $amount, $currency );
    }
    return implode( ' + ', $parts );
}

/**
 * Status pill.
 *
 * @param string $status Booking status.
 * @return string
 */
function tpm9_dashboard_status( $status ) {
    $status = sanitize_key( $status ) ?: 'pending';
    $labels = array(
        'pending'   => __( 'Pending', 'mde' ),
        'paid'      => __( 'Paid', 'mde' ),
        'confirmed' => __( 'Confirmed', 'mde' ),
        'cancelled' => __( 'Cancelled', 'mde' ),
        'refunded'  => __( 'Refunded', 'mde' ),
        'expired'   => __( 'Expired', 'mde' ),
        'failed'    => __( 'Failed', 'mde' ),
    );
    return '<span class="tpd-status tpd-status--' . esc_attr( $status ) . '">' . esc_html( $labels[ $status ] ?? ucfirst( $status ) ) . '</span>';
}

/**
 * Render a bookings table.
 *
 * @param int[]  $ids   Booking IDs.
 * @param string $empty Empty-state text.
 */
function tpm9_dashboard_booking_table( $ids, $empty ) {
    if ( ! $ids ) {
        echo '<p class="tpd-empty">' . esc_html( $empty ) . '</p>';
        return;
    }
    echo '<div class="tpd-table-wrap"><table class="tpd-table"><thead><tr>';
    foreach ( array( __( 'Date', 'mde' ), __( 'Tour', 'mde' ), __( 'Guest', 'mde' ), __( 'Party', 'mde' ), __( 'Total', 'mde' ), __( 'Status', 'mde' ) ) as $head ) {
        echo '<th scope="col">' . esc_html( $head ) . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ( $ids as $id ) {
        $date    = (string) get_post_meta( $id, '_tpm_date', true );
        $tour_id = (int) get_post_meta( $id, '_tpm_tour_id', true );
        $ts      = $date ? strtotime( $date ) : false;
        $total   = (float) get_post_meta( $id, '_tpm_total', true );
        echo '<tr>';
        echo '<td>' . esc_html( $ts ? wp_date( get_option( 'date_format' ), $ts ) : '—' ) . '</td>';
        echo '<td>' . esc_html( $tour_id ? get_the_title( $tour_id ) : '—' ) . '</td>';
        echo '<td><a href="' . esc_url( get_edit_post_link( $id ) ) . '">' . esc_html( (string) get_post_meta( $id, '_tpm_name', true ) ?: __( '(no name)', 'mde' ) ) . '</a>';
        $ref = (string) get_post_meta( $id, '_tpm_reference', true );
        if ( $ref ) {
            echo '<span class="tpd-sub">' . esc_html( $ref ) . '</span>';
        }
        echo '</td>';
        echo '<td>' . esc_html( number_format_i18n( max( 1, (int) get_post_meta( $id, '_tpm_guests', true ) ) ) ) . '</td>';
        echo '<td>' . esc_html( $total > 0 ? tpm9_money( $total, (string) get_post_meta( $id, '_tpm_currency', true ) ?: 'EUR' ) : '—' ) . '</td>';
        echo '<td>' . tpm9_dashboard_status( (string) get_post_meta( $id, '_tpm_status', true ) ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}

/**
 * Key figure tile.
 *
 * @param string $label Label.
 * @param string $value Display value.
 * @param string $url   Optional link.
 * @param string $note  Optional note under the value.
 * @param string $tone  '' | attention.
 */
function tpm9_dashboard_tile( $label, $value, $url = '', $note = '', $tone = '' ) {
    $tag = $url ? 'a' : 'div';
    printf(
        '<%1$s class="tpd-tile%2$s"%3$s><span class="tpd-tile__label">%4$s</span><strong class="tpd-tile__value">%5$s</strong>%6$s</%1$s>',
        $tag, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed value.
        $tone ? ' tpd-tile--' . esc_attr( $tone ) : '',
        $url ? ' href="' . esc_url( $url ) . '"' : '',
        esc_html( $label ),
        esc_html( $value ),
        $note ? '<span class="tpd-tile__note">' . esc_html( $note ) . '</span>' : ''
    );
}

/**
 * Key figure tiles for the current user.
 */
function tpm9_dashboard_tiles() {
    $stats    = tpm9_dashboard_stats();
    $bookings = tpm9_dashboard_can_see_bookings();
    echo '<div class="tpd-tiles">';
    tpm9_dashboard_tile( __( 'Published tours', 'mde' ), number_format_i18n( $stats['tours'] ), post_type_exists( 'mde_tour' ) ? admin_url( 'edit.php?post_type=mde_tour' ) : '' );
    if ( $bookings ) {
        $list = admin_url( 'edit.php?post_type=tpm_booking' );
        tpm9_dashboard_tile( __( 'Bookings this month', 'mde' ), number_format_i18n( $stats['month'] ), $list );
        tpm9_dashboard_tile(
            __( 'Awaiting payment or reply', 'mde' ),
            number_format_i18n( $stats['pending'] ),
            $list,
            $stats['pending'] ? __( 'Reply within 24 hours', 'mde' ) : __( 'All caught up', 'mde' ),
            $stats['pending'] ? 'attention' : ''
        );
        tpm9_dashboard_tile( __( 'Paid this month', 'mde' ), tpm9_dashboard_revenue_text( $stats['revenue'] ), $list, __( 'Paid and confirmed bookings', 'mde' ) );
    }
    if ( current_user_can( 'moderate_comments' ) ) {
        tpm9_dashboard_tile(
            __( 'Reviews to approve', 'mde' ),
            number_format_i18n( $stats['reviews'] ),
            admin_url( 'edit-comments.php?comment_status=moderated' ),
            '',
            $stats['reviews'] ? 'attention' : ''
        );
    }
    echo '</div>';
}

/**
 * Quick actions.
 */
function tpm9_dashboard_actions() {
    $actions = array();
    if ( post_type_exists( 'mde_tour' ) && current_user_can( 'edit_posts' ) ) {
        $actions[] = array( __( 'Add a tour', 'mde' ), admin_url( 'post-new.php?post_type=mde_tour' ), 'dashicons-plus-alt2' );
    }
    if ( current_user_can( 'edit_posts' ) ) {
        $actions[] = array( __( 'Write a travel guide', 'mde' ), admin_url( 'post-new.php' ), 'dashicons-edit' );
    }
    if ( current_user_can( 'edit_theme_options' ) ) {
        $actions[] = array( __( 'Edit website', 'mde' ), tpm9_dashboard_url( 'website' ), 'dashicons-admin-appearance' );
        $actions[] = array( __( 'Edit menus', 'mde' ), admin_url( 'nav-menus.php' ), 'dashicons-menu-alt' );
    }
    if ( tpm9_booking_available() && current_user_can( 'manage_options' ) ) {
        $actions[] = array( __( 'Booking settings', 'mde' ), admin_url( 'edit.php?post_type=mde_tour&page=tpmtours3-settings' ), 'dashicons-admin-generic' );
    }
    echo '<ul class="tpd-actions">';
    foreach ( $actions as $action ) {
        printf( '<li><a href="%s"><span class="dashicons %s" aria-hidden="true"></span>%s</a></li>', esc_url( $action[1] ), esc_attr( $action[2] ), esc_html( $action[0] ) );
    }
    echo '</ul>';
}

/**
 * Booking activity shared by the overview and the Bookings tab.
 */
function tpm9_dashboard_booking_activity() {
    ?>
    <div class="tpd-main">
        <section class="tpd-card" aria-labelledby="tpd-upcoming">
            <header class="tpd-card__head">
                <h2 id="tpd-upcoming"><?php esc_html_e( 'Departing in the next 14 days', 'mde' ); ?></h2>
            </header>
            <?php tpm9_dashboard_booking_table( tpm9_dashboard_bookings( 'upcoming', 10 ), __( 'No departures in the next two weeks.', 'mde' ) ); ?>
        </section>
        <section class="tpd-card" aria-labelledby="tpd-recent">
            <header class="tpd-card__head">
                <h2 id="tpd-recent"><?php esc_html_e( 'Latest booking requests', 'mde' ); ?></h2>
                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=tpm_booking' ) ); ?>"><?php esc_html_e( 'All bookings', 'mde' ); ?></a>
            </header>
            <?php tpm9_dashboard_booking_table( tpm9_dashboard_bookings( 'recent', 6 ), __( 'Booking requests from the tour pages will appear here.', 'mde' ) ); ?>
        </section>
    </div>
    <?php
}

/**
 * The dashboard screen.
 */
function tpm9_dashboard_screen( $tab = '', $from_pages = false ) {
    if ( ! current_user_can( 'edit_posts' ) ) {
        wp_die( esc_html__( 'You do not have permission to view this page.', 'mde' ) );
    }
    $tabs = tpm9_dashboard_tabs();
    if ( '' === $tab ) {
        $tab = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only navigation.
    }
    if ( ! isset( $tabs[ $tab ] ) ) {
        wp_die( esc_html__( 'You do not have permission to view this section.', 'mde' ), '', array( 'response' => 403 ) );
    }
    ?>
    <div class="wrap tpd tpd--dashboard">
        <header class="tpd-head">
            <h1 class="tpd-title"><?php echo esc_html( $from_pages ? __( 'Site Content', 'mde' ) : __( 'Trips Point Dashboard', 'mde' ) ); ?></h1>
            <a class="button button-secondary" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View site', 'mde' ); ?></a>
        </header>
        <nav class="tpd-tabs" aria-label="<?php esc_attr_e( 'Trips Point sections', 'mde' ); ?>">
            <?php foreach ( $tabs as $key => $label ) : ?>
                <?php $url = $from_pages && 'website' === $key ? tpm9_site_content_url() : tpm9_dashboard_url( $key ); ?>
                <a href="<?php echo esc_url( $url ); ?>" <?php if ( $tab === $key ) : ?>aria-current="page"<?php endif; ?>><?php echo esc_html( $label ); ?></a>
            <?php endforeach; ?>
        </nav>
        <?php
        switch ( $tab ) {
            case 'website':
                tpm9_dashboard_website( $from_pages );
                break;
            case 'visual':
                tpm9_dashboard_visual();
                break;
            case 'content':
                tpm9_dashboard_content();
                break;
            case 'bookings':
                tpm9_dashboard_bookings_screen();
                break;
            case 'settings':
                tpm9_dashboard_settings();
                break;
            default:
                tpm9_dashboard_overview();
        }
        ?>
    </div>
    <?php
}

/**
 * Overview of booking activity and site setup.
 */
function tpm9_dashboard_overview() {
    $checklist = current_user_can( 'edit_theme_options' ) ? tpm9_dashboard_checklist() : array();
    $done      = count( array_filter( wp_list_pluck( $checklist, 'done' ) ) );
    $user      = wp_get_current_user();
    ?>
        <div class="tpd-welcome">
            <h2>
                <?php
                /* translators: %s: user display name. */
                echo esc_html( sprintf( __( 'Hello, %s', 'mde' ), $user->display_name ) );
                ?>
            </h2>
            <p class="tpd-lede"><?php echo esc_html( wp_date( 'l j F Y' ) ); ?></p>
        </div>

        <?php
        foreach ( tpm9_companion_plugin_status() as $plugin ) {
            if ( empty( $plugin['active'] ) ) {
                echo '<div class="tpd-alert">' . esc_html( sprintf(
                    /* translators: %s: plugin name. */
                    __( '%s is not active, so some figures below are unavailable.', 'mde' ),
                    $plugin['name']
                ) ) . '</div>';
            }
        }
        tpm9_dashboard_tiles();
        ?>

        <div class="tpd-grid">
            <div class="tpd-main">
                <section class="tpd-card" aria-labelledby="tpd-actions">
                    <header class="tpd-card__head"><h2 id="tpd-actions"><?php esc_html_e( 'Quick actions', 'mde' ); ?></h2></header>
                    <?php tpm9_dashboard_actions(); ?>
                </section>
                <?php if ( tpm9_dashboard_can_see_bookings() ) : ?>
                    <?php tpm9_dashboard_booking_activity(); ?>
                <?php endif; ?>
            </div>

            <?php if ( $checklist ) : ?>
                <aside class="tpd-side">
                    <section class="tpd-card" aria-labelledby="tpd-setup">
                        <header class="tpd-card__head">
                            <h2 id="tpd-setup"><?php esc_html_e( 'Site setup', 'mde' ); ?></h2>
                            <span class="tpd-count">
                                <?php
                                /* translators: 1: completed steps, 2: total steps. */
                                echo esc_html( sprintf( __( '%1$d of %2$d done', 'mde' ), $done, count( $checklist ) ) );
                                ?>
                            </span>
                        </header>
                        <progress class="tpd-progress" max="<?php echo (int) count( $checklist ); ?>" value="<?php echo (int) $done; ?>"><?php echo (int) $done; ?></progress>
                        <ul class="tpd-checklist">
                            <?php foreach ( $checklist as $item ) : ?>
                                <li class="<?php echo $item['done'] ? 'is-done' : ''; ?>">
                                    <span class="tpd-check" aria-hidden="true"></span>
                                    <div>
                                        <?php if ( $item['done'] ) : ?>
                                            <span class="tpd-checklist__label"><?php echo esc_html( $item['label'] ); ?></span>
                                            <span class="screen-reader-text"><?php esc_html_e( '(done)', 'mde' ); ?></span>
                                        <?php else : ?>
                                            <a class="tpd-checklist__label" href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['label'] ); ?></a>
                                            <span class="tpd-sub"><?php echo esc_html( $item['hint'] ); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </section>
                </aside>
            <?php endif; ?>
        </div>
    <?php
}

/**
 * WordPress Dashboard widget with the key figures and the next departures.
 */
function tpm9_dashboard_widget_register() {
    if ( ! current_user_can( 'edit_posts' ) ) {
        return;
    }
    wp_add_dashboard_widget( 'tpm9_dashboard_widget', __( 'Trips Point at a glance', 'mde' ), 'tpm9_dashboard_widget' );
}
add_action( 'wp_dashboard_setup', 'tpm9_dashboard_widget_register' );

/**
 * Dashboard widget body.
 */
function tpm9_dashboard_widget() {
    echo '<div class="tpd tpd--widget">';
    tpm9_dashboard_tiles();
    if ( tpm9_dashboard_can_see_bookings() ) {
        echo '<h3 class="tpd-widget-title">' . esc_html__( 'Next departures', 'mde' ) . '</h3>';
        tpm9_dashboard_booking_table( tpm9_dashboard_bookings( 'upcoming', 4 ), __( 'No departures in the next two weeks.', 'mde' ) );
    }
    echo '<p class="tpd-widget-foot"><a class="button" href="' . esc_url( admin_url( 'admin.php?page=' . TPM9_DASHBOARD_SLUG ) ) . '">' . esc_html__( 'Open Trips Point', 'mde' ) . '</a></p>';
    echo '</div>';
}

/**
 * Admin styles for the dashboard screen and widget.
 *
 * @param string $hook Current admin page hook.
 */
function tpm9_dashboard_assets( $hook ) {
    if ( ! in_array( $hook, array( 'toplevel_page_' . TPM9_DASHBOARD_SLUG, tpm9_site_content_hook(), 'index.php' ), true ) ) {
        return;
    }
    tpm9_enqueue_style( 'tpm9-admin', 'assets/dist/admin.min.css' );
}
add_action( 'admin_enqueue_scripts', 'tpm9_dashboard_assets' );
