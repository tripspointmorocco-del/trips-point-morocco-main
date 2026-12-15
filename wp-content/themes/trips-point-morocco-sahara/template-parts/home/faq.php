<?php
/**
 * Homepage section: frequently asked questions (MDE FAQ posts).
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$tpm9_count = isset( $args['count'] ) ? max( 1, min( 12, absint( $args['count'] ) ) ) : tpm9_display_count( 'mde_home_faq_count', 7 );
// A question saved twice (an old and a new copy) is shown once: fetch a few extra, keep the
// first of each title.
$tpm9_faqs = post_type_exists( 'mde_faq' ) ? get_posts( array(
    'post_type'   => 'mde_faq',
    'numberposts' => $tpm9_count + 12,
    'post_status' => 'publish',
    'orderby'     => 'menu_order title',
    'order'       => 'ASC',
) ) : array();
$tpm9_faqs = array_slice( tpm9_unique_by_title( $tpm9_faqs ), 0, $tpm9_count );
if ( ! $tpm9_faqs ) {
    return;
}
$tpm9_image = absint( get_theme_mod( 'mde_faq_image' ) );
$tpm9_inner = ! empty( $args['inner_only'] );
$tpm9_name  = $tpm9_inner ? wp_unique_id( 'tp-home-faq-' ) : 'tp-home-faq';
?>
<?php if ( ! $tpm9_inner ) : ?>
<section class="tp-section tp-section--sand" aria-labelledby="tp-faq-title">
    <div class="tp-container tp-split">
        <div class="tp-split__aside">
            <?php
            tpm9_section_head( array(
                'kicker' => tpm9_mod( 'mde_faq_kicker' ),
                'title'  => tpm9_mod( 'mde_faq_title' ),
                'intro'  => tpm9_mod( 'mde_faq_intro' ),
                'id'     => 'tp-faq-title',
            ) );
            if ( $tpm9_image ) {
                echo '<div class="tp-split__media">' . wp_get_attachment_image( $tpm9_image, 'mde-card', false, array( 'loading' => 'lazy', 'decoding' => 'async' ) ) . '</div>';
            }
            $tpm9_wa = tpm9_whatsapp_chat_url();
            if ( $tpm9_wa ) {
                echo '<p class="tp-split__more">' . esc_html( get_theme_mod( 'mde_faq_more_text', __( 'Something else on your mind?', 'mde' ) ) ) . ' <a href="' . esc_url( $tpm9_wa ) . '" target="_blank" rel="noopener">' . esc_html( get_theme_mod( 'mde_faq_more_link', __( 'Ask us on WhatsApp', 'mde' ) ) ) . '</a></p>';
            }
            ?>
        </div>
<?php endif; ?>
        <div class="tp-accordion" data-accordion>
            <?php foreach ( $tpm9_faqs as $tpm9_faq ) : ?>
                <details class="tp-accordion__item" name="<?php echo esc_attr( $tpm9_name ); ?>">
                    <summary><span><?php echo esc_html( $tpm9_faq->post_title ); ?></span><?php echo tpm9_icon( 'plus', 20, 'tp-accordion__icon' ); // phpcs:ignore ?></summary>
                    <div class="tp-accordion__body tp-prose"><?php echo wp_kses_post( wpautop( $tpm9_faq->post_content ) ); ?></div>
                </details>
            <?php endforeach; ?>
        </div>
<?php if ( ! $tpm9_inner ) : ?>
    </div>
</section>
<?php endif; ?>
