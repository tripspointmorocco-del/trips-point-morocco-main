<?php
/**
 * Travel-guide landing: featured story, latest posts, categories, closing CTA.
 *
 * Shared by home.php (main query) and page-blog.php (secondary query).
 *
 * @package TripsPoint
 *
 * @var array $args { query: WP_Query, custom_query: bool }
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$tpm9_q      = isset( $args['query'] ) && $args['query'] instanceof WP_Query ? $args['query'] : $GLOBALS['wp_query'];
$tpm9_custom = ! empty( $args['custom_query'] );
$tpm9_paged  = max( 1, (int) $tpm9_q->get( 'paged' ), (int) $tpm9_q->get( 'page' ) );
$tpm9_posts  = $tpm9_q->posts;
$tpm9_first  = 1 === $tpm9_paged && $tpm9_posts ? array_shift( $tpm9_posts ) : null;
$tpm9_cats   = get_categories( array( 'hide_empty' => true, 'number' => 8, 'orderby' => 'count', 'order' => 'DESC' ) );

$tpm9_filter = '';
if ( count( $tpm9_cats ) > 1 ) {
    $tpm9_filter .= '<nav class="tp-chips" aria-label="' . esc_attr( get_theme_mod( 'mde_ui_guide_categories', __( 'Travel guide categories', 'trips-point-morocco-native' ) ) ) . '"><ul>';
    $tpm9_filter .= '<li><a href="' . esc_url( tpm9_travel_guide_url() ) . '" aria-current="page">' . esc_html( get_theme_mod( 'mde_blog_all_guides_label', __( 'All guides', 'trips-point-morocco-native' ) ) ) . '</a></li>';
    foreach ( $tpm9_cats as $tpm9_cat ) {
        $tpm9_filter .= '<li><a href="' . esc_url( get_category_link( $tpm9_cat ) ) . '">' . esc_html( $tpm9_cat->name ) . '</a></li>';
    }
    $tpm9_filter .= '</ul></nav>';
}
?>
<main id="primary" tabindex="-1" class="tp-main">
    <?php
    tpm9_page_header( array(
        'kicker' => get_theme_mod( 'mde_blog_page_kicker', __( 'Travel guide', 'trips-point-morocco-native' ) ),
        'title'  => get_theme_mod( 'mde_blog_page_title', __( 'Plan your Morocco trip', 'trips-point-morocco-native' ) ),
        'intro'  => esc_html( get_theme_mod( 'mde_blog_page_intro', __( 'Destination guides, desert planning and practical advice from our team.', 'trips-point-morocco-native' ) ) ),
        'extra'  => $tpm9_filter,
    ) );
    ?>

    <?php if ( $tpm9_custom && 1 === $tpm9_paged && is_page() && '' !== trim( (string) get_post_field( 'post_content', get_queried_object_id() ) ) ) : ?>
        <div class="tp-section tp-section--tight"><div class="tp-container tp-container--narrow tp-prose"><?php echo apply_filters( 'the_content', get_post_field( 'post_content', get_queried_object_id() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div></div>
    <?php endif; ?>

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
                            'prev_text' => tpm9_icon( 'previous', 18 ) . '<span class="screen-reader-text">' . esc_html( get_theme_mod( 'mde_ui_previous_page', __( 'Previous page', 'trips-point-morocco-native' ) ) ) . '</span>',
                            'next_text' => '<span class="screen-reader-text">' . esc_html( get_theme_mod( 'mde_ui_next_page', __( 'Next page', 'trips-point-morocco-native' ) ) ) . '</span>' . tpm9_icon( 'next', 18 ),
                            'type'      => 'list',
                        ) );
                        echo '<nav class="tp-pagination" aria-label="' . esc_attr( get_theme_mod( 'mde_ui_pagination', __( 'Pagination', 'trips-point-morocco-native' ) ) ) . '">' . $tpm9_links . '</nav>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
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
                <?php tpm9_empty_state( get_theme_mod( 'mde_blog_empty_title', __( 'No travel guides yet', 'trips-point-morocco-native' ) ), get_theme_mod( 'mde_blog_empty_text', __( 'Published posts appear here automatically.', 'trips-point-morocco-native' ) ), current_user_can( 'edit_posts' ) ? admin_url( 'post-new.php' ) : '', __( 'Write a post', 'trips-point-morocco-native' ) ); ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ( is_active_sidebar( 'guide-sidebar' ) ) : ?>
        <aside class="tp-section tp-section--tight tp-container" aria-label="<?php esc_attr_e( 'Travel Guide sidebar', 'trips-point-morocco-native' ); ?>"><?php dynamic_sidebar( 'guide-sidebar' ); ?></aside>
    <?php endif; ?>

    <section class="tp-final" aria-labelledby="tp-blog-cta-title">
        <div class="tp-container tp-final__inner">
            <h2 class="tp-final__title" id="tp-blog-cta-title"><?php echo esc_html( get_theme_mod( 'mde_blog_cta_title', __( 'Turn inspiration into an itinerary', 'trips-point-morocco-native' ) ) ); ?></h2>
            <p class="tp-final__text"><?php echo esc_html( get_theme_mod( 'mde_blog_cta_text', __( 'Browse our tours or ask the team to shape a route around your dates.', 'trips-point-morocco-native' ) ) ); ?></p>
            <div class="tp-final__actions">
                <?php echo tpm9_button( get_theme_mod( 'mde_blog_cta_primary_label', __( 'Browse tours', 'trips-point-morocco-native' ) ), get_theme_mod( 'mde_blog_cta_primary_url' ) ?: tpm9_tours_archive_url(), 'primary', array( 'size' => 'lg' ) ); // phpcs:ignore ?>
                <?php echo tpm9_button( get_theme_mod( 'mde_blog_cta_secondary_label', __( 'Contact us', 'trips-point-morocco-native' ) ), get_theme_mod( 'mde_blog_cta_secondary_url' ) ?: tpm9_page_url( 'contact' ), 'light', array( 'size' => 'lg' ) ); // phpcs:ignore ?>
            </div>
        </div>
        <svg class="tp-final__dunes" viewBox="0 0 1440 220" preserveAspectRatio="none" aria-hidden="true"><path d="M0 160c180-70 330-92 520-48s300 40 470-20 300-58 450 0v128H0z"/><path d="M0 196c240-40 420-44 640-10s420 18 800-24v58H0z"/></svg>
    </section>
</main>
