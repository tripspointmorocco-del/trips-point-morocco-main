<?php
/**
 * Front-end assets: one built stylesheet, deferred scripts, a preloaded
 * variable font and Customizer colours exposed as CSS custom properties.
 *
 * Source CSS lives in assets/src/css and is built by `node tools/build.mjs`
 * into assets/dist. The built files are committed so the theme works
 * without a build step on the server.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Version string for a theme file: its mtime, or the theme version.
 *
 * @param string $relative Path relative to the theme root.
 * @return string
 */
function tpm9_asset_version( $relative ) {
    $path = TPM9_THEME_DIR . '/' . ltrim( $relative, '/' );
    return is_readable( $path ) ? (string) filemtime( $path ) : TPM9_THEME_VERSION;
}

/**
 * Enqueue a theme stylesheet.
 *
 * @param string $handle   Handle.
 * @param string $relative Path relative to the theme root.
 * @param array  $deps     Dependencies.
 */
function tpm9_enqueue_style( $handle, $relative, $deps = array() ) {
    wp_enqueue_style( $handle, get_theme_file_uri( $relative ), $deps, tpm9_asset_version( $relative ) );
}

/**
 * Enqueue a deferred theme script in the footer.
 *
 * @param string $handle   Handle.
 * @param string $relative Path relative to the theme root.
 */
function tpm9_enqueue_script( $handle, $relative ) {
    wp_enqueue_script( $handle, get_theme_file_uri( $relative ), array(), tpm9_asset_version( $relative ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
}

/**
 * Front-end styles and scripts.
 */
function tpm9_enqueue() {
    $home_bundle = is_front_page() && ! tpm9_catalog_plugin_active()
        && is_readable( TPM9_THEME_DIR . '/assets/dist/home.min.css' );
    tpm9_enqueue_style( 'tpm9-main', $home_bundle ? 'assets/dist/home.min.css' : 'assets/dist/main.min.css' );

    $app = ! ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) && is_readable( TPM9_THEME_DIR . '/assets/dist/app.min.js' )
        ? 'assets/dist/app.min.js' : 'assets/js/app.js';
    tpm9_enqueue_script( 'tpm9-app', $app );
    wp_localize_script( 'tpm9-app', 'TPM9App', array(
        'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
        'nonce'        => wp_create_nonce( 'tpm9_helpful' ),
        'openSubmenu'  => get_theme_mod( 'mde_ui_open_submenu', __( 'Open submenu', 'mde' ) ),
        'closeSubmenu' => get_theme_mod( 'mde_ui_close_submenu', __( 'Close submenu', 'mde' ) ),
        'pause'        => get_theme_mod( 'mde_ui_pause_slideshow', __( 'Pause slideshow', 'mde' ) ),
        'play'         => get_theme_mod( 'mde_ui_play_slideshow', __( 'Play slideshow', 'mde' ) ),
        'prevSlide'    => get_theme_mod( 'mde_ui_previous_slide', __( 'Previous slide', 'mde' ) ),
        'nextSlide'    => get_theme_mod( 'mde_ui_next_slide', __( 'Next slide', 'mde' ) ),
        'slideStatus'  => tpm9_format_mod( 'mde_ui_slide_status', __( 'Slide %1$d of %2$d', 'mde' ) ),
        'scrollableTable' => tpm9_mod( 'mde_ui_scrollable_table' ),
        'scrollTableHint' => tpm9_mod( 'mde_ui_scroll_table_hint' ),
        'messages'     => array(
            'helpfulThanks'      => get_theme_mod( 'mde_ui_helpful_thanks', __( 'Thanks for your feedback', 'mde' ) ),
            'helpfulUnavailable' => get_theme_mod( 'mde_ui_voting_unavailable', __( 'Voting is unavailable right now.', 'mde' ) ),
        ),
    ) );

    if ( is_singular( 'mde_tour' ) ) {
        tpm9_enqueue_style( 'tpm9-tour', 'assets/dist/tour.min.css', array( 'tpm9-main' ) );
        tpm9_enqueue_script( 'tpm9-tour', 'assets/js/tour.js' );
        wp_localize_script( 'tpm9-tour', 'TPM92Tour', tpm9_tour_script_data( get_queried_object_id() ) );
        // tour.js keeps the active tab in view itself; the TPM92 Mobile Tour Tabs plugin can be deactivated.
        wp_dequeue_script( 'tpm92-mobile-tabs' );
    }

    tpm9_enqueue_catalog_assets( $home_bundle );

    if ( is_singular() && comments_open() && get_option( 'thread_comments' ) && ! is_singular( 'mde_tour' ) ) {
        wp_enqueue_script( 'comment-reply' );
    }
}
add_action( 'wp_enqueue_scripts', 'tpm9_enqueue', 20 );

/**
 * Data for the single-tour booking script.
 *
 * @param int $id Tour ID.
 * @return array
 */
function tpm9_tour_script_data( $id ) {
    $adult       = tpm9_price_number( tpm9_tour_meta( $id, 'price' ) );
    $by_size     = array();
    if ( tpm9_group_prices( $id ) ) {
        for ( $size = 1; $size <= max( 1, (int) tpm9_tour_meta( $id, 'capacity', 12 ) ); $size++ ) {
            $by_size[ $size ] = tpm9_offer_price( $id, tpm9_adult_price( $id, $size ) );
        }
    }
    $msg         = static function ( $key, $default ) {
        return get_theme_mod( $key, $default );
    };
    return array(
        'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
        'nonce'         => wp_create_nonce( 'tpmtours3_booking' ),
        'tourId'        => $id,
        'adultPrice'    => tpm9_offer_price( $id, $adult ),
        // Price per adult by group size, so the booking total matches the price table.
        'adultPrices'   => $by_size ? $by_size : new stdClass(),
        'currency'      => strtoupper( (string) tpm9_tour_meta( $id, 'currency', 'EUR' ) ),
        'capacity'      => max( 1, (int) tpm9_tour_meta( $id, 'capacity', 12 ) ),
        'bookingActive' => tpm9_booking_available() ? 1 : 0,
        'messages'      => array(
            'checking'               => $msg( 'mde_msg_checking', __( 'Checking availability…', 'mde' ) ),
            'available'              => $msg( 'mde_msg_available', __( 'Available', 'mde' ) ),
            'sending'                => $msg( 'mde_msg_sending', __( 'Creating your booking…', 'mde' ) ),
            'error'                  => $msg( 'mde_msg_error', __( 'Something went wrong. Please try again or contact us on WhatsApp.', 'mde' ) ),
            'notActive'              => $msg( 'mde_msg_not_active', __( 'Online booking is not active. Please contact us on WhatsApp.', 'mde' ) ),
            'required'               => $msg( 'mde_msg_required', __( 'Please complete all required fields.', 'mde' ) ),
            'couponRequired'         => $msg( 'mde_msg_coupon_required', __( 'Enter a coupon code first.', 'mde' ) ),
            'couponApplied'          => $msg( 'mde_msg_coupon_applied', __( 'Coupon applied.', 'mde' ) ),
            'couponInvalid'          => $msg( 'mde_msg_coupon_invalid', __( 'Invalid coupon.', 'mde' ) ),
            'linkCopied'             => $msg( 'mde_msg_link_copied', __( 'Link copied', 'mde' ) ),
            'unavailable'            => $msg( 'mde_msg_unavailable', __( 'Unavailable', 'mde' ) ),
            'couldNotCheck'          => $msg( 'mde_msg_could_not_check', __( 'Could not check availability', 'mde' ) ),
            'couldNotValidateCoupon' => $msg( 'mde_msg_could_not_validate_coupon', __( 'Could not validate coupon.', 'mde' ) ),
            'bookingCreated'         => $msg( 'mde_msg_booking_created', __( 'Booking created.', 'mde' ) ),
            'bookingFailed'          => $msg( 'mde_msg_booking_failed', __( 'Booking failed.', 'mde' ) ),
            'detailsRequired'        => tpm9_mod( 'mde_tour_details_required' ),
            'reference'              => $msg( 'mde_msg_reference', __( 'Reference:', 'mde' ) ),
            'expandAll'              => $msg( 'mde_label_expand_all', __( 'Expand all', 'mde' ) ),
            'collapseAll'            => $msg( 'mde_label_collapse_all', __( 'Collapse all', 'mde' ) ),
        ),
        'guests'        => array(
            'adultSingular'  => $msg( 'mde_label_adult_singular', __( 'adult', 'mde' ) ),
            'adultPlural'    => $msg( 'mde_label_adult_plural', __( 'adults', 'mde' ) ),
        ),
    );
}

/**
 * Preload the bundled fonts selected for this site.
 */
function tpm9_preload_font() {
    $body = tpm9_selected_font( 'mde_body_font', 'dm-sans' );
    $headings = tpm9_selected_font( 'mde_heading_font', 'cormorant' );
    $bundled = array(
        'dm-sans'   => 'dm-sans-latin.woff2',
        'cormorant' => 'cormorant-garamond-latin.woff2',
    );
    foreach ( array_intersect_key( $bundled, array_flip( array( $body, $headings ) ) ) as $font ) {
        printf(
            '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
            esc_url( get_theme_file_uri( 'assets/fonts/' . $font ) )
        );
    }
}
add_action( 'wp_head', 'tpm9_preload_font', 2 );

/**
 * Font presets with locally bundled or system fonts.
 */
function tpm9_font_choices() {
    return array(
        'dm-sans'   => array( 'DM Sans', 'DM Sans, system-ui, sans-serif' ),
        'cormorant' => array( 'Cormorant Garamond', 'Cormorant Garamond, Georgia, serif' ),
        'system'    => array( __( 'System Sans', 'mde' ), 'system-ui, sans-serif' ),
        'arial'     => array( 'Arial', 'Arial, Helvetica, sans-serif' ),
        'verdana'   => array( 'Verdana', 'Verdana, Geneva, sans-serif' ),
        'georgia'   => array( 'Georgia', 'Georgia, serif' ),
        'times'     => array( 'Times New Roman', 'Times New Roman, Times, serif' ),
    );
}

function tpm9_selected_font( $setting, $default ) {
    $fonts = tpm9_font_choices();
    $value = get_theme_mod( $setting, $default );
    return is_string( $value ) && isset( $fonts[ $value ] ) ? $value : $default;
}

function tpm9_sanitize_font( $value, $setting ) {
    $fonts = tpm9_font_choices();
    return is_string( $value ) && isset( $fonts[ $value ] ) ? $value : $setting->default;
}

function tpm9_sanitize_font_scale( $value ) {
    return is_numeric( $value ) ? max( 80, min( 140, (int) $value ) ) : 100;
}

/* Layout controls ---------------------------------------------------------- */

function tpm9_button_shapes() {
    return array(
        'rounded' => __( 'Rounded (current)', 'mde' ),
        'square'  => __( 'Square', 'mde' ),
        'pill'    => __( 'Pill', 'mde' ),
    );
}

function tpm9_button_shapes_css() {
    return array( 'rounded' => '8px', 'square' => '0', 'pill' => '999px' );
}

function tpm9_sanitize_button_shape( $value ) {
    return is_string( $value ) && isset( tpm9_button_shapes()[ $value ] ) ? $value : 'rounded';
}

function tpm9_button_shape() {
    return tpm9_sanitize_button_shape( get_theme_mod( 'mde_button_shape', 'rounded' ) );
}

function tpm9_sanitize_section_space( $value ) {
    return is_numeric( $value ) ? max( 60, min( 160, (int) $value ) ) : 100;
}

function tpm9_sanitize_page_width( $value ) {
    return is_numeric( $value ) ? max( 1000, min( 1600, (int) $value ) ) : 1240;
}

/* Colour tokens ------------------------------------------------------------ */

/**
 * Colour settings: Customizer key => [CSS token, default, earlier defaults].
 *
 * A saved value equal to an earlier theme default is treated as "not
 * customised" so existing sites pick up the new palette while real choices
 * are kept.
 *
 * @return array<string, array{0:string,1:string,2:string[]}>
 */
function tpm9_color_settings() {
    return array(
        'mde_color_primary' => array( '--tp-accent', '#0a717d', array( '#b5522a', '#e2a02b', '#b33c0a' ) ),
        'mde_color_dark'    => array( '--tp-night', '#0f3a44', array( '#20342f', '#172340', '#1a2744' ) ),
        'mde_color_sand'    => array( '--tp-sand', '#eaf2f3', array( '#f1dfbd', '#efe3cc', '#f5edd8' ) ),
        'mde_color_gold'    => array( '--tp-star', '#c99a2e', array( '#d5a13a', '#e2a02b', '#d4a017' ) ),
        'mde_color_cream'   => array( '--tp-paper', '#fcfbf8', array( '#fcf8f1', '#ffffff', '#fdfaf4' ) ),
        'mde_color_heading' => array( '--tp-heading', '#542201', array() ),
        'mde_color_ink'     => array( '--tp-ink', '#3a2413', array( '#2d251f', '#1e2538', '#2c2420' ) ),
        'mde_color_muted'   => array( '--tp-muted', '#5f6b70', array( '#756a60', '#5e6477', '#7a6b60' ) ),
    );
}

/**
 * Current value of a colour setting, honouring the legacy-default migration.
 *
 * @param string $key Customizer key.
 * @return string Hex colour.
 */
function tpm9_color( $key ) {
    $settings = tpm9_color_settings();
    if ( ! isset( $settings[ $key ] ) ) {
        return '#000000';
    }
    list( , $default, $legacy ) = $settings[ $key ];
    $value = sanitize_hex_color( (string) get_theme_mod( $key, $default ) );
    if ( ! $value || in_array( strtolower( $value ), (array) $legacy, true ) ) {
        return $default;
    }
    return strtolower( $value );
}

/**
 * Relative luminance (WCAG 2) of a hex colour.
 *
 * @param string $hex Hex colour.
 * @return float
 */
function tpm9_luminance( $hex ) {
    $hex = ltrim( $hex, '#' );
    if ( 3 === strlen( $hex ) ) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    $rgb = array_map( 'hexdec', str_split( substr( str_pad( $hex, 6, '0' ), 0, 6 ), 2 ) );
    $lin = array_map(
        static function ( $c ) {
            $c /= 255;
            return $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
        },
        $rgb
    );
    return 0.2126 * $lin[0] + 0.7152 * $lin[1] + 0.0722 * $lin[2];
}

/**
 * WCAG contrast ratio between two colours.
 *
 * @param string $a Hex colour.
 * @param string $b Hex colour.
 * @return float
 */
function tpm9_contrast( $a, $b ) {
    $l1 = tpm9_luminance( $a );
    $l2 = tpm9_luminance( $b );
    return ( max( $l1, $l2 ) + 0.05 ) / ( min( $l1, $l2 ) + 0.05 );
}

/**
 * Mix a colour towards black until it reaches a contrast ratio against a background.
 *
 * @param string $hex    Colour.
 * @param string $bg     Background.
 * @param float  $target Minimum contrast.
 * @return string
 */
function tpm9_darken_to_contrast( $hex, $bg, $target = 4.5 ) {
    $hex = ltrim( $hex, '#' );
    $rgb = array_map( 'hexdec', str_split( $hex, 2 ) );
    for ( $i = 0; $i <= 20; $i++ ) {
        $f   = 1 - $i * 0.05;
        $out = sprintf( '#%02x%02x%02x', $rgb[0] * $f, $rgb[1] * $f, $rgb[2] * $f );
        if ( tpm9_contrast( $out, $bg ) >= $target ) {
            return $out;
        }
    }
    return '#000000';
}

/**
 * Darken a colour until it reaches 4.5:1 on every background it is used on.
 *
 * @param string   $hex Text colour.
 * @param string[] $bgs Background colours.
 * @return string
 */
function tpm9_ink_on( $hex, array $bgs ) {
    $ink = $hex;
    foreach ( $bgs as $bg ) {
        if ( tpm9_contrast( $ink, $bg ) < 4.5 ) {
            $ink = tpm9_darken_to_contrast( $ink, $bg );
        }
    }
    return $ink;
}

/**
 * Print Customizer colours, typography, and radius as CSS custom properties.
 */
function tpm9_token_declarations() {
    $css = array();
    foreach ( tpm9_color_settings() as $key => $setting ) {
        $css[ $setting[0] ] = tpm9_color( $key );
    }
    $accent = $css['--tp-accent'];
    $night  = $css['--tp-night'];
    $paper  = $css['--tp-paper'];

    // Text on accent buttons: whichever of night/white reads better.
    $css['--tp-on-accent'] = tpm9_contrast( $accent, $night ) >= tpm9_contrast( $accent, '#ffffff' ) ? $night : '#ffffff';
    // Accent used as text on light backgrounds (links, kickers) must reach 4.5:1.
    // Checked on paper and on the soft "sand" bands, where kickers and links also sit.
    $light  = array( $paper, $css['--tp-sand'] ?? $paper, '#ffffff' );
    $css['--tp-accent-ink'] = tpm9_ink_on( $accent, $light );
    // One gold drives stars and accents; small gold text is darkened until it stays readable.
    $css['--tp-gold']      = $css['--tp-star'];
    $css['--tp-gold-ink']  = tpm9_ink_on( $css['--tp-star'], $light );
    $css['--tp-radius']     = max( 0, min( 28, absint( get_theme_mod( 'mde_radius', 12 ) ) ) ) . 'px';
    $css    = array_merge( $css, tpm9_card_tokens() ); // inc/style-extras.php
    $shape = tpm9_button_shape();
    if ( 'rounded' !== $shape ) {
        $css['--tp-btn-radius'] = tpm9_button_shapes_css()[ $shape ];
    }
    $space = tpm9_sanitize_section_space( get_theme_mod( 'mde_section_space', 100 ) );
    if ( 100 !== $space ) {
        $css['--tp-space-scale'] = number_format( $space / 100, 2, '.', '' );
    }
    $width = tpm9_sanitize_page_width( get_theme_mod( 'mde_page_width', 1240 ) );
    if ( 1240 !== $width ) {
        $css['--tp-max'] = $width . 'px';
    }
    $fonts = tpm9_font_choices();
    $body = tpm9_selected_font( 'mde_body_font', 'dm-sans' );
    $headings = tpm9_selected_font( 'mde_heading_font', 'cormorant' );
    if ( 'dm-sans' !== $body ) {
        $css['--tp-font'] = $fonts[ $body ][1];
    }
    if ( 'cormorant' !== $headings ) {
        $css['--tp-font-display'] = $fonts[ $headings ][1];
    }
    $css['--tp-body-scale'] = number_format( tpm9_sanitize_font_scale( get_theme_mod( 'mde_body_scale', 100 ) ) / 100, 2, '.', '' );
    $css['--tp-heading-scale'] = number_format( tpm9_sanitize_font_scale( get_theme_mod( 'mde_heading_scale', 100 ) ) / 100, 2, '.', '' );
    $css['--tp-hero-scale'] = number_format( tpm9_sanitize_font_scale( get_theme_mod( 'mde_hero_scale', 100 ) ) / 100, 2, '.', '' );

    $out = '';
    foreach ( $css as $prop => $value ) {
        $out .= $prop . ':' . $value . ';';
    }
    return $out;
}

function tpm9_customize_css() {
    echo '<style id="tpm9-tokens">:root{' . esc_html( tpm9_token_declarations() ) . '}</style>' . "\n";
}
function tpm9_editor_tokens( $settings ) {
    $settings['styles'][] = array( 'css' => ':root{' . tpm9_token_declarations() . '}' );
    return $settings;
}
add_filter( 'block_editor_settings_all', 'tpm9_editor_tokens' );
add_action( 'wp_head', 'tpm9_customize_css', 20 );
add_action( 'admin_head', 'tpm9_customize_css', 20 );

/* Performance -------------------------------------------------------------- */

// Load only the block styles a page uses.
add_filter( 'should_load_separate_core_block_assets', '__return_true' );

/**
 * Remove the emoji detection script and styles (native emoji render fine).
 */
function tpm9_disable_emojis() {
    remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
    remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
    remove_action( 'wp_print_styles', 'print_emoji_styles' );
    remove_action( 'admin_print_styles', 'print_emoji_styles' );
    remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
    remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
    remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
    add_filter( 'emoji_svg_url', '__return_false' );
}
add_action( 'init', 'tpm9_disable_emojis' );

/**
 * Remove the generator tag and legacy discovery links from <head>.
 */
function tpm9_trim_head() {
    remove_action( 'wp_head', 'wp_generator' );
    remove_action( 'wp_head', 'wlwmanifest_link' );
    remove_action( 'wp_head', 'rsd_link' );
}
add_action( 'after_setup_theme', 'tpm9_trim_head' );

/**
 * Flag JavaScript support before first paint, so enhancement-only styles
 * (card reveal) never hide content when scripts are off or blocked.
 */
function tpm9_js_flag() {
    echo "<script>document.documentElement.classList.add('js')</script>\n";
}
add_action( 'wp_head', 'tpm9_js_flag', 0 );

/**
 * Fallback favicon until a Site Icon is set in the Customizer, so browsers
 * do not show the generic WordPress logo.
 */
function tpm9_fallback_favicon() {
    if ( has_site_icon() ) {
        return;
    }
    printf( '<link rel="icon" href="%s" type="image/svg+xml">' . "\n", esc_url( TPM9_THEME_URI . '/assets/images/favicon.svg' ) );
}
add_action( 'wp_head', 'tpm9_fallback_favicon', 5 );
