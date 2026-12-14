<?php
/**
 * Admin notices: missing companion plugins.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Warn administrators when a companion plugin is inactive.
 */
function tpm9_companion_plugin_notice() {
    if ( ! current_user_can( 'activate_plugins' ) ) {
        return;
    }
    $missing = array();
    foreach ( tpm9_companion_plugin_status() as $plugin ) {
        if ( empty( $plugin['active'] ) ) {
            $missing[] = $plugin['name'];
        }
    }
    if ( ! $missing ) {
        return;
    }
    echo '<div class="notice notice-warning"><p>';
    echo esc_html( sprintf(
        /* translators: %s: comma-separated plugin names. */
        __( 'Trips Point: activate the companion plugins to enable tours and online booking. Missing: %s. Until then the theme shows fallback content.', 'mde' ),
        implode( ', ', $missing )
    ) );
    echo '</p></div>';
}
add_action( 'admin_notices', 'tpm9_companion_plugin_notice' );
