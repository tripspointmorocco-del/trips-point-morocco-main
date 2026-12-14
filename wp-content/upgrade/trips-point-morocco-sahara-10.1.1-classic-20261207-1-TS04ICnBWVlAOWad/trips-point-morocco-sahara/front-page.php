<?php
/**
 * Homepage: hero, then the sections in the order saved in the Customizer
 * (Trips Point → Homepage layout). Each section is a template part in
 * template-parts/home/ and hides itself when it has nothing to show.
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
    if ( get_theme_mod( 'mde_show_hero', true ) && ! tpm9_render_region_override( 'home_hero' ) ) {
        get_template_part( 'template-parts/home/hero' );
    }
    foreach ( tpm9_home_section_order() as $tpm9_section ) {
        $tpm9_toggle = 'content' === $tpm9_section ? true : get_theme_mod( 'mde_show_' . $tpm9_section, true );
        if ( $tpm9_toggle && ! tpm9_render_region_override( 'home_' . $tpm9_section ) ) {
            get_template_part( 'template-parts/home/' . $tpm9_section );
        }
    }
    ?>
</main>
<?php
get_footer();
