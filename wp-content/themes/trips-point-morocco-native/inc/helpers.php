<?php
/**
 * Data & formatting helpers.
 *
 * Theme options, contact links, prices, text parsing and menu fallbacks. No markup lives here.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* Options ------------------------------------------------------------- */

function tpm9_opt( $key, $default = '' ) {
    return get_theme_mod( 'mde_' . $key, $default );
}

function tpm9_home_section_order( $value = null ) {
    $sections = array( 'trust', 'tours', 'comparison', 'why', 'story', 'gallery', 'destinations', 'reviews', 'faq', 'blog', 'content', 'final' );
    if ( null === $value ) {
        $value = get_theme_mod( 'mde_home_section_order', implode( ', ', $sections ) );
    }
    $requested = array_map( 'sanitize_key', preg_split( '/[\s,]+/', is_string( $value ) ? $value : '', -1, PREG_SPLIT_NO_EMPTY ) );
    // Keep old and newly introduced sections available even when omitted from a saved order.
    return array_values( array_unique( array_merge( array_intersect( $requested, $sections ), $sections ) ) );
}

function tpm9_sanitize_home_section_order( $value ) {
    return implode( ', ', tpm9_home_section_order( is_string( $value ) ? $value : '' ) );
}

function tpm9_home_gallery_ids( $value = null ) {
    if ( null === $value ) {
        $value = get_theme_mod( 'mde_home_gallery_ids', '' );
    }
    $ids = wp_parse_id_list( is_string( $value ) ? $value : '' );
    return array_values( array_filter( $ids, 'wp_attachment_is_image' ) );
}

function tpm9_display_count( $key, $default ) {
    return max( 1, min( 12, absint( get_theme_mod( $key, $default ) ) ) );
}

/* Contact & booking links --------------------------------------------- */

function tpm9_phone() {
    return (string) tpm9_opt( 'phone', '+212 600 000 000' );
}

function tpm9_phone_raw() {
    return preg_replace( '/\D+/', '', tpm9_phone() );
}

function tpm9_email() {
    return sanitize_email( tpm9_opt( 'email', get_option( 'admin_email' ) ) );
}

/**
 * Build a wa.me link from the configured WhatsApp digits, falling back to the
 * main phone number. Returns an empty string when neither number is valid.
 */
function tpm9_whatsapp_chat_url() {
    foreach ( array( tpm9_opt( 'whatsapp' ), tpm9_opt( 'phone' ) ) as $value ) {
        $number = preg_replace( '/\D+/', '', (string) $value );
        if ( 0 === strpos( $number, '00' ) ) {
            $number = substr( $number, 2 );
        }
        if ( '212600000000' !== $number && preg_match( '/^[1-9][0-9]{6,14}$/D', $number ) ) {
            return 'https://wa.me/' . $number;
        }
    }
    return '';
}

/**
 * Public WhatsApp URL. Falls back to the contact page when no number is set so
 * buttons never render an empty href.
 */
function tpm9_whatsapp_url() {
    return tpm9_whatsapp_chat_url() ?: tpm9_page_url( 'contact' );
}

function tpm9_book_url() {
    $url = tpm9_opt( 'book_url' );
    if ( $url ) {
        return $url;
    }
    return tpm9_tours_archive_url();
}

/* Tour data & prices -------------------------------------------------- */

function tpm9_tour_meta( $id, $key, $default = '' ) {
    /**
     * Lets a child theme or plugin supply a tour field from its own editor
     * (for example Meta Box repeaters) in this theme's one-item-per-line format.
     */
    $value = apply_filters( 'tpm9_tour_meta', get_post_meta( $id, '_mde_' . $key, true ), $id, $key );
    return '' !== $value ? $value : $default;
}

function tpm9_price_number( $value ) {
    $value = preg_replace( '/[^0-9,.]/', '', (string) $value );
    if ( false !== strpos( $value, ',' ) && false === strpos( $value, '.' ) ) {
        $value = str_replace( ',', '.', $value );
    }
    return max( 0, (float) $value );
}

function tpm9_currency_symbol( $currency ) {
    $currency = strtoupper( (string) $currency );
    if ( 'EUR' === $currency ) return '€';
    if ( 'USD' === $currency ) return '$';
    if ( 'GBP' === $currency ) return '£';
    if ( 'MAD' === $currency ) return 'MAD ';
    return $currency ? $currency . ' ' : '';
}

function tpm9_money( $amount, $currency = 'EUR' ) {
    if ( '' === $amount || null === $amount ) {
        return '—';
    }
    $number   = tpm9_price_number( $amount );
    $decimals = 0 === (float) fmod( $number, 1 ) ? 0 : 2;
    return tpm9_currency_symbol( $currency ) . number_format_i18n( $number, $decimals );
}

/**
 * Star glyphs for an average rating, rounded to the nearest whole star.
 *
 * @param float $average Average rating (0–5).
 * @return string e.g. "★★★★☆".
 */
function tpm9_stars( $average ) {
    $full = max( 0, min( 5, (int) round( (float) $average ) ) );
    return str_repeat( '★', $full ) . str_repeat( '☆', 5 - $full );
}

function tpm9_tour_gallery_ids( $id ) {
    $ids = array();
    if ( has_post_thumbnail( $id ) ) {
        $ids[] = (int) get_post_thumbnail_id( $id );
    }
    $raw = (string) tpm9_tour_meta( $id, 'gallery_ids' );
    foreach ( preg_split( '/[,\s]+/', $raw ) as $value ) {
        $value = absint( $value );
        if ( $value && ! in_array( $value, $ids, true ) ) {
            $ids[] = $value;
        }
    }
    return array_slice( $ids, 0, 8 );
}

function tpm9_ref_comparison_rows() {
    $raw = (string) get_theme_mod( 'mde_comparison_rows', "Distance from Marrakech|~560 km (9–10 hrs)|~360 km (6–7 hrs)|~450 km (8–9 hrs)\nMinimum tour length|3 days / 2 nights|2 days / 1 night|3 days / 2 nights\nDune character|High golden dunes|Smaller, rocky desert|Remote large dunes\nCrowd level|Popular, more camps|Moderate|Remote, fewer visitors" );

    $rows = array();
    foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
        $parts = array_map( 'trim', explode( '|', $line ) );
        if ( count( $parts ) >= 4 ) {
            $rows[] = array_slice( $parts, 0, 4 );
        }
    }
    return $rows;
}

/* Text parsing & menu fallbacks ------------------------------------- */

function tpm9_lines( $value ) {
    return array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $value ) ) ) );
}

/**
 * Parse "Label|URL" lines used by the footer fallback link columns.
 *
 * @param string $raw Raw textarea value.
 * @return array<int, array{0:string,1:string}> Label/URL pairs.
 */
function tpm9_link_lines( $raw ) {
    $rows = array();
    foreach ( preg_split( '/\r\n|\r|\n/', (string) $raw ) as $line ) {
        $parts = array_map( 'trim', explode( '|', $line, 2 ) );
        if ( '' === ( $parts[0] ?? '' ) ) {
            continue;
        }
        $rows[] = array( $parts[0], $parts[1] ?? '' );
    }
    return $rows;
}

/**
 * Resolve a footer fallback URL. Supports theme page slugs and root-relative
 * paths so editors do not have to paste absolute URLs.
 *
 * @param string $url Stored URL or page slug.
 * @param string $fallback Fallback URL for an empty value.
 * @return string
 */
function tpm9_footer_link_url( $url, $fallback = '' ) {
    $url = trim( (string) $url );
    if ( '' === $url ) {
        return $fallback;
    }
    if ( 'tours' === $url ) {
        return tpm9_tours_archive_url();
    }
    if ( in_array( $url, array( 'about', 'contact', 'travel-guide', 'plan-your-trip', 'destinations' ), true ) ) {
        return tpm9_page_url( $url );
    }
    if ( 0 === strpos( $url, '/' ) ) {
        return home_url( $url );
    }
    return $url;
}

/**
 * Default fallback primary-menu definition.
 *
 * Format: "Label|URL" per line. A leading "- " marks a dropdown child of the
 * previous top-level item. URL tokens: "tours", "tours?type=slug", a theme page
 * slug (about, contact, travel-guide), a root-relative path, or a full URL.
 *
 * @return string
 */
function tpm9_menu_fallback_default() {
    $links = array(
        __( 'Desert Tours', 'trips-point-morocco-native' ) . '|tours',
        '- ' . __( 'Private Desert Tours', 'trips-point-morocco-native' ) . '|tours',
        '- ' . __( 'Shared Desert Tours', 'trips-point-morocco-native' ) . '|tours',
        '- ' . __( 'Marrakech to Merzouga', 'trips-point-morocco-native' ) . '|tours',
        __( 'Day Trips', 'trips-point-morocco-native' ) . '|tours',
        '- ' . __( 'Ouzoud Waterfalls', 'trips-point-morocco-native' ) . '|tours',
        '- ' . __( 'Essaouira', 'trips-point-morocco-native' ) . '|tours',
        '- ' . __( 'Atlas Mountains', 'trips-point-morocco-native' ) . '|tours',
        '- ' . __( 'Agafay Desert', 'trips-point-morocco-native' ) . '|tours',
        __( 'Trekking', 'trips-point-morocco-native' ) . '|tours',
        __( 'Travel Guide', 'trips-point-morocco-native' ) . '|travel-guide',
        __( 'About Us', 'trips-point-morocco-native' ) . '|about',
        __( 'Contact', 'trips-point-morocco-native' ) . '|contact',
    );
    return implode( "\n", $links );
}

/**
 * Resolve a menu URL token, keeping the theme's archive/page helpers.
 *
 * @param string $url      Stored URL token.
 * @param string $fallback Fallback when the token is empty.
 * @return string
 */
function tpm9_nav_url( $url, $fallback = '' ) {
    $url = trim( (string) $url );
    if ( '' === $url ) {
        return $fallback;
    }
    if ( 'tours' === $url || 0 === strpos( $url, 'tours?' ) ) {
        $archive = tpm9_tours_archive_url();
        if ( 'tours' === $url ) {
            return $archive;
        }
        parse_str( substr( $url, 6 ), $args );
        return add_query_arg( $args, $archive );
    }
    return tpm9_footer_link_url( $url, $fallback );
}

/**
 * Parse the editable fallback menu definition into a nested item list.
 *
 * @param string|null $raw Raw textarea value (null reads the Customizer).
 * @return array<int, array{label:string,url:string,children:array}>
 */
function tpm9_fallback_menu_items( $raw = null ) {
    if ( null === $raw ) {
        $raw = get_theme_mod( 'mde_menu_fallback', tpm9_menu_fallback_default() );
    }
    $items   = array();
    $current = -1;
    foreach ( preg_split( '/\r\n|\r|\n/', (string) $raw ) as $line ) {
        if ( '' === trim( $line ) ) {
            continue;
        }
        $line     = ltrim( $line );
        $is_child = 0 === strpos( $line, '-' );
        if ( $is_child ) {
            $line = ltrim( substr( $line, 1 ) );
        }
        $parts = array_map( 'trim', explode( '|', $line, 2 ) );
        if ( '' === ( $parts[0] ?? '' ) ) {
            continue;
        }
        $node = array( 'label' => $parts[0], 'url' => $parts[1] ?? '', 'children' => array() );
        if ( $is_child && $current >= 0 ) {
            $items[ $current ]['children'][] = $node;
        } else {
            $items[]  = $node;
            $current = count( $items ) - 1;
        }
    }
    return $items;
}

/* Tour-template aliases (tpm92_*) -------------------------------------
 * Kept so the single-tour template and child themes keep working. */

function tpm92_meta( $id, $key, $default = '' ) {
    return tpm9_tour_meta( $id, $key, $default );
}

function tpm92_num( $value ) {
    return tpm9_price_number( $value );
}

function tpm92_money( $amount, $currency = 'EUR' ) {
    return tpm9_money( $amount, $currency );
}

function tpm92_lines( $value ) {
    return tpm9_lines( $value );
}

function tpm92_gallery( $id ) {
    return tpm9_tour_gallery_ids( $id );
}

function tpm92_rating( $id ) {
    return tpm9_tour_rating( $id );
}

function tpm92_whatsapp() {
    return tpm9_whatsapp_url();
}

/* Copy defaults -----------------------------------------------------------
 * One registry for visitor-facing default text, read by templates through
 * tpm9_mod() and pushed into the Customizer (inc/customizer.php) so the
 * preview and the site never disagree. Values are real copy, never
 * instructions to the site owner; anything that must be written by the
 * owner defaults to '' and its block stays hidden until filled in.
 */

/**
 * Default copy by Customizer key.
 *
 * @return array<string, string>
 */
function tpm9_copy_defaults() {
    static $defaults = null;
    if ( null !== $defaults ) {
        return $defaults;
    }
    $defaults = array(
        'mde_hero_eyebrow'     => __( 'Desert and mountain tours from Marrakech', 'trips-point-morocco-native' ),
        'mde_hero_title'       => __( 'The Sahara is calling.', 'trips-point-morocco-native' ),
        'mde_hero_accent'      => __( 'Will you answer?', 'trips-point-morocco-native' ),
        'mde_hero_subtitle'    => __( 'Ride a camel into the dunes at sunset and sleep under the Sahara stars, on a trip planned by our team in Morocco.', 'trips-point-morocco-native' ),
        'mde_home_gallery_title' => __( 'Photo gallery', 'trips-point-morocco-native' ),
        'mde_hero_cta'         => __( 'Browse tours', 'trips-point-morocco-native' ),
        'mde_hero_cta2'        => __( 'Plan a private trip', 'trips-point-morocco-native' ),
        'mde_tours_kicker'     => __( 'Our tours', 'trips-point-morocco-native' ),
        'mde_tours_title'      => __( 'Sahara journeys and Morocco day trips', 'trips-point-morocco-native' ),
        'mde_tours_intro'      => __( 'Desert routes, day trips and private journeys, each with a clear price and what is included.', 'trips-point-morocco-native' ),
        'mde_glance_text'      => '',
        'mde_comparison_kicker'=> __( 'Which desert?', 'trips-point-morocco-native' ),
        'mde_comparison_title' => __( 'Merzouga, Zagora or Erg Chigaga', 'trips-point-morocco-native' ),
        'mde_comparison_intro' => __( 'Morocco’s three desert regions compared on distance, dunes and crowds.', 'trips-point-morocco-native' ),
        'mde_why_kicker'       => __( 'Why book with us', 'trips-point-morocco-native' ),
        'mde_why_title'        => __( 'Book direct with a Morocco-based team', 'trips-point-morocco-native' ),
        'mde_why_intro'        => __( 'No middlemen between you and the people who run your trip.', 'trips-point-morocco-native' ),
        'mde_why_1_title'      => __( 'Local team', 'trips-point-morocco-native' ),
        'mde_why_1_text'       => __( 'Your trip is planned and run from Morocco by the people you talk to.', 'trips-point-morocco-native' ),
        'mde_why_2_title'      => __( 'Honest reviews', 'trips-point-morocco-native' ),
        'mde_why_2_text'       => __( 'Reviews on this site come from travellers and are never written by us.', 'trips-point-morocco-native' ),
        'mde_why_3_title'      => __( 'Clear prices', 'trips-point-morocco-native' ),
        'mde_why_3_text'       => __( 'Every tour shows its price per person and exactly what is included.', 'trips-point-morocco-native' ),
        'mde_why_4_title'      => __( 'Easy to reach', 'trips-point-morocco-native' ),
        'mde_why_4_text'       => __( 'Ask anything on WhatsApp or by email before you commit.', 'trips-point-morocco-native' ),
        'mde_story_kicker'     => __( 'Our story', 'trips-point-morocco-native' ),
        'mde_story_title'      => __( 'Routes with a sense of place', 'trips-point-morocco-native' ),
        'mde_story_text'       => __( 'We plan every route ourselves, from the Atlas passes to the last dune before the camp, and work with drivers, guides and camp hosts we know by name.', 'trips-point-morocco-native' ),
        'mde_reviews_kicker'   => __( 'Traveller reviews', 'trips-point-morocco-native' ),
        'mde_reviews_title'    => __( 'What our guests say', 'trips-point-morocco-native' ),
        'mde_reviews_intro'    => __( 'Reviews left by travellers on our tour pages.', 'trips-point-morocco-native' ),
        'mde_faq_kicker'       => __( 'Questions', 'trips-point-morocco-native' ),
        'mde_faq_title'        => __( 'Before you book', 'trips-point-morocco-native' ),
        'mde_faq_intro'        => __( 'Answers to what travellers ask us most.', 'trips-point-morocco-native' ),
        'mde_blog_kicker'      => __( 'Travel guide', 'trips-point-morocco-native' ),
        'mde_blog_title'       => __( 'Notes for travelling in Morocco', 'trips-point-morocco-native' ),
        'mde_blog_intro'       => __( 'Destination guides and practical advice from our team.', 'trips-point-morocco-native' ),
        'mde_final_title'      => __( 'Your Morocco trip starts here', 'trips-point-morocco-native' ),
        'mde_final_text'       => __( 'Send us your dates, group size and what you want to see. We reply with an itinerary before you pay anything.', 'trips-point-morocco-native' ),
        'mde_tours_empty_title'=> __( 'No tours published yet', 'trips-point-morocco-native' ),
        'mde_tours_empty_text' => __( 'Add a tour under Tours → Add New and it will appear here.', 'trips-point-morocco-native' ),
        'mde_footer_about'     => __( 'Morocco tours, desert journeys and tailor-made travel, planned by a local team.', 'trips-point-morocco-native' ),
    );
    return $defaults;
}

/**
 * Theme mod with the registry default.
 *
 * @param string $key      Customizer key.
 * @param string $fallback Used when the key has no registry default.
 * @return string
 */
function tpm9_mod( $key, $fallback = '' ) {
    $defaults = tpm9_copy_defaults();
    // A null default skips get_theme_mod()'s sprintf (see tpm9_format_mod()),
    // while a value saved as "" still hides the text on purpose.
    $value = get_theme_mod( $key, null );
    return null === $value ? (string) ( $defaults[ $key ] ?? $fallback ) : (string) $value;
}

/**
 * Theme mod whose default is a printf format ("Day %d", "Rated %s out of 5").
 *
 * get_theme_mod() runs sprintf() over a string default to swap in the theme
 * URL, which turns "%s" into a URL and "%d" into 0. Asking for the mod
 * without a default and falling back here keeps the placeholders intact.
 * An empty saved value also falls back, so a cleared field never prints "".
 *
 * @param string $key     Customizer key.
 * @param string $default Fallback, may contain printf placeholders.
 * @return string
 */
function tpm9_format_mod( $key, $default ) {
    $value = get_theme_mod( $key, null );
    return ( is_string( $value ) && '' !== trim( $value ) ) ? $value : (string) $default;
}
