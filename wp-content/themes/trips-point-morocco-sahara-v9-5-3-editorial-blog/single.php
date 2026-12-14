<?php
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();

while ( have_posts() ) : the_post();
    $plain   = trim( wp_strip_all_tags( strip_shortcodes( get_the_content() ) ) );
    $words   = str_word_count( html_entity_decode( $plain, ENT_QUOTES, 'UTF-8' ) );
    $minutes = max( 1, (int) ceil( $words / 220 ) );
    $cats    = get_the_category();
    $cat     = $cats ? $cats[0] : null;
    $posts_page = (int) get_option( 'page_for_posts' );
    $blog_url   = $posts_page ? get_permalink( $posts_page ) : home_url( '/travel-guide/' );
    $excerpt = has_excerpt() ? trim( get_the_excerpt() ) : wp_trim_words( $plain, 34, '…' );
    $author_id = (int) get_the_author_meta( 'ID' );
    $author_name = get_the_author();
    $tours_url = function_exists( 'tpm9_tours_archive_url' ) ? tpm9_tours_archive_url() : home_url( '/tours/' );
    $wa_url = function_exists( 'tpm9_whatsapp_url' ) ? tpm9_whatsapp_url() : home_url( '/contact/' );
?>
<div class="tpm953-reading-progress" aria-hidden="true"><span></span></div>
<main id="primary" class="tpm953-guide">
    <article <?php post_class( 'tpm953-guide-article' ); ?>>
        <header class="tpm953-guide-hero <?php echo has_post_thumbnail() ? 'has-media' : 'no-media'; ?>">
            <?php if ( has_post_thumbnail() ) : ?>
                <div class="tpm953-guide-hero-media">
                    <?php the_post_thumbnail( 'full', array( 'loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async' ) ); ?>
                    <span class="tpm953-guide-hero-shade" aria-hidden="true"></span>
                </div>
            <?php endif; ?>
            <div class="mde-ref-container tpm953-guide-hero-copy">
                <nav class="tpm953-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'mde' ); ?></a>
                    <span>›</span>
                    <a href="<?php echo esc_url( $blog_url ); ?>"><?php esc_html_e( 'Travel Guide', 'mde' ); ?></a>
                    <?php if ( $cat ) : ?><span>›</span><a href="<?php echo esc_url( get_category_link( $cat ) ); ?>"><?php echo esc_html( $cat->name ); ?></a><?php endif; ?>
                </nav>
                <p class="tpm953-guide-kicker"><?php echo esc_html( $cat ? $cat->name : __( 'Morocco Travel Guide', 'mde' ) ); ?></p>
                <h1><?php the_title(); ?></h1>
                <?php if ( $excerpt ) : ?><p class="tpm953-guide-deck"><?php echo esc_html( $excerpt ); ?></p><?php endif; ?>
                <div class="tpm953-author-row">
                    <span class="tpm953-author-avatar"><?php echo get_avatar( $author_id, 52 ); ?></span>
                    <span><strong><?php echo esc_html( $author_name ); ?></strong><small><?php echo esc_html( get_the_date( 'F Y' ) ); ?> · <?php echo esc_html( sprintf( _n( '%d min read', '%d min read', $minutes, 'mde' ), $minutes ) ); ?></small></span>
                </div>
            </div>
        </header>

        <div class="mde-ref-container tpm953-guide-shell">
            <aside class="tpm953-desktop-toc" aria-label="Article contents">
                <p><?php esc_html_e( 'Contents', 'mde' ); ?></p>
                <nav data-tpm953-toc-desktop></nav>
            </aside>

            <div class="tpm953-guide-main">
                <?php if ( $excerpt ) : ?>
                    <section class="tpm953-quick-answer" aria-label="Quick answer">
                        <span><?php esc_html_e( 'Quick answer', 'mde' ); ?></span>
                        <p><?php echo esc_html( $excerpt ); ?></p>
                    </section>
                <?php endif; ?>

                <div class="tpm953-guide-prose" data-tpm953-article-content>
                    <?php the_content(); ?>
                    <?php wp_link_pages(); ?>
                </div>

                <section class="tpm953-end-cta">
                    <div class="tpm953-end-cta-top">
                        <p><?php esc_html_e( 'Ready to experience Morocco?', 'mde' ); ?></p>
                        <h2><?php esc_html_e( 'Turn the guide into a real journey.', 'mde' ); ?></h2>
                        <span><?php esc_html_e( 'Compare routes, dates and tour styles, then book directly with the local team.', 'mde' ); ?></span>
                    </div>
                    <div class="tpm953-end-cta-actions">
                        <a class="is-red" href="<?php echo esc_url( $tours_url ); ?>"><?php esc_html_e( 'Browse Desert Tours', 'mde' ); ?> →</a>
                        <a class="is-navy" href="<?php echo esc_url( add_query_arg( 'tour_type', 'trekking', $tours_url ) ); ?>"><?php esc_html_e( 'Browse Trekking', 'mde' ); ?> →</a>
                        <a class="is-orange" href="<?php echo esc_url( add_query_arg( 'tour_type', 'day-trip', $tours_url ) ); ?>"><?php esc_html_e( 'Browse Day Trips', 'mde' ); ?> →</a>
                    </div>
                </section>
            </div>
        </div>

        <?php
        $rel = new WP_Query( array(
            'post_type'           => 'post',
            'post_status'         => 'publish',
            'posts_per_page'      => 3,
            'post__not_in'        => array( get_the_ID() ),
            'ignore_sticky_posts' => true,
            'category__in'        => $cat ? array( $cat->term_id ) : array(),
        ) );
        if ( ! $rel->have_posts() ) {
            $rel = new WP_Query( array(
                'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 3,
                'post__not_in' => array( get_the_ID() ), 'ignore_sticky_posts' => true,
            ) );
        }
        if ( $rel->have_posts() ) : ?>
            <section class="tpm953-related">
                <div class="mde-ref-container">
                    <p class="tpm953-guide-kicker"><?php esc_html_e( 'Keep planning', 'mde' ); ?></p>
                    <h2><?php esc_html_e( 'More Morocco travel guides', 'mde' ); ?></h2>
                    <div class="tpm953-related-grid">
                        <?php while ( $rel->have_posts() ) : $rel->the_post(); ?>
                            <article>
                                <a class="tpm953-related-media" href="<?php the_permalink(); ?>">
                                    <?php if ( has_post_thumbnail() ) the_post_thumbnail( 'medium_large', array( 'loading' => 'lazy', 'decoding' => 'async' ) ); ?>
                                </a>
                                <div><small><?php $rc = get_the_category(); echo esc_html( $rc ? $rc[0]->name : __( 'Morocco Travel', 'mde' ) ); ?></small><h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3></div>
                            </article>
                        <?php endwhile; wp_reset_postdata(); ?>
                    </div>
                </div>
            </section>
        <?php endif; ?>
    </article>
</main>

<div class="tpm953-mobile-contents" data-tpm953-mobile-contents aria-label="Article section navigation">
    <div data-tpm953-toc-mobile></div>
</div>

<a class="tpm953-blog-whatsapp" href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener" aria-label="<?php esc_attr_e( 'Ask on WhatsApp', 'mde' ); ?>"><span>☎</span></a>
<?php endwhile; get_footer(); ?>
