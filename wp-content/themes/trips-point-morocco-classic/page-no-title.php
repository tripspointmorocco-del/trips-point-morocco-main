<?php
/**
 * Template Name: Page without title
 */
get_header();
?>
<main id="primary" class="tp-main">
    <?php while ( have_posts() ) : the_post(); ?>
        <?php the_content(); wp_link_pages(); ?>
    <?php endwhile; ?>
</main>
<?php get_footer(); ?>
