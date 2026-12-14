<?php get_header(); ?>
<main id="primary" class="tp-main">
    <?php
    if ( is_search() ) {
        /* translators: %s: search query. */
        $tpm_title = sprintf( __( 'Search results for %s', 'mde' ), get_search_query( false ) );
    } elseif ( is_archive() ) {
        $tpm_title = wp_strip_all_tags( get_the_archive_title() );
    } else {
        $tpm_title = get_bloginfo( 'name' );
    }
    tpm9_page_header( array( 'title' => $tpm_title, 'intro' => is_archive() ? get_the_archive_description() : '' ) );
    ?>
    <section class="tp-section tp-section--paper">
        <div class="tp-container">
            <?php if ( have_posts() ) : ?>
                <div class="tp-grid tp-grid--cards">
                <?php while ( have_posts() ) : the_post(); ?>
                    <?php if ( 'mde_tour' === get_post_type() ) { tpm9_tour_card( get_the_ID() ); } else { tpm9_post_card( get_post(), array( 'heading' => 'h2' ) ); } ?>
                <?php endwhile; ?>
                </div>
                <?php tpm9_pagination(); ?>
            <?php else : ?>
                <?php tpm9_empty_state( __( 'Nothing found', 'mde' ), __( 'Try a different search.', 'mde' ) ); get_search_form(); ?>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php get_footer(); ?>
