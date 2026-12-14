<?php
/**
 * Template Name: Travel Guide
 */
get_header();
?>
<main id="primary" class="tp-main">
    <?php get_template_part( 'template-parts/blog/landing', null, array( 'query' => tpm9_blog_page_query(), 'custom_query' => true ) ); ?>
</main>
<?php get_footer(); ?>
