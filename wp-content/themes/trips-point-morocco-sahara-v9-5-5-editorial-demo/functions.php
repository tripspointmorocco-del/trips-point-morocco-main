<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! defined( 'TPM9_THEME_VERSION' ) ) define( 'TPM9_THEME_VERSION', '9.5.5' );
if ( ! defined( 'TPM9_THEME_DIR' ) ) define( 'TPM9_THEME_DIR', __DIR__ );
if ( ! defined( 'TPM9_THEME_URI' ) ) define( 'TPM9_THEME_URI', get_template_directory_uri() );

/** Multilingual helpers: Polylang + TranslatePress, with no hard dependency. */
function tpm9_current_lang() {
    if ( function_exists( 'pll_current_language' ) ) {
        $lang = pll_current_language( 'slug' );
        if ( $lang ) return sanitize_key( $lang );
    }
    return sanitize_key( determine_locale() );
}
function tpm9_localized_home_url() {
    if ( function_exists( 'pll_home_url' ) ) {
        $url = pll_home_url();
        if ( $url ) return $url;
    }
    return home_url( '/' );
}
function tpm9_page_url( $path ) {
    $path = trim( (string) $path, '/' );
    if ( '' === $path ) return tpm9_localized_home_url();
    $page = get_page_by_path( $path );
    if ( $page instanceof WP_Post && function_exists( 'pll_get_post' ) ) {
        $translated_id = pll_get_post( $page->ID );
        if ( $translated_id ) return get_permalink( $translated_id );
    }
    if ( function_exists( 'pll_home_url' ) ) {
        return trailingslashit( pll_home_url() ) . user_trailingslashit( $path );
    }
    return home_url( '/' . user_trailingslashit( $path ) );
}
function tpm9_tours_archive_url() {
    $url = post_type_exists( 'mde_tour' ) ? get_post_type_archive_link( 'mde_tour' ) : false;
    if ( $url ) return $url;
    return tpm9_page_url( 'tours' );
}
function tpm9_language_items() {
    $items = array();
    if ( function_exists( 'pll_the_languages' ) ) {
        $langs = pll_the_languages( array( 'raw' => 1, 'hide_if_empty' => 0, 'hide_if_no_translation' => 0 ) );
        if ( is_array( $langs ) ) {
            foreach ( $langs as $lang ) {
                $items[] = array(
                    'code' => isset($lang['slug']) ? strtoupper((string)$lang['slug']) : '',
                    'name' => isset($lang['name']) ? (string)$lang['name'] : '',
                    'url' => isset($lang['url']) ? (string)$lang['url'] : '',
                    'current' => ! empty($lang['current_lang']),
                );
            }
        }
        return $items;
    }
    if ( function_exists( 'trp_custom_language_switcher' ) && apply_filters( 'trp_allow_tp_to_run', true ) ) {
        $langs = trp_custom_language_switcher();
        if ( is_array( $langs ) ) {
            $current_locale = determine_locale();
            foreach ( $langs as $lang ) {
                $code = isset($lang['short_language_name']) ? (string)$lang['short_language_name'] : ( isset($lang['language_code']) ? (string)$lang['language_code'] : '' );
                $items[] = array(
                    'code' => strtoupper( substr( $code, 0, 2 ) ),
                    'name' => isset($lang['language_name']) ? (string)$lang['language_name'] : $code,
                    'url' => isset($lang['current_page_url']) ? (string)$lang['current_page_url'] : '',
                    'current' => isset($lang['language_code']) && 0 === stripos( $current_locale, (string)$lang['language_code'] ),
                );
            }
        }
    }
    return $items;
}
function tpm9_language_switcher( $mobile = false ) {
    $items = tpm9_language_items();
    if ( count( $items ) < 2 ) return;
    $current = null;
    foreach ( $items as $item ) { if ( ! empty($item['current']) ) { $current = $item; break; } }
    if ( ! $current ) $current = $items[0];
    $cls = $mobile ? 'tpm9-lang-switch tpm9-lang-switch--mobile' : 'tpm9-lang-switch';
    echo '<div class="'.esc_attr($cls).'" data-no-translation>';
    echo '<button type="button" class="tpm9-lang-current" aria-expanded="false" data-lang-toggle><span class="tpm9-lang-globe" aria-hidden="true">◎</span><span>'.esc_html($current['code']).'</span></button>';
    echo '<div class="tpm9-lang-menu" data-lang-menu>';
    foreach ( $items as $item ) {
        if ( empty($item['url']) ) continue;
        echo '<a href="'.esc_url($item['url']).'" hreflang="'.esc_attr(strtolower($item['code'])).'" class="'.(!empty($item['current'])?'is-current':'').'"><strong>'.esc_html($item['code']).'</strong><span>'.esc_html($item['name']).'</span></a>';
    }
    echo '</div></div>';
}

function tpm9_opt( $key, $default = '' ) { return get_theme_mod( 'mde_' . $key, $default ); }
function tpm9_phone() { return (string) tpm9_opt( 'phone', '+212 600 000 000' ); }
function tpm9_phone_raw() { return preg_replace( '/\D+/', '', tpm9_phone() ); }
function tpm9_email() { return sanitize_email( tpm9_opt( 'email', get_option( 'admin_email' ) ) ); }
function tpm9_whatsapp_url() { $n = preg_replace( '/\D+/', '', (string) tpm9_opt( 'whatsapp', tpm9_phone_raw() ) ); return $n ? 'https://wa.me/' . $n : tpm9_localized_home_url(); }
function tpm9_book_url() { $u = tpm9_opt( 'book_url' ); if ( $u ) return $u; return tpm9_tours_archive_url(); }
function tpm9_tour_booking_url( $post_id ) { $u = get_post_meta( $post_id, '_mde_booking_url', true ); if ( $u ) return esc_url_raw( $u ); $product_id = absint( get_post_meta( $post_id, '_mde_product_id', true ) ); if ( $product_id && function_exists( 'wc_get_product' ) ) { $product = wc_get_product( $product_id ); if ( $product ) return get_permalink( $product_id ); } return tpm9_book_url(); }
function tpm9_tour_meta( $id, $key, $default = '' ) { $v = get_post_meta( $id, '_mde_' . $key, true ); return '' !== $v ? $v : $default; }
function tpm9_price_number( $value ) { $value=preg_replace('/[^0-9,.]/','',(string)$value); if(false!==strpos($value,',')&&false===strpos($value,'.'))$value=str_replace(',','.',$value); return max(0,(float)$value); }
function tpm9_currency_symbol( $currency ) { $currency=strtoupper((string)$currency); if('EUR'===$currency)return '€'; if('USD'===$currency)return '$'; if('GBP'===$currency)return '£'; if('MAD'===$currency)return 'MAD '; return $currency ? $currency.' ' : ''; }
function tpm9_money( $amount, $currency='EUR' ) { if(''===$amount||null===$amount)return '—'; $num=tpm9_price_number($amount); return tpm9_currency_symbol($currency).number_format_i18n($num,0==(float)fmod($num,1)?0:2); }
function tpm9_lines( $value ) { return array_values(array_filter(array_map('trim',preg_split('/\r\n|\r|\n/',(string)$value)))); }
function tpm9_tour_gallery_ids( $id ) { $ids=array(); if(has_post_thumbnail($id))$ids[]=(int)get_post_thumbnail_id($id); $raw=(string)tpm9_tour_meta($id,'gallery_ids'); foreach(preg_split('/[,\s]+/',$raw) as $v){$v=absint($v);if($v&&!in_array($v,$ids,true))$ids[]=$v;} return array_slice($ids,0,8); }
function tpm9_whatsapp_svg( $size = 18 ) { return '<span class="tpm-icon-glyph tpm-icon-whatsapp" aria-hidden="true">●</span>'; }

function tpm9_branding( $class = '' ) {
    echo '<a class="' . esc_attr( $class ) . '" href="' . esc_url( tpm9_localized_home_url() ) . '" rel="home">';
    if ( has_custom_logo() ) {
        echo wp_get_attachment_image( get_theme_mod( 'custom_logo' ), 'medium', false, array( 'class'=>'mde-ref-logo-img', 'decoding'=>'async' ) );
    } else {
        echo '<span class="mde-ref-brand-copy"><strong>' . esc_html( get_bloginfo( 'name' ) ?: 'Trips Point Morocco' ) . '</strong>';
        $tagline = get_bloginfo('description');
        if ( $tagline ) echo '<small>' . esc_html( $tagline ) . '</small>';
        echo '</span>';
    }
    echo '</a>';
}

function tpm9_tour_rating( $post_id ) {
    $comments = get_comments( array( 'post_id'=>$post_id, 'status'=>'approve', 'type'=>'comment', 'meta_key'=>'mde_rating', 'number'=>0 ) );
    $total=0; $count=0;
    foreach ( $comments as $c ) { $r=(int)get_comment_meta($c->comment_ID,'mde_rating',true); if($r>=1&&$r<=5){$total+=$r;$count++;} }
    return array( 'average'=>$count?round($total/$count,1):0, 'count'=>$count );
}
function tpm9_site_rating() {
    if ( ! post_type_exists( 'mde_tour' ) ) return array( 'average'=>0, 'count'=>0 );
    $comments = get_comments( array( 'status'=>'approve','post_type'=>'mde_tour','meta_key'=>'mde_rating','number'=>0 ) );
    $total=0;$count=0; foreach($comments as $c){$r=(int)get_comment_meta($c->comment_ID,'mde_rating',true);if($r>=1&&$r<=5){$total+=$r;$count++;}}
    return array( 'average'=>$count?round($total/$count,1):0, 'count'=>$count );
}
function tpm9_first_tour_image_id( $offset = 0 ) {
    if ( ! post_type_exists( 'mde_tour' ) ) return 0;
    $ids = get_posts( array( 'post_type'=>'mde_tour','post_status'=>'publish','posts_per_page'=>8,'fields'=>'ids','meta_query'=>array(array('key'=>'_thumbnail_id','compare'=>'EXISTS')) ) );
    return isset($ids[$offset]) ? (int)get_post_thumbnail_id($ids[$offset]) : 0;
}

function tpm9_tour_card( $post_id ) {
    $title = get_the_title( $post_id );
    $url = get_permalink( $post_id );
    $price = tpm9_tour_meta( $post_id, 'price' );
    $old_price = tpm9_tour_meta( $post_id, 'old_price' );
    $currency = (string) tpm9_tour_meta( $post_id, 'currency', 'EUR' );
    $price_display = $price !== '' ? tpm9_money( $price, $currency ) : '';
    $old_price_display = $old_price !== '' ? tpm9_money( $old_price, $currency ) : '';
    $duration = tpm9_tour_meta( $post_id, 'duration' );
    $style = tpm9_tour_meta( $post_id, 'private_shared' );
    $badge = tpm9_tour_meta( $post_id, 'badge' );
    $rating = tpm9_tour_rating( $post_id );
    $types = get_the_terms( $post_id, 'mde_tour_type' );
    $type = ( $types && ! is_wp_error( $types ) ) ? $types[0]->name : ( $style ?: __( 'Morocco Tour', 'mde' ) );
    $label = $badge ?: trim( $duration . ( $duration && $style ? ' · ' : '' ) . $style );
    ?>
    <article class="mde-ref-tour-card">
        <a class="mde-ref-tour-card__image" href="<?php echo esc_url($url); ?>" aria-label="<?php echo esc_attr($title); ?>">
            <?php
            if ( has_post_thumbnail($post_id) ) {
                echo get_the_post_thumbnail($post_id,'mde-card',array(
                    'class'=>'mde-ref-tour-card__img','loading'=>'lazy','decoding'=>'async','alt'=>$title
                ));
            } else {
                echo '<span class="mde-ref-tour-card__placeholder" aria-hidden="true"></span>';
            }
            ?>
            <?php if ( $label ) : ?><span class="mde-ref-tour-card__badge"><?php echo esc_html($label); ?></span><?php endif; ?>
            <?php if ( $price_display ) : ?><span class="mde-ref-tour-card__price-pill"><?php echo esc_html(sprintf(__('From %s','mde'),$price_display)); ?></span><?php endif; ?>
        </a>
        <div class="mde-ref-tour-card__body">
            <div class="mde-ref-tour-card__type"><?php echo esc_html($type); ?></div>
            <h3><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($title); ?></a></h3>
            <?php if ( has_excerpt($post_id) ) : ?><p><?php echo esc_html(wp_trim_words(get_the_excerpt($post_id),28)); ?></p><?php endif; ?>
            <div class="mde-ref-tour-card__foot">
                <div class="mde-ref-tour-card__from">
                    <small><?php esc_html_e('From','mde'); ?></small>
                    <strong><?php echo $price_display ? esc_html($price_display) : '—'; ?></strong>
                    <?php if($old_price_display): ?><del><?php echo esc_html($old_price_display); ?></del><?php endif; ?>
                </div>
                <div class="mde-ref-tour-card__rating">
                    <?php if($rating['count']): ?>
                        <span>★★★★★</span>
                        <small><?php echo esc_html(number_format_i18n($rating['count'])); ?> <?php esc_html_e('reviews','mde'); ?></small>
                    <?php else: ?>
                        <span class="mde-ref-tour-card__duration"><?php echo esc_html($duration ?: __('View details','mde')); ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </article>
    <?php
}

function tpm9_ref_icon( $name, $size = 22 ) {
    $icons = array(
        'star' => '★', 'users' => '●', 'heart' => '♡', 'check' => '✓',
        'shield' => '◆', 'money' => '€', 'clock' => '◷'
    );
    $glyph = isset($icons[$name]) ? $icons[$name] : '•';
    return '<span class="tpm-icon-glyph tpm-icon-'.esc_attr($name).'" aria-hidden="true">'.esc_html($glyph).'</span>';
}

function tpm9_ref_comparison_rows() {
    $raw = (string) get_theme_mod('mde_comparison_rows', "Distance from Marrakech|~560 km (9–10 hrs)|~360 km (6–7 hrs)|~450 km (8–9 hrs)
Minimum tour length|3 days / 2 nights|2 days / 1 night|3 days / 2 nights
Dune character|High golden dunes|Smaller, rocky desert|Remote large dunes
Crowd level|Popular, more camps|Moderate|Remote, fewer visitors");
    $rows = array();
    foreach ( preg_split('/\r\n|\r|\n/', $raw) as $line ) {
        $parts = array_map('trim', explode('|', $line));
        if ( count($parts) >= 4 ) $rows[] = array_slice($parts,0,4);
    }
    return $rows;
}

/* V8.1: no custom nav walker is required. WordPress core Walker_Nav_Menu is used for stability. */
if ( is_readable(__DIR__.'/inc/customizer.php') ) require_once __DIR__.'/inc/customizer.php';

function tpm9_theme_setup() {
    load_theme_textdomain('mde', __DIR__.'/languages');
    add_theme_support('title-tag'); add_theme_support('post-thumbnails'); add_theme_support('responsive-embeds'); add_theme_support('wp-block-styles'); add_theme_support('align-wide');
    add_theme_support('custom-logo',array('height'=>120,'width'=>260,'flex-height'=>true,'flex-width'=>true));
    add_theme_support('html5',array('search-form','comment-form','comment-list','gallery','caption','style','script'));
    add_theme_support('woocommerce');
    register_nav_menus(array('primary'=>__('Primary Menu','mde'),'footer_tours'=>__('Footer — Tours','mde'),'footer_trips'=>__('Footer — Experiences','mde'),'footer_links'=>__('Footer — Company','mde'),'footer_legal'=>__('Footer — Legal','mde')));
    add_image_size('mde-card',720,540,true); add_image_size('mde-hero',1920,1080,true);
}
add_action('after_setup_theme','tpm9_theme_setup');

function tpm9_enqueue() {
    $style_path = get_stylesheet_directory() . '/style.css';
    $style_ver  = is_readable( $style_path ) ? (string) filemtime( $style_path ) : TPM9_THEME_VERSION;
    wp_enqueue_style( 'tpm9-app', get_stylesheet_uri(), array(), $style_ver );

    $script_path = get_template_directory() . '/assets/js/app.js';
    $script_ver  = is_readable( $script_path ) ? (string) filemtime( $script_path ) : TPM9_THEME_VERSION;
    wp_enqueue_script( 'tpm9-app', get_theme_file_uri( '/assets/js/app.js' ), array(), $script_ver, true );
    wp_script_add_data( 'tpm9-app', 'strategy', 'defer' );

    if ( is_singular('mde_tour') ) {
        $tour_css = get_template_directory() . '/assets/css/tour-v92.css';
        $tour_js  = get_template_directory() . '/assets/js/tour-v92.js';
        wp_enqueue_style('tpm92-tour',get_theme_file_uri('/assets/css/tour-v92.css'),array('tpm9-app'),is_readable($tour_css)?(string)filemtime($tour_css):TPM9_THEME_VERSION);
        wp_enqueue_script('tpm92-tour',get_theme_file_uri('/assets/js/tour-v92.js'),array(),is_readable($tour_js)?(string)filemtime($tour_js):TPM9_THEME_VERSION,true);
        wp_script_add_data('tpm92-tour','strategy','defer');
        $id=get_queried_object_id();
        $adult=tpm9_price_number(tpm9_tour_meta($id,'price'));
        $child=tpm9_price_number(tpm9_tour_meta($id,'child_price'));
        if(!$child && $adult) $child=round($adult*.70,2);
        wp_localize_script('tpm92-tour','TPM92Tour',array(
            'ajaxUrl'=>admin_url('admin-ajax.php'),
            'nonce'=>wp_create_nonce('tpmtours3_booking'),
            'tourId'=>$id,
            'adultPrice'=>$adult,
            'childPrice'=>$child,
            'infantPrice'=>tpm9_price_number(tpm9_tour_meta($id,'infant_price')),
            'currency'=>strtoupper((string)tpm9_tour_meta($id,'currency','EUR')),
            'capacity'=>max(1,(int)tpm9_tour_meta($id,'capacity',12)),
            'bookingActive'=>post_type_exists('tpm_booking') ? 1 : 0,
            'messages'=>array(
                'checking'=>__('Checking availability…','mde'),
                'available'=>__('Available','mde'),
                'sending'=>__('Creating your booking…','mde'),
                'error'=>__('Something went wrong. Please try again or contact us on WhatsApp.','mde'),
            ),
        ));
    }
}
add_action('wp_enqueue_scripts','tpm9_enqueue',20);

function tpm954_editorial_blog_assets(){
    if ( is_singular('post') ) {
        $file = get_template_directory() . '/assets/js/blog-editorial-v954.js';
        wp_enqueue_script('tpm954-blog-editorial', get_theme_file_uri('/assets/js/blog-editorial-v954.js'), array(), is_readable($file) ? (string) filemtime($file) : TPM9_THEME_VERSION, true);
        wp_script_add_data('tpm954-blog-editorial','strategy','defer');
    }
}
add_action('wp_enqueue_scripts','tpm954_editorial_blog_assets',30);
/** Critical header shell prevents raw/duplicated menus if a cache optimizer delays the main CSS. */
function tpm9_critical_css() {
    echo '<style id="tpm9-critical">html{box-sizing:border-box}*,*:before,*:after{box-sizing:inherit}body{margin:0}.mde-ref-header{position:relative;z-index:100}.mde-ref-mobile-drawer{display:none}.mde-ref-menu-toggle{display:none}@media(max-width:959px){.mde-ref-desktop-nav{display:none!important}.mde-ref-menu-toggle{display:inline-flex}.mde-ref-mobile-drawer{display:block;position:fixed;inset:0;z-index:9999;visibility:hidden;opacity:0;pointer-events:none;background:#fff}.mde-ref-mobile-drawer.is-open{visibility:visible;opacity:1;pointer-events:auto}}@media(min-width:960px){.mde-ref-mobile-drawer{display:none!important}}</style>';
}
add_action('wp_head','tpm9_critical_css',1);

function tpm9_customize_css() {
    $primary=sanitize_hex_color(get_theme_mod('mde_color_primary','#b5522a'))?:'#b5522a';
    $dark=sanitize_hex_color(get_theme_mod('mde_color_dark','#20342f'))?:'#20342f';
    $sand=sanitize_hex_color(get_theme_mod('mde_color_sand','#f1dfbd'))?:'#f1dfbd';
    $gold=sanitize_hex_color(get_theme_mod('mde_color_gold','#d5a13a'))?:'#d5a13a';
    $cream=sanitize_hex_color(get_theme_mod('mde_color_cream','#fcf8f1'))?:'#fcf8f1';
    $ink=sanitize_hex_color(get_theme_mod('mde_color_ink','#2d251f'))?:'#2d251f';
    $muted=sanitize_hex_color(get_theme_mod('mde_color_muted','#756a60'))?:'#756a60';
    echo '<style id="tpm9-vars">:root{--mde-primary:'.esc_html($primary).';--mde-dark:'.esc_html($dark).';--mde-sand:'.esc_html($sand).';--tpm9-gold:'.esc_html($gold).';--tpm9-cream:'.esc_html($cream).';--tpm9-ink:'.esc_html($ink).';--tpm9-muted:'.esc_html($muted).'}</style>';
}
add_action('wp_head','tpm9_customize_css',20);

/**
 * If MDE Tour Manager is active and the site has no tours, ask its starter
 * installer to populate the editable demo content once after theme switch.
 * The plugin remains the owner of tour data; the theme does not register CPTs.
 */
function tpm9_after_switch_theme() {
    update_option( 'tpm9_try_starter_content', 1, false );
}
add_action( 'after_switch_theme', 'tpm9_after_switch_theme' );

function tpm9_maybe_install_starter_content() {
    if ( ! get_option( 'tpm9_try_starter_content' ) ) return;
    $count = post_type_exists('mde_tour') ? (int) wp_count_posts('mde_tour')->publish : 0;
    if ( 0 === $count ) {
        if ( function_exists( 'tpmtours3_create_demo_tours' ) ) {
            tpmtours3_create_demo_tours();
            if ( function_exists( 'tpmtours3_create_demo_blogs' ) ) tpmtours3_create_demo_blogs();
            if ( function_exists( 'tpmtours3_create_demo_faqs' ) ) tpmtours3_create_demo_faqs();
        }
    }
    delete_option( 'tpm9_try_starter_content' );
}
add_action( 'init', 'tpm9_maybe_install_starter_content', 80 );

/** Lightweight SEO fallback. If a dedicated SEO plugin is active, it stands down. */
function tpm9_has_seo_plugin() {
    return defined( 'RANK_MATH_VERSION' ) || defined( 'WPSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'AIOSEO_VERSION' ) || class_exists( 'WPSEO_Options' );
}

function tpm9_meta_description() {
    if ( tpm9_has_seo_plugin() ) return;
    $description = '';
    if ( is_singular() ) {
        $post = get_queried_object();
        if ( $post instanceof WP_Post ) {
            $description = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 28, '' );
        }
    } elseif ( is_front_page() ) {
        $description = (string) get_theme_mod( 'mde_hero_subtitle', get_bloginfo( 'description' ) );
    }
    $description = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $description ) ) );
    if ( $description ) echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
}
add_action( 'wp_head', 'tpm9_meta_description', 3 );

function tpm9_tour_schema() {
    if ( ! is_singular( 'mde_tour' ) || tpm9_has_seo_plugin() ) return;
    $id = get_queried_object_id();
    if ( ! $id ) return;
    $description = has_excerpt( $id ) ? get_the_excerpt( $id ) : wp_trim_words( wp_strip_all_tags( get_post_field( 'post_content', $id ) ), 40, '' );
    $schema = array(
        '@context' => 'https://schema.org',
        '@type' => 'TouristTrip',
        'name' => get_the_title( $id ),
        'description' => $description,
        'url' => get_permalink( $id ),
    );
    if ( has_post_thumbnail( $id ) ) {
        $image = wp_get_attachment_image_url( get_post_thumbnail_id( $id ), 'full' );
        if ( $image ) $schema['image'] = array( $image );
    }
    $location = tpm9_tour_meta( $id, 'location' );
    if ( $location ) $schema['touristType'] = tpm9_tour_meta( $id, 'private_shared', 'Tour' );
    $price = tpm9_price_number( tpm9_tour_meta( $id, 'price' ) );
    $currency = strtoupper( (string) tpm9_tour_meta( $id, 'currency', 'EUR' ) );
    if ( $price > 0 ) {
        $schema['offers'] = array(
            '@type' => 'Offer',
            'price' => $price,
            'priceCurrency' => preg_match( '/^[A-Z]{3}$/', $currency ) ? $currency : 'EUR',
            'url' => tpm9_tour_booking_url( $id ),
            'availability' => 'https://schema.org/InStock',
        );
    }
    $rating = tpm9_tour_rating( $id );
    if ( ! empty( $rating['count'] ) && ! empty( $rating['average'] ) ) {
        $schema['aggregateRating'] = array(
            '@type' => 'AggregateRating',
            'ratingValue' => (float) $rating['average'],
            'reviewCount' => (int) $rating['count'],
            'bestRating' => 5,
            'worstRating' => 1,
        );
    }
    echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}
add_action( 'wp_head', 'tpm9_tour_schema', 30 );

function tpm9_resource_hints( $urls, $relation_type ) {
    if ( 'preconnect' === $relation_type ) return $urls; // no external font/icon hosts are used by the theme.
    return $urls;
}
add_filter( 'wp_resource_hints', 'tpm9_resource_hints', 10, 2 );

if ( ! function_exists('tpm9_tour_icon') ) {
function tpm9_tour_icon( $name, $size=23 ) {
    $icons=array('clock'=>'◷','users'=>'●','car'=>'→','shield'=>'✓');
    return '<span class="tpm-icon-glyph tpm-icon-'.esc_attr($name).'" aria-hidden="true">'.esc_html($icons[$name] ?? '•').'</span>';
}}

if ( ! function_exists('tpm9_comment_callback') ) {
function tpm9_comment_callback($comment,$args,$depth){
    $rating=(int)get_comment_meta($comment->comment_ID,'mde_rating',true);$verified='1'===get_comment_meta($comment->comment_ID,'tpm_verified_booking',true);
    ?>
    <li <?php comment_class('tpm9-review-item',$comment); ?> id="comment-<?php comment_ID(); ?>">
      <article><header><div class="tpm9-review-avatar"><?php echo esc_html(mb_strtoupper(mb_substr($comment->comment_author,0,1))); ?></div><div><strong><?php echo esc_html(get_comment_author($comment)); ?></strong><small><?php echo esc_html(get_comment_date('', $comment)); ?><?php if($verified): ?> · <?php esc_html_e('Verified booking','mde'); ?><?php endif; ?></small></div><?php if($rating): ?><span class="tpm9-review-stars" aria-label="<?php echo esc_attr(sprintf(__('%d out of 5','mde'),$rating)); ?>"><?php echo esc_html(str_repeat('★',$rating).str_repeat('☆',5-$rating)); ?></span><?php endif; ?></header><div class="tpm9-review-text"><?php comment_text($comment); ?></div></article>
    <?php
}}

/** V9.5.4 editorial article fields. Keeps post content portable; all fields are optional. */
function tpm954_add_editorial_meta_box() {
    add_meta_box(
        'tpm954_editorial_guide',
        __( 'Editorial Guide Header', 'mde' ),
        'tpm954_render_editorial_meta_box',
        'post',
        'normal',
        'default'
    );
}
add_action( 'add_meta_boxes', 'tpm954_add_editorial_meta_box' );

function tpm954_render_editorial_meta_box( $post ) {
    wp_nonce_field( 'tpm954_save_editorial_meta', 'tpm954_editorial_nonce' );
    $fields = array(
        '_tpm954_hero_kicker'   => __( 'Hero kicker', 'mde' ),
        '_tpm954_hero_subtitle' => __( 'Hero subtitle', 'mde' ),
        '_tpm954_quick_answer'  => __( 'Quick answer', 'mde' ),
        '_tpm954_author_note'   => __( 'Author credentials / note', 'mde' ),
    );
    echo '<div style="display:grid;gap:14px">';
    foreach ( $fields as $key => $label ) {
        $value = (string) get_post_meta( $post->ID, $key, true );
        echo '<label><strong style="display:block;margin-bottom:5px">' . esc_html( $label ) . '</strong>';
        if ( '_tpm954_quick_answer' === $key || '_tpm954_author_note' === $key ) {
            echo '<textarea name="' . esc_attr( $key ) . '" rows="3" style="width:100%">' . esc_textarea( $value ) . '</textarea>';
        } else {
            echo '<input type="text" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '" style="width:100%">';
        }
        echo '</label>';
    }
    echo '<p style="margin:0;color:#646970">' . esc_html__( 'Optional. Leave a field empty to use the normal post/category/excerpt fallback.', 'mde' ) . '</p></div>';
}

function tpm954_save_editorial_meta( $post_id ) {
    if ( ! isset( $_POST['tpm954_editorial_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tpm954_editorial_nonce'] ) ), 'tpm954_save_editorial_meta' ) ) return;
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
    if ( ! current_user_can( 'edit_post', $post_id ) ) return;
    foreach ( array( '_tpm954_hero_kicker', '_tpm954_hero_subtitle', '_tpm954_quick_answer', '_tpm954_author_note' ) as $key ) {
        if ( ! isset( $_POST[ $key ] ) ) continue;
        $value = sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) );
        if ( '' === $value ) delete_post_meta( $post_id, $key );
        else update_post_meta( $post_id, $key, $value );
    }
}
add_action( 'save_post_post', 'tpm954_save_editorial_meta' );

/** V9.5.5: optional one-click editorial demo blog importer. */
if ( is_readable( __DIR__ . '/inc/demo-blog.php' ) ) require_once __DIR__ . '/inc/demo-blog.php';