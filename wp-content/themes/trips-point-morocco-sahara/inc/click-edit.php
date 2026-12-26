<?php
/**
 * "Edit visually": the live preview with a pencil on each component.
 *
 * Text that lives in a page's blocks is not a setting, so it gets a button that opens
 * the page editor instead.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Pencil id => array( CSS selector, settings; the first one is opened on click ). */
function tpm9_click_targets() {
    // Homepage sections carry data-tpm9-part only when the theme draws them from these settings.
    $part = static function ( $name, $inside = '' ) {
        return '[data-tpm9-part="' . $name . '"]' . ( $inside ? ' ' . $inside : '' );
    };
    return array(
        // Every page.
        'brand'          => array( '.tp-header .tp-brand', array( 'blogname' ) ),
        'book'           => array( '.tp-header__book', array( 'mde_book_label', 'mde_book_url' ) ),
        'footer_about'   => array( '.tp-footer__about', array( 'mde_footer_about' ) ),
        'footer_contact' => array( '.tp-footer__contact', array( 'mde_phone', 'mde_email', 'mde_address', 'mde_hours' ) ),
        'footer_social'  => array( '.tp-footer__social', array( 'mde_facebook', 'mde_instagram', 'mde_youtube', 'mde_tripadvisor' ) ),
        'footer_rights'  => array( '.tp-footer__copy', array( 'mde_footer_rights', 'mde_license' ) ),
        // Homepage.
        'hero_photo'     => array( $part( 'hero', '.tp-hero__slides' ), array( 'mde_hero_slide_1_image', 'mde_hero_slide_2_image', 'mde_hero_slide_3_image', 'mde_hero_slide_4_image', 'mde_hero_image' ) ),
        'hero_eyebrow'   => array( $part( 'hero', '.tp-hero__kicker' ), array( 'mde_hero_eyebrow' ) ),
        'hero_title'     => array( $part( 'hero', '.tp-hero__title' ), array( 'mde_hero_title', 'mde_hero_accent' ) ),
        'hero_lead'      => array( $part( 'hero', '.tp-hero__lead' ), array( 'mde_hero_subtitle' ) ),
        'hero_buttons'   => array( $part( 'hero', '.tp-hero__actions' ), array( 'mde_hero_cta', 'mde_hero_cta2', 'mde_hero_cta_url', 'mde_hero_cta2_url' ) ),
        'trust'          => array( $part( 'trust' ), array( 'mde_trust_1_title', 'mde_trust_1_text', 'mde_trust_2_title', 'mde_trust_2_text', 'mde_trust_3_title', 'mde_trust_3_text', 'mde_trust_4_title', 'mde_trust_4_text' ) ),
        'tours'          => array( $part( 'tours' ), array( 'mde_tours_title', 'mde_tours_kicker', 'mde_tours_intro' ) ),
        'comparison'     => array( $part( 'comparison' ), array( 'mde_comparison_title', 'mde_comparison_kicker', 'mde_comparison_intro', 'mde_compare_col_1', 'mde_compare_col_2', 'mde_compare_col_3' ) ),
        'why'            => array( $part( 'why' ), array( 'mde_why_title', 'mde_why_kicker', 'mde_why_intro' ) ),
        'story'          => array( $part( 'story' ), array( 'mde_story_heading' ) ),
        'reviews'        => array( $part( 'reviews' ), array( 'mde_reviews_title', 'mde_reviews_kicker', 'mde_reviews_intro' ) ),
        'faq'            => array( $part( 'faq' ), array( 'mde_faq_title', 'mde_faq_kicker', 'mde_faq_intro', 'mde_faq_more_text', 'mde_faq_image' ) ),
        'guides'         => array( $part( 'blog' ), array( 'mde_blog_title', 'mde_blog_kicker', 'mde_blog_intro', 'mde_blog_all_label' ) ),
        'final'          => array( $part( 'final' ), array( 'mde_final_title', 'mde_final_text', 'mde_final_label', 'mde_final_url', 'mde_final_secondary_label', 'mde_final_secondary_url' ) ),
        // Tour pages.
        'tour_tabs'      => array( '.tpm92-tabs', array( 'mde_label_overview', 'mde_label_itinerary', 'mde_label_included', 'mde_label_info', 'mde_label_faq_short', 'mde_label_reviews' ) ),
        'tour_overview'  => array( '.single-mde_tour #overview', array( 'mde_label_overview', 'mde_label_highlights', 'mde_tour_fit_heading' ) ),
        'tour_itinerary' => array( '.single-mde_tour #itinerary', array( 'mde_label_itinerary', 'mde_tour_timeline_heading', 'mde_tour_accommodation_heading', 'mde_label_day' ) ),
        'tour_included'  => array( '.single-mde_tour #included', array( 'mde_label_whats_included', 'mde_label_included', 'mde_label_not_included' ) ),
        'tour_info'      => array( '.single-mde_tour #info', array( 'mde_label_important', 'mde_label_free_cancellation', 'mde_label_bring', 'mde_label_not_suitable' ) ),
        'tour_faq'       => array( '.single-mde_tour #faq', array( 'mde_label_faq', 'mde_label_have_question', 'mde_label_ask_anything' ) ),
        'tour_reviews'   => array( '.single-mde_tour #reviews', array( 'mde_label_customer_reviews' ) ),
        'tour_quote'     => array( '.tp-tour-quote', array( 'mde_tour_quote_title', 'mde_tour_quote_intro', 'mde_tour_quote_label', 'mde_tour_quote_whatsapp_label' ) ),
        'tour_strip'     => array( '.tpm92-booking-strip', array( 'mde_tour_strip_whatsapp_label', 'mde_tour_strip_whatsapp_draft' ) ),
        // Tour list.
        'tour_filters'   => array( '.tp-archive-bar', array( 'mde_label_sort_by', 'mde_label_show_tours', 'mde_label_filter_destination', 'mde_label_filter_type', 'mde_show_archive_filters' ) ),
        // Travel guides.
        'guide_filters'  => array( '.tp-chips', array( 'mde_blog_all_guides_label', 'mde_blog_page_title', 'mde_blog_page_kicker', 'mde_blog_page_intro' ) ),
        'blog_cta'       => array( $part( 'blog-cta' ), array( 'mde_blog_cta_title', 'mde_blog_cta_text', 'mde_blog_cta_primary_label', 'mde_blog_cta_primary_url', 'mde_blog_cta_secondary_label', 'mde_blog_cta_secondary_url' ) ),
        'guide_contents' => array( '.tp-article__toc', array( 'mde_guide_contents_label' ) ),
        'guide_related'  => array( '.tp-related-guides', array( 'mde_post_related_title', 'mde_post_related_kicker' ) ),
        // Forms and the not-found page.
        'contact_form'   => array( '.tpm-enquiry:not(.tpm-enquiry--plan)', array( 'mde_contact_form_title', 'mde_contact_form_intro', 'mde_contact_form_name_label', 'mde_contact_form_submit' ) ),
        'plan_form'      => array( '.tpm-enquiry--plan', array( 'mde_plan_form_title', 'mde_plan_form_intro', 'mde_plan_form_destinations_label', 'mde_plan_form_submit' ) ),
        'not_found'      => array( '.tp-notfound', array( 'mde_404_title', 'mde_404_kicker', 'mde_404_text', 'mde_404_label' ) ),
    );
}

add_action( 'customize_register', static function ( $wp_customize ) {
    if ( ! isset( $wp_customize->selective_refresh ) ) {
        return;
    }
    // No render callback: a change reloads the preview, so the page is always what visitors get.
    foreach ( tpm9_click_targets() as $id => $target ) {
        $wp_customize->selective_refresh->add_partial( 'tpm9_' . $id, array( 'selector' => $target[0], 'settings' => $target[1] ) );
    }
}, 200 ); // After every setting exists.

/**
 * In the preview, text that lives in a page, post or tour gets a button to its editor:
 * one per homepage section the pencils cannot reach, and one for any other page.
 */
add_action( 'customize_preview_init', static function () {
    // Decided while the footer prints: the page and the signed-in user are known by then.
    add_action( 'wp_footer', static function () {
        $id = is_front_page() ? (int) get_option( 'page_on_front' ) : ( is_singular() ? get_queried_object_id() : 0 );
        if ( ! $id || ! current_user_can( 'edit_post', $id ) || ( is_front_page() && ! tpm9_home_uses_blocks( $id ) ) ) {
            return;
        }
        // get_edit_post_link() returns nothing inside the preview.
        $url = admin_url( 'post.php?action=edit&post=' . $id );
        ?>
        <script>
        (function () {
            var home = <?php echo is_front_page() ? 'true' : 'false'; ?>;
            var label = '\u270e ' + <?php echo wp_json_encode( is_front_page() ? __( 'Edit this section in the page editor', 'mde' ) : __( 'Edit this page\'s content', 'mde' ) ); ?>;
            document.querySelectorAll(home ? '.tp-main--home > *' : '.tp-main').forEach(function (part) {
                if (!part.offsetHeight || (home && (part.matches('[data-tpm9-part],style,script') || part.querySelector('[data-tpm9-part]')))) return;
                var button = document.createElement('button');
                button.type = 'button';
                button.textContent = label;
                button.style.cssText = 'position:absolute;z-index:20;right:12px;margin-top:' + (part.matches('.tp-hero, :has(.tp-hero)') ? '96px' : '8px') + ';padding:8px 12px;border:2px solid #fff;border-radius:999px;background:#0073aa;color:#fff;font:600 13px/1.2 sans-serif;cursor:pointer;box-shadow:0 2px 8px rgba(0,0,0,.3)';
                button.addEventListener('click', function () { wp.customize.preview.send('tpm9-open-editor', <?php echo wp_json_encode( $url ); ?>); });
                part.parentNode.insertBefore(button, part);
            });
        })();
        </script>
        <?php
    }, 100 );
} );

// The preview frame may not change the page itself, so it asks the window around it.
add_action( 'customize_controls_print_footer_scripts', static function () {
    ?>
    <script>
    wp.customize.bind('ready', function () {
        wp.customize.previewer.bind('tpm9-open-editor', function (url) { window.location.href = url; });
    });
    </script>
    <?php
}, 100 );

// WordPress's own "Customize" link already opens the preview on the current page; name it for what it does.
add_action( 'admin_bar_menu', static function ( $bar ) {
    $node = is_admin() ? null : $bar->get_node( 'customize' );
    if ( $node ) {
        $bar->add_node( array( 'id' => 'customize', 'title' => esc_html__( 'Edit visually', 'mde' ), 'href' => $node->href ) );
    }
}, 95 );
