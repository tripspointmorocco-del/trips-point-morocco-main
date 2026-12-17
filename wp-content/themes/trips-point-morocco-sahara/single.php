<?php
/**
 * Single travel-guide post.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
get_header();
$tpm9_guide = ! empty( $args['travel_guide'] ) || tpm9_post_is_guide();
?>
<main id="primary" tabindex="-1" class="tp-main">
    <?php
    while ( have_posts() ) :
        the_post();
        $tpm9_flags = array( 'travel_guide' => $tpm9_guide );
        tpm9_post_layout_flags( $tpm9_flags );
        // A saved block layout (Page layouts -> Blog post) decides the order; without one the
        // template renders its built-in article and related guides exactly as before.
        $tpm9_layout = tpm9_render_layout( 'post' );
        if ( '' !== $tpm9_layout ) {
            echo $tpm9_layout; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered by WordPress blocks.
        } else {
            get_template_part( 'template-parts/blog/post-article', null, $tpm9_flags );
            get_template_part( 'template-parts/blog/post-related' );
        }
        ?>

        <?php if ( comments_open() || get_comments_number() ) : ?>
            <div class="tp-container tp-container--narrow tp-section"><?php comments_template(); ?></div>
        <?php endif; ?>
    <?php endwhile; ?>
</main>
<?php
get_footer();
