<?php
/**
 * Website management dashboard.
 *
 * @package TripsPoint
 */

defined( 'ABSPATH' ) || exit;

const TPM9_DASHBOARD_SLUG = 'tpm9-dashboard';

add_action( 'admin_menu', static function () {
    add_menu_page(
        __( 'Trips Point', 'trips-point-morocco-native' ),
        __( 'Trips Point', 'trips-point-morocco-native' ),
        'edit_posts',
        TPM9_DASHBOARD_SLUG,
        'tpm9_dashboard_screen',
        'dashicons-palmtree',
        3
    );
} );

function tpm9_customizer_url( $section = '' ) {
    $args = $section ? array( 'autofocus[section]' => $section ) : array( 'autofocus[panel]' => 'mde_panel' );
    return add_query_arg( $args, admin_url( 'customize.php' ) );
}

function tpm9_dashboard_screen( $forced_tab = '' ) {
    if ( ! current_user_can( 'edit_posts' ) ) {
        return;
    }
    $tabs = tpm9_dashboard_tabs();
    $requested = sanitize_key( tpm_native_request_value( $_GET, 'tab' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- navigation only.
    $tab = $forced_tab ?: $requested;
    $tab = isset( $tabs[ $tab ] ) ? $tab : array_key_first( $tabs );
    ?>
    <div class="wrap tpd">
        <h1><?php esc_html_e( 'Trips Point', 'trips-point-morocco-native' ); ?></h1>
        <nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Trips Point sections', 'trips-point-morocco-native' ); ?>">
            <?php foreach ( $tabs as $key => $label ) : ?>
                <a class="nav-tab<?php echo $tab === $key ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( tpm9_dashboard_url( $key ) ); ?>" <?php if ( $tab === $key ) { echo 'aria-current="page"'; } ?>><?php echo esc_html( $label ); ?></a>
            <?php endforeach; ?>
        </nav>
        <?php
        switch ( $tab ) {
            case 'website':
                tpm9_dashboard_website();
                break;
            case 'settings':
                tpm9_dashboard_settings();
                break;
            case 'setup':
                tpm_native_setup_screen();
                break;
            default:
                tpm9_dashboard_content();
                break;
        }
        ?>
    </div>
    <?php
}

add_action( 'admin_enqueue_scripts', static function ( $hook ) {
    if ( in_array( $hook, array( 'toplevel_page_' . TPM9_DASHBOARD_SLUG, 'appearance_page_tpm9-site-content' ), true ) ) {
        tpm9_enqueue_style( 'tpm9-admin', 'assets/dist/admin.min.css' );
    }
} );
