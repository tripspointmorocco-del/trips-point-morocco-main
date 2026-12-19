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
$tpm9_header_layout = function_exists( 'tpm9_header_layout_html' ) ? tpm9_header_layout_html() : '';
$tpm9_is_guide = is_home() || is_category() || is_tag()
    || is_page( array( 'travel-guide', 'blog', 'blogs' ) ) || is_page_template( 'page-blog.php' )
    || ( is_singular( 'post' ) && tpm9_post_is_guide( get_queried_object() ) );
?>
<header class="tp-header<?php echo is_front_page() && get_theme_mod( 'mde_show_hero', true ) ? ' tp-header--overlay' : ''; ?><?php echo $tpm9_is_guide ? ' tp-header--travel-guide' : ''; ?>" data-header>
    <?php
    if ( function_exists( 'tpm9_render_announcement' ) ) {
        tpm9_render_announcement();
    }
    ?>
    <div class="tp-container tp-header__inner">
        <?php if ( '' !== $tpm9_header_layout ) : ?>
            <?php echo $tpm9_header_layout; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered blocks. ?>
        <?php else : ?>
            <?php tpm9_branding( 'tp-brand', true ); ?>

            <nav class="tp-header__nav" aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_primary_menu', __( 'Primary menu', 'mde' ) ) ); ?>">
                <?php tpm9_primary_menu( 'desktop' ); ?>
            </nav>

            <?php get_template_part( 'template-parts/header/actions' ); ?>
        <?php endif; ?>
    </div>
</header>
