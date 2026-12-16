<?php
/**
 * Title: Travel guide section
 * Slug: trips-point-morocco-sahara/travel-guide-section
 * Categories: text, tpm-sections
 * Post Types: post
 *
 * @package TripsPoint
 */
?>
<!-- wp:group {"className":"is-style-article-section"} -->
<div class="wp-block-group is-style-article-section">
    <!-- wp:heading -->
    <h2 class="wp-block-heading"><?php esc_html_e( 'Compare your options', 'mde' ); ?></h2>
    <!-- /wp:heading -->
    <!-- wp:paragraph -->
    <p><?php esc_html_e( 'Introduce the decision and explain what readers should compare.', 'mde' ); ?></p>
    <!-- /wp:paragraph -->
    <!-- wp:table {"className":"is-style-scrollable-table"} -->
    <figure class="wp-block-table is-style-scrollable-table"><table><thead><tr><th><?php esc_html_e( 'Option', 'mde' ); ?></th><th><?php esc_html_e( 'Best for', 'mde' ); ?></th><th><?php esc_html_e( 'What to check', 'mde' ); ?></th></tr></thead><tbody><tr><td><?php esc_html_e( 'First option', 'mde' ); ?></td><td></td><td></td></tr><tr><td><?php esc_html_e( 'Second option', 'mde' ); ?></td><td></td><td></td></tr></tbody></table></figure>
    <!-- /wp:table -->
    <!-- wp:list -->
    <ul class="wp-block-list"><!-- wp:list-item -->
    <li><?php esc_html_e( 'Add a practical tip, packing item, or safety check.', 'mde' ); ?></li>
    <!-- /wp:list-item --></ul>
    <!-- /wp:list -->
    <!-- wp:buttons -->
    <div class="wp-block-buttons"><!-- wp:button -->
    <div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( tpm9_tours_archive_url() ); ?>"><?php echo esc_html( get_theme_mod( 'mde_post_sidebar_button_label', __( 'Explore tours', 'mde' ) ) ); ?></a></div>
    <!-- /wp:button --></div>
    <!-- /wp:buttons -->
</div>
<!-- /wp:group -->
