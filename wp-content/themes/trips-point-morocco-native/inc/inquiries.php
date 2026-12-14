<?php
/**
 * Plugin-free tour and contact inquiries.
 *
 * @package TripsPoint
 */

defined( 'ABSPATH' ) || exit;

function tpm_native_inquiry_copy() {
    return array(
        'heading'    => __( 'Ask about this tour', 'trips-point-morocco-native' ),
        'date'       => __( 'Preferred tour date', 'trips-point-morocco-native' ),
        'language'   => __( 'Guide language', 'trips-point-morocco-native' ),
        'travellers' => __( 'Travellers', 'trips-point-morocco-native' ),
        'estimate'   => __( 'Estimated total', 'trips-point-morocco-native' ),
        'name'       => __( 'Full name', 'trips-point-morocco-native' ),
        'email'      => __( 'Email', 'trips-point-morocco-native' ),
        'phone'      => __( 'Phone or WhatsApp (optional)', 'trips-point-morocco-native' ),
        'message'    => __( 'Trip details or questions', 'trips-point-morocco-native' ),
        'submit'     => __( 'Send inquiry', 'trips-point-morocco-native' ),
        'hint'       => __( 'Our team will confirm your options by email.', 'trips-point-morocco-native' ),
        'sent'       => __( 'Your inquiry was sent. We’ll reply by email.', 'trips-point-morocco-native' ),
        'invalid'    => __( 'Please check the form and try again.', 'trips-point-morocco-native' ),
        'wait'       => __( 'Please wait a minute before sending another inquiry.', 'trips-point-morocco-native' ),
        'error'      => __( 'Email is unavailable right now. Please try again or contact us on WhatsApp.', 'trips-point-morocco-native' ),
    );
}

function tpm_native_inquiry_label( $key ) {
    return get_theme_mod( 'tpm_inquiry_' . $key, tpm_native_inquiry_copy()[ $key ] );
}

function tpm_native_request_value( $source, $key ) {
    return isset( $source[ $key ] ) && is_string( $source[ $key ] ) ? wp_unslash( $source[ $key ] ) : '';
}

function tpm_native_inquiry_form( $post_id, $languages = array() ) {
    $tour = 'tour' === get_post_type( $post_id );
    $id = wp_unique_id( 'tpm-form-' );
    $status = sanitize_key( tpm_native_request_value( $_GET, 'inquiry' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
    $fields = array(
        'name' => array( 'text', 'name', 120, true ),
        'email' => array( 'email', 'email', 254, true ),
        'phone' => array( 'tel', 'tel', 50, false ),
    );
    ?>
    <form class="tpm92-form tp-form tpm-native-inquiry" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="inquiry">
        <?php if ( $tour ) : ?><h2><?php echo esc_html( tpm_native_inquiry_label( 'heading' ) ); ?></h2><?php endif; ?>
        <?php if ( in_array( $status, array( 'sent', 'invalid', 'wait', 'error' ), true ) ) : ?>
            <p class="tpm92-message is-info" role="status"><?php echo esc_html( tpm_native_inquiry_label( $status ) ); ?></p>
        <?php endif; ?>
        <input type="hidden" name="action" value="tpm_native_inquiry">
        <input type="hidden" name="return_id" value="<?php echo esc_attr( (string) $post_id ); ?>">
        <?php wp_nonce_field( 'tpm_native_inquiry_' . $post_id, '_tpm_inquiry_nonce', false ); ?>
        <div hidden aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
        <?php if ( $tour ) : ?>
            <div class="tpm92-form-grid">
                <div class="tp-field">
                    <label for="<?php echo esc_attr( $id . '-date' ); ?>"><?php echo esc_html( tpm_native_inquiry_label( 'date' ) ); ?></label>
                    <input id="<?php echo esc_attr( $id . '-date' ); ?>" type="date" name="date" min="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" required>
                </div>
                <div class="tp-field">
                    <label for="tpm-inquiry-travellers"><?php echo esc_html( tpm_native_inquiry_label( 'travellers' ) ); ?></label>
                    <input id="tpm-inquiry-travellers" type="number" name="travellers" min="1" max="100" value="1" required>
                </div>
            </div>
            <?php if ( $languages ) : ?>
                <div class="tp-field">
                    <label for="<?php echo esc_attr( $id . '-language' ); ?>"><?php echo esc_html( tpm_native_inquiry_label( 'language' ) ); ?></label>
                    <select id="<?php echo esc_attr( $id . '-language' ); ?>" name="language">
                        <?php foreach ( $languages as $language ) : ?><option><?php echo esc_html( $language ); ?></option><?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <?php $price = tpm9_price_number( tpm9_tour_meta( $post_id, 'price' ) ); ?>
            <?php if ( $price > 0 ) : ?>
                <div class="tpm92-summary"><div class="is-total">
                    <span><?php echo esc_html( tpm_native_inquiry_label( 'estimate' ) ); ?></span>
                    <output data-inquiry-total aria-live="polite"><?php echo esc_html( tpm9_money( $price, tpm9_tour_meta( $post_id, 'currency', 'EUR' ) ) ); ?></output>
                </div></div>
            <?php endif; ?>
        <?php endif; ?>
        <?php foreach ( $fields as $key => $field ) : ?>
            <div class="tp-field">
                <label for="<?php echo esc_attr( $id . '-' . $key ); ?>"><?php echo esc_html( tpm_native_inquiry_label( $key ) ); ?></label>
                <input id="<?php echo esc_attr( $id . '-' . $key ); ?>" name="<?php echo esc_attr( $key ); ?>" type="<?php echo esc_attr( $field[0] ); ?>" autocomplete="<?php echo esc_attr( $field[1] ); ?>" maxlength="<?php echo esc_attr( (string) $field[2] ); ?>" <?php if ( $field[3] ) { echo 'required'; } ?>>
            </div>
        <?php endforeach; ?>
        <div class="tp-field">
            <label for="<?php echo esc_attr( $id . '-message' ); ?>"><?php echo esc_html( tpm_native_inquiry_label( 'message' ) ); ?></label>
            <textarea id="<?php echo esc_attr( $id . '-message' ); ?>" name="message" rows="4" maxlength="3000" <?php if ( ! $tour ) { echo 'required'; } ?>></textarea>
        </div>
        <button class="tp-btn tp-btn--primary tp-btn--lg tp-btn--block" type="submit"><?php echo esc_html( tpm_native_inquiry_label( 'submit' ) ); ?></button>
        <p class="tpm92-helper"><?php echo esc_html( tpm_native_inquiry_label( 'hint' ) ); ?></p>
    </form>
    <?php
}

function tpm_native_inquiry_redirect( $post, $status ) {
    $url = $post ? get_permalink( $post ) : home_url( '/' );
    wp_safe_redirect( add_query_arg( 'inquiry', $status, $url ) . '#inquiry', 303 );
    exit;
}

function tpm_native_handle_inquiry() {
    $return_id = absint( tpm_native_request_value( $_POST, 'return_id' ) );
    $post = $return_id ? get_post( $return_id ) : null;
    if ( ! $post || 'publish' !== $post->post_status || '' !== $post->post_password || ! in_array( $post->post_type, array( 'tour', 'page' ), true ) ) {
        tpm_native_inquiry_redirect( null, 'invalid' );
    }
    if ( ! wp_verify_nonce( tpm_native_request_value( $_POST, '_tpm_inquiry_nonce' ), 'tpm_native_inquiry_' . $post->ID ) || '' !== tpm_native_request_value( $_POST, 'website' ) ) {
        tpm_native_inquiry_redirect( $post, 'invalid' );
    }

    $name = sanitize_text_field( tpm_native_request_value( $_POST, 'name' ) );
    $email = sanitize_email( tpm_native_request_value( $_POST, 'email' ) );
    $phone = sanitize_text_field( tpm_native_request_value( $_POST, 'phone' ) );
    $message = sanitize_textarea_field( tpm_native_request_value( $_POST, 'message' ) );
    $tour = 'tour' === $post->post_type;
    if ( '' === $name || strlen( $name ) > 480 || ! is_email( $email ) || strlen( $email ) > 254 || strlen( $phone ) > 200 || strlen( $message ) > 12000 || ( ! $tour && '' === $message ) ) {
        tpm_native_inquiry_redirect( $post, 'invalid' );
    }
    $details = '';
    if ( $tour ) {
        $date = sanitize_text_field( tpm_native_request_value( $_POST, 'date' ) );
        $parsed = preg_match( '/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $date ) ? DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() ) : false;
        $travellers = filter_var( tpm_native_request_value( $_POST, 'travellers' ), FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1, 'max_range' => 100 ) ) );
        if ( ! $parsed || $parsed->format( 'Y-m-d' ) !== $date || $date < wp_date( 'Y-m-d' ) || false === $travellers ) {
            tpm_native_inquiry_redirect( $post, 'invalid' );
        }
        $language = sanitize_text_field( tpm_native_request_value( $_POST, 'language' ) );
        $languages = array_map( 'trim', preg_split( '/[,|]/', (string) tpm9_tour_meta( $post->ID, 'languages' ) ) );
        if ( ! in_array( $language, $languages, true ) ) {
            $language = '';
        }
        $details = sprintf( "%s: %s\n%s: %d\n%s: %s\n", tpm_native_inquiry_label( 'date' ), $date, tpm_native_inquiry_label( 'travellers' ), $travellers, tpm_native_inquiry_label( 'language' ), $language );
    }
    $address = sanitize_text_field( tpm_native_request_value( $_SERVER, 'REMOTE_ADDR' ) );
    $rate_key = 'tpm_inquiry_' . substr( wp_hash( $address . '|' . strtolower( $email ) ), 0, 32 );
    if ( get_transient( $rate_key ) ) {
        tpm_native_inquiry_redirect( $post, 'wait' );
    }
    set_transient( $rate_key, 1, MINUTE_IN_SECONDS );

    $subject = sprintf(
        /* translators: %s: page or tour title. */
        __( 'Website inquiry: %s', 'trips-point-morocco-native' ),
        sanitize_text_field( html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ) )
    );
    $body = sprintf( "%s\n%s: %s\n%s: %s\n%s: %s\n%s\n%s", get_permalink( $post ), tpm_native_inquiry_label( 'name' ), $name, tpm_native_inquiry_label( 'email' ), $email, tpm_native_inquiry_label( 'phone' ), $phone, $details, $message );
    $recipient = sanitize_email( get_theme_mod( 'tpm_inquiry_recipient' ) ) ?: tpm9_email();
    $sent = is_email( $recipient ) && wp_mail( $recipient, $subject, $body, array( 'Reply-To: ' . $email ) );
    if ( ! $sent ) {
        delete_transient( $rate_key );
    }
    tpm_native_inquiry_redirect( $post, $sent ? 'sent' : 'error' );
}
add_action( 'admin_post_tpm_native_inquiry', 'tpm_native_handle_inquiry' );
add_action( 'admin_post_nopriv_tpm_native_inquiry', 'tpm_native_handle_inquiry' );

function tpm_native_contact_shortcode() {
    $post_id = get_queried_object_id();
    if ( ! is_page() || post_password_required( $post_id ) ) {
        return '';
    }
    ob_start();
    tpm_native_inquiry_form( $post_id );
    return ob_get_clean();
}
add_shortcode( 'tpm_contact_form', 'tpm_native_contact_shortcode' );
add_shortcode( 'mde_booking_form', 'tpm_native_contact_shortcode' );
