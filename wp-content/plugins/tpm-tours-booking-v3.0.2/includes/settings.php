<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

function tpmtours3_settings_menu() {
    add_submenu_page( 'edit.php?post_type=mde_tour', __( 'Booking Settings', 'tpm-tours' ), __( 'Booking Settings', 'tpm-tours' ), 'manage_options', 'tpmtours3-settings', 'tpmtours3_settings_page' );
    add_submenu_page( 'edit.php?post_type=mde_tour', __( 'Demo Setup', 'tpm-tours' ), __( 'Demo Setup', 'tpm-tours' ), 'manage_options', 'tpmtours3-demo', 'tpmtours3_demo_page' );
}
add_action( 'admin_menu', 'tpmtours3_settings_menu' );

function tpmtours3_register_settings() {
    register_setting( 'tpmtours3_settings', 'tpmtours3_booking_email', array( 'sanitize_callback' => 'sanitize_email' ) );
    register_setting( 'tpmtours3_settings', 'tpmtours3_hold_minutes', array( 'sanitize_callback' => 'absint', 'default' => 30 ) );
    register_setting( 'tpmtours3_settings', 'tpmtours3_coupon_codes', array( 'sanitize_callback' => 'sanitize_textarea_field' ) );
    register_setting( 'tpmtours3_settings', 'tpmtours3_woocommerce_mode', array( 'sanitize_callback' => 'sanitize_key', 'default' => 'auto' ) );
    register_setting( 'tpmtours3_settings', 'tpmtours3_review_labels', array( 'sanitize_callback' => 'sanitize_textarea_field' ) );
}
add_action( 'admin_init', 'tpmtours3_register_settings' );

function tpmtours3_settings_page() {
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    ?>
    <div class="wrap"><h1><?php esc_html_e( 'Tour Booking Settings', 'tpm-tours' ); ?></h1>
    <form method="post" action="options.php"><?php settings_fields( 'tpmtours3_settings' ); ?>
      <table class="form-table" role="presentation">
        <tr><th><label for="tpmtours3_booking_email"><?php esc_html_e('Booking notification email','tpm-tours'); ?></label></th><td><input class="regular-text" type="email" id="tpmtours3_booking_email" name="tpmtours3_booking_email" value="<?php echo esc_attr( get_option('tpmtours3_booking_email', get_option('admin_email')) ); ?>"></td></tr>
        <tr><th><label for="tpmtours3_hold_minutes"><?php esc_html_e('Pending booking hold (minutes)','tpm-tours'); ?></label></th><td><input type="number" min="5" max="180" id="tpmtours3_hold_minutes" name="tpmtours3_hold_minutes" value="<?php echo esc_attr( get_option('tpmtours3_hold_minutes',30) ); ?>"><p class="description"><?php esc_html_e('Bookings sent to online checkout but not paid stop holding places after this time. Booking requests and pay-later reservations keep their places until you cancel them.','tpm-tours'); ?></p></td></tr>
        <tr><th><label for="tpmtours3_woocommerce_mode"><?php esc_html_e('Checkout mode','tpm-tours'); ?></label></th><td><select id="tpmtours3_woocommerce_mode" name="tpmtours3_woocommerce_mode"><option value="auto" <?php selected(get_option('tpmtours3_woocommerce_mode','auto'),'auto'); ?>><?php esc_html_e('WooCommerce when available; otherwise booking request','tpm-tours'); ?></option><option value="request" <?php selected(get_option('tpmtours3_woocommerce_mode','auto'),'request'); ?>><?php esc_html_e('Booking request only','tpm-tours'); ?></option></select></td></tr>
        <tr><th><label for="tpmtours3_coupon_codes"><?php esc_html_e('Coupon codes','tpm-tours'); ?></label></th><td><textarea class="large-text code" rows="6" id="tpmtours3_coupon_codes" name="tpmtours3_coupon_codes" placeholder="SAHARA10:10&#10;WELCOME5:5"><?php echo esc_textarea( get_option('tpmtours3_coupon_codes','') ); ?></textarea><p class="description"><?php esc_html_e('One CODE:PERCENT per line. Leave empty to disable custom coupons.','tpm-tours'); ?></p></td></tr>
        <tr><th><label for="tpmtours3_review_labels"><?php esc_html_e('Review form labels','tpm-tours'); ?></label></th><td><textarea class="large-text" rows="7" id="tpmtours3_review_labels" name="tpmtours3_review_labels"><?php echo esc_textarea( get_option('tpmtours3_review_labels', "Your rating\nChoose…\n5 — Excellent\n4 — Very good\n3 — Good\n2 — Fair\n1 — Poor") ); ?></textarea><p class="description"><?php esc_html_e('One label per line, in order: field label, placeholder, then the 5, 4, 3, 2 and 1 star options.','tpm-tours'); ?></p></td></tr>
      </table><?php submit_button(); ?></form></div>
    <?php
}

function tpmtours3_demo_page() {
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    if ( isset($_POST['tpmtours3_demo_nonce']) && wp_verify_nonce( sanitize_text_field(wp_unslash($_POST['tpmtours3_demo_nonce'])), 'tpmtours3_demo' ) ) {
        $action = isset($_POST['demo_action']) ? sanitize_key(wp_unslash($_POST['demo_action'])) : '';
        if ( 'tours' === $action ) { tpmtours3_create_demo_tours(); }
        if ( 'blogs' === $action ) { tpmtours3_create_demo_blogs(); }
        if ( 'faq' === $action ) { tpmtours3_create_demo_faqs(); }
        echo '<div class="notice notice-success"><p>' . esc_html__('Missing demo content has been created without overwriting existing content.','tpm-tours') . '</p></div>';
    }
    ?>
    <div class="wrap"><h1><?php esc_html_e('Demo Setup','tpm-tours'); ?></h1><p><?php esc_html_e('Use these installers only for starter content. Existing tours/posts are not overwritten.','tpm-tours'); ?></p>
    <form method="post"><?php wp_nonce_field('tpmtours3_demo','tpmtours3_demo_nonce'); ?>
    <p><button class="button button-primary" name="demo_action" value="tours"><?php esc_html_e('Install missing demo tours','tpm-tours'); ?></button> <button class="button" name="demo_action" value="blogs"><?php esc_html_e('Install missing demo blogs','tpm-tours'); ?></button> <button class="button" name="demo_action" value="faq"><?php esc_html_e('Install missing FAQ','tpm-tours'); ?></button></p></form></div>
    <?php
}
