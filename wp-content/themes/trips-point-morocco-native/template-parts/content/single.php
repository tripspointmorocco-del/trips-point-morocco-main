<?php
/**
 * Single travel-guide post body: header, article, sidebar and related guides.
 *
 * Rendered by single.php and by the Sahara Blocks child theme's blocks.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<main id="primary" tabindex="-1" class="tp-main">
    <?php
    while ( have_posts() ) :
        the_post();
        $tpm9_minutes = max( 1, (int) ceil( str_word_count( wp_strip_all_tags( get_the_content() ) ) / 220 ) );
        $tpm9_cats    = get_the_category();
        $tpm9_cat     = $tpm9_cats ? $tpm9_cats[0] : null;
        $tpm9_wa      = tpm9_whatsapp_chat_url();
        ?>
        <article <?php post_class( 'tp-article' ); ?>>
            <header class="tp-page-header tp-page-header--sand">
                <div class="tp-container tp-container--narrow">
                    <?php
                    tpm9_breadcrumbs( array_filter( array(
                        array( get_theme_mod( 'mde_label_home', __( 'Home', 'trips-point-morocco-native' ) ), tpm9_localized_home_url() ),
                        array( get_theme_mod( 'mde_post_guide_label', __( 'Travel guide', 'trips-point-morocco-native' ) ), tpm9_travel_guide_url() ),
                        $tpm9_cat ? array( $tpm9_cat->name, get_category_link( $tpm9_cat ) ) : null,
                        array( get_the_title(), '' ),
                    ) ) );
                    ?>
                    <h1 class="tp-page-header__title"><?php the_title(); ?></h1>
                    <?php if ( has_excerpt() ) : ?>
                        <p class="tp-page-header__intro"><?php echo esc_html( get_the_excerpt() ); ?></p>
                    <?php endif; ?>
                    <p class="tp-article__meta">
                        <span><?php echo tpm9_icon( 'calendar', 16 ); // phpcs:ignore ?><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time></span>
                        <span><?php echo tpm9_icon( 'clock', 16 ); // phpcs:ignore ?><?php echo esc_html( sprintf( /* translators: %d: minutes */ _n( '%d minute read', '%d minute read', $tpm9_minutes, 'trips-point-morocco-native' ), $tpm9_minutes ) ); ?></span>
                    </p>
                </div>
            </header>

            <?php if ( has_post_thumbnail() ) : ?>
                <figure class="tp-container tp-article__image tp-article__image--wide"><?php the_post_thumbnail( 'mde-hero', array( 'loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async', 'sizes' => '(min-width: 1240px) 1200px, 100vw' ) ); ?></figure>
            <?php endif; ?>

            <div class="tp-container tp-article__layout">
                <div class="tp-prose tp-article__body">
                    <?php
                    the_content();
                    wp_link_pages( array( 'before' => '<nav class="tp-page-links">', 'after' => '</nav>' ) );
                    ?>
                    <?php
                    $tpm9_tags = get_the_tag_list( '<ul class="tp-tags"><li>', '</li><li>', '</li></ul>' );
                    if ( $tpm9_tags && ! is_wp_error( $tpm9_tags ) ) {
                        echo wp_kses_post( $tpm9_tags );
                    }
                    ?>
                </div>
                <aside class="tp-article__aside">
                    <div class="tp-cta-card">
                        <p class="tp-kicker"><?php echo esc_html( get_theme_mod( 'mde_post_sidebar_kicker', __( 'Plan your trip', 'trips-point-morocco-native' ) ) ); ?></p>
                        <h2 class="tp-cta-card__title"><?php echo esc_html( get_theme_mod( 'mde_post_sidebar_title', __( 'Turn this guide into a real itinerary', 'trips-point-morocco-native' ) ) ); ?></h2>
                        <p><?php echo esc_html( get_theme_mod( 'mde_post_sidebar_text', __( 'Compare tours, check durations and ask our team before you book.', 'trips-point-morocco-native' ) ) ); ?></p>
                        <?php echo tpm9_button( get_theme_mod( 'mde_post_sidebar_button_label', __( 'Explore tours', 'trips-point-morocco-native' ) ), tpm9_tours_archive_url(), 'primary', array( 'class' => 'tp-btn--block' ) ); // phpcs:ignore ?>
                        <?php echo tpm9_button( $tpm9_wa ? get_theme_mod( 'mde_post_sidebar_whatsapp_label', __( 'Ask on WhatsApp', 'trips-point-morocco-native' ) ) : get_theme_mod( 'mde_label_contact_team', __( 'Contact us', 'trips-point-morocco-native' ) ), $tpm9_wa ?: tpm9_page_url( 'contact' ), 'outline', array( 'class' => 'tp-btn--block', 'external' => (bool) $tpm9_wa ) ); // phpcs:ignore ?>
                    </div>
                </aside>
            </div>
        </article>

        <?php
        $tpm9_related = get_posts( array(
            'post_type'           => 'post',
            'post_status'         => 'publish',
            'numberposts'         => 3,
            'post__not_in'        => array( get_the_ID() ),
            'category__in'        => wp_list_pluck( $tpm9_cats, 'term_id' ),
            'ignore_sticky_posts' => true,
        ) );
        if ( count( $tpm9_related ) < 3 ) {
            $tpm9_related = array_merge( $tpm9_related, get_posts( array(
                'post_type'           => 'post',
                'post_status'         => 'publish',
                'numberposts'         => 3 - count( $tpm9_related ),
                'post__not_in'        => array_merge( array( get_the_ID() ), wp_list_pluck( $tpm9_related, 'ID' ) ),
                'ignore_sticky_posts' => true,
            ) ) );
        }
        if ( $tpm9_related ) :
            ?>
            <section class="tp-section tp-section--sand" aria-labelledby="tp-related-title">
                <div class="tp-container">
                    <?php
                    tpm9_section_head( array(
                        'kicker' => get_theme_mod( 'mde_post_related_kicker', __( 'Keep planning', 'trips-point-morocco-native' ) ),
                        'title'  => get_theme_mod( 'mde_post_related_title', __( 'More Morocco travel guides', 'trips-point-morocco-native' ) ),
                        'id'     => 'tp-related-title',
                    ) );
                    ?>
                    <div class="tp-grid tp-grid--cards">
                        <?php foreach ( $tpm9_related as $tpm9_post ) : ?>
                            <?php tpm9_post_card( $tpm9_post ); ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <?php if ( comments_open() || get_comments_number() ) : ?>
            <div class="tp-container tp-container--narrow tp-section"><?php comments_template(); ?></div>
        <?php endif; ?>
    <?php endwhile; ?>
</main>
