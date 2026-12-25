<?php
/**
 * One-time new wording for the private 3-day Marrakech to Merzouga tour.
 * Every fact comes from the tour's own earlier text; no new prices, hotels or promises.
 *
 * @package TripsPoint
 */

defined( 'ABSPATH' ) || exit;

/** Meta key => array( md5 of the old value, new value ). A field the owner has changed is left alone. */
function tpm9_merzouga_copy() {
    return array(
        '_mde_highlights'     => array(
            'b6ddba844cf596ecf560d20db16ca21f',
            "Two very different nights: a valley bed in the Dades, then a camp among the dunes\n"
            . "Morning light on the earthen towers of Aït Ben Haddou, a UNESCO World Heritage ksar\n"
            . "The Tizi n’Tichka road, up to 2,260 metres and down towards the desert side\n"
            . "A walk on the floor of Todra Gorge, with rock walls about 300 metres high\n"
            . "Your first view of Erg Chebbi from the back of a camel, as the sand turns orange\n"
            . "A different road home, through N’Kob and the palm groves of the Draa Valley\n"
            . "A car and driver for your group alone, so photo and coffee stops are yours to call",
        ),
        '_mde_itinerary'      => array(
            '83d658e970e899af18f51f0d785126e8',
            "Over the Atlas to the Dades Valley | <p>Your driver collects you in Marrakech at about 07:30. The road winds up to the Tizi n’Tichka pass, then drops to Aït Ben Haddou, where you have time to climb through the old village. After lunch you pass Ouarzazate and the Valley of Roses and reach the Dades Valley for dinner and your first night. About 6 hours of driving, plus stops.</p> | Day 1\n"
            . "Through Todra Gorge to the sand | <p>After breakfast, stretch your legs between the high walls of Todra Gorge. The land then opens out past Tinejdad, Erfoud and Rissani to Merzouga. Late in the afternoon you swap the car for a camel, watch the sun set over Erg Chebbi, and have dinner at the camp. About 5 hours of driving, plus stops.</p> | Day 2\n"
            . "Sunrise, then the southern way home | <p>Get up for sunrise, ride back to Merzouga and have breakfast. The return takes you through Alnif, N’Kob and the Draa Valley before crossing the High Atlas again. You reach Marrakech in the evening. It is the longest day, with about 9 hours of driving, plus stops.</p> | Day 3",
        ),
        '_mde_faq'            => array(
            'b4409d75c98b36873eb6e574940205e7',
            "Will other travellers join us? | No. The car and driver are booked for your group only. You decide when to pause for a photo or a mint tea.\n"
            . "Where do you pick us up? | At your riad or hotel in Marrakech, at about 07:30. Cars cannot enter parts of the medina, so your driver will meet you at the closest gate or square. Send us the name of your riad when you book.\n"
            . "How much time is spent in the car? | Roughly 6 hours on the first day, 5 on the second and 9 on the third, not counting stops. The mountain road has many bends, so tell us if you get car sick.\n"
            . "Is lunch included? | No. Dinner and breakfast are included on both nights. Lunches and drinks are paid as you go.\n"
            . "What goes with me to the camp? | A small overnight bag with a warm layer and your toiletries. Your large luggage stays in the vehicle.\n"
            . "Can we end the trip in Fes? | Yes. Ask when you book and day three finishes in Fes, about 7 hours from Merzouga. Our Marrakech to Fes desert tour follows that route.\n"
            . "We would rather not ride a camel. Is that fine? | Yes. A 4x4 can take you to the camp. Tell us when you book.",
        ),
        '_mde_important_info' => array(
            'b9783b5954aac0f4d771262e7d901451',
            "Keep the evening of day 3 free: book any flight or train out of Marrakech for the next morning or later\n"
            . "From November to March the desert is cold after dark, so pack a warm layer\n"
            . "Bring a small bag for the night at camp; large luggage stays in the vehicle",
        ),
    );
}

/** The new overview as array( tag, text ) pairs. */
function tpm9_merzouga_overview() {
    return array(
        array( 'p', 'Three days take you from the lanes of Marrakech to the dunes of Erg Chebbi and back again. You sleep once in the green Dades Valley and once on the sand, with your own driver and car all the way.' ),
        array( 'h3', 'Day 1: up and over the mountains' ),
        array( 'p', 'The morning is for the High Atlas. You cross the Tizi n’Tichka pass, walk up through the old village of Aït Ben Haddou and follow the Valley of Roses to your bed in the Dades.' ),
        array( 'h3', 'Day 2: from rock to sand' ),
        array( 'p', 'First the narrow walls of Todra Gorge, then wide open country to Merzouga. A camel carries you into the dunes in time for sunset, and dinner waits at the camp.' ),
        array( 'h3', 'Day 3: home by another road' ),
        array( 'p', 'Watch the sun come up, then head west through N’Kob and the Draa Valley. It is a long drive, and you are back in Marrakech in the evening.' ),
        array( 'h3', 'Is this trip for you?' ),
        array( 'p', 'Choose it if you want the desert without sharing a minibus and you do not mind long hours on the road. If your time is very short or long drives are hard for you, ask us about a shorter route.' ),
    );
}

/** The content with the old opening paragraph swapped for the new overview. */
function tpm9_merzouga_content( $content ) {
    $blocks = has_blocks( $content );
    $new    = '';
    foreach ( tpm9_merzouga_overview() as list( $tag, $text ) ) {
        $html = "<$tag" . ( $blocks && 'h3' === $tag ? ' class="wp-block-heading"' : '' ) . '>' . esc_html( $text ) . "</$tag>";
        if ( $blocks ) {
            $open  = 'h3' === $tag ? 'heading {"level":3}' : 'paragraph';
            $close = 'h3' === $tag ? 'heading' : 'paragraph';
            $html  = "<!-- wp:$open -->\n$html\n<!-- /wp:$close -->";
        }
        $new .= $html . "\n\n";
    }
    $old = '~(?:<!-- wp:paragraph[^>]*-->\s*)?(?:<p[^>]*>)?\s*On the first evening, you.{1,8}ll sit down to dinner.*?for your group\.(?:\s*</p>)?(?:\s*<!-- /wp:paragraph -->)?~su';
    return preg_replace_callback( $old, static function () use ( $new ) {
        return trim( $new );
    }, $content, 1 );
}

add_action( 'admin_init', static function () {
    if ( get_option( 'tpm9_merzouga_copy_done' ) || ! current_user_can( 'unfiltered_html' ) ) {
        return;
    }
    $tour = get_page_by_path( 'private-3-day-marrakech-to-merzouga-desert-tour', OBJECT, 'mde_tour' );
    if ( ! $tour ) {
        return;
    }
    update_option( 'tpm9_merzouga_copy_done', 1, false );
    foreach ( tpm9_merzouga_copy() as $key => list( $old, $new ) ) {
        $now = trim( str_replace( "\r\n", "\n", (string) get_post_meta( $tour->ID, $key, true ) ) );
        if ( md5( $now ) === $old ) {
            update_post_meta( $tour->ID, $key, wp_slash( $new ) );
        }
    }
    $post    = array( 'ID' => $tour->ID );
    $content = tpm9_merzouga_content( $tour->post_content );
    if ( $content && $content !== $tour->post_content ) {
        $post['post_content'] = $content;
    }
    if ( 'Travel with your own driver through the High Atlas and Todra Gorge, then spend a night at Erg Chebbi before returning to Marrakech.' === $tour->post_excerpt ) {
        $post['post_excerpt'] = 'A private three-day trip from Marrakech with one night in the Dades Valley and one in the Erg Chebbi dunes, coming home through the Draa Valley.';
    }
    if ( count( $post ) > 1 ) {
        wp_update_post( wp_slash( $post ) );
    }
}, 30 );
