<?php
/**
 * Stage 2 migration: remove invented sales claims from tours.
 *
 * Run with WP-CLI from the WordPress root. It is a dry run unless "apply" is given:
 *
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/stage2-truthful-tours.php
 *   wp eval-file …/stage2-truthful-tours.php apply
 *   wp eval-file …/stage2-truthful-tours.php apply clear-demo-facts
 *   wp eval-file …/stage2-truthful-tours.php rollback
 *
 * Always (with "apply"):
 *   - deletes a compare-at price equal to round(price × 1.12), the demo seeder's formula;
 *     other compare-at prices are only reported (add "clear-all-old-prices" to delete them too);
 *   - turns off "Likely to sell out";
 *   - deletes claim badges ("Best Seller", "Great Value", …); descriptive badges stay.
 * With "clear-demo-facts": deletes fields that still hold the exact seeded text
 *   (cancellation, group size, transport, languages, start time, meeting point,
 *   instant confirmation). Empty fields are hidden on the site. Use only after the owner
 *   has confirmed which facts are real; re-enter real values in Tours → Edit.
 *
 * Every changed value is saved first in the tour's `_tpm_stage2_backup` meta, so
 * "rollback" restores exactly what was there. The duplicate/demo content report at the
 * end changes nothing; it is the input for the clean-up in Stage 2b.
 *
 * @package TripsPoint
 */

// WP-CLI, or Tools → Trips Point updates (inc/admin/migrations.php); never a direct request.
if ( ! ( defined( 'WP_CLI' ) && WP_CLI ) && ! defined( 'TPM9_MIGRATION_WEB' ) ) {
	exit;
}
require_once __DIR__ . '/io.php';

$tpm_mig_args  = isset( $args ) ? array_map( 'strtolower', (array) $args ) : array();
$tpm_mig_apply = in_array( 'apply', $tpm_mig_args, true );
$tpm_mig_undo  = in_array( 'rollback', $tpm_mig_args, true );
$tpm_mig_facts = in_array( 'clear-demo-facts', $tpm_mig_args, true );
$tpm_mig_olds  = in_array( 'clear-all-old-prices', $tpm_mig_args, true );
$tpm_mig_key   = '_tpm_stage2_backup';

if ( ! post_type_exists( 'mde_tour' ) ) {
	TPM9_Migration_IO::error( 'The mde_tour post type is not registered. Activate TPM Tours & Booking first.' );
}

$tpm_mig_tours = get_posts( array(
	'post_type'        => 'mde_tour',
	'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
	'posts_per_page'   => -1,
	'orderby'          => 'ID',
	'order'            => 'ASC',
	'suppress_filters' => true,
	'lang'             => '',
) );

/* ---------------------------------------------------------------- rollback */
if ( $tpm_mig_undo ) {
	$restored = 0;
	foreach ( $tpm_mig_tours as $tour ) {
		$backup = get_post_meta( $tour->ID, $tpm_mig_key, true );
		if ( ! is_array( $backup ) || ! $backup ) {
			continue;
		}
		foreach ( $backup as $meta_key => $value ) {
			if ( null === $value ) {
				delete_post_meta( $tour->ID, $meta_key );
			} else {
				update_post_meta( $tour->ID, $meta_key, wp_slash( $value ) ); // WordPress unslashes meta on save.
			}
		}
		delete_post_meta( $tour->ID, $tpm_mig_key );
		$restored++;
		TPM9_Migration_IO::log( sprintf( 'Restored #%d %s (%d fields)', $tour->ID, $tour->post_name, count( $backup ) ) );
	}
	do_action( 'litespeed_purge_all' );
	TPM9_Migration_IO::success( sprintf( 'Rollback complete: %d tours restored.', $restored ) );
	return;
}

/* ------------------------------------------------------------- definitions */
$tpm_mig_claim_badges = array( 'best seller', 'bestseller', 'great value', 'likely to sell out', 'popular', 'top rated', 'most popular', 'selling fast' );
$tpm_mig_demo_facts   = array(
	'cancellation'         => array( 'Free cancellation up to 48 hours before departure' ),
	'group_size'           => array( 'Up to 12 guests' ),
	'transport'            => array( 'Air-conditioned vehicle' ),
	'languages'            => array( 'English, French, Arabic' ),
	'start_time'           => array( '07:30' ),
	'meeting_point'        => array( 'Pickup from your accommodation or an agreed central meeting point', 'Pickup from your accommodation or an agreed central point' ),
	'instant_confirmation' => array( '1' ),
);

$tpm_mig_num = static function ( $value ) {
	$value = preg_replace( '/[^0-9,.]/', '', (string) $value );
	if ( false !== strpos( $value, ',' ) && false === strpos( $value, '.' ) ) {
		$value = str_replace( ',', '.', $value );
	}
	return (float) str_replace( ',', '', $value );
};

/* ------------------------------------------------------------------- plan */
$tpm_mig_plan = array(); // tour ID => [ meta_key => [ old value, reason ] ]
$tpm_mig_rows = array();

foreach ( $tpm_mig_tours as $tour ) {
	$id      = $tour->ID;
	$changes = array();
	$price   = $tpm_mig_num( get_post_meta( $id, '_mde_price', true ) );
	$old_raw = get_post_meta( $id, '_mde_old_price', true );
	$old     = $tpm_mig_num( $old_raw );

	if ( '' !== (string) $old_raw && $old > 0 ) {
		$seeded = $price > 0 && abs( $old - round( $price * 1.12 ) ) < 0.01;
		if ( $seeded || $tpm_mig_olds ) {
			$changes['_mde_old_price'] = array( $old_raw, $seeded ? 'seeded price × 1.12' : 'clear-all-old-prices' );
		} else {
			TPM9_Migration_IO::warning( sprintf( '#%d %s: compare-at price %s does not match the demo formula. Kept; confirm it is a real previous price.', $id, $tour->post_name, $old_raw ) );
		}
	}

	if ( '1' === (string) get_post_meta( $id, '_mde_likely_sellout', true ) ) {
		$changes['_mde_likely_sellout'] = array( '1', 'unsupported urgency claim' );
	}

	$badge = trim( (string) get_post_meta( $id, '_mde_badge', true ) );
	if ( '' !== $badge && in_array( strtolower( $badge ), $tpm_mig_claim_badges, true ) ) {
		$changes['_mde_badge'] = array( $badge, 'unsupported claim badge' );
	}

	$facts_found = array();
	foreach ( $tpm_mig_demo_facts as $field => $seeded_values ) {
		$value = (string) get_post_meta( $id, '_mde_' . $field, true );
		if ( '' !== $value && in_array( $value, $seeded_values, true ) ) {
			$facts_found[] = $field;
			if ( $tpm_mig_facts ) {
				$changes[ '_mde_' . $field ] = array( $value, 'seeded demo fact' );
			}
		}
	}

	if ( $changes ) {
		$tpm_mig_plan[ $id ] = $changes;
	}
	$tpm_mig_rows[] = array(
		'ID'          => $id,
		'slug'        => $tour->post_name,
		'status'      => $tour->post_status,
		'changes'     => $changes ? implode( ', ', array_map( static function ( $k ) { return substr( $k, 5 ); }, array_keys( $changes ) ) ) : '—',
		'demo facts'  => $facts_found ? implode( ', ', $facts_found ) : '—',
	);
}

TPM9_Migration_IO::log( sprintf( "\nTours scanned: %d. Mode: %s%s.\n", count( $tpm_mig_tours ), $tpm_mig_apply ? 'APPLY' : 'DRY RUN', $tpm_mig_facts ? ' + clear-demo-facts' : '' ) );
TPM9_Migration_IO::table( $tpm_mig_rows, array( 'ID', 'slug', 'status', 'changes', 'demo facts' ) );

foreach ( $tpm_mig_plan as $id => $changes ) {
	foreach ( $changes as $meta_key => list( $value, $reason ) ) {
		TPM9_Migration_IO::log( sprintf( '  #%d %-22s "%s" → deleted (%s)', $id, $meta_key, $value, $reason ) );
	}
}

/* ------------------------------------------------------------------ apply */
if ( $tpm_mig_apply && $tpm_mig_plan ) {
	foreach ( $tpm_mig_plan as $id => $changes ) {
		$backup = get_post_meta( $id, $tpm_mig_key, true );
		$backup = is_array( $backup ) ? $backup : array();
		foreach ( array_keys( $changes ) as $meta_key ) {
			if ( ! array_key_exists( $meta_key, $backup ) ) { // Keep the oldest value across repeated runs.
				$backup[ $meta_key ] = metadata_exists( 'post', $id, $meta_key ) ? get_post_meta( $id, $meta_key, true ) : null;
			}
		}
		update_post_meta( $id, $tpm_mig_key, $backup );
		foreach ( array_keys( $changes ) as $meta_key ) {
			delete_post_meta( $id, $meta_key );
		}
	}
	do_action( 'litespeed_purge_all' );
	TPM9_Migration_IO::success( sprintf( '%d tours updated. Backup stored in %s; undo with "rollback".', count( $tpm_mig_plan ), $tpm_mig_key ) );
} elseif ( $tpm_mig_apply ) {
	TPM9_Migration_IO::success( 'Nothing to change.' );
} else {
	TPM9_Migration_IO::log( "\nDry run: nothing was changed. Add \"apply\" to write these changes." );
}

if ( ! $tpm_mig_facts ) {
	TPM9_Migration_IO::log( 'Seeded demo facts were reported, not changed. After the owner confirms them, run again with "apply clear-demo-facts".' );
}

/* ------------------------------------------- duplicate / demo content report */
TPM9_Migration_IO::log( "\nContent clean-up report (read-only, for Stage 2b):" );

$tpm_mig_report = array();
foreach ( $tpm_mig_tours as $tour ) {
	$types = wp_get_object_terms( $tour->ID, 'mde_tour_type', array( 'fields' => 'slugs' ) );
	$notes = array();
	if ( ! $types || is_wp_error( $types ) ) {
		$notes[] = 'no tour type';
	}
	if ( preg_match( '/-\d+$/', $tour->post_name ) ) {
		$notes[] = 'numbered slug';
	}
	if ( '1' === get_post_meta( $tour->ID, '_tpm_demo', true ) ) {
		$notes[] = 'demo-seeded';
	}
	if ( false !== strpos( (string) get_post_meta( $tour->ID, '_mde_itinerary', true ), 'first landscapes' ) ) {
		$notes[] = 'demo itinerary';
	}
	if ( $notes ) {
		$tpm_mig_report[] = array( 'type' => 'tour', 'ID' => $tour->ID, 'slug' => $tour->post_name, 'notes' => implode( ', ', $notes ) );
	}
}

$tpm_mig_titles = array();
foreach ( get_posts( array( 'post_type' => array( 'post', 'mde_faq' ), 'post_status' => 'publish', 'posts_per_page' => -1, 'suppress_filters' => true, 'lang' => '' ) ) as $item ) {
	$notes = array();
	$title = strtolower( trim( wp_strip_all_tags( html_entity_decode( $item->post_title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ) );
	$group = $item->post_type . '|' . $title;
	if ( isset( $tpm_mig_titles[ $group ] ) ) {
		$notes[] = 'same title as #' . $tpm_mig_titles[ $group ];
	} else {
		$tpm_mig_titles[ $group ] = $item->ID;
	}
	if ( '1' === get_post_meta( $item->ID, '_tpm_demo', true ) || false !== strpos( $item->post_name, 'demo' ) ) {
		$notes[] = 'demo content';
	}
	if ( 'hello-world' === $item->post_name ) {
		$notes[] = 'WordPress sample post';
	}
	if ( $notes ) {
		$tpm_mig_report[] = array( 'type' => $item->post_type, 'ID' => $item->ID, 'slug' => $item->post_name, 'notes' => implode( ', ', $notes ) );
	}
}

if ( $tpm_mig_report ) {
	TPM9_Migration_IO::table( $tpm_mig_report, array( 'type', 'ID', 'slug', 'notes' ) );
} else {
	TPM9_Migration_IO::log( 'No duplicate or demo content found.' );
}
