<?php get_header(); ?>
<main id="primary" class="tp-main tp-main--home">
    <?php
    if ( have_posts() && is_page() ) {
        the_post();
    }
    if ( is_page() && post_password_required() ) {
        echo '<div class="tp-section tp-container">';
        the_content();
        echo '</div></main>';
        get_footer();
        return;
    }
    $tpm_has_hero = get_theme_mod( 'mde_show_hero', true );
    if ( $tpm_has_hero ) {
        get_template_part( 'template-parts/home/hero' );
    } else {
        echo '<h1 class="screen-reader-text">' . esc_html( is_page() ? get_the_title() : get_bloginfo( 'name' ) ) . '</h1>';
    }
    foreach ( tpm9_home_section_order() as $tpm_section ) {
        if ( get_theme_mod( 'mde_show_' . $tpm_section, true ) ) {
            get_template_part( 'template-parts/home/' . $tpm_section );
        }
    }
    ?>
</main>
<?php get_footer(); ?>
