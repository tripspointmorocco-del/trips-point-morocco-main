<?php
/**
 * Design preview page: headings, text, links, buttons, prices, form fields and tables on one
 * page, so a design change can be judged on every common element at once.
 *
 * Open it from Customizer → Layout & Footer Look, or at /?tpm9_design_preview=1. It needs
 * permission to edit theme options, is never indexed, and is inert: the form submits nowhere,
 * and the prices and text are samples, not real tours or bookings.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function tpm9_design_preview_url() {
    return add_query_arg( 'tpm9_design_preview', '1', home_url( '/' ) );
}

/**
 * URL that opens the Customizer on the design controls with this page loaded.
 */
function tpm9_design_preview_customizer_url() {
    return add_query_arg( array(
        'autofocus[section]' => 'mde_design_controls',
        'url'                => rawurlencode( tpm9_design_preview_url() ),
    ), admin_url( 'customize.php' ) );
}

function tpm9_design_preview_requested() {
    return isset( $_GET['tpm9_design_preview'] ) && '1' === $_GET['tpm9_design_preview']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

function tpm9_design_preview_render() {
    if ( ! tpm9_design_preview_requested() ) {
        return;
    }
    if ( ! current_user_can( 'edit_theme_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to view the design preview.', 'mde' ), '', array( 'response' => 403 ) );
    }
    status_header( 200 );
    nocache_headers();
    header( 'X-Robots-Tag: noindex, nofollow' );
    add_filter( 'wp_robots', 'wp_robots_no_robots' );
    add_filter( 'pre_get_document_title', static function () {
        return __( 'Design preview', 'mde' ) . ' – ' . get_bloginfo( 'name' );
    } );

    $currency = 'EUR';
    $note     = static function ( $text ) {
        echo '<p class="tp-kicker">' . esc_html( $text ) . '</p>';
    };
    get_header();
    ?>
    <main id="primary" tabindex="-1" class="tp-main">
        <div class="tp-container tp-prose" style="padding-block:2rem 4rem">
            <p class="tp-kicker"><?php esc_html_e( 'Design preview (sample content, not shown to visitors)', 'mde' ); ?></p>
            <h1><?php esc_html_e( 'Heading 1: a journey into the Sahara', 'mde' ); ?></h1>
            <p><?php esc_html_e( 'Body text. Travellers cross the Atlas mountains, camp under the stars and wake to a sunrise over the dunes. This paragraph shows body size, line height and the text colour.', 'mde' ); ?> <a href="#design-preview-links"><?php esc_html_e( 'An example link', 'mde' ); ?></a>.</p>
            <h2><?php esc_html_e( 'Heading 2: what is included', 'mde' ); ?></h2>
            <h3><?php esc_html_e( 'Heading 3: day by day', 'mde' ); ?></h3>
            <h4><?php esc_html_e( 'Heading 4: good to know', 'mde' ); ?></h4>
            <p class="has-small-font-size" id="design-preview-links"><?php esc_html_e( 'Small and secondary text. Press Tab to see the keyboard focus ring on the links, buttons and fields below.', 'mde' ); ?></p>

            <?php $note( __( 'Buttons', 'mde' ) ); ?>
            <p style="display:flex;flex-wrap:wrap;gap:.75rem">
                <a class="tp-btn tp-btn--primary" href="#design-preview-links"><?php esc_html_e( 'Primary', 'mde' ); ?></a>
                <a class="tp-btn tp-btn--outline" href="#design-preview-links"><?php esc_html_e( 'Outline', 'mde' ); ?></a>
                <a class="tp-btn tp-btn--dark" href="#design-preview-links"><?php esc_html_e( 'Dark', 'mde' ); ?></a>
                <a class="tp-btn tp-btn--light tp-btn--sm" href="#design-preview-links"><?php esc_html_e( 'Light, small', 'mde' ); ?></a>
                <a class="tp-btn tp-btn--text" href="#design-preview-links"><?php esc_html_e( 'Text button', 'mde' ); ?></a>
            </p>

            <?php $note( __( 'Price', 'mde' ) ); ?>
            <p class="tp-price tp-price--lg">
                <span class="tp-price__from"><?php esc_html_e( 'From', 'mde' ); ?></span>
                <span class="tp-price__amount"><?php echo esc_html( tpm9_money( 89, $currency ) ); ?></span>
                <span class="tp-price__unit"><?php esc_html_e( 'per person', 'mde' ); ?></span>
            </p>
            <div class="tp-prices__card" role="region" tabindex="0" aria-label="<?php esc_attr_e( 'Sample group prices', 'mde' ); ?>">
                <table style="--tp-price-rows: 3">
                    <tr><th scope="row"><?php esc_html_e( 'Participants', 'mde' ); ?></th><th scope="col">1</th><th scope="col">2–3</th><th scope="col" class="is-best">4–8</th></tr>
                    <tr><th scope="row"><?php esc_html_e( 'Price / person', 'mde' ); ?></th><td><?php echo esc_html( tpm9_money( 140, $currency ) ); ?></td><td><?php echo esc_html( tpm9_money( 110, $currency ) ); ?></td><td class="is-best"><?php echo esc_html( tpm9_money( 89, $currency ) ); ?></td></tr>
                </table>
            </div>

            <?php $note( __( 'Form fields (they do not submit)', 'mde' ) ); ?>
            <form class="tp-form" onsubmit="return false" novalidate>
                <div class="tp-field">
                    <label for="dp-name"><?php esc_html_e( 'Full name', 'mde' ); ?></label>
                    <input id="dp-name" type="text" placeholder="<?php esc_attr_e( 'Your name', 'mde' ); ?>">
                </div>
                <div class="tp-field">
                    <label for="dp-date"><?php esc_html_e( 'Tour date', 'mde' ); ?></label>
                    <input id="dp-date" type="date">
                </div>
                <div class="tp-field">
                    <label for="dp-note"><?php esc_html_e( 'Message', 'mde' ); ?></label>
                    <textarea id="dp-note" rows="3"></textarea>
                </div>
                <button type="button" class="tp-btn tp-btn--primary"><?php esc_html_e( 'Send (does nothing here)', 'mde' ); ?></button>
            </form>

            <?php $note( __( 'Table', 'mde' ) ); ?>
            <div style="overflow-x:auto" role="region" tabindex="0" aria-label="<?php esc_attr_e( 'Sample comparison table', 'mde' ); ?>">
                <table>
                    <thead><tr><th scope="col"><?php esc_html_e( 'Trip', 'mde' ); ?></th><th scope="col"><?php esc_html_e( 'Duration', 'mde' ); ?></th><th scope="col"><?php esc_html_e( 'Best for', 'mde' ); ?></th></tr></thead>
                    <tbody>
                        <tr><td><?php esc_html_e( 'Merzouga overnight', 'mde' ); ?></td><td><?php esc_html_e( '3 days', 'mde' ); ?></td><td><?php esc_html_e( 'First visit', 'mde' ); ?></td></tr>
                        <tr><td><?php esc_html_e( 'Zagora day trip', 'mde' ); ?></td><td><?php esc_html_e( '1 day', 'mde' ); ?></td><td><?php esc_html_e( 'Short on time', 'mde' ); ?></td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
    <?php
    get_footer();
    exit;
}
add_action( 'template_redirect', 'tpm9_design_preview_render', 1 );

/**
 * Link to the preview at the top of the design controls.
 */
function tpm9_design_preview_link( $wp_customize ) {
    $section = $wp_customize->get_section( 'mde_design_controls' );
    if ( $section ) {
        $section->description .= ' ' . sprintf(
            /* translators: %s: link to the design preview page. */
            __( 'To judge changes on headings, buttons, prices, forms and tables at once, %s.', 'mde' ),
            '<a href="' . esc_url( tpm9_design_preview_customizer_url() ) . '">' . esc_html__( 'open the design preview', 'mde' ) . '</a>'
        );
    }
}
add_action( 'customize_register', 'tpm9_design_preview_link', 20 );
