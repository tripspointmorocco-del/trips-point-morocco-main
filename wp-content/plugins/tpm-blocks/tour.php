<?php
defined( 'ABSPATH' ) || exit;
    $chat_url      = tpm9_whatsapp_chat_url();
    $contact_url   = $chat_url ?: tpm9_page_url( 'contact' );
    $contact_label = get_theme_mod( 'mde_label_contact_team', __( 'Contact us', 'trips-point-morocco-native' ) );
    $currency      = strtoupper( (string) tpm92_meta( $id, 'currency', 'EUR' ) );
    $price         = tpm92_num( tpm92_meta( $id, 'price' ) );
    $old_price     = tpm92_num( tpm92_meta( $id, 'old_price' ) );
    $price_label   = $price > 0 ? tpm92_money( $price, $currency ) : get_theme_mod( 'mde_label_price_on_request', __( 'Price on request', 'trips-point-morocco-native' ) );
    // Facts are shown only when the tour defines them: nothing is invented.
    $duration      = (string) tpm92_meta( $id, 'duration' );
    $route         = (string) tpm92_meta( $id, 'location' );
    $style         = (string) tpm92_meta( $id, 'private_shared' );
    $group_size    = (string) tpm92_meta( $id, 'group_size' );
    $transport     = (string) tpm92_meta( $id, 'transport' );
    $languages     = (string) tpm92_meta( $id, 'languages' );
    $lang_options  = array_values( array_filter( array_map( 'trim', preg_split( '/[,|]/', $languages ) ) ) );
    $meeting       = (string) tpm92_meta( $id, 'meeting_point' );
    $cancellation  = (string) tpm92_meta( $id, 'cancellation' );
    $rating        = tpm92_rating( $id );
    $gallery       = array_values( array_filter( tpm92_gallery( $id ), 'wp_attachment_is_image' ) );
    $highlights    = tpm92_lines( tpm92_meta( $id, 'highlights' ) );
    $itinerary     = tpm92_lines( tpm92_meta( $id, 'itinerary' ) );
    $included      = tpm92_lines( tpm92_meta( $id, 'included' ) );
    $excluded      = tpm92_lines( tpm92_meta( $id, 'excluded' ) );
    $important     = tpm92_lines( tpm92_meta( $id, 'important_info' ) );
    $not_suitable  = tpm92_lines( tpm92_meta( $id, 'not_suitable' ) );
    $faq           = tpm92_lines( tpm92_meta( $id, 'faq' ) );
    $has_info      = $important || $not_suitable || $meeting || $languages;
    $has_included  = $included || $excluded;
    $facts         = array_filter( array(
        array( 'clock', get_theme_mod( 'mde_label_duration', __( 'Duration', 'trips-point-morocco-native' ) ), $duration ),
        array( 'users', get_theme_mod( 'mde_label_group_size', __( 'Group size', 'trips-point-morocco-native' ) ), $group_size ),
        array( 'car', get_theme_mod( 'mde_label_transport', __( 'Transport', 'trips-point-morocco-native' ) ), $transport ),
        array( 'shield', get_theme_mod( 'mde_label_cancellation', __( 'Cancellation', 'trips-point-morocco-native' ) ), $cancellation ),
    ), static function ( $fact ) {
        return '' !== trim( (string) $fact[2] );
    } );
    $tabs = array_filter( array(
        'overview'  => get_theme_mod( 'mde_label_overview', __( 'Overview', 'trips-point-morocco-native' ) ),
        'itinerary' => $itinerary ? get_theme_mod( 'mde_label_itinerary', __( 'Itinerary', 'trips-point-morocco-native' ) ) : '',
        'included'  => $has_included ? get_theme_mod( 'mde_label_included', __( 'Included', 'trips-point-morocco-native' ) ) : '',
        'info'      => $has_info ? get_theme_mod( 'mde_label_info', __( 'Good to know', 'trips-point-morocco-native' ) ) : '',
        'faq'       => $faq ? get_theme_mod( 'mde_label_faq_short', __( 'FAQ', 'trips-point-morocco-native' ) ) : '',
        'reviews'   => get_theme_mod( 'mde_label_reviews', __( 'Reviews', 'trips-point-morocco-native' ) ),
    ) );
    ?>
<?php if ( 'meta' === $kind ) : ?>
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
                    </ul>

<?php endif; ?>
<?php if ( 'gallery' === $kind ) : ?>
                <?php if ( $gallery ) : ?>
                    <section class="tpm92-gallery<?php echo 1 === count( $gallery ) ? ' is-single' : ''; ?>" aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_tour_gallery', __( 'Tour gallery', 'trips-point-morocco-native' ) ) ); ?>">
                        <div class="tpm92-gallery-stage">
                            <button type="button" class="tpm92-gallery-main" data-gallery-main aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_open_photo_gallery', __( 'Open photo gallery', 'trips-point-morocco-native' ) ) ); ?>">
                                <?php echo wp_get_attachment_image( $gallery[0], 'mde-hero', false, array( 'loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async', 'alt' => get_the_title(), 'class' => 'tpm92-hero-img', 'sizes' => '(min-width: 1240px) 820px, 100vw' ) ); ?>
                            </button>
                            <div class="tpm92-actions">
                                <button type="button" class="tp-chip-btn" data-tpm92-share><?php echo tpm9_icon( 'share', 18 ); // phpcs:ignore ?><span data-share-label><?php echo esc_html( get_theme_mod( 'mde_label_share', __( 'Share', 'trips-point-morocco-native' ) ) ); ?></span></button>
                                <button type="button" class="tp-chip-btn" data-tpm92-save data-tour="<?php echo esc_attr( (string) $id ); ?>" aria-pressed="false"><?php echo tpm9_icon( 'heart', 18 ); // phpcs:ignore ?><span><?php echo esc_html( get_theme_mod( 'mde_label_save', __( 'Save', 'trips-point-morocco-native' ) ) ); ?></span></button>
                            </div>
                            <?php if ( count( $gallery ) > 1 ) : ?>
                                <button type="button" class="tp-icon-btn tp-icon-btn--glass tpm92-gallery-nav tpm92-gallery-prev" data-gallery-step="-1" aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_previous_photo', __( 'Previous photo', 'trips-point-morocco-native' ) ) ); ?>"><?php echo tpm9_icon( 'previous', 20 ); // phpcs:ignore ?></button>
                                <button type="button" class="tp-icon-btn tp-icon-btn--glass tpm92-gallery-nav tpm92-gallery-next" data-gallery-step="1" aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_next_photo', __( 'Next photo', 'trips-point-morocco-native' ) ) ); ?>"><?php echo tpm9_icon( 'next', 20 ); // phpcs:ignore ?></button>
                                <?php foreach ( array_slice( $gallery, 1 ) as $gid ) : ?>
                                    <template data-gallery-slide><?php echo wp_get_attachment_image( $gid, 'mde-hero', false, array( 'decoding' => 'async', 'class' => 'tpm92-hero-img', 'sizes' => '(min-width: 1240px) 820px, 100vw' ) ); ?></template>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <?php if ( count( $gallery ) > 1 ) : ?>
                            <div class="tpm92-gallery-side">
                                <?php foreach ( $gallery as $idx => $gid ) : ?>
                                    <button type="button" class="tpm92-gallery-thumb" data-gallery-index="<?php echo esc_attr( (string) $idx ); ?>" aria-pressed="<?php echo 0 === $idx ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr( sprintf( tpm9_format_mod( 'mde_ui_show_photo', __( 'Show photo %d', 'trips-point-morocco-native' ) ), $idx + 1 ) ); ?>">
                                        <?php echo wp_get_attachment_image( $gid, 'mde-card', false, array( 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '', 'sizes' => '160px' ) ); ?>
                                    </button>
                                <?php endforeach; ?>
                                <button class="tpm92-gallery-all" type="button" data-gallery-open>
                                    <?php
                                    /* translators: %d: number of photos. */
                                    echo esc_html( sprintf( _n( 'View %d photo', 'View all %d photos', count( $gallery ), 'trips-point-morocco-native' ), count( $gallery ) ) );
                                    ?>
                                </button>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>
            <?php if ( $gallery ) : ?>
                <dialog class="tpm92-lightbox" data-gallery-modal aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_photo_gallery', __( 'Photo gallery', 'trips-point-morocco-native' ) ) ); ?>">
                    <button type="button" class="tp-icon-btn tp-icon-btn--glass tpm92-lightbox-close" data-gallery-close aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_close_gallery', __( 'Close gallery', 'trips-point-morocco-native' ) ) ); ?>"><?php echo tpm9_icon( 'close', 22 ); // phpcs:ignore ?></button>
                    <div class="tpm92-lightbox-inner">
                        <?php foreach ( $gallery as $gid ) : ?>
                            <?php echo wp_get_attachment_image( $gid, 'large', false, array( 'loading' => 'lazy', 'decoding' => 'async' ) ); ?>
                        <?php endforeach; ?>
                    </div>
                </dialog>
            <?php endif; ?>

<?php endif; ?>
<?php if ( 'facts' === $kind ) : ?>
                <?php if ( $facts ) : ?>
                    <dl class="tpm92-facts">
                        <?php foreach ( $facts as $fact ) : ?>
                            <div>
                                <span class="tpm92-facts__icon"><?php echo tpm9_icon( $fact[0], 22 ); // phpcs:ignore ?></span>
                                <dt><?php echo esc_html( $fact[1] ); ?></dt>
                                <dd><?php echo esc_html( $fact[2] ); ?></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                <?php endif; ?>

<?php endif; ?>
<?php if ( 'tabs' === $kind ) : ?>
                        <nav class="tpm92-tabs" aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_tour_sections', __( 'Tour sections', 'trips-point-morocco-native' ) ) ); ?>" data-section-nav>
                            <ul>
                                <?php foreach ( $tabs as $anchor => $label ) : ?>
                                    <li><a href="#<?php echo esc_attr( $anchor ); ?>"><?php echo esc_html( $label ); ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                        </nav>

<?php endif; ?>
<?php if ( 'overview' === $kind ) : ?>
                        <section id="overview" class="tpm92-section" aria-labelledby="overview-title">
                            <h2 id="overview-title"><?php echo esc_html( get_theme_mod( 'mde_label_overview', __( 'Overview', 'trips-point-morocco-native' ) ) ); ?></h2>
                            
                            <div class="tp-prose tpm92-prose"><?php echo wp_kses_post( wpautop( strip_shortcodes( excerpt_remove_blocks( get_post_field( 'post_content', $id ) ) ) ) ); ?></div>
</section>
<?php endif; ?>
<?php if ( 'highlights' === $kind ) : ?>
                            <?php if ( $highlights ) : ?>
                                <div class="tpm92-highlights">
                                    <h3><?php echo esc_html( get_theme_mod( 'mde_label_highlights', __( 'Highlights', 'trips-point-morocco-native' ) ) ); ?></h3>
                                    <ul class="tp-checklist">
                                        <?php foreach ( $highlights as $h ) : ?>
                                            <li><?php echo tpm9_icon( 'check', 18 ); // phpcs:ignore ?><span><?php echo esc_html( $h ); ?></span></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>

<?php endif; ?>
<?php if ( 'itinerary' === $kind ) : ?>
                        <?php if ( $itinerary ) : ?>
                            <section id="itinerary" class="tpm92-section" aria-labelledby="itinerary-title">
                                <div class="tpm92-section-title">
                                    <h2 id="itinerary-title"><?php echo esc_html( get_theme_mod( 'mde_label_itinerary', __( 'Itinerary', 'trips-point-morocco-native' ) ) ); ?></h2>
                                    <?php if ( count( $itinerary ) > 1 ) : ?>
                                        <button type="button" class="tp-link" data-itinerary-toggle><?php echo esc_html( get_theme_mod( 'mde_label_expand_all', __( 'Expand all', 'trips-point-morocco-native' ) ) ); ?></button>
                                    <?php endif; ?>
                                </div>
                                <ol class="tpm92-itinerary">
                                    <?php foreach ( $itinerary as $i => $line ) : ?>
                                        <?php $p = array_map( 'trim', explode( '|', $line, 3 ) ); ?>
                                        <li>
                                            <details class="tpm92-day"<?php echo 0 === $i ? ' open' : ''; ?>>
                                                <summary>
                                                    <span class="tpm92-day__marker" aria-hidden="true"><?php echo esc_html( (string) ( $i + 1 ) ); ?></span>
                                                    <span class="tpm92-day__text">
                                                        <strong><?php echo esc_html( '' !== ( $p[0] ?? '' ) ? $p[0] : sprintf( tpm9_format_mod( 'mde_label_day', __( 'Day %d', 'trips-point-morocco-native' ) ), $i + 1 ) ); ?></strong>
                                                        <?php if ( ! empty( $p[2] ) ) : ?><small><?php echo esc_html( $p[2] ); ?></small><?php endif; ?>
                                                    </span>
                                                    <?php echo tpm9_icon( 'chevron', 20, 'tpm92-day__icon' ); // phpcs:ignore ?>
                                                </summary>
                                                <div class="tpm92-day__body"><?php echo wp_kses_post( wpautop( $p[1] ?? '' ) ); ?></div>
                                            </details>
                                        </li>
                                    <?php endforeach; ?>
                                </ol>
                            </section>
                        <?php endif; ?>

<?php endif; ?>
<?php if ( 'included' === $kind ) : ?>
                        <?php if ( $has_included ) : ?>
                            <section id="included" class="tpm92-section" aria-labelledby="included-title">
                                <h2 id="included-title"><?php echo esc_html( get_theme_mod( 'mde_label_whats_included', __( 'What’s included', 'trips-point-morocco-native' ) ) ); ?></h2>
                                <div class="tpm92-inclusions">
                                    <?php if ( $included ) : ?>
                                        <div>
                                            <h3><?php echo esc_html( get_theme_mod( 'mde_label_included', __( 'Included', 'trips-point-morocco-native' ) ) ); ?></h3>
                                            <ul class="tp-checklist">
                                                <?php foreach ( $included as $x ) : ?>
                                                    <li><?php echo tpm9_icon( 'check', 18 ); // phpcs:ignore ?><span><?php echo esc_html( $x ); ?></span></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ( $excluded ) : ?>
                                        <div>
                                            <h3><?php echo esc_html( get_theme_mod( 'mde_label_not_included', __( 'Not included', 'trips-point-morocco-native' ) ) ); ?></h3>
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

<?php endif; ?>
<?php if ( 'info' === $kind ) : ?>
                        <?php if ( $has_info ) : ?>
                            <section id="info" class="tpm92-section" aria-labelledby="info-title">
                                <h2 id="info-title"><?php echo esc_html( get_theme_mod( 'mde_label_important', __( 'Good to know', 'trips-point-morocco-native' ) ) ); ?></h2>
                                <div class="tpm92-info-grid">
                                    <?php if ( $meeting ) : ?>
                                        <div class="tpm92-info tpm92-info--wide">
                                            <h3><?php echo tpm9_icon( 'pin', 20 ); // phpcs:ignore ?><?php echo esc_html( get_theme_mod( 'mde_label_pickup_meeting', __( 'Pickup and meeting point', 'trips-point-morocco-native' ) ) ); ?></h3>
                                            <p><?php echo esc_html( $meeting ); ?></p>
                                            <?php echo tpm9_meeting_map( $meeting ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped iframe. ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ( $languages ) : ?>
                                        <div class="tpm92-info">
                                            <h3><?php echo tpm9_icon( 'lang', 20 ); // phpcs:ignore ?><?php echo esc_html( get_theme_mod( 'mde_label_languages', __( 'Languages', 'trips-point-morocco-native' ) ) ); ?></h3>
                                            <p><?php echo esc_html( $languages ); ?></p>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ( $important ) : ?>
                                        <div class="tpm92-info">
                                            <h3><?php echo tpm9_icon( 'compass', 20 ); // phpcs:ignore ?><?php echo esc_html( get_theme_mod( 'mde_label_bring', __( 'What to bring and know', 'trips-point-morocco-native' ) ) ); ?></h3>
                                            <ul><?php foreach ( $important as $x ) : ?><li><?php echo esc_html( $x ); ?></li><?php endforeach; ?></ul>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ( $not_suitable ) : ?>
                                        <div class="tpm92-info">
                                            <h3><?php echo tpm9_icon( 'shield', 20 ); // phpcs:ignore ?><?php echo esc_html( get_theme_mod( 'mde_label_not_suitable', __( 'Not suitable for', 'trips-point-morocco-native' ) ) ); ?></h3>
                                            <ul><?php foreach ( $not_suitable as $x ) : ?><li><?php echo esc_html( $x ); ?></li><?php endforeach; ?></ul>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </section>
                        <?php endif; ?>

<?php endif; ?>
<?php if ( 'faq' === $kind ) : ?>
                        <?php if ( $faq ) : ?>
                            <section id="faq" class="tpm92-section" aria-labelledby="faq-title">
                                <h2 id="faq-title"><?php echo esc_html( get_theme_mod( 'mde_label_faq', __( 'Frequently asked questions', 'trips-point-morocco-native' ) ) ); ?></h2>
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
                                    <?php echo esc_html( get_theme_mod( 'mde_label_have_question', __( 'Have another question?', 'trips-point-morocco-native' ) ) ); ?>
                                    <a href="<?php echo esc_url( $contact_url ); ?>"<?php echo $chat_url ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $chat_url ? get_theme_mod( 'mde_label_ask_anything', __( 'Ask us on WhatsApp', 'trips-point-morocco-native' ) ) : $contact_label ); ?></a>
                                </p>
                            </section>
                        <?php endif; ?>

<?php endif; ?>
<?php if ( 'reviews' === $kind ) : ?>
                        <section id="reviews" class="tpm92-section tpm92-reviews" aria-labelledby="reviews-title">
                            <h2 id="reviews-title"><?php echo esc_html( get_theme_mod( 'mde_label_customer_reviews', __( 'Traveller reviews', 'trips-point-morocco-native' ) ) ); ?></h2>
                            <?php comments_template(); ?>
                        </section>

<?php endif; ?>
<?php if ( 'booking' === $kind ) : ?>
                    <aside class="tpm92-booking-col" id="book" aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_booking', __( 'Book this tour', 'trips-point-morocco-native' ) ) ); ?>">
                        <div class="tpm92-booking-card">
                            <div class="tpm92-price-head">
                                <p class="tp-price tp-price--lg">
                                    <?php if ( $price > 0 ) : ?>
                                        <span class="tp-price__from"><?php echo esc_html( get_theme_mod( 'mde_label_from', __( 'From', 'trips-point-morocco-native' ) ) ); ?></span>
                                        <strong class="tp-price__amount"><?php echo esc_html( $price_label ); ?></strong>
                                        <?php if ( $old_price > $price ) : ?><del class="tp-price__old"><?php echo esc_html( tpm92_money( $old_price, $currency ) ); ?></del><?php endif; ?>
                                        <span class="tp-price__unit"><?php echo esc_html( get_theme_mod( 'mde_label_per_person', __( 'per person', 'trips-point-morocco-native' ) ) ); ?></span>
                                    <?php else : ?>
                                        <strong class="tp-price__amount tp-price__amount--request"><?php echo esc_html( $price_label ); ?></strong>
                                    <?php endif; ?>
                                </p>
                            </div>

                            <?php tpm_native_inquiry_form( $id, $lang_options ); ?>
                            <?php if ( $chat_url ) : ?>
                                <a class="tpm92-whatsapp" href="<?php echo esc_url( $chat_url . '?text=' . rawurlencode( get_the_title( $id ) ) ); ?>" target="_blank" rel="noopener"><?php echo tpm9_icon( 'whatsapp', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php echo esc_html( get_theme_mod( 'mde_label_ask_whatsapp', __( 'Ask a question on WhatsApp', 'trips-point-morocco-native' ) ) ); ?></span></a>
                            <?php endif; ?>
                        </div>
                    </aside>

<?php endif; ?>
<?php if ( 'price' === $kind ) : ?>
                            <div class="tpm92-price-head">
                                <p class="tp-price tp-price--lg">
                                    <?php if ( $price > 0 ) : ?>
                                        <span class="tp-price__from"><?php echo esc_html( get_theme_mod( 'mde_label_from', __( 'From', 'trips-point-morocco-native' ) ) ); ?></span>
                                        <strong class="tp-price__amount"><?php echo esc_html( $price_label ); ?></strong>
                                        <?php if ( $old_price > $price ) : ?><del class="tp-price__old"><?php echo esc_html( tpm92_money( $old_price, $currency ) ); ?></del><?php endif; ?>
                                        <span class="tp-price__unit"><?php echo esc_html( get_theme_mod( 'mde_label_per_person', __( 'per person', 'trips-point-morocco-native' ) ) ); ?></span>
                                    <?php else : ?>
                                        <strong class="tp-price__amount tp-price__amount--request"><?php echo esc_html( $price_label ); ?></strong>
                                    <?php endif; ?>
                                </p>
                            </div>

<?php endif; ?>
<?php if ( 'related' === $kind ) : ?>
            <?php
            $related_ids = tpm9_related_tour_ids( $id, 3 );
            if ( $related_ids ) :
                ?>
                <section class="tp-section tp-section--sand" aria-labelledby="related-title">
                    <div class="tp-container">
                        <?php
                        tpm9_section_head( array(
                            'kicker' => get_theme_mod( 'mde_label_related_kicker', __( 'More Morocco experiences', 'trips-point-morocco-native' ) ),
                            'title'  => get_theme_mod( 'mde_label_related_title', __( 'You may also like', 'trips-point-morocco-native' ) ),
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

<?php endif; ?>
<?php if ( 'mobile-book' === $kind ) : ?>
            <div class="tpm92-mobile-book">
                <p class="tpm92-mobile-book__price">
                    <small><?php echo esc_html( $price > 0 ? get_theme_mod( 'mde_label_from', __( 'From', 'trips-point-morocco-native' ) ) : '' ); ?></small>
                    <strong><?php echo esc_html( $price_label ); ?></strong>
                </p>
                <a class="tp-btn tp-btn--primary" href="#book"><span><?php echo esc_html( tpm_native_inquiry_label( 'heading' ) ); ?></span></a>
            </div>

<?php endif; ?>
<?php if ( 'header' === $kind ) : ?>
            <header class="tpm92-head">
                <div class="tp-container">
                    <?php
                    tpm9_breadcrumbs( array(
                        array( get_theme_mod( 'mde_label_home', __( 'Home', 'trips-point-morocco-native' ) ), tpm9_localized_home_url() ),
                        array( get_theme_mod( 'mde_label_tours_breadcrumb', __( 'Tours', 'trips-point-morocco-native' ) ), tpm9_tours_archive_url() ),
                        array( get_the_title(), '' ),
                    ) );
                    ?>
                    <h1 class="tpm92-title"><?php the_title(); ?></h1>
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
                    </ul>
                </div>
            </header>

<?php endif; ?>
