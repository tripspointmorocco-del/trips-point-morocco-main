<?php
/**
 * Remove the photo gallery section from the saved homepage(s).
 *
 * The gallery section was deleted from the theme. A homepage that was converted to blocks still
 * has the section saved in its content: the "Photo gallery" section block, or the converted
 * heading and gallery under the "photo-gallery" anchor. This removes both from the front page and
 * its translations. Old content is saved first; rollback puts it back.
 *
 * Run with WP-CLI from the WordPress root, or from Tools → Trips Point updates:
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/home-remove-gallery.php            # dry run
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/home-remove-gallery.php apply      # write
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/home-remove-gallery.php rollback   # undo
 *
 * @package TripsPoint
 */

if ( ! ( defined( 'WP_CLI' ) && WP_CLI ) && ! defined( 'TPM9_MIGRATION_WEB' ) ) {
	exit;
}
require_once __DIR__ . '/io.php';

$tpmg_args  = isset( $args ) && is_array( $args ) ? $args : array();
$tpmg_apply = in_array( 'apply', $tpmg_args, true );
$tpmg_undo  = in_array( 'rollback', $tpmg_args, true );

if ( $tpmg_undo ) {
	$log = get_option( 'tpm_home_gallery_log', array() );
	if ( ! $log ) {
		TPM9_Migration_IO::success( 'Nothing to roll back.' );
		return;
	}
	foreach ( $log as $id => $content ) {
		wp_update_post( wp_slash( array( 'ID' => (int) $id, 'post_content' => $content ) ) );
		TPM9_Migration_IO::log( sprintf( 'restored page #%d', $id ) );
	}
	delete_option( 'tpm_home_gallery_log' );
	do_action( 'litespeed_purge_all' );
	TPM9_Migration_IO::success( 'Rolled back.' );
	return;
}

/**
 * Drop gallery blocks (recursively).
 *
 * @param array $blocks Parsed blocks.
 * @param int   $count  Number removed.
 * @return array
 */
function tpmg_strip( array $blocks, &$count ) {
	$out = array();
	foreach ( $blocks as $block ) {
		$anchor = isset( $block['attrs']['anchor'] ) ? $block['attrs']['anchor'] : '';
		if ( 'tpm/home-gallery' === $block['blockName'] || 'photo-gallery' === $anchor ) {
			++$count;
			continue;
		}
		if ( ! empty( $block['innerBlocks'] ) ) {
			$before = $count;
			$inner  = tpmg_strip( $block['innerBlocks'], $count );
			if ( $count !== $before ) {
				// Rebuild innerContent: keep one null slot per remaining inner block.
				$content = array();
				$slots   = 0;
				foreach ( $block['innerContent'] as $piece ) {
					if ( null === $piece ) {
						continue;
					}
					$content[] = $piece;
				}
				$block['innerContent'] = array();
				$first                 = true;
				foreach ( $content as $piece ) {
					$block['innerContent'][] = $piece;
					if ( $first ) {
						foreach ( $inner as $unused ) {
							$block['innerContent'][] = null;
						}
						$first = false;
					}
				}
				$block['innerBlocks'] = $inner;
			}
		}
		$out[] = $block;
	}
	return $out;
}

$tpmg_ids = function_exists( 'tpm9_home_front_ids' ) ? tpm9_home_front_ids() : array( (int) get_option( 'page_on_front' ) );
$tpmg_log = array();
foreach ( array_filter( array_unique( array_map( 'intval', (array) $tpmg_ids ) ) ) as $tpmg_id ) {
	$tpmg_post = get_post( $tpmg_id );
	if ( ! $tpmg_post || ! has_blocks( $tpmg_post->post_content ) ) {
		TPM9_Migration_IO::log( sprintf( '  - page #%d: no blocks, nothing to remove', $tpmg_id ) );
		continue;
	}
	$tpmg_count = 0;
	$tpmg_new   = tpmg_strip( parse_blocks( $tpmg_post->post_content ), $tpmg_count );
	if ( ! $tpmg_count ) {
		TPM9_Migration_IO::log( sprintf( '  - page #%d (%s): no gallery section found', $tpmg_id, $tpmg_post->post_title ) );
		continue;
	}
	TPM9_Migration_IO::log( sprintf( '  - page #%d (%s): %d gallery section(s) to remove', $tpmg_id, $tpmg_post->post_title, $tpmg_count ) );
	$tpmg_log[ $tpmg_id ] = array( $tpmg_post->post_content, serialize_blocks( $tpmg_new ) );
}

if ( ! $tpmg_apply ) {
	TPM9_Migration_IO::log( '' );
	TPM9_Migration_IO::success( $tpmg_log ? 'Dry run: nothing written. Run again with "apply" to write it.' : 'Dry run: nothing to remove.' );
	return;
}
if ( ! $tpmg_log ) {
	TPM9_Migration_IO::success( 'Nothing to remove.' );
	return;
}
$tpmg_saved = array();
foreach ( $tpmg_log as $tpmg_id => $tpmg_pair ) {
	$tpmg_saved[ $tpmg_id ] = $tpmg_pair[0];
}
update_option( 'tpm_home_gallery_log', $tpmg_saved, false );
foreach ( $tpmg_log as $tpmg_id => $tpmg_pair ) {
	wp_update_post( wp_slash( array( 'ID' => $tpmg_id, 'post_content' => $tpmg_pair[1] ) ) );
}
do_action( 'litespeed_purge_all' );
TPM9_Migration_IO::success( sprintf( 'Gallery section removed from %d page(s) (undo with "rollback").', count( $tpmg_log ) ) );
