<?php
/**
 * Title: Travel guide callouts
 * Slug: trips-point-morocco-sahara/travel-guide-callouts
 * Categories: text, tpm-sections
 * Post Types: post
 *
 * @package TripsPoint
 */

$tpm9_callouts = array(
    array( __( 'Quick Answer', 'mde' ), __( 'Summarize the answer in a sentence or two.', 'mde' ) ),
    array( __( 'Insider tip', 'mde' ), __( 'Share a practical detail that helps readers plan.', 'mde' ) ),
    array( __( 'Important note', 'mde' ), __( 'Explain any condition readers should check before booking.', 'mde' ) ),
);
foreach ( $tpm9_callouts as list( $tpm9_label, $tpm9_text ) ) :
    ?>
<!-- wp:group {"className":"is-style-article-callout"} -->
<div class="wp-block-group is-style-article-callout">
    <!-- wp:paragraph -->
    <p><strong><?php echo esc_html( $tpm9_label ); ?></strong></p>
    <!-- /wp:paragraph -->
    <!-- wp:paragraph -->
    <p><?php echo esc_html( $tpm9_text ); ?></p>
    <!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<?php endforeach; ?>
