<?php
defined( 'ABSPATH' ) || exit;
$tpm_chat = tpm9_whatsapp_chat_url();
?>
<div class="tp-cta-card">
    <p class="tp-kicker"><?php echo esc_html( get_theme_mod( 'mde_post_sidebar_kicker', __( 'Plan your trip', 'mde' ) ) ); ?></p>
    <h2 class="tp-cta-card__title"><?php echo esc_html( get_theme_mod( 'mde_post_sidebar_title', __( 'Turn this guide into a real itinerary', 'mde' ) ) ); ?></h2>
    <p><?php echo esc_html( get_theme_mod( 'mde_post_sidebar_text', __( 'Compare tours, check durations and ask our team before you book.', 'mde' ) ) ); ?></p>
    <div class="tp-cta-card__actions">
        <?php
        echo tpm9_button( get_theme_mod( 'mde_post_sidebar_button_label', __( 'Explore tours', 'mde' ) ), tpm9_tours_archive_url() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo tpm9_button( $tpm_chat ? get_theme_mod( 'mde_post_sidebar_whatsapp_label', __( 'Ask on WhatsApp', 'mde' ) ) : get_theme_mod( 'mde_label_contact_team', __( 'Contact us', 'mde' ) ), $tpm_chat ?: tpm9_page_url( 'contact' ), 'outline', array( 'external' => (bool) $tpm_chat ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        ?>
    </div>
</div>
