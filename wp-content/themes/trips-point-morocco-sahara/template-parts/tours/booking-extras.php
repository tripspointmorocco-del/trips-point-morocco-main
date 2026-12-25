<?php
/** Where to stay and extras inside the booking form. */
defined( 'ABSPATH' ) || exit;

$extras   = tpm9_tour_extras( $args['id'] );
$currency = $args['currency'];
if ( $extras['stays'] ) : ?>
    <fieldset class="tpm92-extras">
        <legend><?php echo esc_html( get_theme_mod( 'mde_label_accommodation_choice', __( 'Accommodation', 'mde' ) ) ); ?></legend>
        <?php $first = true; foreach ( $extras['stays'] as $name => $price ) : ?>
            <label class="tpm92-option">
                <input type="radio" name="camp" value="<?php echo esc_attr( $name ); ?>"<?php echo $first ? ' checked' : ''; ?><?php if ( $price > 0 ) : ?> data-extra-price="<?php echo esc_attr( (string) $price ); ?>"<?php endif; ?>>
                <span><?php echo esc_html( $name ); ?></span>
                <strong><?php echo esc_html( $price > 0 ? '+' . tpm92_money( $price, $currency ) : get_theme_mod( 'mde_label_included', __( 'Included', 'mde' ) ) ); ?></strong>
            </label>
        <?php $first = false; endforeach; ?>
    </fieldset>
<?php endif;
if ( $extras['activities'] ) : ?>
    <fieldset class="tpm92-extras">
        <legend><?php echo esc_html( get_theme_mod( 'mde_label_extra_activities', __( 'Extras', 'mde' ) ) ); ?></legend>
        <?php foreach ( $extras['activities'] as $name => $price ) : ?>
            <label class="tpm92-option">
                <input type="checkbox" name="activities[]" value="<?php echo esc_attr( $name ); ?>" data-extra-price="<?php echo esc_attr( (string) $price ); ?>">
                <span><?php echo esc_html( $name ); ?></span>
                <strong>+<?php echo esc_html( tpm92_money( $price, $currency ) ); ?></strong>
            </label>
        <?php endforeach; ?>
    </fieldset>
<?php endif;
if ( array_filter( $extras['stays'] ) || $extras['activities'] ) : ?>
    <p class="tpm92-extras__note"><?php echo esc_html( get_theme_mod( 'mde_label_extras_note', __( 'Extra prices are per person.', 'mde' ) ) ); ?></p>
<?php endif;
