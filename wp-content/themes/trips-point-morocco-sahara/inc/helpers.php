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

/** Find the first matching block, including blocks nested inside groups. */
function tpm9_find_block_attributes( $blocks, $name ) {
    foreach ( $blocks as $block ) {
        if ( $name === $block['blockName'] ) {
            return $block['attrs'];
        }
        $found = tpm9_find_block_attributes( $block['innerBlocks'], $name );
        if ( null !== $found ) {
            return $found;
        }
    }
    return null;
}

/* Options ------------------------------------------------------------- */

function tpm9_opt( $key, $default = '' ) {
    return get_theme_mod( 'mde_' . $key, $default );
}

/**
 * How many extra story blocks the Customizer offers (each: image, title, text).
 */
function tpm9_story_more_max() {
    return 3;
}

function tpm9_home_section_order( $value = null ) {
    $sections = array( 'trust', 'tours', 'comparison', 'why', 'story', 'faq', 'reviews', 'blog', 'content', 'final' );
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

/**
 * Whether a blog post uses the travel-guide layout (byline, last-updated date, contents list,
 * one closing action). Every post does: the blog is the travel guide, and posts that were never
 * given the "Travel Guide" template used to show the plain layout with two promo buttons.
 * Filter `tpm9_post_is_guide` to exclude a post.
 *
 * @param WP_Post|int|null $post Post, defaults to the current one.
 * @return bool
 */
function tpm9_post_is_guide( $post = null ) {
    $post = get_post( $post );
    return (bool) apply_filters( 'tpm9_post_is_guide', $post && 'post' === $post->post_type, $post );
}

/**
 * Destination of the header and drawer "Book now" buttons.
 *
 * A tour-specific header link takes priority over the shared Customizer URL. On a single tour the button jumps to that
 * tour's booking card (#book); when online booking is paused it opens the contact page, since
 * the card then only holds an enquiry button. Everywhere else it keeps the tours archive.
 */
function tpm9_header_book_url() {
    $override = tpm9_destination( 'header_book', '' );
    if ( $override ) {
        return $override;
    }
    if ( tpm9_opt( 'book_url' ) || ! is_singular( 'mde_tour' ) ) {
        return tpm9_book_url();
    }
    if ( tpm9_booking_available() ) {
        return get_permalink() . '#book';
    }
    return tpm9_page_url( 'contact' ) ?: tpm9_book_url();
}

function tpm9_tour_booking_url( $post_id ) {
    $url = get_post_meta( $post_id, '_mde_booking_url', true );
    if ( $url ) {
        return esc_url_raw( $url );
    }
    $product_id = absint( get_post_meta( $post_id, '_mde_product_id', true ) );
    if ( $product_id && function_exists( 'wc_get_product' ) ) {
        $product = wc_get_product( $product_id );
        if ( $product ) {
            return get_permalink( $product_id );
        }
    }
    return tpm9_book_url();
}

/* Tour data & prices -------------------------------------------------- */

function tpm9_tour_meta( $id, $key, $default = '' ) {
    $value = get_post_meta( $id, '_mde_' . $key, true );
    return '' !== $value ? $value : $default;
}

/**
 * Whether a tour is sold as private: its style says Private, or it sits in a private
 * tour category and its style does not say Shared.
 *
 * @param int $id Tour ID.
 * @return bool
 */
function tpm9_is_private_tour( $id ) {
    $style = trim( (string) tpm9_tour_meta( $id, 'private_shared' ) );
    if ( preg_match( '/\bshared\b/i', $style ) ) {
        return false;
    }
    return (bool) preg_match( '/^private\b/i', $style )
        || has_term( array( 'private-desert-tours', 'private-desert-tours-en', 'private-tours' ), 'mde_tour_type', $id );
}

/** Most price rows a tour can have in the tour editor (Private tour prices). */
const TPM9_GROUP_PRICE_ROWS = 10;

/**
 * Group prices set in the tour editor, smallest group first.
 *
 * @param int $id Tour ID.
 * @return array<int,array{min:int,max:int,price:float}>
 */
function tpm9_group_prices( $id ) {
    $saved = get_post_meta( $id, '_mde_group_prices', true );
    $rows  = array();
    foreach ( is_array( $saved ) ? $saved : array() as $row ) {
        $min   = isset( $row['min'] ) ? (int) $row['min'] : 0;
        $max   = isset( $row['max'] ) ? (int) $row['max'] : 0;
        $price = isset( $row['price'] ) ? (float) $row['price'] : 0;
        if ( $min >= 1 && $price > 0 ) {
            $rows[] = array( 'min' => $min, 'max' => max( $min, $max ), 'price' => $price );
        }
    }
    usort( $rows, static function ( $a, $b ) {
        return $a['min'] <=> $b['min'];
    } );
    return $rows;
}

/**
 * Price per adult for a group: the row covering that group size, else the nearest
 * smaller row, else the tour's standard price per adult.
 *
 * @param int $id     Tour ID.
 * @param int $adults Number of adults.
 * @return float
 */
function tpm9_adult_price( $id, $adults ) {
    $price = tpm9_price_number( tpm9_tour_meta( $id, 'price' ) );
    foreach ( tpm9_group_prices( $id ) as $row ) {
        if ( $row['min'] <= $adults ) {
            $price = $row['price'];
        }
    }
    return (float) $price;
}

/** Bookings charge adults the group price from the tour editor when one is set. */
add_filter( 'tpmtours3_adult_price', static function ( $price, $tour_id, $adults ) {
    return tpm9_group_prices( $tour_id ) ? tpm9_adult_price( $tour_id, (int) $adults ) : $price;
}, 10, 3 );

/**
 * Title used to spot the same entry published twice ("Tour", "Tour " and "tour" match).
 *
 * @param WP_Post|string $post Post or title.
 * @return string
 */
function tpm9_title_key( $post ) {
    $title = $post instanceof WP_Post ? $post->post_title : (string) $post;
    $title = html_entity_decode( wp_strip_all_tags( $title ), ENT_QUOTES, 'UTF-8' );
    $title = function_exists( 'mb_strtolower' ) ? mb_strtolower( $title ) : strtolower( $title );
    // Any run of spaces (non-breaking too) is one space; "desert ?" matches "desert?".
    $title = preg_replace( '/[\s\x{00A0}\x{202F}]+/u', ' ', $title );
    return trim( preg_replace( '/ ([?!:;])/u', '$1', $title ) );
}

/**
 * Keep the first post of each title, in the given order.
 *
 * @param WP_Post[] $posts Posts.
 * @return WP_Post[]
 */
function tpm9_unique_by_title( array $posts ) {
    $seen = array();
    $out  = array();
    foreach ( $posts as $post ) {
        $key = tpm9_title_key( $post );
        if ( '' !== $key && isset( $seen[ $key ] ) ) {
            continue;
        }
        $seen[ $key ] = true;
        $out[]        = $post;
    }
    return $out;
}

/**
 * Number from a typed price: "€1,250", "1.250,50", "1 250", "195.00", "195,5".
 * With both separators the last one is the decimal point; a comma (or repeated dots)
 * followed by groups of exactly three digits separates thousands.
 */
function tpm9_price_number( $value ) {
    $value = preg_replace( '/[^0-9,.]/', '', (string) $value );
    $comma = strrpos( $value, ',' );
    $dot   = strrpos( $value, '.' );
    if ( false !== $comma && false !== $dot ) {
        $decimal = $comma > $dot ? ',' : '.';
        $value   = str_replace( ',' === $decimal ? '.' : ',', '', $value );
        $value   = str_replace( ',', '.', $value );
    } elseif ( false !== $comma ) {
        $value = preg_match( '/^\d{1,3}(,\d{3})+$/', $value ) ? str_replace( ',', '', $value ) : str_replace( ',', '.', $value );
    } elseif ( preg_match( '/^\d{1,3}(\.\d{3}){2,}$/', $value ) ) {
        $value = str_replace( '.', '', $value );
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

/** Platforms shown in the featured-in strip until the owner changes them, by slot. */
function tpm9_featured_defaults() {
    return array( 1 => 'GetYourGuide', 2 => 'Tripadvisor', 3 => 'Viator', 4 => 'Booking.com', 5 => 'trivago' );
}

/**
 * Logo shipped with the theme for a platform name, as array( file, width, height ), or null.
 * A logo uploaded in the Customizer is used instead.
 */
function tpm9_featured_logo( $name ) {
    $logos = array(
        'getyourguide' => array( 'getyourguide.svg', 71, 56 ),
        'tripadvisor'  => array( 'tripadvisor.svg', 136, 29 ),
        'booking.com'  => array( 'booking.svg', 136, 23 ),
        'trivago'      => array( 'trivago.svg', 120, 34 ),
    );
    return $logos[ strtolower( trim( $name ) ) ] ?? null;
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
    if ( in_array( $url, array( 'about', 'contact', 'travel-guide', 'plan-your-trip' ), true ) ) {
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
    return "Desert Tours|tours\n"
        . "- Private Desert Tours|tours?type=private-desert-tours\n"
        . "- Shared Desert Tours|tours?type=shared-desert-tours\n"
        . "- Marrakech to Merzouga|tours\n"
        . "Day Trips|tours\n"
        . "- Ouzoud Waterfalls|tours\n"
        . "- Essaouira|tours\n"
        . "- Atlas Mountains|tours\n"
        . "- Agafay Desert|tours\n"
        . "Trekking|tours\n"
        . "Travel Guide|travel-guide\n"
        . "About Us|about\n"
        . "Contact|contact";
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
        return 'tours' === $url ? $archive : $archive . '?' . substr( $url, 6 );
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

/**
 * A tour's list field (itinerary, included, excluded, faq), without the booking plugin's
 * sample content. Tours imported from the demo still carry placeholder lists ("Departure and
 * first landscapes", "Meals when stated", an FAQ telling the owner to "add your exact pickup
 * zones") that the old Additional CSS hid. They are left out until real text replaces them;
 * the data itself is not touched.
 *
 * @param int    $id  Tour ID.
 * @param string $key Field name without the _mde_ prefix.
 * @return string[]
 */
function tpm9_tour_list( $id, $key ) {
    $lines = tpm9_lines( tpm9_tour_meta( $id, $key ) );
    if ( ! $lines ) {
        return $lines;
    }
    $text = implode( "\n", $lines );
    switch ( $key ) {
        case 'itinerary':
            $demo = (bool) preg_match( '/^\s*Departure (?:and|&|&amp;) first landscapes\b/im', $text );
            break;
        case 'included':
            $demo = (bool) preg_match( '/^\s*(?:Meals|Accommodation) when stated\s*$/im', $text );
            break;
        case 'excluded':
            // The sample "Not included" list, only when it is exactly that list.
            $sample = array( 'flights', 'travel insurance', 'personal expenses', 'optional activities not listed' );
            $demo   = ! array_diff( array_map( 'strtolower', $lines ), $sample ) && tpm9_tour_list( $id, 'included' ) !== tpm9_lines( tpm9_tour_meta( $id, 'included' ) );
            break;
        case 'faq':
            $demo = (bool) preg_match( '/\b(?:Add your exact|Update this answer|with your real (?:policy|details))\b/i', $text );
            break;
        default:
            $demo = false;
    }
    return $demo ? array() : $lines;
}

/**
 * A post's categories without WordPress's default "Uncategorized" one, which says nothing
 * to a reader and is not offered as a guide topic.
 *
 * @param int|WP_Post|null $post Post (default: current).
 * @return WP_Term[]
 */
function tpm9_post_categories( $post = null ) {
    return array_values( array_filter( (array) get_the_category( $post ), 'tpm9_is_topic_category' ) );
}

/**
 * Whether a category is a real topic (not the default "Uncategorized").
 *
 * @param WP_Term $term Category.
 * @return bool
 */
function tpm9_is_topic_category( $term ) {
    return $term instanceof WP_Term
        && (int) $term->term_id !== (int) get_option( 'default_category' )
        && 0 !== strpos( $term->slug, 'uncategorized' );
}

/* Tour-template aliases (tpm92_*) -------------------------------------
 * Kept so the single-tour template and child themes keep working. */

/** A tour list line: bold, italic and links are kept, any other markup is removed. */
function tpm9_inline_html( $line ) {
    return wp_kses(
        (string) $line,
        array( 'strong' => array(), 'em' => array(), 'b' => array(), 'i' => array(), 'a' => array( 'href' => array() ) ),
        array( 'http', 'https', 'mailto', 'tel' )
    );
}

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
        'mde_hero_eyebrow'     => __( 'Desert and mountain tours from Marrakech', 'mde' ),
        'mde_hero_title'       => __( 'The Sahara is calling.', 'mde' ),
        'mde_hero_accent'      => __( 'Will you answer?', 'mde' ),
        'mde_hero_subtitle'    => __( 'Ride a camel into the dunes at sunset and sleep under the Sahara stars, on a trip planned by our team in Morocco.', 'mde' ),
        'mde_hero_cta'         => __( 'Browse tours', 'mde' ),
        'mde_hero_cta2'        => __( 'Plan a private trip', 'mde' ),
        'mde_tours_kicker'     => __( 'Our tours', 'mde' ),
        'mde_tours_title'      => __( 'Sahara journeys and Morocco day trips', 'mde' ),
        'mde_tours_intro'      => __( 'Desert routes, day trips and private journeys, each with a clear price and what is included.', 'mde' ),
        'mde_glance_text'      => '',
        'mde_comparison_kicker'=> __( 'Which desert?', 'mde' ),
        'mde_comparison_title' => __( 'Merzouga, Zagora or Erg Chigaga', 'mde' ),
        'mde_comparison_intro' => __( 'Morocco’s three desert regions compared on distance, dunes and crowds.', 'mde' ),
        'mde_why_kicker'       => __( 'Why book with us', 'mde' ),
        'mde_why_title'        => __( 'Book direct with a Morocco-based team', 'mde' ),
        'mde_why_intro'        => __( 'No middlemen between you and the people who run your trip.', 'mde' ),
        'mde_why_1_title'      => __( 'Local team', 'mde' ),
        'mde_why_1_text'       => __( 'Your trip is planned and run from Morocco by the people you talk to.', 'mde' ),
        'mde_why_2_title'      => __( 'Honest reviews', 'mde' ),
        'mde_why_2_text'       => __( 'Reviews on this site come from travellers and are never written by us.', 'mde' ),
        'mde_why_3_title'      => __( 'Clear prices', 'mde' ),
        'mde_why_3_text'       => __( 'Every tour shows its price per person and exactly what is included.', 'mde' ),
        'mde_why_4_title'      => __( 'Easy to reach', 'mde' ),
        'mde_why_4_text'       => __( 'Ask anything on WhatsApp or by email before you commit.', 'mde' ),
        'mde_story_kicker'     => __( 'Our story', 'mde' ),
        'mde_story_heading'    => __( 'Discover Morocco with the people who call it home.', 'mde' ),
        'mde_story_title'      => __( 'From Marrakech to the Sahara', 'mde' ),
        'mde_story_text'       => __( "We are a Marrakech-based team that plans desert journeys, mountain outings and coastal day trips. Every route starts from roads we know and travel ourselves.\n\nFrom the Drâa Valley to the dunes of Merzouga, we work out how long each drive takes and where it makes sense to stop, so the days feel unhurried.", 'mde' ),
        'mde_story_more_1_title' => __( 'Local people, personal journeys', 'mde' ),
        'mde_story_more_1_text'  => __( "We work directly with drivers, guides and camp hosts we know by name. You meet the people who run your trip, not a chain of middlemen.\n\nThey bring the stories, the mint tea and the unplanned stops that make a journey feel like Morocco rather than a schedule.", 'mde' ),
        'mde_story_more_2_title' => __( 'A private journey shaped around you', 'mde' ),
        'mde_story_more_2_text'  => __( "Tell us your dates, group size and what you hope to see. We suggest a route, explain the travel time and the accommodation, and show the price before you decide.\n\nPrivate or shared, the plan is built with you over WhatsApp or email.", 'mde' ),
        'mde_story_more_2_link_label' => __( 'Plan your private trip', 'mde' ),
        'mde_reviews_kicker'   => __( 'Traveller reviews', 'mde' ),
        'mde_reviews_title'    => __( 'What our guests say', 'mde' ),
        'mde_reviews_intro'    => __( 'Reviews left by travellers on our tour pages.', 'mde' ),
        'mde_faq_kicker'       => __( 'Questions', 'mde' ),
        'mde_faq_title'        => __( 'Before you book', 'mde' ),
        'mde_faq_intro'        => __( 'Answers to what travellers ask us most.', 'mde' ),
        'mde_blog_kicker'      => __( 'Travel guide', 'mde' ),
        'mde_blog_title'       => __( 'Notes for travelling in Morocco', 'mde' ),
        'mde_blog_intro'       => __( 'Destination guides and practical advice from our team.', 'mde' ),
        'mde_final_title'      => __( 'Your Morocco trip starts here', 'mde' ),
        'mde_final_text'       => __( 'Send us your dates, group size and what you want to see. We reply with an itinerary before you pay anything.', 'mde' ),
        'mde_tours_empty_title'=> __( 'No tours published yet', 'mde' ),
        'mde_tours_empty_text' => __( 'Add a tour under Tours → Add New and it will appear here.', 'mde' ),
        'mde_footer_about'     => __( 'Morocco tours, desert journeys and tailor-made travel, planned by a local team.', 'mde' ),
        'mde_commerce_shop_title' => __( 'Compare trips before you decide', 'mde' ),
        'mde_commerce_shop_text' => __( 'Each tour page lists the planned stops, duration, sample price and included services. Open a route below or use the full catalog to filter by destination and travel style.', 'mde' ),
        'mde_commerce_cart_title' => __( 'Review your tour selection', 'mde' ),
        'mde_commerce_cart_text' => __( 'Open the tour you want and choose a date and group size. You can review the estimated total and change your selection in the booking panel.', 'mde' ),
        'mde_commerce_checkout_title' => __( 'Send a booking request', 'mde' ),
        'mde_commerce_checkout_text' => __( 'Choose your departure on the tour page, review the trip details, and enter your contact information in the booking panel. We confirm every booking request personally.', 'mde' ),
        'mde_commerce_account_title' => __( 'Find information about your trip', 'mde' ),
        'mde_commerce_account_text' => __( 'Keep the tour name, travel date and any booking reference together. Visit Contact Us for guidance on questions about an itinerary or booking request.', 'mde' ),
        'mde_commerce_browse_label' => __( 'Browse tours', 'mde' ),
        'mde_commerce_contact_label' => __( 'Contact us', 'mde' ),
        'mde_plan_form_title' => __( 'Build your Morocco itinerary', 'mde' ),
        'mde_plan_form_intro' => __( 'Tell us where you want to start and how many days you have. Include the places you would like to visit, your pace and any accommodation preferences.', 'mde' ),
        'mde_plan_form_email_intro' => __( 'Write to us and we will reply with availability, prices and the next steps.', 'mde' ),
        'mde_plan_form_tour_intro' => __( 'Asking about:', 'mde' ),
        'mde_plan_form_tour_remove' => __( 'Remove', 'mde' ),
        'mde_plan_form_tour_draft' => __( 'Tour', 'mde' ),
        'mde_plan_form_destinations_label' => __( 'Destinations', 'mde' ),
        'mde_plan_form_destinations_placeholder' => __( 'Enter your dream destination (e.g., Merzouga, Essaouira …)', 'mde' ),
        'mde_plan_form_destinations_draft' => __( 'Destinations', 'mde' ),
        'mde_plan_form_duration_label' => __( 'Trip Duration', 'mde' ),
        'mde_plan_form_duration_placeholder' => __( 'Trip Duration', 'mde' ),
        'mde_plan_form_duration_draft' => __( 'Trip Duration', 'mde' ),
        'mde_plan_form_budget_label' => __( 'Budget', 'mde' ),
        'mde_plan_form_budget_placeholder' => __( 'Budget (e.g., 1000€)', 'mde' ),
        'mde_plan_form_budget_draft' => __( 'Budget', 'mde' ),
        'mde_plan_form_date_label' => __( 'Date', 'mde' ),
        'mde_plan_form_date_draft' => __( 'Date', 'mde' ),
        'mde_plan_form_guests_label' => __( 'Guests', 'mde' ),
        'mde_plan_form_guests_placeholder' => __( 'e.g., 2 Adults, 1 Child and 1 Infant', 'mde' ),
        'mde_plan_form_guests_draft' => __( 'Guests', 'mde' ),
        'mde_plan_form_info_label' => __( 'Additional Information', 'mde' ),
        'mde_plan_form_info_placeholder' => __( 'Enter any additional notes or preferences here…', 'mde' ),
        'mde_plan_form_info_draft' => __( 'Additional information', 'mde' ),
        'mde_plan_form_name_label' => __( 'Complete Name', 'mde' ),
        'mde_plan_form_name_placeholder' => __( 'Enter your complete name', 'mde' ),
        'mde_plan_form_name_draft' => __( 'Complete Name', 'mde' ),
        'mde_plan_form_email_label' => __( 'Mail Address', 'mde' ),
        'mde_plan_form_email_placeholder' => __( 'Enter your mail address', 'mde' ),
        'mde_plan_form_email_draft' => __( 'Mail Address', 'mde' ),
        'mde_plan_form_whatsapp_note' => __( 'WhatsApp will open with your draft. Review it and press Send there. This does not confirm a booking.', 'mde' ),
        'mde_plan_form_submit' => __( 'Plan my trip', 'mde' ),
        'mde_contact_form_title' => __( 'Talk to our team', 'mde' ),
        'mde_contact_form_intro' => __( 'Ask about a tour, pickup location, availability or cancellation terms. Reach Trips Point Morocco on WhatsApp at', 'mde' ),
        'mde_contact_form_email_intro' => __( 'Write to us and we will reply with availability, prices and the next steps.', 'mde' ),
        'mde_contact_form_name_label' => __( 'Name', 'mde' ),
        'mde_contact_form_name_placeholder' => __( 'Your name', 'mde' ),
        'mde_contact_form_name_draft' => __( 'Name', 'mde' ),
        'mde_contact_form_email_label' => __( 'Email', 'mde' ),
        'mde_contact_form_email_placeholder' => __( 'Your email', 'mde' ),
        'mde_contact_form_email_draft' => __( 'Email', 'mde' ),
        'mde_contact_form_phone_label' => __( 'Phone number', 'mde' ),
        'mde_contact_form_phone_placeholder' => __( 'Your phone number', 'mde' ),
        'mde_contact_form_phone_draft' => __( 'Phone', 'mde' ),
        'mde_contact_form_message_label' => __( 'Your question', 'mde' ),
        'mde_contact_form_whatsapp_note' => __( 'WhatsApp will open with your draft. Review it and press Send there. This does not confirm a booking.', 'mde' ),
        'mde_contact_form_submit' => __( 'Continue to WhatsApp', 'mde' ),
        'mde_label_view_prices' => __( 'View prices', 'mde' ),
        'mde_offer_save' => __( 'You save {amount}', 'mde' ),
        'mde_offer_ends' => __( 'Offer ends {date}', 'mde' ),
        'mde_offer_per_adult' => __( 'per adult', 'mde' ),
        'mde_offer_was' => __( 'Was', 'mde' ),
        'mde_tour_gallery_view_all' => __( 'View all {count} photos', 'mde' ),
        'mde_tour_ask_label' => __( 'Ask about this tour', 'mde' ),
        'mde_tour_fit_heading' => __( 'Who this tour suits', 'mde' ),
        'mde_tour_accommodation_heading' => __( 'Accommodation', 'mde' ),
        'mde_tour_timeline_heading' => __( 'Itinerary', 'mde' ),
        'mde_tour_timeline_expand' => __( 'Show all steps', 'mde' ),
        'mde_tour_timeline_collapse' => __( 'Show main stops', 'mde' ),
        'mde_tour_timeline_label' => __( 'Trip steps in order', 'mde' ),
        'mde_tour_timeline_travel' => __( 'Transfer', 'mde' ),
        'mde_tour_timeline_optional' => __( 'Optional', 'mde' ),
        'mde_tour_route_heading' => __( 'Route overview', 'mde' ),
        'mde_tour_route_image_alt' => __( 'Illustration of Morocco\'s Atlantic coast, Atlas Mountains and desert dunes', 'mde' ),
        'mde_tour_route_list_label' => __( 'Main places in travel order', 'mde' ),
        'mde_tour_route_directions_label' => __( 'Open route in Google Maps', 'mde' ),
        'mde_tour_quote_title' => __( 'Want to make this trip your own?', 'mde' ),
        'mde_tour_quote_intro' => __( 'Tell us your travel dates, group size and what you’d like to change. We’ll check availability and send you a personalised quote.', 'mde' ),
        'mde_tour_quote_label' => __( 'Request a quote', 'mde' ),
        'mde_tour_quote_whatsapp_label' => __( 'Chat on WhatsApp', 'mde' ),
        'mde_tour_quote_whatsapp_draft' => __( 'Hi, could I get a quote for {tour}? {url}', 'mde' ),
        'mde_tour_strip_whatsapp_label' => __( 'WhatsApp', 'mde' ),
        'mde_tour_strip_whatsapp_draft' => __( 'Hi, I’m interested in {tour}. {url}', 'mde' ),
        'mde_tour_details_required' => __( 'Open Your details and complete the required fields.', 'mde' ),
        'mde_tour_card_review_one' => __( '({count} review)', 'mde' ),
        'mde_tour_card_review_many' => __( '({count} reviews)', 'mde' ),
        'mde_tour_reviews_navigation' => __( 'Comments pagination' ),
        'mde_ui_scrollable_table' => __( 'Scrollable table', 'mde' ),
        'mde_ui_scroll_table_hint' => __( 'Scroll horizontally to see more columns.', 'mde' ),
        'mde_review_language_en' => __( 'English', 'mde' ),
        'mde_review_language_fr' => __( 'French', 'mde' ),
        'mde_review_language_es' => __( 'Spanish', 'mde' ),
        'mde_review_language_de' => __( 'German', 'mde' ),
        'mde_review_language_it' => __( 'Italian', 'mde' ),
        'mde_review_language_nl' => __( 'Dutch', 'mde' ),
        'mde_review_language_pt' => __( 'Portuguese', 'mde' ),
        'mde_review_language_ar' => __( 'Arabic', 'mde' ),
        'mde_catalog_destination_title' => __( '{destination} Tours', 'mde' ),
        'mde_catalog_combined_title' => __( '{type} · {destination}', 'mde' ),
        'mde_catalog_term_intro_one' => __( '{title}: one tour at the moment. Open it for the full itinerary, what is included and the price.', 'mde' ),
        'mde_catalog_term_intro_many' => __( 'Explore {title}. Compare departure points, itineraries and prices to find your trip.', 'mde' ),
        'mde_catalog_stat_tour_one' => __( 'Tour', 'mde' ),
        'mde_catalog_stat_tour_many' => __( 'Tours', 'mde' ),
        'mde_catalog_stat_city_one' => __( 'Departure city', 'mde' ),
        'mde_catalog_stat_city_many' => __( 'Departure cities', 'mde' ),
        'mde_catalog_stat_review_one' => __( '{count} review', 'mde' ),
        'mde_catalog_stat_review_many' => __( '{count} reviews', 'mde' ),
        'mde_catalog_result_one' => __( '{count} tour', 'mde' ),
        'mde_catalog_result_many' => __( '{count} tours', 'mde' ),
        'mde_catalog_all_tours_label' => __( 'Morocco tours', 'mde' ),
        'mde_catalog_glance_title' => __( 'Trips at a glance', 'mde' ),
        'mde_catalog_glance_routes' => __( 'Routes', 'mde' ),
        'mde_catalog_collection_title' => __( 'Tours to compare', 'mde' ),
        'mde_home_featured_trips_label' => __( 'Featured trips', 'mde' ),
        'mde_trust_heading' => __( 'Why travel with us', 'mde' ),
        'mde_trust_1_text' => __( 'Planned and supported locally', 'mde' ),
        'mde_trust_3_title' => __( 'Clear prices', 'mde' ),
        'mde_trust_3_text' => __( 'Per person, with inclusions listed', 'mde' ),
        'mde_trust_4_title' => __( 'Quick answers', 'mde' ),
        'mde_trust_4_text' => __( 'On WhatsApp and email', 'mde' ),
        'mde_trust_no_license' => __( 'Morocco-based team', 'mde' ),
        'mde_trust_no_reviews_title' => __( 'Small groups', 'mde' ),
        'mde_trust_no_reviews_text' => __( 'Private trips on request', 'mde' ),
        'mde_trust_rating_title' => __( '{rating} out of 5', 'mde' ),
        'mde_trust_rating_one' => __( 'From {count} traveller review', 'mde' ),
        'mde_trust_rating_many' => __( 'From {count} traveller reviews', 'mde' ),
        'mde_guide_updated_label' => __( 'Last updated', 'mde' ),
        'mde_guide_read_time' => __( '{minutes} minute read', 'mde' ),
        'mde_guide_contents_label' => __( 'In this guide', 'mde' ),
        'mde_guide_written_by' => __( 'Written by {author}', 'mde' ),
        'mde_guide_reviewed_by' => __( 'Reviewed by {reviewer}', 'mde' ),
        'mde_guide_operator_label' => __( 'Operator details', 'mde' ),
        'mde_guide_operating_since' => __( 'Operating since {year}', 'mde' ),
        'mde_guide_google_reviews' => __( 'Google reviews', 'mde' ),
        'mde_guide_tripadvisor_reviews' => __( 'Tripadvisor reviews', 'mde' ),
        'mde_guide_write_post_label' => __( 'Write a post', 'mde' ),
        'mde_guide_archive_return_label' => __( 'See all travel guides', 'mde' ),
        'mde_guide_category_meta_fallback' => __( '{category}: Morocco travel guides from our team in Marrakech, with routes, timings and what to check before you book.', 'mde' ),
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

/**
 * "When you …: we keep …" list items read as a bold lead with the answer under it.
 */
function tpm9_list_leads( $html ) {
    $html = preg_replace( '~<li>\s*([^<:]{8,90}:)\s*~', '<li><strong>$1</strong> ', $html );
    return tpm9_stay_capitals( $html );
}
