<?php
/**
 * Homepage section: featured tours with tour-type tabs.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$tpm9_archive = tpm9_tours_archive_url();
$tpm9_terms   = taxonomy_exists( 'mde_tour_type' ) ? get_terms( array( 'taxonomy' => 'mde_tour_type', 'hide_empty' => true ) ) : array();
if ( is_wp_error( $tpm9_terms ) ) {
    $tpm9_terms = array();
}
$tpm9_order = array( 'private-desert-tours' => 10, 'shared-desert-tours' => 20, 'private-day-trips' => 30, 'shared-day-trips' => 40, 'day-trips' => 45, 'trekking' => 50 );
usort( $tpm9_terms, static function ( $a, $b ) use ( $tpm9_order ) {
    return ( $tpm9_order[ $a->slug ] ?? 999 ) <=> ( $tpm9_order[ $b->slug ] ?? 999 ) ?: strcmp( $a->name, $b->name );
} );
$tpm9_tabs     = array_slice( $tpm9_terms, 0, 6 );
$tpm9_per_tab  = isset( $args['count'] ) ? max( 1, min( 12, absint( $args['count'] ) ) ) : tpm9_display_count( 'mde_home_tour_count', 3 );
$tpm9_inner    = ! empty( $args['inner_only'] );
$tpm9_override = trim( (string) get_theme_mod( 'mde_tours_discover_label', '' ) );
$tpm9_format   = trim( (string) get_theme_mod( 'mde_label_discover_all' ) ) ?: __( 'See all %s', 'mde' ); /* translators: %s: tour type name. */
$tpm9_base     = array(
    'post_type'      => 'mde_tour',
    'post_status'    => 'publish',
    'posts_per_page' => $tpm9_per_tab,
    'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC', 'ID' => 'DESC' ),
    'no_found_rows'  => true,
    'fields'         => 'ids',
);
$tpm9_ids = array();
if ( post_type_exists( 'mde_tour' ) ) {
    if ( $tpm9_tabs ) {
        foreach ( $tpm9_tabs as $tpm9_term ) {
            $tpm9_ids = array_merge( $tpm9_ids, get_posts( $tpm9_base + array( 'tax_query' => array( array( 'taxonomy' => 'mde_tour_type', 'terms' => $tpm9_term->term_id, 'include_children' => false ) ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
        }
        $tpm9_ids = array_values( array_unique( $tpm9_ids ) );
    } else {
        $tpm9_ids = get_posts( $tpm9_base );
    }
}
$tpm9_label_for = static function ( $term ) use ( $tpm9_override, $tpm9_format ) {
    return '' !== $tpm9_override ? $tpm9_override : strtr( $tpm9_format, array( '%s' => $term->name, '%1$s' => $term->name, '%%' => '%' ) );
};
$tpm9_first   = $tpm9_tabs ? $tpm9_tabs[0] : null;
$tpm9_discover_url = static function ( $term ) use ( $tpm9_archive ) {
    $custom = tpm9_clean_destination( get_term_meta( $term->term_id, 'tpm_discover_url', true ) );
    return $custom ?: ( tpm9_tour_type_url( $term->slug ) ?: add_query_arg( 'type', $term->slug, $tpm9_archive ) );
};
$tpm9_all_url = $tpm9_first ? $tpm9_discover_url( $tpm9_first ) : $tpm9_archive;
$tpm9_all_lbl = $tpm9_first ? $tpm9_label_for( $tpm9_first ) : ( $tpm9_override ?: get_theme_mod( 'mde_label_discover_all_tours', __( 'See all tours', 'mde' ) ) );

if ( ! $tpm9_ids && ! current_user_can( 'edit_posts' ) ) {
    return;
}
?>
<?php if ( ! $tpm9_inner ) : ?>
<section data-tpm9-part="tours" class="tp-section tp-section--paper" id="tours" aria-labelledby="tp-tours-title">
    <div class="tp-container">
        <?php
        tpm9_section_head( array(
            'kicker' => tpm9_mod( 'mde_tours_kicker' ),
            'title'  => tpm9_mod( 'mde_tours_title' ),
            'intro'  => tpm9_mod( 'mde_tours_intro' ),
            'id'     => 'tp-tours-title',
        ) );
        $tpm9_glance = trim( (string) get_theme_mod( 'mde_glance_text', '' ) );
        if ( $tpm9_glance && get_theme_mod( 'mde_show_glance', true ) ) :
            ?>
            <div class="tp-note"><?php echo wp_kses_post( wpautop( $tpm9_glance ) ); ?></div>
        <?php endif; ?>
<?php endif; ?>

        <?php if ( count( $tpm9_tabs ) > 1 && $tpm9_ids ) : ?>
            <div class="tp-tabs" role="group" aria-label="<?php echo esc_attr( get_theme_mod( 'mde_label_filter_type', __( 'Tour type', 'mde' ) ) ); ?>" data-tour-filter>
                <?php foreach ( $tpm9_tabs as $tpm9_i => $tpm9_term ) : ?>
                    <button type="button" class="tp-tabs__tab" aria-pressed="<?php echo 0 === $tpm9_i ? 'true' : 'false'; ?>" data-filter="<?php echo esc_attr( $tpm9_term->slug ); ?>" data-archive-url="<?php echo esc_url( $tpm9_discover_url( $tpm9_term ) ); ?>" data-archive-label="<?php echo esc_attr( $tpm9_label_for( $tpm9_term ) ); ?>"><?php echo esc_html( $tpm9_term->name ); ?></button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ( $tpm9_ids ) : ?>
            <div class="tp-grid tp-grid--cards" data-tour-grid data-per-tab="<?php echo esc_attr( (string) $tpm9_per_tab ); ?>" data-initial-filter="<?php echo esc_attr( $tpm9_first ? $tpm9_first->slug : 'all' ); ?>" data-reveal-group aria-live="polite">
                <?php foreach ( $tpm9_ids as $tpm9_id ) : ?>
                    <?php
                    $tpm9_card_terms = get_the_terms( $tpm9_id, 'mde_tour_type' );
                    $tpm9_slugs      = $tpm9_card_terms && ! is_wp_error( $tpm9_card_terms ) ? wp_list_pluck( $tpm9_card_terms, 'slug' ) : array();
                    ?>
                    <div class="tp-grid__item" data-types="<?php echo esc_attr( implode( ' ', $tpm9_slugs ) ); ?>"><?php tpm9_tour_card( $tpm9_id ); ?></div>
                <?php endforeach; ?>
            </div>
            <div class="tp-section__actions">
                <?php echo tpm9_button( $tpm9_all_lbl, $tpm9_all_url, 'dark', array( 'icon' => 'arrow-right', 'attrs' => array( 'data-tour-discover' => true ) ) ); // phpcs:ignore ?>
                <?php echo tpm9_button( get_theme_mod( 'mde_tours_request_label', __( 'Ask for a custom itinerary', 'mde' ) ), get_theme_mod( 'mde_tours_request_url' ) ?: tpm9_whatsapp_url(), 'outline' ); // phpcs:ignore ?>
            </div>
        <?php else : ?>
            <?php tpm9_empty_state( tpm9_mod( 'mde_tours_empty_title' ), tpm9_mod( 'mde_tours_empty_text' ), admin_url( 'post-new.php?post_type=mde_tour' ), get_theme_mod( 'mde_tours_empty_button', __( 'Add a tour', 'mde' ) ) ); ?>
        <?php endif; ?>
<?php if ( ! $tpm9_inner ) : ?>
    </div>
</section>
<?php endif; ?>
