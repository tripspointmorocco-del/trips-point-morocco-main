<?php
/**
 * Blog listing: closing call to action.
 *
 * @package TripsPoint
 *
 * @var array $args { query: WP_Query, custom_query: bool, page?: WP_Post }
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

?>

<section data-tpm9-part="blog-cta" class="tp-final" aria-labelledby="tp-blog-cta-title">
    <div class="tp-container tp-final__inner">
        <h2 class="tp-final__title" id="tp-blog-cta-title"><?php echo esc_html( get_theme_mod( 'mde_blog_cta_title', __( 'Turn inspiration into an itinerary', 'mde' ) ) ); ?></h2>
        <p class="tp-final__text"><?php echo esc_html( get_theme_mod( 'mde_blog_cta_text', __( 'Browse our tours or ask the team to shape a route around your dates.', 'mde' ) ) ); ?></p>
        <div class="tp-final__actions">
            <?php echo tpm9_button( get_theme_mod( 'mde_blog_cta_primary_label', __( 'Browse tours', 'mde' ) ), get_theme_mod( 'mde_blog_cta_primary_url' ) ?: tpm9_tours_archive_url(), 'primary', array( 'size' => 'lg' ) ); // phpcs:ignore ?>
            <?php echo tpm9_button( get_theme_mod( 'mde_blog_cta_secondary_label', __( 'Contact us', 'mde' ) ), get_theme_mod( 'mde_blog_cta_secondary_url' ) ?: tpm9_page_url( 'contact' ), 'light', array( 'size' => 'lg' ) ); // phpcs:ignore ?>
        </div>
    </div>
    <svg class="tp-final__dunes" viewBox="0 0 1440 220" preserveAspectRatio="none" aria-hidden="true"><path d="M0 160c180-70 330-92 520-48s300 40 470-20 300-58 450 0v128H0z"/><path d="M0 196c240-40 420-44 640-10s420 18 800-24v58H0z"/></svg>
</section>
