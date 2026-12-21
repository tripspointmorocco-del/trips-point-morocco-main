<?php
/**
 * Polylang: put each language in a folder (example.com/fr/) instead of a subdomain (fr.example.com).
 *
 * Sets Polylang's "URL modifications" to "directory name in pretty permalinks" and keeps the default
 * language (English) at the root, so existing English URLs do not change. Then rewrite rules are
 * rebuilt. The old subdomains are redirected to the folders by inc/language-subdomains.php.
 *
 * It does not delete any language. Languages that are not used (de, it, ro) can be deleted in
 * Languages → Languages once you are sure they hold no content.
 *
 * Run with WP-CLI from the WordPress root, or from Tools → Trips Point updates:
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/language-folders.php            # dry run
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/language-folders.php apply      # write
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/language-folders.php rollback   # undo
 *
 * @package TripsPoint
 */

if ( ! ( defined( 'WP_CLI' ) && WP_CLI ) && ! defined( 'TPM9_MIGRATION_WEB' ) ) {
	exit;
}
require_once __DIR__ . '/io.php';

$tpml_args  = isset( $args ) && is_array( $args ) ? $args : array();
$tpml_apply = in_array( 'apply', $tpml_args, true );
$tpml_undo  = in_array( 'rollback', $tpml_args, true );

if ( $tpml_undo ) {
	$log = get_option( 'tpm_language_folders_log', array() );
	$opt = get_option( 'polylang' );
	if ( ! $log || ! is_array( $opt ) ) {
		TPM9_Migration_IO::success( 'Nothing to roll back.' );
		return;
	}
	$opt['force_lang']   = $log['force_lang'];
	$opt['hide_default'] = $log['hide_default'];
	update_option( 'polylang', $opt );
	delete_option( 'tpm_language_folders_log' );
	flush_rewrite_rules();
	do_action( 'litespeed_purge_all' );
	TPM9_Migration_IO::success( 'Restored the previous Polylang URL setting.' );
	return;
}

$tpml_opt = get_option( 'polylang' );
if ( ! is_array( $tpml_opt ) ) {
	TPM9_Migration_IO::error( 'Polylang settings were not found. Is Polylang active?' );
}
$tpml_names = array( 0 => 'content', 1 => 'folders', 2 => 'subdomains', 3 => 'domains' );
$tpml_now   = (int) ( $tpml_opt['force_lang'] ?? 0 );
TPM9_Migration_IO::log( sprintf( '  - Polylang URLs are now: %s; English at the root: %s', $tpml_names[ $tpml_now ] ?? $tpml_now, ! empty( $tpml_opt['hide_default'] ) ? 'yes' : 'no' ) );
TPM9_Migration_IO::log( '  - after apply: folders, English at the root (so /fr/ and /es/ for the others)' );
if ( 1 === $tpml_now && ! empty( $tpml_opt['hide_default'] ) ) {
	TPM9_Migration_IO::success( 'Already set to folders. Nothing to do.' );
	return;
}
if ( ! $tpml_apply ) {
	TPM9_Migration_IO::log( '' );
	TPM9_Migration_IO::success( 'Dry run: nothing written. Run again with "apply" to write it.' );
	return;
}

update_option( 'tpm_language_folders_log', array( 'force_lang' => $tpml_now, 'hide_default' => $tpml_opt['hide_default'] ?? 0 ), false );
$tpml_opt['force_lang']   = 1;
$tpml_opt['hide_default'] = 1;
update_option( 'polylang', $tpml_opt );
flush_rewrite_rules();
do_action( 'litespeed_purge_all' );
TPM9_Migration_IO::success( 'Languages now use folders (undo with "rollback"). Open /fr/ and /es/ to check them, and save Settings → Permalinks once if a page 404s.' );
