<?php
/**
 * Tours archive body with destination, type and sort filters.
 *
 * Rendered by archive-tour.php and by the Sahara Blocks child theme's blocks.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$tpm_native_archive_term = is_tax() ? get_queried_object() : null;
$tpm9_destination = sanitize_title( tpm9_get_query_value( 'destination' ) );
$tpm9_duration    = sanitize_title( tpm9_get_query_value( 'duration' ) );
$tpm9_type        = sanitize_title( tpm9_get_query_value( 'type' ) );
$tpm9_min_price   = tpm9_price_number( tpm9_get_query_value( 'min_price' ) );
$tpm9_sort        = tpm9_get_tour_sort();
if ( $tpm_native_archive_term instanceof WP_Term ) {
    if ( 'mde_destination' === $tpm_native_archive_term->taxonomy ) {
        $tpm9_destination = $tpm_native_archive_term->slug;
    } elseif ( 'mde_tour_type' === $tpm_native_archive_term->taxonomy ) {
        $tpm9_type = $tpm_native_archive_term->slug;
    } elseif ( 'tour_duration' === $tpm_native_archive_term->taxonomy ) {
        $tpm9_duration = $tpm_native_archive_term->slug;
    }
}
$tpm_native_archive_title = $tpm_native_archive_term instanceof WP_Term ? $tpm_native_archive_term->name : get_theme_mod( 'mde_tour_archive_title', __( 'Tours and experiences', 'trips-point-morocco-native' ) );
$tpm9_active      = $tpm9_destination || $tpm9_duration || $tpm9_type || $tpm9_min_price > 0 || $tpm9_sort;
$tpm9_reset       = get_post_type_archive_link( 'tour' ) ?: tpm9_tours_archive_url();
$tpm9_found       = (int) $GLOBALS['wp_query']->found_posts;
?>
<main id="primary" tabindex="-1" class="tp-main">
    <?php
    tpm9_page_header( array(
        'kicker' => get_theme_mod( 'mde_tour_archive_kicker', __( 'Explore Morocco', 'trips-point-morocco-native' ) ),
        'title'  => $tpm_native_archive_title,
        'intro'  => $tpm_native_archive_term instanceof WP_Term && $tpm_native_archive_term->description ? $tpm_native_archive_term->description : get_theme_mod( 'mde_tour_archive_intro', __( 'Filter by destination, travel style, or duration, then open a tour to send an inquiry.', 'trips-point-morocco-native' ) ),
        'crumbs' => array(
            array( get_theme_mod( 'mde_label_home', __( 'Home', 'trips-point-morocco-native' ) ), tpm9_localized_home_url() ),
            array( $tpm_native_archive_title, '' ),
        ),
    ) );
    ?>
    <section class="tp-section tp-section--paper tp-section--tight">
        <div class="tp-container">
            <?php
            $tpm9_types = get_theme_mod( 'mde_show_archive_filters', true ) && taxonomy_exists( 'mde_tour_type' )
                ? get_terms( array( 'taxonomy' => 'mde_tour_type', 'hide_empty' => true, 'orderby' => 'name' ) )
                : array();
            if ( $tpm9_types && ! is_wp_error( $tpm9_types ) ) :
                // Tab links keep the other filters (destination, sort) and drop paging.
                $tpm9_keep = array_filter( array( 'destination' => $tpm9_destination, 'duration' => $tpm9_duration, 'sort' => $tpm9_sort, 'min_price' => $tpm9_min_price ?: '' ) );
                $tpm9_tabs = array( '' => get_theme_mod( 'mde_label_filter_all', __( 'All', 'trips-point-morocco-native' ) ) );
                foreach ( $tpm9_types as $tpm9_term ) {
                    $tpm9_tabs[ $tpm9_term->slug ] = $tpm9_term->name;
                }
                ?>
                <nav class="tp-tabs tp-tabs--archive" aria-label="<?php echo esc_attr( get_theme_mod( 'mde_label_filter_type', __( 'Tour type', 'trips-point-morocco-native' ) ) ); ?>">
                    <?php foreach ( $tpm9_tabs as $tpm9_slug => $tpm9_name ) : ?>
                        <a class="tp-tabs__tab" href="<?php echo esc_url( add_query_arg( array_filter( $tpm9_keep + array( 'type' => $tpm9_slug ) ), $tpm9_reset ) ); ?>"<?php echo $tpm9_slug === $tpm9_type ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $tpm9_name ); ?></a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>

            <div class="tp-archive-bar">
                <p class="tp-results" role="status">
                    <?php
                    /* translators: %s: number of tours. */
                    echo esc_html( sprintf( _n( '%s tour', '%s tours', $tpm9_found, 'trips-point-morocco-native' ), number_format_i18n( $tpm9_found ) ) );
                    ?>
                    <?php if ( $tpm9_active ) : ?>
                        <a class="tp-link" href="<?php echo esc_url( $tpm9_reset ); ?>"><?php echo esc_html( get_theme_mod( 'mde_label_clear_filters', __( 'Clear filters', 'trips-point-morocco-native' ) ) ); ?></a>
                    <?php endif; ?>
                </p>

                <?php if ( get_theme_mod( 'mde_show_archive_filters', true ) ) : ?>
                    <form class="tp-filter" method="get" action="<?php echo esc_url( $tpm9_reset ); ?>" aria-label="<?php echo esc_attr( get_theme_mod( 'mde_ui_filter_tours', __( 'Filter tours', 'trips-point-morocco-native' ) ) ); ?>">
                        <?php if ( ! get_option( 'permalink_structure' ) ) : ?>
                            <input type="hidden" name="post_type" value="tour">
                        <?php endif; ?>
                        <?php if ( $tpm9_type ) : ?>
                            <input type="hidden" name="type" value="<?php echo esc_attr( $tpm9_type ); ?>">
                        <?php endif; ?>
                        <?php
                        tpm9_taxonomy_select( array(
                            'name'       => 'destination',
                            'taxonomy'   => 'mde_destination',
                            'label'      => get_theme_mod( 'mde_label_filter_destination', __( 'Destination', 'trips-point-morocco-native' ) ),
                            'all'        => get_theme_mod( 'mde_label_all_destinations', __( 'All destinations', 'trips-point-morocco-native' ) ),
                            'selected'   => $tpm9_destination,
                            'autosubmit' => true,
                        ) );
                        tpm9_taxonomy_select( array(
                            'name'       => 'duration',
                            'taxonomy'   => 'tour_duration',
                            'label'      => get_theme_mod( 'mde_filter_duration', __( 'Duration', 'trips-point-morocco-native' ) ),
                            'all'        => get_theme_mod( 'mde_filter_all_durations', __( 'Any duration', 'trips-point-morocco-native' ) ),
                            'selected'   => $tpm9_duration,
                            'autosubmit' => true,
                        ) );
                        $tpm9_sorts = array(
                            ''           => get_theme_mod( 'mde_label_sort_recommended', __( 'Recommended', 'trips-point-morocco-native' ) ),
                            'top_rated'  => get_theme_mod( 'mde_label_sort_top_rated', __( 'Top rated', 'trips-point-morocco-native' ) ),
                            'price_asc'  => get_theme_mod( 'mde_label_sort_price_asc', __( 'Price: low to high', 'trips-point-morocco-native' ) ),
                            'price_desc' => get_theme_mod( 'mde_label_sort_price_desc', __( 'Price: high to low', 'trips-point-morocco-native' ) ),
                            'newest'     => get_theme_mod( 'mde_label_sort_newest', __( 'Newest', 'trips-point-morocco-native' ) ),
                        );
                        ?>
                        <div class="tp-field">
                            <label for="tp-sort"><?php echo esc_html( get_theme_mod( 'mde_label_sort_by', __( 'Sort by', 'trips-point-morocco-native' ) ) ); ?></label>
                            <span class="tp-select">
                                <select id="tp-sort" name="sort" data-autosubmit>
                                    <?php foreach ( $tpm9_sorts as $tpm9_value => $tpm9_label ) : ?>
                                        <option value="<?php echo esc_attr( $tpm9_value ); ?>" <?php selected( $tpm9_sort, $tpm9_value ); ?>><?php echo esc_html( $tpm9_label ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php echo tpm9_icon( 'chevron', 18 ); // phpcs:ignore ?>
                            </span>
                        </div>
                        <button class="tp-btn tp-btn--dark tp-filter-submit" type="submit"><span><?php echo esc_html( get_theme_mod( 'mde_filter_submit', __( 'Apply filters', 'trips-point-morocco-native' ) ) ); ?></span></button>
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
                <?php tpm9_empty_state( get_theme_mod( 'mde_label_no_tours', __( 'No tours match these filters', 'trips-point-morocco-native' ) ), get_theme_mod( 'mde_label_no_tours_hint', __( 'Remove a filter to see more tours.', 'trips-point-morocco-native' ) ), $tpm9_active ? $tpm9_reset : '', get_theme_mod( 'mde_label_clear_filters', __( 'Clear filters', 'trips-point-morocco-native' ) ) ); ?>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php
