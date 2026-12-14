<?php
/**
 * Site footer and floating actions.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
if ( ! tpm9_render_region_override( 'footer' ) ) {
    get_template_part( 'template-parts/footer/site-footer' );
}
get_template_part( 'template-parts/footer/floating-actions' );
wp_footer();
?>
</body>
</html>
