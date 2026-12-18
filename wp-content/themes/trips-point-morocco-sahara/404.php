<?php
/**
 * Not found.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
get_header();
?>
<main id="primary" tabindex="-1" class="tp-main">
    <section class="tp-notfound">
        <div class="tp-container tp-container--narrow">
            <p class="tp-kicker"><?php echo esc_html( get_theme_mod( 'mde_404_kicker', __( 'Error 404', 'mde' ) ) ); ?></p>
            <h1 class="tp-notfound__title"><?php echo esc_html( get_theme_mod( 'mde_404_title', __( 'This page wandered off into the dunes', 'mde' ) ) ); ?></h1>
            <p class="tp-notfound__text"><?php echo esc_html( get_theme_mod( 'mde_404_text', __( 'The address may be mistyped or the page may have moved. Search below or head to our tours.', 'mde' ) ) ); ?></p>
            <?php get_search_form(); ?>
            <div class="tp-notfound__actions">
                <?php echo tpm9_button( get_theme_mod( 'mde_label_browse_tours', __( 'Browse tours', 'mde' ) ), tpm9_destination( '404_tours', tpm9_tours_archive_url() ), 'primary' ); // phpcs:ignore ?>
                <?php echo tpm9_button( get_theme_mod( 'mde_404_label', __( 'Back to the homepage', 'mde' ) ), tpm9_destination( '404_home', tpm9_localized_home_url() ), 'outline' ); // phpcs:ignore ?>
            </div>
        </div>
        <svg class="tp-notfound__dunes" viewBox="0 0 1440 220" preserveAspectRatio="none" aria-hidden="true"><path d="M0 160c180-70 330-92 520-48s300 40 470-20 300-58 450 0v128H0z"/><path d="M0 196c240-40 420-44 640-10s420 18 800-24v58H0z"/></svg>
    </section>
</main>
<?php
get_footer();
