<?php
/**
 * Clearly labeled example reviews for tour demos.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) || post_password_required() ) {
    return;
}

$reviews = get_post_meta( get_the_ID(), '_tpm9_demo_reviews', true );
if ( ! is_array( $reviews ) || ! $reviews ) {
    return;
}
?>
<section class="tp-reviews" aria-label="<?php esc_attr_e( 'Sample reviews', 'mde' ); ?>">
    <ul class="tp-review-list">
        <?php foreach ( $reviews as $review ) : ?>
            <li class="tp-review">
                <article class="tp-quote">
                    <?php echo tpm9_rating_html( (int) $review['rating'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rating renderer escapes its output. ?>
                    <header class="tp-review__head">
                        <span class="tp-review__avatar" aria-hidden="true"><?php echo esc_html( mb_strtoupper( mb_substr( $review['title'], 0, 1 ) ) ); ?></span>
                        <div class="tp-review__who">
                            <strong><?php echo esc_html( $review['title'] ); ?></strong>
                            <span><?php esc_html_e( 'Sample', 'mde' ); ?></span>
                        </div>
                    </header>
                    <p class="tp-review__text"><?php echo esc_html( $review['body'] ); ?></p>
                </article>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
