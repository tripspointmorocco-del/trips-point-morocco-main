<?php
/**
 * Pages: About, Terms and Conditions, Checkout.
 *
 * Writes finished content into the three pages, in the theme's own block styles (article
 * sections and call-out boxes), so they match the rest of the site:
 *   - About: the existing text, kept as written, plus how a booking works and what to expect.
 *   - Terms and Conditions: booking, payment (online deposit, balance in cash), cancellation up to
 *     48 hours before departure, changes, traveller responsibilities, data and complaints.
 *   - Checkout: how to book, step by step, with payment and cancellation in plain words.
 * Each page's old content and short intro are saved first; rollback puts them back.
 *
 * Run with WP-CLI from the WordPress root, or from Tools → Trips Point updates:
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/pages-about-terms-checkout.php           # dry run
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/pages-about-terms-checkout.php apply     # write
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/pages-about-terms-checkout.php rollback  # undo
 *
 * The policy values (48 hours, deposit online and balance in cash) come from the owner. Have the
 * Terms read by someone who knows Moroccan consumer and travel-agency law before relying on them.
 *
 * @package TripsPoint
 */

if ( ! ( defined( 'WP_CLI' ) && WP_CLI ) && ! defined( 'TPM9_MIGRATION_WEB' ) ) {
	exit;
}
require_once __DIR__ . '/io.php';

$tpmp_args  = isset( $args ) && is_array( $args ) ? $args : array();
$tpmp_apply = in_array( 'apply', $tpmp_args, true );
$tpmp_undo  = in_array( 'rollback', $tpmp_args, true );

if ( $tpmp_undo ) {
	$log = get_option( 'tpm_pages_log', array() );
	if ( ! $log ) {
		TPM9_Migration_IO::success( 'Nothing to roll back.' );
		return;
	}
	foreach ( array_reverse( $log ) as $entry ) {
		wp_update_post( wp_slash( array( 'ID' => $entry['id'], 'post_content' => $entry['content'], 'post_excerpt' => $entry['excerpt'] ) ) );
		TPM9_Migration_IO::log( sprintf( 'restored page #%d (%s)', $entry['id'], $entry['slug'] ) );
	}
	delete_option( 'tpm_pages_log' );
	do_action( 'litespeed_purge_all' );
	TPM9_Migration_IO::success( sprintf( 'Rolled back %d pages.', count( $log ) ) );
	return;
}

/* Block helpers --------------------------------------------------------------- */

function tpmp_h( $text, $level = 2 ) {
	return '<!-- wp:heading' . ( 2 === $level ? '' : ' {"level":' . $level . '}' ) . " -->\n<h" . $level . ' class="wp-block-heading">' . esc_html( $text ) . '</h' . $level . ">\n<!-- /wp:heading -->";
}

/** Paragraph; $html may hold links built with tpmp_a(). */
function tpmp_p( $html ) {
	return "<!-- wp:paragraph -->\n<p>" . $html . "</p>\n<!-- /wp:paragraph -->";
}

function tpmp_a( $label, $url ) {
	return '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
}

function tpmp_list( array $items, $ordered = false ) {
	$out = '';
	foreach ( $items as $item ) {
		$out .= "<!-- wp:list-item -->\n<li>" . $item . "</li>\n<!-- /wp:list-item -->\n";
	}
	$tag = $ordered ? 'ol' : 'ul';
	return '<!-- wp:list' . ( $ordered ? ' {"ordered":true}' : '' ) . " -->\n<" . $tag . ' class="wp-block-list">' . "\n" . $out . '</' . $tag . ">\n<!-- /wp:list -->";
}

function tpmp_section( array $blocks ) {
	return "<!-- wp:group {\"className\":\"is-style-article-section\"} -->\n<div class=\"wp-block-group is-style-article-section\">\n" . implode( "\n\n", $blocks ) . "\n</div>\n<!-- /wp:group -->";
}

function tpmp_callout( $title, array $blocks ) {
	return "<!-- wp:group {\"className\":\"is-style-article-callout\"} -->\n<div class=\"wp-block-group is-style-article-callout\">\n" . tpmp_h( $title, 3 ) . "\n\n" . implode( "\n\n", $blocks ) . "\n</div>\n<!-- /wp:group -->";
}

/** Buttons: array of array( label, url ). */
function tpmp_buttons( array $buttons ) {
	$out = '';
	foreach ( $buttons as $b ) {
		$out .= "<!-- wp:button -->\n<div class=\"wp-block-button\"><a class=\"wp-block-button__link wp-element-button\" href=\"" . esc_url( $b[1] ) . '">' . esc_html( $b[0] ) . "</a></div>\n<!-- /wp:button -->\n";
	}
	return "<!-- wp:buttons -->\n<div class=\"wp-block-buttons\">" . $out . "</div>\n<!-- /wp:buttons -->";
}

/* URLs ------------------------------------------------------------------------ */

$tpmp_tours    = function_exists( 'tpm9_tours_archive_url' ) ? tpm9_tours_archive_url() : home_url( '/tours/' );
$tpmp_contact  = function_exists( 'tpm9_page_url' ) ? tpm9_page_url( 'contact' ) : home_url( '/contact/' );
$tpmp_plan     = function_exists( 'tpm9_page_url' ) ? tpm9_page_url( 'plan-your-trip' ) : home_url( '/plan-your-trip/' );
$tpmp_whatsapp = function_exists( 'tpm9_whatsapp_chat_url' ) && tpm9_whatsapp_chat_url() ? tpm9_whatsapp_chat_url() : 'https://wa.me/212688878684';
$tpmp_terms    = home_url( '/terms-and-conditions/' );
$tpmp_checkout = home_url( '/checkout/' );

/* About ----------------------------------------------------------------------- */

$tpmp_about = implode( "\n\n", array(
	tpmp_section( array(
		tpmp_h( __( 'We plan the roads we travel', 'mde' ) ),
		tpmp_p( esc_html__( 'Trips Point Morocco is a local team based in Marrakech. We organise private and shared desert journeys, mountain outings and day trips to the Atlantic coast. We work directly with drivers, guides and camp hosts to put the different parts of your trip together.', 'mde' ) ),
		tpmp_p( esc_html__( 'We are a licensed travel company, and you can find us listed in Marrakech on Tripadvisor under Trips Point Morocco.', 'mde' ) ),
	) ),
	tpmp_section( array(
		tpmp_h( __( 'Our first question is often about your last day', 'mde' ) ),
		tpmp_p( esc_html__( 'Where do you need to be after the desert? If you have a riad booked in Fes, the road north from Merzouga can take you there. If you’re flying home from Marrakech, we’ll talk through the return drive before you choose your dates.', 'mde' ) ),
		tpmp_p( esc_html__( 'The same thinking applies to a single day. A family looking for a short walk near Imlil will want a different plan from someone hoping to spend the afternoon exploring the lanes of Essaouira.', 'mde' ) ),
	) ),
	tpmp_section( array(
		tpmp_h( __( 'Choose who you travel with', 'mde' ) ),
		tpmp_p( esc_html__( 'On a private journey, you can plan breaks around your group. On a shared departure, you’ll meet other travellers and follow the same timetable. We can explain how the transport, rooms and camp arrangements differ before you decide.', 'mde' ) ),
	) ),
	tpmp_section( array(
		tpmp_h( __( 'What we organise', 'mde' ) ),
		tpmp_list( array(
			esc_html__( 'Desert journeys from Marrakech: private or shared, with a night in a desert camp.', 'mde' ),
			esc_html__( 'Mountain outings in the Atlas, from short walks to full days.', 'mde' ),
			esc_html__( 'Day trips to the Atlantic coast, including Essaouira.', 'mde' ),
			esc_html__( 'Tailor-made routes when none of the departures fit your dates.', 'mde' ),
		) ),
		tpmp_p( tpmp_a( __( 'Compare tours', 'mde' ), $tpmp_tours ) ),
	) ),
	tpmp_section( array(
		tpmp_h( __( 'What happens when you get in touch?', 'mde' ) ),
		tpmp_p( esc_html__( 'Send your dates, your group size and one place you’d love to see. Tell us about any fixed plans, from a flight to a family lunch. We’ll help you compare the driving days, overnight stops and costs, including which visits you may need to pay for separately.', 'mde' ) ),
		tpmp_p( esc_html__( 'When you book, we confirm every request personally. You pay a deposit online to secure your place and the balance in cash when you meet us in Morocco.', 'mde' ) . ' ' . tpmp_a( __( 'How booking works', 'mde' ), $tpmp_checkout ) . '.' ),
	) ),
	tpmp_callout( __( 'Ready to plan your trip?', 'mde' ), array(
		tpmp_p( esc_html__( 'Tell us your dates and group size and we will suggest a route.', 'mde' ) ),
		tpmp_buttons( array(
			array( __( 'Compare tours', 'mde' ), $tpmp_tours ),
			array( __( 'Plan a private trip', 'mde' ), $tpmp_plan ),
			array( __( 'Talk to our team', 'mde' ), $tpmp_contact ),
		) ),
	) ),
) );

/* Terms and Conditions -------------------------------------------------------- */

$tpmp_terms_blocks = array(
	tpmp_callout( __( 'In short', 'mde' ), array(
		tpmp_list( array(
			esc_html__( 'You send a booking request and we confirm it personally.', 'mde' ),
			esc_html__( 'You pay a deposit online to secure your place. You pay the balance in cash when you meet us in Morocco.', 'mde' ),
			esc_html__( 'You can cancel for free up to 48 hours before departure.', 'mde' ),
		) ),
		tpmp_p( esc_html__( 'These are the terms for every tour booked with Trips Point Morocco. Please read them before you book.', 'mde' ) ),
	) ),
	tpmp_section( array(
		tpmp_h( __( '1. Who we are', 'mde' ) ),
		tpmp_p( esc_html__( 'Trips Point Morocco is a licensed travel company based in Marrakech, Morocco. In these terms, “we” and “us” mean Trips Point Morocco, and “you” means the person who makes the booking, for yourself and for everyone in your group.', 'mde' ) . ' ' . tpmp_a( __( 'Contact us', 'mde' ), $tpmp_contact ) . '.' ),
	) ),
	tpmp_section( array(
		tpmp_h( __( '2. Booking and confirmation', 'mde' ) ),
		tpmp_p( esc_html__( 'You choose a tour, a date and the number of travellers on the tour page and send your details. This is a booking request, not yet a confirmed booking.', 'mde' ) ),
		tpmp_p( esc_html__( 'Your booking is confirmed when we confirm availability for your date and receive your deposit. We confirm every request personally, by email or WhatsApp. Please check that your name, email address and phone number are correct, because we use them to reach you.', 'mde' ) ),
	) ),
	tpmp_section( array(
		tpmp_h( __( '3. Prices and payment', 'mde' ) ),
		tpmp_list( array(
			esc_html__( 'The price is shown on the tour page, in the currency shown there, for the number of travellers you choose.', 'mde' ),
			esc_html__( 'You pay a deposit online to confirm your booking. The deposit and the balance still due are shown before you confirm.', 'mde' ),
			esc_html__( 'You pay the balance in cash when you meet us in Morocco.', 'mde' ),
			esc_html__( 'The tour page lists what is included and what is not. Entrance fees, meals and extras that are not included are paid by you on the day. We tell you which ones when we talk through your trip.', 'mde' ),
		) ),
	) ),
	tpmp_section( array(
		tpmp_h( __( '4. If you cancel', 'mde' ) ),
		tpmp_p( esc_html__( 'You can cancel for free up to 48 hours before departure. We refund what you have paid.', 'mde' ) ),
		tpmp_p( esc_html__( 'If you cancel less than 48 hours before departure, or you do not arrive at the meeting point, we keep the deposit. If a tour has different conditions, they are shown on its page before you book and apply instead.', 'mde' ) ),
		tpmp_p( esc_html__( 'To cancel, send us a message by email or WhatsApp with your booking reference.', 'mde' ) ),
	) ),
	tpmp_section( array(
		tpmp_h( __( '5. If you want to change your booking', 'mde' ) ),
		tpmp_p( esc_html__( 'Tell us as early as you can if you need a different date or fewer or more travellers. We will do our best to change your booking, depending on availability. If we cannot, the cancellation terms above apply.', 'mde' ) ),
	) ),
	tpmp_section( array(
		tpmp_h( __( '6. If we need to change or cancel', 'mde' ) ),
		tpmp_p( esc_html__( 'Weather, road closures, safety advice or too few travellers on a shared departure can force us to change a route or a date. When this happens we tell you as soon as we can and offer another date or route. If you do not want it, we refund everything you have paid for that tour.', 'mde' ) ),
	) ),
	tpmp_section( array(
		tpmp_h( __( '7. Your responsibilities as a traveller', 'mde' ) ),
		tpmp_list( array(
			esc_html__( 'Bring the passport or identity document you need for your trip, and check the entry rules for your nationality.', 'mde' ),
			esc_html__( 'Tell us about any medical condition, mobility need or dietary requirement before the trip, so we can plan for it.', 'mde' ),
			esc_html__( 'Be at the meeting point at the agreed time. We cannot always wait for late arrivals, because the day’s route depends on it.', 'mde' ),
			esc_html__( 'Follow your guide’s and driver’s instructions, especially in the desert, in the mountains and on the road.', 'mde' ),
			esc_html__( 'Take care of your own belongings and any travel insurance you want for your trip. We recommend that every traveller has travel insurance.', 'mde' ),
		) ),
	) ),
	tpmp_section( array(
		tpmp_h( __( '8. Safety and conditions on the road', 'mde' ) ),
		tpmp_p( esc_html__( 'Morocco’s roads, desert tracks and mountain paths can be long, hot, cold or rough. Timings in an itinerary are estimates, because traffic, weather and road conditions change. Your guide may adjust the day to keep you safe and comfortable.', 'mde' ) ),
		tpmp_p( esc_html__( 'Nothing in these terms limits your rights under Moroccan consumer protection law (Law 31-08).', 'mde' ) ),
	) ),
	tpmp_section( array(
		tpmp_h( __( '9. Your personal data', 'mde' ) ),
		tpmp_p( esc_html__( 'We use the details you give us, such as your name, email address, phone number and the trip you choose, to answer you, handle your booking and run your tour. You can ask us to see, correct or delete your details, as Moroccan data protection law (Law 09-08) allows. Contact us and we will reply.', 'mde' ) ),
	) ),
	tpmp_section( array(
		tpmp_h( __( '10. Questions and complaints', 'mde' ) ),
		tpmp_p( esc_html__( 'If something goes wrong on your trip, tell your guide or us straight away so we can fix it while you are still travelling. If you are not happy afterwards, write to us with your booking reference and what happened. We read every message and reply personally.', 'mde' ) . ' ' . tpmp_a( __( 'Contact us', 'mde' ), $tpmp_contact ) . '.' ),
	) ),
	tpmp_section( array(
		tpmp_h( __( '11. Changes to these terms', 'mde' ) ),
		tpmp_p( esc_html__( 'We may update these terms. The terms that applied when you booked are the ones that apply to your booking. These terms are governed by the laws of Morocco.', 'mde' ) ),
		/* translators: %s: date. */
		tpmp_p( sprintf( esc_html__( 'Last updated: %s.', 'mde' ), esc_html( wp_date( 'j F Y' ) ) ) ),
	) ),
);
$tpmp_terms_content = implode( "\n\n", $tpmp_terms_blocks );

/* Checkout -------------------------------------------------------------------- */

$tpmp_checkout_content = implode( "\n\n", array(
	tpmp_section( array(
		tpmp_h( __( 'How to book', 'mde' ) ),
		tpmp_list( array(
			tpmp_a( __( 'Choose your tour', 'mde' ), $tpmp_tours ) . ' ' . esc_html__( 'and read the itinerary, what is included and the cancellation line.', 'mde' ),
			esc_html__( 'Pick your date and the number of travellers in the booking panel on the tour page.', 'mde' ),
			esc_html__( 'Enter your name, email address and phone number. Make sure they are correct, because we use them to reach you.', 'mde' ),
			esc_html__( 'Review the amount due today and the balance still to pay, then send your request.', 'mde' ),
			esc_html__( 'We confirm your booking personally by email or WhatsApp.', 'mde' ),
		), true ),
	) ),
	tpmp_section( array(
		tpmp_h( __( 'What you pay, and when', 'mde' ) ),
		tpmp_list( array(
			esc_html__( 'Today: a deposit, paid online, to secure your place. The amount is shown in the booking panel before you confirm.', 'mde' ),
			esc_html__( 'In Morocco: the balance, in cash, when you meet us.', 'mde' ),
			esc_html__( 'On the day: entrance fees, meals or extras that the tour page lists as not included.', 'mde' ),
		) ),
	) ),
	tpmp_callout( __( 'Cancel for free up to 48 hours before departure', 'mde' ), array(
		tpmp_p( esc_html__( 'If your plans change, send us a message with your booking reference up to 48 hours before departure and we refund what you have paid.', 'mde' ) . ' ' . tpmp_a( __( 'Read the full terms', 'mde' ), $tpmp_terms ) . '.' ),
	) ),
	tpmp_section( array(
		tpmp_h( __( 'Need help before you book?', 'mde' ) ),
		tpmp_p( esc_html__( 'Not sure which tour fits your dates, or how to get to your next stop afterwards? Send us your dates and group size and we will help you compare.', 'mde' ) ),
		tpmp_buttons( array(
			array( __( 'Browse tours', 'mde' ), $tpmp_tours ),
			array( __( 'Chat on WhatsApp', 'mde' ), $tpmp_whatsapp ),
			array( __( 'Contact us', 'mde' ), $tpmp_contact ),
		) ),
	) ),
) );

$tpmp_pages = array(
	'about'                => array(
		'content' => $tpmp_about,
		'excerpt' => __( 'A local team in Marrakech planning private and shared desert journeys, mountain outings and coast day trips.', 'mde' ),
	),
	'terms-and-conditions' => array(
		'content' => $tpmp_terms_content,
		'excerpt' => __( 'How booking, payment and cancellation work, in plain words.', 'mde' ),
	),
	'checkout'             => array(
		'content' => $tpmp_checkout_content,
		'excerpt' => __( 'How to book a tour, what you pay and when, and how to cancel.', 'mde' ),
	),
);

$tpmp_plan_rows = array();
foreach ( $tpmp_pages as $tpmp_slug => $tpmp_data ) {
	$tpmp_post = get_page_by_path( $tpmp_slug, OBJECT, 'page' );
	if ( ! $tpmp_post ) {
		TPM9_Migration_IO::warning( sprintf( 'No page with the address /%s/ — skipped.', $tpmp_slug ) );
		continue;
	}
	$tpmp_plan_rows[ $tpmp_slug ] = array( $tpmp_post, $tpmp_data );
	TPM9_Migration_IO::log( sprintf( '  - /%s/ (page #%d): %d characters of old content replaced by %d', $tpmp_slug, $tpmp_post->ID, strlen( $tpmp_post->post_content ), strlen( $tpmp_data['content'] ) ) );
}
if ( ! $tpmp_plan_rows ) {
	TPM9_Migration_IO::success( 'Nothing to change.' );
	return;
}
if ( ! $tpmp_apply ) {
	TPM9_Migration_IO::log( '' );
	TPM9_Migration_IO::success( sprintf( 'Dry run: %d pages. Run again with "apply" to write them.', count( $tpmp_plan_rows ) ) );
	return;
}

$tpmp_log = get_option( 'tpm_pages_log', array() );
foreach ( $tpmp_plan_rows as $tpmp_slug => $tpmp_row ) {
	list( $tpmp_post, $tpmp_data ) = $tpmp_row;
	$tpmp_log[] = array( 'id' => $tpmp_post->ID, 'slug' => $tpmp_slug, 'content' => $tpmp_post->post_content, 'excerpt' => $tpmp_post->post_excerpt );
	update_option( 'tpm_pages_log', $tpmp_log, false );
	wp_update_post( wp_slash( array( 'ID' => $tpmp_post->ID, 'post_content' => $tpmp_data['content'], 'post_excerpt' => $tpmp_data['excerpt'] ) ) );
}
do_action( 'litespeed_purge_all' );
TPM9_Migration_IO::success( sprintf( '%d pages written (undo with "rollback"). Open each page at phone and desktop width.', count( $tpmp_plan_rows ) ) );
