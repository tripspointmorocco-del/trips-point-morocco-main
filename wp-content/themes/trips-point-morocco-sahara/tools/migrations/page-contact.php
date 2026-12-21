<?php
/**
 * Contact page: help cards above a text-and-form row, in the theme's own styles.
 *
 * Layout: a short heading, three cards (call, message, plan your trip), then a row with a few
 * words on the left and the enquiry form in a card on the right ([tpm_enquiry heading="0"]).
 * The form opens WhatsApp with the visitor's draft, as before; nothing is stored or sent by the site.
 * The page's old content and intro are saved first; rollback puts them back.
 *
 * Run with WP-CLI from the WordPress root, or from Tools → Trips Point updates:
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/page-contact.php            # dry run
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/page-contact.php apply      # write
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/page-contact.php rollback   # undo
 *
 * @package TripsPoint
 */

if ( ! ( defined( 'WP_CLI' ) && WP_CLI ) && ! defined( 'TPM9_MIGRATION_WEB' ) ) {
	exit;
}
require_once __DIR__ . '/io.php';

$tpmc_args  = isset( $args ) && is_array( $args ) ? $args : array();
$tpmc_apply = in_array( 'apply', $tpmc_args, true );
$tpmc_undo  = in_array( 'rollback', $tpmc_args, true );

if ( $tpmc_undo ) {
	$log = get_option( 'tpm_contact_page_log', array() );
	if ( ! $log ) {
		TPM9_Migration_IO::success( 'Nothing to roll back.' );
		return;
	}
	wp_update_post( wp_slash( array( 'ID' => $log['id'], 'post_content' => $log['content'], 'post_excerpt' => $log['excerpt'] ) ) );
	delete_option( 'tpm_contact_page_log' );
	do_action( 'litespeed_purge_all' );
	TPM9_Migration_IO::success( sprintf( 'Restored the old Contact page (#%d).', $log['id'] ) );
	return;
}

function tpmc_group( $class, array $blocks ) {
	return "<!-- wp:group {\"className\":\"" . $class . "\"} -->\n<div class=\"wp-block-group " . $class . "\">\n" . implode( "\n\n", $blocks ) . "\n</div>\n<!-- /wp:group -->";
}

function tpmc_h( $text, $level = 2, $class = '' ) {
	$attrs = array();
	if ( 2 !== $level ) {
		$attrs['level'] = $level;
	}
	if ( '' !== $class ) {
		$attrs['className'] = $class;
	}
	return '<!-- wp:heading' . ( $attrs ? ' ' . wp_json_encode( $attrs ) : '' ) . " -->\n<h" . $level . ' class="wp-block-heading' . ( '' !== $class ? ' ' . $class : '' ) . '">' . esc_html( $text ) . '</h' . $level . ">\n<!-- /wp:heading -->";
}

function tpmc_p( $html, $class = '' ) {
	return '<!-- wp:paragraph' . ( '' !== $class ? ' {"className":"' . $class . '"}' : '' ) . " -->\n<p" . ( '' !== $class ? ' class="' . $class . '"' : '' ) . '>' . $html . "</p>\n<!-- /wp:paragraph -->";
}

function tpmc_a( $label, $url ) {
	return '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
}

function tpmc_card( $icon, $title, $text, $link_html ) {
	$svg = function_exists( 'tpm9_icon' ) ? tpm9_icon( $icon, 24 ) : '';
	return tpmc_group( 'tp-contact__card', array(
		"<!-- wp:html -->\n<span class=\"tp-contact__icon\" aria-hidden=\"true\">" . $svg . "</span>\n<!-- /wp:html -->",
		tpmc_h( $title, 3, 'tp-contact__card-title' ),
		tpmc_p( esc_html( $text ) ),
		tpmc_p( $link_html, 'tp-contact__link' ),
	) );
}

$tpmc_chat    = function_exists( 'tpm9_whatsapp_chat_url' ) ? tpm9_whatsapp_chat_url() : '';
$tpmc_number  = $tpmc_chat && function_exists( 'tpm9_enquiry_display_number' ) ? tpm9_enquiry_display_number( $tpmc_chat ) : '';
$tpmc_phone   = trim( (string) get_theme_mod( 'mde_phone', '' ) );
$tpmc_email   = sanitize_email( (string) get_theme_mod( 'mde_email', '' ) ); // Only an address set on purpose; never the WordPress admin email.
$tpmc_plan    = function_exists( 'tpm9_page_url' ) ? tpm9_page_url( 'plan-your-trip' ) : home_url( '/plan-your-trip/' );
$tpmc_terms   = home_url( '/terms-and-conditions/' );

$tpmc_call_label = $tpmc_phone ? $tpmc_phone : $tpmc_number;
$tpmc_call_href  = $tpmc_call_label ? 'tel:' . preg_replace( '/[^0-9+]/', '', $tpmc_call_label ) : '';

$tpmc_cards = array();
if ( $tpmc_call_href ) {
	$tpmc_cards[] = tpmc_card( 'phone', __( 'Call us', 'mde' ), __( 'For anything urgent, call us. We answer from Marrakech.', 'mde' ), tpmc_a( $tpmc_call_label, $tpmc_call_href ) );
}
if ( $tpmc_email ) {
	$tpmc_cards[] = tpmc_card( 'mail', __( 'Send us a message', 'mde' ), __( 'Write to us about a booking, a pickup or availability and we’ll reply personally.', 'mde' ), tpmc_a( $tpmc_email, 'mailto:' . $tpmc_email ) );
} elseif ( $tpmc_chat ) {
	$tpmc_cards[] = tpmc_card( 'whatsapp', __( 'Send us a message', 'mde' ), __( 'Message us about a booking, a pickup or availability and we’ll reply personally.', 'mde' ), tpmc_a( __( 'Chat on WhatsApp', 'mde' ), $tpmc_chat ) );
}
$tpmc_cards[] = tpmc_card( 'compass', __( 'Plan your trip', 'mde' ), __( 'Tell us your dates and group size and we’ll suggest a route.', 'mde' ), tpmc_a( __( 'Start planning', 'mde' ), $tpmc_plan ) );

$tpmc_content = tpmc_group( 'tp-contact', array(
	tpmc_group( 'tp-contact__head', array(
		tpmc_h( __( 'How can we help?', 'mde' ), 2, 'tp-contact__title' ),
		tpmc_p( esc_html__( 'A local team in Marrakech. Send us your dates and group size and we’ll reply personally.', 'mde' ), 'tp-contact__lead' ),
	) ),
	tpmc_group( 'tp-contact__cards', $tpmc_cards ),
	tpmc_group( 'tp-contact__split', array(
		tpmc_group( 'tp-contact__intro', array(
			tpmc_h( __( 'Couldn’t find what you were looking for?', 'mde' ), 2, 'tp-contact__subtitle' ),
			tpmc_p( esc_html__( 'Ask about a tour, a pickup place, availability or cancellation terms. Fill in the form and your message opens in WhatsApp, ready to send. Nothing is sent until you press Send there, and it does not confirm a booking.', 'mde' ) ),
			tpmc_p( tpmc_a( __( 'Read our booking and cancellation terms', 'mde' ), $tpmc_terms ) ),
		) ),
		tpmc_group( 'tp-contact__form', array(
			"<!-- wp:shortcode -->\n[tpm_enquiry heading=\"0\"]\n<!-- /wp:shortcode -->",
		) ),
	) ),
) );

$tpmc_post = get_page_by_path( 'contact', OBJECT, 'page' );
if ( ! $tpmc_post ) {
	TPM9_Migration_IO::error( 'No page with the address /contact/.' );
}
TPM9_Migration_IO::log( sprintf( '  - /contact/ (page #%d): %d characters of old content replaced by %d, %d cards', $tpmc_post->ID, strlen( $tpmc_post->post_content ), strlen( $tpmc_content ), count( $tpmc_cards ) ) );
if ( ! $tpmc_call_href ) {
	TPM9_Migration_IO::warning( 'No phone or WhatsApp number is set in the Customizer, so the "Call us" card is left out.' );
}
if ( ! $tpmc_email ) {
	TPM9_Migration_IO::warning( 'No contact email is set in the Customizer (Contact → Email), so the message card links to WhatsApp instead.' );
}
if ( ! $tpmc_apply ) {
	TPM9_Migration_IO::log( '' );
	TPM9_Migration_IO::success( 'Dry run: 1 page. Run again with "apply" to write it.' );
	return;
}

update_option( 'tpm_contact_page_log', array( 'id' => $tpmc_post->ID, 'content' => $tpmc_post->post_content, 'excerpt' => $tpmc_post->post_excerpt ), false );
wp_update_post( wp_slash( array(
	'ID'           => $tpmc_post->ID,
	'post_content' => $tpmc_content,
	'post_excerpt' => __( 'Questions about a tour, a pickup or your dates? Our Marrakech team replies personally.', 'mde' ),
) ) );
do_action( 'litespeed_purge_all' );
TPM9_Migration_IO::success( 'Contact page written (undo with "rollback"). Open it at phone and desktop width.' );
