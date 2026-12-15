<?php
/**
 * Reviews (tours) and comments (posts and pages).
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) || post_password_required() ) {
    return;
}

$tpm9_is_tour = 'mde_tour' === get_post_type();
$tpm9_sort    = isset( $_GET['review_sort'] ) ? sanitize_key( wp_unslash( $_GET['review_sort'] ) ) : 'recent'; // phpcs:ignore WordPress.Security.NonceVerification
if ( ! in_array( $tpm9_sort, array( 'recent', 'highest', 'lowest', 'oldest' ), true ) ) {
    $tpm9_sort = 'recent';
}
$tpm9_breakdown = $tpm9_is_tour ? tpm9_review_breakdown( get_the_ID() ) : array( 'total' => 0 );
$tpm9_total     = (int) $tpm9_breakdown['total'];
?>
<div id="comments" class="tp-reviews">
    <?php if ( ! $tpm9_is_tour && have_comments() ) : ?>
        <h2 class="tp-reviews__title">
            <?php
            $tpm9_n = (int) get_comments_number();
            /* translators: %s: number of comments. */
            echo esc_html( sprintf( _n( '%s comment', '%s comments', $tpm9_n, 'mde' ), number_format_i18n( $tpm9_n ) ) );
            ?>
        </h2>
    <?php endif; ?>

    <?php if ( $tpm9_total > 0 ) : ?>
        <div class="tp-review-summary">
            <div class="tp-review-summary__score">
                <strong><?php echo esc_html( number_format_i18n( (float) $tpm9_breakdown['average'], 1 ) ); ?></strong>
                <?php echo tpm9_rating_html( (float) $tpm9_breakdown['average'] ); // phpcs:ignore ?>
                <span>
                    <?php
                    $tpm9_label = (string) get_theme_mod( 1 === $tpm9_total ? 'mde_label_review_singular' : 'mde_label_review_plural', '' );
                    if ( '' === $tpm9_label ) {
                        /* translators: %s: number of reviews. */
                        $tpm9_label = _n( '%s review', '%s reviews', $tpm9_total, 'mde' );
                    }
                    echo esc_html( sprintf( str_replace( '%d', '%s', $tpm9_label ), number_format_i18n( $tpm9_total ) ) );
                    ?>
                </span>
            </div>
            <ul class="tp-review-summary__bars">
                <?php for ( $tpm9_star = 5; $tpm9_star >= 1; $tpm9_star-- ) : ?>
                    <?php
                    $tpm9_count = (int) $tpm9_breakdown['counts'][ $tpm9_star ];
                    $tpm9_pct   = $tpm9_total ? round( $tpm9_count / $tpm9_total * 100 ) : 0;
                    ?>
                    <li>
                        <span><?php echo esc_html( sprintf( tpm9_format_mod( 'mde_label_star', __( '%d star', 'mde' ) ), $tpm9_star ) ); ?></span>
                        <span class="tp-bar" role="img" aria-label="<?php echo esc_attr( sprintf( tpm9_format_mod( 'mde_label_reviews_breakdown', __( '%1$d of %2$d reviews', 'mde' ) ), $tpm9_count, $tpm9_total ) ); ?>"><i style="--tp-bar:<?php echo esc_attr( (string) $tpm9_pct ); ?>%"></i></span>
                        <span><?php echo esc_html( number_format_i18n( $tpm9_count ) ); ?></span>
                    </li>
                <?php endfor; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ( $tpm9_is_tour && $tpm9_total > 1 ) : ?>
        <form class="tp-review-sort" method="get" action="<?php echo esc_url( get_permalink() ); ?>#comments">
            <div class="tp-field tp-field--inline">
                <label for="tp-review-sort"><?php echo esc_html( get_theme_mod( 'mde_label_sort_reviews', __( 'Sort reviews', 'mde' ) ) ); ?></label>
                <span class="tp-select">
                    <select id="tp-review-sort" name="review_sort" data-autosubmit>
                        <option value="recent" <?php selected( $tpm9_sort, 'recent' ); ?>><?php echo esc_html( get_theme_mod( 'mde_label_review_recent', __( 'Most recent', 'mde' ) ) ); ?></option>
                        <option value="highest" <?php selected( $tpm9_sort, 'highest' ); ?>><?php echo esc_html( get_theme_mod( 'mde_label_review_highest', __( 'Highest rated', 'mde' ) ) ); ?></option>
                        <option value="lowest" <?php selected( $tpm9_sort, 'lowest' ); ?>><?php echo esc_html( get_theme_mod( 'mde_label_review_lowest', __( 'Lowest rated', 'mde' ) ) ); ?></option>
                        <option value="oldest" <?php selected( $tpm9_sort, 'oldest' ); ?>><?php echo esc_html( get_theme_mod( 'mde_label_review_oldest', __( 'Oldest first', 'mde' ) ) ); ?></option>
                    </select>
                    <?php echo tpm9_icon( 'chevron', 18 ); // phpcs:ignore ?>
                </span>
            </div>
            <noscript><button class="tp-btn tp-btn--outline tp-btn--sm" type="submit"><?php echo esc_html( get_theme_mod( 'mde_label_apply_reviews', __( 'Apply', 'mde' ) ) ); ?></button></noscript>
        </form>
    <?php endif; ?>

    <?php if ( have_comments() ) : ?>
        <ol class="tp-review-list"<?php echo $tpm9_is_tour ? ' data-review-list="4"' : ''; ?>>
            <?php wp_list_comments( array( 'style' => 'ol', 'short_ping' => true, 'avatar_size' => 0, 'callback' => 'tpm9_comment_callback' ) ); ?>
        </ol>
        <?php if ( $tpm9_is_tour ) : ?>
            <?php // Revealed by app.js when there are more than four reviews; without JavaScript every review shows. ?>
            <p class="tp-reviews__more" hidden><button type="button" class="tp-btn tp-btn--outline" data-review-more><?php echo esc_html( get_theme_mod( 'mde_label_more_reviews', __( 'Show more reviews', 'mde' ) ) ); ?></button></p>
        <?php endif; ?>
        <?php
        the_comments_pagination( array(
            'prev_text' => tpm9_icon( 'previous', 18 ) . '<span class="screen-reader-text">' . esc_html( get_theme_mod( 'mde_ui_older_reviews', __( 'Older reviews', 'mde' ) ) ) . '</span>',
            'next_text' => '<span class="screen-reader-text">' . esc_html( get_theme_mod( 'mde_ui_newer_reviews', __( 'Newer reviews', 'mde' ) ) ) . '</span>' . tpm9_icon( 'next', 18 ),
        ) );
        ?>
    <?php elseif ( $tpm9_is_tour ) : ?>
        <?php
        // Before the first published review: say so plainly, and point to the company's public
        // review pages when they are set (Website controls → Google reviews / Tripadvisor page).
        $tpm9_review_links = array_filter( array(
            'google'      => array( esc_url( (string) tpm9_opt( 'google_reviews_url' ), array( 'https' ) ), get_theme_mod( 'mde_label_google_reviews', __( 'Google reviews', 'mde' ) ) ),
            'tripadvisor' => array( esc_url( (string) tpm9_opt( 'tripadvisor' ), array( 'https' ) ), get_theme_mod( 'mde_label_tripadvisor_reviews', __( 'Tripadvisor reviews', 'mde' ) ) ),
        ), static function ( $link ) {
            return '' !== $link[0];
        } );
        ?>
        <div class="tp-reviews__empty">
            <span class="tp-reviews__empty-icon" aria-hidden="true"><?php echo tpm9_icon( 'star', 22 ); // phpcs:ignore ?></span>
            <div class="tp-reviews__empty-body">
                <p class="tp-reviews__empty-title"><?php echo esc_html( get_theme_mod( 'mde_label_no_reviews', __( 'No reviews for this tour yet.', 'mde' ) ) ); ?></p>
                <p class="tp-reviews__empty-text"><?php echo esc_html( get_theme_mod( 'mde_label_no_reviews_text', __( 'Reviews from travellers who have taken this tour will appear here.', 'mde' ) ) ); ?></p>
                <?php if ( $tpm9_review_links ) : ?>
                    <ul class="tp-reviews__elsewhere">
                        <?php foreach ( $tpm9_review_links as $tpm9_icon_name => $tpm9_link ) : ?>
                            <li><a href="<?php echo esc_url( $tpm9_link[0] ); ?>" target="_blank" rel="noopener"><?php echo 'tripadvisor' === $tpm9_icon_name ? tpm9_icon( 'tripadvisor', 18 ) : tpm9_icon( 'star', 18 ); // phpcs:ignore ?><span><?php echo esc_html( $tpm9_link[1] ); ?></span></a></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php
    if ( ! $tpm9_is_tour && comments_open() ) {
        $tpm9_commenter = wp_get_current_commenter();
        $tpm9_textarea  = '<p class="comment-form-comment tp-field"><label for="comment">' . esc_html( get_theme_mod( 'mde_label_comment_field', __( 'Comment', 'mde' ) ) ) . ' <span class="required" aria-hidden="true">*</span></label><textarea id="comment" name="comment" rows="6" maxlength="65525" required></textarea></p>';
        comment_form( array(
            'class_container'      => 'tp-review-form',
            'class_form'           => 'tp-form',
            'title_reply'          => get_theme_mod( 'mde_label_comment_title', __( 'Leave a comment', 'mde' ) ),
            'title_reply_before'   => '<h2 id="reply-title" class="tp-review-form__title">',
            'title_reply_after'    => '</h2>',
            'label_submit'         => get_theme_mod( 'mde_label_comment_submit', __( 'Post comment', 'mde' ) ),
            'class_submit'         => 'tp-btn tp-btn--primary',
            'submit_button'        => '<button name="%1$s" type="submit" id="%2$s" class="%3$s"><span>%4$s</span></button>',
            'comment_notes_before' => '<p class="tp-form__note">' . esc_html( get_theme_mod( 'mde_label_comment_note', __( 'Your email is never published.', 'mde' ) ) ) . '</p>',
            'comment_notes_after'  => '',
            'comment_field'        => $tpm9_textarea,
            'fields'               => array(
                'author' => '<p class="comment-form-author tp-field"><label for="author">' . esc_html( get_theme_mod( 'mde_label_comment_name', __( 'Name', 'mde' ) ) ) . ' <span class="required" aria-hidden="true">*</span></label><input id="author" name="author" type="text" value="' . esc_attr( $tpm9_commenter['comment_author'] ) . '" autocomplete="name" maxlength="245" required></p>',
                'email'  => '<p class="comment-form-email tp-field"><label for="email">' . esc_html( get_theme_mod( 'mde_label_comment_email', __( 'Email', 'mde' ) ) ) . ' <span class="required" aria-hidden="true">*</span></label><input id="email" name="email" type="email" value="' . esc_attr( $tpm9_commenter['comment_author_email'] ) . '" autocomplete="email" maxlength="100" required></p>',
                'cookies' => '<p class="comment-form-cookies-consent tp-check"><input id="wp-comment-cookies-consent" name="wp-comment-cookies-consent" type="checkbox" value="yes"' . ( empty( $tpm9_commenter['comment_author_email'] ) ? '' : ' checked' ) . '><label for="wp-comment-cookies-consent">' . esc_html( get_theme_mod( 'mde_label_comment_cookies', __( 'Remember my name and email on this browser', 'mde' ) ) ) . '</label></p>',
            ),
        ) );
    }
    ?>
</div>
