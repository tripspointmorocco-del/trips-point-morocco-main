<?php
defined( 'ABSPATH' ) || exit;
if ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) ) return;

function tpm_fix_path() {
    return trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH ), '/' );
}
function tpm_fix_url( $path ) { return home_url( "/" . $path ); }
function tpm_fix_routes() {
    return array(
        '4-day-merzouga-desert-tour-2' => array( 'private-3-day-marrakech-to-merzouga-desert-tour', "High Atlas and Ouarzazate|Follow the mountain road from Marrakech and explore the kasbah landscapes around Ouarzazate.\nTodra oasis|Walk through the oasis on the route towards the desert.\nMerzouga|Ride a camel into the dunes and stay at a desert camp. Ask us for the overnight stops and return schedule for your dates." ),
        '3-day-merzouga-desert-tour' => array( 'private-3-day-marrakech-to-merzouga-desert-tour', "Marrakech to Dades|Cross Tizi n’Tichka, visit Aït Ben Haddou and continue through the Valley of Roses towards the Dades Gorges.\nTodra and Erg Chebbi|Explore the gorges and ride a camel over the dunes to the desert camp for dinner.\nReturn journey|Confirm the final drop-off point and arrival time with our team." ),
        'zagora-2-day-desert-tour' => array( '2-day-zagora-desert-tour-from-marrakech', "Across the Atlas to Zagora|Visit Aït Ben Haddou and continue towards Zagora for a camel ride and dinner at camp.\nLeaving the camp|Ask our team about the return route and drop-off time." ),
        '2-day-zagora-desert-tour-from-marrakech' => array( '', "Marrakech to Zagora|Travel from Marrakech towards Zagora for your overnight stay.\nReturn from Zagora|Check the return stops and expected arrival time with the team." ),
        'atlas-mountains-day-trip' => array( '', 'High Atlas valleys|Leave Marrakech for the mountain villages. Meet local families, choose whether to take a guided walk and enjoy lunch with a view.' ),
        'essaouira-day-trip' => array( 'essaouira-atlantic-coast-day-trip', 'Essaouira from Marrakech|Explore the medina, ramparts and artisan workshops at your own pace. Continue to the fishing harbour and sandy beach.' ),
        'ouarzazate-ait-ben-haddou-day-trip' => array( 'ait-ben-haddou-ouarzazate-day-trip', 'Crossing the High Atlas|Follow the Tizi n’Tichka pass to the fortified village of Aït Ben Haddou, then continue to Ouarzazate.' ),
        'ait-ben-haddou-ouarzazate-day-trip' => array( '', 'Marrakech, Aït Ben Haddou and Ouarzazate|Cross the High Atlas, explore the ksar of Aït Ben Haddou and visit Ouarzazate before returning to Marrakech.|Day trip' ),
        'essaouira-atlantic-coast-day-trip' => array( '', 'Marrakech to the Atlantic coast|Spend the day in Essaouira. Explore the harbour, medina and seafront before returning to Marrakech.|Day trip' ),
        'atlas-mountains-imlil-day-experience' => array( '', 'Marrakech to Imlil|Explore the mountain scenery and village paths around Imlil, then return to Marrakech.|Day trip' ),
    );
}
function tpm_fix_source( $slug ) {
    static $items = array();
    if ( ! isset( $items[$slug] ) ) {
        $p = get_page_by_path( $slug, OBJECT, array( 'mde_tour' ) );
        $items[$slug] = $p && 'publish' === $p->post_status ? $p->ID : 0;
    }
    return $items[$slug];
}
function tpm_fix_image( $slug ) {
    $id = tpm_fix_source( $slug );
    return $id ? get_post_thumbnail_id( $id ) : 0;
}
function tpm_fix_article_photo( $slug ) {
    if ( preg_match( '/essaouira/', $slug ) ) return 'essaouira-atlantic-coast-day-trip';
    if ( preg_match( '/haddou|marrakech-travel|excursions|excursiones/', $slug ) ) return 'ait-ben-haddou-ouarzazate-day-trip';
    if ( preg_match( '/merzouga|desert|sahara|zagora|marruecos/', $slug ) ) return 'private-3-day-marrakech-to-merzouga-desert-tour';
    return 'atlas-mountains-imlil-day-experience';
}
add_filter( 'post_thumbnail_id', static function ( $thumb, $post ) {
    if ( ! $post || ! in_array( $post->post_type, array( 'post','mde_tour' ), true ) ) return $thumb;
    $url = $thumb ? wp_get_attachment_url( $thumb ) : '';
    if ( $url && ! preg_match( '~/2026/12/(05|demo-3|tour-merzouga|tour-atlas|tour-essaouira|hero-desert)\.jpg~i', $url ) && wp_attachment_is_image( $thumb ) ) return $thumb;
    $src = 'post' === $post->post_type ? tpm_fix_article_photo( $post->post_name ) : ( tpm_fix_routes()[$post->post_name][0] ?? '' );
    return $src ? tpm_fix_image( $src ) : $thumb;
}, 20, 2 );

add_filter( 'get_post_metadata', static function ( $old, $id, $key, $single ) {
    if ( null !== $old || ! $single || ! in_array( $key, array( '_mde_itinerary','_mde_included','_mde_gallery_ids','_mde_cancellation' ), true ) ) return $old;
    $post = get_post( $id );
    if ( ! $post || 'mde_tour' !== $post->post_type ) return $old;
    $slug = $post->post_name;
    $row = tpm_fix_routes()[$slug] ?? null;
    if ( ! $row ) return $old;
    $saved = get_post_meta( $id )[$key][0] ?? '';
    if ( '_mde_itinerary' === $key && ( ! trim( $saved ) || false !== strpos( $saved, 'Departure and first landscapes' ) ) ) return $row[1];
    if ( '_mde_gallery_ids' === $key && $row[0] ) {
        $ids = array_filter( wp_parse_id_list( $saved ), 'wp_attachment_is_image' );
        $source = tpm_fix_source( $row[0] );
        if ( ! $ids && $source ) return implode( ',', array_filter( tpm9_tour_gallery_ids( $source ), 'wp_attachment_is_image' ) );
    }
    if ( ! trim( $saved ) && '_mde_cancellation' === $key ) return 'Ask us for the terms before booking';
    if ( ! trim( $saved ) && '_mde_included' === $key && '3-day-merzouga-desert-tour' === $slug ) return "Transport and driver-guide\nAccommodation and desert camp\nCamel trek\nBreakfasts and dinners";
    return $old;
}, 30, 4 );

add_filter( 'the_title', static function ( $title, $id ) {
    if ( $id && 'zagora-2-day-desert-tour' === get_post_field( 'post_name', $id ) && '3-Day Zagora Desert Tour' === trim( $title ) && preg_match( '/^2 days/i', get_post_meta( $id, '_mde_duration', true ) ) ) return '2-Day Zagora Desert Tour';
    return $title;
}, 30, 2 );

function tpm_fix_group( $slug ) {
    if ( preg_match( '/day-trip|imlil-day/', $slug ) ) return 'day-trips-en';
    if ( preg_match( '/desert|sahara|merzouga|zagora/', $slug ) ) return 'desert-tours';
    return '';
}
add_action( 'pre_get_posts', static function ( $q ) {
    if ( ! $q->is_main_query() || ! $q->is_post_type_archive( 'mde_tour' ) ) return;
    $type = sanitize_title( tpm9_get_query_value( 'type' ) );
    if ( ! in_array( $type, array( 'day-trips-en','desert-tours' ), true ) ) return;
    $tax = (array) $q->get( 'tax_query' );
    foreach ( $tax as $i => $clause ) {
        if ( 'mde_tour_type' !== ( $clause['taxonomy'] ?? '' ) ) continue;
        $matched = get_posts( array( 'post_type'=>'mde_tour','fields'=>'ids','posts_per_page'=>-1,'lang'=>'en','tax_query'=>array( $clause ) ) );
        foreach ( array_keys( tpm_fix_routes() ) as $slug ) {
            if ( tpm_fix_group( $slug ) === $type && tpm_fix_source( $slug ) ) $matched[] = tpm_fix_source( $slug );
        }
        $ids = array_diff( array_unique( $matched ), (array) $q->get( 'post__not_in' ) );
        $q->set( 'post__in', $ids ?: array( 0 ) );
        unset( $tax[$i] );
    }
    $q->set( 'tax_query', $tax );
}, 75 );

function tpm_fix_footer( $label, $url ) {
    $dest = array(
        'all desert tours'=>'tours/?type=desert-tours', 'private sahara tours'=>'tours/?type=private-desert-tours-en',
        'shared group desert tours'=>'tours/?type=shared-desert-tours-en','all day trips'=>'tours/?type=day-trips-en',
        'atlas mountains'=>'tours/atlas-mountains-imlil-day-experience/', 'essaouira'=>'tours/essaouira-atlantic-coast-day-trip/',
    );
    $key = strtolower( trim( $label ) );
    if ( isset( $dest[$key] ) && ( ! $url || preg_match( '~(?:^|/)tours/?$~', $url ) ) ) {
        return false !== strpos( $dest[$key], '?' ) ? tpm_fix_url( $dest[$key] ) : home_url( '/' . $dest[$key] );
    }
    return $url;
}
foreach ( array( 'mde_footer_tours_links','mde_footer_trips_links' ) as $mod ) {
    add_filter( 'theme_mod_' . $mod, static function ( $menu ) {
        // Customizer can pass structured values; preserve their original type.
        if ( ! is_string( $menu ) || '' === $menu ) return $menu;
        $lines = explode( "\n", $menu );
        foreach ( $lines as &$line ) {
            $parts = explode( '|', $line, 2 );
            $line = $parts[0] . '|' . tpm_fix_footer( $parts[0], trim( $parts[1] ?? '' ) );
        }
        return implode( "\n", $lines );
    } );
}
add_filter( 'nav_menu_link_attributes', static function ( $a, $item ) {
    $a['href'] = tpm_fix_footer( $item->title, $a['href'] ?? '' );
    return $a;
}, 30, 2 );

function tpm_fix_enquiry( $plan ) {
    ob_start();
    ?>
    <div class="tpm-enquiry">
        <h2><?php echo $plan ? 'Build your Morocco itinerary' : 'Talk to our team'; ?></h2>
        <p><?php echo $plan ? 'Tell us where you want to start and how many days you have. Include the places you would like to visit, your pace and any accommodation preferences.' : 'Ask about a tour, pickup location, availability or cancellation terms. Reach Trips Point Morocco on WhatsApp at <a href="https://wa.me/212688878684">+212 688 878 684</a>.'; ?></p>
        <form data-tpm-enquiry action="https://wa.me/212688878684" method="get">
            <?php if ( $plan ) : ?>
            <label>Starting city<input data-field="Starting city" required maxlength="80" placeholder="Marrakech, Fes…"></label>
            <label>Travel dates or trip length<input data-field="When" required maxlength="80" placeholder="3 days in April"></label>
            <label>Travellers<input data-field="Travellers" required type="number" min="1" value="2"></label>
            <?php endif; ?>
            <?php if ( function_exists( 'tpm9_form_extra_fields' ) ) echo tpm9_form_extra_fields( $plan ? 'plan' : 'contact' ); // The theme's Trips Point → Enquiry forms. ?>
            <label><?php echo $plan ? 'Places and preferences' : 'Your question'; ?><textarea name="text" rows="4" maxlength="800" required></textarea></label>
            <p>WhatsApp will open with your draft. Review it and press Send there. This does not confirm a booking.</p>
            <button type="submit" class="tp-btn tp-btn--primary">Continue to WhatsApp</button>
        </form>
    </div>
    <?php
    return ob_get_clean();
}
add_filter( 'the_content', static function ( $html ) {
    if ( ! in_the_loop() || ! is_main_query() || post_password_required() ) return $html;
    $slug = get_post_field( 'post_name', get_the_ID() );
    if ( is_page() && ( ! trim( wp_strip_all_tags( $html ) ) || 'Use this page to publish your current contact details and enquiry form.' === trim( wp_strip_all_tags( $html ) ) ) ) {
        if ( 'about' === $slug ) return '<h2>Trips Point Morocco</h2><p>We are a Morocco-based team planning day trips, mountain walks and desert journeys from Marrakech and Fes. We help you compare routes, choose between private and shared travel and work out how much time to spend on the road.</p><h2>Choosing a route</h2><p>For a day away from Marrakech, explore the Atlantic coast at Essaouira or head into the High Atlas. For a night in the desert, compare Zagora with the longer journey to the dunes of Merzouga.</p><p><a href="/tours/">Compare tours</a> · <a href="/plan-your-trip/">Plan a custom trip</a> · <a href="/contact/">Contact our team</a></p>';
        if ( in_array( $slug, array( 'contact','plan-your-trip' ), true ) ) return tpm_fix_enquiry( 'plan-your-trip' === $slug );
    }
    if ( is_singular( 'mde_tour' ) && isset( tpm_fix_routes()[$slug] ) && ! tpm9_tour_meta( get_the_ID(), 'included' ) ) {
        $html .= '<p><a href="https://wa.me/212688878684?text=' . rawurlencode( 'Could you confirm the inclusions, extra costs and cancellation policy for ' . get_the_title() . '?' ) . '">Check inclusions and cancellation terms on WhatsApp</a></p>';
    }
    if ( is_singular( 'post' ) ) {
        $src = wp_get_attachment_image_url( tpm_fix_image( tpm_fix_article_photo( $slug ) ), 'large' );
        if ( $src ) $html = preg_replace_callback( '~<img\b[^>]*?/2026/12/(?:demo-3|tour-merzouga|tour-atlas|tour-essaouira|hero-desert|05)(?:-\d+x\d+)?\.jpg[^>]*>~i', static function () use ( $src ) {
            return '<img src="' . esc_url( $src ) . '" alt="" loading="lazy">';
        }, $html );
    }
    return $html;
}, 90 );

add_filter( 'get_the_categories', static function ( $cats ) {
    foreach ( $cats as $i => $cat ) {
        if ( 'uncategorized' === strtolower( $cat->name ) ) {
            $cats[$i] = clone $cat;
            $cats[$i]->name = 'Travel planning';
        }
    }
    return $cats;
} );

function tpm_fix_guides( $lang ) {
    $posts = get_posts( array( 'post_type'=>'post','post_status'=>'publish','lang'=>$lang,'posts_per_page'=>-1,'suppress_filters'=>false ) );
    $result = array();
    foreach ( $posts as $post ) {
        // Legacy unassigned posts became visible when language filtering stopped.
        if ( in_array( $post->post_name, array(
            'hello-world', 'marrakech-travel-guide-3', 'ait-ben-haddou-ouarzazate-guide-demo',
            'what-to-pack-sahara-demo', 'ait-ben-haddou-a-useful-stop-on-the-road-south',
            'essaouira-day-trip-what-to-expect-from-the-atlantic-coast',
            'private-vs-shared-desert-tours-in-morocco',
            'marrakech-to-merzouga-what-the-road-journey-is-really-like',
            'best-time-for-a-morocco-desert-tour', 'merzouga-or-zagora-which-desert-trip-fits-your-schedule',
            'choose-merzouga-or-zagora', 'what-to-pack-for-sahara-tour', 'best-time-to-visit-morocco-desert',
        ), true ) ) continue;
        $title = trim( $post->post_title );
        if ( ! isset( $result[$title] ) || strlen( $post->post_content ) > strlen( $result[$title]->post_content ) ) $result[$title] = $post;
    }
    return array_values( $result );
}
function tpm_fix_render() {
    status_header( 200 );
    add_filter( 'pre_get_document_title', static function () { return 'Morocco travel guide – Trips Point Morocco'; }, 100 );
    get_header();
    echo '<main id="primary" class="tp-main">';
    tpm9_page_header( array( 'title'=>'Morocco travel guide','intro'=>'Compare desert routes, plan your day trips and prepare for the road.','kicker'=>'Trips Point Morocco' ) );
    echo '<section class="tp-section"><div class="tp-container"><div class="tp-grid tp-grid--cards">';
    foreach ( tpm_fix_guides( 'en' ) as $post ) tpm9_post_card( $post, array( 'heading'=>'h2' ) );
    echo '</div></div></section></main>';
    get_footer();
}
add_action( 'template_redirect', static function () {
    if ( ! function_exists( 'tpm9_tour_card' ) || is_feed() || is_preview() || wp_doing_ajax() || is_customize_preview() || ! in_array( $_SERVER['REQUEST_METHOD'] ?? '', array( 'GET','HEAD' ), true ) ) return;
    $path = tpm_fix_path();
    $kind = 'travel-guide' === $path && ! is_page();
    if ( $kind ) {
        $GLOBALS['wp_query']->is_404 = false;
        add_filter( 'rank_math/frontend/canonical', static function () use ( $path ) { return home_url( '/' . $path . '/' ); } );
        add_filter( 'rank_math/frontend/robots', static function ( $r ) { $r['index'] = 'index'; return $r; } );
    }
    if ( is_singular( 'post' ) && in_array( $path, array( 'marrakech-travel-guide-2','marrakech-travel-guide-3' ), true ) ) {
        foreach ( tpm_fix_guides( 'en' ) as $p ) {
            if ( $p->post_title === get_queried_object()->post_title && $p->ID !== get_queried_object_id() ) {
                wp_safe_redirect( get_permalink( $p ), 302 );
                exit;
            }
        }
    }
    if ( $kind || is_front_page() || is_singular( 'post' ) || is_category() ) {
        $guide_url = tpm_fix_url( 'travel-guide/' );
        ob_start( static function ( $html ) use ( $guide_url ) {
            $html = preg_replace_callback( '~<a\b[^>]*>\s*(?:<span>\s*)?(?:All travel guides|Travel guide|All guides)\s*(?=<|$)~i', static function ( $m ) use ( $guide_url ) {
                return preg_replace( '~href="[^"]*"~', 'href="' . esc_url( $guide_url ) . '"', $m[0] );
            }, $html );

            return $html;
        } );
    }
    if ( $kind ) {
        tpm_fix_render();
        exit;
    }
}, 1 );

add_action( 'wp_footer', static function () {
    if ( ! is_page( array( 'contact','plan-your-trip' ) ) ) return;
    ?>
    <script>
    document.querySelectorAll('[data-tpm-enquiry]').forEach(form => {
        form.addEventListener('submit', event => {
            event.preventDefault();
            const lines = Array.from(form.querySelectorAll('[data-field]'), field => field.dataset.field + ': ' + field.value.trim()).filter(line => !line.endsWith(': '));
            lines.push(form.elements.text.value.trim());
            const url = new URL(form.action);
            url.searchParams.set('text', lines.join('\n'));
            window.location.assign(url.href);
        });
    });
    </script>
    <?php
} );
add_action( 'wp_head', static function () {
    if ( is_page( array( 'contact','plan-your-trip' ) ) ) {
        echo '<style>.tpm-enquiry form{display:grid;gap:1rem;padding:clamp(1rem,4vw,2rem);background:var(--tp-sand);border-radius:var(--tp-radius)}.tpm-enquiry label{display:grid;gap:.35rem;font-weight:600;min-width:0}.tpm-enquiry :is(input,textarea,select){width:100%;min-width:0;background:white;color:var(--tp-ink);border:1px solid var(--tp-silver);border-radius:8px;padding:.8rem;font:inherit;font-weight:400}.tpm-enquiry form p{margin:0;font-size:.9rem}</style>';
    }
} );


function tpm_fix_zagora_title( $title ) {
    if ( is_singular( 'mde_tour' ) && 'zagora-2-day-desert-tour' === get_post_field( 'post_name', get_queried_object_id() ) && '2-Day Zagora Desert Tour' === get_the_title( get_queried_object_id() ) ) {
        return str_replace( '3-Day Zagora Desert Tour', '2-Day Zagora Desert Tour', $title );
    }
    return $title;
}
add_filter( 'pre_get_document_title','tpm_fix_zagora_title',999 );
add_filter( 'rank_math/frontend/title','tpm_fix_zagora_title',999 );

// Keep the original records and let existing external article links resolve.
function tpm_fix_article_routes() {
    return array(
        'planning-3-day-desert-route-2'=>'planning-3-day-desert-route',
        'before-booking-morocco-day-trip-2'=>'before-booking-morocco-day-trip',
        'merzouga-vs-zagora-demo-2'=>'merzouga-vs-zagora',
        'best-time-morocco-desert-demo-2'=>'best-time-morocco-desert',
        'merzouga-luxury-camp-guide-demo-2'=>'merzouga-luxury-camp-guide',
        'ait-ben-haddou-ouarzazate-guide-demo-2'=>'ait-ben-haddou-ouarzazate',
        'essaouira-day-trip-guide-demo-2'=>'essaouira-day-trip',
        'marrakech-travel-guide-2'=>'marrakech',
    );
}
add_filter( 'post_link', static function ( $url, $post ) {
    $route = tpm_fix_article_routes()[$post->post_name] ?? '';
    return $route && 'publish' === $post->post_status ? home_url( '/travel-guide/' . $route . '/' ) : $url;
}, 99, 2 );
add_filter( 'request', static function ( $vars ) {
    $path = tpm_fix_path();
    if ( 0 !== strpos( $path, 'travel-guide/' ) ) return $vars;
    $slug = array_search( substr( $path, 13 ), tpm_fix_article_routes(), true );
    if ( ! $slug ) return $vars;
    $article = get_page_by_path( $slug, OBJECT, array( 'post' ) );
    if ( ! $article || 'publish' !== $article->post_status ) return $vars;
    return array( 'p'=>$article->ID, 'post_type'=>'post','lang'=>'en' );
}, 99 );
add_action( 'template_redirect', static function () {
    if ( is_singular( 'post' ) && ! is_preview() && empty( $_GET ) && 'GET' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( tpm_fix_article_routes()[tpm_fix_path()] ) ) {
        $target = get_permalink( get_queried_object_id() );
        if ( false !== strpos( $target, '/travel-guide/' ) ) {
            wp_safe_redirect( $target, 302 );
            exit;
        }
    }
}, 2 );
