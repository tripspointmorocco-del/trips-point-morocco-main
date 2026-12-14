<?php get_header(); ?>
<main id="primary" class="tp-main">
<?php while ( have_posts() ) : the_post(); ?>
    <?php get_template_part( 'template-parts/content/article' ); ?>
<?php endwhile; ?>
</main>
<?php get_footer(); ?>
