<?php
/**
 * Reusable UI components.
 *
 * Small, escaped, markup-only building blocks shared by every template:
 * buttons, section headings, cards, empty states, page headers and the
 * review item. Larger page sections live in template-parts/.
 *
 * Naming: every class is prefixed `tp-` and follows block__element--modifier.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Build an HTML attribute string from an array. Values are escaped; a `true`
 * value prints a bare attribute, `false`/null values are skipped.
 *
 * @param array<string, mixed> $attrs Attributes.
 * @return string
 */
function tpm9_attrs( array $attrs ) {
    $out = '';
    foreach ( $attrs as $name => $value ) {
        if ( null === $value || false === $value ) {
            continue;
        }
        $name = preg_replace( '/[^a-z0-9_:\-]/i', '', (string) $name );
        $out .= true === $value ? ' ' . $name : sprintf( ' %s="%s"', $name, esc_attr( (string) $value ) );
    }
    return $out;
}

/**
 * Button or button-styled link.
 *
 * @param string $label   Visible text.
 * @param string $url     Destination; empty renders a <button>.
 * @param string $variant primary | dark | outline | ghost | light | text.
 * @param array  $args    {
 *     @type string $icon     Trailing icon name.
 *     @type string $size     '' | sm | lg.
 *     @type bool   $external Open in a new tab.
 *     @type array  $attrs    Extra attributes.
 *     @type string $class    Extra classes.
 * }
 * @return string
 */
function tpm9_button( $label, $url = '', $variant = 'primary', $args = array() ) {
    $args    = wp_parse_args( $args, array( 'icon' => '', 'size' => '', 'external' => false, 'attrs' => array(), 'class' => '' ) );
    $classes = trim( 'tp-btn tp-btn--' . sanitize_html_class( $variant ) . ( $args['size'] ? ' tp-btn--' . sanitize_html_class( $args['size'] ) : '' ) . ' ' . $args['class'] );
    $inner   = '<span>' . esc_html( $label ) . '</span>' . ( $args['icon'] ? tpm9_icon( $args['icon'], 18 ) : '' );
    $attrs   = array_merge( array( 'class' => $classes ), (array) $args['attrs'] );

    if ( '' === (string) $url ) {
        return '<button type="button"' . tpm9_attrs( $attrs ) . '>' . $inner . '</button>';
    }
    $attrs['href'] = esc_url( $url );
    if ( $args['external'] ) {
        $attrs['target'] = '_blank';
        $attrs['rel']    = 'noopener';
    }
    return '<a' . tpm9_attrs( $attrs ) . '>' . $inner . '</a>';
}

/**
 * Section heading: optional kicker, title and intro.
 *
 * @param array $args {
 *     @type string $kicker Short label above the title.
 *     @type string $title  Heading text.
 *     @type string $intro  Supporting sentence.
 *     @type string $align  start | center.
 *     @type string $tag    Heading tag (h1–h3).
 *     @type string $id     Heading id (for aria-labelledby).
 *     @type string $class  Extra classes.
 *     @type string $aside  Pre-escaped HTML shown beside the heading (e.g. a link).
 * }
 */
function tpm9_section_head( $args ) {
    $args = wp_parse_args( $args, array( 'kicker' => '', 'title' => '', 'intro' => '', 'align' => 'start', 'tag' => 'h2', 'id' => '', 'class' => '', 'aside' => '' ) );
    $tag  = in_array( $args['tag'], array( 'h1', 'h2', 'h3' ), true ) ? $args['tag'] : 'h2';
    if ( '' === trim( $args['title'] ) ) {
        return;
    }
    printf( '<header class="tp-section-head tp-section-head--%s%s">', esc_attr( 'center' === $args['align'] ? 'center' : 'start' ), $args['class'] ? ' ' . esc_attr( $args['class'] ) : '' );
    echo '<div class="tp-section-head__text">';
    if ( '' !== trim( $args['kicker'] ) ) {
        echo '<p class="tp-kicker">' . esc_html( $args['kicker'] ) . '</p>';
    }
    printf( '<%1$s class="tp-section-head__title"%2$s>%3$s</%1$s>', $tag, $args['id'] ? ' id="' . esc_attr( $args['id'] ) . '"' : '', esc_html( $args['title'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- whitelisted tag.
    if ( '' !== trim( $args['intro'] ) ) {
        echo '<p class="tp-section-head__intro">' . esc_html( $args['intro'] ) . '</p>';
    }
    echo '</div>';
    if ( $args['aside'] ) {
        echo '<div class="tp-section-head__aside">' . $args['aside'] . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- callers pass escaped HTML.
    }
    echo '</header>';
}

/**
 * Decorative stand-in shown where a post or tour has no featured image.
 *
 * @return string
 */
function tpm9_media_fallback() {
    return '<span class="tp-media-fallback" aria-hidden="true"><svg viewBox="0 0 400 300" preserveAspectRatio="xMidYMax slice"><circle cx="300" cy="92" r="34"/><path d="M0 230c70-46 130-62 200-38s110 6 200-30v138H0z"/><path d="M0 262c90-30 170-36 250-14s110 4 150-8v60H0z"/></svg></span>';
}

/**
 * Offer a pre-encoded source only for an exact match with the local WP thumbnail.
 * Changing the attachment, crop or thumbnail restores WordPress's own image.
 */
function tpm9_optimized_source( $id, $size ) {
    static $sources = array();
    $key = $id . ':' . $size;
    if ( isset( $sources[ $key ] ) ) {
        return $sources[ $key ];
    }
    $sources[ $key ] = '';
    $meta = wp_get_attachment_metadata( $id );
    $file = $meta['sizes'][ $size ]['file'] ?? '';
    $logo = 'medium' === $size;
    if ( $logo ? 'Trips-Point-Morocco-travel-logo-300x270.png' !== $file : 0 !== strpos( $file, 'Ouzoud-Falls_' ) ) {
        return '';
    }
    $original = get_attached_file( $id );
    if ( ! $original || wp_is_stream( $original ) ) {
        return '';
    }
    $path = dirname( $original ) . '/' . wp_basename( $file );
    if ( ! is_file( $path ) || ! is_readable( $path ) ) {
        return '';
    }
    $prefix = 'assets/images/responsive/' . substr( hash_file( 'sha256', $path ), 0, 20 ) . '-';
    $format = $logo ? 'webp' : 'avif';
    $srcset = array();
    foreach ( $logo ? array( 150, 300 ) : array( 720 ) as $width ) {
        $asset = $prefix . $width . '.' . $format;
        if ( ! is_readable( TPM9_THEME_DIR . '/' . $asset ) ) {
            return '';
        }
        $srcset[] = get_theme_file_uri( $asset ) . ' ' . $width . 'w';
    }
    $sources[ $key ] = sprintf(
        '<source type="image/%s" srcset="%s" sizes="%s">',
        $format,
        esc_attr( implode( ', ', $srcset ) ),
        $logo ? '(max-width: 719px) 74px, 140px' : '(min-width: 1100px) 380px, (min-width: 700px) 45vw, 92vw'
    );
    return $sources[ $key ];
}

/**
 * Site logo or wordmark linking home.
 *
 * @param string $class Wrapper classes.
 * @param bool   $show_tagline Whether to show the site tagline below the title.
 */
function tpm9_branding( $class = 'tp-brand', $show_tagline = false ) {
    $home = function_exists( 'tpm9_localized_home_url' ) ? tpm9_localized_home_url() : home_url( '/' );
    $name       = get_bloginfo( 'name' ) ?: 'Trips Point Morocco';
    $show_title = (bool) get_theme_mod( 'mde_show_site_title', true );
    $tagline    = $show_title && $show_tagline ? trim( get_bloginfo( 'description' ) ) : '';
    echo '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $home ) . '" rel="home">';
    if ( has_custom_logo() ) {
        // When the title is shown beside the logo it already names the link,
        // so the image is decorative; otherwise the image carries the name.
        $logo = wp_get_attachment_image( get_theme_mod( 'custom_logo' ), 'medium', false, array( 'class' => 'tp-brand__logo', 'decoding' => 'async', 'alt' => $show_title ? '' : $name, 'sizes' => '(max-width: 599px) 120px, 200px' ) );
        // Optional simpler mark for phones (Customizer → Site Identity → Logo on phones).
        $small_id = absint( get_theme_mod( 'mde_logo_small', 0 ) );
        $small    = $small_id ? wp_get_attachment_image_src( $small_id, 'medium' ) : false;
        $optimized = tpm9_optimized_source( get_theme_mod( 'custom_logo' ), 'medium' );
        if ( $logo && $small ) {
            $logo = sprintf(
                '<picture class="tp-brand__picture"><source media="(max-width: 719px)" srcset="%1$s"%2$s>%3$s</picture>',
                esc_url( $small[0] ),
                $small[1] && $small[2] ? sprintf( ' width="%d" height="%d"', (int) $small[1], (int) $small[2] ) : '',
                $optimized . $logo
            );
        } elseif ( $logo && $optimized ) {
            $logo = '<picture class="tp-brand__picture tp-brand__picture--optimized">' . $optimized . $logo . '</picture>';
        }
        echo $logo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from wp_get_attachment_image() and escaped values.

    } else {
        echo '<span class="tp-brand__mark" aria-hidden="true">' . tpm9_icon( 'sun', 22 ) . '</span>';
    }
    if ( '' !== $tagline ) {
        echo '<span class="tp-brand__text">';
        echo '<span class="tp-brand__name">' . esc_html( $name ) . '</span>';
        echo '<span class="tp-brand__tagline">' . esc_html( $tagline ) . '</span>';
        echo '</span>';
    } elseif ( $show_title || ! has_custom_logo() ) {
        echo '<span class="' . ( $show_title ? 'tp-brand__name' : 'screen-reader-text' ) . '">' . esc_html( $name ) . '</span>';
    }
    echo '</a>';
}

/**
 * Star rating display with an accessible label.
 *
 * @param float $average Average rating.
 * @param int   $count   Number of reviews (0 hides the count).
 * @return string
 */
function tpm9_rating_html( $average, $count = 0 ) {
    if ( $average <= 0 ) {
        return '';
    }
    /* translators: %s: average rating. */
    $label = sprintf( tpm9_format_mod( 'mde_ui_rating_average', __( 'Rated %s out of 5', 'mde' ) ), number_format_i18n( (float) $average, 1 ) );
    $html  = '<span class="tp-rating" role="img" aria-label="' . esc_attr( $label ) . '">';
    $html .= '<span class="tp-rating__stars" aria-hidden="true" style="--tp-rating:' . esc_attr( (string) round( (float) $average / 5 * 100, 1 ) ) . '%"></span>';
    $html .= '<span class="tp-rating__value" aria-hidden="true">' . esc_html( number_format_i18n( (float) $average, 1 ) ) . '</span>';
    if ( $count ) {
        $count = (int) $count;
        $count_label = tpm9_mod( 1 === $count ? 'mde_tour_card_review_one' : 'mde_tour_card_review_many' );
        $html .= '<span class="tp-rating__count" aria-hidden="true">' . esc_html( strtr( $count_label, array( '{count}' => number_format_i18n( $count ) ) ) ) . '</span>';
    }
    return $html . '</span>';
}

/**
 * Tour card used on the homepage, archive and related tours.
 *
 * The title link is stretched over the whole card so there is exactly one
 * focusable link per card.
 *
 * @param int   $post_id Tour ID.
 * @param array $args    { compact: bool, heading: h2–h6 }.
 */
function tpm9_tour_card( $post_id, $args = array() ) {
    $compact   = ! empty( $args['compact'] );
    $heading   = isset( $args['heading'] ) && in_array( $args['heading'], array( 'h2', 'h3', 'h4', 'h5', 'h6' ), true ) ? $args['heading'] : 'h3';
    $title     = get_the_title( $post_id );
    $currency  = (string) tpm9_tour_meta( $post_id, 'currency', 'EUR' );
    $price_num = tpm9_price_number( tpm9_tour_meta( $post_id, 'price' ) );
    $old_num   = tpm9_price_number( tpm9_tour_meta( $post_id, 'old_price' ) );
    $duration  = (string) tpm9_tour_meta( $post_id, 'duration' );
    $style     = (string) tpm9_tour_meta( $post_id, 'private_shared' );
    $badge     = (string) tpm9_tour_meta( $post_id, 'badge' );
    $location  = (string) tpm9_tour_meta( $post_id, 'location' );
    $rating    = tpm9_tour_rating( $post_id );
    $chips     = array_filter( array(
        '1' === tpm9_tour_meta( $post_id, 'instant_confirmation' ) ? get_theme_mod( 'mde_label_instant', __( 'Instant confirmation', 'mde' ) ) : '',
        '1' === tpm9_tour_meta( $post_id, 'reserve_pay_later' ) ? get_theme_mod( 'mde_label_pay_later', __( 'Reserve now, pay later', 'mde' ) ) : '',
    ) );
    $sellout   = '1' === tpm9_tour_meta( $post_id, 'likely_sellout' );
    // A live offer (Trips Point → Offers) takes over the label and, for a percentage, the price.
    $offer     = tpm9_tour_offer( $post_id );
    if ( $offer && 'percent' === $offer['type'] && $price_num <= 0 ) {
        $offer = null;
    }
    $offer_badge = $offer ? tpm9_offer_label( $offer ) : '';
    $discounted  = $offer && 'percent' === $offer['type'];
    if ( $discounted ) {
        // The crossed-out figure is the price charged without the offer.
        $old_num   = $price_num;
        $price_num = tpm9_offer_price( $post_id, $price_num );
    }
    ?>
    <article class="tp-tour-card<?php echo $compact ? ' tp-tour-card--compact' : ''; ?>">
        <div class="tp-tour-card__media">
            <?php
            if ( has_post_thumbnail( $post_id ) ) {
                $source = tpm9_optimized_source( get_post_thumbnail_id( $post_id ), 'mde-card' );
                if ( $source ) {
                    echo '<picture>' . $source; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped source.
                }
                echo get_the_post_thumbnail( $post_id, 'mde-card', array(
                    'loading'  => 'lazy',
                    'decoding' => 'async',
                    'alt'      => '',
                    'sizes'    => '(min-width: 1100px) 380px, (min-width: 700px) 45vw, 92vw',
                ) );
                if ( $source ) {
                    echo '</picture>';
                }
            } else {
                echo tpm9_media_fallback(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup.
            }
            ?>
            <?php if ( $offer_badge ) : ?>
                <span class="tp-tour-card__badge tp-tour-card__badge--offer"><?php echo esc_html( $offer_badge ); ?></span>
            <?php elseif ( $badge || $sellout ) : ?>
                <span class="tp-tour-card__badge"><?php echo esc_html( $badge ?: get_theme_mod( 'mde_label_likely_sellout', __( 'Likely to sell out', 'mde' ) ) ); ?></span>
            <?php endif; ?>
        </div>
        <div class="tp-tour-card__body">
            <?php if ( $duration || $style ) : ?>
                <p class="tp-tour-card__meta">
                    <?php if ( $duration ) : ?><span><?php echo tpm9_icon( 'clock', 16 ); // phpcs:ignore ?><?php echo esc_html( $duration ); ?></span><?php endif; ?>
                    <?php if ( $style ) : ?><span><?php echo tpm9_icon( 'users', 16 ); // phpcs:ignore ?><?php echo esc_html( $style ); ?></span><?php endif; ?>
                </p>
            <?php endif; ?>
            <<?php echo $heading; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- whitelisted. ?> class="tp-tour-card__title"><a class="tp-stretched-link" href="<?php echo esc_url( get_permalink( $post_id ) ); ?>"><?php echo esc_html( $title ); ?></a></<?php echo $heading; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
            <?php if ( $location && ! $compact ) : ?>
                <p class="tp-tour-card__route"><?php echo tpm9_icon( 'pin', 16 ); // phpcs:ignore ?><?php echo esc_html( $location ); ?></p>
            <?php endif; ?>
            <?php if ( ! $compact && has_excerpt( $post_id ) ) : ?>
                <p class="tp-tour-card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt( $post_id ), 22 ) ); ?></p>
            <?php endif; ?>
            <?php if ( $chips && ! $compact ) : ?>
                <ul class="tp-tour-card__chips">
                    <?php foreach ( $chips as $chip ) : ?><li><?php echo tpm9_icon( 'check', 14 ); // phpcs:ignore ?><?php echo esc_html( $chip ); ?></li><?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <?php if ( $offer && 'perk' === $offer['type'] ) : ?>
                <p class="tp-offer-perk"><?php echo tpm9_icon( 'check', 16 ); // phpcs:ignore ?><span><?php echo esc_html( $offer['perk'] ); ?></span></p>
            <?php endif; ?>
            <?php if ( $offer && tpm9_offer_ends_text( $offer ) ) : ?>
                <p class="tp-offer-ends"><?php echo esc_html( tpm9_offer_ends_text( $offer ) ); ?></p>
            <?php endif; ?>
            <div class="tp-tour-card__foot">
                <p class="tp-price">
                    <?php if ( $price_num > 0 ) : ?>
                        <span class="tp-price__from"><?php echo esc_html( get_theme_mod( 'mde_label_from', __( 'From', 'mde' ) ) ); ?></span>
                        <strong class="tp-price__amount"><?php echo esc_html( tpm9_money( $price_num, $currency ) ); ?></strong>
                        <?php if ( $old_num > $price_num ) : ?><del class="tp-price__old"><span class="screen-reader-text"><?php echo esc_html( tpm9_mod( 'mde_offer_was' ) ); ?> </span><?php echo esc_html( tpm9_money( $old_num, $currency ) ); ?></del><?php endif; ?>
                        <span class="tp-price__unit"><?php echo esc_html( $discounted ? tpm9_mod( 'mde_offer_per_adult' ) : get_theme_mod( 'mde_label_per_person', __( 'per person', 'mde' ) ) ); ?></span>
                        <?php if ( $discounted ) : ?><span class="tp-price__save"><?php echo esc_html( str_replace( '{amount}', tpm9_money( $old_num - $price_num, $currency ), tpm9_mod( 'mde_offer_save' ) ) ); ?></span><?php endif; ?>
                    <?php else : ?>
                        <strong class="tp-price__amount tp-price__amount--request"><?php echo esc_html( get_theme_mod( 'mde_label_price_on_request', __( 'Price on request', 'mde' ) ) ); ?></strong>
                    <?php endif; ?>
                </p>
                <?php echo tpm9_rating_html( (float) $rating['average'], (int) $rating['count'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
            </div>
        </div>
    </article>
    <?php
}

/**
 * Travel-guide (post) card.
 *
 * @param WP_Post|int $post Post.
 * @param array       $args { heading: h2–h4, words: int, size: string, featured: bool, eager: bool }.
 */
function tpm9_post_card( $post, $args = array() ) {
    $post = get_post( $post );
    if ( ! $post ) {
        return;
    }
    $args    = wp_parse_args( $args, array( 'heading' => 'h3', 'words' => 22, 'size' => 'mde-card', 'featured' => false, 'eager' => false ) );
    $heading = in_array( $args['heading'], array( 'h2', 'h3', 'h4' ), true ) ? $args['heading'] : 'h3';
    $cats    = tpm9_post_categories( $post->ID );
    $cat     = $cats ? $cats[0]->name : get_theme_mod( 'mde_post_category_fallback', __( 'Morocco Travel', 'mde' ) );
    ?>
    <article class="tp-post-card<?php echo $args['featured'] ? ' tp-post-card--featured' : ''; ?>">
        <div class="tp-post-card__media">
            <?php
            if ( has_post_thumbnail( $post ) ) {
                echo get_the_post_thumbnail( $post, $args['size'], array(
                    'loading'       => $args['eager'] ? 'eager' : 'lazy',
                    'fetchpriority' => $args['eager'] ? 'high' : 'auto',
                    'decoding'      => 'async',
                    'alt'           => '',
                ) );
            } else {
                echo tpm9_media_fallback(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            }
            ?>
        </div>
        <div class="tp-post-card__body">
            <p class="tp-post-card__meta"><span class="tp-post-card__cat"><?php echo esc_html( $cat ); ?></span><time datetime="<?php echo esc_attr( get_the_date( 'c', $post ) ); ?>"><?php echo esc_html( get_the_date( '', $post ) ); ?></time></p>
            <<?php echo $heading; // phpcs:ignore ?> class="tp-post-card__title"><a class="tp-stretched-link" href="<?php echo esc_url( get_permalink( $post ) ); ?>"><?php echo esc_html( get_the_title( $post ) ); ?></a></<?php echo $heading; // phpcs:ignore ?>>
            <?php if ( $args['words'] ) : ?>
                <p class="tp-post-card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt( $post ), (int) $args['words'] ) ); ?></p>
            <?php endif; ?>
        </div>
    </article>
    <?php
}

/**
 * Empty state with an optional action.
 *
 * @param string $title        Heading.
 * @param string $text         Explanation and next step.
 * @param string $action_url   Optional action link.
 * @param string $action_label Optional action label.
 */
function tpm9_empty_state( $title, $text = '', $action_url = '', $action_label = '' ) {
    echo '<div class="tp-empty">';
    echo '<span class="tp-empty__icon">' . tpm9_icon( 'compass', 28 ) . '</span>'; // phpcs:ignore
    echo '<p class="tp-empty__title">' . esc_html( $title ) . '</p>';
    if ( $text ) {
        echo '<p class="tp-empty__text">' . esc_html( $text ) . '</p>';
    }
    if ( $action_url && $action_label ) {
        echo tpm9_button( $action_label, $action_url, 'outline', array( 'size' => 'sm' ) ); // phpcs:ignore
    }
    echo '</div>';
}

/**
 * Breadcrumb trail.
 *
 * @param array<int, array{0:string,1:string}> $items Label/URL pairs; the last item is the current page.
 */
function tpm9_breadcrumbs( $items ) {
    if ( ! $items ) {
        return;
    }
    echo '<nav class="tp-breadcrumbs" aria-label="' . esc_attr( get_theme_mod( 'mde_ui_breadcrumb', __( 'Breadcrumb', 'mde' ) ) ) . '"><ol>';
    $last = count( $items ) - 1;
    foreach ( array_values( $items ) as $i => $item ) {
        if ( $i === $last || '' === (string) $item[1] ) {
            echo '<li><span aria-current="page">' . esc_html( $item[0] ) . '</span></li>';
        } else {
            echo '<li><a href="' . esc_url( $item[1] ) . '">' . esc_html( $item[0] ) . '</a></li>';
        }
    }
    echo '</ol></nav>';
    tpm9_breadcrumb_schema( $items );
}

/**
 * Page header used by pages, archives, the blog and 404.
 *
 * @param array $args { title, kicker, intro (HTML allowed via wp_kses_post), crumbs: array, tone: sand|night }.
 */
function tpm9_page_header( $args ) {
    $args   = wp_parse_args( $args, array( 'title' => '', 'kicker' => '', 'intro' => '', 'crumbs' => array(), 'tone' => 'sand', 'extra' => '', 'post' => null ) );
    $header = tpm9_page_header_settings( $args['post'], $args['title'], $args['tone'] );
    echo '<header class="' . esc_attr( tpm9_page_header_class( $header ) ) . '">';
    echo $header['image']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup from WordPress.
    echo '<div class="tp-container">';
    tpm9_breadcrumbs( $args['crumbs'] );
    if ( $args['kicker'] ) {
        echo '<p class="tp-kicker">' . esc_html( $args['kicker'] ) . '</p>';
    }
    echo '<h1 class="tp-page-header__title' . esc_attr( $header['align'] ) . '">' . esc_html( $header['title'] ) . '</h1>';
    if ( $args['intro'] ) {
        echo '<div class="tp-page-header__intro">' . wp_kses_post( $args['intro'] ) . '</div>';
    }
    if ( $args['extra'] ) {
        echo $args['extra']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- callers pass escaped HTML.
    }
    echo '</div></header>';
}

/**
 * Pagination for the main query or a custom WP_Query.
 *
 * @param WP_Query|null $query Custom query; null uses the main query.
 */
function tpm9_pagination( $query = null ) {
    $args = array(
        'mid_size'           => 1,
        'prev_text'          => tpm9_icon( 'previous', 18 ) . '<span class="screen-reader-text">' . esc_html( get_theme_mod( 'mde_ui_previous_page', __( 'Previous page', 'mde' ) ) ) . '</span>',
        'next_text'          => '<span class="screen-reader-text">' . esc_html( get_theme_mod( 'mde_ui_next_page', __( 'Next page', 'mde' ) ) ) . '</span>' . tpm9_icon( 'next', 18 ),
        'type'               => 'list',
    );
    if ( $query instanceof WP_Query ) {
        if ( $query->max_num_pages < 2 ) {
            return;
        }
        $args['total']   = (int) $query->max_num_pages;
        $args['current'] = max( 1, (int) get_query_var( 'paged' ) );
        $links           = paginate_links( $args );
    } else {
        $links = paginate_links( $args );
    }
    if ( $links ) {
        echo '<nav class="tp-pagination" aria-label="' . esc_attr( get_theme_mod( 'mde_ui_pagination', __( 'Pagination', 'mde' ) ) ) . '">' . $links . '</nav>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core output.
    }
}

/**
 * Review (comment) renderer for wp_list_comments().
 *
 * @param WP_Comment $comment Comment.
 * @param array      $args    List args.
 * @param int        $depth   Depth.
 */
function tpm9_comment_callback( $comment, $args, $depth ) {
    $rating   = (int) get_comment_meta( $comment->comment_ID, 'mde_rating', true );
    $verified = '1' === get_comment_meta( $comment->comment_ID, 'tpm_verified_booking', true );
    $helpful  = (int) get_comment_meta( $comment->comment_ID, 'tpm9_helpful', true );
    $author   = get_comment_author( $comment );
    $is_tour  = 'mde_tour' === get_post_type( $comment->comment_post_ID );
    $lang     = $is_tour ? (string) get_comment_meta( $comment->comment_ID, 'mde_review_lang', true ) : '';
    $lang     = tpm9_review_languages()[ $lang ] ?? '';
    ?>
    <li <?php comment_class( 'tp-review', $comment ); ?> id="comment-<?php comment_ID(); ?>">
        <article<?php echo $is_tour ? ' class="tp-quote"' : ''; ?>>
            <?php if ( $is_tour && $rating ) : ?>
                <?php echo tpm9_rating_html( $rating ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <?php endif; ?>
            <header class="tp-review__head">
                <span class="tp-review__avatar" aria-hidden="true"><?php echo esc_html( mb_strtoupper( mb_substr( $author, 0, 1 ) ) ); ?></span>
                <div class="tp-review__who">
                    <strong><?php echo esc_html( $author ); ?></strong>
                    <span>
                        <time datetime="<?php echo esc_attr( get_comment_date( 'c', $comment ) ); ?>"><?php echo esc_html( get_comment_date( '', $comment ) ); ?></time>
                        <?php if ( $lang ) : ?><span class="tp-review__lang"><?php echo tpm9_icon( 'globe', 14 ); // phpcs:ignore ?><?php echo esc_html( $lang ); ?></span><?php endif; ?>
                        <?php if ( $verified ) : ?><span class="tp-review__verified"><?php echo tpm9_icon( 'shield', 14 ); // phpcs:ignore ?><?php echo esc_html( get_theme_mod( 'mde_label_verified', __( 'Verified booking', 'mde' ) ) ); ?></span><?php endif; ?>
                    </span>
                </div>
                <?php echo ! $is_tour && $rating ? tpm9_rating_html( $rating ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </header>
            <?php if ( '0' === $comment->comment_approved ) : ?>
                <p class="tp-review__pending"><?php echo esc_html( get_theme_mod( 'mde_label_review_pending', __( 'Your review is awaiting moderation.', 'mde' ) ) ); ?></p>
            <?php endif; ?>
            <div class="tp-review__text"><?php comment_text( $comment ); ?></div>
            <footer class="tp-review__foot">
                <button type="button" class="tp-review__helpful" data-helpful="<?php echo (int) $comment->comment_ID; ?>" data-count="<?php echo esc_attr( (string) $helpful ); ?>">
                    <?php echo tpm9_icon( 'heart', 16 ); // phpcs:ignore ?>
                    <span><?php echo esc_html( get_theme_mod( 'mde_label_helpful', __( 'Helpful', 'mde' ) ) ); ?></span>
                    <b data-helpful-count><?php echo esc_html( number_format_i18n( $helpful ) ); ?></b>
                </button>
            </footer>
        </article>
    <?php
    // wp_list_comments() closes the <li>.
}

/**
 * The links typed into the live header layout's Main menu block ("Label|URL" per line, "- " for
 * a dropdown item), or an empty string when the block has none.
 */
function tpm9_header_menu_links() {
    static $cache = null;
    if ( null !== $cache ) {
        return $cache;
    }
    $cache = '';
    $post  = function_exists( 'tpm9_layout_post' ) ? tpm9_layout_post( 'header' ) : null;
    if ( $post && has_blocks( $post->post_content ) ) {
        $walk = static function ( array $blocks ) use ( &$walk ) {
            foreach ( $blocks as $block ) {
                if ( 'tpm/primary-menu' === $block['blockName'] && ! empty( $block['attrs']['links'] ) ) {
                    return (string) $block['attrs']['links'];
                }
                if ( ! empty( $block['innerBlocks'] ) ) {
                    $found = $walk( $block['innerBlocks'] );
                    if ( '' !== $found ) {
                        return $found;
                    }
                }
            }
            return '';
        };
        $cache = $walk( parse_blocks( $post->post_content ) );
    }
    return $cache;
}

/**
 * The current menu as editable lines, to start from in the Main menu block.
 */
function tpm9_current_menu_lines() {
    $locations = get_nav_menu_locations();
    if ( has_nav_menu( 'primary' ) && ! empty( $locations['primary'] ) ) {
        $items = (array) wp_get_nav_menu_items( $locations['primary'] );
        $out   = array();
        foreach ( $items as $item ) {
            if ( 0 === (int) $item->menu_item_parent ) {
                $out[] = $item->title . '|' . $item->url;
                foreach ( $items as $child ) {
                    if ( (int) $child->menu_item_parent === (int) $item->ID ) {
                        $out[] = '- ' . $child->title . '|' . $child->url;
                    }
                }
            }
        }
        return implode( "\n", $out );
    }
    return (string) get_theme_mod( 'mde_menu_fallback', tpm9_menu_fallback_default() );
}

/**
 * Primary navigation: the assigned menu, or a sensible fallback.
 *
 * Markup matches core's Walker_Nav_Menu (menu-item, menu-item-has-children,
 * sub-menu, current-menu-item) so one stylesheet covers both.
 *
 * @param string $context desktop | drawer.
 */
function tpm9_primary_menu( $context = 'desktop', $links = null ) {
    $class = 'tp-menu tp-menu--' . ( 'drawer' === $context ? 'drawer' : 'desktop' );
    // Links typed into the header layout's Main menu block win over the assigned menu.
    $links = trim( (string) ( null === $links ? tpm9_header_menu_links() : $links ) );
    if ( '' === $links && has_nav_menu( 'primary' ) ) {
        wp_nav_menu( array(
            'theme_location' => 'primary',
            'container'      => false,
            'menu_class'     => $class,
            'menu_id'        => 'tp-menu-' . $context,
            'depth'          => 'drawer' === $context ? 3 : 2,
            'fallback_cb'    => false,
        ) );
        return;
    }

    $tour_url = tpm9_tours_archive_url();
    $current  = trailingslashit( home_url( add_query_arg( array() ) ) );
    // Several fallback items may share a URL (an empty URL falls back to the
    // tours page), so only the first match is marked as the current page.
    $marked     = false;
    $is_current = static function ( $url ) use ( $current, &$marked ) {
        if ( $marked || trailingslashit( $url ) !== $current ) {
            return false;
        }
        $marked = true;
        return true;
    };
    $items = array();
    foreach ( tpm9_fallback_menu_items( '' !== $links ? $links : null ) as $item ) {
        // Tour types with no tours are left out (with their sub-items) until a tour is added.
        $url = tpm9_menu_tour_type_link( tpm9_nav_url( $item['url'], $tour_url ) );
        if ( null === $url ) {
            continue;
        }
        $children = array();
        foreach ( ! empty( $item['children'] ) ? $item['children'] : array() as $child ) {
            $child_url = tpm9_menu_tour_type_link( tpm9_nav_url( $child['url'], $url ) );
            if ( null !== $child_url ) {
                $children[] = array( 'label' => tpm9_menu_label( $child['label'], $child_url ), 'url' => $child_url );
            }
        }
        $items[] = array( 'label' => tpm9_menu_label( $item['label'], $url ), 'url' => $url, 'children' => $children );
    }
    // Children first: a sub-page match is more specific than its parent. A
    // child that only repeats its parent's URL (no URL of its own) is skipped.
    foreach ( $items as &$item ) {
        foreach ( $item['children'] as &$child ) {
            $child['current'] = trailingslashit( $child['url'] ) !== trailingslashit( $item['url'] ) && $is_current( $child['url'] );
            $item['ancestor'] = ! empty( $item['ancestor'] ) || $child['current'];
        }
        unset( $child );
    }
    unset( $item );
    foreach ( $items as &$item ) {
        $item['current'] = $is_current( $item['url'] );
    }
    unset( $item );

    echo '<ul class="' . esc_attr( $class ) . '">';
    foreach ( $items as $item ) {
        $classes = array( 'menu-item' );
        if ( $item['children'] ) {
            $classes[] = 'menu-item-has-children';
        }
        if ( $item['current'] ) {
            $classes[] = 'current-menu-item';
        }
        if ( ! empty( $item['ancestor'] ) ) {
            $classes[] = 'current-menu-ancestor';
        }
        echo '<li class="' . esc_attr( implode( ' ', $classes ) ) . '"><a href="' . esc_url( $item['url'] ) . '"' . ( $item['current'] ? ' aria-current="page"' : '' ) . '>' . esc_html( $item['label'] ) . '</a>';
        if ( $item['children'] ) {
            echo '<ul class="sub-menu">';
            foreach ( $item['children'] as $child ) {
                echo '<li class="menu-item' . ( $child['current'] ? ' current-menu-item' : '' ) . '"><a href="' . esc_url( $child['url'] ) . '"' . ( $child['current'] ? ' aria-current="page"' : '' ) . '>' . esc_html( $child['label'] ) . '</a></li>';
            }
            echo '</ul>';
        }
        echo '</li>';
    }
    echo '</ul>';
}

/**
 * Footer link column: the assigned menu or the Customizer fallback lines.
 *
 * @param string $location Menu location.
 */
function tpm9_footer_menu( $location ) {
    if ( has_nav_menu( $location ) ) {
        wp_nav_menu( array( 'theme_location' => $location, 'container' => false, 'depth' => 1, 'menu_class' => 'tp-footer__links' ) );
        return;
    }
    $fallbacks = array(
        'footer_tours' => array( 'mde_footer_tours_links', "All Desert Tours|\nPrivate Sahara Tours|\nShared Group Desert Tours|", tpm9_book_url() ),
        'footer_trips' => array( 'mde_footer_trips_links', "All Day Trips|\nAtlas Mountains|\nEssaouira|", tpm9_book_url() ),
        'footer_links' => array( 'mde_footer_links_links', "About Us|about\nContact Us|contact\nTravel Guide|travel-guide", home_url( '/' ) ),
    );
    if ( ! isset( $fallbacks[ $location ] ) ) {
        return;
    }
    list( $key, $default, $base ) = $fallbacks[ $location ];
    echo '<ul class="tp-footer__links">';
    foreach ( tpm9_link_lines( get_theme_mod( $key, $default ) ) as $link ) {
        $url = tpm9_menu_tour_type_link( tpm9_footer_link_url( $link[1], $base ) );
        if ( null !== $url ) {
            echo '<li><a href="' . esc_url( $url ) . '">' . esc_html( tpm9_menu_label( $link[0], $url ) ) . '</a></li>';
        }
    }
    echo '</ul>';
}

/**
 * Labelled <select> of a taxonomy's terms (slugs as values), used by the hero
 * finder and the archive filter. Prints nothing when the taxonomy is empty.
 *
 * @param array $args { name, taxonomy, label, all, selected, id, class }.
 * @return bool Whether a field was printed.
 */
function tpm9_taxonomy_select( $args ) {
    $args = wp_parse_args( $args, array( 'name' => '', 'taxonomy' => '', 'label' => '', 'all' => '', 'selected' => '', 'id' => '', 'class' => 'tp-field', 'autosubmit' => false ) );
    if ( ! taxonomy_exists( $args['taxonomy'] ) ) {
        return false;
    }
    $terms = get_terms( array( 'taxonomy' => $args['taxonomy'], 'hide_empty' => true, 'orderby' => 'name' ) );
    if ( is_wp_error( $terms ) || ! $terms ) {
        return false;
    }
    $id = $args['id'] ?: 'tp-' . sanitize_key( $args['name'] ) . '-' . wp_unique_id();
    echo '<div class="' . esc_attr( $args['class'] ) . '">';
    echo '<label for="' . esc_attr( $id ) . '">' . esc_html( $args['label'] ) . '</label>';
    echo '<span class="tp-select"><select id="' . esc_attr( $id ) . '" name="' . esc_attr( $args['name'] ) . '"' . ( $args['autosubmit'] ? ' data-autosubmit' : '' ) . '><button type="button"><selectedcontent></selectedcontent></button>';
    echo '<option value="">' . esc_html( $args['all'] ) . '</option>';
    foreach ( $terms as $term ) {
        echo '<option value="' . esc_attr( $term->slug ) . '"' . selected( $args['selected'], $term->slug, false ) . '>' . esc_html( $term->name ) . '</option>';
    }
    echo '</select>' . tpm9_icon( 'chevron', 18 ) . '</span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    return true;
}
