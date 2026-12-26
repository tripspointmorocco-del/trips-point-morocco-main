<?php
/**
 * Tour catalogue: photo hero for the tours archive and the tour-type / destination
 * archives, the hero image field on those terms, and the site-wide hero styling.
 *
 * Moved here from the "Trips Point Catalog Display" plugin. While that plugin is active
 * it keeps rendering its own copy, so this module stays out of the way: no template,
 * styles or term fields are registered twice. Deactivating the plugin hands over to
 * the theme with the same markup, classes, term meta (`tpm_landscape_image`) and URLs.
 *
 * Unlike the plugin, the hero copy is not written in code: it comes from the term
 * description (Tours → Tour types / Destinations) or Customizer → Trips Point →
 * Blog, Archives & 404.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Whether the legacy catalog plugin is still active (it defines tpmcd_pairs()).
 */
function tpm9_catalog_plugin_active() {
    return function_exists( 'tpmcd_pairs' );
}

/**
 * Tour-type and destination archives use the tours archive template.
 */
function tpm9_catalog_template( $template ) {
    if ( tpm9_catalog_plugin_active() || ! is_tax( array( 'mde_destination', 'mde_tour_type' ) ) ) {
        return $template;
    }
    $archive = locate_template( 'archive-mde_tour.php' );
    return $archive ? $archive : $template;
}
add_filter( 'template_include', 'tpm9_catalog_template', 98 );

/**
 * Styles and script for the photo heroes; called from tpm9_enqueue().
 */
/**
 * Cache key part that changes whenever tours or reviews change, so cached totals and the
 * cover photo never outlive the data they were built from.
 *
 * @return string
 */
function tpm9_catalog_generation() {
    return (string) get_option( 'tpm9_catalog_generation', '1' );
}

function tpm9_catalog_bump() {
    update_option( 'tpm9_catalog_generation', (string) microtime( true ), false );
}
add_action( 'save_post_mde_tour', 'tpm9_catalog_bump' );
add_action( 'wp_insert_comment', 'tpm9_catalog_bump' );
add_action( 'edit_comment', 'tpm9_catalog_bump' );
add_action( 'transition_comment_status', 'tpm9_catalog_bump' );
add_action( 'customize_save_after', 'tpm9_catalog_bump' );
add_action( 'deleted_post', static function ( $post_id, $post = null ) {
    if ( $post && 'mde_tour' === $post->post_type ) {
        tpm9_catalog_bump();
    }
}, 10, 2 );

/**
 * Number of distinct published tours, as visitors see them: a tour saved twice under the same
 * title counts once. Cached until a tour changes.
 *
 * @return int
 */
function tpm9_tour_count() {
    if ( ! post_type_exists( 'mde_tour' ) ) {
        return 0;
    }
    $key   = 'tpm9_tour_count_' . md5( tpm9_catalog_generation() );
    $count = get_transient( $key );
    if ( false === $count ) {
        $tours = get_posts( array(
            'post_type'        => 'mde_tour',
            'post_status'      => 'publish',
            'numberposts'      => -1,
            'orderby'          => 'ID',
            'order'            => 'ASC',
            'suppress_filters' => false,
        ) );
        $count = count( tpm9_unique_by_title( $tours ) );
        set_transient( $key, $count, DAY_IN_SECONDS );
    }
    return (int) $count;
}

function tpm9_enqueue_catalog_assets( $bundled = false ) {
    if ( tpm9_catalog_plugin_active() ) {
        return;
    }
    if ( ! $bundled ) {
        tpm9_enqueue_style( 'tpm9-catalog', 'assets/dist/catalog.min.css', array( 'tpm9-main' ) );
    }
    $key = 'tpm9_cover_' . md5( tpm9_catalog_generation() . '|' . get_theme_mod( 'mde_hero_image' ) );
    $src = get_transient( $key );
    if ( ! $src ) {
        $cover = get_theme_mod( 'mde_hero_image' );
        if ( ! $cover ) {
            $cover = tpm9_first_tour_image_id();
        }
        $src = $cover ? wp_get_attachment_image_url( $cover, 'full' ) : '';
        if ( ! $src ) {
            $src = get_theme_file_uri( 'assets/images/hero-placeholder.jpg' );
        }
        set_transient( $key, $src, DAY_IN_SECONDS );
    }
    wp_add_inline_style( $bundled ? 'tpm9-main' : 'tpm9-catalog', 'body .tp-page-header:not(.tp-page-header--image),.tpm-landscape{background-image:url("' . esc_url_raw( $src ) . '")}' );
    tpm9_enqueue_script( 'tpm9-catalog', 'assets/js/catalog.js' );
}

/**
 * Totals shown in the hero for the current (filtered) set of tours.
 *
 * @return array{count:int,cities:int,price:string,votes:int,average:float,photo:int}
 */
function tpm9_catalog_totals() {
    global $wp_query;
    $key    = 'tpm9_totals_' . md5( tpm9_catalog_generation() . '|' . serialize( $wp_query->query_vars ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
    $cached = get_transient( $key );
    if ( is_array( $cached ) ) {
        return $cached;
    }
    $totals = tpm9_catalog_compute_totals();
    set_transient( $key, $totals, DAY_IN_SECONDS );
    return $totals;
}

/**
 * Count, departure cities, lowest price and rating of the whole filtered set.
 *
 * @return array
 */
function tpm9_catalog_compute_totals() {
    global $wp_query;
    // Count the whole filtered set, not only the current page.
    $trips = $wp_query->posts;
    if ( $wp_query->found_posts > count( $trips ) ) {
        $all   = new WP_Query( array_merge( $wp_query->query_vars, array(
            'post_type'           => 'mde_tour',
            'posts_per_page'      => -1,
            'nopaging'            => true,
            'paged'               => 1,
            'offset'              => 0,
            'no_found_rows'       => true,
            'ignore_sticky_posts' => true,
        ) ) );
        $trips = $all->posts;
    }

    $cities = array();
    $prices = array();
    $votes  = 0;
    $score  = 0.0;
    $photo  = 0;
    foreach ( $trips as $trip ) {
        $route = html_entity_decode( (string) tpm9_tour_meta( $trip->ID, 'location' ), ENT_QUOTES, 'UTF-8' );
        $parts = preg_split( '/\s*(?:→|->|–| to )\s*/iu', $route );
        if ( count( $parts ) > 1 && trim( $parts[0] ) ) {
            $cities[ strtolower( trim( $parts[0] ) ) ] = true;
        }
        $value = tpm9_offer_price( $trip->ID, tpm9_price_number( tpm9_tour_meta( $trip->ID, 'price' ) ) );
        if ( $value > 0 ) {
            $currency            = tpm9_tour_meta( $trip->ID, 'currency', 'EUR' ) ?: 'EUR';
            $prices[ $currency ] = min( $prices[ $currency ] ?? $value, $value );
        }
        $rating = tpm9_tour_rating( $trip->ID );
        $votes += (int) $rating['count'];
        $score += (float) $rating['average'] * (int) $rating['count'];
        if ( ! $photo ) {
            $thumb = get_post_thumbnail_id( $trip->ID );
            if ( $thumb && wp_get_attachment_image_url( $thumb, 'full' ) ) {
                $photo = (int) $thumb;
            }
        }
    }

    return array(
        'count'   => count( $trips ),
        'cities'  => count( $cities ),
        // A "from" price only makes sense in a single currency.
        'price'   => 1 === count( $prices ) ? tpm9_money( reset( $prices ), key( $prices ) ) : '',
        'votes'   => $votes,
        'average' => $votes ? $score / $votes : 0.0,
        'photo'   => $photo,
    );
}

/**
 * Photo hero for the tours archive.
 *
 * @param string $type        Selected tour-type slug, or ''.
 * @param string $destination Selected destination slug, or ''.
 */
function tpm9_catalog_hero( $type = '', $destination = '' ) {
    $style = $type ? get_term_by( 'slug', $type, 'mde_tour_type' ) : false;
    $place = $destination ? get_term_by( 'slug', $destination, 'mde_destination' ) : false;
    $name  = $style ? $style->name : '';
    $title = $name ? $name : get_theme_mod( 'mde_tour_archive_title', __( 'Tours and experiences', 'mde' ) );
    if ( $place ) {
        $title = strtr(
            tpm9_mod( $name ? 'mde_catalog_combined_title' : 'mde_catalog_destination_title' ),
            array( '{type}' => $name, '{destination}' => $place->name )
        );
    }

    $term  = $place ? $place : $style;
    // The matching page under Pages may replace the heading and photo (not for combined filters).
    $link  = $type && $destination ? '' : ( $term ? get_term_link( $term ) : get_post_type_archive_link( 'mde_tour' ) );
    $hero  = is_string( $link ) && $link ? tpm9_listing_hero( $link ) : array( 'title' => '', 'image' => 0 );
    $own   = $term && ! ( $type && $destination ) ? trim( (string) get_term_meta( $term->term_id, 'tpm_hero_title', true ) ) : ''; // Set in the canvas when there is no such page.
    $title = $hero['title'] ?: ( $own ?: $title );
    $intro_term = $style ?: $place;
    $intro = $intro_term ? trim( wp_strip_all_tags( term_description( $intro_term->term_id, $intro_term->taxonomy ) ) ) : '';
    if ( '' === $intro ) {
        if ( $term && 1 === (int) $GLOBALS['wp_query']->found_posts ) {
            // One tour: there is nothing to compare, so do not say so.
            $intro = strtr( tpm9_mod( 'mde_catalog_term_intro_one' ), array( '{title}' => $title ) );
        } else {
            $intro = $term
                ? strtr( tpm9_mod( 'mde_catalog_term_intro_many' ), array( '{title}' => $title ) )
                : get_theme_mod( 'mde_tour_archive_intro', __( 'Filter by destination and travel style, then open a tour to check dates and book.', 'mde' ) );
        }
    }

    $totals = tpm9_catalog_totals();
    $from  = get_theme_mod( 'mde_label_from', __( 'From', 'mde' ) );
    $stats = array( array( tpm9_mod( 1 === $totals['count'] ? 'mde_catalog_stat_tour_one' : 'mde_catalog_stat_tour_many' ), number_format_i18n( $totals['count'] ) ) );
    if ( $totals['cities'] ) {
        $stats[] = array( tpm9_mod( 1 === $totals['cities'] ? 'mde_catalog_stat_city_one' : 'mde_catalog_stat_city_many' ), number_format_i18n( $totals['cities'] ) );
    }
    if ( $totals['price'] ) {
        $stats[] = array( $from, $totals['price'] );
    }
    if ( $totals['votes'] ) {
        $reviews_label = tpm9_mod( 1 === $totals['votes'] ? 'mde_catalog_stat_review_one' : 'mde_catalog_stat_review_many' );
        $stats[] = array( strtr( $reviews_label, array( '{count}' => $totals['votes'] ) ), number_format_i18n( $totals['average'], 1 ) . ' ★' );
    }

    $photo = $hero['image'] ?: ( $term ? absint( get_term_meta( $term->term_id, 'tpm_landscape_image', true ) ) : 0 );
    if ( ! $photo || ! wp_get_attachment_image_url( $photo, 'full' ) ) {
        $photo = $totals['photo'] ? $totals['photo'] : absint( get_theme_mod( 'mde_hero_image' ) );
    }
    $words = preg_split( '/\s+/u', trim( (string) $title ), 2 );
    $label = array_filter( array(
        $name ? $name : get_theme_mod( 'mde_tour_archive_kicker', __( 'Explore Morocco', 'mde' ) ),
        $place ? $place->name : '',
        $totals['price'] ? $from . ' ' . $totals['price'] : '',
    ) );
    ?>
    <header class="tpm-landscape">
        <?php
        if ( $photo ) {
            echo wp_get_attachment_image( $photo, 'full', false, array( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core markup.
                'class'         => 'tpm-landscape__photo',
                'alt'           => '',
                'loading'       => 'eager',
                'fetchpriority' => 'high',
                'sizes'         => '100vw',
            ) );
        }
        ?>
        <div class="tp-container">
            <p class="tpm-label"><span aria-hidden="true">★</span> <?php echo esc_html( implode( ' · ', $label ) ); ?></p>
            <nav class="tpm-path" aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_breadcrumb', __( 'Breadcrumb', 'mde' ) ) ); ?>"><a href="<?php echo esc_url( tpm9_localized_home_url() ); ?>"><?php echo esc_html( get_theme_mod( 'mde_label_home', __( 'Home', 'mde' ) ) ); ?></a> / <span aria-current="page"><?php echo esc_html( $title ); ?></span></nav>
            <h1<?php tpm9_listing_mark( 'title' ); ?>><?php echo esc_html( $words[0] ); ?><?php if ( ! empty( $words[1] ) ) : ?> <em><?php echo esc_html( $words[1] ); ?></em><?php endif; ?></h1>
            <dl class="tpm-totals">
                <?php foreach ( $stats as list( $stat_label, $stat_value ) ) : ?>
                    <div><dt><?php echo esc_html( $stat_label ); ?></dt><dd><?php echo esc_html( $stat_value ); ?></dd></div>
                <?php endforeach; ?>
            </dl>
        </div>
        <a class="tpm-down" href="<?php echo esc_url( tpm9_destination( 'catalog_down', '#tour-results' ) ); ?>"><?php echo esc_html( get_theme_mod( 'mde_scroll_label', __( 'Scroll', 'mde' ) ) ); ?></a>
    </header>
    <?php
    tpm9_catalog_intro( $intro_term, $intro );
}

/**
 * Tour type and destination the archive is showing ('' for none). On a term archive the term is
 * the only filter applied to the results (see tpm9_archive_filter_query()).
 *
 * @return array{0:string, 1:string} Type slug, destination slug.
 */
function tpm9_tour_archive_filters() {
    if ( is_tax( 'mde_tour_type' ) ) {
        return array( get_queried_object()->slug, '' );
    }
    if ( is_tax( 'mde_destination' ) ) {
        return array( '', get_queried_object()->slug );
    }
    return array( sanitize_title( tpm9_get_query_value( 'type' ) ), sanitize_title( tpm9_get_query_value( 'destination' ) ) );
}

/**
 * Photo hero with live totals. Its copy comes from the tour type or destination description,
 * so it is edited under Tours → Tour types / Destinations.
 */
function tpm9_tour_archive_hero() {
    list( $type, $destination ) = tpm9_tour_archive_filters();
    // The catalog plugin draws the live site's Tours header; use the same one so publishing a layout keeps the look.
    if ( function_exists( 'tpm_catalog_hero' ) ) {
        tpm_catalog_hero( $type, $destination );
        get_template_part( 'template-parts/home/trust' );
        return;
    }
    tpm9_catalog_hero( $type, $destination );
}

/**
 * Text about the chosen category, under the tour cards.
 */
function tpm9_tour_archive_category() {
    list( $type, $destination ) = tpm9_tour_archive_filters();
    get_template_part( 'template-parts/tours/category', null, array(
        'filters' => array( 'mde_tour_type' => $type, 'mde_destination' => $destination ),
    ) );
}

/**
 * Editorial introduction under the archive hero: small label, optional heading, the
 * description as a lead paragraph, and an optional "Quick answer" card. On a tour type or
 * destination the texts come from the term (Tours → Tour types / Destinations → Edit); on
 * the main tours archive from the Customizer (Page text). Empty parts are left out.
 *
 * @param WP_Term|false $term  Term whose introduction is shown, or false on the main archive.
 * @param string        $intro Lead paragraph (term description or archive intro).
 */
function tpm9_catalog_intro( $term, $intro ) {
    if ( $term ) {
        $kicker  = trim( (string) get_term_meta( $term->term_id, 'tpm_intro_kicker', true ) );
        $heading = trim( (string) get_term_meta( $term->term_id, 'tpm_intro_heading', true ) );
        $answer  = (string) get_term_meta( $term->term_id, 'tpm_quick_answer', true );
    } else {
        $kicker  = trim( (string) get_theme_mod( 'mde_tour_archive_intro_kicker', '' ) );
        $heading = trim( (string) get_theme_mod( 'mde_tour_archive_intro_heading', '' ) );
        $answer  = (string) get_theme_mod( 'mde_tour_archive_quick_answer', '' );
    }
    $answer = trim( tpm9_quick_answer_kses( $answer ) );
    $canvas = (bool) tpm9_canvas_listing(); // Shows empty parts too, and the whole introduction.
    $lead   = $canvas ? wp_strip_all_tags( $intro ) : wp_trim_words( wp_strip_all_tags( $intro ), TPM9_LISTING_WORDS );
    ?>
    <div class="tpm-tour-intro">
        <div class="tp-container">
            <?php if ( $canvas || '' !== $kicker ) : ?>
                <p class="tp-kicker tpm-tour-intro__kicker"<?php tpm9_listing_mark( 'kicker', __( 'Small label', 'mde' ) ); ?>><?php echo esc_html( $kicker ); ?></p>
            <?php endif; ?>
            <?php if ( $canvas || '' !== $heading ) : ?>
                <h2 class="tpm-tour-intro__title"<?php tpm9_listing_mark( 'heading', __( 'Heading', 'mde' ) ); ?>><?php echo esc_html( $heading ); ?></h2>
            <?php endif; ?>
            <?php if ( $canvas || '' !== $lead ) : ?>
                <p class="tpm-tour-intro__lead"<?php tpm9_listing_mark( 'intro', __( 'Introduction', 'mde' ) ); ?>><?php echo esc_html( $lead ); ?></p>
            <?php endif; ?>
            <?php if ( $canvas || '' !== $answer ) : ?>
                <aside class="tpm-quick-answer" aria-labelledby="tpm-quick-answer-label">
                    <p class="tpm-quick-answer__label" id="tpm-quick-answer-label"><?php echo esc_html( get_theme_mod( 'mde_label_quick_answer', __( 'Quick answer', 'mde' ) ) ); ?></p>
                    <p class="tpm-quick-answer__text"<?php tpm9_listing_mark( 'answer', __( 'Short answer: prices, what is included, departures', 'mde' ) ); ?>><?php echo $answer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- filtered by tpm9_quick_answer_kses(). ?></p>
                </aside>
            <?php endif; ?>
        </div>
    </div>
    <?php
}

/**
 * The few tags a Quick answer may use: bold, italics and links.
 *
 * @param string $html Raw text.
 * @return string
 */
function tpm9_quick_answer_kses( $html ) {
    return wp_kses( (string) $html, array(
        'strong' => array(),
        'b'      => array(),
        'em'     => array(),
        'i'      => array(),
        'a'      => array( 'href' => array() ),
    ) );
}

/* Introduction fields on tour types and destinations ---------------------- */

/**
 * Fields on the term edit screen for the archive introduction.
 *
 * @param WP_Term $term Term being edited.
 */
function tpm9_catalog_term_intro_fields( $term ) {
    $kicker  = (string) get_term_meta( $term->term_id, 'tpm_intro_kicker', true );
    $heading = (string) get_term_meta( $term->term_id, 'tpm_intro_heading', true );
    $answer  = (string) get_term_meta( $term->term_id, 'tpm_quick_answer', true );
    wp_nonce_field( 'tpm_intro_' . $term->term_id, 'tpm_intro_check' );
    ?>
    <tr class="form-field">
        <th scope="row"><label for="tpm-intro-kicker"><?php esc_html_e( 'Introduction — small label', 'mde' ); ?></label></th>
        <td><input type="text" id="tpm-intro-kicker" name="tpm_intro_kicker" maxlength="80" value="<?php echo esc_attr( $kicker ); ?>">
            <p class="description"><?php esc_html_e( 'Shown in small capitals above the introduction heading. Empty = none (the photo above already shows the page name).', 'mde' ); ?></p></td>
    </tr>
    <tr class="form-field">
        <th scope="row"><label for="tpm-intro-heading"><?php esc_html_e( 'Introduction — heading', 'mde' ); ?></label></th>
        <td><input type="text" id="tpm-intro-heading" name="tpm_intro_heading" maxlength="160" value="<?php echo esc_attr( $heading ); ?>">
            <p class="description"><?php esc_html_e( 'Large heading under the photo. The paragraph below it is the Description field. Empty = no heading.', 'mde' ); ?></p></td>
    </tr>
    <tr class="form-field">
        <th scope="row"><label for="tpm-quick-answer"><?php esc_html_e( 'Quick answer', 'mde' ); ?></label></th>
        <td><textarea id="tpm-quick-answer" name="tpm_quick_answer" rows="4"><?php echo esc_textarea( $answer ); ?></textarea>
            <p class="description"><?php esc_html_e( 'Short factual summary in a card (prices, what is included, departures). Use only facts that are true for every tour here. Allowed: <strong>bold</strong>, <em>italics</em>, <a href="…">links</a>. Empty = no card.', 'mde' ); ?></p></td>
    </tr>
    <?php if ( 'mde_tour_type' === $term->taxonomy ) : ?>
        <tr class="form-field">
            <th scope="row"><label for="tpm-discover"><?php esc_html_e( 'Homepage — See all link', 'mde' ); ?></label></th>
            <td><input id="tpm-discover" type="text" name="tpm_discover_url" value="<?php echo esc_attr( get_term_meta( $term->term_id, 'tpm_discover_url', true ) ); ?>">
                <p class="description"><?php esc_html_e( 'Only affects the button for this tab. Leave blank to open the category archive.', 'mde' ); ?></p></td>
        </tr>
    <?php endif; ?>
    <?php
}

/**
 * Save the introduction fields of a term.
 *
 * @param int $term_id Term ID.
 */
function tpm9_catalog_term_intro_save( $term_id ) {
    if ( ! isset( $_POST['tpm_intro_check'] ) || ! current_user_can( 'edit_term', $term_id ) ||
        ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tpm_intro_check'] ) ), 'tpm_intro_' . $term_id ) ) {
        return;
    }
    if ( isset( $_POST['tpm_discover_url'] ) && is_string( $_POST['tpm_discover_url'] ) ) {
        $raw = trim( wp_unslash( $_POST['tpm_discover_url'] ) );
        $url = tpm9_clean_destination( $raw );
        if ( '' === $raw ) {
            delete_term_meta( $term_id, 'tpm_discover_url' );
        } elseif ( $url ) {
            update_term_meta( $term_id, 'tpm_discover_url', $url );
        }
    }
    $fields = array(
        'tpm_intro_kicker'  => isset( $_POST['tpm_intro_kicker'] ) ? sanitize_text_field( wp_unslash( $_POST['tpm_intro_kicker'] ) ) : '',
        'tpm_intro_heading' => isset( $_POST['tpm_intro_heading'] ) ? sanitize_text_field( wp_unslash( $_POST['tpm_intro_heading'] ) ) : '',
        'tpm_quick_answer'  => isset( $_POST['tpm_quick_answer'] ) ? trim( tpm9_quick_answer_kses( wp_unslash( $_POST['tpm_quick_answer'] ) ) ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- filtered by tpm9_quick_answer_kses().
    );
    foreach ( $fields as $key => $value ) {
        if ( '' === $value ) {
            delete_term_meta( $term_id, $key );
        } else {
            update_term_meta( $term_id, $key, wp_slash( $value ) );
        }
    }
}

foreach ( array( 'mde_tour_type', 'mde_destination' ) as $tpm9_intro_tax ) {
    add_action( $tpm9_intro_tax . '_edit_form_fields', 'tpm9_catalog_term_intro_fields', 20 );
    add_action( 'edited_' . $tpm9_intro_tax, 'tpm9_catalog_term_intro_save' );
}
unset( $tpm9_intro_tax );

/* Hero image field on tour types and destinations -------------------------- */

/**
 * Field on the term edit screen.
 *
 * @param WP_Term $term Term being edited.
 */
function tpm9_catalog_term_image_field( $term ) {
    wp_enqueue_media();
    $id = absint( get_term_meta( $term->term_id, 'tpm_landscape_image', true ) );
    $src = $id ? wp_get_attachment_image_url( $id, 'medium' ) : '';
    ?>
    <tr class="form-field">
        <th scope="row"><label for="tpm-cover-select"><?php esc_html_e( 'Hero image', 'mde' ); ?></label></th>
        <td>
            <?php wp_nonce_field( 'tpm_cover_' . $term->term_id, 'tpm_cover_check' ); ?>
            <input type="hidden" id="tpm-cover-id" name="tpm_cover" value="<?php echo esc_attr( (string) $id ); ?>">
            <img id="tpm-cover-preview" width="200" alt="" src="<?php echo esc_url( (string) $src ); ?>"<?php echo $src ? '' : ' hidden'; ?>>
            <p>
                <button type="button" class="button" id="tpm-cover-select"><?php esc_html_e( 'Choose image', 'mde' ); ?></button>
                <button type="button" class="button" id="tpm-cover-reset"><?php esc_html_e( 'Use tour photo', 'mde' ); ?></button>
            </p>
            <p class="description"><?php esc_html_e( 'Shown behind the title of this archive. Without one, the first tour photo is used.', 'mde' ); ?></p>
            <script>
            (() => {
                const field = document.getElementById('tpm-cover-id');
                const preview = document.getElementById('tpm-cover-preview');
                document.getElementById('tpm-cover-select').addEventListener('click', () => {
                    const frame = wp.media({ library: { type: 'image' }, multiple: false });
                    frame.on('select', () => {
                        const photo = frame.state().get('selection').first().toJSON();
                        field.value = photo.id;
                        preview.src = (photo.sizes && photo.sizes.medium ? photo.sizes.medium.url : photo.url);
                        preview.hidden = false;
                    });
                    frame.open();
                });
                document.getElementById('tpm-cover-reset').addEventListener('click', () => {
                    field.value = 0;
                    preview.hidden = true;
                });
            })();
            </script>
        </td>
    </tr>
    <?php
}

/**
 * Save the hero image of a term.
 *
 * @param int $term_id Term ID.
 */
function tpm9_catalog_term_image_save( $term_id ) {
    if ( ! isset( $_POST['tpm_cover'], $_POST['tpm_cover_check'] ) || ! current_user_can( 'edit_term', $term_id ) ||
        ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tpm_cover_check'] ) ), 'tpm_cover_' . $term_id ) ) {
        return;
    }
    $photo = absint( $_POST['tpm_cover'] );
    if ( ! $photo ) {
        delete_term_meta( $term_id, 'tpm_landscape_image' );
    } elseif ( wp_attachment_is_image( $photo ) ) {
        update_term_meta( $term_id, 'tpm_landscape_image', $photo );
    }
}

/**
 * Register the term field once the plugin has had its chance to load (it registers its own).
 */
function tpm9_catalog_register_term_fields() {
    if ( tpm9_catalog_plugin_active() ) {
        return;
    }
    foreach ( array( 'mde_tour_type', 'mde_destination' ) as $taxonomy ) {
        add_action( $taxonomy . '_edit_form_fields', 'tpm9_catalog_term_image_field' );
        add_action( 'edited_' . $taxonomy, 'tpm9_catalog_term_image_save' );
    }
}
add_action( 'admin_init', 'tpm9_catalog_register_term_fields' );

/* Tour types: one address each, no empty ones in the menu ----------------- */

/**
 * The address of a tour type's own page (/tour-type/<slug>/), or '' when there is no such type.
 *
 * @param string $slug Tour type slug.
 * @return string
 */
function tpm9_tour_type_url( $slug ) {
    $term = $slug ? get_term_by( 'slug', $slug, 'mde_tour_type' ) : false;
    $link = $term ? get_term_link( $term ) : '';
    return is_string( $link ) ? $link : '';
}

/**
 * Tour categories with a short address: term slug => path. /tour-type/<slug>/ is not used
 * for these; every link built from the term (menus, tabs, sitemap, canonical) gets the short one.
 *
 * @return array<string, string>
 */
function tpm9_tour_type_short_paths() {
    return array(
        'desert-tours'            => 'desert-tours',
        'private-desert-tours-en' => 'private-desert-tours',
        'shared-desert-tours-en'  => 'shared-desert-tours',
        'day-trips-en'            => 'day-trips',
        'private-day-trips-en'    => 'private-day-trips',
        'shared-day-trips-en'     => 'shared-day-trips',
        'trekking'                => 'trekking',
    );
}

/**
 * @param string  $link     Term link.
 * @param WP_Term $term     Term.
 * @param string  $taxonomy Taxonomy.
 * @return string
 */
function tpm9_tour_type_short_term_link( $link, $term, $taxonomy ) {
    $paths = tpm9_tour_type_short_paths();
    if ( 'mde_tour_type' === $taxonomy && $term instanceof WP_Term && isset( $paths[ $term->slug ] ) ) {
        return home_url( user_trailingslashit( $paths[ $term->slug ] ) );
    }
    return $link;
}
add_filter( 'term_link', 'tpm9_tour_type_short_term_link', 10, 3 );

/**
 * Serve each category (and its pages) at its short address, ahead of any page with that slug.
 */
function tpm9_tour_type_short_rewrite() {
    foreach ( tpm9_tour_type_short_paths() as $slug => $path ) {
        add_rewrite_rule( '^' . $path . '/page/([0-9]{1,})/?$', 'index.php?mde_tour_type=' . $slug . '&paged=$matches[1]', 'top' );
        add_rewrite_rule( '^' . $path . '/?$', 'index.php?mde_tour_type=' . $slug, 'top' );
    }
}
add_action( 'init', 'tpm9_tour_type_short_rewrite', 20 );

/** Rewrite rules are stored in the database: refresh them once when this rule set changes. */
function tpm9_tour_type_short_flush_rules() {
    $version = md5( wp_json_encode( tpm9_tour_type_short_paths() ) );
    if ( get_option( 'tpm9_tour_type_short_rules' ) !== $version ) {
        flush_rewrite_rules( false );
        update_option( 'tpm9_tour_type_short_rules', $version, true );
    }
}
add_action( 'init', 'tpm9_tour_type_short_flush_rules', 99 );

/**
 * Old addresses /tour-type/<slug>/ (and their pages) go to the short address with a 301.
 */
function tpm9_tour_type_old_url_redirect() {
    if ( ! in_array( $_SERVER['REQUEST_METHOD'] ?? '', array( 'GET', 'HEAD' ), true ) ) {
        return;
    }
    $path = tpm9_request_path();
    foreach ( tpm9_tour_type_short_paths() as $slug => $short ) {
        $old = '/tour-type/' . $slug . '/';
        if ( 0 !== strpos( $path, $old ) ) {
            continue;
        }
        $target = home_url( user_trailingslashit( $short ) . substr( $path, strlen( $old ) ) );
        $query  = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_QUERY ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        if ( '' !== $query ) {
            $target .= '?' . $query;
        }
        if ( wp_safe_redirect( $target, 301, 'Trips Point Morocco' ) ) {
            exit;
        }
    }
}
add_action( 'template_redirect', 'tpm9_tour_type_old_url_redirect', 1 );

/**
 * /tours/?type=desert-tours is the same list as /desert-tours/, which has its own
 * description and title for search engines: send the bare filter address there. Links that
 * combine the type with other filters (sort, destination) stay as they are.
 */
function tpm9_tour_type_redirect() {
    if ( ! is_post_type_archive( 'mde_tour' ) || is_paged() || ! in_array( $_SERVER['REQUEST_METHOD'] ?? '', array( 'GET', 'HEAD' ), true ) ) {
        return;
    }
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation.
    if ( array( 'type' ) !== array_keys( $_GET ) ) {
        return;
    }
    $slug = sanitize_title( tpm9_get_query_value( 'type' ) );
    // Older links used the type without its language suffix (day-trips for day-trips-en).
    $url = tpm9_tour_type_url( $slug ) ?: tpm9_tour_type_url( $slug . '-en' );
    // An unknown type would only show an empty list: go to all tours instead.
    if ( wp_safe_redirect( $url ? $url : get_post_type_archive_link( 'mde_tour' ), 301, 'Trips Point Morocco' ) ) {
        exit;
    }
}
add_action( 'template_redirect', 'tpm9_tour_type_redirect', 21 );

/**
 * Whether a menu item leads to a tour type with no published tours (or one that no longer
 * exists). Such items are left out of menus until a tour is added to the type.
 *
 * @param WP_Post $item Menu item.
 * @return bool
 */
function tpm9_menu_item_is_empty_tour_type( $item ) {
    if ( 'taxonomy' === $item->type && 'mde_tour_type' === $item->object ) {
        $term = get_term( (int) $item->object_id, 'mde_tour_type' );
        return ! $term || is_wp_error( $term ) || ! $term->count;
    }
    if ( 'custom' !== $item->type ) {
        return false;
    }
    $slug = tpm9_url_tour_type( $item->url );
    if ( null === $slug ) {
        return false;
    }
    $term = get_term_by( 'slug', $slug, 'mde_tour_type' );
    return ! $term || ! $term->count;
}

/**
 * The tour type a "/tours/?type=<slug>" link filters by, or null for any other link.
 *
 * @param string $url Link.
 * @return string|null
 */
function tpm9_url_tour_type( $url ) {
    $query = array();
    wp_parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
    $archive = wp_parse_url( (string) get_post_type_archive_link( 'mde_tour' ), PHP_URL_PATH );
    $path    = wp_parse_url( $url, PHP_URL_PATH );
    if ( empty( $query['type'] ) || ! $archive || untrailingslashit( (string) $path ) !== untrailingslashit( $archive ) ) {
        return null;
    }
    return sanitize_title( $query['type'] );
}

/**
 * A menu link as it should be printed: null to leave it out (a tour type with no tours),
 * the type's own page for a bare "/tours/?type=<slug>" link, otherwise unchanged.
 *
 * @param string $url Link.
 * @return string|null
 */
function tpm9_menu_tour_type_link( $url ) {
    // The thin landing pages for these categories only hold a paragraph and an enquiry link:
    // menus open the populated category page instead (the landing pages themselves stay live).
    $landing = array(
        'private-marrakech-day-trips' => 'private-day-trips-en',
        'shared-marrakech-day-trips'  => 'shared-day-trips-en',
        'desert-tours'                => 'desert-tours',
    );
    $path = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
    $host = wp_parse_url( $url, PHP_URL_HOST );
    if ( isset( $landing[ $path ] ) && ( ! $host || wp_parse_url( home_url(), PHP_URL_HOST ) === $host ) && ! wp_parse_url( $url, PHP_URL_QUERY ) ) {
        $term = get_term_by( 'slug', $landing[ $path ], 'mde_tour_type' );
        if ( $term && $term->count ) {
            return tpm9_tour_type_url( $term->slug ) ?: $url;
        }
        return $url;
    }
    $slug = tpm9_url_tour_type( $url );
    if ( null === $slug ) {
        return $url;
    }
    $term = get_term_by( 'slug', $slug, 'mde_tour_type' ) ?: get_term_by( 'slug', $slug . '-en', 'mde_tour_type' );
    if ( ! $term || ! $term->count ) {
        return null;
    }
    $slug  = $term->slug;
    $query = array();
    wp_parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
    return array( 'type' ) === array_keys( $query ) ? ( tpm9_tour_type_url( $slug ) ?: $url ) : $url;
}

/**
 * A menu label that names a category ("Trekking", "Atlas Mountains") but links to one single
 * tour becomes that tour's name (the part of its title before "|"), so the link says what opens.
 *
 * @param string $label Menu label.
 * @param string $url   Link the label points to.
 * @return string
 */
function tpm9_menu_label( $label, $url ) {
    if ( ! in_array( strtolower( trim( (string) $label ) ), array( 'trekking', 'atlas mountains' ), true ) ) {
        return $label;
    }
    $id = $url ? url_to_postid( $url ) : 0;
    if ( ! $id || 'mde_tour' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
        return $label;
    }
    $title = trim( explode( '|', html_entity_decode( wp_strip_all_tags( get_the_title( $id ) ), ENT_QUOTES, 'UTF-8' ) )[0] );
    return '' !== $title ? $title : $label;
}

// Saved WordPress menus get the same link and label repairs as the built-in fallback menu.
add_filter( 'nav_menu_link_attributes', static function ( $atts ) {
    if ( ! empty( $atts['href'] ) ) {
        $atts['href'] = tpm9_menu_tour_type_link( $atts['href'] ) ?? $atts['href'];
    }
    return $atts;
}, 20 );
add_filter( 'nav_menu_item_title', static function ( $title, $item ) {
    return tpm9_menu_label( $title, (string) $item->url );
}, 20, 2 );

add_filter( 'wp_nav_menu_objects', static function ( $items ) {
    $removed = array();
    foreach ( $items as $item ) {
        if ( tpm9_menu_item_is_empty_tour_type( $item ) ) {
            $removed[ (int) $item->ID ] = true;
        }
    }
    if ( ! $removed ) {
        return $items;
    }
    // Drop the sub-items of a removed item as well.
    do {
        $more = false;
        foreach ( $items as $item ) {
            if ( ! isset( $removed[ (int) $item->ID ] ) && isset( $removed[ (int) $item->menu_item_parent ] ) ) {
                $removed[ (int) $item->ID ] = true;
                $more                       = true;
            }
        }
    } while ( $more );
    $items = array_values( array_filter( $items, static function ( $item ) use ( $removed ) {
        return ! isset( $removed[ (int) $item->ID ] );
    } ) );
    // A parent whose sub-items are all gone is no longer a parent.
    $parents = array_flip( array_map( static function ( $item ) {
        return (int) $item->menu_item_parent;
    }, $items ) );
    foreach ( $items as $item ) {
        if ( ! isset( $parents[ (int) $item->ID ] ) ) {
            $item->classes = array_diff( (array) $item->classes, array( 'menu-item-has-children' ) );
        }
    }
    return $items;
} );

/**
 * A tours list with no tours in it (an empty type or destination): kept out of search results.
 *
 * @return bool
 */
function tpm9_is_empty_tour_listing() {
    return ( is_post_type_archive( 'mde_tour' ) || is_tax( array( 'mde_tour_type', 'mde_destination' ) ) )
        && 0 === (int) $GLOBALS['wp_query']->found_posts;
}

add_filter( 'wp_robots', static function ( $robots ) {
    if ( tpm9_is_empty_tour_listing() ) {
        $robots['noindex'] = true;
    }
    return $robots;
} );

add_filter( 'rank_math/frontend/robots', static function ( $robots ) {
    if ( tpm9_is_empty_tour_listing() ) {
        $robots['index'] = 'noindex';
    }
    return $robots;
} );
