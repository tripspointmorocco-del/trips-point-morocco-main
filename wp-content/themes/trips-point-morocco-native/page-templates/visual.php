<?php
/**
 * Template Name: Visual Canvas with site header and footer
 * Template Post Type: page, post
 */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="primary" tabindex="-1" class="tp-main tp-visual">
<?php while ( have_posts() ) : the_post(); ?>
    <article <?php post_class(); ?>><?php the_content(); wp_link_pages(); ?></article>
<?php endwhile; ?>
</main>
<?php get_footer(); ?>
