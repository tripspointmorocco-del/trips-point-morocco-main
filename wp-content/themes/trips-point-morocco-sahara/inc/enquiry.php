<?php
/**
 * [tpm_enquiry] — enquiry form that drafts a WhatsApp message.
 *
 *   [tpm_enquiry]              question form (Contact page)
 *   [tpm_enquiry type="plan"]  trip-planning form (Plan your trip page)
 *
 * Nothing is stored or sent by the site: the visitor reviews the draft in
 * WhatsApp and sends it there. The number is Customizer → Contact → WhatsApp.
 * Without a WhatsApp number the shortcode shows the contact email instead.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * WhatsApp number in a readable form: +212 688 878 684.
 *
 * @param string $chat_url wa.me URL.
 * @return string
 */
function tpm9_enquiry_display_number( $chat_url ) {
    $digits = preg_replace( '/\D+/', '', (string) wp_parse_url( $chat_url, PHP_URL_PATH ) );
    if ( 0 === strpos( $digits, '212' ) && 12 === strlen( $digits ) ) {
        return '+212 ' . implode( ' ', str_split( substr( $digits, 3 ), 3 ) );
    }
    return '+' . $digits;
}

/**
 * Render the enquiry form.
 *
 * @param array|string $atts Shortcode attributes.
 * @return string
 */
function tpm9_enquiry_shortcode( $atts ) {
    $atts = shortcode_atts( array( 'type' => 'contact' ), $atts, 'tpm_enquiry' );
    $plan = 'plan' === $atts['type'];
    $chat = tpm9_whatsapp_chat_url();
    $title = $plan ? __( 'Build your Morocco itinerary', 'mde' ) : __( 'Talk to our team', 'mde' );

    if ( ! $chat ) {
        $email = tpm9_email();
        return '<div class="tpm-enquiry"><h2>' . esc_html( $title ) . '</h2><p>'
            . esc_html__( 'Write to us and we will reply with availability, prices and the next steps.', 'mde' )
            . ( $email ? ' <a href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a>' : '' )
            . '</p></div>';
    }

    wp_enqueue_script( 'tpm9-enquiry', TPM9_THEME_URI . '/assets/js/enquiry.js', array(), TPM9_THEME_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );

    ob_start();
    ?>
    <div class="tpm-enquiry">
        <h2><?php echo esc_html( $title ); ?></h2>
        <?php if ( $plan ) : ?>
            <p><?php esc_html_e( 'Tell us where you want to start and how many days you have. Include the places you would like to visit, your pace and any accommodation preferences.', 'mde' ); ?></p>
        <?php else : ?>
            <p>
                <?php esc_html_e( 'Ask about a tour, pickup location, availability or cancellation terms. Reach Trips Point Morocco on WhatsApp at', 'mde' ); ?>
                <a href="<?php echo esc_url( $chat ); ?>"><?php echo esc_html( tpm9_enquiry_display_number( $chat ) ); ?></a>.
            </p>
        <?php endif; ?>
        <form data-tpm-enquiry action="<?php echo esc_url( $chat ); ?>" method="get">
            <?php if ( $plan ) : ?>
                <label><?php esc_html_e( 'Starting city', 'mde' ); ?><input data-field="<?php esc_attr_e( 'Starting city', 'mde' ); ?>" required maxlength="80" placeholder="<?php esc_attr_e( 'Marrakech, Fes…', 'mde' ); ?>"></label>
                <label><?php esc_html_e( 'Travel dates or trip length', 'mde' ); ?><input data-field="<?php esc_attr_e( 'When', 'mde' ); ?>" required maxlength="80" placeholder="<?php esc_attr_e( '3 days in April', 'mde' ); ?>"></label>
                <label><?php esc_html_e( 'Travellers', 'mde' ); ?><input data-field="<?php esc_attr_e( 'Travellers', 'mde' ); ?>" required type="number" min="1" value="2"></label>
            <?php endif; ?>
            <label><?php echo esc_html( $plan ? __( 'Places and preferences', 'mde' ) : __( 'Your question', 'mde' ) ); ?><textarea name="text" rows="4" maxlength="800" required></textarea></label>
            <p><?php esc_html_e( 'WhatsApp will open with your draft. Review it and press Send there. This does not confirm a booking.', 'mde' ); ?></p>
            <button type="submit" class="tp-btn tp-btn--primary"><?php esc_html_e( 'Continue to WhatsApp', 'mde' ); ?></button>
        </form>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode( 'tpm_enquiry', 'tpm9_enquiry_shortcode' );
