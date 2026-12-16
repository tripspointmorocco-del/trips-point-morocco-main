<?php
/**
 * Blog listing: the Travel Guide page's own content, shown above the posts.
 *
 * @package TripsPoint
 *
 * @var array $args { query: WP_Query, custom_query: bool, page?: WP_Post }
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$tpm9_q      = isset( $args['query'] ) && $args['query'] instanceof WP_Query ? $args['query'] : $GLOBALS['wp_query'];
$tpm9_custom = ! empty( $args['custom_query'] );
$tpm9_paged  = max( 1, (int) $tpm9_q->get( 'paged' ), (int) $tpm9_q->get( 'page' ) );
?>

<?php if ( $tpm9_custom && 1 === $tpm9_paged && is_page() && '' !== trim( (string) get_post_field( 'post_content', get_queried_object_id() ) ) ) : ?>
    <div class="tp-section tp-section--tight"><div class="tp-container tp-container--narrow tp-prose"><?php echo apply_filters( 'the_content', get_post_field( 'post_content', get_queried_object_id() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div></div>
<?php endif; ?>
