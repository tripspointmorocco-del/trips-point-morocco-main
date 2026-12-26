<?php
/**
 * Frequently asked questions for the homepage and tour listings.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$tpm9_count = isset( $args['count'] ) ? max( 1, min( 12, absint( $args['count'] ) ) ) : tpm9_display_count( 'mde_home_faq_count', 7 );
$tpm9_faqs = array();
foreach ( $args['tour_ids'] ?? array() as $tour_id ) {
    foreach ( tpm9_tour_list( $tour_id, 'faq' ) as $line ) {
        $parts = array_map( 'trim', explode( '|', $line, 2 ) );
        if ( '' === $parts[0] || '' === ( $parts[1] ?? '' ) ) {
            continue;
        }
        $key = mb_strtolower( $parts[0] );
        if ( isset( $tpm9_faqs[ $key ] ) ) {
            continue;
        }
        $tpm9_faqs[ $key ] = (object) array(
            'post_title'   => $parts[0],
            'post_content' => $parts[1],
            'tour_id'      => $tour_id,
        );
        if ( count( $tpm9_faqs ) >= $tpm9_count ) {
            break 2;
        }
    }
}
$tpm9_from_tours = ! empty( $tpm9_faqs );
if ( ! $tpm9_from_tours && post_type_exists( 'mde_faq' ) ) {
    // Use general questions when the selection has no saved answers.
    $tpm9_faqs = get_posts( array(
        'post_type'    => 'mde_faq',
        'numberposts'  => $tpm9_count + 12,
        'post_status'  => 'publish',
        'has_password' => false,
        'orderby'      => 'menu_order title',
        'order'        => 'ASC',
    ) );
    $tpm9_faqs = array_slice( tpm9_unique_by_title( $tpm9_faqs ), 0, $tpm9_count );
}
if ( ! $tpm9_faqs ) {
    return;
}
$tpm9_image = absint( get_theme_mod( 'mde_faq_image' ) );
$tpm9_inner = ! empty( $args['inner_only'] );
$tpm9_name  = $tpm9_inner ? wp_unique_id( 'tp-home-faq-' ) : 'tp-home-faq';
?>
<?php if ( ! $tpm9_inner ) : ?>
<section data-tpm9-part="faq" class="tp-section tp-section--sand" aria-labelledby="tp-faq-title">
    <div class="tp-container tp-split">
        <div class="tp-split__aside">
            <?php
            tpm9_section_head( array(
                'kicker' => $tpm9_from_tours ? $args['kicker'] : tpm9_mod( 'mde_faq_kicker' ),
                'title'  => tpm9_mod( 'mde_faq_title' ),
                'intro'  => tpm9_mod( 'mde_faq_intro' ),
                'id'     => 'tp-faq-title',
            ) );
            if ( $tpm9_image ) {
                echo '<div class="tp-split__media">' . wp_get_attachment_image( $tpm9_image, 'mde-card', false, array( 'loading' => 'lazy', 'decoding' => 'async' ) ) . '</div>';
            }
            $tpm9_wa = tpm9_destination( 'faq_chat', tpm9_whatsapp_chat_url() );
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
                    <div class="tp-accordion__body tp-prose">
                        <?php if ( $tpm9_from_tours ) : ?>
                            <p><a href="<?php echo esc_url( get_permalink( $tpm9_faq->tour_id ) ); ?>"><?php echo esc_html( get_the_title( $tpm9_faq->tour_id ) ); ?></a></p>
                        <?php endif; ?>
                        <?php echo wp_kses_post( wpautop( $tpm9_faq->post_content ) ); ?>
                    </div>
                </details>
            <?php endforeach; ?>
        </div>
<?php if ( ! $tpm9_inner ) : ?>
    </div>
</section>
<?php endif; ?>
