<?php
/**
 * Default page template.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
get_header();
?>
<main id="primary" tabindex="-1" class="tp-main">
    <?php while ( have_posts() ) : the_post(); ?>
        <?php
        $tpm9_commerce_page = class_exists( 'WooCommerce' ) ? false : array_search( get_the_ID(), array(
            'shop'     => (int) get_option( 'woocommerce_shop_page_id' ),
            'cart'     => (int) get_option( 'woocommerce_cart_page_id' ),
            'checkout' => (int) get_option( 'woocommerce_checkout_page_id' ),
            'account'  => (int) get_option( 'woocommerce_myaccount_page_id' ),
        ), true );
        $tpm9_show_content  = ! post_password_required();
        // Long legal pages get the guides' contents list beside the text (built by app.js).
        $tpm9_legal = $tpm9_show_content && is_page( array( 'terms-and-conditions', 'refund-policy', 'privacy-policy' ) );
        $tpm9_toc_label = __( 'On this page', 'mde' );
        tpm9_page_header( array(
            'post'   => get_post(),
            'title'  => get_the_title(),
            'intro'  => has_excerpt() ? esc_html( get_the_excerpt() ) : '',
            'crumbs' => array(
                array( get_theme_mod( 'mde_label_home', __( 'Home', 'mde' ) ), tpm9_localized_home_url() ),
                array( get_the_title(), '' ),
            ),
        ) );
        ?>
        <article <?php post_class( 'tp-section tp-section--paper' . ( $tpm9_legal ? ' tp-article tp-article--guide tp9-legal tp9-legal--' . get_post_field( 'post_name' ) : '' ) ); ?>>
            <?php if ( has_post_thumbnail() ) : ?>
                <figure class="tp-container tp-container--narrow tp-article__image tp-article__image--wide"><?php the_post_thumbnail( 'large', array( 'loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async', 'sizes' => '(min-width: 840px) 760px, calc(100vw - 2.5rem)' ) ); ?></figure>
            <?php endif; ?>
            <?php if ( $tpm9_legal ) : ?>
            <div class="tp-container tp-article__layout">
                <aside class="tp-article__toc" data-guide-toc hidden>
                    <details>
                        <summary><?php echo esc_html( $tpm9_toc_label ); ?></summary>
                        <nav aria-label="<?php echo esc_attr( $tpm9_toc_label ); ?>"><ol></ol></nav>
                    </details>
                </aside>
                <div class="tp-prose tp-article__body"><div class="tp-article__content">
            <?php else : ?>
            <div class="tp-container tp-container--narrow tp-prose">
            <?php endif; ?>
                <?php
                if ( $tpm9_commerce_page && $tpm9_show_content && '' === trim( wp_strip_all_tags( get_the_content() ) ) ) {
                    get_template_part( 'template-parts/commerce/inactive', null, array( 'page' => $tpm9_commerce_page ) );
                } else {
                    if ( $tpm9_legal && is_page( 'privacy-policy' ) ) {
                        add_filter( 'the_content', 'tpm9_list_leads', 20 );
                    }
                    the_content();
                }
                wp_link_pages( array( 'before' => '<nav class="tp-page-links">', 'after' => '</nav>' ) );
                ?>
            <?php if ( $tpm9_legal ) : ?>
                </div></div>
            <?php endif; ?>
            </div>
        </article>
        <?php if ( $tpm9_show_content && ( ! empty( $args['tour_collection'] ) || 'shop' === $tpm9_commerce_page ) ) : ?>
            <?php get_template_part( 'template-parts/tours/collection', null, array( 'showcase' => 'shop' === $tpm9_commerce_page ) ); ?>
        <?php endif; ?>
        <?php if ( comments_open() || get_comments_number() ) : ?>
            <div class="tp-container tp-container--narrow tp-section--tight"><?php comments_template(); ?></div>
        <?php endif; ?>
    <?php endwhile; ?>
</main>
<?php
get_footer();
