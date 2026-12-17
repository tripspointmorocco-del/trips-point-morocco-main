<?php
/**
 * Tour content: an itinerary timeline for every tour that has an illustrated route map.
 *
 * Each timeline is built from the tour's own route map (tpm/route-map block: its stops and
 * days) by tpm9_timeline_from_route(): start, drives, stops, the map's destination as the
 * highlighted stop, and the return. No times or places are invented; the team can add
 * durations and details in each tour's "Itinerary timeline" box. Tours that already have a
 * timeline, or whose map is missing or unusable, are left alone.
 *
 * Run the Atlas Mountains timeline first if you want its hand-written steps (this one skips
 * tours that already have a timeline).
 *
 * Run from Tools → Trips Point updates, or with WP-CLI from the WordPress root:
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/tour-timelines-from-maps.php            # dry run
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/tour-timelines-from-maps.php apply      # write
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/tour-timelines-from-maps.php rollback   # undo
 *
 * The tours written are kept in the option tpm_tour_timelines_log, which rollback uses.
 *
 * @package TripsPoint
 */

// WP-CLI, or Tools → Trips Point updates (inc/admin/migrations.php); never a direct request.
if ( ! ( defined( 'WP_CLI' ) && WP_CLI ) && ! defined( 'TPM9_MIGRATION_WEB' ) ) {
	exit;
}
require_once __DIR__ . '/io.php';

$tpmtm_args  = isset( $args ) && is_array( $args ) ? $args : array();
$tpmtm_apply = in_array( 'apply', $tpmtm_args, true );
$tpmtm_undo  = in_array( 'rollback', $tpmtm_args, true );
$tpmtm_log   = 'tpm_tour_timelines_log';

if ( $tpmtm_undo ) {
	$log = get_option( $tpmtm_log, array() );
	if ( ! $log ) {
		TPM9_Migration_IO::success( 'Nothing to roll back.' );
		return;
	}
	foreach ( array_map( 'intval', array_keys( $log ) ) as $id ) {
		delete_post_meta( $id, TPM9_TIMELINE_META );
		clean_post_cache( $id );
		do_action( 'litespeed_purge_post', $id );
		TPM9_Migration_IO::log( sprintf( 'removed the timeline of “%s”', get_the_title( $id ) ) );
	}
	delete_option( $tpmtm_log );
	TPM9_Migration_IO::success( sprintf( 'Removed %d timelines.', count( $log ) ) );
	return;
}

$tpmtm_tours = get_posts( array(
	'post_type'        => 'mde_tour',
	'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
	'numberposts'      => -1,
	'orderby'          => 'title',
	'order'            => 'ASC',
	'suppress_filters' => true,
) );

$tpmtm_new = array();
foreach ( $tpmtm_tours as $tpmtm_tour ) {
	if ( tpm9_tour_timeline( $tpmtm_tour->ID ) ) {
		TPM9_Migration_IO::log( sprintf( 'skipped “%s”: it already has a timeline', $tpmtm_tour->post_title ) );
		continue;
	}
	$tpmtm_map   = tpm9_find_block_attributes( parse_blocks( $tpmtm_tour->post_content ), 'tpm/route-map' );
	$tpmtm_steps = tpm9_timeline_from_route( is_array( $tpmtm_map ) ? ( $tpmtm_map['route'] ?? array() ) : array() );
	if ( ! $tpmtm_steps ) {
		TPM9_Migration_IO::log( sprintf( 'skipped “%s”: no usable route map', $tpmtm_tour->post_title ) );
		continue;
	}
	$tpmtm_new[ $tpmtm_tour->ID ] = $tpmtm_steps;
	TPM9_Migration_IO::log( sprintf( '“%s”: %d steps (%s)', $tpmtm_tour->post_title, count( $tpmtm_steps ), implode( ' → ', array_column( array_filter( $tpmtm_steps, static fn( $s ) => 'travel' !== $s['type'] ), 'title' ) ) ) );
}

if ( ! $tpmtm_new ) {
	TPM9_Migration_IO::success( 'No tour needs a timeline.' );
	return;
}
if ( ! $tpmtm_apply ) {
	TPM9_Migration_IO::success( sprintf( 'Dry run: %d tours would get a timeline. Nothing was written.', count( $tpmtm_new ) ) );
	return;
}

// Only tours written here are logged, so rollback never touches hand-written timelines.
$tpmtm_written = get_option( $tpmtm_log, array() );
foreach ( $tpmtm_new as $tpmtm_id => $tpmtm_steps ) {
	update_post_meta( $tpmtm_id, TPM9_TIMELINE_META, wp_slash( $tpmtm_steps ) );
	$tpmtm_written[ $tpmtm_id ] = 1;
	clean_post_cache( $tpmtm_id );
	do_action( 'litespeed_purge_post', $tpmtm_id );
}
update_option( $tpmtm_log, $tpmtm_written, false );
TPM9_Migration_IO::success( sprintf( 'Added a timeline to %d tours. Rollback removes them.', count( $tpmtm_new ) ) );
