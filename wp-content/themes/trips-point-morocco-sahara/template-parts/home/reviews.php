<?php
/**
 * Latest approved tour reviews (hidden when there are none).
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$tpm9_scoped = isset( $args['tour_ids'] );
$tpm9_query = array(
    'status'    => 'approve',
    'number'    => isset( $args['count'] ) ? max( 1, min( 12, absint( $args['count'] ) ) ) : tpm9_display_count( 'mde_home_review_count', 3 ),
    'post_type' => 'mde_tour',
    'meta_key'  => 'mde_rating', // phpcs:ignore WordPress.DB.SlowDBQuery
);
if ( $tpm9_scoped ) {
    $tpm9_query['post__in'] = array_filter( array_map( 'absint', $args['tour_ids'] ) );
    if ( ! $tpm9_query['post__in'] ) {
        return;
    }
    $tpm9_query['post_status'] = 'publish';
    $tpm9_query['parent'] = 0;
}
$tpm9_reviews = post_type_exists( 'mde_tour' ) ? get_comments( $tpm9_query ) : array();
if ( ! $tpm9_reviews ) {
    return;
}
$tpm9_rating = $tpm9_scoped ? null : tpm9_site_rating();
$tpm9_inner  = ! empty( $args['inner_only'] );
?>
<?php if ( ! $tpm9_inner ) : ?>
<section data-tpm9-part="reviews" class="tp-section tp-section--paper" aria-labelledby="tp-reviews-title">
    <div class="tp-container">
        <?php
        tpm9_section_head( array(
            'kicker' => $args['kicker'] ?? tpm9_mod( 'mde_reviews_kicker' ),
            'title'  => tpm9_mod( 'mde_reviews_title' ),
            'intro'  => $tpm9_scoped ? '' : tpm9_mod( 'mde_reviews_intro' ),
            'id'     => 'tp-reviews-title',
            'aside'  => $tpm9_scoped ? '' : tpm9_rating_html( (float) $tpm9_rating['average'], (int) $tpm9_rating['count'] ),
        ) );
        ?>
<?php endif; ?>
        <div class="tp-grid tp-grid--cards" data-reveal-group>
            <?php foreach ( $tpm9_reviews as $tpm9_review ) : ?>
                <?php $tpm9_stars = max( 1, min( 5, (int) get_comment_meta( $tpm9_review->comment_ID, 'mde_rating', true ) ) ); ?>
                <figure class="tp-quote">
                    <?php echo tpm9_rating_html( $tpm9_stars ); // phpcs:ignore ?>
                    <blockquote><p><?php echo esc_html( wp_trim_words( $tpm9_review->comment_content, 42 ) ); ?></p></blockquote>
                    <figcaption>
                        <span class="tp-quote__avatar" aria-hidden="true"><?php echo esc_html( mb_strtoupper( mb_substr( $tpm9_review->comment_author, 0, 1 ) ) ); ?></span>
                        <span><strong><?php echo esc_html( $tpm9_review->comment_author ); ?></strong><a href="<?php echo esc_url( get_permalink( $tpm9_review->comment_post_ID ) ); ?>"><?php echo esc_html( get_the_title( $tpm9_review->comment_post_ID ) ); ?></a></span>
                    </figcaption>
                </figure>
            <?php endforeach; ?>
        </div>
<?php if ( ! $tpm9_inner ) : ?>
    </div>
</section>
<?php endif; ?>
