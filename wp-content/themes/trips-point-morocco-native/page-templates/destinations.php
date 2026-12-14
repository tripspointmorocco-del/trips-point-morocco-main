<?php
/**
 * Template Name: Destinations
 *
 * @package TripsPoint
 */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="primary" tabindex="-1" class="tp-main">
    <?php while ( have_posts() ) : the_post(); ?>
        <?php get_template_part( 'template-parts/content/page-header' ); ?>
        <div class="tp-container tp-container--narrow tp-prose"><?php the_content(); ?></div>
        <?php if ( ! post_password_required() ) { get_template_part( 'template-parts/home/destinations' ); } ?>
    <?php endwhile; ?>
</main>
<?php get_footer(); ?>
