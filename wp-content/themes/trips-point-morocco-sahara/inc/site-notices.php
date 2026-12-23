<?php
/**
 * Announcement bar and popup, edited as block layouts (Dashboard → Visual editing).
 *
 * Both are `tpm_layout` records of type "announcement" and "popup". Neither exists until the
 * owner publishes it. Settings (dates, where to show, popup delay and repeat) are post meta,
 * edited in a box beside the layout. Dismissals are remembered in the visitor's browser and
 * reset whenever the content changes.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Starting content for the two layouts.
 */
function tpm9_notice_default_markup( $type ) {
    if ( 'announcement' === $type ) {
        return '<!-- wp:paragraph {"align":"center"} -->' . "\n"
            . '<p class="has-text-align-center">' . esc_html__( 'Free cancellation up to 7 days before departure.', 'mde' ) . ' <a href="' . esc_url( home_url( '/tours/' ) ) . '">' . esc_html__( 'See our tours', 'mde' ) . '</a></p>' . "\n"
            . '<!-- /wp:paragraph -->';
    }
    return '<!-- wp:heading {"textAlign":"center"} -->' . "\n"
        . '<h2 class="wp-block-heading has-text-align-center">' . esc_html__( 'Plan your Morocco trip', 'mde' ) . '</h2>' . "\n"
        . '<!-- /wp:heading -->' . "\n\n"
        . '<!-- wp:paragraph {"align":"center"} -->' . "\n"
        . '<p class="has-text-align-center">' . esc_html__( 'Tell us your dates and we will reply within a few hours.', 'mde' ) . '</p>' . "\n"
        . '<!-- /wp:paragraph -->' . "\n\n"
        . '<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->' . "\n"
        . '<div class="wp-block-buttons"><!-- wp:button -->' . "\n"
        . '<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url( home_url( '/contact/' ) ) . '">' . esc_html__( 'Contact us', 'mde' ) . '</a></div>' . "\n"
        . '<!-- /wp:button --></div>' . "\n"
        . '<!-- /wp:buttons -->';
}

/**
 * Settings for a notice layout, with defaults.
 *
 * @return array{start:string,end:string,scope:string,delay:int,days:int,style:string}
 */
function tpm9_notice_settings( $post_id ) {
    $scope = get_post_meta( $post_id, '_tpm9_n_scope', true );
    $delay = get_post_meta( $post_id, '_tpm9_n_delay', true );
    $days  = get_post_meta( $post_id, '_tpm9_n_days', true );
    return array(
        'start' => (string) get_post_meta( $post_id, '_tpm9_n_start', true ),
        'end'   => (string) get_post_meta( $post_id, '_tpm9_n_end', true ),
        'scope' => 'home' === $scope ? 'home' : 'all',
        'delay' => '' === $delay ? 8 : max( 0, min( 120, (int) $delay ) ),
        'days'  => '' === $days ? 7 : max( 0, min( 365, (int) $days ) ),
        'style' => 'corner' === get_post_meta( $post_id, '_tpm9_n_style', true ) ? 'corner' : 'center',
    );
}

/**
 * The live notice for a type as array( post, settings, html ), or null when it should not
 * show on this request (not published, empty, outside its dates or page scope).
 */
function tpm9_notice_active( $type ) {
    if ( is_admin() || is_feed() || is_embed() || is_customize_preview() ) {
        return null;
    }
    $post = function_exists( 'tpm9_layout_post' ) ? tpm9_layout_post( $type ) : null;
    if ( ! $post || ! has_blocks( $post->post_content ) ) {
        return null;
    }
    $set   = tpm9_notice_settings( $post->ID );
    $today = wp_date( 'Y-m-d' );
    if ( '' !== $set['start'] && $today < $set['start'] ) {
        return null;
    }
    if ( '' !== $set['end'] && $today > $set['end'] ) {
        return null;
    }
    if ( 'home' === $set['scope'] && ! is_front_page() ) {
        return null;
    }
    $html = trim( do_blocks( $post->post_content ) );
    if ( '' === wp_strip_all_tags( $html ) && false === strpos( $html, '<img' ) ) {
        return null;
    }
    return array( $post, $set, $html );
}

/**
 * Print the announcement bar. Called inside the header.
 */
function tpm9_render_announcement() {
    $notice = tpm9_notice_active( 'announcement' );
    if ( ! $notice ) {
        return;
    }
    list( $post, , $html ) = $notice;
    $key = 'tpm9n_a_' . $post->ID . '_' . substr( md5( $post->post_modified_gmt . $html ), 0, 8 );
    ?>
    <div class="tp-announce" data-announce data-key="<?php echo esc_attr( $key ); ?>" role="region" aria-label="<?php esc_attr_e( 'Announcement', 'mde' ); ?>">
        <div class="tp-container tp-announce__inner">
            <div class="tp-announce__text"><?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered blocks. ?></div>
            <button type="button" class="tp-announce__close" data-announce-close aria-label="<?php esc_attr_e( 'Dismiss announcement', 'mde' ); ?>">&times;</button>
        </div>
    </div>
    <script>try{if(localStorage.getItem(<?php echo wp_json_encode( $key ); ?>)){document.currentScript.previousElementSibling.hidden=true;}}catch(e){}</script>
    <?php
}

/**
 * Print the popup, hidden until app.js opens it. Called from footer.php.
 */
function tpm9_render_popup() {
    $notice = tpm9_notice_active( 'popup' );
    if ( ! $notice ) {
        return;
    }
    list( $post, $set, $html ) = $notice;
    $key = 'tpm9n_p_' . $post->ID . '_' . substr( md5( $post->post_modified_gmt . $html ), 0, 8 );
    ?>
    <dialog class="tp-popup<?php echo 'corner' === $set['style'] ? ' tp-popup--corner' : ''; ?>" data-popup data-key="<?php echo esc_attr( $key ); ?>" data-delay="<?php echo (int) $set['delay']; ?>" data-days="<?php echo (int) $set['days']; ?>" aria-label="<?php esc_attr_e( 'Special offer', 'mde' ); ?>">
        <button type="button" class="tp-popup__close" data-popup-close aria-label="<?php esc_attr_e( 'Close', 'mde' ); ?>">&times;</button>
        <div class="tp-popup__body"><?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered blocks. ?></div>
    </dialog>
    <?php
}

/* Settings box ---------------------------------------------------------------- */

function tpm9_notice_add_meta_box() {
    add_meta_box( 'tpm9-notice-settings', __( 'Show settings', 'mde' ), 'tpm9_notice_meta_box', 'tpm_layout', 'side' );
}
add_action( 'add_meta_boxes_tpm_layout', 'tpm9_notice_add_meta_box' );

function tpm9_notice_meta_box( $post ) {
    $type = get_post_meta( $post->ID, '_tpm9_layout_type', true );
    if ( ! in_array( $type, array( 'announcement', 'popup' ), true ) ) {
        echo '<p>' . esc_html__( 'No settings for this layout.', 'mde' ) . '</p>';
        return;
    }
    $set = tpm9_notice_settings( $post->ID );
    wp_nonce_field( 'tpm9_notice_' . $post->ID, 'tpm9_notice_nonce' );
    ?>
    <p><label><?php esc_html_e( 'Show from (optional)', 'mde' ); ?><br><input type="date" name="tpm9_n_start" value="<?php echo esc_attr( $set['start'] ); ?>"></label></p>
    <p><label><?php esc_html_e( 'Hide after (optional)', 'mde' ); ?><br><input type="date" name="tpm9_n_end" value="<?php echo esc_attr( $set['end'] ); ?>"></label></p>
    <p><label><?php esc_html_e( 'Where', 'mde' ); ?><br>
        <select name="tpm9_n_scope">
            <option value="all" <?php selected( $set['scope'], 'all' ); ?>><?php esc_html_e( 'Every page', 'mde' ); ?></option>
            <option value="home" <?php selected( $set['scope'], 'home' ); ?>><?php esc_html_e( 'Homepage only', 'mde' ); ?></option>
        </select></label></p>
    <?php if ( 'popup' === $type ) : ?>
        <p><label><?php esc_html_e( 'Style', 'mde' ); ?><br>
            <select name="tpm9_n_style">
                <option value="center" <?php selected( $set['style'], 'center' ); ?>><?php esc_html_e( 'Centred window', 'mde' ); ?></option>
                <option value="corner" <?php selected( $set['style'], 'corner' ); ?>><?php esc_html_e( 'Corner card (page stays usable)', 'mde' ); ?></option>
            </select></label></p>
        <p class="description"><?php esc_html_e( 'For a photo on the corner card, make an Image block the first block.', 'mde' ); ?></p>
        <p><label><?php esc_html_e( 'Open after (seconds)', 'mde' ); ?><br><input type="number" min="0" max="120" name="tpm9_n_delay" value="<?php echo (int) $set['delay']; ?>"></label></p>
        <p><label><?php esc_html_e( 'Show again after (days; 0 = every visit)', 'mde' ); ?><br><input type="number" min="0" max="365" name="tpm9_n_days" value="<?php echo (int) $set['days']; ?>"></label></p>
    <?php endif; ?>
    <p class="description"><?php esc_html_e( 'The notice shows only while this layout is published. Editing its content shows it again to visitors who closed it.', 'mde' ); ?></p>
    <?php
}

function tpm9_notice_save( $post_id ) {
    if ( ! isset( $_POST['tpm9_notice_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tpm9_notice_nonce'] ) ), 'tpm9_notice_' . $post_id ) ) {
        return;
    }
    if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }
    $date = static function ( $key ) {
        $v = isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
        return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '';
    };
    update_post_meta( $post_id, '_tpm9_n_start', $date( 'tpm9_n_start' ) );
    update_post_meta( $post_id, '_tpm9_n_end', $date( 'tpm9_n_end' ) );
    $scope = isset( $_POST['tpm9_n_scope'] ) ? sanitize_key( wp_unslash( $_POST['tpm9_n_scope'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
    update_post_meta( $post_id, '_tpm9_n_scope', 'home' === $scope ? 'home' : 'all' );
    if ( isset( $_POST['tpm9_n_style'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
        update_post_meta( $post_id, '_tpm9_n_style', 'corner' === sanitize_key( wp_unslash( $_POST['tpm9_n_style'] ) ) ? 'corner' : 'center' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
    }
    if ( isset( $_POST['tpm9_n_delay'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
        update_post_meta( $post_id, '_tpm9_n_delay', max( 0, min( 120, (int) $_POST['tpm9_n_delay'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
    }
    if ( isset( $_POST['tpm9_n_days'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
        update_post_meta( $post_id, '_tpm9_n_days', max( 0, min( 365, (int) $_POST['tpm9_n_days'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
    }
}
add_action( 'save_post_tpm_layout', 'tpm9_notice_save' );
