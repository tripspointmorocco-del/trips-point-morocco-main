<?php get_header(); ?>
<main id="primary" class="tp-main">
    <?php tpm9_page_header( array( 'title' => get_theme_mod( 'mde_404_title', __( 'Page not found', 'mde' ) ), 'kicker' => get_theme_mod( 'mde_404_kicker', __( 'Error 404', 'mde' ) ) ) ); ?>
    <section class="tp-section"><div class="tp-container tp-container--narrow">
        <p><?php echo esc_html( get_theme_mod( 'mde_404_text', __( 'Try a search or return to the homepage.', 'mde' ) ) ); ?></p>
        <?php get_search_form(); ?>
        <?php echo tpm9_button( get_theme_mod( 'mde_404_label', __( 'Back to the homepage', 'mde' ) ), tpm9_localized_home_url() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    </div></section>
</main>
<?php get_footer(); ?>
