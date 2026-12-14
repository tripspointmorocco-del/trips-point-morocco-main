<?php
/**
 * Template Name: Full Width
 * Template Post Type: page, post
 *
 * @package TripsPoint
 */

defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="primary" tabindex="-1" class="tp-main">
    <?php while ( have_posts() ) : the_post(); ?>
        <article <?php post_class( 'tp-section tp-section--paper' ); ?>>
            <div class="tp-container tp-prose">
                <h1><?php the_title(); ?></h1>
                <?php the_content(); wp_link_pages(); ?>
            </div>
        </article>
    <?php endwhile; ?>
</main>
<?php get_footer(); ?>
