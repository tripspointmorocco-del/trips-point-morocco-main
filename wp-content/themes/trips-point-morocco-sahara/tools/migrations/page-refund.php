<?php
/**
 * Refund Policy page.
 *
 * Creates a published "Refund Policy" page at /refund-policy/ in the theme's block styles. It only
 * restates what the Terms and Conditions page already says (free cancellation up to 48 hours before
 * departure, the deposit is kept after that, full refund when we change or cancel a tour), so the
 * two pages never disagree. If the page already exists, only its content is replaced, after saving
 * the old content. Rollback restores that content, or removes the page it created.
 *
 * Run with WP-CLI from the WordPress root, or from Tools → Trips Point updates:
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/page-refund.php            # dry run
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/page-refund.php apply      # write
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/page-refund.php rollback   # undo
 *
 * If the Terms change (the 48 hours, the deposit rule), change this page too. No refund timing is
 * stated, because none was given: add one here once you decide it.
 *
 * @package TripsPoint
 */

if ( ! ( defined( 'WP_CLI' ) && WP_CLI ) && ! defined( 'TPM9_MIGRATION_WEB' ) ) {
	exit;
}
require_once __DIR__ . '/io.php';

$tpmr_args  = isset( $args ) && is_array( $args ) ? $args : array();
$tpmr_apply = in_array( 'apply', $tpmr_args, true );
$tpmr_undo  = in_array( 'rollback', $tpmr_args, true );

if ( $tpmr_undo ) {
	$log = get_option( 'tpm_refund_page_log', array() );
	if ( ! $log ) {
		TPM9_Migration_IO::success( 'Nothing to roll back.' );
		return;
	}
	if ( ! empty( $log['created'] ) ) {
		wp_delete_post( (int) $log['id'], true );
		TPM9_Migration_IO::log( sprintf( 'removed the page it created (#%d)', $log['id'] ) );
	} else {
		wp_update_post( wp_slash( array( 'ID' => $log['id'], 'post_content' => $log['content'], 'post_excerpt' => $log['excerpt'] ) ) );
		TPM9_Migration_IO::log( sprintf( 'restored page #%d', $log['id'] ) );
	}
	delete_option( 'tpm_refund_page_log' );
	do_action( 'litespeed_purge_all' );
	TPM9_Migration_IO::success( 'Rolled back.' );
	return;
}

function tpmr_h( $text ) {
	return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . esc_html( $text ) . "</h2>\n<!-- /wp:heading -->";
}

function tpmr_p( $html ) {
	return "<!-- wp:paragraph -->\n<p>" . $html . "</p>\n<!-- /wp:paragraph -->";
}

function tpmr_a( $label, $url ) {
	return '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
}

function tpmr_list( array $items ) {
	$out = '';
	foreach ( $items as $item ) {
		$out .= "<!-- wp:list-item -->\n<li>" . esc_html( $item ) . "</li>\n<!-- /wp:list-item -->\n";
	}
	return "<!-- wp:list -->\n<ul class=\"wp-block-list\">\n" . $out . "</ul>\n<!-- /wp:list -->";
}

function tpmr_section( array $blocks ) {
	return "<!-- wp:group {\"className\":\"is-style-article-section\"} -->\n<div class=\"wp-block-group is-style-article-section\">\n" . implode( "\n\n", $blocks ) . "\n</div>\n<!-- /wp:group -->";
}

function tpmr_callout( $title, array $blocks ) {
	return "<!-- wp:group {\"className\":\"is-style-article-callout\"} -->\n<div class=\"wp-block-group is-style-article-callout\">\n<!-- wp:heading {\"level\":3} -->\n<h3 class=\"wp-block-heading\">" . esc_html( $title ) . "</h3>\n<!-- /wp:heading -->\n\n" . implode( "\n\n", $blocks ) . "\n</div>\n<!-- /wp:group -->";
}

$tpmr_email   = sanitize_email( (string) get_theme_mod( 'mde_email', '' ) );
$tpmr_contact = function_exists( 'tpm9_page_url' ) ? tpm9_page_url( 'contact' ) : home_url( '/contact/' );
$tpmr_terms   = home_url( '/terms-and-conditions/' );

$tpmr_reach = tpmr_a( __( 'Contact us', 'mde' ), $tpmr_contact );
if ( $tpmr_email ) {
	$tpmr_reach .= ' ' . esc_html__( 'or write to', 'mde' ) . ' ' . tpmr_a( $tpmr_email, 'mailto:' . $tpmr_email );
}

$tpmr_content = implode( "\n\n", array(
	tpmr_callout( __( 'In short', 'mde' ), array(
		tpmr_list( array(
			__( 'Cancel up to 48 hours before departure and we refund everything you have paid.', 'mde' ),
			__( 'Cancel later, or do not arrive at the meeting point, and we keep the deposit.', 'mde' ),
			__( 'If we change or cancel your tour and you do not want the new plan, we refund everything you have paid for it.', 'mde' ),
		) ),
	) ),
	tpmr_section( array(
		tpmr_h( __( 'If you cancel', 'mde' ) ),
		tpmr_p( esc_html__( 'You can cancel for free up to 48 hours before departure. We refund what you have paid.', 'mde' ) ),
		tpmr_p( esc_html__( 'If you cancel less than 48 hours before departure, or you do not arrive at the meeting point, we keep the deposit. If a tour has different conditions, they are shown on its page before you book and apply instead.', 'mde' ) ),
	) ),
	tpmr_section( array(
		tpmr_h( __( 'If we change or cancel your tour', 'mde' ) ),
		tpmr_p( esc_html__( 'Weather, road closures, safety advice or too few travellers on a shared departure can force us to change a route or a date. We tell you as soon as we can and offer another date or route. If you do not want it, we refund everything you have paid for that tour.', 'mde' ) ),
	) ),
	tpmr_section( array(
		tpmr_h( __( 'How to ask for a refund', 'mde' ) ),
		tpmr_p( esc_html__( 'Send us a message by email or WhatsApp with your booking reference, and say that you want to cancel.', 'mde' ) . ' ' . $tpmr_reach . '.' ),
		tpmr_p( esc_html__( 'The balance is paid in cash when we meet, so there is nothing to refund on it if you cancel before then.', 'mde' ) ),
	) ),
	tpmr_section( array(
		tpmr_h( __( 'More details', 'mde' ) ),
		tpmr_p( esc_html__( 'Booking, payment and changes are explained in our', 'mde' ) . ' ' . tpmr_a( __( 'Terms and Conditions', 'mde' ), $tpmr_terms ) . '.' ),
	) ),
) );

$tpmr_excerpt = __( 'When we refund you, and what happens if you cancel or if we change your tour.', 'mde' );
$tpmr_post    = get_page_by_path( 'refund-policy', OBJECT, 'page' );

if ( $tpmr_post ) {
	TPM9_Migration_IO::log( sprintf( '  - /refund-policy/ exists (page #%d, %s): its content is replaced', $tpmr_post->ID, $tpmr_post->post_status ) );
} else {
	TPM9_Migration_IO::log( '  - /refund-policy/ does not exist: a published page is created' );
}
if ( ! get_page_by_path( 'terms-and-conditions', OBJECT, 'page' ) ) {
	TPM9_Migration_IO::warning( 'The Terms and Conditions page was not found. This page links to it, so run migration 7 first.' );
}
if ( ! $tpmr_apply ) {
	TPM9_Migration_IO::log( '' );
	TPM9_Migration_IO::success( 'Dry run: nothing written. Run again with "apply" to write it.' );
	return;
}

if ( $tpmr_post ) {
	update_option( 'tpm_refund_page_log', array( 'created' => false, 'id' => $tpmr_post->ID, 'content' => $tpmr_post->post_content, 'excerpt' => $tpmr_post->post_excerpt ), false );
	wp_update_post( wp_slash( array( 'ID' => $tpmr_post->ID, 'post_content' => $tpmr_content, 'post_excerpt' => $tpmr_excerpt, 'post_status' => 'publish' ) ) );
	$tpmr_id = $tpmr_post->ID;
} else {
	$tpmr_id = wp_insert_post( wp_slash( array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => __( 'Refund Policy', 'mde' ),
		'post_name'    => 'refund-policy',
		'post_content' => $tpmr_content,
		'post_excerpt' => $tpmr_excerpt,
	) ), true );
	if ( is_wp_error( $tpmr_id ) ) {
		TPM9_Migration_IO::error( $tpmr_id->get_error_message() );
	}
	update_option( 'tpm_refund_page_log', array( 'created' => true, 'id' => $tpmr_id, 'content' => '', 'excerpt' => '' ), false );
}
do_action( 'litespeed_purge_all' );
TPM9_Migration_IO::success( sprintf( 'Refund Policy page #%d written (undo with "rollback").', $tpmr_id ) );
