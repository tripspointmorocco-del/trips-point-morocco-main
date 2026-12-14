<?php
/**
 * Site footer and floating actions.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
if ( ! dynamic_sidebar( 'tp-visual-footer' ) ) {
get_template_part( 'template-parts/footer/site-footer' );
}
get_template_part( 'template-parts/footer/floating-actions' );
wp_footer();
?>
</body>
</html>
