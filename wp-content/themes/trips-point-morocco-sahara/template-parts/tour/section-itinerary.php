<?php
/**
 * Single tour section: itinerary and route map.
 *
 * Markup moved unchanged from single-mde_tour.php. It reads the tour variables that
 * template prepares (passed as $args['ctx']); keep the `tpm92-` classes and ids, which
 * assets/js/tour.js uses.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
if ( empty( $args['ctx'] ) || ! is_array( $args['ctx'] ) ) {
    return;
}
extract( $args['ctx'], EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract -- Variables prepared by single-mde_tour.php.
$has_map = $has_route || $map_images || '' !== $itinerary_map;
if ( $has_itinerary ) : ?>
    <section id="itinerary" class="tpm92-section" aria-labelledby="itinerary-title">
        <div class="tpm92-section-title">
            <h2 id="itinerary-title"<?php if ( $has_map ) : ?> class="screen-reader-text"<?php endif; ?>><?php echo esc_html( get_theme_mod( 'mde_label_itinerary', __( 'Itinerary', 'mde' ) ) ); ?></h2>
            <?php $use_timeline = ! empty( $timeline ); // The timeline replaces the day-by-day list; the list stays only for tours without one. ?>
            <?php if ( ! $use_timeline && count( $itinerary ) > 1 ) : ?>
                <button type="button" class="tp-link" data-itinerary-toggle><?php echo esc_html( get_theme_mod( 'mde_label_expand_all', __( 'Expand all', 'mde' ) ) ); ?></button>
            <?php endif; ?>
        </div>
        <?php if ( $has_map ) : ?>
            <?php get_template_part( 'template-parts/tour-route', null, array( 'stops' => $route_stops, 'images' => $map_images, 'illustrated_map' => $itinerary_map, 'embedded' => true ) ); ?>
        <?php endif; ?>
        <?php if ( $use_timeline ) : ?>
            <div class="tpm92-timeline-wrap">
                <?php
                $timeline_heading = tpm9_mod( 'mde_tour_timeline_heading' );
                $timeline_id = wp_unique_id( 'tpm92-timeline-' );
                ?>
                <div class="tpm92-timeline-summary">
                    <?php if ( '' !== $timeline_heading ) : ?><h3 class="tpm92-timeline-title"><?php echo esc_html( $timeline_heading ); ?></h3><?php endif; ?>
                    <button type="button" class="tpm92-timeline-toggle" aria-expanded="true" aria-controls="<?php echo esc_attr( $timeline_id ); ?>" data-timeline-toggle hidden>
                        <span class="tpm92-timeline-toggle__expand"><?php echo esc_html( tpm9_mod( 'mde_tour_timeline_expand' ) ); ?></span>
                        <span class="tpm92-timeline-toggle__collapse"><?php echo esc_html( tpm9_mod( 'mde_tour_timeline_collapse' ) ); ?></span>
                        <?php echo tpm9_icon( 'chevron', 20, 'tpm92-timeline-toggle__icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </button>
                </div>
                <?php tpm9_render_timeline( $timeline, $timeline_id ); ?>
            </div>
        <?php endif; ?>
        <?php if ( $itinerary && ! $use_timeline ) : ?>
            <ol class="tpm92-itinerary" role="list">
                <?php foreach ( $itinerary as $i => $line ) : ?>
                    <?php
                    $p            = array_map( 'trim', explode( '|', $line, 3 ) );
                    $stay         = $accommodation[ $i + 1 ] ?? array();
                    $stay_text    = $stay['description'] ?? '';
                    $stay_options = tpm9_lines( $stay['options'] ?? '' );
                    ?>
                    <li>
                        <details class="tpm92-day"<?php echo 0 === $i ? ' open' : ''; ?>>
                            <summary>
                                <span class="tpm92-day__marker" aria-hidden="true"></span>
                                <span class="tpm92-day__text">
                                    <strong><?php echo esc_html( '' !== ( $p[0] ?? '' ) ? $p[0] : sprintf( tpm9_format_mod( 'mde_label_day', __( 'Day %d', 'mde' ) ), $i + 1 ) ); ?></strong>
                                    <?php if ( ! empty( $p[2] ) ) : ?><small><?php echo esc_html( $p[2] ); ?></small><?php endif; ?>
                                </span>
                                <?php echo tpm9_icon( 'chevron', 20, 'tpm92-day__icon' ); // phpcs:ignore ?>
                            </summary>
                            <div class="tpm92-day__body">
                                <?php echo wp_kses_post( wpautop( $p[1] ?? '' ) ); ?>
                                <?php if ( '' !== $stay_text || $stay_options ) : ?>
                                    <div class="tpm92-day__accommodation">
                                        <h3><?php echo esc_html( tpm9_mod( 'mde_tour_accommodation_heading' ) ); ?></h3>
                                        <?php echo wp_kses_post( wpautop( esc_html( $stay_text ) ) ); ?>
                                        <?php if ( $stay_options ) : ?>
                                            <ul class="tpm92-day__stays" role="list">
                                                <?php foreach ( $stay_options as $option ) : ?>
                                                    <li><?php echo tpm9_icon( 'tent', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $option ); ?></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </details>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>
<?php endif; ?>
