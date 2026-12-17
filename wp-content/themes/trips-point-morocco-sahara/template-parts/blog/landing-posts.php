<?php
/**
 * Blog listing: featured post, post grid, pagination (or the empty state).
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
$tpm9_posts  = $tpm9_q->posts;
$tpm9_first  = 1 === $tpm9_paged && $tpm9_posts ? array_shift( $tpm9_posts ) : null;
?>

<?php if ( $tpm9_first || $tpm9_posts ) : ?>
    <section class="tp-section tp-section--paper">
        <div class="tp-container">
            <?php if ( $tpm9_first ) : ?>
                <?php tpm9_post_card( $tpm9_first, array( 'featured' => true, 'heading' => 'h2', 'words' => 36, 'size' => 'large', 'eager' => true ) ); ?>
            <?php endif; ?>
            <?php if ( $tpm9_posts ) : ?>
                <div class="tp-grid tp-grid--cards<?php echo $tpm9_first ? ' tp-grid--after-featured' : ''; ?>">
                    <?php foreach ( $tpm9_posts as $tpm9_post ) : ?>
                        <?php tpm9_post_card( $tpm9_post, array( 'heading' => 'h2' ) ); ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php
            if ( $tpm9_custom ) {
                if ( $tpm9_q->max_num_pages > 1 ) {
                    $tpm9_links = paginate_links( array(
                        'base'      => trailingslashit( get_permalink( get_queried_object_id() ) ) . '%_%',
                        'format'    => '?paged=%#%',
                        'current'   => $tpm9_paged,
                        'total'     => (int) $tpm9_q->max_num_pages,
                        'mid_size'  => 1,
                        'prev_text' => tpm9_icon( 'previous', 18 ) . '<span class="screen-reader-text">' . esc_html( get_theme_mod( 'mde_ui_previous_page', __( 'Previous page', 'mde' ) ) ) . '</span>',
                        'next_text' => '<span class="screen-reader-text">' . esc_html( get_theme_mod( 'mde_ui_next_page', __( 'Next page', 'mde' ) ) ) . '</span>' . tpm9_icon( 'next', 18 ),
                        'type'      => 'list',
                    ) );
                    echo '<nav class="tp-pagination" aria-label="' . esc_attr( get_theme_mod( 'mde_ui_pagination', __( 'Pagination', 'mde' ) ) ) . '">' . $tpm9_links . '</nav>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                }
            } else {
                tpm9_pagination();
            }
            ?>
        </div>
    </section>
<?php else : ?>
    <section class="tp-section tp-section--paper">
        <div class="tp-container">
            <?php tpm9_empty_state( get_theme_mod( 'mde_blog_empty_title', __( 'No travel guides yet', 'mde' ) ), get_theme_mod( 'mde_blog_empty_text', __( 'Published posts appear here automatically.', 'mde' ) ), current_user_can( 'edit_posts' ) ? admin_url( 'post-new.php' ) : '', tpm9_mod( 'mde_guide_write_post_label' ) ); ?>
        </div>
    </section>
<?php endif; ?>
