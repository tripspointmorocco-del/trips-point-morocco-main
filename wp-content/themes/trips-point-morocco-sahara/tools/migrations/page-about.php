<?php
/**
 * About page: photo-and-text intro, two columns of lists and approach, a six-point grid and a
 * closing photo row, in the theme's own styles.
 *
 * Only facts the site already states are used (Marrakech team, private and shared trips, costs
 * explained up front, personal confirmation, online deposit and cash balance, free cancellation up
 * to 48 hours before departure, Tripadvisor listing, licensed company). Photos come from the media
 * library; choose them with photo1=<ID or file name> photo2=<ID or file name> (defaults:
 * hero-desert.jpg and desert-tour-5.jpeg). A missing photo is left out, never replaced.
 * The page's old content and intro are saved first; rollback puts them back.
 *
 * Run with WP-CLI from the WordPress root, or from Tools → Trips Point updates:
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/page-about.php            # dry run
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/page-about.php apply      # write
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/page-about.php rollback   # undo
 *
 * @package TripsPoint
 */

if ( ! ( defined( 'WP_CLI' ) && WP_CLI ) && ! defined( 'TPM9_MIGRATION_WEB' ) ) {
	exit;
}
require_once __DIR__ . '/io.php';

$tpma_args  = isset( $args ) && is_array( $args ) ? $args : array();
$tpma_apply = in_array( 'apply', $tpma_args, true );
$tpma_undo  = in_array( 'rollback', $tpma_args, true );
$tpma_want  = array( 1 => 'hero-desert.jpg', 2 => 'desert-tour-5.jpeg' );
foreach ( $tpma_args as $tpma_arg ) {
	if ( preg_match( '/^(?:--)?photo([12])=(.+)$/', $tpma_arg, $tpma_m ) ) {
		$tpma_want[ (int) $tpma_m[1] ] = $tpma_m[2];
	}
}

if ( $tpma_undo ) {
	$log = get_option( 'tpm_about_page_log', array() );
	if ( ! $log ) {
		TPM9_Migration_IO::success( 'Nothing to roll back.' );
		return;
	}
	wp_update_post( wp_slash( array( 'ID' => $log['id'], 'post_content' => $log['content'], 'post_excerpt' => $log['excerpt'] ) ) );
	delete_option( 'tpm_about_page_log' );
	do_action( 'litespeed_purge_all' );
	TPM9_Migration_IO::success( sprintf( 'Restored the old About page (#%d).', $log['id'] ) );
	return;
}

/* Helpers --------------------------------------------------------------------- */

function tpma_group( $class, array $blocks ) {
	return "<!-- wp:group {\"className\":\"" . $class . "\"} -->\n<div class=\"wp-block-group " . $class . "\">\n" . implode( "\n\n", $blocks ) . "\n</div>\n<!-- /wp:group -->";
}

function tpma_h( $text, $level = 2, $class = '' ) {
	$attrs = array();
	if ( 2 !== $level ) {
		$attrs['level'] = $level;
	}
	if ( '' !== $class ) {
		$attrs['className'] = $class;
	}
	return '<!-- wp:heading' . ( $attrs ? ' ' . wp_json_encode( $attrs ) : '' ) . " -->\n<h" . $level . ' class="wp-block-heading' . ( '' !== $class ? ' ' . $class : '' ) . '">' . esc_html( $text ) . '</h' . $level . ">\n<!-- /wp:heading -->";
}

function tpma_p( $html, $class = '' ) {
	return '<!-- wp:paragraph' . ( '' !== $class ? ' {"className":"' . $class . '"}' : '' ) . " -->\n<p" . ( '' !== $class ? ' class="' . $class . '"' : '' ) . '>' . $html . "</p>\n<!-- /wp:paragraph -->";
}

function tpma_a( $label, $url ) {
	return '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
}

function tpma_list( array $items ) {
	$out = '';
	foreach ( $items as $item ) {
		$out .= "<!-- wp:list-item -->\n<li>" . esc_html( $item ) . "</li>\n<!-- /wp:list-item -->\n";
	}
	return "<!-- wp:list -->\n<ul class=\"wp-block-list\">\n" . $out . "</ul>\n<!-- /wp:list -->";
}

function tpma_buttons( array $buttons ) {
	$out = '';
	foreach ( $buttons as $b ) {
		$out .= "<!-- wp:button -->\n<div class=\"wp-block-button\"><a class=\"wp-block-button__link wp-element-button\" href=\"" . esc_url( $b[1] ) . '">' . esc_html( $b[0] ) . "</a></div>\n<!-- /wp:button -->\n";
	}
	return "<!-- wp:buttons -->\n<div class=\"wp-block-buttons\">" . $out . "</div>\n<!-- /wp:buttons -->";
}

function tpma_image( $id, $class ) {
	$url = $id ? wp_get_attachment_image_url( $id, 'large' ) : '';
	if ( ! $url ) {
		return '';
	}
	$alt = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
	return '<!-- wp:image ' . wp_json_encode( array( 'id' => $id, 'sizeSlug' => 'large', 'linkDestination' => 'none', 'className' => $class ) ) . " -->\n"
		. '<figure class="wp-block-image size-large ' . $class . '"><img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" class="wp-image-' . (int) $id . '"/></figure>' . "\n<!-- /wp:image -->";
}

function tpma_feature( $title, $text ) {
	return tpma_group( 'tp-about__feature', array(
		tpma_h( $title, 3, 'tp-about__feature-title' ),
		tpma_p( esc_html( $text ) ),
	) );
}

/** Attachment ID by ID or exact file name; 0 when not in the media library. */
function tpma_find_image( $wanted ) {
	if ( ctype_digit( (string) $wanted ) ) {
		return wp_attachment_is_image( (int) $wanted ) ? (int) $wanted : 0;
	}
	$ids = get_posts( array(
		'post_type'        => 'attachment',
		'post_status'      => 'inherit',
		'post_mime_type'   => 'image',
		'numberposts'      => 20,
		'fields'           => 'ids',
		'orderby'          => 'ID',
		'order'            => 'ASC',
		'suppress_filters' => true,
		'meta_query'       => array( array( 'key' => '_wp_attached_file', 'value' => $wanted, 'compare' => 'LIKE' ) ),
	) );
	foreach ( $ids as $id ) {
		if ( basename( (string) get_post_meta( $id, '_wp_attached_file', true ) ) === $wanted ) {
			return (int) $id;
		}
	}
	return 0;
}

/* Content --------------------------------------------------------------------- */

$tpma_tours   = function_exists( 'tpm9_tours_archive_url' ) ? tpm9_tours_archive_url() : home_url( '/tours/' );
$tpma_contact = function_exists( 'tpm9_page_url' ) ? tpm9_page_url( 'contact' ) : home_url( '/contact/' );
$tpma_plan    = function_exists( 'tpm9_page_url' ) ? tpm9_page_url( 'plan-your-trip' ) : home_url( '/plan-your-trip/' );
$tpma_terms   = home_url( '/terms-and-conditions/' );
$tpma_book    = home_url( '/checkout/' );

$tpma_photo1 = tpma_find_image( $tpma_want[1] );
$tpma_photo2 = tpma_find_image( $tpma_want[2] );
foreach ( array( 1, 2 ) as $tpma_n ) {
	$tpma_id = 1 === $tpma_n ? $tpma_photo1 : $tpma_photo2;
	if ( $tpma_id ) {
		TPM9_Migration_IO::log( sprintf( '  - photo %d: #%d %s', $tpma_n, $tpma_id, basename( (string) get_post_meta( $tpma_id, '_wp_attached_file', true ) ) ) );
	} else {
		TPM9_Migration_IO::warning( sprintf( 'Photo %d ("%s") is not in the media library, so that photo is left out. Pass photo%d=<attachment ID or file name> to choose one.', $tpma_n, $tpma_want[ $tpma_n ], $tpma_n ) );
	}
}

$tpma_intro_text = tpma_group( 'tp-about__text', array(
	tpma_p( esc_html__( 'About', 'mde' ), 'tp-about__kicker' ),
	tpma_h( __( 'We plan the roads we travel', 'mde' ), 2, 'tp-about__title' ),
	tpma_p( esc_html__( 'Trips Point Morocco is a local team based in Marrakech. We organise private and shared desert journeys, mountain outings and day trips to the Atlantic coast. We work directly with drivers, guides and camp hosts to put the different parts of your trip together.', 'mde' ) ),
	tpma_p( esc_html__( 'We are a licensed travel company, and you can find us listed in Marrakech on Tripadvisor under Trips Point Morocco.', 'mde' ) ),
) );

$tpma_blocks = array();

// 1. Photo and introduction.
$tpma_img1     = tpma_image( $tpma_photo1, 'tp-about__photo' );
$tpma_blocks[] = tpma_group( 'tp-about__split' . ( $tpma_img1 ? '' : ' tp-about__split--text' ), array_filter( array( $tpma_img1, $tpma_intro_text ) ) );

// 2. Two columns: what we organise and how we work.
$tpma_blocks[] = tpma_group( 'tp-about__cols', array(
	tpma_group( 'tp-about__col', array(
		tpma_h( __( 'What we organise', 'mde' ), 2, 'tp-about__subtitle' ),
		tpma_list( array(
			__( 'Desert journeys from Marrakech: private or shared, with a night in a desert camp.', 'mde' ),
			__( 'Mountain outings in the Atlas, from short walks to full days.', 'mde' ),
			__( 'Day trips to the Atlantic coast, including Essaouira.', 'mde' ),
			__( 'Tailor-made routes when none of the departures fit your dates.', 'mde' ),
		) ),
		tpma_p( tpma_a( __( 'Compare tours', 'mde' ), $tpma_tours ) ),
	) ),
	tpma_group( 'tp-about__col', array(
		tpma_h( __( 'Our first question is often about your last day', 'mde' ), 2, 'tp-about__subtitle' ),
		tpma_p( esc_html__( 'Where do you need to be after the desert? If you have a riad booked in Fes, the road north from Merzouga can take you there. If you’re flying home from Marrakech, we’ll talk through the return drive before you choose your dates.', 'mde' ) ),
		tpma_p( esc_html__( 'The same thinking applies to a single day. A family looking for a short walk near Imlil will want a different plan from someone hoping to spend the afternoon exploring the lanes of Essaouira.', 'mde' ) ),
		tpma_h( __( 'Choose who you travel with', 'mde' ), 2, 'tp-about__subtitle' ),
		tpma_p( esc_html__( 'On a private journey, you can plan breaks around your group. On a shared departure, you’ll meet other travellers and follow the same timetable. We can explain how the transport, rooms and camp arrangements differ before you decide.', 'mde' ) ),
	) ),
) );

// 3. Six points.
$tpma_blocks[] = tpma_group( 'tp-about__easy', array(
	tpma_h( __( 'We make the whole process easy', 'mde' ), 2, 'tp-about__center-title' ),
	tpma_group( 'tp-about__grid', array(
		tpma_feature( __( 'A local team', 'mde' ), __( 'We are based in Marrakech and work directly with drivers, guides and camp hosts.', 'mde' ) ),
		tpma_feature( __( 'Private or shared', 'mde' ), __( 'Travel with your own group, or join a shared departure and meet other travellers.', 'mde' ) ),
		tpma_feature( __( 'Costs explained up front', 'mde' ), __( 'We tell you which visits you may need to pay for separately, before you choose.', 'mde' ) ),
		tpma_feature( __( 'Personal confirmation', 'mde' ), __( 'We confirm every booking request personally, by email or WhatsApp.', 'mde' ) ),
		tpma_feature( __( 'Simple payment', 'mde' ), __( 'Pay a deposit online to secure your place, and the balance in cash when you meet us.', 'mde' ) ),
		tpma_feature( __( 'Flexible cancellation', 'mde' ), __( 'Cancel for free up to 48 hours before departure.', 'mde' ) ),
	) ),
	tpma_p( tpma_a( __( 'How booking works', 'mde' ), $tpma_book ) . ' · ' . tpma_a( __( 'Terms and conditions', 'mde' ), $tpma_terms ), 'tp-about__more' ),
) );

// 4. Photo and closing text.
$tpma_img2     = tpma_image( $tpma_photo2, 'tp-about__photo' );
$tpma_blocks[] = tpma_group( 'tp-about__split tp-about__split--flip' . ( $tpma_img2 ? '' : ' tp-about__split--text' ), array_filter( array(
	$tpma_img2,
	tpma_group( 'tp-about__text', array(
		tpma_p( esc_html__( 'We help you plan your journey', 'mde' ), 'tp-about__kicker' ),
		tpma_h( __( 'What happens when you get in touch?', 'mde' ), 2, 'tp-about__title' ),
		tpma_p( esc_html__( 'Send your dates, your group size and one place you’d love to see. Tell us about any fixed plans, from a flight to a family lunch. We’ll help you compare the driving days, overnight stops and costs, including which visits you may need to pay for separately.', 'mde' ) ),
		tpma_buttons( array(
			array( __( 'Compare tours', 'mde' ), $tpma_tours ),
			array( __( 'Plan a private trip', 'mde' ), $tpma_plan ),
			array( __( 'Talk to our team', 'mde' ), $tpma_contact ),
		) ),
	) ),
) ) );

$tpma_content = tpma_group( 'tp-about', $tpma_blocks );

$tpma_post = get_page_by_path( 'about', OBJECT, 'page' );
if ( ! $tpma_post ) {
	TPM9_Migration_IO::error( 'No page with the address /about/.' );
}
TPM9_Migration_IO::log( sprintf( '  - /about/ (page #%d): %d characters of old content replaced by %d', $tpma_post->ID, strlen( $tpma_post->post_content ), strlen( $tpma_content ) ) );
if ( ! $tpma_apply ) {
	TPM9_Migration_IO::log( '' );
	TPM9_Migration_IO::success( 'Dry run: 1 page. Run again with "apply" to write it.' );
	return;
}

update_option( 'tpm_about_page_log', array( 'id' => $tpma_post->ID, 'content' => $tpma_post->post_content, 'excerpt' => $tpma_post->post_excerpt ), false );
wp_update_post( wp_slash( array(
	'ID'           => $tpma_post->ID,
	'post_content' => $tpma_content,
	'post_excerpt' => __( 'A local team in Marrakech planning private and shared desert journeys, mountain outings and coast day trips.', 'mde' ),
) ) );
do_action( 'litespeed_purge_all' );
TPM9_Migration_IO::success( 'About page written (undo with "rollback"). Open it at phone and desktop width.' );
