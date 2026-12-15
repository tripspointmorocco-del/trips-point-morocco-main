<?php
/**
 * Tour content: Private 3-Day Marrakech to Merzouga Desert Tour.
 *
 * Replaces the booking plugin's sample text (generic itinerary, "Accommodation when stated",
 * "Add your exact pickup zones" FAQ, "Small-group or private format" highlight, "Up to 12
 * guests" on a private tour) with the real route, and rewrites the description so it no longer
 * contradicts the Included list. Price, gallery, cancellation, languages and start time are
 * not touched.
 *
 * Run from Tools → Trips Point updates, or with WP-CLI from the WordPress root:
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/tour-private-3-day-merzouga.php            # dry run
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/tour-private-3-day-merzouga.php apply      # write
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/tour-private-3-day-merzouga.php rollback   # undo
 *
 * Every old value is kept in the option tpm_tour_p3m_log, which rollback restores.
 *
 * @package TripsPoint
 */

// WP-CLI, or Tools → Trips Point updates (inc/admin/migrations.php); never a direct request.
if ( ! ( defined( 'WP_CLI' ) && WP_CLI ) && ! defined( 'TPM9_MIGRATION_WEB' ) ) {
	exit;
}
require_once __DIR__ . '/io.php';

$tpmp3_args  = isset( $args ) && is_array( $args ) ? $args : array();
$tpmp3_apply = in_array( 'apply', $tpmp3_args, true );
$tpmp3_undo  = in_array( 'rollback', $tpmp3_args, true );
$tpmp3_slug  = 'private-3-day-marrakech-to-merzouga-desert-tour';
$tpmp3_log   = 'tpm_tour_p3m_log';
$tpmp3_none  = '__tpm_absent__';

$tpmp3_tour = get_posts( array(
	'post_type'        => 'mde_tour',
	'name'             => $tpmp3_slug,
	'post_status'      => 'any',
	'numberposts'      => 1,
	'suppress_filters' => true,
) );
if ( ! $tpmp3_tour ) {
	TPM9_Migration_IO::error( "No tour with the address $tpmp3_slug." );
	return;
}
$tpmp3_tour = $tpmp3_tour[0];
$tpmp3_id   = (int) $tpmp3_tour->ID;

if ( $tpmp3_undo ) {
	$log = get_option( $tpmp3_log, array() );
	if ( ! $log ) {
		TPM9_Migration_IO::success( 'Nothing to roll back.' );
		return;
	}
	foreach ( $log as $field => $old ) {
		if ( 'post_content' === $field ) {
			wp_update_post( wp_slash( array( 'ID' => $tpmp3_id, 'post_content' => $old ) ) );
		} elseif ( $tpmp3_none === $old ) {
			delete_post_meta( $tpmp3_id, $field );
		} else {
			update_post_meta( $tpmp3_id, $field, wp_slash( $old ) );
		}
		TPM9_Migration_IO::log( "restored $field" );
	}
	delete_option( $tpmp3_log );
	clean_post_cache( $tpmp3_id );
	do_action( 'litespeed_purge_post', $tpmp3_id );
	TPM9_Migration_IO::success( sprintf( 'Rolled back %d fields.', count( $log ) ) );
	return;
}

$tpmp3_lines = static function ( array $lines ) {
	return implode( "\n", $lines );
};

$tpmp3_new = array(
	'post_content'        => '<p>Three days from Marrakech to the Sahara in your own vehicle, with your own driver. Cross the High Atlas, walk through the old ksar of Aït Ben Haddou and the Todra Gorge, then ride a camel into the Erg Chebbi dunes for a night at a desert camp.</p>' . "\n\n"
		. '<p>Because the tour is private, you set the pace: stop for photos where you like, take longer at the places that interest you, and tell us when you book if you would rather finish in Fes than come back to Marrakech.</p>',
	'_mde_highlights'     => $tpmp3_lines( array(
		'Cross the High Atlas by the Tizi n’Tichka pass, at 2,260 metres',
		'Walk through Aït Ben Haddou, a UNESCO World Heritage ksar',
		'Drive the Dades Valley and walk into the Todra Gorge',
		'Ride a camel into the Erg Chebbi dunes at sunset',
		'Sleep at a desert camp and watch the sunrise over the dunes',
		'Your own vehicle and driver: stop where you want, at your pace',
	) ),
	'_mde_itinerary'      => $tpmp3_lines( array(
		'Marrakech to the Dades Valley, via Aït Ben Haddou | Pickup from your accommodation in Marrakech at about 07:30. Cross the High Atlas by the Tizi n’Tichka pass, with photo stops on the way, then visit the ksar of Aït Ben Haddou. After lunch, continue through Ouarzazate and the Valley of Roses to the Dades Valley for dinner and the night. About 6 hours of driving, plus stops. | Day 1',
		'Todra Gorge and a camel ride into Erg Chebbi | After breakfast, drive to the Todra Gorge and walk between its 300-metre cliffs. Continue through Tinejdad, Erfoud and Rissani to Merzouga. In the late afternoon, ride a camel into the dunes to watch the sunset, then have dinner and spend the night at the desert camp. About 5 hours of driving, plus stops. | Day 2',
		'Sunrise in the dunes and the drive back to Marrakech | Wake early for the sunrise over the dunes, ride back to Merzouga for breakfast, then start the drive back through Alnif, N’Kob, the Draa Valley and over the High Atlas. Arrival in Marrakech in the evening. This is the longest day: about 9 hours of driving, plus stops. | Day 3',
	) ),
	'_mde_included'       => $tpmp3_lines( array(
		'Pickup and drop-off at your accommodation in Marrakech',
		'Private air-conditioned vehicle with driver, for your group only',
		'Fuel and road costs',
		'1 night in a hotel or guesthouse in the Dades Valley, with dinner and breakfast',
		'1 night at a desert camp in Erg Chebbi, with dinner and breakfast',
		'Camel ride to and from the camp',
	) ),
	'_mde_excluded'       => $tpmp3_lines( array(
		'Lunches and drinks',
		'Local guides at Aït Ben Haddou and the Todra Gorge (optional, paid on the spot)',
		'Entrance fees',
		'Tips',
		'Travel insurance',
		'Personal expenses',
	) ),
	'_mde_group_size'     => 'Private: your group only',
	'_mde_meeting_point'  => 'Pickup from your riad or hotel in Marrakech. In the medina, where cars cannot reach, the driver meets you at the nearest gate or square.',
	'_mde_important_info' => $tpmp3_lines( array(
		'Day 3 is a long day in the car: do not book a flight or train out of Marrakech before the next morning',
		'Desert nights are cold from November to March: bring a warm layer',
		'Pack a small overnight bag for the camp; your main luggage stays in the vehicle',
		'Bring sunglasses, sun cream and a scarf for the wind and sand',
		'Bring cash for lunches, drinks and tips: few places on the route take cards',
	) ),
	'_mde_not_suitable'   => $tpmp3_lines( array(
		'Travellers who cannot manage long days in a car',
		'Travellers with back problems or in late pregnancy (camel ride)',
	) ),
	'_mde_faq'            => $tpmp3_lines( array(
		'Is this tour really private? | Yes. The vehicle and driver are for your group only, so you choose where to stop and how long to stay.',
		'Where and when is pickup? | From your riad or hotel in Marrakech at about 07:30. If your riad is in the medina, where cars cannot reach, the driver meets you at the nearest gate or square. Send us its name when you book.',
		'How long are the drives? | About 6 hours on day 1, 5 hours on day 2 and 9 hours on day 3, not counting stops. The road over the High Atlas is winding: tell us if you get car sick and we will plan more breaks.',
		'Can I finish in Fes instead of Marrakech? | Yes. Tell us when you book and the third day ends in Fes, about 7 hours from Merzouga. See also our Marrakech to Fes desert tour.',
		'Can I ride a 4x4 instead of a camel? | Yes, the camp can be reached by 4x4. Tell us when you book.',
	) ),
);

$tpmp3_changes = array();
foreach ( $tpmp3_new as $field => $value ) {
	if ( 'post_content' === $field ) {
		$old = (string) $tpmp3_tour->post_content;
	} else {
		$old = metadata_exists( 'post', $tpmp3_id, $field ) ? (string) get_post_meta( $tpmp3_id, $field, true ) : $tpmp3_none;
	}
	if ( $old === $value ) {
		continue;
	}
	$tpmp3_changes[ $field ] = $old;
	$first = strtok( $tpmp3_none === $old ? '(empty)' : trim( wp_strip_all_tags( $old ) ), "\n" );
	TPM9_Migration_IO::log( sprintf( '%s: %s → %s', $field, mb_strimwidth( wp_strip_all_tags( (string) $first ), 0, 60, '…' ), mb_strimwidth( wp_strip_all_tags( strtok( $value, "\n" ) ), 0, 60, '…' ) ) );
}

if ( ! $tpmp3_changes ) {
	TPM9_Migration_IO::success( 'The tour already has this content.' );
	return;
}
if ( ! $tpmp3_apply ) {
	TPM9_Migration_IO::success( sprintf( 'Dry run: %d fields of “%s” would change. Nothing was written.', count( $tpmp3_changes ), get_the_title( $tpmp3_id ) ) );
	return;
}

// Keep the first backup if apply runs twice, so rollback always returns to the original.
update_option( $tpmp3_log, get_option( $tpmp3_log, array() ) + $tpmp3_changes, false );
foreach ( $tpmp3_changes as $field => $old ) {
	if ( 'post_content' === $field ) {
		wp_update_post( wp_slash( array( 'ID' => $tpmp3_id, 'post_content' => $tpmp3_new[ $field ] ) ) );
	} else {
		update_post_meta( $tpmp3_id, $field, wp_slash( $tpmp3_new[ $field ] ) );
	}
}
clean_post_cache( $tpmp3_id );
do_action( 'litespeed_purge_post', $tpmp3_id );
TPM9_Migration_IO::success( sprintf( 'Updated %d fields of “%s”. Rollback restores them.', count( $tpmp3_changes ), get_the_title( $tpmp3_id ) ) );
