<?php
/**
 * Site footer: brand and contact, three link columns (the last also holds
 * the language links), legal bar.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$tpm9_address = (string) tpm9_opt( 'address' );
$tpm9_phone   = trim( (string) tpm9_opt( 'phone' ) );
$tpm9_email   = sanitize_email( (string) tpm9_opt( 'email' ) );
$tpm9_edit    = tpm9_canvas_site(); // In the canvas, empty lines are shown so they can be filled in.
$tpm9_social  = array();
foreach ( array( 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'tripadvisor' => 'Tripadvisor' ) as $tpm9_key => $tpm9_label ) {
    $tpm9_url = esc_url( (string) tpm9_opt( $tpm9_key ) );
    if ( $tpm9_url ) {
        $tpm9_social[ $tpm9_key ] = array( $tpm9_label, $tpm9_url );
    }
}
$tpm9_columns = array(
    'footer_tours' => get_theme_mod( 'mde_footer_tours_title', __( 'Desert tours', 'mde' ) ),
    'footer_trips' => get_theme_mod( 'mde_footer_trips_title', __( 'Day trips', 'mde' ) ),
    'footer_links' => get_theme_mod( 'mde_footer_info_title', __( 'Help and info', 'mde' ) ),
);
$tpm9_title_keys = array( 'footer_tours' => 'mde_footer_tours_title', 'footer_trips' => 'mde_footer_trips_title', 'footer_links' => 'mde_footer_info_title' );
?>
<footer class="tp-footer">
    <div class="tp-container tp-footer__grid">
        <div class="tp-footer__brand">
            <?php tpm9_branding( 'tp-brand tp-brand--light' ); ?>
            <div class="tp-footer__about"<?php echo $tpm9_edit ? ' data-tpm9-site="mde_footer_about"' : ''; ?>><?php echo wp_kses_post( wpautop( tpm9_mod( 'mde_footer_about' ) ) ); ?></div>
            <?php if ( $tpm9_edit || $tpm9_address || preg_replace( '/\D+/', '', $tpm9_phone ) || $tpm9_email || tpm9_opt( 'hours' ) ) : ?>
                <ul class="tp-footer__contact">
                    <?php if ( $tpm9_edit || $tpm9_address ) : ?>
                        <li><?php echo tpm9_icon( 'pin', 18 ); // phpcs:ignore ?><span><?php echo tpm9_canvas_site_text( 'mde_address', $tpm9_address ); // phpcs:ignore ?></span></li>
                    <?php endif; ?>
                    <?php if ( $tpm9_edit || preg_replace( '/\D+/', '', $tpm9_phone ) ) : ?>
                        <li><?php echo tpm9_icon( 'phone', 18 ); // phpcs:ignore ?><a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^+0-9]/', '', $tpm9_phone ) ); ?>"><?php echo tpm9_canvas_site_text( 'mde_phone', $tpm9_phone ); // phpcs:ignore ?></a></li>
                    <?php endif; ?>
                    <?php if ( $tpm9_edit || $tpm9_email ) : ?>
                        <li><?php echo tpm9_icon( 'mail', 18 ); // phpcs:ignore ?><a href="<?php echo esc_url( 'mailto:' . $tpm9_email ); ?>"><?php echo tpm9_canvas_site_text( 'mde_email', $tpm9_email ); // phpcs:ignore ?></a></li>
                    <?php endif; ?>
                    <?php if ( $tpm9_edit || tpm9_opt( 'hours' ) ) : ?>
                        <li><?php echo tpm9_icon( 'clock', 18 ); // phpcs:ignore ?><span><?php echo tpm9_canvas_site_text( 'mde_hours', tpm9_opt( 'hours' ) ); // phpcs:ignore ?></span></li>
                    <?php endif; ?>
                </ul>
            <?php endif; ?>
            <?php if ( $tpm9_social ) : ?>
                <ul class="tp-footer__social">
                    <?php foreach ( $tpm9_social as $tpm9_key => $tpm9_item ) : ?>
                        <li><a href="<?php echo esc_url( $tpm9_item[1] ); ?>" target="_blank" rel="noopener"><?php echo tpm9_icon( $tpm9_key, 20 ); // phpcs:ignore ?><span class="screen-reader-text"><?php echo esc_html( $tpm9_item[0] ); ?></span></a></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <?php foreach ( $tpm9_columns as $tpm9_location => $tpm9_title ) : ?>
            <div class="tp-footer__col">
                <nav aria-label="<?php echo esc_attr( $tpm9_title ); ?>">
                    <h2 class="tp-footer__title"><?php echo tpm9_canvas_site_text( $tpm9_title_keys[ $tpm9_location ], $tpm9_title ); // phpcs:ignore ?></h2>
                    <?php tpm9_footer_menu( $tpm9_location ); ?>
                </nav>
                <?php if ( 'footer_links' === $tpm9_location && tpm9_language_links() && get_theme_mod( 'mde_show_footer_language', true ) ) : ?>
                    <div class="tp-footer__lang">
                        <h2 class="tp-footer__title"><?php echo esc_html( get_theme_mod( 'mde_ui_language', __( 'Language', 'mde' ) ) ); ?></h2>
                        <?php tpm9_language_switcher( 'footer' ); ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="tp-container tp-footer__bottom">
        <p class="tp-footer__copy">
            &copy; <?php echo esc_html( wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' ) ); ?>. <?php echo tpm9_canvas_site_text( 'mde_footer_rights', get_theme_mod( 'mde_footer_rights', __( 'All rights reserved.', 'mde' ) ) ); // phpcs:ignore ?>
            <?php if ( $tpm9_edit || tpm9_opt( 'license' ) ) : ?>
                <span class="tp-footer__license"><?php echo tpm9_canvas_site_text( 'mde_license', tpm9_opt( 'license' ) ); // phpcs:ignore ?></span>
            <?php endif; ?>
        </p>
        <?php
        if ( has_nav_menu( 'footer_legal' ) ) {
            wp_nav_menu( array( 'theme_location' => 'footer_legal', 'container' => false, 'depth' => 1, 'menu_class' => 'tp-footer__legal' ) );
        } elseif ( function_exists( 'tpm9_footer_legal_items' ) && tpm9_footer_legal_items() ) {
            // No legal menu assigned: link the Terms and Privacy pages.
            echo '<ul class="tp-footer__legal">';
            foreach ( tpm9_footer_legal_items() as $tpm9_legal ) {
                echo '<li><a href="' . esc_url( $tpm9_legal[1] ) . '">' . esc_html( $tpm9_legal[0] ) . '</a></li>';
            }
            echo '</ul>';
        }
        ?>
    </div>
</footer>
