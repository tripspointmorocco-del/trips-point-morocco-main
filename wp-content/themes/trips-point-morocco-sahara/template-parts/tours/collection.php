<?php
/**
 * Tour cards for editorial collection pages and the inactive shop.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) || ! post_type_exists( 'mde_tour' ) ) {
    return;
}

$tpm9_types = array_filter( array_map( 'sanitize_title', (array) get_post_meta( get_the_ID(), '_tpm9_collection_types', true ) ) );
$tpm9_query = array(
    'post_type'        => 'mde_tour',
    'post_status'      => 'publish',
    'has_password'     => false,
    'posts_per_page'   => ! empty( $args['showcase'] ) ? 3 : -1,
    'fields'           => 'ids',
    'orderby'          => array( 'menu_order' => 'ASC', 'title' => 'ASC', 'ID' => 'ASC' ),
    'suppress_filters' => false,
);
if ( $tpm9_types && taxonomy_exists( 'mde_tour_type' ) ) {
    $tpm9_query['tax_query'] = array( array(
        'taxonomy' => 'mde_tour_type',
        'field'    => 'slug',
        'terms'    => $tpm9_types,
    ) );
}
$tpm9_tours = get_posts( $tpm9_query );
if ( ! $tpm9_tours ) {
    return;
}
?>
<section class="tp-section tp-section--sand" aria-labelledby="tp-tour-collection-title">
    <div class="tp-container">
        <?php tpm9_section_head( array( 'title' => tpm9_mod( 'mde_catalog_collection_title' ), 'id' => 'tp-tour-collection-title' ) ); ?>
        <div class="tp-grid tp-grid--cards">
            <?php foreach ( array_slice( $tpm9_tours, 0, 12 ) as $tpm9_tour ) : ?>
                <?php tpm9_tour_card( $tpm9_tour ); ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php
if ( empty( $args['showcase'] ) ) {
    get_template_part( 'template-parts/tours/category', null, array(
        'ids'        => array_slice( $tpm9_tours, 0, 12 ),
        'review_ids' => $tpm9_tours,
        'label'      => get_the_title(),
    ) );
}
