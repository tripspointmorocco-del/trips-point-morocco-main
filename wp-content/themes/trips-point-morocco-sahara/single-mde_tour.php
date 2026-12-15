<?php
/**
 * Single tour: gallery, key facts, sectioned details and the booking card.
 *
 * The booking form is driven by assets/js/tour.js through the `tpm92-`
 * classes and data attributes below; keep them when editing the markup.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();
while ( have_posts() ) :
    the_post();
    $id            = get_the_ID();
    $tour_blocks   = parse_blocks( get_post()->post_content );
    $planning      = tpm9_find_block_attributes( $tour_blocks, 'tpm/tour-planning' ) ?? array();
    $trip_fit      = sanitize_textarea_field( $planning['fit'] ?? '' );
    $route_stops   = tpm9_tour_route_stops( $planning['stops'] ?? '' );
    $has_route     = count( $route_stops ) >= 2;
    $map_images    = tpm9_tour_map_images( $id );
    $map_attrs     = tpm9_find_block_attributes( $tour_blocks, 'tpm/route-map' );
    $itinerary_map = '';
    if ( ! empty( $map_attrs['inItinerary'] ) && ! post_password_required() && function_exists( 'TripsPoint\\BlockPack\\RouteMap\\render' ) ) {
        $itinerary_map = \TripsPoint\BlockPack\RouteMap\render( $map_attrs['route'] ?? array() );
    }
    $booking       = tpm9_booking_available();
    $chat_url      = tpm9_whatsapp_chat_url();
    $contact_url   = $chat_url ?: tpm9_page_url( 'contact' );
    $contact_label = get_theme_mod( 'mde_label_contact_team', __( 'Contact us', 'mde' ) );
    $currency      = strtoupper( (string) tpm92_meta( $id, 'currency', 'EUR' ) );
    $price         = tpm92_num( tpm92_meta( $id, 'price' ) );
    $old_price     = tpm92_num( tpm92_meta( $id, 'old_price' ) );
    $price_label   = $price > 0 ? tpm92_money( $price, $currency ) : get_theme_mod( 'mde_label_price_on_request', __( 'Price on request', 'mde' ) );
    // Facts are shown only when the tour defines them: nothing is invented.
    $duration      = (string) tpm92_meta( $id, 'duration' );
    $route         = (string) tpm92_meta( $id, 'location' );
    $style         = (string) tpm92_meta( $id, 'private_shared' );
    $group_size    = (string) tpm92_meta( $id, 'group_size' );
    $transport     = (string) tpm92_meta( $id, 'transport' );
    $languages     = (string) tpm92_meta( $id, 'languages' );
    $lang_options  = array_values( array_filter( array_map( 'trim', preg_split( '/[,|]/', $languages ) ) ) );

    $cancellation  = (string) tpm92_meta( $id, 'cancellation' );
    $coupons       = '' !== trim( (string) get_option( 'tpmtours3_coupon_codes', '' ) );
    $sellout       = '1' === tpm92_meta( $id, 'likely_sellout' );
    $rating        = tpm92_rating( $id );
    $gallery       = array_values( array_filter( tpm92_gallery( $id ), 'wp_attachment_is_image' ) );
    $highlights    = tpm92_lines( tpm92_meta( $id, 'highlights' ) );
    $itinerary     = tpm92_lines( tpm92_meta( $id, 'itinerary' ) );
    $accommodation = $itinerary ? (array) get_post_meta( $id, '_tpm9_itinerary_accommodation', true ) : array();
    $has_itinerary = $itinerary || $map_images || $has_route || '' !== $itinerary_map;
    $included      = tpm92_lines( tpm92_meta( $id, 'included' ) );
    $excluded      = tpm92_lines( tpm92_meta( $id, 'excluded' ) );
    $important     = tpm92_lines( tpm92_meta( $id, 'important_info' ) );
    $not_suitable  = tpm92_lines( tpm92_meta( $id, 'not_suitable' ) );
    $faq           = tpm92_lines( tpm92_meta( $id, 'faq' ) );
    $has_info      = $important || $not_suitable || $languages;
    $has_included  = $included || $excluded;
    $facts         = array_filter( array(
        array( 'clock', get_theme_mod( 'mde_label_duration', __( 'Duration', 'mde' ) ), $duration ),
        array( 'users', get_theme_mod( 'mde_label_group_size', __( 'Group size', 'mde' ) ), $group_size ),
        array( 'car', get_theme_mod( 'mde_label_transport', __( 'Transport', 'mde' ) ), $transport ),
        array( 'shield', get_theme_mod( 'mde_label_cancellation', __( 'Cancellation', 'mde' ) ), $cancellation ),
    ), static function ( $fact ) {
        return '' !== trim( (string) $fact[2] );
    } );
    $tabs = array_filter( array(
        'overview'  => get_theme_mod( 'mde_label_overview', __( 'Overview', 'mde' ) ),
        'itinerary' => $has_itinerary ? get_theme_mod( 'mde_label_itinerary', __( 'Itinerary', 'mde' ) ) : '',
        'included'  => $has_included ? get_theme_mod( 'mde_label_included', __( 'Included', 'mde' ) ) : '',
        'info'      => $has_info ? get_theme_mod( 'mde_label_info', __( 'Good to know', 'mde' ) ) : '',
        'faq'       => $faq ? get_theme_mod( 'mde_label_faq_short', __( 'FAQ', 'mde' ) ) : '',
        // Reviews are added by the team (Trips Point → Tour Content) and approved under Comments;
        // the section and its tab appear once a tour has at least one published review.
        'reviews'   => $rating['count'] ? get_theme_mod( 'mde_label_reviews', __( 'Reviews', 'mde' ) ) : '',
    ) );
    ?>
    <main id="primary" tabindex="-1" class="tp-main tpm92-tour-page">
        <article <?php post_class( 'tpm92-tour' ); ?>>
            <header class="tpm92-head">
                <div class="tp-container">
                    <?php
                    tpm9_breadcrumbs( array(
                        array( get_theme_mod( 'mde_label_home', __( 'Home', 'mde' ) ), tpm9_localized_home_url() ),
                        array( get_theme_mod( 'mde_label_tours_breadcrumb', __( 'Tours', 'mde' ) ), tpm9_tours_archive_url() ),
                        array( get_the_title(), '' ),
                    ) );
                    ?>
                    <div class="tpm92-head__row">
                    <div class="tpm92-head__main">
                    <?php
                    $tpm9_tour = get_post();
                    echo tpm9_tour_title_heading( $tpm9_tour, tpm9_find_block_attributes( $tour_blocks, 'tpm/tour-title' ) ?? array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the heading renderer.
                    ?>
                    <ul class="tpm92-meta">
                        <?php if ( $rating['count'] ) : ?>
                            <li><a href="#reviews"><?php echo tpm9_rating_html( (float) $rating['average'], (int) $rating['count'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a></li>
                        <?php endif; ?>
                        <?php if ( $route ) : ?>
                            <li><?php echo tpm9_icon( 'pin', 18 ); // phpcs:ignore ?><?php echo esc_html( $route ); ?></li>
                        <?php endif; ?>
                        <?php if ( $style ) : ?>
                            <li><?php echo tpm9_icon( 'users', 18 ); // phpcs:ignore ?><?php echo esc_html( $style ); ?></li>
                        <?php endif; ?>
                        <?php if ( $sellout ) : ?>
                            <li class="tpm92-meta__flag"><?php echo esc_html( get_theme_mod( 'mde_label_likely_sellout', __( 'Likely to sell out', 'mde' ) ) ); ?></li>
                        <?php endif; ?>
                    </ul>
                    </div>
                    <?php // Desktop: price and the way to book in the first screen; phones have the bar at the bottom. ?>
                    <div class="tpm92-head__book">
                        <p class="tp-price">
                            <?php if ( $price > 0 ) : ?>
                                <span class="tp-price__from"><?php echo esc_html( get_theme_mod( 'mde_label_from', __( 'From', 'mde' ) ) ); ?></span>
                                <strong class="tp-price__amount"><?php echo esc_html( $price_label ); ?></strong>
                                <span class="tp-price__unit"><?php echo esc_html( get_theme_mod( 'mde_label_per_person', __( 'per person', 'mde' ) ) ); ?></span>
                            <?php else : ?>
                                <strong class="tp-price__amount tp-price__amount--request"><?php echo esc_html( $price_label ); ?></strong>
                            <?php endif; ?>
                        </p>
                        <a class="tp-btn tp-btn--primary" href="#book"><span><?php echo esc_html( get_theme_mod( 'mde_label_mobile_book', __( 'Check availability', 'mde' ) ) ); ?></span></a>
                    </div>
                    </div>
                </div>
            </header>

            <?php if ( $gallery ) :
                $gallery_sizes = '(max-width: 719px) calc(100vw - 2rem), ';
                if ( count( $gallery ) > 1 ) {
                    $gallery_sizes .= '(min-width: 1000px) calc(min(80vw, 1240px) - 11.75rem), ';
                }
                $gallery_sizes .= 'min(80vw, 1240px)';
                ?>
                <section class="tpm92-gallery<?php echo 1 === count( $gallery ) ? ' is-single' : ''; ?>" aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_tour_gallery', __( 'Tour gallery', 'mde' ) ) ); ?>">
                    <div class="tpm92-gallery-stage">
                        <button type="button" class="tpm92-gallery-main" data-gallery-main aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_open_photo_gallery', __( 'Open photo gallery', 'mde' ) ) ); ?>">
                            <?php echo wp_get_attachment_image( $gallery[0], 'mde-hero', false, array( 'loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async', 'alt' => get_the_title(), 'class' => 'tpm92-hero-img', 'sizes' => $gallery_sizes ) ); ?>
                        </button>
                        <div class="tpm92-actions">
                            <button type="button" class="tp-chip-btn" data-tpm92-share><?php echo tpm9_icon( 'share', 18 ); // phpcs:ignore ?><span data-share-label aria-live="polite"><?php echo esc_html( get_theme_mod( 'mde_label_share', __( 'Share', 'mde' ) ) ); ?></span></button>
                            <button type="button" class="tp-chip-btn" data-tpm92-save data-tour="<?php echo esc_attr( (string) $id ); ?>" aria-pressed="false"><?php echo tpm9_icon( 'heart', 18 ); // phpcs:ignore ?><span><?php echo esc_html( get_theme_mod( 'mde_label_save', __( 'Save', 'mde' ) ) ); ?></span></button>
                        </div>
                        <button type="button" class="tpm92-gallery-counter" data-gallery-open aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_open_photo_gallery', __( 'Open photo gallery', 'mde' ) ) ); ?>">
                            <?php echo tpm9_icon( 'image', 16 ); // phpcs:ignore ?>
                            <span aria-live="polite"><span data-gallery-current><?php echo esc_html( number_format_i18n( 1 ) ); ?></span>/<?php echo esc_html( number_format_i18n( count( $gallery ) ) ); ?></span>
                        </button>
                        <?php if ( count( $gallery ) > 1 ) : ?>
                            <button type="button" class="tp-icon-btn tp-icon-btn--glass tpm92-gallery-nav tpm92-gallery-prev" data-gallery-step="-1" aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_previous_photo', __( 'Previous photo', 'mde' ) ) ); ?>"><?php echo tpm9_icon( 'previous', 20 ); // phpcs:ignore ?></button>
                            <button type="button" class="tp-icon-btn tp-icon-btn--glass tpm92-gallery-nav tpm92-gallery-next" data-gallery-step="1" aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_next_photo', __( 'Next photo', 'mde' ) ) ); ?>"><?php echo tpm9_icon( 'next', 20 ); // phpcs:ignore ?></button>
                            <?php foreach ( array_slice( $gallery, 1 ) as $gid ) : ?>
                                <template data-gallery-slide><?php echo wp_get_attachment_image( $gid, 'mde-hero', false, array( 'decoding' => 'async', 'class' => 'tpm92-hero-img', 'sizes' => $gallery_sizes ) ); ?></template>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <?php if ( count( $gallery ) > 1 ) : ?>
                        <div class="tpm92-gallery-side">
                            <?php foreach ( $gallery as $idx => $gid ) : ?>
                                <button type="button" class="tpm92-gallery-thumb" data-gallery-index="<?php echo esc_attr( (string) $idx ); ?>" aria-pressed="<?php echo 0 === $idx ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr( sprintf( tpm9_format_mod( 'mde_ui_show_photo', __( 'Show photo %d', 'mde' ) ), $idx + 1 ) ); ?>">
                                    <?php echo wp_get_attachment_image( $gid, 'mde-card', false, array( 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '', 'sizes' => '160px' ) ); ?>
                                </button>
                            <?php endforeach; ?>
                            <button class="tpm92-gallery-all" type="button" data-gallery-open>
                                <?php
                                /* translators: %d: number of photos. */
                                echo esc_html( sprintf( _n( 'View %d photo', 'View all %d photos', count( $gallery ), 'mde' ), count( $gallery ) ) );
                                ?>
                            </button>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <?php if ( $facts ) : ?>
                <div class="tpm92-facts-frame">
                    <dl class="tpm92-facts">
                        <?php foreach ( $facts as $fact ) : ?>
                            <div>
                                <span class="tpm92-facts__icon"><?php echo tpm9_icon( $fact[0], 22 ); // phpcs:ignore ?></span>
                                <dt><?php echo esc_html( $fact[1] ); ?></dt>
                                <dd><?php echo esc_html( $fact[2] ); ?></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                </div>
            <?php endif; ?>

            <nav class="tpm92-tabs" aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_tour_sections', __( 'Tour sections', 'mde' ) ) ); ?>" data-section-nav>
                <ul class="tp-container">
                    <?php foreach ( $tabs as $anchor => $label ) : ?>
                        <li><a href="#<?php echo esc_attr( $anchor ); ?>"<?php if ( 'overview' === $anchor ) : ?> aria-current="true"<?php endif; ?>><?php echo esc_html( $label ); ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </nav>

            <div class="tp-container tpm92-tour-content">
                <div class="tpm92-layout">
                    <div class="tpm92-content">
                        <section id="overview" class="tpm92-section" aria-labelledby="overview-title">
                            <h2 id="overview-title"><?php echo esc_html( get_theme_mod( 'mde_label_overview', __( 'Overview', 'mde' ) ) ); ?></h2>
                            <div class="tp-prose tpm92-prose"><?php tpm9_tour_overview( '' !== $itinerary_map ); ?></div>
                            <?php if ( $highlights ) : ?>
                                <div class="tpm92-highlights">
                                    <h3><?php echo esc_html( get_theme_mod( 'mde_label_highlights', __( 'Highlights', 'mde' ) ) ); ?></h3>
                                    <ul class="tp-checklist">
                                        <?php foreach ( $highlights as $h ) : ?>
                                            <li><?php echo tpm9_icon( 'check', 18 ); // phpcs:ignore ?><span><?php echo esc_html( $h ); ?></span></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                        </section>

                        <?php if ( '' !== $trip_fit ) : ?>
                            <section class="tpm92-fit" aria-labelledby="trip-fit-title">
                                <h2 id="trip-fit-title"><?php esc_html_e( 'Who this tour suits', 'mde' ); ?></h2>
                                <p><?php echo esc_html( $trip_fit ); ?></p>
                            </section>
                        <?php endif; ?>

                        <?php if ( $has_itinerary ) : ?>
                            <section id="itinerary" class="tpm92-section" aria-labelledby="itinerary-title">
                                <div class="tpm92-section-title">
                                    <h2 id="itinerary-title"><?php echo esc_html( get_theme_mod( 'mde_label_itinerary', __( 'Itinerary', 'mde' ) ) ); ?></h2>
                                    <?php if ( count( $itinerary ) > 1 ) : ?>
                                        <button type="button" class="tp-link" data-itinerary-toggle><?php echo esc_html( get_theme_mod( 'mde_label_expand_all', __( 'Expand all', 'mde' ) ) ); ?></button>
                                    <?php endif; ?>
                                </div>
                                <?php if ( $has_route || $map_images || '' !== $itinerary_map ) : ?>
                                    <?php get_template_part( 'template-parts/tour-route', null, array( 'stops' => $route_stops, 'images' => $map_images, 'illustrated_map' => $itinerary_map, 'embedded' => true ) ); ?>
                                <?php endif; ?>
                                <?php if ( $itinerary ) : ?>
                                    <ol class="tpm92-itinerary" role="list">
                                        <?php foreach ( $itinerary as $i => $line ) : ?>
                                            <?php
                                            $p            = array_map( 'trim', explode( '|', $line, 3 ) );
                                            $stay         = $accommodation[ $i + 1 ] ?? array();
                                            $stay_text    = $stay['description'] ?? '';
                                            $stay_options = tpm9_lines( $stay['options'] ?? '' );
                                            ?>
                                            <li>
                                                <details class="tpm92-day"<?php echo 0 === $i ? ' open' : ''; ?>>
                                                    <summary>
                                                        <span class="tpm92-day__marker" aria-hidden="true"></span>
                                                        <span class="tpm92-day__text">
                                                            <strong><?php echo esc_html( '' !== ( $p[0] ?? '' ) ? $p[0] : sprintf( tpm9_format_mod( 'mde_label_day', __( 'Day %d', 'mde' ) ), $i + 1 ) ); ?></strong>
                                                            <?php if ( ! empty( $p[2] ) ) : ?><small><?php echo esc_html( $p[2] ); ?></small><?php endif; ?>
                                                        </span>
                                                        <?php echo tpm9_icon( 'chevron', 20, 'tpm92-day__icon' ); // phpcs:ignore ?>
                                                    </summary>
                                                    <div class="tpm92-day__body">
                                                        <?php echo wp_kses_post( wpautop( $p[1] ?? '' ) ); ?>
                                                        <?php if ( '' !== $stay_text || $stay_options ) : ?>
                                                            <div class="tpm92-day__accommodation">
                                                                <h3><?php esc_html_e( 'Accommodation', 'mde' ); ?></h3>
                                                                <?php echo wp_kses_post( wpautop( esc_html( $stay_text ) ) ); ?>
                                                                <?php if ( $stay_options ) : ?>
                                                                    <ul class="tpm92-day__stays" role="list">
                                                                        <?php foreach ( $stay_options as $option ) : ?>
                                                                            <li><?php echo tpm9_icon( 'tent', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $option ); ?></li>
                                                                        <?php endforeach; ?>
                                                                    </ul>
                                                                <?php endif; ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </details>
                                            </li>
                                        <?php endforeach; ?>
                                    </ol>
                                <?php endif; ?>
                            </section>
                        <?php endif; ?>

                        <?php if ( $has_included ) : ?>
                            <section id="included" class="tpm92-section" aria-labelledby="included-title">
                                <h2 id="included-title"><?php echo esc_html( get_theme_mod( 'mde_label_whats_included', __( 'What’s included', 'mde' ) ) ); ?></h2>
                                <div class="tpm92-inclusions">
                                    <?php if ( $included ) : ?>
                                        <div>
                                            <h3><?php echo esc_html( get_theme_mod( 'mde_label_included', __( 'Included', 'mde' ) ) ); ?></h3>
                                            <ul class="tp-checklist">
                                                <?php foreach ( $included as $x ) : ?>
                                                    <li><?php echo tpm9_icon( 'check', 18 ); // phpcs:ignore ?><span><?php echo esc_html( $x ); ?></span></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ( $excluded ) : ?>
                                        <div>
                                            <h3><?php echo esc_html( get_theme_mod( 'mde_label_not_included', __( 'Not included', 'mde' ) ) ); ?></h3>
                                            <ul class="tp-checklist tp-checklist--no">
                                                <?php foreach ( $excluded as $x ) : ?>
                                                    <li><?php echo tpm9_icon( 'close', 18 ); // phpcs:ignore ?><span><?php echo esc_html( $x ); ?></span></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </section>
                        <?php endif; ?>

                        <?php if ( $has_info ) : ?>
                            <section id="info" class="tpm92-section" aria-labelledby="info-title">
                                <h2 id="info-title"><?php echo esc_html( get_theme_mod( 'mde_label_important', __( 'Good to know', 'mde' ) ) ); ?></h2>
                                <div class="tpm92-info-grid">
                                    <?php if ( $languages ) : ?>
                                        <div class="tpm92-info">
                                            <h3><?php echo tpm9_icon( 'lang', 20 ); // phpcs:ignore ?><?php echo esc_html( get_theme_mod( 'mde_label_languages', __( 'Languages', 'mde' ) ) ); ?></h3>
                                            <p><?php echo esc_html( $languages ); ?></p>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ( $important ) : ?>
                                        <div class="tpm92-info">
                                            <h3><?php echo tpm9_icon( 'compass', 20 ); // phpcs:ignore ?><?php echo esc_html( get_theme_mod( 'mde_label_bring', __( 'What to bring and know', 'mde' ) ) ); ?></h3>
                                            <ul><?php foreach ( $important as $x ) : ?><li><?php echo esc_html( $x ); ?></li><?php endforeach; ?></ul>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ( $not_suitable ) : ?>
                                        <div class="tpm92-info">
                                            <h3><?php echo tpm9_icon( 'shield', 20 ); // phpcs:ignore ?><?php echo esc_html( get_theme_mod( 'mde_label_not_suitable', __( 'Not suitable for', 'mde' ) ) ); ?></h3>
                                            <ul><?php foreach ( $not_suitable as $x ) : ?><li><?php echo esc_html( $x ); ?></li><?php endforeach; ?></ul>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </section>
                        <?php endif; ?>

                        <?php if ( $faq ) : ?>
                            <section id="faq" class="tpm92-section" aria-labelledby="faq-title">
                                <h2 id="faq-title"><?php echo esc_html( get_theme_mod( 'mde_label_faq', __( 'Frequently asked questions', 'mde' ) ) ); ?></h2>
                                <div class="tp-accordion tpm92-faq">
                                    <?php foreach ( $faq as $line ) : ?>
                                        <?php $p = array_map( 'trim', explode( '|', $line, 2 ) ); ?>
                                        <details class="tp-accordion__item" name="tpm92-faq">
                                            <summary><span><?php echo esc_html( $p[0] ); ?></span><?php echo tpm9_icon( 'plus', 20, 'tp-accordion__icon' ); // phpcs:ignore ?></summary>
                                            <div class="tp-accordion__body tp-prose"><?php echo wp_kses_post( wpautop( $p[1] ?? '' ) ); ?></div>
                                        </details>
                                    <?php endforeach; ?>
                                </div>
                                <p class="tpm92-ask">
                                    <?php echo esc_html( get_theme_mod( 'mde_label_have_question', __( 'Have another question?', 'mde' ) ) ); ?>
                                    <a href="<?php echo esc_url( $contact_url ); ?>"<?php echo $chat_url ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $chat_url ? get_theme_mod( 'mde_label_ask_anything', __( 'Ask us on WhatsApp', 'mde' ) ) : $contact_label ); ?></a>
                                </p>
                            </section>
                        <?php endif; ?>

                        <?php if ( $rating['count'] ) : ?>
                            <section id="reviews" class="tpm92-section tpm92-reviews" aria-labelledby="reviews-title">
                                <h2 id="reviews-title"><?php echo esc_html( get_theme_mod( 'mde_label_customer_reviews', __( 'Traveller reviews', 'mde' ) ) ); ?></h2>
                                <?php comments_template(); ?>
                            </section>
                        <?php endif; ?>
                    </div>

                    <aside class="tpm92-booking-col" id="book" aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_booking', __( 'Book this tour', 'mde' ) ) ); ?>">
                        <div class="tpm92-booking-card">
                            <div class="tpm92-price-head">
                                <p class="tp-price tp-price--lg">
                                    <?php if ( $price > 0 ) : ?>
                                        <span class="tp-price__from"><?php echo esc_html( get_theme_mod( 'mde_label_from', __( 'From', 'mde' ) ) ); ?></span>
                                        <strong class="tp-price__amount"><?php echo esc_html( $price_label ); ?></strong>
                                        <?php if ( $old_price > $price ) : ?><del class="tp-price__old"><?php echo esc_html( tpm92_money( $old_price, $currency ) ); ?></del><?php endif; ?>
                                        <span class="tp-price__unit"><?php echo esc_html( get_theme_mod( 'mde_label_per_person', __( 'per person', 'mde' ) ) ); ?></span>
                                    <?php else : ?>
                                        <strong class="tp-price__amount tp-price__amount--request"><?php echo esc_html( $price_label ); ?></strong>
                                    <?php endif; ?>
                                </p>
                            </div>

                            <form id="tpm92-booking-form" class="tpm92-form tp-form" method="post" novalidate>
                                <div class="tpm92-form-grid<?php echo $lang_options ? '' : ' tpm92-form-grid--single'; ?>">
                                    <div class="tp-field">
                                        <label for="tpm92-date"><?php echo esc_html( get_theme_mod( 'mde_label_date', __( 'Tour date', 'mde' ) ) ); ?></label>
                                        <input id="tpm92-date" type="date" name="date" min="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" required>
                                    </div>
                                    <?php if ( $lang_options ) : ?>
                                        <div class="tp-field">
                                            <label for="tpm92-language"><?php echo esc_html( get_theme_mod( 'mde_label_language', __( 'Guide language', 'mde' ) ) ); ?></label>
                                            <span class="tp-select">
                                                <select id="tpm92-language" name="language">
                                                    <?php foreach ( $lang_options as $lang ) : ?>
                                                        <option value="<?php echo esc_attr( $lang ); ?>"><?php echo esc_html( $lang ); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <?php echo tpm9_icon( 'chevron', 18 ); // phpcs:ignore ?>
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <p class="tpm92-availability" data-availability aria-live="polite"></p>

                                <fieldset class="tpm92-guests">
                                    <legend><?php echo esc_html( get_theme_mod( 'mde_label_participants', __( 'Travellers', 'mde' ) ) ); ?></legend>
                                    <?php $adult_label = get_theme_mod( 'mde_label_adults', __( 'Adults', 'mde' ) ); ?>
                                    <div class="tpm92-counter-row">
                                        <div class="tpm92-counter-row__label">
                                            <strong><?php echo esc_html( $adult_label ); ?></strong>
                                            <small><?php echo esc_html( get_theme_mod( 'mde_label_age_adult', __( 'Age 18+', 'mde' ) ) ); ?><?php if ( $price > 0 ) : ?><span class="tpm92-counter-row__price"><?php echo esc_html( tpm92_money( $price, $currency ) ); ?></span><?php endif; ?></small>
                                        </div>
                                        <div class="tpm92-counter">
                                            <button type="button" data-counter="adults" data-action="dec" aria-label="<?php echo esc_attr( sprintf( tpm9_format_mod( 'mde_ui_decrease', __( 'Decrease %s', 'mde' ) ), $adult_label ) ); ?>"><?php echo tpm9_icon( 'minus', 18 ); // phpcs:ignore ?></button>
                                            <output data-counter-value="adults" aria-live="polite">1</output>
                                            <button type="button" data-counter="adults" data-action="inc" aria-label="<?php echo esc_attr( sprintf( tpm9_format_mod( 'mde_ui_increase', __( 'Increase %s', 'mde' ) ), $adult_label ) ); ?>"><?php echo tpm9_icon( 'plus', 18 ); // phpcs:ignore ?></button>
                                        </div>
                                    </div>
                                </fieldset>

                                <div class="tpm92-summary">
                                    <div><span data-summary-label><?php echo esc_html( get_theme_mod( 'mde_label_adult_summary', __( '1 adult', 'mde' ) ) ); ?></span><strong data-summary-subtotal><?php echo esc_html( tpm92_money( $price, $currency ) ); ?></strong></div>
                                    <div data-discount-row hidden><span><?php echo esc_html( get_theme_mod( 'mde_label_discount', __( 'Discount', 'mde' ) ) ); ?></span><strong data-summary-discount>—</strong></div>
                                    <div class="is-total"><span><?php echo esc_html( get_theme_mod( 'mde_label_total', __( 'Estimated total', 'mde' ) ) ); ?></span><strong data-summary-total><?php echo esc_html( tpm92_money( $price, $currency ) ); ?></strong></div>
                                </div>

                                <input type="hidden" name="tour_id" value="<?php echo esc_attr( (string) $id ); ?>">
                                <input type="hidden" name="tour_type" value="<?php echo esc_attr( $style ); ?>">
                                <input type="hidden" name="adults" value="1" data-hidden-counter="adults">
                                <input class="tpm92-hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">

                                <?php if ( $booking ) : ?>
                                    <details class="tpm92-details-step">
                                        <summary><?php echo esc_html( get_theme_mod( 'mde_label_your_details', __( 'Your details', 'mde' ) ) ); ?></summary>
                                        <div class="tp-field">
                                            <label for="tpm92-name"><?php echo esc_html( get_theme_mod( 'mde_label_name', __( 'Full name', 'mde' ) ) ); ?></label>
                                            <input id="tpm92-name" type="text" name="name" autocomplete="name" required>
                                        </div>
                                        <div class="tp-field">
                                            <label for="tpm92-email"><?php echo esc_html( get_theme_mod( 'mde_label_email', __( 'Email', 'mde' ) ) ); ?></label>
                                            <input id="tpm92-email" type="email" name="email" autocomplete="email" required>
                                        </div>
                                        <div class="tp-field">
                                            <label for="tpm92-phone"><?php echo esc_html( get_theme_mod( 'mde_label_phone', __( 'Phone or WhatsApp', 'mde' ) ) ); ?></label>
                                            <input id="tpm92-phone" type="tel" name="phone" autocomplete="tel" required>
                                        </div>
                                        <label class="tpm92-pickup tp-check">
                                            <input type="checkbox" name="hotel_pickup" value="1" data-pickup-toggle>
                                            <span><strong><?php echo esc_html( get_theme_mod( 'mde_label_hotel_pickup', __( 'I need hotel pickup', 'mde' ) ) ); ?></strong><small><?php echo esc_html( get_theme_mod( 'mde_label_hotel_pickup_hint', __( 'Tell us where to collect you.', 'mde' ) ) ); ?></small></span>
                                        </label>
                                        <div class="tp-field" data-pickup-extra hidden>
                                            <label for="tpm92-pickup"><?php echo esc_html( get_theme_mod( 'mde_label_pickup_location', __( 'Hotel or pickup address', 'mde' ) ) ); ?></label>
                                            <input id="tpm92-pickup" type="text" name="pickup_location" autocomplete="street-address">
                                        </div>
                                        <div class="tp-field">
                                            <label for="tpm92-requests"><?php echo esc_html( get_theme_mod( 'mde_label_special_requests', __( 'Special requests (optional)', 'mde' ) ) ); ?></label>
                                            <textarea id="tpm92-requests" name="special_requests" rows="3"></textarea>
                                        </div>
                                        <?php if ( $coupons ) : ?>
                                            <div class="tpm92-coupon">
                                                <label class="screen-reader-text" for="tpm92-coupon"><?php echo esc_html( get_theme_mod( 'mde_label_coupon', __( 'Coupon code', 'mde' ) ) ); ?></label>
                                                <input id="tpm92-coupon" type="text" name="coupon" autocomplete="off" placeholder="<?php echo esc_attr( get_theme_mod( 'mde_label_coupon', __( 'Coupon code', 'mde' ) ) ); ?>">
                                                <button type="button" class="tp-btn tp-btn--outline tp-btn--sm" data-coupon-check><span><?php echo esc_html( get_theme_mod( 'mde_label_apply_coupon', __( 'Apply', 'mde' ) ) ); ?></span></button>
                                            </div>
                                        <?php endif; ?>
                                    </details>
                                    <button type="submit" class="tp-btn tp-btn--primary tp-btn--lg tp-btn--block tpm92-submit" disabled><span data-submit-text><?php echo esc_html( get_theme_mod( 'mde_label_book_tour', __( 'Request this booking', 'mde' ) ) ); ?></span></button>
                                <?php else : ?>
                                    <a class="tp-btn tp-btn--primary tp-btn--lg tp-btn--block tpm92-submit" href="<?php echo esc_url( $contact_url ); ?>"><span><?php echo esc_html( $chat_url ? get_theme_mod( 'mde_label_book_whatsapp', __( 'Book on WhatsApp', 'mde' ) ) : $contact_label ); ?></span></a>
                                    <p class="tpm92-message is-info"><?php echo esc_html( $chat_url ? get_theme_mod( 'mde_label_online_unavailable', __( 'Online booking is paused. Send your dates on WhatsApp and we will confirm availability.', 'mde' ) ) : get_theme_mod( 'mde_label_booking_unavailable', __( 'Online booking is paused.', 'mde' ) ) ); ?></p>
                                <?php endif; ?>
                                <p class="tpm92-message" data-booking-message aria-live="polite"></p>
                                <?php if ( $booking ) : ?>
                                    <p class="tpm92-helper"><?php echo tpm9_icon( 'shield', 16 ); // phpcs:ignore ?><?php echo esc_html( get_theme_mod( 'mde_label_review_before_payment', __( 'No payment yet. You review the booking before paying.', 'mde' ) ) ); ?></p>
                                <?php endif; ?>
                                <noscript><p class="tpm92-message is-info"><?php echo esc_html( get_theme_mod( 'mde_label_js_required', __( 'Live availability needs JavaScript.', 'mde' ) ) ); ?> <a href="<?php echo esc_url( $contact_url ); ?>"><?php echo esc_html( $chat_url ? get_theme_mod( 'mde_label_contact_whatsapp', __( 'Contact us on WhatsApp', 'mde' ) ) : $contact_label ); ?></a></p></noscript>
                            </form>
                            <?php if ( $chat_url && $booking ) : ?>
                                <a class="tpm92-whatsapp" href="<?php echo esc_url( $chat_url ); ?>" target="_blank" rel="noopener"><?php echo tpm9_icon( 'whatsapp', 20 ); // phpcs:ignore ?><span><?php echo esc_html( get_theme_mod( 'mde_label_ask_whatsapp', __( 'Ask a question on WhatsApp', 'mde' ) ) ); ?></span></a>
                            <?php elseif ( $booking && ( $has_route || '' !== $trip_fit ) && $contact_url ) : ?>
                                <a class="tpm92-ask" href="<?php echo esc_url( $contact_url ); ?>"><?php esc_html_e( 'Ask about this tour', 'mde' ); ?></a>
                            <?php endif; ?>
                        </div>
                    </aside>
                </div>
            </div>

            <?php
            $related_ids = tpm9_related_tour_ids( $id, 3 );
            if ( $related_ids ) :
                ?>
                <section class="tp-section tp-section--sand" aria-labelledby="related-title">
                    <div class="tp-container">
                        <?php
                        tpm9_section_head( array(
                            'kicker' => get_theme_mod( 'mde_label_related_kicker', __( 'More Morocco experiences', 'mde' ) ),
                            'title'  => get_theme_mod( 'mde_label_related_title', __( 'You may also like', 'mde' ) ),
                            'id'     => 'related-title',
                        ) );
                        ?>
                        <div class="tp-grid tp-grid--cards">
                            <?php foreach ( $related_ids as $rid ) : ?>
                                <?php tpm9_tour_card( $rid, array( 'compact' => true ) ); ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <div class="tpm92-mobile-book">
                <p class="tpm92-mobile-book__price">
                    <small><?php echo esc_html( $price > 0 ? get_theme_mod( 'mde_label_from', __( 'From', 'mde' ) ) : '' ); ?></small>
                    <strong><?php echo esc_html( $price_label ); ?></strong>
                </p>
                <div class="tpm92-mobile-book__actions">
                    <?php if ( $chat_url ) : ?>
                        <a class="tpm92-mobile-book__chat" href="<?php echo esc_url( $chat_url ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( get_theme_mod( 'mde_label_ask_whatsapp', __( 'Ask a question on WhatsApp', 'mde' ) ) ); ?>"><?php echo tpm9_icon( 'whatsapp', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
                    <?php endif; ?>
                    <a class="tp-btn tp-btn--primary" href="#book"><span><?php echo esc_html( get_theme_mod( 'mde_label_mobile_book', __( 'Check availability', 'mde' ) ) ); ?></span></a>
                </div>
            </div>

            <?php if ( $gallery ) : ?>
                <dialog class="tpm92-lightbox" data-gallery-modal aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_photo_gallery', __( 'Photo gallery', 'mde' ) ) ); ?>">
                    <button type="button" class="tp-icon-btn tp-icon-btn--glass tpm92-lightbox-close" data-gallery-close aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_close_gallery', __( 'Close gallery', 'mde' ) ) ); ?>"><?php echo tpm9_icon( 'close', 22 ); // phpcs:ignore ?></button>
                    <div class="tpm92-lightbox-inner">
                        <?php foreach ( $gallery as $gid ) : ?>
                            <?php echo wp_get_attachment_image( $gid, 'large', false, array( 'loading' => 'lazy', 'decoding' => 'async' ) ); ?>
                        <?php endforeach; ?>
                    </div>
                </dialog>
            <?php endif; ?>
        </article>
    </main>
    <?php
endwhile;
get_footer();
