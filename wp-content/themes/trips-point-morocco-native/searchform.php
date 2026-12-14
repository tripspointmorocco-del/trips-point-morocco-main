<?php
/**
 * Search form.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$tpm9_id = 'tp-search-' . wp_unique_id();
?>
<form role="search" method="get" class="tp-search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
    <label class="screen-reader-text" for="<?php echo esc_attr( $tpm9_id ); ?>"><?php echo esc_html( get_theme_mod( 'mde_ui_search_label', __( 'Search for:', 'trips-point-morocco-native' ) ) ); ?></label>
    <input type="search" id="<?php echo esc_attr( $tpm9_id ); ?>" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php echo esc_attr( get_theme_mod( 'mde_label_search_placeholder', __( 'Search tours and guides', 'trips-point-morocco-native' ) ) ); ?>">
    <button type="submit" class="tp-btn tp-btn--dark"><?php echo tpm9_icon( 'search', 18 ); // phpcs:ignore ?><span><?php echo esc_html( get_theme_mod( 'mde_label_search_button', __( 'Search', 'trips-point-morocco-native' ) ) ); ?></span></button>
</form>
