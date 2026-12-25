<?php
/** Body of the booking request page. The choices arrive in the address; nothing there is trusted for prices. */
defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only display of the visitor's own choices.
$id       = absint( $_GET['tour_id'] ?? 0 );
$adults   = max( 1, absint( $_GET['adults'] ?? 1 ) );
$date     = sanitize_text_field( wp_unslash( $_GET['date'] ?? '' ) );
$language = sanitize_text_field( wp_unslash( $_GET['language'] ?? '' ) );
$choices  = wp_unslash( $_GET );
// phpcs:enable

$check = function_exists( 'tpmtours3_availability' ) ? tpmtours3_availability( $id, $date, $adults ) : array( false, 0, __( 'Online booking is paused.', 'mde' ) );
?>
<main id="main" class="tp-container tpm9-request">
    <h1><?php echo esc_html( get_theme_mod( 'mde_label_request_title', __( 'Your booking request', 'mde' ) ) ); ?></h1>
    <?php if ( ! $check[0] ) : ?>
        <p><?php echo esc_html( $check[2] ); ?></p>
        <p><a class="tp-btn tp-btn--primary" href="<?php echo esc_url( $id && 'publish' === get_post_status( $id ) ? get_permalink( $id ) . '#book' : home_url( '/tours/' ) ); ?>"><?php esc_html_e( 'Choose your trip again', 'mde' ); ?></a></p>
    <?php else :
        $currency   = strtoupper( (string) tpm92_meta( $id, 'currency', 'EUR' ) );
        $extras     = tpm9_chosen_extras( $id, $choices );
        // Nothing is posted yet, so the plugin's subtotal is the tour price alone.
        $tour_price = tpmtours3_booking_subtotal( $id, $adults, 0, 0 );
        $total      = $tour_price + $adults * array_sum( $extras );
        $has_camp   = tpm9_tour_extras( $id )['camp'] > 0;
        $luxury     = $has_camp && 'luxury' === ( $choices['camp'] ?? '' );
        ?>
        <div class="tpm9-request__layout">
            <aside class="tpm9-request__summary" aria-labelledby="tpm9-summary-title">
                <?php
                $photos = function_exists( 'tpm92_gallery' ) ? array_values( array_filter( tpm92_gallery( $id ), 'wp_attachment_is_image' ) ) : array();
                if ( $photos ) {
                    echo wp_get_attachment_image( $photos[0], 'medium_large', false, array( 'alt' => '', 'sizes' => '(min-width: 900px) 23rem, 100vw' ) );
                }
                ?>
                <div class="tpm9-request__trip">
                <h2 id="tpm9-summary-title"><?php echo esc_html( get_the_title( $id ) ); ?></h2>
                <dl>
                    <div><dt><?php esc_html_e( 'Date', 'mde' ); ?></dt><dd><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $date ) ) ); ?></dd></div>
                    <?php if ( $language ) : ?>
                        <div><dt><?php esc_html_e( 'Guide language', 'mde' ); ?></dt><dd><?php echo esc_html( $language ); ?></dd></div>
                    <?php endif; ?>
                    <div><dt><?php esc_html_e( 'Travellers', 'mde' ); ?></dt><dd><?php echo esc_html( (string) $adults ); ?></dd></div>
                    <?php if ( $has_camp && ! $luxury ) : ?>
                        <div><dt><?php echo esc_html( get_theme_mod( 'mde_label_camp_standard', __( 'Standard desert camp', 'mde' ) ) ); ?></dt><dd><?php echo esc_html( get_theme_mod( 'mde_label_included', __( 'Included', 'mde' ) ) ); ?></dd></div>
                    <?php endif; ?>
                    <div><dt><?php esc_html_e( 'Tour price', 'mde' ); ?></dt><dd><?php echo esc_html( tpm92_money( $tour_price, $currency ) ); ?></dd></div>
                    <?php foreach ( $extras as $name => $price ) : ?>
                        <div><dt><?php echo esc_html( $name . ' × ' . $adults ); ?></dt><dd><?php echo esc_html( tpm92_money( $price * $adults, $currency ) ); ?></dd></div>
                    <?php endforeach; ?>
                    <div data-discount-row hidden><dt><?php echo esc_html( get_theme_mod( 'mde_label_discount', __( 'Discount', 'mde' ) ) ); ?></dt><dd data-discount></dd></div>
                    <div class="is-total"><dt><?php echo esc_html( get_theme_mod( 'mde_label_total', __( 'Estimated total', 'mde' ) ) ); ?></dt><dd data-total><?php echo esc_html( tpm92_money( $total, $currency ) ); ?></dd></div>
                </dl>
                <a class="tpm9-request__change" href="<?php echo esc_url( get_permalink( $id ) . '#book' ); ?>"><?php esc_html_e( 'Change your trip', 'mde' ); ?></a>
                </div>
            </aside>

            <form class="tp-form tpm9-request__form" data-request-form data-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-currency="<?php echo esc_attr( $currency ); ?>" data-total="<?php echo esc_attr( (string) $total ); ?>">
                <input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'tpmtours3_booking' ) ); ?>">
                <input type="hidden" name="tour_id" value="<?php echo esc_attr( (string) $id ); ?>">
                <input type="hidden" name="tour_type" value="<?php echo esc_attr( sanitize_text_field( $choices['tour_type'] ?? '' ) ); ?>">
                <input type="hidden" name="date" value="<?php echo esc_attr( $date ); ?>">
                <input type="hidden" name="language" value="<?php echo esc_attr( $language ); ?>">
                <input type="hidden" name="adults" value="<?php echo esc_attr( (string) $adults ); ?>">
                <input type="hidden" name="payment_choice" value="pay_later">
                <?php if ( $luxury ) : ?>
                    <input type="hidden" name="camp" value="luxury">
                <?php endif; ?>
                <?php foreach ( array_keys( array_intersect_key( $extras, tpm9_tour_extras( $id )['activities'] ) ) as $name ) : ?>
                    <input type="hidden" name="activities[]" value="<?php echo esc_attr( $name ); ?>">
                <?php endforeach; ?>
                <input class="tpm92-hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">

                <h2><?php echo esc_html( get_theme_mod( 'mde_label_your_details', __( 'Your details', 'mde' ) ) ); ?></h2>
                <div class="tp-field">
                    <label for="tpm9-name"><?php echo esc_html( get_theme_mod( 'mde_label_name', __( 'Full name', 'mde' ) ) ); ?></label>
                    <input id="tpm9-name" type="text" name="name" autocomplete="name" required>
                </div>
                <div class="tp-field" data-half>
                    <label for="tpm9-email"><?php echo esc_html( get_theme_mod( 'mde_label_email', __( 'Email', 'mde' ) ) ); ?></label>
                    <input id="tpm9-email" type="email" name="email" autocomplete="email" required>
                </div>
                <div class="tp-field" data-half>
                    <label for="tpm9-phone"><?php echo esc_html( get_theme_mod( 'mde_label_phone', __( 'Phone or WhatsApp', 'mde' ) ) ); ?></label>
                    <input id="tpm9-phone" type="tel" name="phone" autocomplete="tel" required>
                </div>
                <label class="tp-check">
                    <input type="checkbox" name="hotel_pickup" value="1" data-pickup-toggle>
                    <span><?php echo esc_html( get_theme_mod( 'mde_label_hotel_pickup', __( 'I need hotel pickup', 'mde' ) ) ); ?></span>
                </label>
                <div class="tp-field" data-pickup-extra hidden>
                    <label for="tpm9-pickup"><?php echo esc_html( get_theme_mod( 'mde_label_pickup_location', __( 'Hotel or pickup address', 'mde' ) ) ); ?></label>
                    <input id="tpm9-pickup" type="text" name="pickup_location" autocomplete="street-address">
                </div>
                <div class="tp-field">
                    <label for="tpm9-requests"><?php echo esc_html( get_theme_mod( 'mde_label_special_requests', __( 'Special requests (optional)', 'mde' ) ) ); ?></label>
                    <textarea id="tpm9-requests" name="special_requests" rows="4"></textarea>
                </div>
                <?php if ( '' !== trim( (string) get_option( 'tpmtours3_coupon_codes', '' ) ) ) : ?>
                    <div class="tp-field">
                        <label for="tpm9-coupon"><?php echo esc_html( get_theme_mod( 'mde_label_coupon', __( 'Coupon code', 'mde' ) ) ); ?></label>
                        <div class="tpm9-request__coupon">
                            <input id="tpm9-coupon" type="text" name="coupon" autocomplete="off">
                            <button type="button" class="tp-btn tp-btn--outline" data-coupon-check><?php echo esc_html( get_theme_mod( 'mde_label_apply_coupon', __( 'Apply', 'mde' ) ) ); ?></button>
                        </div>
                    </div>
                <?php endif; ?>

                <p class="tpm92-message" data-message role="status" data-sending="<?php esc_attr_e( 'Sending your request…', 'mde' ); ?>" data-failed="<?php esc_attr_e( 'Your request was not sent. Try again, or message us on WhatsApp.', 'mde' ); ?>" data-unknown="<?php esc_attr_e( 'We could not confirm that your request arrived. Check your email before you send it again, or message us on WhatsApp.', 'mde' ); ?>" data-coupon-failed="<?php esc_attr_e( 'We could not check that code. Try again.', 'mde' ); ?>" data-reference="<?php esc_attr_e( 'Your reference:', 'mde' ); ?>"></p>
                <button type="submit" class="tp-btn tp-btn--primary tp-btn--lg tp-btn--block"><?php echo esc_html( get_theme_mod( 'mde_label_send_request', __( 'Send booking request', 'mde' ) ) ); ?></button>
                <p class="tpm92-helper"><?php echo tpm9_icon( 'shield', 16 ); // phpcs:ignore ?><?php echo esc_html( get_theme_mod( 'mde_label_review_before_payment', __( 'No payment yet. You review the booking before paying.', 'mde' ) ) ); ?></p>
                <?php tpm9_booking_popup_trigger(); ?>
                <noscript><p class="tpm92-message is-error"><?php esc_html_e( 'Sending this form needs JavaScript. Please contact us instead.', 'mde' ); ?></p></noscript>
            </form>
        </div>
        <?php tpm9_booking_popup_dialog(); ?>
    <?php endif; ?>
</main>
