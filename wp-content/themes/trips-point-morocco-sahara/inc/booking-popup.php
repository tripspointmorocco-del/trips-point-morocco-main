<?php
/**
 * "Book with confidence" popup on the booking request page.
 *
 * A link under the request form opens a native <dialog> that states the booking terms
 * (free cancellation, reserve now and pay later, and so on). Every text is edited in
 * Appearance → Customize → Trips Point → Booking Popup; colours, corner radius and fonts
 * come from the global theme settings through the --tp-* tokens.
 *
 * The default wording restates the Refund Policy page (free cancellation up to 48 hours,
 * deposit online, balance in cash). If the policy changes, change the texts here too.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** The settings and their defaults: key => default. Items are 1..4, each with an icon, title and text. */
function tpm9_booking_popup_defaults() {
    return array(
        'mde_bp_show'        => true,
        'mde_bp_link'        => __( 'How booking works', 'mde' ),
        'mde_bp_title'       => __( 'Book with confidence', 'mde' ),
        'mde_bp_intro'       => __( 'Simple terms, no surprises.', 'mde' ),
        'mde_bp_1_title'     => __( 'Free cancellation', 'mde' ),
        'mde_bp_1_text'      => __( 'Cancel up to 48 hours before departure and we refund what you have paid.', 'mde' ),
        'mde_bp_2_title'     => __( 'Reserve now, pay later', 'mde' ),
        'mde_bp_2_text'      => __( 'Secure your place with a small deposit. You pay the balance in cash when we meet.', 'mde' ),
        'mde_bp_3_title'     => __( 'Full refund if we change the plan', 'mde' ),
        'mde_bp_3_text'      => __( 'If weather or road closures change your tour and you do not want the new plan, we refund everything you paid for it.', 'mde' ),
        'mde_bp_4_title'     => __( 'Real people, fast replies', 'mde' ),
        'mde_bp_4_text'      => __( 'A question before you book? Message us on WhatsApp.', 'mde' ),
        'mde_bp_button'      => __( 'Got it', 'mde' ),
        'mde_bp_policy_label' => __( 'Read the full refund policy', 'mde' ),
        'mde_bp_policy_url'  => '',
    );
}

/** Icon for each of the four items (names from tpm9_icon_paths()). */
function tpm9_booking_popup_icons() {
    return array( 1 => 'check', 2 => 'clock', 3 => 'shield', 4 => 'whatsapp' );
}

function tpm9_booking_popup_mod( $key ) {
    $defaults = tpm9_booking_popup_defaults();
    // A saved empty value hides that text on purpose, so only an unset value falls back.
    $value = get_theme_mod( $key, null );
    return null === $value ? $defaults[ $key ] : $value;
}

function tpm9_booking_popup_customize( $wp_customize ) {
    $wp_customize->add_section( 'mde_booking_popup', array(
        'title'       => __( 'Booking Popup', 'mde' ),
        'description' => __( 'The "How booking works" popup on the booking request page: cancellation and payment terms. Colours, fonts and corner radius follow Brand & Design. Make sure the texts match your Refund Policy page.', 'mde' ),
        'panel'       => 'mde_panel',
    ) );
    $defaults = tpm9_booking_popup_defaults();
    $labels   = array(
        'mde_bp_show'         => array( __( 'Show the popup link on the booking request page', 'mde' ), 'checkbox' ),
        'mde_bp_link'         => array( __( 'Link text under the request form (empty hides the link)', 'mde' ), 'text' ),
        'mde_bp_title'        => array( __( 'Popup title', 'mde' ), 'text' ),
        'mde_bp_intro'        => array( __( 'Popup intro line', 'mde' ), 'text' ),
        'mde_bp_button'       => array( __( 'Close button text', 'mde' ), 'text' ),
        'mde_bp_policy_label' => array( __( 'Policy link text (empty hides it)', 'mde' ), 'text' ),
        'mde_bp_policy_url'   => array( __( 'Policy link address (blank = the Refund Policy page)', 'mde' ), 'url' ),
    );
    for ( $i = 1; $i <= 4; $i++ ) {
        /* translators: %d: item number */
        $labels[ 'mde_bp_' . $i . '_title' ] = array( sprintf( __( 'Point %d — title (empty hides the point)', 'mde' ), $i ), 'text' );
        /* translators: %d: item number */
        $labels[ 'mde_bp_' . $i . '_text' ]  = array( sprintf( __( 'Point %d — text', 'mde' ), $i ), 'textarea' );
    }
    foreach ( $labels as $id => $data ) {
        $is_check = 'checkbox' === $data[1];
        $wp_customize->add_setting( $id, array(
            'default'           => $defaults[ $id ],
            'sanitize_callback' => $is_check ? 'wp_validate_boolean' : ( 'url' === $data[1] ? 'esc_url_raw' : ( 'textarea' === $data[1] ? 'sanitize_textarea_field' : 'sanitize_text_field' ) ),
        ) );
        $wp_customize->add_control( $id, array( 'label' => $data[0], 'section' => 'mde_booking_popup', 'type' => $data[1] ) );
    }
}
add_action( 'customize_register', 'tpm9_booking_popup_customize' );

/** Whether the popup should print: switched on and at least one point has a title. */
function tpm9_booking_popup_points() {
    $points = array();
    $icons  = tpm9_booking_popup_icons();
    for ( $i = 1; $i <= 4; $i++ ) {
        $title = trim( (string) tpm9_booking_popup_mod( 'mde_bp_' . $i . '_title' ) );
        if ( '' === $title ) {
            continue;
        }
        $points[] = array(
            'icon'  => $icons[ $i ],
            'title' => $title,
            'text'  => trim( (string) tpm9_booking_popup_mod( 'mde_bp_' . $i . '_text' ) ),
        );
    }
    return $points;
}

/** The trigger link. Prints nothing when the popup is off or empty. */
function tpm9_booking_popup_trigger() {
    $link = trim( (string) tpm9_booking_popup_mod( 'mde_bp_link' ) );
    if ( ! tpm9_booking_popup_mod( 'mde_bp_show' ) || '' === $link || ! tpm9_booking_popup_points() ) {
        return;
    }
    printf(
        '<button type="button" class="tpm92-terms-link" data-terms-open aria-haspopup="dialog" aria-controls="tpm92-terms">%s%s</button>' . "\n",
        tpm9_icon( 'shield', 16 ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Trusted SVG from tpm9_icon().
        '<span>' . esc_html( $link ) . '</span>'
    );
}

/** The dialog itself. Prints nothing when the popup is off or empty. */
function tpm9_booking_popup_dialog() {
    $points = tpm9_booking_popup_points();
    if ( ! tpm9_booking_popup_mod( 'mde_bp_show' ) || '' === trim( (string) tpm9_booking_popup_mod( 'mde_bp_link' ) ) || ! $points ) {
        return;
    }
    $title  = trim( (string) tpm9_booking_popup_mod( 'mde_bp_title' ) );
    $intro  = trim( (string) tpm9_booking_popup_mod( 'mde_bp_intro' ) );
    $button = trim( (string) tpm9_booking_popup_mod( 'mde_bp_button' ) );
    $plabel = trim( (string) tpm9_booking_popup_mod( 'mde_bp_policy_label' ) );
    $purl   = trim( (string) tpm9_booking_popup_mod( 'mde_bp_policy_url' ) );
    if ( '' === $purl ) {
        $page = get_page_by_path( 'refund-policy', OBJECT, 'page' );
        $purl = $page ? get_permalink( $page ) : '';
    }
    ?>
    <dialog class="tpm92-terms" id="tpm92-terms" aria-labelledby="tpm92-terms-title">
        <div class="tpm92-terms__panel">
            <button type="button" class="tpm92-terms__close" data-terms-close aria-label="<?php echo esc_attr__( 'Close', 'mde' ); ?>"><?php echo tpm9_icon( 'close', 20 ); // phpcs:ignore ?></button>
            <?php if ( '' !== $title ) : ?>
                <h2 class="tpm92-terms__title" id="tpm92-terms-title"><?php echo esc_html( $title ); ?></h2>
            <?php endif; ?>
            <?php if ( '' !== $intro ) : ?>
                <p class="tpm92-terms__intro"><?php echo esc_html( $intro ); ?></p>
            <?php endif; ?>
            <ul class="tpm92-terms__list">
                <?php foreach ( $points as $point ) : ?>
                    <li>
                        <span class="tpm92-terms__icon"><?php echo tpm9_icon( $point['icon'], 22 ); // phpcs:ignore ?></span>
                        <span><strong><?php echo esc_html( $point['title'] ); ?></strong><?php if ( '' !== $point['text'] ) : ?><small><?php echo esc_html( $point['text'] ); ?></small><?php endif; ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php if ( '' !== $button ) : ?>
                <button type="button" class="tp-btn tp-btn--primary tp-btn--block" data-terms-close><span><?php echo esc_html( $button ); ?></span></button>
            <?php endif; ?>
            <?php if ( '' !== $plabel && '' !== $purl ) : ?>
                <a class="tpm92-terms__policy" href="<?php echo esc_url( $purl ); ?>"><?php echo esc_html( $plabel ); ?></a>
            <?php endif; ?>
        </div>
    </dialog>
    <?php
}
