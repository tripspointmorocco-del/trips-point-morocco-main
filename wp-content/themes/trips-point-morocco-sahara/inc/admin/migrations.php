<?php
/**
 * Tools → Trips Point updates: run the data migrations in tools/migrations/ from wp-admin,
 * for sites without SSH/WP-CLI. Same scripts, same dry run / apply / rollback, same logs.
 *
 * Administrators only (manage_options), every action is a nonce-checked POST, and Apply and
 * Rollback ask for confirmation first. The output of the last run is shown on the page.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The migrations, in the order they must be applied.
 *
 * @return array<string, array{file:string,title:string,text:string}>
 */
function tpm9_migrations() {
    return array(
        'stage2'  => array(
            'file'  => 'stage2-truthful-tours.php',
            'title' => __( '1. Truthful tour data', 'mde' ),
            'text'  => __( 'Removes the invented "was" prices and sales badges from tours. Every value it changes is backed up on the tour.', 'mde' ),
        ),
        'stage2b' => array(
            'file'  => 'stage2b-catalog-data.php',
            'title' => __( '2. Catalogue clean-up (plugin hand-over)', 'mde' ),
            'text'  => __( 'Moves what the TPM Catalog Display and Archive Metadata plugins changed on the fly into the real data: duplicate tours and articles, French/Spanish leftovers, travel guide addresses, tour types, menu links, contact pages. Old addresses are redirected.', 'mde' ),
        ),
        'stage6'  => array(
            'file'  => 'stage6-homepage.php',
            'title' => __( '3. Homepage photo', 'mde' ),
            'text'  => __( 'Puts the Sahara camel-caravan photo under the "Sahara is calling" headline in place of the waterfall.', 'mde' ),
        ),
        'pages' => array(
            'file'  => 'pages-about-terms-checkout.php',
            'log'   => 'tpm_pages_log',
            'title' => __( '7. About, Terms and Conditions and Checkout pages', 'mde' ),
            'text'  => __( 'Writes finished content into these three pages in the theme\'s own styles: the About text kept as written plus how booking works, the Terms (online deposit, balance in cash, free cancellation up to 48 hours before departure) and a step-by-step Checkout page. Each page\'s old content is saved first. Dry run changes nothing; rollback restores the old content. Have the Terms read by someone who knows Moroccan law.', 'mde' ),
        ),
        'contact_page' => array(
            'file'  => 'page-contact.php',
            'log'   => 'tpm_contact_page_log',
            'title' => __( '8. Contact page layout', 'mde' ),
            'text'  => __( 'Rebuilds the Contact page with three help cards (call, message, plan your trip) and a row with a short text and the enquiry form in a card, in the theme\'s own colours. The form now asks for name, email (optional) and phone (optional) and still opens WhatsApp with the draft. The old content is saved first; dry run changes nothing; rollback restores it.', 'mde' ),
        ),
        'about_page' => array(
            'file'  => 'page-about.php',
            'log'   => 'tpm_about_page_log',
            'title' => __( '9. About page layout', 'mde' ),
            'text'  => __( 'Rebuilds the About page with a photo and intro, two columns (what we organise, how we plan), a six-point grid and a closing photo row, in the theme\'s own colours. Uses only facts the site already states and two photos from the media library (hero-desert.jpg and desert-tour-5.jpeg; a missing one is left out). Run it after item 7 if you use both: it replaces the About text from item 7. The old content is saved first; dry run changes nothing; rollback restores it.', 'mde' ),
        ),
        'privacy_page' => array(
            'file'  => 'page-privacy.php',
            'log'   => 'tpm_privacy_page_log',
            'title' => __( '10. Privacy Policy page', 'mde' ),
            'text'  => __( 'Creates a published Privacy Policy page at /privacy-policy/ and sets it as WordPress\'s Privacy page. It says only what the site does: enquiries open a WhatsApp draft, booking requests are stored, deposits go through the payment provider, no advertising or analytics cookies. Dry run changes nothing; rollback removes the page it created. Have it read by someone who knows Moroccan data protection law.', 'mde' ),
        ),
        'home_gallery' => array(
            'file'  => 'home-remove-gallery.php',
            'log'   => 'tpm_home_gallery_log',
            'title' => __( '11. Remove the homepage gallery', 'mde' ),
            'text'  => __( 'The gallery section was deleted from the theme. This removes its saved copy from the homepage (and its translations) if the homepage was converted to blocks. Dry run changes nothing; rollback restores the old content.', 'mde' ),
        ),
        'refund_page' => array(
            'file'  => 'page-refund.php',
            'log'   => 'tpm_refund_page_log',
            'title' => __( '12. Refund Policy page', 'mde' ),
            'text'  => __( 'Creates a published Refund Policy page at /refund-policy/ that restates the cancellation rules already in the Terms (free up to 48 hours before departure, deposit kept after that, full refund when we change or cancel the tour). It states no refund timing. Dry run changes nothing; rollback removes the page it created. Run after item 7.', 'mde' ),
        ),
        'language_folders' => array(
            'file'  => 'language-folders.php',
            'log'   => 'tpm_language_folders_log',
            'title' => __( '13. Language folders instead of subdomains', 'mde' ),
            'text'  => __( 'Sets Polylang to use folders (/fr/, /es/) instead of subdomains (fr., es.), with English staying at the root. The old subdomains then redirect to the folders. No language is deleted. Dry run changes nothing; rollback restores the previous setting. Clear the cache and open /fr/ and /es/ afterwards.', 'mde' ),
        ),
        'tour_p3m' => array(
            'file'  => 'tour-private-3-day-merzouga.php',
            'log'   => 'tpm_tour_p3m_log',
            'title' => __( '4. Tour text: Private 3-Day Marrakech to Merzouga', 'mde' ),
            'text'  => __( 'Replaces the sample text on this tour (itinerary, highlights, included, FAQ, group size) with the real three-day route. Price, photos and cancellation terms are not touched. Dry run lists every field it would change.', 'mde' ),
        ),
        'tour_atlas_tl' => array(
            'file'  => 'tour-atlas-timeline.php',
            'log'   => 'tpm_tour_atlas_tl_log',
            'title' => __( '5. Itinerary timeline: Atlas Mountains day trip', 'mde' ),
            'text'  => __( 'Adds a trip timeline to this tour using only what its text says (departure, viewpoints, village visit, optional walk, lunch, return). No times or place names are invented. Dry run writes nothing; rollback removes it.', 'mde' ),
        ),
        'tour_timelines' => array(
            'file'  => 'tour-timelines-from-maps.php',
            'log'   => 'tpm_tour_timelines_log',
            'title' => __( '6. Itinerary timeline: every tour with a route map', 'mde' ),
            'text'  => __( 'Builds the trip timeline of each tour from its own illustrated route map (start, drives, stops, return). Nothing is invented; tours that already have a timeline are skipped (run item 5 first to keep the Atlas one). Dry run lists each tour and its steps; rollback removes the timelines written here.', 'mde' ),
        ),
    );
}

/**
 * Whether a migration has been applied (its rollback data exists).
 *
 * @param string $key Migration key.
 * @return bool
 */
function tpm9_migration_applied( $key ) {
    if ( 'stage2' === $key ) {
        return (bool) get_posts( array(
            'post_type'        => 'any',
            'post_status'      => 'any',
            'numberposts'      => 1,
            'fields'           => 'ids',
            'meta_key'         => '_tpm_stage2_backup', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
            'suppress_filters' => true,
        ) );
    }
    $log = tpm9_migrations()[ $key ]['log'] ?? ( 'stage2b' === $key ? 'tpm_stage2b_log' : 'tpm_stage6_log' );
    return (bool) get_option( $log );
}

add_action( 'admin_menu', static function () {
    add_management_page(
        __( 'Trips Point updates', 'mde' ),
        __( 'Trips Point updates', 'mde' ),
        'manage_options',
        'tpm9-updates',
        'tpm9_migrations_page'
    );
} );

/**
 * Run one migration and return its output lines.
 *
 * @param string $key  Migration key.
 * @param string $mode dry | apply | rollback.
 * @return string[]
 */
function tpm9_run_migration( $key, $mode ) {
    $all = tpm9_migrations();
    $file = TPM9_THEME_DIR . '/tools/migrations/' . $all[ $key ]['file'];
    if ( ! is_readable( $file ) ) {
        return array( 'Error: ' . $all[ $key ]['file'] . ' is missing from the theme.' );
    }
    if ( ! defined( 'TPM9_MIGRATION_WEB' ) ) {
        define( 'TPM9_MIGRATION_WEB', true );
    }
    require_once TPM9_THEME_DIR . '/tools/migrations/io.php';
    if ( function_exists( 'set_time_limit' ) ) {
        @set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
    }
    wp_raise_memory_limit( 'admin' );

    TPM9_Migration_IO::$lines = array();
    $run = static function ( $file, $args ) {
        include $file;
    };
    try {
        $run( $file, 'dry' === $mode ? array() : array( $mode ) );
    } catch ( TPM9_Migration_Stop $stop ) {
        // The message is already in the output.
        unset( $stop );
    } catch ( Throwable $e ) {
        TPM9_Migration_IO::$lines[] = 'Error: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ')';
    }
    $lines                     = TPM9_Migration_IO::$lines;
    TPM9_Migration_IO::$lines  = null;
    return $lines;
}

add_action( 'admin_post_tpm9_migration', static function () {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You are not allowed to do this.', 'mde' ), 403 );
    }
    check_admin_referer( 'tpm9_migration' );
    $key  = sanitize_key( wp_unslash( $_POST['migration'] ?? '' ) );
    $mode = sanitize_key( wp_unslash( $_POST['mode'] ?? '' ) );
    if ( ! isset( tpm9_migrations()[ $key ] ) || ! in_array( $mode, array( 'dry', 'apply', 'rollback' ), true ) ) {
        wp_die( esc_html__( 'Unknown update.', 'mde' ), 400 );
    }
    $lines = tpm9_run_migration( $key, $mode );
    set_transient( 'tpm9_migration_out_' . get_current_user_id(), array(
        'key'   => $key,
        'mode'  => $mode,
        'time'  => current_time( 'mysql' ),
        'lines' => $lines,
    ), HOUR_IN_SECONDS );
    wp_safe_redirect( admin_url( 'tools.php?page=tpm9-updates#tpm9-output' ) );
    exit;
} );

function tpm9_migrations_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    $out   = get_transient( 'tpm9_migration_out_' . get_current_user_id() );
    $modes = array(
        'dry'      => __( 'Dry run', 'mde' ),
        'apply'    => __( 'Apply', 'mde' ),
        'rollback' => __( 'Rollback', 'mde' ),
    );
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'Trips Point updates', 'mde' ); ?></h1>
        <p><?php esc_html_e( 'Data updates that go with the new theme. Run them in order. A dry run only reports what would change. Apply writes the changes and keeps everything needed to undo them; Rollback restores exactly what was there.', 'mde' ); ?></p>
        <p><strong><?php esc_html_e( 'Before applying: make a backup (hPanel → Files → Backups).', 'mde' ); ?></strong>
        <?php esc_html_e( 'After applying all three: deactivate TPM Catalog Display, TPM Archive Metadata and TPM92 Mobile Tour Tabs, empty Appearance → Customize → Additional CSS, and purge the cache.', 'mde' ); ?></p>

        <table class="widefat striped" style="max-width:60rem">
            <tbody>
            <?php foreach ( tpm9_migrations() as $tpm9_key => $tpm9_migration ) : ?>
                <?php $tpm9_applied = tpm9_migration_applied( $tpm9_key ); ?>
                <tr>
                    <td style="width:55%">
                        <strong><?php echo esc_html( $tpm9_migration['title'] ); ?></strong>
                        — <?php echo $tpm9_applied ? '<span style="color:#00701a">' . esc_html__( 'applied', 'mde' ) . '</span>' : esc_html__( 'not applied', 'mde' ); ?>
                        <p class="description"><?php echo esc_html( $tpm9_migration['text'] ); ?></p>
                    </td>
                    <td>
                        <?php foreach ( $modes as $tpm9_mode => $tpm9_label ) : ?>
                            <?php
                            if ( 'rollback' === $tpm9_mode && ! $tpm9_applied ) {
                                continue;
                            }
                            $tpm9_confirm = 'apply' === $tpm9_mode
                                ? __( 'Apply this update to the live site? You can undo it with Rollback.', 'mde' )
                                : ( 'rollback' === $tpm9_mode ? __( 'Undo this update and restore the previous data?', 'mde' ) : '' );
                            ?>
                            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin:0 .25rem .25rem 0"<?php echo $tpm9_confirm ? ' onsubmit="return confirm(' . esc_attr( wp_json_encode( $tpm9_confirm ) ) . ');"' : ''; ?>>
                                <?php wp_nonce_field( 'tpm9_migration' ); ?>
                                <input type="hidden" name="action" value="tpm9_migration">
                                <input type="hidden" name="migration" value="<?php echo esc_attr( $tpm9_key ); ?>">
                                <input type="hidden" name="mode" value="<?php echo esc_attr( $tpm9_mode ); ?>">
                                <button type="submit" class="button<?php echo 'dry' === $tpm9_mode ? ' button-primary' : ''; ?>"><?php echo esc_html( $tpm9_label ); ?></button>
                            </form>
                        <?php endforeach; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <?php
        // Booking protection (audit SEC-03): the booking form limits attempts per visitor IP. Behind a CDN
        // that IP can be the CDN's, shared by everyone; this shows what the site sees for this visit.
        $tpm9_remote  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
        $tpm9_limited = (string) apply_filters( 'tpmtours3_client_ip', $tpm9_remote );
        $tpm9_headers = array();
        foreach ( array( 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CF_CONNECTING_IP', 'HTTP_TRUE_CLIENT_IP' ) as $tpm9_header ) {
            if ( ! empty( $_SERVER[ $tpm9_header ] ) ) {
                $tpm9_headers[] = str_replace( '_', '-', substr( $tpm9_header, 5 ) ) . ': ' . sanitize_text_field( wp_unslash( $_SERVER[ $tpm9_header ] ) );
            }
        }
        ?>
        <h2><?php esc_html_e( 'Booking protection check', 'mde' ); ?></h2>
        <p><?php esc_html_e( 'The booking form limits how often one visitor can send requests, by IP address. Compare the address below with the one shown at whatismyip.com: if they differ, every visitor may share one limit. Send this box with the dry-run output.', 'mde' ); ?></p>
        <textarea readonly rows="4" style="width:100%;max-width:60rem;font-family:monospace;font-size:12px"><?php echo esc_textarea( "Booking form sees: {$tpm9_limited}\nREMOTE_ADDR: {$tpm9_remote}\n" . ( $tpm9_headers ? implode( "\n", $tpm9_headers ) : 'No forwarding headers.' ) ); ?></textarea>

        <?php if ( is_array( $out ) && isset( tpm9_migrations()[ $out['key'] ] ) ) : ?>
            <h2 id="tpm9-output">
                <?php
                /* translators: 1: update title, 2: dry run/apply/rollback, 3: date and time. */
                echo esc_html( sprintf( __( 'Output: %1$s — %2$s — %3$s', 'mde' ), tpm9_migrations()[ $out['key'] ]['title'], $modes[ $out['mode'] ] ?? $out['mode'], $out['time'] ) );
                ?>
            </h2>
            <p class="description"><?php esc_html_e( 'To send it: click in the box, select all (Ctrl+A), copy (Ctrl+C).', 'mde' ); ?></p>
            <textarea readonly rows="24" style="width:100%;max-width:60rem;font-family:monospace;font-size:12px"><?php echo esc_textarea( implode( "\n", (array) $out['lines'] ) ); ?></textarea>
        <?php endif; ?>
    </div>
    <?php
}

/**
 * One time: tours said free cancellation up to 24 hours; the terms say 48 (owner confirmed).
 * Only that exact sentence changes, so a tour with its own conditions is left alone.
 */
function tpm9_cancellation_48h() {
    if ( get_option( 'tpm9_cancellation_48h' ) || ! current_user_can( 'manage_options' ) ) {
        return;
    }
    $old = 'Free cancellation up to 24 hours before departure';
    foreach ( get_posts( array( 'post_type' => 'mde_tour', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_mde_cancellation', 'meta_value' => $old, 'suppress_filters' => true ) ) as $id ) {
        update_post_meta( $id, '_mde_cancellation', str_replace( '24', '48', $old ) );
    }
    do_action( 'litespeed_purge_all' );
    update_option( 'tpm9_cancellation_48h', 1, false );
}
add_action( 'admin_init', 'tpm9_cancellation_48h' );
