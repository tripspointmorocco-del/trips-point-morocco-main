<?php
/**
 * Header actions: language, booking link and the menu button. Shared by the built-in header and
 * the Header actions block, so the two cannot drift.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$tpm9_show_book = (bool) get_theme_mod( 'mde_show_header_booking', true );
?>
<div class="tp-header__actions">
    <?php tpm9_language_switcher( 'header' ); ?>
    <?php if ( $tpm9_show_book ) : ?>
        <?php echo tpm9_button( tpm9_opt( 'book_label', __( 'Book now', 'mde' ) ), tpm9_header_book_url(), 'primary', array( 'size' => 'sm', 'class' => 'tp-header__book' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    <?php endif; ?>
    <button class="tp-header__toggle" type="button" aria-controls="tp-drawer" aria-expanded="false" data-menu-toggle>
        <?php echo tpm9_icon( 'menu', 24 ); // phpcs:ignore ?>
        <span class="screen-reader-text"><?php echo esc_html( get_theme_mod( 'mde_ui_open_menu', __( 'Open menu', 'mde' ) ) ); ?></span>
    </button>
</div>
