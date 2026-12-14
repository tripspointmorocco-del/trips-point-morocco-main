<?php
/**
 * Homepage section: featured tours with tour-type tabs.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


$tpm9_explorer = tpm_tour_explorer_html();
if ( '' === $tpm9_explorer ) {
    return;
}
?>
<section class="tp-section tp-section--paper" id="tours" aria-labelledby="tp-tours-title">
    <div class="tp-container">
        <?php
        tpm9_section_head( array(
            'kicker' => tpm9_mod( 'mde_tours_kicker' ),
            'title'  => tpm9_mod( 'mde_tours_title' ),
            'intro'  => tpm9_mod( 'mde_tours_intro' ),
            'id'     => 'tp-tours-title',
        ) );
        $tpm9_glance = trim( (string) get_theme_mod( 'mde_glance_text', '' ) );
        if ( $tpm9_glance && get_theme_mod( 'mde_show_glance', true ) ) :
            ?>
            <div class="tp-note"><?php echo wp_kses_post( wpautop( $tpm9_glance ) ); ?></div>
        <?php endif; ?>
        <?php echo $tpm9_explorer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in tpm_tour_explorer_html(). ?>
    </div>
</section>
