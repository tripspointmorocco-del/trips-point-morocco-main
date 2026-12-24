<?php
/**
 * Site footer and floating actions.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
if ( is_front_page() ) {
    get_template_part( 'template-parts/footer/featured-in' );
}
$tpm9_footer_layout = function_exists( 'tpm9_render_layout' ) ? tpm9_render_layout( 'footer' ) : '';
if ( '' !== $tpm9_footer_layout ) {
    echo $tpm9_footer_layout; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered blocks.
} else {
    get_template_part( 'template-parts/footer/site-footer' );
}
get_template_part( 'template-parts/footer/floating-actions' );
if ( function_exists( 'tpm9_render_popup' ) ) {
    tpm9_render_popup();
}
wp_footer();
?>
</body>
</html>
