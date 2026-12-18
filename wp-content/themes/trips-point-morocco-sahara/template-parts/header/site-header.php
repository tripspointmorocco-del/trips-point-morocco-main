<?php
/**
 * Sticky site header: brand, primary navigation, language, booking link.
 *
 * Transparent over the homepage hero, solid once the page scrolls
 * (`is-scrolled`, set by app.js).
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$tpm9_show_book = (bool) get_theme_mod( 'mde_show_header_booking', true );
$tpm9_is_guide = is_home() || is_category() || is_tag()
    || is_page( array( 'travel-guide', 'blog', 'blogs' ) ) || is_page_template( 'page-blog.php' )
    || ( is_singular( 'post' ) && tpm9_post_is_guide( get_queried_object() ) );
?>
<header class="tp-header<?php echo is_front_page() && get_theme_mod( 'mde_show_hero', true ) ? ' tp-header--overlay' : ''; ?><?php echo $tpm9_is_guide ? ' tp-header--travel-guide' : ''; ?>" data-header>
    <div class="tp-container tp-header__inner">
        <?php tpm9_branding( 'tp-brand', true ); ?>

        <nav class="tp-header__nav" aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_primary_menu', __( 'Primary menu', 'mde' ) ) ); ?>">
            <?php tpm9_primary_menu( 'desktop' ); ?>
        </nav>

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
    </div>
</header>
