<?php
/**
 * Homepage section: editor content from a chosen page (Customizer → Homepage layout).
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$tpm9_page_id = absint( get_theme_mod( 'mde_home_content_page', 0 ) ) ?: get_queried_object_id();
if ( $tpm9_page_id && function_exists( 'pll_get_post' ) ) {
    $tpm9_page_id = pll_get_post( $tpm9_page_id ) ?: $tpm9_page_id;
}
$tpm9_page = get_post( $tpm9_page_id );
if ( ! $tpm9_page || 'page' !== $tpm9_page->post_type || 'publish' !== $tpm9_page->post_status || post_password_required( $tpm9_page ) || '' === trim( $tpm9_page->post_content ) ) {
    return;
}
$GLOBALS['post'] = $tpm9_page;
setup_postdata( $tpm9_page );
?>
<section class="tp-section tp-section--paper">
    <div class="tp-container tp-container--narrow tp-prose"><?php the_content(); ?></div>
</section>
<?php wp_reset_postdata(); ?>
