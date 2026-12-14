<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

get_header();
?>
<main id="primary" class="site-main wp-block-post-content">
    <?php while ( have_posts() ) : ?>
        <?php the_post(); ?>
        <?php the_content(); ?>
        <?php wp_link_pages(); ?>
    <?php endwhile; ?>
</main>
<?php get_footer(); ?>
