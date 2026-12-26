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
 * The tour a visitor came from ("Request a quote" on a tour page links here with ?tour_id=).
 * Only a published, public tour qualifies; anything else leaves the planner generic.
 * The ID is public, so no personal data travels in the URL.
 *
 * @return array{title:string,url:string}|null
 */
function tpm9_enquiry_tour() {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display, nothing is saved.
    $id = isset( $_GET['tour_id'] ) ? absint( wp_unslash( $_GET['tour_id'] ) ) : 0;
    $post = $id ? get_post( $id ) : null;
    if ( ! $post || 'mde_tour' !== $post->post_type || 'publish' !== $post->post_status || '' !== $post->post_password ) {
        return null;
    }
    return array(
        'title' => html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' ),
        'url'   => get_permalink( $post ),
    );
}

// A planner URL with a tour in it is a per-tour variant: keep it out of search results.
add_filter( 'wp_robots', static function ( $robots ) {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    if ( is_page( array( 'plan-your-trip', 'trip-planner' ) ) && isset( $_GET['tour_id'] ) ) {
        $robots['noindex'] = true;
        $robots['follow']  = true;
        unset( $robots['index'] );
    }
    return $robots;
} );

/**
 * Render the enquiry form.
 *
 * @param array|string $atts Shortcode attributes.
 * @return string
 */
function tpm9_enquiry_shortcode( $atts ) {
    $atts = shortcode_atts( array( 'type' => 'contact', 'heading' => '1' ), $atts, 'tpm_enquiry' );
    $plan = 'plan' === $atts['type'];
    $chat = tpm9_whatsapp_chat_url();
    $title = tpm9_mod( $plan ? 'mde_plan_form_title' : 'mde_contact_form_title' );

    if ( ! $chat ) {
        $email = tpm9_email();
        $intro = tpm9_mod( $plan ? 'mde_plan_form_email_intro' : 'mde_contact_form_email_intro' );
        return '<div class="tpm-enquiry' . ( $plan ? ' tpm-enquiry--plan' : '' ) . '"><h2>' . esc_html( $title ) . '</h2><p>'
            . esc_html( $intro )
            . ( $email ? ' <a href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a>' : '' )
            . '</p></div>';
    }

    tpm9_enqueue_script( 'tpm9-enquiry', 'assets/js/enquiry.js' ); // version follows the file
    $tour = $plan ? tpm9_enquiry_tour() : null;

    ob_start();
    ?>
    <div class="tpm-enquiry<?php echo $plan ? ' tpm-enquiry--plan' : ''; ?>">
        <?php if ( '0' !== $atts['heading'] ) : ?>
            <h2><?php echo esc_html( $title ); ?></h2>
        <?php endif; ?>
        <?php if ( $plan ) : ?>
            <p><?php echo esc_html( tpm9_mod( 'mde_plan_form_intro' ) ); ?></p>
        <?php elseif ( '0' !== $atts['heading'] ) : ?>
            <p>
                <?php echo esc_html( tpm9_mod( 'mde_contact_form_intro' ) ); ?>
                <a href="<?php echo esc_url( $chat ); ?>"><?php echo esc_html( tpm9_enquiry_display_number( $chat ) ); ?></a>.
            </p>
        <?php endif; ?>
        <form data-tpm-enquiry action="<?php echo esc_url( $chat ); ?>" method="get">
            <?php if ( $tour ) : ?>
                <div class="tpm-enquiry__tour" data-tour-context>
                    <input type="hidden" data-field="<?php echo esc_attr( tpm9_mod( 'mde_plan_form_tour_draft' ) ); ?>" value="<?php echo esc_attr( $tour['title'] . ' (' . $tour['url'] . ')' ); ?>">
                    <p><?php echo esc_html( tpm9_mod( 'mde_plan_form_tour_intro' ) ); ?> <a href="<?php echo esc_url( $tour['url'] ); ?>"><strong><?php echo esc_html( $tour['title'] ); ?></strong></a></p>
                    <a class="tp-link" href="<?php echo esc_url( remove_query_arg( 'tour_id' ) ); ?>" data-tour-remove><?php echo esc_html( tpm9_mod( 'mde_plan_form_tour_remove' ) ); ?></a>
                </div>
            <?php endif; ?>
            <?php if ( $plan ) : ?>
                <label><?php echo esc_html( tpm9_mod( 'mde_plan_form_destinations_label' ) ); ?><input data-field="<?php echo esc_attr( tpm9_mod( 'mde_plan_form_destinations_draft' ) ); ?>" required maxlength="120" placeholder="<?php echo esc_attr( tpm9_mod( 'mde_plan_form_destinations_placeholder' ) ); ?>"></label>
                <div class="tpm-enquiry__row">
                    <?php if ( tpm9_form_shows( 'plan', 'duration' ) ) : ?><label><?php echo esc_html( tpm9_mod( 'mde_plan_form_duration_label' ) ); ?><input data-field="<?php echo esc_attr( tpm9_mod( 'mde_plan_form_duration_draft' ) ); ?>" maxlength="60" placeholder="<?php echo esc_attr( tpm9_mod( 'mde_plan_form_duration_placeholder' ) ); ?>"></label><?php endif; ?>
                    <?php if ( tpm9_form_shows( 'plan', 'budget' ) ) : ?><label><?php echo esc_html( tpm9_mod( 'mde_plan_form_budget_label' ) ); ?><input data-field="<?php echo esc_attr( tpm9_mod( 'mde_plan_form_budget_draft' ) ); ?>" maxlength="60" placeholder="<?php echo esc_attr( tpm9_mod( 'mde_plan_form_budget_placeholder' ) ); ?>"></label><?php endif; ?>
                </div>
                <div class="tpm-enquiry__row">
                    <?php if ( tpm9_form_shows( 'plan', 'date' ) ) : ?><label><?php echo esc_html( tpm9_mod( 'mde_plan_form_date_label' ) ); ?><input data-field="<?php echo esc_attr( tpm9_mod( 'mde_plan_form_date_draft' ) ); ?>" type="date" min="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>"></label><?php endif; ?>
                    <label><?php echo esc_html( tpm9_mod( 'mde_plan_form_guests_label' ) ); ?><input data-field="<?php echo esc_attr( tpm9_mod( 'mde_plan_form_guests_draft' ) ); ?>" required maxlength="80" placeholder="<?php echo esc_attr( tpm9_mod( 'mde_plan_form_guests_placeholder' ) ); ?>"></label>
                </div>
                <?php if ( tpm9_form_shows( 'plan', 'info' ) ) : ?><label><?php echo esc_html( tpm9_mod( 'mde_plan_form_info_label' ) ); ?><textarea name="text" data-draft="<?php echo esc_attr( tpm9_mod( 'mde_plan_form_info_draft' ) ); ?>" rows="2" maxlength="800" placeholder="<?php echo esc_attr( tpm9_mod( 'mde_plan_form_info_placeholder' ) ); ?>"></textarea></label><?php endif; ?>
                <div class="tpm-enquiry__row">
                    <label><?php echo esc_html( tpm9_mod( 'mde_plan_form_name_label' ) ); ?><input data-field="<?php echo esc_attr( tpm9_mod( 'mde_plan_form_name_draft' ) ); ?>" required maxlength="80" autocomplete="name" placeholder="<?php echo esc_attr( tpm9_mod( 'mde_plan_form_name_placeholder' ) ); ?>"></label>
                    <?php if ( tpm9_form_shows( 'plan', 'email' ) ) : ?><label><?php echo esc_html( tpm9_mod( 'mde_plan_form_email_label' ) ); ?><input data-field="<?php echo esc_attr( tpm9_mod( 'mde_plan_form_email_draft' ) ); ?>" type="email" maxlength="120" autocomplete="email" placeholder="<?php echo esc_attr( tpm9_mod( 'mde_plan_form_email_placeholder' ) ); ?>"></label><?php endif; ?>
                </div>
            <?php endif; ?>
            <?php if ( ! $plan ) : ?>
                <div class="tpm-enquiry__row">
                    <label><?php echo esc_html( tpm9_mod( 'mde_contact_form_name_label' ) ); ?><input data-field="<?php echo esc_attr( tpm9_mod( 'mde_contact_form_name_draft' ) ); ?>" required maxlength="80" autocomplete="name" placeholder="<?php echo esc_attr( tpm9_mod( 'mde_contact_form_name_placeholder' ) ); ?>"></label>
                    <?php if ( tpm9_form_shows( 'contact', 'email' ) ) : ?><label><?php echo esc_html( tpm9_mod( 'mde_contact_form_email_label' ) ); ?><input data-field="<?php echo esc_attr( tpm9_mod( 'mde_contact_form_email_draft' ) ); ?>" type="email" maxlength="120" autocomplete="email" placeholder="<?php echo esc_attr( tpm9_mod( 'mde_contact_form_email_placeholder' ) ); ?>"></label><?php endif; ?>
                </div>
                <?php if ( tpm9_form_shows( 'contact', 'phone' ) ) : ?><label><?php echo esc_html( tpm9_mod( 'mde_contact_form_phone_label' ) ); ?><input data-field="<?php echo esc_attr( tpm9_mod( 'mde_contact_form_phone_draft' ) ); ?>" type="tel" maxlength="30" autocomplete="tel" placeholder="<?php echo esc_attr( tpm9_mod( 'mde_contact_form_phone_placeholder' ) ); ?>"></label><?php endif; ?>
            <?php endif; ?>
            <?php if ( ! $plan ) : ?>
                <label><?php echo esc_html( tpm9_mod( 'mde_contact_form_message_label' ) ); ?><textarea name="text" rows="4" maxlength="800" required></textarea></label>
            <?php endif; ?>
            <?php echo tpm9_form_extra_fields( $plan ? 'plan' : 'contact' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where built. ?>
            <p><?php echo esc_html( tpm9_mod( $plan ? 'mde_plan_form_whatsapp_note' : 'mde_contact_form_whatsapp_note' ) ); ?></p>
            <button type="submit" class="tp-btn tp-btn--primary"><?php echo esc_html( tpm9_mod( $plan ? 'mde_plan_form_submit' : 'mde_contact_form_submit' ) ); ?></button>
        </form>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode( 'tpm_enquiry', 'tpm9_enquiry_shortcode' );

/**
 * One time only: "Plan your trip" was set as the posts page, which made WordPress
 * list articles there and ignore the page and its form. The Travel Guide page
 * keeps the listing. Choosing a posts page again later is left alone.
 */
function tpm9_free_planner_page() {
    if ( get_option( 'tpm9_planner_page_freed' ) ) {
        return;
    }
    $id = (int) get_option( 'page_for_posts' );
    if ( $id && 'plan-your-trip' === get_post_field( 'post_name', $id ) ) {
        update_option( 'page_for_posts', 0 );
    }
    // The saved button text was only the old default; let the new one apply.
    if ( 'Continue to WhatsApp' === get_theme_mod( 'mde_plan_form_submit' ) ) {
        remove_theme_mod( 'mde_plan_form_submit' );
    }
    update_option( 'tpm9_planner_page_freed', 1 );
    do_action( 'litespeed_purge_all' ); // Does nothing without LiteSpeed Cache.
}
add_action( 'init', 'tpm9_free_planner_page', 20 );
