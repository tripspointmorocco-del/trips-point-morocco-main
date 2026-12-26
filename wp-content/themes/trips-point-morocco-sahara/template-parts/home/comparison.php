<?php
/**
 * Homepage section: desert comparison (table on wide screens, cards on phones).
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$tpm9_rows = tpm9_ref_comparison_rows();
if ( ! $tpm9_rows ) {
    return;
}
$tpm9_cols = array(
    get_theme_mod( 'mde_compare_col_1', 'Merzouga' ),
    get_theme_mod( 'mde_compare_col_2', 'Zagora' ),
    get_theme_mod( 'mde_compare_col_3', 'Erg Chigaga' ),
);
?>
<section data-tpm9-part="comparison" class="tp-section tp-section--sand" aria-labelledby="tp-compare-title">
    <div class="tp-container">
        <?php
        tpm9_section_head( array(
            'kicker' => tpm9_mod( 'mde_comparison_kicker' ),
            'title'  => tpm9_mod( 'mde_comparison_title' ),
            'intro'  => tpm9_mod( 'mde_comparison_intro' ),
            'id'     => 'tp-compare-title',
        ) );
        ?>
        <?php echo tpm9_comparison_table_html( $tpm9_rows, $tpm9_cols ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?>
    </div>
</section>
