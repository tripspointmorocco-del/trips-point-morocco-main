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
$tpm_native_selected_template = is_page() ? get_page_template_slug( get_queried_object_id() ) : '';
$tpm_native_override = $tpm_native_selected_template && 0 === validate_file( $tpm_native_selected_template )
    ? locate_template( $tpm_native_selected_template )
    : '';
if ( $tpm_native_override ) {
    require $tpm_native_override;
    return;
}
if ( is_page() && post_password_required( get_queried_object_id() ) ) {
    require get_theme_file_path( 'page.php' );
    return;
}
get_header();
?>
<main id="primary" tabindex="-1" class="tp-main tp-main--home">
    <?php
    if ( get_theme_mod( 'mde_show_hero', true ) ) {
        get_template_part( 'template-parts/home/hero' );
    }
    foreach ( tpm9_home_section_order() as $tpm9_section ) {
        $tpm9_toggle = get_theme_mod( 'mde_show_' . $tpm9_section, true );
        if ( $tpm9_toggle ) {
            get_template_part( 'template-parts/home/' . $tpm9_section );
        }
    }
    ?>
</main>
<?php
get_footer();
