<?php
/**
 * The Accommodation page in the tour page's design: section tabs, one card per heading and the
 * "stay" card pinned beside them. The wording and photos stay editable in WordPress.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
get_header();
?>
<main id="primary" tabindex="-1" class="tp-main tpm9-stay">
    <?php while ( have_posts() ) : the_post(); ?>
        <?php
        $block_ids = tpm9_stay_gallery_ids( parse_blocks( get_post()->post_content ) );
        if ( $block_ids ) {
            add_filter( 'render_block_core/gallery', '__return_empty_string' ); // Shown above, not twice.
        }
        // Without a Gallery block on the page: camp, caravan and dune photos from the media library.
        $gallery = array_values( array_filter( $block_ids ? $block_ids : array( 221, 223, 220, 224 ), 'wp_attachment_is_image' ) );
        ob_start();
        the_content();
        $stay = tpm9_stay_split( ob_get_clean() );
        $rows = has_block( 'core/table', get_post() ) ? array() : tpm9_ref_comparison_rows();
        if ( $rows ) {
            // A Table block on the page replaces this; these figures are the home page's comparison (Customizer).
            $title = tpm9_mod( 'mde_comparison_title' );
            $cols  = array( get_theme_mod( 'mde_compare_col_1', 'Merzouga' ), get_theme_mod( 'mde_compare_col_2', 'Zagora' ), get_theme_mod( 'mde_compare_col_3', 'Erg Chigaga' ) );
            array_splice( $stay['sections'], 1, 0, array( array(
                'id'    => 'stay-deserts',
                'label' => $title,
                'html'  => '<h2>' . esc_html( $title ) . '</h2>' . tpm9_comparison_table_html( $rows, $cols ),
            ) ) );
        }
        $camp_tour = tpm9_camp_tour(); // Its card replaces the page's own stay card.
        $tabs = array_filter( $stay['sections'], static function ( $s ) { return '' !== $s['label']; } );
        ?>
        <article <?php post_class( 'tpm92-tour tpm92-tour-page' ); ?>>
            <header class="tpm92-head">
                <div class="tp-container">
                    <?php
                    tpm9_breadcrumbs( array(
                        array( get_theme_mod( 'mde_label_home', __( 'Home', 'mde' ) ), tpm9_localized_home_url() ),
                        array( get_the_title(), '' ),
                    ) );
                    ?>
                    <h1 class="tpm92-title"><?php the_title(); ?></h1>
                </div>
            </header>
            <?php get_template_part( 'template-parts/gallery', null, array( 'ids' => $gallery, 'alt' => get_the_title(), 'label' => __( 'Accommodation photos', 'mde' ) ) ); ?>
            <?php if ( count( $tabs ) > 1 ) : ?>
                <nav class="tpm92-tabs" aria-label="<?php esc_attr_e( 'Page sections', 'mde' ); ?>" data-section-nav>
                    <ul class="tp-container">
                        <?php foreach ( $tabs as $s ) : ?>
                            <li><a href="#<?php echo esc_attr( $s['id'] ); ?>"><?php echo esc_html( $s['label'] ); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </nav>
            <?php endif; ?>
            <div class="tp-container tpm92-tour-content">
                <div class="tpm92-layout<?php echo $stay['card'] || $camp_tour ? '' : ' tpm9-stay__single'; ?>">
                    <div class="tpm92-content">
                        <?php foreach ( $stay['sections'] as $s ) : ?>
                            <section class="tpm92-section tp-prose" id="<?php echo esc_attr( $s['id'] ); ?>"><?php echo $s['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The page's own rendered content. ?></section>
                        <?php endforeach; ?>
                    </div>
                    <?php if ( $camp_tour ) : ?>
                        <div class="tpm92-booking-col"><?php get_template_part( 'template-parts/stay-widget', null, array( 'tour' => $camp_tour ) ); ?></div>
                    <?php elseif ( $stay['card'] ) : ?>
                        <div class="tpm92-booking-col tp-prose"><?php echo $stay['card']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The page's own rendered content. ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <?php get_template_part( 'template-parts/gallery-lightbox', null, array( 'ids' => $gallery ) ); ?>
        </article>
    <?php endwhile; ?>
</main>
<?php
get_footer();
