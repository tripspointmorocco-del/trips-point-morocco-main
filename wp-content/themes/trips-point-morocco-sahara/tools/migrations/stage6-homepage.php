<?php
/**
 * Stage 6 — homepage data: a Sahara photo under the Sahara headline.
 *
 * The hero says "The Sahara is calling" over a photo of the Ouzoud waterfall. This makes the
 * camel-caravan photo already in the media library (hero-desert.jpg) the hero photo and takes
 * the waterfall out of the hero slides. The waterfall stays in the media library.
 *
 * Run with WP-CLI from the WordPress root:
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/stage6-homepage.php            # dry run
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/stage6-homepage.php apply      # write
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/stage6-homepage.php rollback   # undo
 *
 * Every change is logged in the option tpm_stage6_log, which rollback replays in reverse.
 * Another photo can be chosen with --photo=<attachment ID or file name>, e.g. photo=desert-tour-5.jpeg.
 *
 * @package TripsPoint
 */

// WP-CLI, or Tools → Trips Point updates (inc/admin/migrations.php); never a direct request.
if ( ! ( defined( 'WP_CLI' ) && WP_CLI ) && ! defined( 'TPM9_MIGRATION_WEB' ) ) {
	exit;
}
require_once __DIR__ . '/io.php';

$tpm6_args  = isset( $args ) && is_array( $args ) ? $args : array();
$tpm6_apply = in_array( 'apply', $tpm6_args, true );
$tpm6_undo  = in_array( 'rollback', $tpm6_args, true );
$tpm6_photo = '';
foreach ( $tpm6_args as $tpm6_arg ) {
	if ( 0 === strpos( $tpm6_arg, 'photo=' ) || 0 === strpos( $tpm6_arg, '--photo=' ) ) {
		$tpm6_photo = substr( $tpm6_arg, strpos( $tpm6_arg, '=' ) + 1 );
	}
}
const TPM6_ABSENT = '__tpm6_absent__';

if ( $tpm6_undo ) {
	$log = get_option( 'tpm_stage6_log', array() );
	if ( ! $log ) {
		TPM9_Migration_IO::success( 'Nothing to roll back.' );
		return;
	}
	foreach ( array_reverse( $log ) as $entry ) {
		list( $name, $old ) = $entry;
		if ( TPM6_ABSENT === $old ) {
			remove_theme_mod( $name );
		} else {
			set_theme_mod( $name, $old );
		}
		TPM9_Migration_IO::log( "restored $name" );
	}
	delete_option( 'tpm_stage6_log' );
	do_action( 'litespeed_purge_all' );
	TPM9_Migration_IO::success( sprintf( 'Rolled back %d changes.', count( $log ) ) );
	return;
}

/** Attachment's file path relative to uploads, e.g. 2026/09/hero-desert.jpg. */
function tpm6_file( $id ) {
	return $id ? (string) get_post_meta( $id, '_wp_attached_file', true ) : '';
}

/** Attachment ID of an image by ID or by file name (exact base name, any upload folder). */
function tpm6_find_image( $wanted ) {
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
		if ( basename( tpm6_file( $id ) ) === $wanted ) {
			return (int) $id;
		}
	}
	return 0;
}

$tpm6_desert = tpm6_find_image( $tpm6_photo ? $tpm6_photo : 'hero-desert.jpg' );
if ( ! $tpm6_desert ) {
	TPM9_Migration_IO::error( sprintf( 'No image "%s" in the media library. Pass photo=<attachment ID or file name> to choose another Sahara photo.', $tpm6_photo ? $tpm6_photo : 'hero-desert.jpg' ) );
}
$tpm6_meta = wp_get_attachment_metadata( $tpm6_desert );
TPM9_Migration_IO::log( sprintf( 'Hero photo: #%d %s (%dx%d)', $tpm6_desert, tpm6_file( $tpm6_desert ), $tpm6_meta['width'] ?? 0, $tpm6_meta['height'] ?? 0 ) );
if ( ( $tpm6_meta['width'] ?? 0 ) && $tpm6_meta['width'] < 1440 ) {
	TPM9_Migration_IO::warning( 'That photo is narrower than 1440 px; it will look soft on large screens.' );
}

// Plan the theme mod changes: the Sahara photo first, waterfall photos out of the slides.
$tpm6_mods    = array( 'mde_hero_image', 'mde_hero_slide_1_image', 'mde_hero_slide_2_image', 'mde_hero_slide_3_image', 'mde_hero_slide_4_image' );
$tpm6_changes = array();
foreach ( $tpm6_mods as $tpm6_mod ) {
	$tpm6_id = absint( get_theme_mod( $tpm6_mod, 0 ) );
	if ( 'mde_hero_image' === $tpm6_mod ) {
		if ( $tpm6_id !== $tpm6_desert ) {
			$tpm6_changes[ $tpm6_mod ] = array( $tpm6_desert, sprintf( 'first hero photo: %s → %s', $tpm6_id ? basename( tpm6_file( $tpm6_id ) ) : '(none)', basename( tpm6_file( $tpm6_desert ) ) ) );
		}
		continue;
	}
	$tpm6_file = tpm6_file( $tpm6_id );
	if ( $tpm6_id === $tpm6_desert ) {
		$tpm6_changes[ $tpm6_mod ] = array( 0, sprintf( '%s: %s is now the first photo, removed here', $tpm6_mod, basename( $tpm6_file ) ) );
	} elseif ( $tpm6_id && preg_match( '/ouzoud|waterfall|cascade/i', $tpm6_file ) ) {
		$tpm6_changes[ $tpm6_mod ] = array( 0, sprintf( '%s: waterfall photo %s removed from the hero (stays in the media library)', $tpm6_mod, mb_substr( basename( $tpm6_file ), 0, 60 ) ) );
	}
}

// A hero block in the front page content overrides the Customizer photos: report, never edit.
$tpm6_front = (int) get_option( 'page_on_front' );
if ( $tpm6_front && has_block( 'tpm/hero', $tpm6_front ) ) {
	foreach ( parse_blocks( (string) get_post_field( 'post_content', $tpm6_front ) ) as $tpm6_block ) {
		if ( 'tpm/hero' === $tpm6_block['blockName'] && ! empty( $tpm6_block['attrs']['ids'] ) ) {
			TPM9_Migration_IO::warning( 'The front page has a Homepage hero block with its own photos (' . $tpm6_block['attrs']['ids'] . '). Change them in the block editor; this script only changes the Customizer photos.' );
		}
	}
}

if ( ! $tpm6_changes ) {
	TPM9_Migration_IO::success( 'Nothing to change: the hero already starts with that photo.' );
	return;
}
foreach ( $tpm6_changes as $tpm6_change ) {
	TPM9_Migration_IO::log( '  - ' . $tpm6_change[1] );
}
if ( ! $tpm6_apply ) {
	TPM9_Migration_IO::log( '' );
	TPM9_Migration_IO::success( sprintf( 'Dry run: %d changes. Run again with "apply" to write them.', count( $tpm6_changes ) ) );
	return;
}

$tpm6_log  = get_option( 'tpm_stage6_log', array() );
$tpm6_mods = get_theme_mods();
foreach ( $tpm6_changes as $tpm6_mod => $tpm6_change ) {
	$tpm6_log[] = array( $tpm6_mod, array_key_exists( $tpm6_mod, (array) $tpm6_mods ) ? $tpm6_mods[ $tpm6_mod ] : TPM6_ABSENT );
	update_option( 'tpm_stage6_log', $tpm6_log, false );
	set_theme_mod( $tpm6_mod, $tpm6_change[0] );
}
do_action( 'litespeed_purge_all' );
TPM9_Migration_IO::success( sprintf( '%d changes saved (undo with "rollback"). Check the homepage at phone and desktop width.', count( $tpm6_changes ) ) );
