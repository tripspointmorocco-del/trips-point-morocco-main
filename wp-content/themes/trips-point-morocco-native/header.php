<?php
/**
 * Document head and site header.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="tp-skip-link" href="#primary"><?php echo esc_html( get_theme_mod( 'mde_ui_skip_content', __( 'Skip to content', 'trips-point-morocco-native' ) ) ); ?></a>
<?php
if ( ! dynamic_sidebar( 'tp-visual-header' ) ) {
get_template_part( 'template-parts/header/site-header' );
get_template_part( 'template-parts/header/drawer' );
}
