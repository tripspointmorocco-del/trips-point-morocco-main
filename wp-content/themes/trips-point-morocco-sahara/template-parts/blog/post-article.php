<?php
/**
 * Blog post article: header, featured image, body and call to action.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$tpm9_guide = ! empty( $args['travel_guide'] );
$tpm9_minutes = max( 1, (int) ceil( str_word_count( wp_strip_all_tags( get_the_content() ) ) / 220 ) );
$tpm9_cats    = tpm9_post_categories();
$tpm9_cat     = $tpm9_cats ? $tpm9_cats[0] : null;
$tpm9_show_cta = ! $tpm9_guide || ( ! post_password_required() && $GLOBALS['page'] >= $GLOBALS['numpages'] );
$tpm9_editorial = $tpm9_guide && tpm9_english_editorial() && ! post_password_required();
$tpm9_header = tpm9_page_header_settings( get_post(), get_the_title() );
$tpm9_read_time = strtr( tpm9_mod( 'mde_guide_read_time' ), array( '{minutes}' => $tpm9_minutes ) );
$tpm9_contents_label = tpm9_mod( 'mde_guide_contents_label' );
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
                        <?php echo esc_html( tpm9_mod( 'mde_guide_updated_label' ) ); ?>
                        <time datetime="<?php echo esc_attr( get_the_modified_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_modified_date() ); ?></time>
                    <?php else : ?>
                        <time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
                    <?php endif; ?>
                </span>
                <span><?php echo tpm9_icon( 'clock', 16 ); // phpcs:ignore ?><?php echo esc_html( $tpm9_read_time ); ?></span>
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
                    <summary><?php echo esc_html( $tpm9_contents_label ); ?></summary>
                    <nav aria-label="<?php echo esc_attr( $tpm9_contents_label ); ?>"><ol></ol></nav>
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
