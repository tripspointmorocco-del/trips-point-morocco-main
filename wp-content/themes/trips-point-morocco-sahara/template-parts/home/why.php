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
$tpm9_items = $args['items'] ?? array();
for ( $tpm9_i = 1; ! isset( $args['items'] ) && $tpm9_i <= 4; $tpm9_i++ ) {
    $tpm9_title = trim( (string) tpm9_mod( 'mde_why_' . $tpm9_i . '_title' ) );
    if ( '' !== $tpm9_title ) {
        $tpm9_items[] = array(
            'title'  => $tpm9_title,
            'text'   => trim( (string) tpm9_mod( 'mde_why_' . $tpm9_i . '_text' ) ),
            'metric' => trim( (string) get_theme_mod( 'mde_why_' . $tpm9_i . '_metric', '' ) ),
            'icon'   => $tpm9_icons[ $tpm9_i - 1 ],
        );
    }
}
// No reasons, no section: a heading over an empty list says nothing.
if ( ! $tpm9_items ) {
    return;
}
?>
<section data-tpm9-part="why" class="tp-section tp-section--night" aria-labelledby="tp-why-title">
    <div class="tp-container tp-why">
        <?php
        tpm9_section_head( array(
            'kicker' => $args['kicker'] ?? tpm9_mod( 'mde_why_kicker' ),
            'title'  => $args['title'] ?? tpm9_mod( 'mde_why_title' ),
            'intro'  => $args['intro'] ?? tpm9_mod( 'mde_why_intro' ),
            'id'     => 'tp-why-title',
            'class'  => 'tp-why__head',
        ) );
        ?>
        <ul class="tp-why__list" data-reveal-group>
            <?php foreach ( $tpm9_items as $tpm9_item ) : ?>
                <li class="tp-why__item">
                    <?php if ( $tpm9_item['metric'] ) : ?>
                        <strong class="tp-why__metric"><?php echo esc_html( $tpm9_item['metric'] ); ?></strong>
                    <?php else : ?>
                        <span class="tp-why__icon"><?php echo tpm9_icon( $tpm9_item['icon'], 26 ); // phpcs:ignore ?></span>
                    <?php endif; ?>
                    <h3><?php echo esc_html( $tpm9_item['title'] ); ?></h3>
                    <?php if ( '' !== $tpm9_item['text'] ) : ?>
                        <p><?php echo esc_html( $tpm9_item['text'] ); ?></p>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
