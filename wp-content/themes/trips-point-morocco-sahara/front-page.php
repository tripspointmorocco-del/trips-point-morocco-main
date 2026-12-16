<?php
/**
 * Homepage: the section blocks saved in the Home page when it has them (Pages → Home), otherwise
 * the hero and the sections in the order saved in the Customizer (Trips Point → Homepage layout).
 * Each section is a template part in template-parts/home/ and hides itself when it has nothing to show.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
get_header();
?>
<main id="primary" tabindex="-1" class="tp-main tp-main--home">
    <?php
    $tpm9_front = is_singular( 'page' ) ? get_queried_object() : null;
    if ( $tpm9_front && tpm9_home_uses_blocks( $tpm9_front ) ) {
        // Block layout: the sections, and their order, are the blocks saved in the page (Pages → Home).
        while ( have_posts() ) {
            the_post();
            the_content();
        }
    } else {
        if ( get_theme_mod( 'mde_show_hero', true ) ) {
            get_template_part( 'template-parts/home/hero' );
        }
        foreach ( tpm9_home_section_order() as $tpm9_section ) {
            $tpm9_toggle = 'content' === $tpm9_section ? true : get_theme_mod( 'mde_show_' . $tpm9_section, true );
            if ( $tpm9_toggle ) {
                get_template_part( 'template-parts/home/' . $tpm9_section );
            }
        }
    }
    ?>
</main>
<?php
get_footer();
