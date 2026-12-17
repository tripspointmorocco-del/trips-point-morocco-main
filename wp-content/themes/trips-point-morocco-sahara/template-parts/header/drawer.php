<?php
/**
 * Mobile navigation drawer (native <dialog>: focus trap, Esc and inert
 * background come from the browser).
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<dialog id="tp-drawer" class="tp-drawer" aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_mobile_menu', __( 'Mobile menu', 'mde' ) ) ); ?>" data-drawer>
    <div class="tp-drawer__panel">
        <div class="tp-drawer__head">
            <?php tpm9_branding( 'tp-brand' ); ?>
            <button class="tp-icon-btn" type="button" data-menu-close>
                <?php echo tpm9_icon( 'close', 24 ); // phpcs:ignore ?>
                <span class="screen-reader-text"><?php echo esc_html( get_theme_mod( 'mde_ui_close_menu', __( 'Close menu', 'mde' ) ) ); ?></span>
            </button>
        </div>
        <nav class="tp-drawer__nav" aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_mobile_menu', __( 'Mobile menu', 'mde' ) ) ); ?>">
            <?php tpm9_primary_menu( 'drawer' ); ?>
        </nav>
        <?php if ( get_theme_mod( 'mde_show_header_booking', true ) ) : ?>
            <div class="tp-drawer__cta">
                <?php echo tpm9_button( tpm9_opt( 'book_label', __( 'Book now', 'mde' ) ), tpm9_header_book_url(), 'primary', array( 'class' => 'tp-btn--block', 'size' => 'lg' ) ); // phpcs:ignore ?>
            </div>
        <?php endif; ?>
        <?php if ( tpm9_language_links() && get_theme_mod( 'mde_show_drawer_language', true ) ) : ?>
            <div class="tp-drawer__lang">
                <p class="tp-drawer__label"><?php echo esc_html( get_theme_mod( 'mde_ui_language', __( 'Language', 'mde' ) ) ); ?></p>
                <?php tpm9_language_switcher( 'drawer' ); ?>
            </div>
        <?php endif; ?>
    </div>
</dialog>
