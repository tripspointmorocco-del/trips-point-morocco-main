<?php
/**
 * Tours archive with destination, type and sort filters.
 *
 * Filtering runs in tpm9_archive_filter_query() (inc/template-filters.php).
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
get_header();

$tpm9_destination = sanitize_title( tpm9_get_query_value( 'destination' ) );
$tpm9_type        = sanitize_title( tpm9_get_query_value( 'type' ) );
if ( is_tax( 'mde_tour_type' ) ) {
    $tpm9_type = get_queried_object()->slug;
} elseif ( is_tax( 'mde_destination' ) ) {
    $tpm9_destination = get_queried_object()->slug;
}
$tpm9_min_price   = tpm9_price_number( tpm9_get_query_value( 'min_price' ) );
$tpm9_sort        = tpm9_get_tour_sort();
$tpm9_active      = $tpm9_destination || $tpm9_type || $tpm9_min_price > 0 || $tpm9_sort;
$tpm9_reset       = get_post_type_archive_link( 'mde_tour' ) ?: tpm9_tours_archive_url();
?>
<main id="primary" tabindex="-1" class="tp-main">
    <?php
    tpm_catalog_hero( $tpm9_type, $tpm9_destination );
    get_template_part( 'template-parts/home/trust' );
    ?>
    <section id="tour-results" class="tp-section tp-section--paper tp-section--tight">
        <div class="tp-container">
            <?php
            $tpm9_types = get_theme_mod( 'mde_show_archive_filters', true ) && taxonomy_exists( 'mde_tour_type' )
                ? get_terms( array( 'taxonomy' => 'mde_tour_type', 'hide_empty' => true, 'orderby' => 'name' ) )
                : array();
            if ( $tpm9_types && ! is_wp_error( $tpm9_types ) ) :
                // Tab links keep the other filters (destination, sort) and drop paging.
                $tpm9_keep = array_filter( array( 'destination' => $tpm9_destination, 'sort' => $tpm9_sort, 'min_price' => $tpm9_min_price ?: '' ) );
                $tpm9_tabs = array( '' => get_theme_mod( 'mde_label_filter_all', __( 'All', 'mde' ) ) );
                foreach ( $tpm9_types as $tpm9_term ) {
                    $tpm9_tabs[ $tpm9_term->slug ] = $tpm9_term->name;
                }
                ?>
                <nav class="tp-tabs tp-tabs--archive" aria-label="<?php echo esc_attr( get_theme_mod( 'mde_label_filter_type', __( 'Tour type', 'mde' ) ) ); ?>">
                    <?php foreach ( $tpm9_tabs as $tpm9_slug => $tpm9_name ) : ?>
                        <a class="tp-tabs__tab" href="<?php echo esc_url( add_query_arg( array_filter( $tpm9_keep + array( 'type' => $tpm9_slug ) ), $tpm9_reset ) ); ?>"<?php echo $tpm9_slug === $tpm9_type ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $tpm9_name ); ?></a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>

            <?php if ( have_posts() ) : ?>
                <div class="tp-grid tp-grid--cards" data-reveal-group>
                    <?php
                    while ( have_posts() ) :
                        the_post();
                        tpm9_tour_card( get_the_ID(), array( 'heading' => 'h2' ) );
                    endwhile;
                    ?>
                </div>
                <?php tpm9_pagination(); ?>
            <?php else : ?>
                <?php tpm9_empty_state( get_theme_mod( 'mde_label_no_tours', __( 'No tours match these filters', 'mde' ) ), get_theme_mod( 'mde_label_no_tours_hint', __( 'Remove a filter to see more tours.', 'mde' ) ), $tpm9_active ? $tpm9_reset : '', get_theme_mod( 'mde_label_clear_filters', __( 'Clear filters', 'mde' ) ) ); ?>
            <?php endif; ?>
        </div>
    </section>
    <?php
    get_template_part( 'template-parts/tours/category', null, array(
        'filters' => array( 'mde_tour_type' => $tpm9_type, 'mde_destination' => $tpm9_destination ),
    ) );
    ?>
</main>
<?php
get_footer();
