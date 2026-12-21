<?php
/**
 * Privacy Policy page.
 *
 * Creates a published "Privacy Policy" page at /privacy-policy/ in the theme's own block styles
 * and makes it WordPress's Privacy Policy page (Settings → Privacy), so the footer link and the
 * login page find it. It says only what the site does: enquiries open a WhatsApp draft and are not
 * stored by the site; booking requests are stored with their details; online deposits go through
 * the payment provider; no advertising or analytics cookies are set. If the page already exists, only
 * its content is replaced, after saving the old content. Rollback restores that content, or removes
 * the page it created, and puts the old Privacy setting back.
 *
 * Run with WP-CLI from the WordPress root, or from Tools → Trips Point updates:
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/page-privacy.php            # dry run
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/page-privacy.php apply      # write
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/page-privacy.php rollback   # undo
 *
 * Have this read by someone who knows Moroccan data protection law (Law 09-08), and check whether
 * the processing must be declared to the CNDP. If analytics, a newsletter or other tools are added,
 * update the page.
 *
 * @package TripsPoint
 */

if ( ! ( defined( 'WP_CLI' ) && WP_CLI ) && ! defined( 'TPM9_MIGRATION_WEB' ) ) {
	exit;
}
require_once __DIR__ . '/io.php';

$tpmv_args  = isset( $args ) && is_array( $args ) ? $args : array();
$tpmv_apply = in_array( 'apply', $tpmv_args, true );
$tpmv_undo  = in_array( 'rollback', $tpmv_args, true );

if ( $tpmv_undo ) {
	$log = get_option( 'tpm_privacy_page_log', array() );
	if ( ! $log ) {
		TPM9_Migration_IO::success( 'Nothing to roll back.' );
		return;
	}
	update_option( 'wp_page_for_privacy_policy', (int) $log['old_setting'] );
	if ( ! empty( $log['created'] ) ) {
		wp_delete_post( (int) $log['id'], true );
		TPM9_Migration_IO::log( sprintf( 'removed the page it created (#%d)', $log['id'] ) );
	} else {
		wp_update_post( wp_slash( array( 'ID' => $log['id'], 'post_content' => $log['content'], 'post_excerpt' => $log['excerpt'] ) ) );
		TPM9_Migration_IO::log( sprintf( 'restored page #%d', $log['id'] ) );
	}
	delete_option( 'tpm_privacy_page_log' );
	do_action( 'litespeed_purge_all' );
	TPM9_Migration_IO::success( 'Rolled back.' );
	return;
}

function tpmv_h( $text ) {
	return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . esc_html( $text ) . "</h2>\n<!-- /wp:heading -->";
}

function tpmv_p( $html ) {
	return "<!-- wp:paragraph -->\n<p>" . $html . "</p>\n<!-- /wp:paragraph -->";
}

function tpmv_a( $label, $url ) {
	return '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
}

function tpmv_list( array $items ) {
	$out = '';
	foreach ( $items as $item ) {
		$out .= "<!-- wp:list-item -->\n<li>" . esc_html( $item ) . "</li>\n<!-- /wp:list-item -->\n";
	}
	return "<!-- wp:list -->\n<ul class=\"wp-block-list\">\n" . $out . "</ul>\n<!-- /wp:list -->";
}

function tpmv_section( array $blocks ) {
	return "<!-- wp:group {\"className\":\"is-style-article-section\"} -->\n<div class=\"wp-block-group is-style-article-section\">\n" . implode( "\n\n", $blocks ) . "\n</div>\n<!-- /wp:group -->";
}

$tpmv_email   = sanitize_email( (string) get_theme_mod( 'mde_email', '' ) );
$tpmv_contact = function_exists( 'tpm9_page_url' ) ? tpm9_page_url( 'contact' ) : home_url( '/contact/' );
$tpmv_terms   = home_url( '/terms-and-conditions/' );

$tpmv_reach = tpmv_a( __( 'Contact us', 'mde' ), $tpmv_contact );
if ( $tpmv_email ) {
	$tpmv_reach .= ' ' . esc_html__( 'or write to', 'mde' ) . ' ' . tpmv_a( $tpmv_email, 'mailto:' . $tpmv_email );
}

$tpmv_content = implode( "\n\n", array(
	tpmv_section( array(
		tpmv_h( __( 'Who we are', 'mde' ) ),
		tpmv_p( esc_html__( 'Trips Point Morocco is a licensed travel company based in Marrakech, Morocco. We are responsible for the personal data described on this page.', 'mde' ) . ' ' . $tpmv_reach . '.' ),
	) ),
	tpmv_section( array(
		tpmv_h( __( 'What we collect, and why', 'mde' ) ),
		tpmv_list( array(
			__( 'When you send us a question or trip enquiry: the details you type into the form (for example your name, email address, phone number and message). The form opens a message in WhatsApp for you to review and send. The website itself does not store it.', 'mde' ),
			__( 'When you send a booking request: your name, email address, phone number, the tour, the date, the number of travellers, your language and how you prefer to pay. We store these to answer you, confirm your booking and run your tour.', 'mde' ),
			__( 'When you pay a deposit online: the payment is handled by our payment provider on its secure payment page. We do not see or store your card number.', 'mde' ),
			__( 'When you message us on WhatsApp, email or phone: what you send us, so we can reply and organise your trip.', 'mde' ),
		) ),
		tpmv_p( esc_html__( 'We use this information only to answer you, to handle and confirm bookings, to run your trip and to meet our legal obligations.', 'mde' ) ),
	) ),
	tpmv_section( array(
		tpmv_h( __( 'Who sees your data', 'mde' ) ),
		tpmv_p( esc_html__( 'Our team sees what you send us. We share the details needed to run your trip, such as your name, group size and pickup place, with the drivers, guides and camp hosts who serve you. Payments are processed by our payment provider. Our website host stores the booking data on its servers. We do not use your details for advertising.', 'mde' ) ),
	) ),
	tpmv_section( array(
		tpmv_h( __( 'Cookies', 'mde' ) ),
		tpmv_p( esc_html__( 'This website uses only the cookies it needs to work and to load pages quickly. It does not use advertising or analytics cookies. If that changes, we will say so here.', 'mde' ) ),
	) ),
	tpmv_section( array(
		tpmv_h( __( 'Your rights', 'mde' ) ),
		tpmv_p( esc_html__( 'Moroccan data protection law (Law 09-08) gives you the right to know what we hold about you, to have it corrected or deleted, and to object to its use. To use these rights, contact us and tell us what you want. We will reply to you personally.', 'mde' ) . ' ' . $tpmv_reach . '.' ),
	) ),
	tpmv_section( array(
		tpmv_h( __( 'Keeping your data safe', 'mde' ) ),
		tpmv_p( esc_html__( 'We keep your details only as long as we need them for your booking, our records and our legal obligations. We take reasonable steps to protect them from loss and misuse.', 'mde' ) ),
	) ),
	tpmv_section( array(
		tpmv_h( __( 'Changes to this page', 'mde' ) ),
		tpmv_p( esc_html__( 'We may update this page. The booking terms are on the', 'mde' ) . ' ' . tpmv_a( __( 'Terms and Conditions page', 'mde' ), $tpmv_terms ) . '.' ),
		/* translators: %s: date. */
		tpmv_p( sprintf( esc_html__( 'Last updated: %s.', 'mde' ), esc_html( wp_date( 'j F Y' ) ) ) ),
	) ),
) );

$tpmv_excerpt = __( 'What we collect when you enquire or book, who sees it, and your rights.', 'mde' );
$tpmv_post    = get_page_by_path( 'privacy-policy', OBJECT, 'page' );
$tpmv_setting = (int) get_option( 'wp_page_for_privacy_policy' );

if ( $tpmv_post ) {
	TPM9_Migration_IO::log( sprintf( '  - /privacy-policy/ exists (page #%d, %s): its content is replaced', $tpmv_post->ID, $tpmv_post->post_status ) );
} else {
	TPM9_Migration_IO::log( '  - /privacy-policy/ does not exist: a published page is created' );
}
TPM9_Migration_IO::log( sprintf( '  - Settings → Privacy page: %s → this page', $tpmv_setting ? '#' . $tpmv_setting : '(none)' ) );
if ( ! $tpmv_email ) {
	TPM9_Migration_IO::warning( 'No contact email is set in the Customizer (Contact → Email), so the page points to the Contact page only.' );
}
if ( ! $tpmv_apply ) {
	TPM9_Migration_IO::log( '' );
	TPM9_Migration_IO::success( 'Dry run: nothing written. Run again with "apply" to write it.' );
	return;
}

if ( $tpmv_post ) {
	$tpmv_log = array( 'created' => false, 'id' => $tpmv_post->ID, 'content' => $tpmv_post->post_content, 'excerpt' => $tpmv_post->post_excerpt, 'old_setting' => $tpmv_setting );
	update_option( 'tpm_privacy_page_log', $tpmv_log, false );
	wp_update_post( wp_slash( array( 'ID' => $tpmv_post->ID, 'post_content' => $tpmv_content, 'post_excerpt' => $tpmv_excerpt, 'post_status' => 'publish' ) ) );
	$tpmv_id = $tpmv_post->ID;
} else {
	$tpmv_id = wp_insert_post( wp_slash( array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => __( 'Privacy Policy', 'mde' ),
		'post_name'    => 'privacy-policy',
		'post_content' => $tpmv_content,
		'post_excerpt' => $tpmv_excerpt,
	) ), true );
	if ( is_wp_error( $tpmv_id ) ) {
		TPM9_Migration_IO::error( $tpmv_id->get_error_message() );
	}
	update_option( 'tpm_privacy_page_log', array( 'created' => true, 'id' => $tpmv_id, 'content' => '', 'excerpt' => '', 'old_setting' => $tpmv_setting ), false );
}
update_option( 'wp_page_for_privacy_policy', (int) $tpmv_id );
do_action( 'litespeed_purge_all' );
TPM9_Migration_IO::success( sprintf( 'Privacy Policy page #%d written and set in Settings → Privacy (undo with "rollback").', $tpmv_id ) );
