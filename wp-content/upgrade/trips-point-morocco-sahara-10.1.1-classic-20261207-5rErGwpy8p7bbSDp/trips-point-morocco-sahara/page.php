<?php
/**
 * Default page template.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
get_header();
?>
<main id="primary" tabindex="-1" class="tp-main">
    <?php while ( have_posts() ) : the_post(); ?>
        <?php
        tpm9_page_header( array(
            'title'  => get_the_title(),
            'intro'  => has_excerpt() ? esc_html( get_the_excerpt() ) : '',
            'crumbs' => array(
                array( get_theme_mod( 'mde_label_home', __( 'Home', 'mde' ) ), tpm9_localized_home_url() ),
                array( get_the_title(), '' ),
            ),
        ) );
        ?>
        <article <?php post_class( 'tp-section tp-section--paper' ); ?>>
            <?php if ( has_post_thumbnail() ) : ?>
                <figure class="tp-container tp-container--narrow tp-article__image"><?php the_post_thumbnail( 'large', array( 'loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async' ) ); ?></figure>
            <?php endif; ?>
            <div class="tp-container tp-container--narrow tp-prose">
                <?php
                the_content();
                wp_link_pages( array( 'before' => '<nav class="tp-page-links">', 'after' => '</nav>' ) );
                ?>
            </div>
        </article>
        <?php if ( comments_open() || get_comments_number() ) : ?>
            <div class="tp-container tp-container--narrow tp-section--tight"><?php comments_template(); ?></div>
        <?php endif; ?>
    <?php endwhile; ?>
</main>
<?php
get_footer();
