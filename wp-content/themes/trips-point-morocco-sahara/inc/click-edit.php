<?php
/**
 * "Edit visually": the live preview with a pencil on each component.
 *
 * Text that lives in a page's blocks is not a setting, so it gets a button that opens
 * the page editor instead.
 *
 * Signed-in editors also get pencils on the tour or page itself, outside the preview.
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

/* Pencils on the page itself ------------------------------------------ */

/** The post being viewed, if this user may edit it; 0 otherwise. */
function tpm9_pencil_post() {
    if ( is_admin() || is_customize_preview() || ! is_admin_bar_showing() || ! is_singular() ) {
        return 0;
    }
    $id = get_queried_object_id();
    return current_user_can( 'edit_post', $id ) ? $id : 0;
}

/** Tour page parts: CSS selector => array( label, editor box to jump to; '' is the text at the top ). */
function tpm9_tour_pencils() {
    return array(
        '.tpm92-head'         => array( __( 'Title', 'mde' ), '' ),
        '.tpm92-gallery'      => array( __( 'Photos', 'mde' ), 'tpmtours3_gallery' ),
        '.tpm92-facts-frame'  => array( __( 'Duration and group', 'mde' ), 'tpmtours3_details' ),
        '.tpm92-booking-card' => array( __( 'Price and booking', 'mde' ), 'tpmtours3_details' ),
        '#overview'           => array( __( 'Overview text', 'mde' ), '' ),
        '.tpm92-highlights'   => array( __( 'Highlights', 'mde' ), 'tpmtours3_details' ),
        '#itinerary'          => array( __( 'Days', 'mde' ), 'tpmtours3_itinerary' ),
        '.tpm92-timeline-wrap' => array( __( 'Timeline', 'mde' ), 'tpm9-timeline' ),
        '#included'           => array( __( 'Included', 'mde' ), 'tpmtours3_details' ),
        '#info'               => array( __( 'Good to know', 'mde' ), 'tpmtours3_details' ),
        '#faq'                => array( __( 'Questions', 'mde' ), 'tpmtours3_faq' ),
        '#tour-prices'        => array( __( 'Group prices', 'mde' ), 'tpm9-group-prices' ),
        '#reviews'            => array( __( 'Reviews', 'mde' ), 'tpm9-review-slots' ),
    );
}

add_action( 'admin_bar_menu', static function ( $bar ) {
    if ( tpm9_pencil_post() ) {
        $bar->add_node( array( 'id' => 'tpm9-pencils', 'title' => esc_html__( 'Pencils on / off', 'mde' ), 'href' => '#' ) );
    }
}, 96 );

add_action( 'wp_footer', static function () {
    $id = tpm9_pencil_post();
    if ( ! $id ) {
        return;
    }
    $data = array(
        'url'   => admin_url( 'post.php?action=edit&post=' . $id ),
        'tour'  => 'mde_tour' === get_post_type( $id ) ? tpm9_tour_pencils() : null,
        'label' => __( 'Edit this part', 'mde' ),
    );
    ?>
    <style>
    .tpm9-pencil{position:absolute;z-index:9990;display:flex;align-items:center;gap:4px;min-width:32px;height:32px;padding:0 10px;justify-content:center;border:2px solid #fff;border-radius:999px;background:#0a6c74;color:#fff!important;font:600 12px/1 sans-serif;text-decoration:none!important;box-shadow:0 2px 8px rgba(0,0,0,.35)}
    .tpm9-pencil:hover,.tpm9-pencil:focus{background:#0073aa;outline:2px solid #ffb900}
    .tpm9-pencils-off .tpm9-pencil{display:none!important}
    /* A pencil icon on phones: the words push the profile picture onto the menu button. */
    @media (max-width:782px){
        #wpadminbar li#wp-admin-bar-tpm9-pencils{display:block}
        #wpadminbar li#wp-admin-bar-tpm9-pencils a{font-size:0;padding:0 12px}
        #wpadminbar li#wp-admin-bar-tpm9-pencils a::before{content:'\270e';font-size:22px;line-height:46px}
    }
    </style>
    <script>
    (function (data) {
        // Drawn over the page, so the layout is exactly what visitors see.
        var main = document.querySelector('.tp-main');
        if (!main) return;
        var pins = [];
        var add = function (part, label, href, name) {
            var a = document.createElement('a');
            a.className = 'tpm9-pencil';
            a.href = href;
            a.textContent = '\u270e' + (label ? ' ' + label : '');
            a.title = a.ariaLabel = name;
            document.body.appendChild(a);
            pins.push([a, part]);
        };
        if (data.tour) {
            Object.keys(data.tour).forEach(function (selector) {
                var part = document.querySelector(selector), item = data.tour[selector];
                if (part) add(part, item[0], data.url + (item[1] ? '&tpm9_box=' + item[1] : ''), data.label + ': ' + item[0]);
            });
        } else {
            var home = main.classList.contains('tp-main--home');
            var holder = home ? main : (main.querySelector('.tp-article__content') || main.querySelector('article > .tp-prose') || main);
            var title = !home && main.querySelector('.tp-page-header');
            if (title) add(title, '', data.url, data.label);
            Array.prototype.forEach.call(holder.children, function (part) {
                if (part.matches('style,script,.tp-page-header')) return;
                // Section wrappers have no box of their own; pin what is inside.
                if (!part.offsetHeight) part = part.firstElementChild;
                if (!part || !part.offsetHeight) return;
                var words = (part.querySelector('h1,h2,h3,h4,p,li,a') || part).textContent.trim().slice(0, 40);
                add(part, '', data.url + (words ? '&tpm9_find=' + encodeURIComponent(words) : ''), data.label);
            });
        }
        var place = function () {
            pins.forEach(function (pin) {
                var box = pin[1].getBoundingClientRect();
                pin[0].style.visibility = box.height ? '' : 'hidden';
                pin[0].style.top = (box.top + window.scrollY + 6) + 'px';
                pin[0].style.left = Math.max(6, box.right + window.scrollX - pin[0].offsetWidth - 6) + 'px';
            });
        };
        var later = function () { window.requestAnimationFrame(place); };
        ['load', 'resize', 'scroll'].forEach(function (event) { window.addEventListener(event, later, { passive: true }); });
        if (window.ResizeObserver) new ResizeObserver(later).observe(document.body);
        place();

        var off = function (value) { document.documentElement.classList.toggle('tpm9-pencils-off', value); };
        off(window.localStorage.getItem('tpm9PencilsOff') === '1');
        var toggle = document.querySelector('#wp-admin-bar-tpm9-pencils a');
        if (toggle) toggle.addEventListener('click', function (e) {
            e.preventDefault();
            var value = !document.documentElement.classList.contains('tpm9-pencils-off');
            window.localStorage.setItem('tpm9PencilsOff', value ? '1' : '0');
            off(value);
            place();
        });
    })(<?php echo wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ); ?>);
    </script>
    <?php
}, 100 );

/** In the editor, go to what the pencil pointed at: a box, or the block holding those words. */
add_action( 'admin_footer-post.php', static function () {
    ?>
    <script>
    (function () {
        var params = new URLSearchParams(window.location.search);
        var box = params.get('tpm9_box'), words = params.get('tpm9_find');
        if (!box && !words) return;
        var plain = function (text) { return String(text).replace(/<[^>]*>/g, '').replace(/&[a-z#0-9]+;/gi, '').replace(/[^\p{L}\p{N}]/gu, '').toLowerCase(); };
        var find = function (blocks, wanted) {
            for (var i = 0; i < blocks.length; i++) {
                var inner = find(blocks[i].innerBlocks, wanted);
                if (inner) return inner;
                if (plain(Object.values(blocks[i].attributes).join(' ')).indexOf(wanted) !== -1) return blocks[i].clientId;
            }
        };
        var tries = 0, timer = window.setInterval(function () {
            var done = false;
            if (box) {
                // The boxes sit in a panel that starts closed.
                if (window.wp && wp.data) wp.data.dispatch('core/preferences').set('core/edit-post', 'metaBoxesMainIsOpen', true);
                var el = document.getElementById(box);
                if (el && el.offsetParent && tries > 2) {
                    el.classList.remove('closed');
                    el.scrollIntoView({ block: 'start' });
                    done = true;
                }
            } else if (window.wp && wp.data && wp.data.select('core/block-editor')) {
                var id = find(wp.data.select('core/block-editor').getBlocks(), plain(words));
                if (id) {
                    wp.data.dispatch('core/block-editor').selectBlock(id);
                    done = true;
                }
            }
            if (done || ++tries > 40) window.clearInterval(timer);
        }, 500);
    })();
    </script>
    <?php
} );
