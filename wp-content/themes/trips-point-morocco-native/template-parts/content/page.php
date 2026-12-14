<?php
/**
 * Default page body: page header, featured image and content.
 *
 * Rendered by page.php and by the Sahara Blocks child theme's blocks.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<main id="primary" tabindex="-1" class="tp-main">
    <?php while ( have_posts() ) : the_post(); ?>
        <?php get_template_part( 'template-parts/content/page-header' ); ?>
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
