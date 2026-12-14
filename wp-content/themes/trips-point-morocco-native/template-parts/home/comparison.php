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
<section class="tp-section tp-section--sand" aria-labelledby="tp-compare-title">
    <div class="tp-container">
        <?php
        tpm9_section_head( array(
            'kicker' => tpm9_mod( 'mde_comparison_kicker' ),
            'title'  => tpm9_mod( 'mde_comparison_title' ),
            'intro'  => tpm9_mod( 'mde_comparison_intro' ),
            'id'     => 'tp-compare-title',
        ) );
        ?>
        <div class="tp-compare">
            <table class="tp-compare__table">
                <caption class="screen-reader-text"><?php echo esc_html( tpm9_mod( 'mde_comparison_title' ) ); ?></caption>
                <thead>
                    <tr>
                        <th scope="col"><?php echo esc_html( get_theme_mod( 'mde_comparison_feature_label', __( 'Compare', 'trips-point-morocco-native' ) ) ); ?></th>
                        <?php foreach ( $tpm9_cols as $tpm9_col ) : ?>
                            <th scope="col"><?php echo esc_html( $tpm9_col ); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $tpm9_rows as $tpm9_row ) : ?>
                        <tr>
                            <th scope="row"><?php echo esc_html( $tpm9_row[0] ?? '' ); ?></th>
                            <?php for ( $tpm9_c = 1; $tpm9_c <= 3; $tpm9_c++ ) : ?>
                                <td data-label="<?php echo esc_attr( $tpm9_cols[ $tpm9_c - 1 ] ); ?>"><?php echo esc_html( $tpm9_row[ $tpm9_c ] ?? '' ); ?></td>
                            <?php endfor; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
