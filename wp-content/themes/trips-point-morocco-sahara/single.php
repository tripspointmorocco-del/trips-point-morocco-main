<?php
/**
 * Single travel-guide post.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
get_header();
$tpm9_guide = ! empty( $args['travel_guide'] );
?>
<main id="primary" tabindex="-1" class="tp-main">
    <?php
    while ( have_posts() ) :
        the_post();
        $tpm9_minutes = max( 1, (int) ceil( str_word_count( wp_strip_all_tags( get_the_content() ) ) / 220 ) );
        $tpm9_cats    = tpm9_post_categories();
        $tpm9_cat     = $tpm9_cats ? $tpm9_cats[0] : null;
        $tpm9_show_cta = ! $tpm9_guide || ( ! post_password_required() && $GLOBALS['page'] >= $GLOBALS['numpages'] );
        $tpm9_editorial = $tpm9_guide && tpm9_english_editorial() && ! post_password_required();
        $tpm9_header = tpm9_page_header_settings( get_post(), get_the_title() );
        ?>
        <article <?php post_class( $tpm9_guide ? 'tp-article tp-article--guide' : 'tp-article' ); ?>>
            <header class="<?php echo esc_attr( tpm9_page_header_class( $tpm9_header ) ); ?>">
                <?php echo $tpm9_header['image']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup from WordPress. ?>
                <div class="tp-container tp-container--narrow">
                    <?php
                    tpm9_breadcrumbs( array_filter( array(
                        array( get_theme_mod( 'mde_label_home', __( 'Home', 'mde' ) ), tpm9_localized_home_url() ),
                        array( get_theme_mod( 'mde_post_guide_label', __( 'Travel guide', 'mde' ) ), tpm9_travel_guide_url() ),
                        $tpm9_cat ? array( $tpm9_cat->name, get_category_link( $tpm9_cat ) ) : null,
                        array( get_the_title(), '' ),
                    ) ) );
                    ?>
                    <h1 class="tp-page-header__title<?php echo esc_attr( $tpm9_header['align'] ); ?>"><?php echo esc_html( $tpm9_header['title'] ); ?></h1>
                    <?php if ( ! $tpm9_guide && has_excerpt() ) : ?>
                        <p class="tp-page-header__intro"><?php echo esc_html( get_the_excerpt() ); ?></p>
                    <?php endif; ?>
                    <p class="tp-article__meta">
                        <span>
                            <?php echo tpm9_icon( 'calendar', 16 ); // phpcs:ignore ?>
                            <?php if ( $tpm9_editorial && get_post_timestamp( get_the_ID(), 'modified' ) > get_post_timestamp() ) : ?>
                                <?php esc_html_e( 'Last updated', 'mde' ); ?>
                                <time datetime="<?php echo esc_attr( get_the_modified_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_modified_date() ); ?></time>
                            <?php else : ?>
                                <time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
                            <?php endif; ?>
                        </span>
                        <span><?php echo tpm9_icon( 'clock', 16 ); // phpcs:ignore ?><?php echo esc_html( sprintf( /* translators: %d: minutes */ _n( '%d minute read', '%d minute read', $tpm9_minutes, 'mde' ), $tpm9_minutes ) ); ?></span>
                    </p>
                    <?php if ( $tpm9_guide && has_excerpt() ) : ?>
                        <p class="tp-page-header__intro"><?php echo esc_html( get_the_excerpt() ); ?></p>
                    <?php endif; ?>
                    <?php if ( $tpm9_editorial ) : ?>
                        <?php get_template_part( 'template-parts/blog/byline' ); ?>
                        <?php get_template_part( 'template-parts/blog/guide-trust' ); ?>
                    <?php endif; ?>
                </div>
            </header>

            <?php if ( has_post_thumbnail() ) : ?>
                <figure class="tp-container tp-article__image tp-article__image--wide"><?php the_post_thumbnail( 'mde-hero', array( 'loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async', 'sizes' => $tpm9_guide ? '(min-width: 1140px) 1100px, calc(100vw - 2.5rem)' : '(min-width: 1240px) 1200px, 100vw' ) ); ?></figure>
            <?php endif; ?>

            <div class="tp-container tp-article__layout">
                <?php if ( $tpm9_editorial ) : ?>
                    <aside class="tp-article__toc" data-guide-toc hidden>
                        <details>
                            <summary><?php esc_html_e( 'In this guide', 'mde' ); ?></summary>
                            <nav aria-label="<?php esc_attr_e( 'In this guide', 'mde' ); ?>"><ol></ol></nav>
                        </details>
                    </aside>
                <?php endif; ?>
                <div class="tp-prose tp-article__body">
                    <?php
                    if ( $tpm9_guide ) {
                        echo '<div class="tp-article__content">';
                    }
                    the_content();
                    if ( $tpm9_guide ) {
                        echo '</div>';
                    }
                    wp_link_pages( array( 'before' => '<nav class="tp-page-links">', 'after' => '</nav>' ) );
                    ?>
                    <?php
                    $tpm9_tags = get_the_tag_list( '<ul class="tp-tags"><li>', '</li><li>', '</li></ul>' );
                    if ( $tpm9_tags && ! is_wp_error( $tpm9_tags ) ) {
                        echo wp_kses_post( $tpm9_tags );
                    }
                    ?>
                </div>
                <?php if ( $tpm9_show_cta ) : ?>
                    <?php get_template_part( 'template-parts/blog/post-cta', null, array( 'travel_guide' => $tpm9_guide ) ); ?>
                <?php endif; ?>
            </div>
        </article>

        <?php
        $tpm9_related = get_posts( array(
            'post_type'           => 'post',
            'post_status'         => 'publish',
            'numberposts'         => 3,
            'post__not_in'        => array( get_the_ID() ),
            'category__in'        => wp_list_pluck( $tpm9_cats, 'term_id' ),
            'ignore_sticky_posts' => true,
        ) );
        if ( count( $tpm9_related ) < 3 ) {
            $tpm9_related = array_merge( $tpm9_related, get_posts( array(
                'post_type'           => 'post',
                'post_status'         => 'publish',
                'numberposts'         => 3 - count( $tpm9_related ),
                'post__not_in'        => array_merge( array( get_the_ID() ), wp_list_pluck( $tpm9_related, 'ID' ) ),
                'ignore_sticky_posts' => true,
            ) ) );
        }
        if ( $tpm9_related ) :
            ?>
            <section class="tp-section tp-section--sand tp-related-guides" aria-labelledby="tp-related-title">
                <div class="tp-container">
                    <?php
                    tpm9_section_head( array(
                        'kicker' => get_theme_mod( 'mde_post_related_kicker', __( 'Keep planning', 'mde' ) ),
                        'title'  => get_theme_mod( 'mde_post_related_title', __( 'More Morocco travel guides', 'mde' ) ),
                        'id'     => 'tp-related-title',
                    ) );
                    ?>
                    <div class="tp-grid tp-grid--cards">
                        <?php foreach ( $tpm9_related as $tpm9_post ) : ?>
                            <?php tpm9_post_card( $tpm9_post ); ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <?php if ( comments_open() || get_comments_number() ) : ?>
            <div class="tp-container tp-container--narrow tp-section"><?php comments_template(); ?></div>
        <?php endif; ?>
    <?php endwhile; ?>
</main>
<?php
get_footer();
