<?php
/**
 * Trips Point → Redirects: the owner's own "old address → new address" list.
 * Stored in the `tpm9_redirects` option that inc/redirects.php reads.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Read the textarea: one "old new" pair per line.
 *
 * @param string $text Raw text.
 * @return array{0:array<string,string>, 1:string[]} Redirect map and the lines that could not be used.
 */
function tpm9_parse_redirects( $text ) {
    $hosts = tpm9_language_redirect_hosts( array( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) );
    $map   = array();
    $bad   = array();
    foreach ( preg_split( '/\R/', (string) $text ) as $line ) {
        $line = trim( $line );
        if ( '' === $line ) {
            continue;
        }
        $parts = preg_split( '/\s+/', $line );
        $from  = 2 === count( $parts ) ? trim( strtolower( rawurldecode( (string) wp_parse_url( $parts[0], PHP_URL_PATH ) ) ), '/' ) : '';
        $to    = 2 === count( $parts ) ? $parts[1] : '';
        $local = 0 === strpos( $to, '/' ) && 0 !== strpos( $to, '//' );
        $own   = preg_match( '~^https?://~i', $to ) && in_array( wp_parse_url( $to, PHP_URL_HOST ), $hosts, true );
        // The home page can never be a retired address, and a page must not redirect to itself.
        if ( '' === $from || ( ! $local && ! $own ) || ( $local && trim( strtolower( $to ), '/' ) === $from ) ) {
            $bad[] = $line;
            continue;
        }
        $map[ '/' . $from . '/' ] = $to;
    }
    return array( $map, $bad );
}

function tpm9_redirects_menu() {
    add_submenu_page( TPM9_DASHBOARD_SLUG, __( 'Redirects', 'mde' ), __( 'Redirects', 'mde' ), 'manage_options', 'tpm9-redirects', 'tpm9_redirects_screen' );
}
add_action( 'admin_menu', 'tpm9_redirects_menu', 20 );

function tpm9_redirects_screen() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    $text   = '';
    $notice = '';
    $bad    = array();
    if ( isset( $_POST['tpm9_redirects'] ) && is_string( $_POST['tpm9_redirects'] ) ) {
        check_admin_referer( 'tpm9_redirects' );
        // Not sanitize_textarea_field(): it drops %xx. Each line is validated, and escaped on output.
        $raw = (string) wp_unslash( $_POST['tpm9_redirects'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        list( $map, $bad ) = tpm9_parse_redirects( $raw );
        if ( $bad ) {
            $text = $raw;
        } else {
            update_option( 'tpm9_redirects', array_map( 'esc_url_raw', $map ), false );
            $notice = __( 'Redirects saved.', 'mde' );
        }
    }
    if ( ! $bad ) {
        $lines = array();
        foreach ( (array) get_option( 'tpm9_redirects', array() ) as $from => $to ) {
            $lines[] = str_replace( ' ', '%20', $from ) . ' ' . $to; // A space would read as the separator.
        }
        $text = implode( "\n", $lines );
    }
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'Redirects', 'mde' ); ?></h1>
        <?php if ( $notice ) : ?>
            <div class="notice notice-success"><p><?php echo esc_html( $notice ); ?></p></div>
        <?php endif; ?>
        <?php if ( $bad ) : ?>
            <div class="notice notice-error"><p><?php esc_html_e( 'Nothing was saved. Check these lines:', 'mde' ); ?> <code><?php echo esc_html( implode( ' | ', $bad ) ); ?></code></p></div>
        <?php endif; ?>
        <p><label for="tpm9-redirects"><?php esc_html_e( 'One per line: the old address, a space, then the new address on this site. Example: /old-tour/ /tours/new-tour/. A redirect works only when no page exists at the old address.', 'mde' ); ?></label></p>
        <form method="post">
            <?php wp_nonce_field( 'tpm9_redirects' ); ?>
            <textarea id="tpm9-redirects" name="tpm9_redirects" rows="18" class="large-text code"><?php echo esc_textarea( $text ); ?></textarea>
            <?php submit_button( __( 'Save redirects', 'mde' ) ); ?>
        </form>
    </div>
    <?php
}
