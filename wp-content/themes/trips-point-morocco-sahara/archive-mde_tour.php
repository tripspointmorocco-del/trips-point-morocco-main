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
// On a term archive the term is the only filter applied to the results (see
// tpm9_archive_filter_query()), so the page shows only that one.
if ( is_tax( 'mde_tour_type' ) ) {
    $tpm9_type        = get_queried_object()->slug;
    $tpm9_destination = '';
} elseif ( is_tax( 'mde_destination' ) ) {
    $tpm9_destination = get_queried_object()->slug;
    $tpm9_type        = '';
}
$tpm9_min_price   = tpm9_price_number( tpm9_get_query_value( 'min_price' ) );
$tpm9_sort        = tpm9_get_tour_sort();
$tpm9_active      = $tpm9_destination || $tpm9_type || $tpm9_min_price > 0 || $tpm9_sort;
$tpm9_reset       = get_post_type_archive_link( 'mde_tour' ) ?: tpm9_tours_archive_url();
$tpm9_found       = (int) $GLOBALS['wp_query']->found_posts;
?>
<main id="primary" tabindex="-1" class="tp-main">
    <?php
    // Photo hero with live totals (inc/catalog.php). Its copy comes from the tour type or
    // destination description, so it is edited under Tours → Tour types / Destinations.
    tpm9_catalog_hero( $tpm9_type, $tpm9_destination );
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
                        <?php
                        // Without other filters a type tab opens the type's own page (/tour-type/…/).
                        $tpm9_href = $tpm9_keep || '' === $tpm9_slug ? '' : tpm9_tour_type_url( $tpm9_slug );
                        if ( '' === $tpm9_href ) {
                            $tpm9_href = add_query_arg( array_filter( $tpm9_keep + array( 'type' => $tpm9_slug ) ), $tpm9_reset );
                        }
                        ?>
                        <a class="tp-tabs__tab" href="<?php echo esc_url( $tpm9_href ); ?>"<?php echo $tpm9_slug === $tpm9_type ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $tpm9_name ); ?></a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>

            <div class="tp-archive-bar">
                <p class="tp-results" role="status">
                    <?php
                    $tpm9_result_label = tpm9_mod( 1 === $tpm9_found ? 'mde_catalog_result_one' : 'mde_catalog_result_many' );
                    echo esc_html( strtr( $tpm9_result_label, array( '{count}' => number_format_i18n( $tpm9_found ) ) ) );
                    ?>
                    <?php if ( $tpm9_active ) : ?>
                        <a class="tp-link" href="<?php echo esc_url( $tpm9_reset ); ?>"><?php echo esc_html( get_theme_mod( 'mde_label_clear_filters', __( 'Clear filters', 'mde' ) ) ); ?></a>
                    <?php endif; ?>
                </p>

                <?php if ( get_theme_mod( 'mde_show_archive_filters', true ) ) : ?>
                    <form class="tp-filter" method="get" action="<?php echo esc_url( $tpm9_reset ); ?>" aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_filter_tours', __( 'Filter tours', 'mde' ) ) ); ?>">
                        <?php if ( $tpm9_type ) : ?>
                            <input type="hidden" name="type" value="<?php echo esc_attr( $tpm9_type ); ?>">
                        <?php endif; ?>
                        <?php if ( $tpm9_min_price > 0 ) : ?>
                            <input type="hidden" name="min_price" value="<?php echo esc_attr( (string) $tpm9_min_price ); ?>">
                        <?php endif; ?>
                        <?php
                        tpm9_taxonomy_select( array(
                            'name'       => 'destination',
                            'taxonomy'   => 'mde_destination',
                            'label'      => get_theme_mod( 'mde_label_filter_destination', __( 'Destination', 'mde' ) ),
                            'all'        => get_theme_mod( 'mde_label_all_destinations', __( 'All destinations', 'mde' ) ),
                            'selected'   => $tpm9_destination,
                            'autosubmit' => true,
                        ) );
                        $tpm9_sorts = array(
                            ''           => get_theme_mod( 'mde_label_sort_recommended', __( 'Recommended', 'mde' ) ),
                            'top_rated'  => get_theme_mod( 'mde_label_sort_top_rated', __( 'Top rated', 'mde' ) ),
                            'price_asc'  => get_theme_mod( 'mde_label_sort_price_asc', __( 'Price: low to high', 'mde' ) ),
                            'price_desc' => get_theme_mod( 'mde_label_sort_price_desc', __( 'Price: high to low', 'mde' ) ),
                            'newest'     => get_theme_mod( 'mde_label_sort_newest', __( 'Newest', 'mde' ) ),
                        );
                        ?>
                        <div class="tp-field">
                            <label for="tp-sort"><?php echo esc_html( get_theme_mod( 'mde_label_sort_by', __( 'Sort by', 'mde' ) ) ); ?></label>
                            <span class="tp-select">
                                <select id="tp-sort" name="sort" data-autosubmit><button type="button"><selectedcontent></selectedcontent></button>
                                    <?php foreach ( $tpm9_sorts as $tpm9_value => $tpm9_label ) : ?>
                                        <option value="<?php echo esc_attr( $tpm9_value ); ?>" <?php selected( $tpm9_sort, $tpm9_value ); ?>><?php echo esc_html( $tpm9_label ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php echo tpm9_icon( 'chevron', 18 ); // phpcs:ignore ?>
                            </span>
                        </div>
                        <noscript><button class="tp-btn tp-btn--dark" type="submit"><span><?php echo esc_html( get_theme_mod( 'mde_label_show_tours', __( 'Show tours', 'mde' ) ) ); ?></span></button></noscript>
                    </form>
                <?php endif; ?>
            </div>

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
    // Closing call to action, shared with the homepage (edited in the same place).
    get_template_part( 'template-parts/home/final' );
    ?>
</main>
<?php
get_footer();
