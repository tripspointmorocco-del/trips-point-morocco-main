<?php
defined( 'ABSPATH' ) || exit;

add_filter( 'template_include', static function ( $template ) {
    // A published "Tours archive" layout in the visual editor takes over the main Tours page.
    if ( is_post_type_archive( 'mde_tour' ) && function_exists( 'tpm9_layout_post' ) && tpm9_layout_post( 'tours' ) ) {
        return $template;
    }
    if ( function_exists( 'tpm9_tour_card' ) && ( is_tax( array( 'mde_destination', 'mde_tour_type' ) ) || is_post_type_archive( 'mde_tour' ) ) ) {
        return dirname( __DIR__ ) . '/archive-mde_tour.php';
    }
    return $template;
}, 98 );

add_action( 'wp_enqueue_scripts', static function () {
    if ( function_exists( 'tpm9_tour_card' ) ) {
        $file = __DIR__ . '/catalog-hero.css';
        $url = __DIR__ === get_template_directory() . '/inc' ? get_template_directory_uri() . '/inc/catalog-hero.css' : plugins_url( 'catalog-hero.css', __FILE__ );
        wp_enqueue_style( 'tpm-catalog-hero', $url, array(), filemtime( $file ) );
        $cover = get_theme_mod( 'mde_hero_image' ) ?: tpm9_first_tour_image_id();
        $src = wp_get_attachment_image_url( $cover, 'full' ) ?: get_theme_file_uri( 'assets/images/hero-placeholder.jpg' );
        wp_add_inline_style( 'tpm-catalog-hero', 'body .tp-page-header:not(.tp-page-header--image),.tpm-landscape{background-image:url("' . esc_url_raw( $src ) . '")}' );
        wp_enqueue_script( 'tpm-title-accent', dirname( $url ) . '/catalog-hero.js', array(), filemtime( __DIR__ . '/catalog-hero.js' ), true );
    }
}, 110 );

function tpm_catalog_hero( $type, $destination ) {
    global $wp_query;
    $style = $type ? get_term_by( 'slug', $type, 'mde_tour_type' ) : false;
    $place = $destination ? get_term_by( 'slug', $destination, 'mde_destination' ) : false;
    $name = $style ? str_replace( '-', ' ', $style->name ) : '';
    $title = $name ?: get_theme_mod( 'mde_tour_archive_title', __( 'Tours and experiences', 'mde' ) );
    if ( 'desert-tours' === $type && ! $place && 'desert tours' === strtolower( $name ) ) {
        $title = 'Morocco Desert Tours';
    }
    if ( $place ) {
        $title = $name ? $name . ' · ' . $place->name : $place->name . ' ' . __( 'Tours', 'mde' );
    }
    $term = $place ?: $style;
    $intro_term = $style ?: $place;
    $intro = $intro_term ? trim( wp_strip_all_tags( term_description( $intro_term->term_id, $intro_term->taxonomy ) ) ) : get_theme_mod( 'mde_tour_archive_intro', '' );
    if ( ! $intro || 0 === strpos( $intro, 'Filter by destination' ) ) {
        $copy = array(
            '' => __( 'Explore Morocco from the Atlantic coast to the Sahara. Compare day trips, mountain walks and overnight desert routes from Marrakech and Fes.', 'mde' ),
            'desert-tours' => __( 'Follow the road over the High Atlas to the dunes of Merzouga. Compare private and shared journeys, overnight stops and return routes.', 'mde' ),
            'private-desert-tours-en' => __( 'Travel to the Sahara with your own group. Choose your starting city, compare desert camps and plan the stops along the way.', 'mde' ),
            'shared-desert-tours-en' => __( 'Join other travellers on the road to the Sahara. Check the pickup point, group size and overnight camp for each departure.', 'mde' ),
            'day-trips-en' => __( 'Leave Marrakech in the morning and return the same day. Head for the Atlantic coast, the High Atlas or the ksar of Aït Ben Haddou.', 'mde' ),
        );
        $intro = $place && ! $style ? sprintf( __( 'Explore routes through %s. Compare departure points, travel times and what each trip includes.', 'mde' ), $place->name ) :
            ( $copy[ $type ] ?? sprintf( __( 'Explore %s. Compare departure points, itineraries and prices to find your trip.', 'mde' ), $title ) );
    }

    // Use the same filtered set across every page of the listing.
    $trips = $wp_query->posts;
    if ( $wp_query->found_posts > count( $trips ) ) {
        $all = new WP_Query( array_merge( $wp_query->query_vars, array(
            'post_type' => 'mde_tour', 'posts_per_page' => -1, 'nopaging' => true,
            'paged' => 1, 'offset' => 0, 'no_found_rows' => true, 'ignore_sticky_posts' => true,
        ) ) );
        $trips = $all->posts;
    }
    $cities = $prices = $photos = array();
    $votes = $score = 0;
    foreach ( $trips as $trip ) {
        $id = $trip->ID;
        $route = html_entity_decode( (string) tpm9_tour_meta( $id, 'location' ), ENT_QUOTES, 'UTF-8' );
        $parts = preg_split( '/\s*(?:→|->|–| to )\s*/iu', $route );
        if ( count( $parts ) > 1 && trim( $parts[0] ) ) {
            $cities[ strtolower( trim( $parts[0] ) ) ] = true;
        }
        $value = tpm9_price_number( tpm9_tour_meta( $id, 'price' ) );
        $value = function_exists( 'tpm9_offer_price' ) ? tpm9_offer_price( $id, $value ) : $value;
        if ( $value > 0 ) {
            $currency = tpm9_tour_meta( $id, 'currency', 'EUR' ) ?: 'EUR';
            $prices[ $currency ] = min( $prices[ $currency ] ?? $value, $value );
        }
        $rating = tpm9_tour_rating( $id );
        $votes += (int) $rating['count'];
        $score += $rating['average'] * $rating['count'];
        $photo = get_post_thumbnail_id( $id );
        if ( $photo && ! $photos && wp_get_attachment_image_url( $photo, 'full' ) ) {
            $photos[] = $photo;
        }
    }
    $price = count( $prices ) === 1 ? tpm9_money( reset( $prices ), key( $prices ) ) : '';
    $stats = array( _n( 'Tour', 'Tours', count( $trips ), 'mde' ) => count( $trips ) );
    if ( $cities ) {
        $stats[ _n( 'Departure city', 'Departure cities', count( $cities ), 'mde' ) ] = count( $cities );
    }
    if ( $price ) {
        $stats[ __( 'From', 'mde' ) ] = $price;
    }
    if ( $votes ) {
        $stats[ sprintf( _n( '%d review', '%d reviews', $votes, 'mde' ), $votes ) ] = number_format_i18n( $score / $votes, 1 ) . ' ★';
    }
    $photo = $term ? absint( get_term_meta( $term->term_id, 'tpm_landscape_image', true ) ) : 0;
    if ( ! $photo || ! wp_get_attachment_image_url( $photo, 'full' ) ) {
        $photo = $photos[0] ?? get_theme_mod( 'mde_hero_image' );
    }
    $words = preg_split( '/\s+/u', trim( $title ), 2 );
    ?>
    <header class="tpm-landscape">
        <?php if ( $photo ) {
            echo wp_get_attachment_image( $photo, 'full', false, array( 'class' => 'tpm-landscape__photo', 'alt' => '', 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '100vw' ) );
        } ?>
        <div class="tp-container">
            <p class="tpm-label">★ <?php echo esc_html( implode( ' · ', array_filter( array(
                $name ?: get_theme_mod( 'mde_tour_archive_kicker', __( 'Explore Morocco', 'mde' ) ),
                $place ? $place->name : '', $price ? __( 'From', 'mde' ) . ' ' . $price : '',
            ) ) ) ); ?></p>
            <div class="tpm-path"><a href="<?php echo esc_url( tpm9_localized_home_url() ); ?>"><?php echo esc_html( get_theme_mod( 'mde_label_home', __( 'Home', 'mde' ) ) ); ?></a> / <?php echo esc_html( $title ); ?></div>
            <h1><?php echo esc_html( $words[0] ); ?> <em><?php echo esc_html( $words[1] ?? '' ); ?></em></h1>
            <dl class="tpm-totals">
                <?php foreach ( $stats as $label => $value ) : ?>
                    <div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $value ); ?></dd></div>
                <?php endforeach; ?>
            </dl>
        </div>
        <a class="tpm-down" href="#tour-results"><?php echo esc_html( get_theme_mod( 'mde_scroll_label', __( 'Scroll', 'mde' ) ) ); ?></a>
    </header>
    <div class="tpm-tour-intro">
        <p><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $intro ), 35 ) ); ?></p>
    </div>
    <?php
}

foreach ( array( 'mde_tour_type', 'mde_destination' ) as $taxonomy ) {
    add_action( $taxonomy . '_edit_form_fields', static function ( $term ) {
        wp_enqueue_media();
        $id = absint( get_term_meta( $term->term_id, 'tpm_landscape_image', true ) );
        ?>
        <tr><th><?php esc_html_e( 'Hero image', 'mde' ); ?></th><td>
        <?php wp_nonce_field( 'tpm_cover_' . $term->term_id, 'tpm_cover_check' ); ?>
        <input type="hidden" id="tpm-cover-id" name="tpm_cover" value="<?php echo esc_attr( $id ); ?>">
        <img id="tpm-preview" width="200" alt="" <?php if ( $id ) { echo 'src="' . esc_url( wp_get_attachment_image_url( $id, 'medium' ) ) . '"'; } else { echo 'hidden'; } ?>>
        <button type="button" class="button" id="tpm-select"><?php esc_html_e( 'Choose image', 'mde' ); ?></button>
        <button type="button" class="button" id="tpm-reset"><?php esc_html_e( 'Use tour photo', 'mde' ); ?></button>
        <script>
        (() => {
            const field=document.getElementById('tpm-cover-id'), preview=document.getElementById('tpm-preview');
            document.getElementById('tpm-select').onclick=()=>{
                const frame=wp.media({library:{type:'image'},multiple:false});
                frame.on('select',()=>{
                    const photo=frame.state().get('selection').first().toJSON();
                    field.value=photo.id; preview.src=photo.url; preview.hidden=false;
                });
                frame.open();
            };
            document.getElementById('tpm-reset').onclick=()=>{field.value=0;preview.hidden=true;};
        })();
        </script></td></tr>
        <?php
    } );
    add_action( 'edited_' . $taxonomy, static function ( $id ) {
        if ( ! isset( $_POST['tpm_cover'], $_POST['tpm_cover_check'] ) || ! current_user_can( 'edit_term', $id ) ||
            ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tpm_cover_check'] ) ), 'tpm_cover_' . $id ) ) {
            return;
        }
        $photo = absint( $_POST['tpm_cover'] );
        if ( ! $photo ) {
            delete_term_meta( $id, 'tpm_landscape_image' );
        } elseif ( wp_attachment_is_image( $photo ) ) {
            update_term_meta( $id, 'tpm_landscape_image', $photo );
        }
    } );
}

if ( ! function_exists( 'tpm_external_languages' ) ) {
    require_once __DIR__ . '/subdomain-links.php';
}
if ( ! function_exists( 'tpm_fix_path' ) ) {
    require_once __DIR__ . '/site-repairs.php';
}
