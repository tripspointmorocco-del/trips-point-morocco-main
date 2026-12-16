<?php
/**
 * Title: Section: call to action
 * Slug: trips-point-morocco-sahara/section-call-to-action
 * Description: A highlighted box with a title, text and a button.
 * Categories: tpm-sections
 * Post Types: page, post
 *
 * @package TripsPoint
 */
?>
<!-- wp:group {"className":"is-style-article-callout"} -->
<div class="wp-block-group is-style-article-callout">
    <!-- wp:heading {"level":3} -->
    <h3 class="wp-block-heading"><?php esc_html_e( 'Ready to plan your trip?', 'mde' ); ?></h3>
    <!-- /wp:heading -->
    <!-- wp:paragraph -->
    <p><?php esc_html_e( 'Tell us your dates and group size and we will suggest a route.', 'mde' ); ?></p>
    <!-- /wp:paragraph -->
    <!-- wp:buttons -->
    <div class="wp-block-buttons"><!-- wp:button -->
    <div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( tpm9_tours_archive_url() ); ?>"><?php esc_html_e( 'Browse tours', 'mde' ); ?></a></div>
    <!-- /wp:button --></div>
    <!-- /wp:buttons -->
</div>
<!-- /wp:group -->
