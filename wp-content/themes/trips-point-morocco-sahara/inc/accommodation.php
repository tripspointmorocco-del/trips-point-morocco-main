<?php
/**
 * Creates the Accommodation page once, as a draft, from its block pattern. The owner adds
 * photos, checks the wording and publishes; after that it is an ordinary page.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function tpm9_create_accommodation_page() {
    if ( get_option( 'tpm9_accommodation_created' ) || ! current_user_can( 'publish_pages' ) ) {
        return;
    }
    if ( ! get_page_by_path( 'accommodation' ) ) {
        ob_start();
        require TPM9_THEME_DIR . '/patterns/page-accommodation.php';
        $id = wp_insert_post( wp_slash( array(
            'post_type'    => 'page',
            'post_status'  => 'draft',
            'post_name'    => 'accommodation',
            'post_title'   => __( 'Accommodation', 'mde' ),
            'post_content' => trim( ob_get_clean() ),
        ) ) );
        if ( ! $id || is_wp_error( $id ) ) {
            return; // Try again on the next admin visit.
        }
    }
    update_option( 'tpm9_accommodation_created', 1 );
}
add_action( 'admin_init', 'tpm9_create_accommodation_page' );

/**
 * Short tab names for the page's standard headings. A heading the owner rewrites is shown as written.
 */
function tpm9_stay_label( $heading ) {
    $short = array(
        'Where you sleep on the way'           => __( 'Your nights', 'mde' ),
        'Xaluca Luxury Desert Camp'            => __( 'Xaluca Camp', 'mde' ),
        'Merzouga, Zagora or Erg Chigaga'      => __( 'Compare deserts', 'mde' ),
        'What to confirm before you book'      => __( 'Before booking', 'mde' ),
        'An evening and morning in the desert' => __( 'At camp', 'mde' ),
        'What to pack for the night'           => __( 'What to pack', 'mde' ),
        'Questions about your stay'            => __( 'Questions', 'mde' ),
    );
    return isset( $short[ $heading ] ) ? $short[ $heading ] : $heading;
}

/** "Sunset: settle in" reads "Sunset: Settle in": capital after a bold list lead. */
function tpm9_stay_capitals( $html ) {
    return preg_replace_callback(
        '~(<li>\s*<strong>[^<]*:</strong>\s*)([a-z])~',
        static function ( $m ) {
            return $m[1] . strtoupper( $m[2] );
        },
        $html
    );
}

/**
 * Split the rendered page into the stay card and one section per <h2>.
 *
 * @param string $html Rendered content.
 * @return array{card:string,sections:array<int,array{id:string,label:string,html:string}>}
 */
function tpm9_stay_split( $html ) {
    $card    = '';
    $pattern = '~<aside\b[^>]*\btp-stay-card\b[^>]*>.*?</aside>~s';
    if ( preg_match( $pattern, $html, $m ) ) {
        $card = $m[0];
        $html = str_replace( $card, '', $html );
    }
    $sections = array();
    foreach ( preg_split( '~(?=<h2\b)~', $html, -1, PREG_SPLIT_NO_EMPTY ) as $i => $part ) {
        if ( '' === trim( $part ) ) {
            continue;
        }
        $label      = preg_match( '~^<h2\b[^>]*>(.*?)</h2>~s', $part, $h ) ? trim( html_entity_decode( wp_strip_all_tags( $h[1] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) : '';
        $sections[] = array(
            'id'    => 'stay-' . ( '' !== $label ? sanitize_title( $label ) : 'intro' ) . '-' . $i,
            'label' => tpm9_stay_label( $label ),
            'html'  => tpm9_stay_capitals( $part ),
        );
    }
    return array( 'card' => $card, 'sections' => $sections );
}

add_action( 'wp_enqueue_scripts', static function () {
    if ( is_page( 'accommodation' ) ) {
        tpm9_enqueue_style( 'tpm9-tour', 'assets/dist/tour.min.css', array( 'tpm9-main' ) );
        tpm9_enqueue_script( 'tpm9-tour', 'assets/js/tour.js' ); // Highlights the tab in view.
    }
}, 30 );

/**
 * Photo IDs from the page's Gallery blocks, however deeply nested.
 *
 * @param array $blocks Parsed blocks.
 * @param bool  $inside Whether these blocks sit in a gallery.
 * @return int[]
 */
function tpm9_stay_gallery_ids( $blocks, $inside = false ) {
    $ids = array();
    foreach ( $blocks as $block ) {
        if ( $inside && ! empty( $block['attrs']['id'] ) ) {
            $ids[] = (int) $block['attrs']['id'];
        }
        $ids = array_merge( $ids, tpm9_stay_gallery_ids( $block['innerBlocks'] ?? array(), $inside || 'core/gallery' === $block['blockName'] ) );
    }
    return $ids;
}

/**
 * The home page's desert comparison as an ordinary Table block, so it can be typed over in the editor.
 *
 * @return string Block markup, or '' when the comparison has no rows.
 */
function tpm9_compare_blocks() {
    $rows = tpm9_ref_comparison_rows();
    if ( ! $rows ) {
        return '';
    }
    $head = array( get_theme_mod( 'mde_comparison_feature_label', __( 'Compare', 'mde' ) ), get_theme_mod( 'mde_compare_col_1', 'Merzouga' ), get_theme_mod( 'mde_compare_col_2', 'Zagora' ), get_theme_mod( 'mde_compare_col_3', 'Erg Chigaga' ) );
    $tr   = static function ( $cells, $tag ) {
        $html = '';
        foreach ( $cells as $cell ) {
            $html .= "<$tag>" . esc_html( $cell ) . "</$tag>";
        }
        return "<tr>$html</tr>";
    };
    $body = '';
    foreach ( $rows as $row ) {
        $body .= $tr( $row, 'td' );
    }
    return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . esc_html( tpm9_mod( 'mde_comparison_title' ) ) . "</h2>\n<!-- /wp:heading -->\n\n"
        . "<!-- wp:table {\"className\":\"is-style-scrollable-table tpm9-compare\"} -->\n<figure class=\"wp-block-table is-style-scrollable-table tpm9-compare\"><table><thead>" . $tr( $head, 'th' ) . "</thead><tbody>$body</tbody></table></figure>\n<!-- /wp:table -->";
}

/**
 * Put a block section before the page's second <h2>, or at the end.
 */
function tpm9_insert_section( $content, $section ) {
    if ( preg_match_all( '~<!-- wp:heading -->~', $content, $m, PREG_OFFSET_CAPTURE ) > 1 ) {
        $at = $m[0][1][1];
        return substr( $content, 0, $at ) . $section . "\n\n" . substr( $content, $at );
    }
    return trim( $content . "\n\n" . $section );
}

// Once, when an administrator first opens the dashboard: add the table to the accommodation page and
// every published blog article. Anything that already has a table is left alone; WordPress keeps the
// old version as a revision. shortcut: articles written later don't get it, insert a Table block there.
add_action( 'admin_init', static function () {
    if ( get_option( 'tpm9_compare_table_added' ) || ! current_user_can( 'unfiltered_html' ) ) {
        return;
    }
    update_option( 'tpm9_compare_table_added', 1, false ); // First, so a second request cannot add it twice.
    $section = tpm9_compare_blocks();
    if ( ! $section ) {
        return;
    }
    $targets = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1 ) );
    $targets[] = get_page_by_path( 'accommodation' );
    foreach ( array_filter( $targets ) as $post ) {
        if ( false !== stripos( $post->post_content, '<table' ) ) {
            continue;
        }
        $content = 'page' === $post->post_type ? tpm9_insert_section( $post->post_content, $section ) : trim( $post->post_content . "\n\n" . $section );
        wp_update_post( wp_slash( array( 'ID' => $post->ID, 'post_content' => $content ) ) );
    }
} );

/**
 * Plainer wording for the accommodation page. Only exact old sentences are replaced,
 * so anything the owner has rewritten stays as it is.
 *
 * @return array<string,string> Old text => new text.
 */
function tpm9_stay_copy() {
    return array(
        'A desert route can include a riad or hotel in the valleys and a night in a camp among the dunes. The exact place depends on your tour, your date and the rooms available, so we confirm it with you before you book.'
            => 'Your route can include a riad or hotel in the valleys and a night in a camp among the dunes. Where you sleep depends on your tour, date and the rooms available. We confirm it with you before you book.',
        '>Which desert route fits your plans?</h2>' => '>Merzouga, Zagora or Erg Chigaga</h2>',
        'Ask about a single room or tent and any supplement.' => 'Ask about a single room or tent and any extra cost.',
        'Ask whether it is private or shared, and whether there is hot water.' => 'Ask if it is private or shared, and if there is hot water.',
        'Which dinners and breakfasts are included, and tell us about any dietary needs.' => 'Ask which dinners and breakfasts are included. Tell us about any dietary needs.',
        'Heating, cooling, electricity and phone signal differ from one place to another.' => 'Ask about heating, cooling, electricity and phone signal. They differ from place to place.',
        'you reach the edge of the dunes and continue to camp. Confirm whether a camel ride or a vehicle transfer is included.'
            => 'you reach the edge of the dunes and go on to camp. Ask if a camel ride or a vehicle transfer is included.',
        'time to settle in and look out over the sand.' => 'settle in and look out over the sand.',
        'breakfast before the drive on. Ask your driver about the sunrise and departure time.' => 'breakfast, then the drive on. Ask your driver when the sun rises and when you leave.',
        'A small overnight bag, a warm layer (desert nights can be cold), a scarf against sand, sun protection and your charger. Your main luggage can usually stay with your driver; confirm this for your tour.'
            => 'Pack a small overnight bag with a warm layer (desert nights can be cold), a scarf for the sand, sun protection and your charger. Your large bags can usually stay with your driver. Confirm this for your tour.',
        'Is the accommodation included in the price?' => 'Is my room or tent included in the price?',
        'Ask us through the trip planner and we will look at your route and dates.' => 'Send your route and dates through the trip planner, and we will check them.',
    );
}

// Once, on an administrator's dashboard visit. WordPress keeps the old text as a revision.
add_action( 'admin_init', static function () {
    if ( get_option( 'tpm9_stay_copy_polished' ) || ! current_user_can( 'unfiltered_html' ) ) {
        return;
    }
    update_option( 'tpm9_stay_copy_polished', 1, false );
    $page = get_page_by_path( 'accommodation' );
    if ( ! $page ) {
        return;
    }
    $new = strtr( $page->post_content, tpm9_stay_copy() );
    if ( $new !== $page->post_content ) {
        wp_update_post( wp_slash( array( 'ID' => $page->ID, 'post_content' => $new ) ) );
    }
}, 20 ); // After the table insert above.

/**
 * Plainer wording for the blog articles. Exact old text only, as for the accommodation page.
 *
 * @return array<string,string> Old text => new text.
 */
function tpm9_article_copy() {
    return array(
        // Essaouira.
        '>The Feel of the Day</h2>' => '>How to spend the day</h2>',
        '>Guided or Free Time?</h2>' => '>Your meeting point</h2>',
        'A light layer can be useful near the coast, along with comfortable shoes and sun protection.' => 'Bring a light layer for the coast, comfortable shoes and sun protection.',
        // Aït Ben Haddou.
        '>Why Take This Route?</h2>' => '>Time in the ksar</h2>',
        '>Timing Matters</h2>' => '>Visiting a film studio</h2>',
        '>Walking &amp; Footwear</h2>' => '>Shoes and walking</h2>',
        'No. It is generally a full-day road trip and should be planned as such.' => 'No. It is usually a full day on the road, so plan for that.',
        // Seasons.
        'Consider these seasons if you want to combine time in the dunes with walks in the valleys. Check the conditions for the mountains as well as the desert when you pack.'
            => 'Choose spring if you want time in the dunes and walks in the valleys. Before you pack, check conditions in both the mountains and the desert.',
        'Autumn can be attractive for travelers looking for warm days with more moderate conditions than peak summer.' => 'Autumn often brings warm days that are milder than in midsummer.',
        'Season changes the comfort of the same itinerary, especially at night.' => 'The same route can feel very different from one season to another, especially at night.',
        // Merzouga or Zagora.
        'Use the landscape you want to experience—not just the itinerary name—to choose your route.' => 'Choose your route by the landscape you want to see, not only by the tour name.',
        'Can I do Merzouga as a rushed overnight?' => 'Can I visit Merzouga with only one night?',
        'It may be possible through some operators, but a heavily compressed schedule usually means very long driving days.' => 'Some operators may offer it, but such a short schedule usually means very long driving days.',
        // Luxury camp.
        'Seasonal Comfort — Summer &amp; Winter</h2>' => 'Comfort in summer and winter</h2>',
        '>Dinner &amp; Breakfast</h2>' => '>Dinner and breakfast</h2>',
        'Ask what the meal plan includes and notify the operator of dietary requirements when booking. Do not wait until arrival to mention an allergy or important restriction.'
            => 'Ask which meals are included. Tell the operator about your diet when you book, and do not wait until you arrive to mention an allergy.',
        // Day trips and three days on the road.
        '>Turn this guide into a real itinerary</h2>' => '>Plan your day trip</h2>',
        'Leave space for the transfer to camp.' => 'Leave time for the transfer to camp.',
    );
}

add_action( 'admin_init', static function () {
    if ( get_option( 'tpm9_article_copy_polished' ) || ! current_user_can( 'unfiltered_html' ) ) {
        return;
    }
    update_option( 'tpm9_article_copy_polished', 1, false );
    foreach ( get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1 ) ) as $post ) {
        $new = strtr( $post->post_content, tpm9_article_copy() );
        if ( $new !== $post->post_content ) {
            wp_update_post( wp_slash( array( 'ID' => $post->ID, 'post_content' => $new ) ) );
        }
    }
}, 20 );

/**
 * The tour whose stay choices the accommodation card shows: the private 3-day Merzouga
 * tour when it has a paid one, otherwise the first tour that does.
 *
 * @return WP_Post|null
 */
function tpm9_camp_tour() {
    $tours = get_posts( array( 'post_type' => 'mde_tour', 'post_status' => 'publish', 'numberposts' => -1 ) );
    $found = null;
    foreach ( $tours as $tour ) {
        if ( ! array_filter( tpm9_tour_extras( $tour->ID )['stays'] ) ) {
            continue;
        }
        if ( 'private-3-day-marrakech-to-merzouga-desert-tour' === $tour->post_name ) {
            return $tour;
        }
        $found = $found ?? $tour;
    }
    return $found;
}

/**
 * The Xaluca camp section, from xaluca.com/bivouacsxaluca (read 25 December 2026).
 * Only facts stated there; no prices, because the site gives none.
 */
function tpm9_xaluca_blocks() {
    $items = array(
        __( 'Deluxe tents with a private bathroom and shower', 'mde' ),
        __( 'Box-spring bed with a duvet, and a wardrobe', 'mde' ),
        __( 'Towels, bathrobe and toiletries', 'mde' ),
        __( 'A Berber dinner and a full breakfast', 'mde' ),
        __( 'Local music and a bar', 'mde' ),
    );
    $list = '';
    foreach ( $items as $item ) {
        $list .= "<!-- wp:list-item -->\n<li>" . esc_html( $item ) . "</li>\n<!-- /wp:list-item -->\n";
    }
    $p = static function ( $text ) {
        return "<!-- wp:paragraph -->\n<p>" . esc_html( $text ) . "</p>\n<!-- /wp:paragraph -->\n\n";
    };
    return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . esc_html__( 'Xaluca Luxury Desert Camp', 'mde' ) . "</h2>\n<!-- /wp:heading -->\n\n"
        . $p( __( 'This camp is run by the Xaluca group in the dunes of Erg Chebbi.', 'mde' ) )
        . "<!-- wp:list -->\n<ul class=\"wp-block-list\">\n" . $list . "</ul>\n<!-- /wp:list -->\n\n"
        . $p( __( 'Ask us if this camp is available for your dates and what it costs.', 'mde' ) );
}

// Once: add the section after the accommodation page's introduction, where it can be edited.
add_action( 'admin_init', static function () {
    if ( get_option( 'tpm9_xaluca_added' ) || ! current_user_can( 'unfiltered_html' ) ) {
        return;
    }
    update_option( 'tpm9_xaluca_added', 1, false );
    $page = get_page_by_path( 'accommodation' );
    if ( $page && false === stripos( $page->post_content, 'Xaluca' ) ) {
        wp_update_post( wp_slash( array( 'ID' => $page->ID, 'post_content' => tpm9_insert_section( $page->post_content, tpm9_xaluca_blocks() ) ) ) );
    }
}, 25 );
