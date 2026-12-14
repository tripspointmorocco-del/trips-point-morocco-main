<?php
/**
 * Homepage section: reasons to book direct.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$tpm9_icons = array( 'shield', 'star', 'money', 'whatsapp' );
?>
<section class="tp-section tp-section--night" aria-labelledby="tp-why-title">
    <div class="tp-container tp-why">
        <?php
        tpm9_section_head( array(
            'kicker' => tpm9_mod( 'mde_why_kicker' ),
            'title'  => tpm9_mod( 'mde_why_title' ),
            'intro'  => tpm9_mod( 'mde_why_intro' ),
            'id'     => 'tp-why-title',
            'class'  => 'tp-why__head',
        ) );
        ?>
        <ul class="tp-why__list" data-reveal-group>
            <?php for ( $tpm9_i = 1; $tpm9_i <= 4; $tpm9_i++ ) : ?>
                <?php
                $tpm9_title = tpm9_mod( 'mde_why_' . $tpm9_i . '_title' );
                if ( '' === trim( $tpm9_title ) ) {
                    continue;
                }
                $tpm9_metric = trim( (string) get_theme_mod( 'mde_why_' . $tpm9_i . '_metric', '' ) );
                ?>
                <li class="tp-why__item">
                    <?php if ( $tpm9_metric ) : ?>
                        <strong class="tp-why__metric"><?php echo esc_html( $tpm9_metric ); ?></strong>
                    <?php else : ?>
                        <span class="tp-why__icon"><?php echo tpm9_icon( $tpm9_icons[ $tpm9_i - 1 ], 26 ); // phpcs:ignore ?></span>
                    <?php endif; ?>
                    <h3><?php echo esc_html( $tpm9_title ); ?></h3>
                    <p><?php echo esc_html( tpm9_mod( 'mde_why_' . $tpm9_i . '_text' ) ); ?></p>
                </li>
            <?php endfor; ?>
        </ul>
    </div>
</section>
