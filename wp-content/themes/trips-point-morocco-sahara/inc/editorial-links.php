<?php
/** Shared button destinations and optional single-tour overrides. */
defined( 'ABSPATH' ) || exit;

function tpm9_tour_links() {
    return array(
        'quote'       => __( 'Tour — Request a quote', 'mde' ),
        'quote_chat'  => __( 'Tour — Quote WhatsApp', 'mde' ),
        'strip_book'  => __( 'Tour — Booking strip button', 'mde' ),
        'strip_chat'  => __( 'Tour — Booking strip WhatsApp', 'mde' ),
        'prices'      => __( 'Tour — View prices', 'mde' ),
        'mobile_book' => __( 'Tour — Mobile booking button', 'mde' ),
        'tour_chat'   => __( 'Tour — Booking card and mobile WhatsApp', 'mde' ),
        'tour_faq'    => __( 'Tour — FAQ contact link', 'mde' ),
        'directions'  => __( 'Tour — Route directions', 'mde' ),
    );
}

function tpm9_editorial_links() {
    return tpm9_tour_links() + array(
        'home_scroll'  => __( 'Homepage — Hero scroll link', 'mde' ),
        'home_guides'  => __( 'Homepage — All travel guides', 'mde' ),
        'faq_chat'     => __( 'FAQ section — Contact link', 'mde' ),
        'floating'     => __( 'Floating WhatsApp button', 'mde' ),
        'article'      => __( 'Article — Explore tours', 'mde' ),
        'article_chat' => __( 'Standard post — Contact link', 'mde' ),
        'guide_return' => __( 'Empty archive — All guides', 'mde' ),
        'catalog_down' => __( 'Tours archive — Scroll link', 'mde' ),
        'search'       => __( 'Empty search — Browse tours', 'mde' ),
        '404_tours'    => __( '404 — Browse tours', 'mde' ),
        '404_home'     => __( '404 — Homepage', 'mde' ),
        'shop_tours'   => __( 'Inactive shop — Browse tours', 'mde' ),
        'shop_contact' => __( 'Inactive shop — Contact', 'mde' ),
    );
}

// Accept absolute web URLs, local paths and page anchors. Never turn a typo into a different host.
function tpm9_clean_destination( $value ) {
    $value = is_string( $value ) ? trim( $value ) : '';
    if ( '' === $value || preg_match( '/[\s\\\\]/', $value ) ) {
        return '';
    }
    if ( ! preg_match( '~^(?:/(?!/)|#.+)~', $value ) ) {
        if ( ! preg_match( '~^https?://~i', $value ) || ! wp_parse_url( $value, PHP_URL_HOST ) || null !== wp_parse_url( $value, PHP_URL_USER ) ) {
            return '';
        }
    }
    return esc_url_raw( $value, array( 'https', 'http' ) );
}

function tpm9_destination( $key, $fallback ) {
    $url = tpm9_clean_destination( get_theme_mod( 'mde_link_' . $key, '' ) );
    return '' !== $url ? $url : $fallback;
}

function tpm9_register_editorial_links( $manager ) {
    $manager->add_section( 'mde_button_links', array(
        'panel'       => 'mde_panel',
        'title'       => __( 'Button Links', 'mde' ),
        'description' => __( 'Leave blank for the original automatic link. Enter a full URL, /local-path/ or #section. Custom links are used exactly as entered, without adding tour details or WhatsApp drafts. Individual tour settings take priority.', 'mde' ),
    ) );
    foreach ( tpm9_editorial_links() as $key => $label ) {
        $id = 'mde_link_' . $key;
        $manager->add_setting( $id, array(
            'default'           => '',
            'sanitize_callback' => 'tpm9_clean_destination',
            'validate_callback' => static function ( $valid, $value ) {
                if ( ! is_string( $value ) || ( '' !== trim( $value ) && ! tpm9_clean_destination( $value ) ) ) {
                    $valid->add( 'invalid_link', __( 'Enter an https:// URL, a path starting with / or a #section.', 'mde' ) );
                }
                return $valid;
            },
        ) );
        $manager->add_control( $id, array( 'section' => 'mde_button_links', 'label' => $label, 'type' => 'text' ) );
    }
}
add_action( 'customize_register', 'tpm9_register_editorial_links', 20 );

// Only these public presentation settings may be changed by an individual tour editor.
function tpm9_tour_override_groups() {
    $links = array();
    foreach ( tpm9_tour_links() as $key => $label ) {
        $links[ 'mde_link_' . $key ] = $label;
    }
    return array(
        __( 'Button links', 'mde' ) => $links,
        __( 'Sections and map', 'mde' ) => array(
            'mde_label_overview'          => __( 'Overview', 'mde' ),
            'mde_label_highlights'        => __( 'Highlights', 'mde' ),
            'mde_label_itinerary'         => __( 'Itinerary tab and heading', 'mde' ),
            'mde_tour_timeline_heading'   => __( 'Timeline heading', 'mde' ),
            'mde_tour_route_heading'      => __( 'Route heading', 'mde' ),
            'mde_route_map_scroll_hint'   => __( 'Map scrolling hint', 'mde' ),
            'mde_route_map_stops'         => __( 'Stops by day', 'mde' ),
            'mde_tour_route_directions_label' => __( 'Directions button', 'mde' ),
            'mde_label_included'          => __( 'Included', 'mde' ),
            'mde_label_not_included'      => __( 'Not included', 'mde' ),
            'mde_label_whats_included'    => __( 'Inclusions heading', 'mde' ),
            'mde_label_important'         => __( 'Good to know heading', 'mde' ),
            'mde_tour_fit_heading'        => __( 'Who this tour suits', 'mde' ),
            'mde_label_reviews'           => __( 'Reviews tab', 'mde' ),
            'mde_label_have_question'     => __( 'FAQ contact prompt', 'mde' ),
            'mde_label_info'              => __( 'Good to know', 'mde' ),
            'mde_label_faq'               => __( 'FAQ heading', 'mde' ),
            'mde_label_faq_short'         => __( 'FAQ tab', 'mde' ),
            'mde_label_ask_anything'      => __( 'FAQ contact button', 'mde' ),
            'mde_label_customer_reviews'  => __( 'Reviews heading', 'mde' ),
        ),
        __( 'Prices and booking', 'mde' ) => array(
            'mde_book_label'                => __( 'Header and strip booking label', 'mde' ),
            'mde_link_header_book'          => __( 'Header and drawer booking URL', 'mde' ),
            'mde_label_view_prices'         => __( 'View prices button', 'mde' ),
            'mde_label_prices_kicker'       => __( 'Small label', 'mde' ),
            'mde_label_prices_title'        => __( 'Price heading', 'mde' ),
            'mde_label_prices_lead'         => __( 'Introduction', 'mde' ),
            'mde_label_prices_participants' => __( 'Group size row', 'mde' ),
            'mde_label_prices_per_person'   => __( 'Price row', 'mde' ),
            'mde_label_prices_note'         => __( 'Price note', 'mde' ),
            'mde_label_mobile_book'         => __( 'Mobile booking button', 'mde' ),
            'mde_label_book_tour'           => __( 'Booking form submit button', 'mde' ),
            'mde_label_ask_whatsapp'        => __( 'Booking WhatsApp label', 'mde' ),
        ),
        __( 'Quote and WhatsApp', 'mde' ) => array(
            'mde_tour_quote_title'          => __( 'Quote heading', 'mde' ),
            'mde_tour_quote_intro'          => __( 'Message', 'mde' ),
            'mde_tour_quote_label'          => __( 'Request a quote button', 'mde' ),
            'mde_tour_quote_whatsapp_label' => __( 'Quote WhatsApp button', 'mde' ),
            'mde_tour_quote_whatsapp_draft' => __( 'Quote draft ({tour}, {url})', 'mde' ),
            'mde_tour_strip_whatsapp_label' => __( 'Booking strip WhatsApp button', 'mde' ),
            'mde_tour_strip_whatsapp_draft' => __( 'Booking strip draft ({tour}, {url})', 'mde' ),
        ),
    );
}

function tpm9_tour_overrides( $id ) {
    $data = get_post_meta( $id, '_tpm9_tour_overrides', true );
    return is_array( $data ) ? $data : array();
}

function tpm9_apply_tour_overrides() {
    if ( ! is_singular( 'mde_tour' ) || is_feed() ) {
        return;
    }
    $data = tpm9_tour_overrides( get_queried_object_id() );
    if ( ! $data ) {
        return;
    }
    $allowed = array_merge( ...array_values( tpm9_tour_override_groups() ) );
    foreach ( array_intersect_key( $data, $allowed ) as $key => $value ) {
        if ( is_string( $value ) && '' !== $value ) {
            add_filter( 'theme_mod_' . $key, static function () use ( $value ) {
                return $value;
            }, 100 );
        }
    }
}
add_action( 'wp', 'tpm9_apply_tour_overrides' );
