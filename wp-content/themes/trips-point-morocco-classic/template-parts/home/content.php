<?php
/**
 * Homepage section: editor content from a chosen page (Customizer → Homepage layout).
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$tpm9_page_id = is_page() && get_theme_mod( 'mde_classic_home_body', false )
    ? get_queried_object_id() : absint( get_theme_mod( 'mde_home_content_page', 0 ) );
if ( $tpm9_page_id && function_exists( 'pll_get_post' ) ) {
    $tpm9_page_id = pll_get_post( $tpm9_page_id ) ?: $tpm9_page_id;
}
$tpm9_page = $tpm9_page_id ? get_post( $tpm9_page_id ) : null;
if ( ! $tpm9_page || 'page' !== $tpm9_page->post_type || 'publish' !== $tpm9_page->post_status || post_password_required( $tpm9_page ) ) {
    return;
}
$tpm9_previous   = $GLOBALS['post'] ?? null;
$GLOBALS['post'] = $tpm9_page; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
setup_postdata( $tpm9_page );
?>
<section class="tp-section tp-section--paper">
    <div class="tp-container tp-container--narrow tp-prose"><?php the_content(); ?></div>
</section>
<?php
$GLOBALS['post'] = $tpm9_previous; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
wp_reset_postdata();
