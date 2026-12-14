<?php
/** Classic theme bootstrap. */
defined( 'ABSPATH' ) || exit;

define( 'TPM9_THEME_DIR', __DIR__ );
define( 'TPM9_THEME_URI', get_template_directory_uri() );
define( 'TPM9_THEME_VERSION', wp_get_theme()->get( 'Version' ) );

foreach ( array( 'helpers', 'icons', 'multilingual', 'components', 'setup', 'assets', 'reviews', 'tours', 'template-filters', 'seo', 'ajax', 'customizer', 'tour-explorer', 'classic-content' ) as $tpm_module ) {
    require_once __DIR__ . '/inc/' . $tpm_module . '.php';
}
unset( $tpm_module );

if ( is_admin() ) {
    require_once __DIR__ . '/inc/classic-admin.php';
}
