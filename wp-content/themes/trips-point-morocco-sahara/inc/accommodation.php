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
            'label' => $label,
            'html'  => $part,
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
