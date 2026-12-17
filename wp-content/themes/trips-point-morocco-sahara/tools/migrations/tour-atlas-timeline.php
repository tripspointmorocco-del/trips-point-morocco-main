<?php
/**
 * Tour content: itinerary timeline for "Atlas Mountains and Valley Views from Marrakech".
 *
 * Adds the trip timeline (inc/tour-timeline.php) using only what the tour's own text says:
 * leave Marrakech, viewpoint pauses, a village visit in the chosen valley, an optional guided
 * walk, a lunch stop and the return. No durations or place names are invented; the team can
 * add them in the tour editor (Itinerary timeline box).
 *
 * Run from Tools → Trips Point updates, or with WP-CLI from the WordPress root:
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/tour-atlas-timeline.php            # dry run
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/tour-atlas-timeline.php apply      # write
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/tour-atlas-timeline.php rollback   # undo
 *
 * The old value is kept in the option tpm_tour_atlas_tl_log, which rollback restores.
 *
 * @package TripsPoint
 */

// WP-CLI, or Tools → Trips Point updates (inc/admin/migrations.php); never a direct request.
if ( ! ( defined( 'WP_CLI' ) && WP_CLI ) && ! defined( 'TPM9_MIGRATION_WEB' ) ) {
	exit;
}
require_once __DIR__ . '/io.php';

$tpmat_args  = isset( $args ) && is_array( $args ) ? $args : array();
$tpmat_apply = in_array( 'apply', $tpmat_args, true );
$tpmat_undo  = in_array( 'rollback', $tpmat_args, true );
$tpmat_slug  = 'atlas-mountains-day-trip';
$tpmat_log   = 'tpm_tour_atlas_tl_log';
$tpmat_meta  = '_tpm9_timeline';

$tpmat_tour = get_posts( array(
	'post_type'        => 'mde_tour',
	'name'             => $tpmat_slug,
	'post_status'      => 'any',
	'numberposts'      => 1,
	'suppress_filters' => true,
) );
if ( ! $tpmat_tour ) {
	TPM9_Migration_IO::error( "No tour with the address $tpmat_slug." );
	return;
}
$tpmat_id = (int) $tpmat_tour[0]->ID;

if ( $tpmat_undo ) {
	$log = get_option( $tpmat_log, null );
	if ( null === $log ) {
		TPM9_Migration_IO::success( 'Nothing to roll back.' );
		return;
	}
	if ( array() === $log || empty( $log['had'] ) ) {
		delete_post_meta( $tpmat_id, $tpmat_meta );
	} else {
		update_post_meta( $tpmat_id, $tpmat_meta, wp_slash( $log['old'] ) );
	}
	delete_option( $tpmat_log );
	clean_post_cache( $tpmat_id );
	do_action( 'litespeed_purge_post', $tpmat_id );
	TPM9_Migration_IO::success( 'Rolled back the timeline.' );
	return;
}

$tpmat_steps = array(
	array( 'type' => 'start',    'title' => 'Departure from Marrakech', 'detail' => 'Heading for the High Atlas valley you agreed with us', 'duration' => '' ),
	array( 'type' => 'travel',   'title' => 'Drive into the mountains', 'detail' => 'Pauses at viewpoints along the route', 'duration' => '' ),
	array( 'type' => 'main',     'title' => 'Village visit in your valley', 'detail' => 'Time to explore the village and the valley views', 'duration' => '' ),
	array( 'type' => 'optional', 'title' => 'Guided walk', 'detail' => 'A walk with a guide if you would like to explore on foot', 'duration' => '' ),
	array( 'type' => 'stop',     'title' => 'Lunch stop', 'detail' => 'Time for lunch before heading back', 'duration' => '' ),
	array( 'type' => 'travel',   'title' => 'Drive back', 'detail' => '', 'duration' => '' ),
	array( 'type' => 'end',      'title' => 'Return to Marrakech', 'detail' => '', 'duration' => '' ),
);

$tpmat_had = metadata_exists( 'post', $tpmat_id, $tpmat_meta );
$tpmat_old = $tpmat_had ? get_post_meta( $tpmat_id, $tpmat_meta, true ) : array();
if ( $tpmat_old === $tpmat_steps ) {
	TPM9_Migration_IO::success( 'The tour already has this timeline.' );
	return;
}
TPM9_Migration_IO::log( sprintf( '%s: %d steps → %d steps', $tpmat_meta, is_array( $tpmat_old ) ? count( $tpmat_old ) : 0, count( $tpmat_steps ) ) );
if ( ! $tpmat_apply ) {
	TPM9_Migration_IO::success( sprintf( 'Dry run: the timeline of “%s” would be set. Nothing was written.', get_the_title( $tpmat_id ) ) );
	return;
}

// Keep the first backup if apply runs twice, so rollback always returns to the original.
if ( null === get_option( $tpmat_log, null ) ) {
	update_option( $tpmat_log, array( 'had' => $tpmat_had, 'old' => $tpmat_old ), false );
}
update_post_meta( $tpmat_id, $tpmat_meta, wp_slash( $tpmat_steps ) );
clean_post_cache( $tpmat_id );
do_action( 'litespeed_purge_post', $tpmat_id );
TPM9_Migration_IO::success( sprintf( 'Timeline added to “%s”. Rollback removes it.', get_the_title( $tpmat_id ) ) );
