<?php
/**
 * Trip-planning CTA for standard posts and travel guides.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$tpm9_is_guide    = ! empty( $args['travel_guide'] );
$tpm9_tag         = $tpm9_is_guide ? 'section' : 'aside';
$tpm9_button_args = array( 'class' => $tpm9_is_guide ? '' : 'tp-btn--block' );
?>
<<?php echo $tpm9_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="<?php echo $tpm9_is_guide ? 'tp-article__final' : 'tp-article__aside'; ?>" <?php if ( $tpm9_is_guide ) : ?>aria-labelledby="tp-guide-cta-title"<?php endif; ?>>
    <div class="tp-cta-card">
        <p class="tp-kicker"><?php echo esc_html( get_theme_mod( 'mde_post_sidebar_kicker', __( 'Plan your trip', 'mde' ) ) ); ?></p>
        <h2 class="tp-cta-card__title"<?php if ( $tpm9_is_guide ) : ?> id="tp-guide-cta-title"<?php endif; ?>><?php echo esc_html( get_theme_mod( 'mde_post_sidebar_title', __( 'Turn this guide into a real itinerary', 'mde' ) ) ); ?></h2>
        <p><?php echo esc_html( get_theme_mod( 'mde_post_sidebar_text', __( 'Compare tours, check durations and ask our team before you book.', 'mde' ) ) ); ?></p>
        <?php echo tpm9_button( get_theme_mod( 'mde_post_sidebar_button_label', __( 'Explore tours', 'mde' ) ), tpm9_destination( 'article', tpm9_tours_archive_url() ), 'primary', $tpm9_button_args ); // phpcs:ignore ?>
        <?php if ( ! $tpm9_is_guide ) : ?>
            <?php $tpm9_wa = tpm9_whatsapp_chat_url(); ?>
            <?php echo tpm9_button( $tpm9_wa ? get_theme_mod( 'mde_post_sidebar_whatsapp_label', __( 'Ask on WhatsApp', 'mde' ) ) : get_theme_mod( 'mde_label_contact_team', __( 'Contact us', 'mde' ) ), tpm9_destination( 'article_chat', $tpm9_wa ?: tpm9_page_url( 'contact' ) ), 'outline', $tpm9_button_args + array( 'external' => (bool) $tpm9_wa ) ); // phpcs:ignore ?>
        <?php endif; ?>
    </div>
</<?php echo $tpm9_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
