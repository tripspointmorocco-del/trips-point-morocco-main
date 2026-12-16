<?php
/**
 * Travel-guide landing: featured story, latest posts, categories, closing CTA.
 *
 * Shared by home.php (main query) and page-blog.php (secondary query).
 *
 * @package TripsPoint
 *
 * @var array $args { query: WP_Query, custom_query: bool, page?: WP_Post }
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

tpm9_blog_layout_flags( is_array( $args ) ? $args : array() );
?>
<main id="primary" tabindex="-1" class="tp-main tp-guide-index">
    <?php
    // A saved block layout (Page layouts -> Blog listing) decides the order; without one the
    // four parts below render in their built-in order, exactly as before.
    $tpm9_layout = tpm9_render_layout( 'blog-listing' );
    if ( '' !== $tpm9_layout ) {
        echo $tpm9_layout; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered by WordPress blocks.
    } else {
        foreach ( array( 'header', 'content', 'posts', 'cta' ) as $tpm9_part ) {
            get_template_part( 'template-parts/blog/landing-' . $tpm9_part, null, $args );
        }
    }
    ?>
</main>
