<?php
/** Camp level and extra activities inside the booking form. */
defined( 'ABSPATH' ) || exit;

$extras   = tpm9_tour_extras( $args['id'] );
$currency = $args['currency'];
if ( $extras['camp'] > 0 ) : ?>
    <fieldset class="tpm92-extras">
        <legend><?php echo esc_html( get_theme_mod( 'mde_label_accommodation_choice', __( 'Accommodation', 'mde' ) ) ); ?></legend>
        <label class="tpm92-option">
            <input type="radio" name="camp" value="standard" checked>
            <span><?php echo esc_html( get_theme_mod( 'mde_label_camp_standard', __( 'Standard desert camp', 'mde' ) ) ); ?></span>
            <strong><?php echo esc_html( get_theme_mod( 'mde_label_included', __( 'Included', 'mde' ) ) ); ?></strong>
        </label>
        <label class="tpm92-option">
            <input type="radio" name="camp" value="luxury" data-extra-price="<?php echo esc_attr( (string) $extras['camp'] ); ?>">
            <span><?php echo esc_html( get_theme_mod( 'mde_label_camp_luxury', __( 'Luxury desert camp', 'mde' ) ) ); ?></span>
            <strong>+<?php echo esc_html( tpm92_money( $extras['camp'], $currency ) ); ?></strong>
        </label>
    </fieldset>
<?php endif;
if ( $extras['activities'] ) : ?>
    <fieldset class="tpm92-extras">
        <legend><?php echo esc_html( get_theme_mod( 'mde_label_extra_activities', __( 'Extra activities', 'mde' ) ) ); ?></legend>
        <?php foreach ( $extras['activities'] as $name => $price ) : ?>
            <label class="tpm92-option">
                <input type="checkbox" name="activities[]" value="<?php echo esc_attr( $name ); ?>" data-extra-price="<?php echo esc_attr( (string) $price ); ?>">
                <span><?php echo esc_html( $name ); ?></span>
                <strong>+<?php echo esc_html( tpm92_money( $price, $currency ) ); ?></strong>
            </label>
        <?php endforeach; ?>
    </fieldset>
<?php endif;
if ( $extras['camp'] > 0 || $extras['activities'] ) : ?>
    <p class="tpm92-extras__note"><?php echo esc_html( get_theme_mod( 'mde_label_extras_note', __( 'Extra prices are per person.', 'mde' ) ) ); ?></p>
<?php endif;
