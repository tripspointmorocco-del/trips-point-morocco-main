<?php
/**
 * Stage 2b migration: move what the TPM Catalog Display plugin does at runtime into
 * the database, so the plugin (and the Customizer Additional CSS) can be switched off.
 *
 * Run with WP-CLI from the WordPress root, after Stage 2. It is a dry run unless
 * "apply" is given:
 *
 *   wp eval-file wp-content/themes/trips-point-morocco-sahara/tools/migrations/stage2b-catalog-data.php
 *   wp eval-file …/stage2b-catalog-data.php apply
 *   wp eval-file …/stage2b-catalog-data.php rollback
 *
 * What it does (each step only when the data still needs it, so a second run changes nothing):
 *   1. Duplicate tours ("slug" and "slug-2" with the same title) and FAQs: the copy becomes
 *      a draft; WordPress's old-slug redirect sends the copy's URL to the original (301).
 *   2. French/Spanish leftovers the plugin hid (option tpm_english_exclusions): drafts,
 *      with 301s to the tours page or the travel guide.
 *   3. Travel guide: legacy and duplicate articles become drafts (301 to the kept article
 *      or to /travel-guide/); a "travel-guide" page is created when missing (the theme
 *      lists the articles there).
 *   4. Articles the plugin showed at /travel-guide/<name>/ get <name> as their slug;
 *      the old addresses 301 to the new one.
 *   5. Tours: route itineraries, galleries, photos, "included" and cancellation fallbacks the
 *      plugin filled in; demo excerpt and demo sentence removed; type terms the listings
 *      relied on; 2-Day Zagora title.
 *   6. Tour types: private/shared desert tours become children of Desert tours (so the
 *      Desert tours filter includes them), "Desert-tours" renamed, catalogue intros saved as
 *      term descriptions; "Uncategorized" becomes "Travel planning".
 *   7. Menus and footer links that pointed at /tours/ get their filtered address.
 *   8. WhatsApp number, floating WhatsApp button.
 *   9. About, Contact and Plan your trip pages get real content ([tpm_enquiry] form).
 *  10. Article photos: demo photos replaced by the matching tour photo.
 *  11. Leftover demo review meta deleted.
 *  12. SEO title/description for /travel-guide/ and the tours archive in Rank Math
 *      (what the TPM Archive Metadata plugin filtered); menu links to tour types that
 *      do not exist are repointed to their "-en" type or reported.
 *
 * Every change is recorded in the option `tpm_stage2b_log` before it is made, so
 * "rollback" restores exactly what was there (newest change first).
 *
 * After "apply": deactivate TPM Catalog Display, TPM Archive Metadata and TPM92 Mobile Tour Tabs, then empty
 * Appearance → Customize → Additional CSS, and purge the cache.
 *
 * @package TripsPoint
 */

// WP-CLI, or Tools → Trips Point updates (inc/admin/migrations.php); never a direct request.
if ( ! ( defined( 'WP_CLI' ) && WP_CLI ) && ! defined( 'TPM9_MIGRATION_WEB' ) ) {
	exit;
}
require_once __DIR__ . '/io.php';

$tpm2b_args  = isset( $args ) ? array_map( 'strtolower', (array) $args ) : array();
$tpm2b_apply = in_array( 'apply', $tpm2b_args, true );
$tpm2b_undo  = in_array( 'rollback', $tpm2b_args, true );

if ( ! post_type_exists( 'mde_tour' ) || ! function_exists( 'tpm9_tour_gallery_ids' ) ) {
	TPM9_Migration_IO::error( 'Run this with the Trips Point theme and TPM Tours & Booking active.' );
}

$GLOBALS['tpm2b'] = array(
	'apply'   => $tpm2b_apply,
	'report'  => array(),
	'count'   => 0,
	'planned' => array(),
);

// WP-CLI runs without a user, so WordPress would filter post content through kses on every
// wp_update_post() and strip iframes, forms and scripts from posts whose status or title
// changes. This script writes trusted values only.
if ( $tpm2b_apply || $tpm2b_undo ) {
	kses_remove_filters();
}

/* ======================================================================
   Change helpers: report in a dry run, log then change with "apply".
   ====================================================================== */

/** Absent-value marker in the log (JSON-safe). */
const TPM2B_ABSENT = '__tpm2b_absent__';

function tpm2b_note( $section, $text ) {
	$GLOBALS['tpm2b']['report'][ $section ][] = $text;
}

function tpm2b_log( array $entry ) {
	$log   = get_option( 'tpm_stage2b_log', array() );
	$log   = is_array( $log ) ? $log : array();
	$log[] = $entry;
	update_option( 'tpm_stage2b_log', $log, false );
}

function tpm2b_change( $section, $text ) {
	$GLOBALS['tpm2b']['count']++;
	tpm2b_note( $section, $text );
	return $GLOBALS['tpm2b']['apply'];
}

function tpm2b_label( $post ) {
	return '#' . $post->ID . ' ' . $post->post_name;
}

/**
 * Save one redirect at once (not at the end of the run), so a run that stops halfway
 * never leaves a drafted post without its redirect. Existing entries are kept.
 */
function tpm2b_redirect( $from, $to ) {
	$map = get_option( 'tpm9_redirects', array() );
	$map = is_array( $map ) ? $map : array();
	if ( $from === $to || '/' === $from || isset( $map[ $from ] ) || isset( $GLOBALS['tpm2b']['planned'][ $from ] ) ) {
		return;
	}
	$GLOBALS['tpm2b']['planned'][ $from ] = $to;
	if ( ! tpm2b_change( 'Redirects (301, applied only when the address would be a 404)', "$from → $to" ) ) {
		return;
	}
	tpm2b_log( array( 'redirect', $from ) );
	$map[ $from ] = $to;
	update_option( 'tpm9_redirects', $map, false );
}

/** Root-relative path of a post's current address, e.g. '/tours/x/'. */
function tpm2b_path( $post ) {
	$path = (string) wp_parse_url( get_permalink( $post ), PHP_URL_PATH );
	$path = trim( $path, '/' );
	return '' === $path ? '/' : '/' . $path . '/';
}

function tpm2b_post_field( $section, $post, $field, $value, $why ) {
	$post = get_post( $post );
	if ( ! $post || (string) $post->$field === (string) $value ) {
		return false;
	}
	if ( ! tpm2b_change( $section, tpm2b_label( $post ) . ": $why" ) ) {
		return true;
	}
	tpm2b_log( array( 'post', $post->ID, $field, $post->$field ) );
	$result = wp_update_post( wp_slash( array( 'ID' => $post->ID, $field => $value ) ), true );
	if ( is_wp_error( $result ) ) {
		TPM9_Migration_IO::error( 'Could not update ' . tpm2b_label( $post ) . ': ' . $result->get_error_message() );
	}
	clean_post_cache( $post->ID );
	return true;
}

function tpm2b_meta( $section, $post_id, $key, $value, $why ) {
	$why = get_post_field( 'post_name', $post_id ) . ': ' . preg_replace( '/^[a-z0-9-]+: /', '', $why );
	$exists = metadata_exists( 'post', $post_id, $key );
	$old    = $exists ? get_post_meta( $post_id, $key, true ) : TPM2B_ABSENT;
	if ( null === $value ? ! $exists : ( $exists && (string) $old === (string) $value ) ) {
		return false;
	}
	if ( ! tpm2b_change( $section, "#$post_id: $why" ) ) {
		return true;
	}
	tpm2b_log( array( 'meta', $post_id, $key, $old ) );
	if ( null === $value ) {
		delete_post_meta( $post_id, $key );
	} else {
		update_post_meta( $post_id, $key, wp_slash( $value ) );
	}
	return true;
}

function tpm2b_meta_add( $section, $post_id, $key, $value, $why ) {
	if ( in_array( (string) $value, array_map( 'strval', get_post_meta( $post_id, $key, false ) ), true ) ) {
		return false;
	}
	if ( ! tpm2b_change( $section, "#$post_id: $why" ) ) {
		return true;
	}
	tpm2b_log( array( 'meta_add', $post_id, $key, $value ) );
	add_post_meta( $post_id, $key, wp_slash( $value ) );
	return true;
}

function tpm2b_term_field( $section, $term, $field, $value, $why ) {
	if ( (string) $term->$field === (string) $value ) {
		return false;
	}
	if ( ! tpm2b_change( $section, "{$term->taxonomy} {$term->slug}: $why" ) ) {
		return true;
	}
	tpm2b_log( array( 'term', $term->term_id, $term->taxonomy, $field, $term->$field ) );
	$result = wp_update_term( $term->term_id, $term->taxonomy, wp_slash( array( $field => $value ) ) );
	if ( is_wp_error( $result ) ) {
		TPM9_Migration_IO::error( "Could not update term {$term->slug}: " . $result->get_error_message() );
	}
	return true;
}

function tpm2b_add_term( $section, $post, $taxonomy, $term, $why ) {
	if ( has_term( $term->term_id, $taxonomy, $post ) ) {
		return false;
	}
	if ( ! tpm2b_change( $section, tpm2b_label( $post ) . ": $why" ) ) {
		return true;
	}
	tpm2b_log( array( 'term_add', $post->ID, $taxonomy, $term->term_id ) );
	wp_set_object_terms( $post->ID, array( (int) $term->term_id ), $taxonomy, true );
	return true;
}

function tpm2b_option( $section, $name, $value, $why ) {
	$old = get_option( $name, TPM2B_ABSENT );
	if ( $old === $value ) {
		return false;
	}
	if ( ! tpm2b_change( $section, $why ) ) {
		return true;
	}
	tpm2b_log( array( 'option', $name, $old ) );
	update_option( $name, $value, false );
	return true;
}

function tpm2b_mod( $section, $name, $value, $why ) {
	$mods = get_theme_mods();
	$old  = is_array( $mods ) && array_key_exists( $name, $mods ) ? $mods[ $name ] : TPM2B_ABSENT;
	if ( $old === $value ) {
		return false;
	}
	if ( ! tpm2b_change( $section, $why ) ) {
		return true;
	}
	tpm2b_log( array( 'mod', $name, $old ) );
	set_theme_mod( $name, $value );
	return true;
}

/** Any post of these types with this slug, whatever its status. */
function tpm2b_by_slug( $slug, $type ) {
	$found = get_posts( array(
		'name'             => $slug,
		'post_type'        => $type,
		'post_status'      => 'any',
		'posts_per_page'   => 1,
		'suppress_filters' => true,
		'lang'             => '',
	) );
	return $found ? $found[0] : null;
}

function tpm2b_title( $post ) {
	return trim( html_entity_decode( $post->post_title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
}

function tpm2b_valid_image( $id ) {
	return $id && wp_attachment_is_image( $id );
}

/** Demo photos the plugin replaced on the fly. */
function tpm2b_is_demo_photo( $url ) {
	return (bool) preg_match( '~/2026/12/(?:05|demo-3|tour-merzouga|tour-atlas|tour-essaouira|hero-desert)(?:-\d+x\d+)?\.jpg~i', (string) $url );
}

/* ======================================================================
   Rollback
   ====================================================================== */
if ( $tpm2b_undo ) {
	$log = get_option( 'tpm_stage2b_log', array() );
	if ( ! is_array( $log ) || ! $log ) {
		TPM9_Migration_IO::success( 'Nothing to roll back.' );
		return;
	}
	foreach ( array_reverse( $log ) as $entry ) {
		switch ( $entry[0] ) {
			case 'post':
				list( , $id, $field, $old ) = $entry;
				$current = get_post_field( $field, $id );
				wp_update_post( wp_slash( array( 'ID' => $id, $field => $old ) ) );
				if ( 'post_name' === $field ) {
					// WordPress records replaced slugs as _wp_old_slug; drop both records so nothing points the wrong way.
					delete_post_meta( $id, '_wp_old_slug', $current );
					delete_post_meta( $id, '_wp_old_slug', $old );
				}
				break;
			case 'meta':
				list( , $id, $key, $old ) = $entry;
				if ( TPM2B_ABSENT === $old ) {
					delete_post_meta( $id, $key );
				} else {
					update_post_meta( $id, $key, wp_slash( $old ) );
				}
				break;
			case 'meta_add':
				delete_post_meta( $entry[1], $entry[2], $entry[3] );
				break;
			case 'term':
				list( , $id, $taxonomy, $field, $old ) = $entry;
				wp_update_term( $id, $taxonomy, wp_slash( array( $field => $old ) ) );
				break;
			case 'term_add':
				wp_remove_object_terms( $entry[1], array( (int) $entry[3] ), $entry[2] );
				break;
			case 'option':
				TPM2B_ABSENT === $entry[2] ? delete_option( $entry[1] ) : update_option( $entry[1], $entry[2], false );
				break;
			case 'mod':
				TPM2B_ABSENT === $entry[2] ? remove_theme_mod( $entry[1] ) : set_theme_mod( $entry[1], $entry[2] );
				break;
			case 'created':
				wp_delete_post( $entry[1], true );
				break;
			case 'redirect':
				$map = get_option( 'tpm9_redirects', array() );
				if ( is_array( $map ) ) {
					unset( $map[ $entry[1] ] );
					$map ? update_option( 'tpm9_redirects', $map, false ) : delete_option( 'tpm9_redirects' );
				}
				break;
		}
	}
	delete_option( 'tpm_stage2b_log' );
	do_action( 'litespeed_purge_all' );
	TPM9_Migration_IO::success( sprintf( 'Rolled back %d changes. Reactivate TPM Catalog Display if it was switched off.', count( $log ) ) );
	return;
}

$tpm2b_dropped = array(); // Post ID => kept post ID (0 when none).

/* ======================================================================
   8 first: the WhatsApp number is used by later steps.
   ====================================================================== */
$tpm2b_wa_raw = (string) get_theme_mod( 'mde_whatsapp', '' );
$tpm2b_wa     = preg_replace( '/\D+/', '', $tpm2b_wa_raw );
if ( '' === $tpm2b_wa || '212600000000' === $tpm2b_wa ) {
	// The number the plugin substituted for the empty/placeholder setting.
	tpm2b_mod( '8 WhatsApp', 'mde_whatsapp', '212688878684', "WhatsApp number '" . $tpm2b_wa_raw . "' → 212688878684 (the number the plugin showed)" );
	$tpm2b_wa = '212688878684';
}
if ( ! get_theme_mod( 'mde_show_floating_whatsapp', true ) ) {
	tpm2b_mod( '8 WhatsApp', 'mde_show_floating_whatsapp', true, 'Floating WhatsApp button → on (the plugin forced it on)' );
}

// Posts the plugin hid as French/Spanish (step 2); computed first so step 1 leaves them alone.
$tpm2b_excluded = get_option( 'tpm_english_exclusions', array() );
$tpm2b_hidden   = array_map( 'absint', (array) ( $tpm2b_excluded['language'] ?? array() ) );

/* ======================================================================
   1. Duplicate tours and FAQs
   ====================================================================== */
foreach ( array(
	'private-3-day-marrakech-to-merzouga-desert-tour',
	'atlas-mountains-imlil-day-experience',
	'essaouira-atlantic-coast-day-trip',
	'ait-ben-haddou-ouarzazate-day-trip',
	'2-day-zagora-desert-tour-from-marrakech',
	'shared-3-day-sahara-tour-from-marrakech',
	'fes-to-marrakech-desert-tour-via-sahara',
	'4-day-merzouga-desert-tour',
) as $slug ) {
	$first  = tpm2b_by_slug( $slug, 'mde_tour' );
	$second = tpm2b_by_slug( $slug . '-2', 'mde_tour' );
	if ( ! $first || ! $second || 'publish' !== $first->post_status || 'publish' !== $second->post_status || tpm2b_title( $first ) !== tpm2b_title( $second ) ) {
		continue;
	}
	// The plugin kept the "-2" record of the 4-day tour and the first record of the others.
	list( $copy, $original ) = '4-day-merzouga-desert-tour' === $slug ? array( $first, $second ) : array( $second, $first );
	tpm2b_meta_add( '1 Duplicates', $original->ID, '_wp_old_slug', $copy->post_name, "301 from /tours/{$copy->post_name}/ to this tour" );
	tpm2b_post_field( '1 Duplicates', $copy, 'post_status', 'draft', 'duplicate tour → draft (original #' . $original->ID . ')' );
	$tpm2b_dropped[ $copy->ID ] = $original->ID;
}
foreach ( array( 453 => 47, 460 => 422, 462 => 461 ) as $copy_id => $original_id ) {
	$copy     = get_post( $copy_id );
	$original = get_post( $original_id );
	// A translation with an untranslated title is not a duplicate (the plugin compared languages too).
	if ( in_array( $copy_id, $tpm2b_hidden, true ) || in_array( $original_id, $tpm2b_hidden, true ) ) {
		continue;
	}
	if ( function_exists( 'pll_get_post_language' ) && pll_get_post_language( $copy_id ) !== pll_get_post_language( $original_id ) ) {
		continue;
	}
	if ( $copy && $original && 'mde_faq' === $copy->post_type && 'mde_faq' === $original->post_type && 'publish' === $copy->post_status && 'publish' === $original->post_status && tpm2b_title( $copy ) === tpm2b_title( $original ) ) {
		tpm2b_post_field( '1 Duplicates', $copy, 'post_status', 'draft', "duplicate FAQ → draft (original #$original_id)" );
	}
}

/* ======================================================================
   2. French/Spanish leftovers
   ====================================================================== */
$tpm2b_protect  = array( (int) get_option( 'page_on_front' ), (int) get_option( 'page_for_posts' ) );
foreach ( $tpm2b_hidden as $id ) {
	$post = get_post( $id );
	if ( ! $post || 'publish' !== $post->post_status || in_array( $id, $tpm2b_protect, true ) ) {
		continue;
	}
	if ( ! in_array( $post->post_type, array( 'post', 'page', 'mde_tour', 'mde_faq' ), true ) ) {
		tpm2b_note( '2 Translations', tpm2b_label( $post ) . " ({$post->post_type}) skipped: not a page, post, tour or FAQ" );
		continue;
	}
	$path   = tpm2b_path( $post );
	$target = 'mde_tour' === $post->post_type ? '/tours/' : ( 'page' === $post->post_type ? '/' : '/travel-guide/' );
	if ( 'mde_faq' !== $post->post_type ) {
		tpm2b_redirect( $path, $target );
	}
	tpm2b_post_field( '2 Translations', $post, 'post_status', 'draft', "{$post->post_type} hidden from the English site → draft" );
	$tpm2b_dropped[ $id ] = 0;
}

/* ======================================================================
   3. Travel guide clean-up
   ====================================================================== */
$tpm2b_legacy = array(
	'hello-world', 'marrakech-travel-guide-3', 'ait-ben-haddou-ouarzazate-guide-demo',
	'what-to-pack-sahara-demo', 'ait-ben-haddou-a-useful-stop-on-the-road-south',
	'essaouira-day-trip-what-to-expect-from-the-atlantic-coast',
	'private-vs-shared-desert-tours-in-morocco',
	'marrakech-to-merzouga-what-the-road-journey-is-really-like',
	'best-time-for-a-morocco-desert-tour', 'merzouga-or-zagora-which-desert-trip-fits-your-schedule',
	'choose-merzouga-or-zagora', 'what-to-pack-for-sahara-tour', 'best-time-to-visit-morocco-desert',
);
$tpm2b_articles = get_posts( array(
	'post_type'        => 'post',
	'post_status'      => 'publish',
	'posts_per_page'   => -1,
	'orderby'          => 'ID',
	'order'            => 'ASC',
	'suppress_filters' => true,
	'lang'             => '',
) );
$tpm2b_articles = array_values( array_filter( $tpm2b_articles, static function ( $post ) use ( $tpm2b_dropped ) {
	return ! isset( $tpm2b_dropped[ $post->ID ] );
} ) );
// Kept article per title: the longest one that is not on the legacy list.
$tpm2b_keep = array();
foreach ( $tpm2b_articles as $post ) {
	if ( in_array( $post->post_name, $tpm2b_legacy, true ) ) {
		continue;
	}
	$title = tpm2b_title( $post );
	if ( ! isset( $tpm2b_keep[ $title ] ) || strlen( $post->post_content ) > strlen( $tpm2b_keep[ $title ]->post_content ) ) {
		$tpm2b_keep[ $title ] = $post;
	}
}
foreach ( $tpm2b_articles as $post ) {
	$kept = $tpm2b_keep[ tpm2b_title( $post ) ] ?? null;
	if ( $kept && $kept->ID === $post->ID ) {
		continue;
	}
	$why = in_array( $post->post_name, $tpm2b_legacy, true ) ? 'legacy article hidden from the guide' : 'duplicate of #' . $kept->ID;
	$path = tpm2b_path( $post );
	if ( $kept ) {
		tpm2b_meta_add( '3 Travel guide', $kept->ID, '_wp_old_slug', $post->post_name, "301 from /{$post->post_name}/ to this article" );
	} else {
		tpm2b_redirect( $path, '/travel-guide/' );
	}
	tpm2b_post_field( '3 Travel guide', $post, 'post_status', 'draft', "$why → draft" );
	$tpm2b_dropped[ $post->ID ] = $kept ? $kept->ID : 0;
}
$tpm2b_guide = get_page_by_path( 'travel-guide' );
if ( ! $tpm2b_guide ) {
	if ( tpm2b_change( '3 Travel guide', "Create page /travel-guide/ 'Morocco travel guide' (the theme lists the articles there)" ) ) {
		$id = wp_insert_post( wp_slash( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'Morocco travel guide',
			'post_name'    => 'travel-guide',
			'post_excerpt' => 'Compare desert routes, plan your day trips and prepare for the road.',
			'post_content' => '',
		) ), true );
		if ( is_wp_error( $id ) ) {
			TPM9_Migration_IO::error( 'Could not create the travel guide page: ' . $id->get_error_message() );
		}
		tpm2b_log( array( 'created', $id ) );
	}
} elseif ( 'publish' !== $tpm2b_guide->post_status ) {
	tpm2b_note( '3 Travel guide', "Page #{$tpm2b_guide->ID} travel-guide exists but is '{$tpm2b_guide->post_status}': publish it before switching the plugin off" );
}

/* ======================================================================
   4. Articles shown at /travel-guide/<name>/
   ====================================================================== */
foreach ( array(
	'planning-3-day-desert-route-2'           => 'planning-3-day-desert-route',
	'before-booking-morocco-day-trip-2'       => 'before-booking-morocco-day-trip',
	'merzouga-vs-zagora-demo-2'               => 'merzouga-vs-zagora',
	'best-time-morocco-desert-demo-2'         => 'best-time-morocco-desert',
	'merzouga-luxury-camp-guide-demo-2'       => 'merzouga-luxury-camp-guide',
	'ait-ben-haddou-ouarzazate-guide-demo-2'  => 'ait-ben-haddou-ouarzazate',
	'essaouira-day-trip-guide-demo-2'         => 'essaouira-day-trip',
	'marrakech-travel-guide-2'                => 'marrakech',
) as $from => $to ) {
	$post = tpm2b_by_slug( $from, 'post' );
	$old  = '/travel-guide/' . $to . '/';
	if ( ! $post ) {
		continue;
	}
	if ( isset( $tpm2b_dropped[ $post->ID ] ) || 'publish' !== $post->post_status ) {
		// Dropped as a duplicate: its guide address goes to the article that was kept.
		$kept = $tpm2b_dropped[ $post->ID ] ?? 0;
		tpm2b_redirect( $old, $kept && 'publish' === get_post_status( $kept ) ? tpm2b_path( get_post( $kept ) ) : '/travel-guide/' );
		continue;
	}
	$taken = tpm2b_by_slug( $to, array( 'post', 'page' ) );
	if ( $taken && $taken->ID !== $post->ID ) {
		if ( 'publish' === $taken->post_status && ! isset( $tpm2b_dropped[ $taken->ID ] ) ) {
			tpm2b_note( '4 Guide addresses', tpm2b_label( $post ) . ": slug '$to' belongs to published " . tpm2b_label( $taken ) . ' — left as is; ' . $old . ' will redirect to ' . tpm2b_path( $post ) );
			tpm2b_redirect( $old, tpm2b_path( $post ) );
			continue;
		}
		tpm2b_post_field( '4 Guide addresses', $taken, 'post_name', $to . '-old', "draft frees the slug '$to' → '$to-old'" );
	}
	tpm2b_post_field( '4 Guide addresses', $post, 'post_name', $to, "slug '$from' → '$to' (/$from/ keeps working through WordPress's old-slug redirect)" );
	if ( $GLOBALS['tpm2b']['apply'] && get_post_field( 'post_name', $post->ID ) !== $to ) {
		TPM9_Migration_IO::warning( tpm2b_label( get_post( $post->ID ) ) . ": WordPress did not accept the slug '$to'; check it before switching the plugin off." );
		continue;
	}
	tpm2b_redirect( $old, '/' . $to . '/' );
}

/* ======================================================================
   5. Tours
   ====================================================================== */
$tpm2b_routes = array(
	'4-day-merzouga-desert-tour-2' => array( 'private-3-day-marrakech-to-merzouga-desert-tour', "High Atlas and Ouarzazate|Follow the mountain road from Marrakech and explore the kasbah landscapes around Ouarzazate.\nTodra oasis|Walk through the oasis on the route towards the desert.\nMerzouga|Ride a camel into the dunes and stay at a desert camp. Ask us for the overnight stops and return schedule for your dates." ),
	'3-day-merzouga-desert-tour' => array( 'private-3-day-marrakech-to-merzouga-desert-tour', "Marrakech to Dades|Cross Tizi n’Tichka, visit Aït Ben Haddou and continue through the Valley of Roses towards the Dades Gorges.\nTodra and Erg Chebbi|Explore the gorges and ride a camel over the dunes to the desert camp for dinner.\nReturn journey|Confirm the final drop-off point and arrival time with our team." ),
	'zagora-2-day-desert-tour' => array( '2-day-zagora-desert-tour-from-marrakech', "Across the Atlas to Zagora|Visit Aït Ben Haddou and continue towards Zagora for a camel ride and dinner at camp.\nLeaving the camp|Ask our team about the return route and drop-off time." ),
	'2-day-zagora-desert-tour-from-marrakech' => array( '', "Marrakech to Zagora|Travel from Marrakech towards Zagora for your overnight stay.\nReturn from Zagora|Check the return stops and expected arrival time with the team." ),
	'atlas-mountains-day-trip' => array( '', 'High Atlas valleys|Leave Marrakech for the mountain villages. Meet local families, choose whether to take a guided walk and enjoy lunch with a view.' ),
	'essaouira-day-trip' => array( 'essaouira-atlantic-coast-day-trip', 'Essaouira from Marrakech|Explore the medina, ramparts and artisan workshops at your own pace. Continue to the fishing harbour and sandy beach.' ),
	'ouarzazate-ait-ben-haddou-day-trip' => array( 'ait-ben-haddou-ouarzazate-day-trip', 'Crossing the High Atlas|Follow the Tizi n’Tichka pass to the fortified village of Aït Ben Haddou, then continue to Ouarzazate.' ),
	'ait-ben-haddou-ouarzazate-day-trip' => array( '', 'Marrakech, Aït Ben Haddou and Ouarzazate|Cross the High Atlas, explore the ksar of Aït Ben Haddou and visit Ouarzazate before returning to Marrakech.|Day trip' ),
	'essaouira-atlantic-coast-day-trip' => array( '', 'Marrakech to the Atlantic coast|Spend the day in Essaouira. Explore the harbour, medina and seafront before returning to Marrakech.|Day trip' ),
	'atlas-mountains-imlil-day-experience' => array( '', 'Marrakech to Imlil|Explore the mountain scenery and village paths around Imlil, then return to Marrakech.|Day trip' ),
);
$tpm2b_published_tour = static function ( $slug ) {
	$post = tpm2b_by_slug( $slug, 'mde_tour' );
	return $post && 'publish' === $post->post_status ? $post : null;
};
foreach ( $tpm2b_routes as $slug => $route ) {
	$tour = $tpm2b_published_tour( $slug );
	if ( ! $tour ) {
		continue;
	}
	$source = $route[0] ? $tpm2b_published_tour( $route[0] ) : null;
	$id     = $tour->ID;

	$itinerary = (string) get_post_meta( $id, '_mde_itinerary', true );
	if ( '' === trim( $itinerary ) || false !== strpos( $itinerary, 'Departure and first landscapes' ) ) {
		tpm2b_meta( '5 Tours', $id, '_mde_itinerary', $route[1], "$slug: route itinerary the plugin showed" );
	}
	if ( $source ) {
		$gallery = array_filter( wp_parse_id_list( (string) get_post_meta( $id, '_mde_gallery_ids', true ) ), 'tpm2b_valid_image' );
		if ( ! $gallery ) {
			$from = array_filter( tpm9_tour_gallery_ids( $source->ID ), 'tpm2b_valid_image' );
			if ( $from ) {
				tpm2b_meta( '5 Tours', $id, '_mde_gallery_ids', implode( ',', $from ), "$slug: gallery from {$source->post_name}" );
			}
		}
		$thumb = (int) get_post_meta( $id, '_thumbnail_id', true );
		if ( ! tpm2b_valid_image( $thumb ) || tpm2b_is_demo_photo( wp_get_attachment_url( $thumb ) ) ) {
			$photo = (int) get_post_meta( $source->ID, '_thumbnail_id', true );
			if ( tpm2b_valid_image( $photo ) ) {
				tpm2b_meta( '5 Tours', $id, '_thumbnail_id', $photo, "$slug: photo from {$source->post_name}" );
			}
		}
	}
	if ( '' === trim( (string) get_post_meta( $id, '_mde_cancellation', true ) ) ) {
		tpm2b_meta( '5 Tours', $id, '_mde_cancellation', 'Ask us for the terms before booking', "$slug: cancellation 'Ask us for the terms before booking'" );
	}
	if ( '3-day-merzouga-desert-tour' === $slug && '' === trim( (string) get_post_meta( $id, '_mde_included', true ) ) ) {
		tpm2b_meta( '5 Tours', $id, '_mde_included', "Transport and driver-guide\nAccommodation and desert camp\nCamel trek\nBreakfasts and dinners", "$slug: included list the plugin showed" );
	}
	// The 3-day tour gets its list just above (also in a dry run, where nothing is saved yet).
	$has_included = '' !== trim( (string) get_post_meta( $id, '_mde_included', true ) ) || '3-day-merzouga-desert-tour' === $slug;
	if ( ! $has_included && false === strpos( $tour->post_content, 'Check inclusions and cancellation terms' ) ) {
		$ask = 'https://wa.me/' . $tpm2b_wa . '?text=' . rawurlencode( 'Could you confirm the inclusions, extra costs and cancellation policy for ' . tpm2b_title( $tour ) . '?' );
		$line = "\n\n<!-- wp:paragraph -->\n<p><a href=\"" . esc_url( $ask ) . "\">Check inclusions and cancellation terms on WhatsApp</a></p>\n<!-- /wp:paragraph -->";
		tpm2b_post_field( '5 Tours', $tour, 'post_content', rtrim( $tour->post_content ) . $line, 'WhatsApp link to check inclusions (no inclusions listed)' );
	}
	$group = preg_match( '/day-trip|imlil-day/', $slug ) ? 'day-trips-en' : ( preg_match( '/desert|sahara|merzouga|zagora/', $slug ) ? 'desert-tours' : '' );
	$term  = $group ? get_term_by( 'slug', $group, 'mde_tour_type' ) : null;
	if ( $term ) {
		tpm2b_add_term( '5 Tours', $tour, 'mde_tour_type', $term, "tour type '$group' (the plugin listed it there)" );
	}
}
$tpm2b_demo_sentence = ' This is editable demo content for the Trips Point Morocco theme. Replace timings, accommodation, meals, pickup rules and policies with your real operational details before accepting customers.';
foreach ( get_posts( array( 'post_type' => 'mde_tour', 'post_status' => 'any', 'posts_per_page' => -1, 'suppress_filters' => true, 'lang' => '' ) ) as $tour ) {
	if ( false !== stripos( $tour->post_excerpt, 'editable demo Morocco experience' ) ) {
		tpm2b_post_field( '5 Tours', $tour, 'post_excerpt', 'View the itinerary, departure dates and inclusions for ' . $tour->post_title . '.', 'demo excerpt replaced' );
	}
	$tour = get_post( $tour->ID );
	if ( false !== strpos( $tour->post_content, $tpm2b_demo_sentence ) ) {
		tpm2b_post_field( '5 Tours', $tour, 'post_content', str_replace( $tpm2b_demo_sentence, '', $tour->post_content ), "demo sentence removed from the description" );
	}
	if ( 'zagora-2-day-desert-tour' === $tour->post_name && '3-Day Zagora Desert Tour' === trim( $tour->post_title ) && preg_match( '/^2 days/i', (string) get_post_meta( $tour->ID, '_mde_duration', true ) ) ) {
		tpm2b_post_field( '5 Tours', $tour, 'post_title', '2-Day Zagora Desert Tour', "title '3-Day' → '2-Day Zagora Desert Tour' (duration is 2 days)" );
	}
}

/* ======================================================================
   6. Tour types and categories
   ====================================================================== */
$tpm2b_desert = get_term_by( 'slug', 'desert-tours', 'mde_tour_type' );
if ( $tpm2b_desert ) {
	if ( preg_match( '/^desert[- ]tours$/i', $tpm2b_desert->name ) && 'Desert tours' !== $tpm2b_desert->name ) {
		tpm2b_term_field( '6 Tour types', $tpm2b_desert, 'name', 'Desert tours', "name '{$tpm2b_desert->name}' → 'Desert tours'" );
	}
	foreach ( array( 'private-desert-tours-en', 'shared-desert-tours-en' ) as $slug ) {
		$child = get_term_by( 'slug', $slug, 'mde_tour_type' );
		if ( $child && ! $child->parent ) {
			tpm2b_term_field( '6 Tour types', $child, 'parent', (int) $tpm2b_desert->term_id, 'parent → Desert tours (so the Desert tours filter includes it)' );
		}
	}
}
$tpm2b_intros = array(
	'desert-tours'            => 'Follow the road over the High Atlas to the dunes of Merzouga. Compare private and shared journeys, overnight stops and return routes.',
	'private-desert-tours-en' => 'Travel to the Sahara with your own group. Choose your starting city, compare desert camps and plan the stops along the way.',
	'shared-desert-tours-en'  => 'Join other travellers on the road to the Sahara. Check the pickup point, group size and overnight camp for each departure.',
	'day-trips-en'            => 'Leave Marrakech in the morning and return the same day. Head for the Atlantic coast, the High Atlas or the ksar of Aït Ben Haddou.',
);
$tpm2b_needs_intro = static function ( $text ) {
	$text = trim( wp_strip_all_tags( (string) $text ) );
	return '' === $text || 0 === strpos( $text, 'Filter by destination' );
};
foreach ( $tpm2b_intros as $slug => $intro ) {
	$term = get_term_by( 'slug', $slug, 'mde_tour_type' );
	if ( $term && $tpm2b_needs_intro( $term->description ) ) {
		tpm2b_term_field( '6 Tour types', $term, 'description', $intro, 'catalogue intro saved as the description' );
	}
}
if ( $tpm2b_needs_intro( get_theme_mod( 'mde_tour_archive_intro', '' ) ) ) {
	tpm2b_mod( '6 Tour types', 'mde_tour_archive_intro', 'Explore Morocco from the Atlantic coast to the Sahara. Compare day trips, mountain walks and overnight desert routes from Marrakech and Fes.', 'All tours page intro saved in the Customizer' );
}
$tpm2b_uncat = get_term_by( 'slug', 'uncategorized', 'category' );
if ( $tpm2b_uncat && 'uncategorized' === strtolower( $tpm2b_uncat->name ) ) {
	tpm2b_term_field( '6 Tour types', $tpm2b_uncat, 'name', 'Travel planning', "category 'Uncategorized' → 'Travel planning' (address unchanged)" );
}

/* ======================================================================
   7. Menus and footer links
   ====================================================================== */
function tpm2b_link( $label, $url ) {
	$key  = strtolower( trim( $label ) );
	$main = array( 'desert tours' => 'tours/?type=desert-tours', 'day trips' => 'tours/?type=day-trips-en', 'trekking' => 'tours/atlas-mountains-imlil-day-experience/' );
	$foot = array(
		'all desert tours' => 'tours/?type=desert-tours', 'private sahara tours' => 'tours/?type=private-desert-tours-en',
		'shared group desert tours' => 'tours/?type=shared-desert-tours-en', 'all day trips' => 'tours/?type=day-trips-en',
		'atlas mountains' => 'tours/atlas-mountains-imlil-day-experience/', 'essaouira' => 'tours/essaouira-atlantic-coast-day-trip/',
	);
	if ( isset( $main[ $key ] ) && in_array( untrailingslashit( $url ), array( 'tours', '/tours', home_url( '/tours' ) ), true ) ) {
		return '/' . $main[ $key ];
	}
	if ( isset( $foot[ $key ] ) && ( '' === $url || preg_match( '~(?:^|/)tours/?$~', $url ) ) ) {
		return '/' . $foot[ $key ];
	}
	return $url;
}
/**
 * A ?type= filter naming a tour type that does not exist shows an empty list. When only the
 * "-en" variant exists (the slugs the site actually uses), point the link there.
 */
function tpm2b_fix_type( $url, $where ) {
	if ( ! preg_match( '~[?&]type=([a-z0-9-]+)~', $url, $m ) || get_term_by( 'slug', $m[1], 'mde_tour_type' ) ) {
		return $url;
	}
	if ( get_term_by( 'slug', $m[1] . '-en', 'mde_tour_type' ) ) {
		return str_replace( 'type=' . $m[1], 'type=' . $m[1] . '-en', $url );
	}
	tpm2b_note( '7 Links', "$where links to tour type '{$m[1]}', which does not exist (the list is empty) — choose an existing type in Appearance → Menus" );
	return $url;
}
foreach ( get_posts( array( 'post_type' => 'nav_menu_item', 'post_status' => 'any', 'posts_per_page' => -1, 'suppress_filters' => true, 'lang' => '' ) ) as $item ) {
	$type = get_post_meta( $item->ID, '_menu_item_type', true );
	// The plugin rewrote every link to /tours/, including items added as the Tours archive.
	$archive = 'post_type_archive' === $type && 'mde_tour' === get_post_meta( $item->ID, '_menu_item_object', true );
	if ( 'custom' !== $type && ! $archive ) {
		continue;
	}
	$url = $archive ? '/tours/' : (string) get_post_meta( $item->ID, '_menu_item_url', true );
	if ( $archive ) {
		$new = tpm2b_fix_type( tpm2b_link( $item->post_title, $url ), "Menu link '{$item->post_title}'" );
		if ( $new !== $url ) {
			tpm2b_meta( '7 Links', $item->ID, '_menu_item_type', 'custom', "menu item '{$item->post_title}' (Tours archive) → custom link $new" );
			tpm2b_meta( '7 Links', $item->ID, '_menu_item_object', 'custom', 'object → custom' );
			tpm2b_meta( '7 Links', $item->ID, '_menu_item_object_id', (string) $item->ID, 'object id → itself (custom link)' );
			tpm2b_meta( '7 Links', $item->ID, '_menu_item_url', home_url( $new ), "url → $new" );
		}
		continue;
	}
	$new = tpm2b_fix_type( tpm2b_link( $item->post_title, $url ), "Menu link '{$item->post_title}'" );
	if ( $new !== $url ) {
		tpm2b_meta( '7 Links', $item->ID, '_menu_item_url', 0 === strpos( $new, '/' ) ? home_url( $new ) : $new, "menu link '{$item->post_title}' → $new" );
	}
}
foreach ( array(
	'mde_menu_fallback'      => tpm9_menu_fallback_default(),
	'mde_footer_tours_links' => "All Desert Tours|\nPrivate Sahara Tours|\nShared Group Desert Tours|",
	'mde_footer_trips_links' => "All Day Trips|\nAtlas Mountains|\nEssaouira|",
) as $mod => $default ) {
	$value = get_theme_mod( $mod, $default );
	if ( ! is_string( $value ) || '' === $value ) {
		continue;
	}
	$lines = explode( "\n", $value );
	foreach ( $lines as &$line ) {
		$parts = explode( '|', $line, 2 );
		if ( isset( $parts[1] ) || 'mde_menu_fallback' !== $mod ) {
			$line = $parts[0] . '|' . tpm2b_fix_type( tpm2b_link( $parts[0], trim( $parts[1] ?? '' ) ), "$mod line '" . trim( $parts[0], ' -' ) . "'" );
		}
	}
	unset( $line );
	$fixed = implode( "\n", $lines );
	if ( $fixed !== $value ) {
		tpm2b_mod( '7 Links', $mod, $fixed, "$mod: links that pointed at /tours/ now carry their filter" );
	}
}

/* ======================================================================
   9. About, Contact, Plan your trip
   ====================================================================== */
$tpm2b_pages = array(
	'about'          => "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">Trips Point Morocco</h2>\n<!-- /wp:heading -->\n\n<!-- wp:paragraph -->\n<p>We are a Morocco-based team planning day trips, mountain walks and desert journeys from Marrakech and Fes. We help you compare routes, choose between private and shared travel and work out how much time to spend on the road.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">Choosing a route</h2>\n<!-- /wp:heading -->\n\n<!-- wp:paragraph -->\n<p>For a day away from Marrakech, explore the Atlantic coast at Essaouira or head into the High Atlas. For a night in the desert, compare Zagora with the longer journey to the dunes of Merzouga.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:paragraph -->\n<p><a href=\"/tours/\">Compare tours</a> · <a href=\"/plan-your-trip/\">Plan a custom trip</a> · <a href=\"/contact/\">Contact our team</a></p>\n<!-- /wp:paragraph -->",
	'contact'        => "<!-- wp:shortcode -->\n[tpm_enquiry]\n<!-- /wp:shortcode -->",
	'plan-your-trip' => "<!-- wp:shortcode -->\n[tpm_enquiry type=\"plan\"]\n<!-- /wp:shortcode -->",
);
foreach ( $tpm2b_pages as $slug => $content ) {
	$page = get_page_by_path( $slug );
	if ( ! $page ) {
		continue;
	}
	$text = trim( wp_strip_all_tags( $page->post_content ) );
	if ( '' === $text || 'Use this page to publish your current contact details and enquiry form.' === $text ) {
		tpm2b_post_field( '9 Pages', $page, 'post_content', $content, 'content the plugin showed' . ( 'about' === $slug ? '' : ' (WhatsApp enquiry form)' ) );
	}
}

/* ======================================================================
   10. Article photos
   ====================================================================== */
$tpm2b_article_source = static function ( $slug ) {
	if ( preg_match( '/essaouira/', $slug ) ) return 'essaouira-atlantic-coast-day-trip';
	if ( preg_match( '/haddou|marrakech-travel|excursions|excursiones/', $slug ) ) return 'ait-ben-haddou-ouarzazate-day-trip';
	if ( preg_match( '/merzouga|desert|sahara|zagora|marruecos/', $slug ) ) return 'private-3-day-marrakech-to-merzouga-desert-tour';
	return 'atlas-mountains-imlil-day-experience';
};
foreach ( get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => -1, 'suppress_filters' => true, 'lang' => '' ) ) as $post ) {
	$source = $tpm2b_published_tour( $tpm2b_article_source( $post->post_name ) );
	$photo  = $source ? (int) get_post_meta( $source->ID, '_thumbnail_id', true ) : 0;
	if ( ! tpm2b_valid_image( $photo ) ) {
		continue;
	}
	$thumb = (int) get_post_meta( $post->ID, '_thumbnail_id', true );
	if ( ! tpm2b_valid_image( $thumb ) || tpm2b_is_demo_photo( wp_get_attachment_url( $thumb ) ) ) {
		tpm2b_meta( '10 Article photos', $post->ID, '_thumbnail_id', $photo, "featured photo from {$source->post_name}" );
	}
	$src = wp_get_attachment_image_url( $photo, 'large' );
	if ( $src ) {
		$content = preg_replace_callback( '~<img\b[^>]*>~i', static function ( $m ) use ( $src ) {
			if ( ! preg_match( '~\bsrc="([^"]*)"~', $m[0], $s ) || ! tpm2b_is_demo_photo( $s[1] ) ) {
				return $m[0];
			}
			$tag = preg_replace( '~\s(?:srcset|sizes)="[^"]*"~', '', $m[0] );
			return str_replace( $s[0], 'src="' . esc_url( $src ) . '"', $tag );
		}, $post->post_content );
		if ( $content !== $post->post_content ) {
			tpm2b_post_field( '10 Article photos', $post, 'post_content', $content, "demo photos in the text → {$source->post_name} photo" );
		}
	}
}

/* ======================================================================
   11. Demo reviews
   ====================================================================== */
foreach ( get_posts( array( 'post_type' => 'mde_tour', 'post_status' => 'any', 'posts_per_page' => -1, 'suppress_filters' => true, 'lang' => '', 'meta_key' => '_tpm9_demo_reviews' ) ) as $tour ) {
	tpm2b_meta( '11 Demo reviews', $tour->ID, '_tpm9_demo_reviews', null, "demo reviews deleted (never shown; the plugin hid them)" );
}

/* ======================================================================
   12. SEO text (replaces the TPM Archive Metadata plugin)
   ====================================================================== */
$tpm2b_guide = get_page_by_path( 'travel-guide' );
if ( $tpm2b_guide ) {
	if ( '' === trim( (string) get_post_meta( $tpm2b_guide->ID, 'rank_math_title', true ) ) ) {
		tpm2b_meta( '12 SEO', $tpm2b_guide->ID, 'rank_math_title', 'Morocco travel guide – Trips Point Morocco', 'Rank Math title of the travel guide page' );
	}
	if ( '' === trim( (string) get_post_meta( $tpm2b_guide->ID, 'rank_math_description', true ) ) ) {
		tpm2b_meta( '12 SEO', $tpm2b_guide->ID, 'rank_math_description', 'Plan your Morocco trip with our Marrakech team’s guides to Sahara routes, the Atlas Mountains, coastal day trips, and when to travel.', 'Rank Math description of the travel guide page' );
	}
} else {
	tpm2b_note( '12 SEO', 'Travel guide page (created above): Rank Math title and description' );
}
$tpm2b_titles = get_option( 'rank-math-options-titles', TPM2B_ABSENT );
if ( is_array( $tpm2b_titles ) ) {
	$current = trim( (string) ( $tpm2b_titles['pt_mde_tour_archive_description'] ?? '' ) );
	if ( in_array( $current, array( '', 'Tours Archive - TRIPS POINT MOROCCO' ), true ) ) {
		$tpm2b_titles['pt_mde_tour_archive_description'] = 'Compare private and shared Sahara desert tours, Atlas Mountains day trips, and coastal excursions from Marrakech and Fes. Explore routes and prices.';
		tpm2b_option( '12 SEO', 'rank-math-options-titles', $tpm2b_titles, 'Rank Math → Titles & Meta → Tours archive description' );
	}
} else {
	tpm2b_note( '12 SEO', 'Rank Math settings not found: set the Tours archive description in Rank Math → Titles & Meta by hand' );
}

/* ======================================================================
   Redirects, report
   ====================================================================== */
ksort( $GLOBALS['tpm2b']['report'], SORT_NATURAL );
foreach ( $GLOBALS['tpm2b']['report'] as $section => $lines ) {
	TPM9_Migration_IO::log( '' );
	TPM9_Migration_IO::log( "== $section" );
	foreach ( $lines as $line ) {
		TPM9_Migration_IO::log( '  - ' . $line );
	}
}
TPM9_Migration_IO::log( '' );

$tpm2b_changes = $GLOBALS['tpm2b']['count'];
if ( ! $tpm2b_changes ) {
	TPM9_Migration_IO::success( 'Nothing to change.' );
	return;
}
if ( ! $tpm2b_apply ) {
	TPM9_Migration_IO::log( sprintf( 'Dry run: %d changes listed above, nothing saved. Run again with "apply".', $tpm2b_changes ) );
	return;
}
do_action( 'litespeed_purge_all' );
TPM9_Migration_IO::success( sprintf( '%d changes saved (log: option tpm_stage2b_log; undo with "rollback").', $tpm2b_changes ) );
TPM9_Migration_IO::log( 'Next: deactivate TPM Catalog Display, TPM Archive Metadata and TPM92 Mobile Tour Tabs, empty Customizer → Additional CSS, then check /tours/, /travel-guide/, /contact/ and a tour page.' );
