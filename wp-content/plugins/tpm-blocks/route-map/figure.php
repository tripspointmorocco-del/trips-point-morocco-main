<?php
namespace TripsPoint\BlockPack\RouteMap;

defined( 'ABSPATH' ) || exit;

$is_tour = is_singular( TOUR_TYPES );
$logo_id = $is_tour ? (int) get_theme_mod( 'custom_logo' ) : 0;
$points = $map['points'];
$paths = route_paths( $map['days'], $points );
?>
<figure class="tpm-illustrated-route" aria-label="<?php echo esc_attr( copy_text( 'title' ) ); ?>">
    <?php if ( ! $is_tour ) : ?>
        <figcaption class="tpm-route-map-title"><?php echo esc_html( copy_text( 'title' ) ); ?></figcaption>
    <?php endif; ?>
    <div class="tpm-route-map-frame tpm-route-map-<?php echo esc_attr( $map['terrain'] ); ?>">
        <div class="tpm-route-map-key">
            <?php if ( $logo_id ) : ?>
                <?php echo wp_get_attachment_image( $logo_id, 'medium', false, array( 'class' => 'tpm-route-map-logo', 'alt' => '', 'sizes' => '80px' ) ); ?>
            <?php endif; ?>
            <ul aria-label="<?php echo esc_attr( copy_text( 'legend' ) ); ?>">
                <?php foreach ( $map['days'] as $day ) : ?>
                    <li>
                        <svg viewBox="0 0 36 10" width="36" height="10" aria-hidden="true" focusable="false">
                            <path d="M2 5H34" stroke="<?php echo esc_attr( $day['color'] ); ?>" stroke-dasharray="<?php echo esc_attr( $day['dash'] ?: 'none' ); ?>" stroke-width="3" stroke-linecap="round"/>
                        </svg>
                        <?php echo esc_html( $day['label'] ); ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <svg class="tpm-route-map-compass" viewBox="0 0 36 50" width="36" height="50" role="img" aria-label="<?php echo esc_attr( copy_text( 'north' ) ); ?>">
                <text x="18" y="11" text-anchor="middle"><?php echo esc_html( copy_text( 'north_short' ) ); ?></text>
                <circle cx="18" cy="33" r="13" fill="none" stroke="currentColor"/>
                <path d="m18 19 6 22-6-5-6 5Z" fill="currentColor"/>
                <path d="M18 19v17l6 5Z" fill="#b98159"/>
            </svg>
        </div>
        <?php if ( $is_tour ) : ?>
            <div class="tpm-route-map-scroll" role="region" aria-label="<?php echo esc_attr( copy_text( 'title' ) ); ?>" tabindex="0">
        <?php endif; ?>
        <?php // The route list below provides the illustration's text equivalent. ?>
        <svg class="tpm-route-map-art" viewBox="0 0 960 390" aria-hidden="true" focusable="false">
            <?php require __DIR__ . '/terrain.php'; ?>
            <?php foreach ( $map['days'] as $index => $day ) : ?>
                <path d="<?php echo esc_attr( $paths[ $index ] ); ?>" fill="none"
                    stroke="<?php echo esc_attr( $day['color'] ); ?>" stroke-dasharray="<?php echo esc_attr( $day['dash'] ?: 'none' ); ?>"
                    stroke-width="<?php echo $day['dash'] ? '3.5' : '4.5'; ?>" stroke-linecap="round" stroke-linejoin="round"/>
            <?php endforeach; ?>
            <?php foreach ( $points as $point ) : ?>
                <?php
                $x = $point['x'];
                $y = $point['y'];
                $detail = $point['tag'] ?: $point['detail'];
                $label_y = $point['below'] ? $y + 25 : $y - ( $detail ? 31 : 15 );
                $marker_color = match ( $point['role'] ) {
                    'start', 'end' => '#ad382d',
                    'destination' => '#176d6b',
                    default => '#232019',
                };
                ?>
                <circle cx="<?php echo esc_attr( $x ); ?>" cy="<?php echo esc_attr( $y ); ?>" r="<?php echo $point['tag'] ? '8' : '4.5'; ?>"
                    fill="<?php echo esc_attr( $marker_color ); ?>" stroke="#fff1d4" stroke-width="2"/>
                <text class="tpm-route-map-place" x="<?php echo esc_attr( $x ); ?>" y="<?php echo esc_attr( $label_y ); ?>" text-anchor="middle">
                    <?php echo esc_html( $point['name'] ); ?>
                    <?php if ( $detail ) : ?>
                        <tspan class="<?php echo $point['tag'] ? 'tpm-route-map-tag' : 'tpm-route-map-note'; ?>" x="<?php echo esc_attr( $x ); ?>" dy="16">
                            <?php echo esc_html( $detail ); ?>
                        </tspan>
                    <?php endif; ?>
                </text>
            <?php endforeach; ?>
        </svg>
        <?php if ( $is_tour ) : ?>
            </div>
            <p class="tpm-route-map-hint"><?php esc_html_e( 'Scroll sideways to explore the map', 'tpm-blocks' ); ?></p>
        <?php endif; ?>
        <?php if ( $map['summary'] ) : ?>
            <div class="tpm-route-map-summary"><?php echo esc_html( $map['summary'] ); ?></div>
        <?php endif; ?>
    </div>
    <details class="tpm-route-map-stops">
        <summary><?php echo esc_html( copy_text( 'stops' ) ); ?></summary>
        <?php if ( $map['water'] ) : ?>
            <p><?php echo esc_html( $map['water'] ); ?></p>
        <?php endif; ?>
        <dl>
            <?php foreach ( $map['days'] as $day ) : ?>
                <dt><?php echo esc_html( $day['label'] ); ?></dt>
                <dd>
                    <?php if ( $day['description'] ) : ?>
                        <p class="tpm-route-map-day-description"><?php echo esc_html( $day['description'] ); ?></p>
                    <?php endif; ?>
                    <ol>
                        <?php foreach ( $day['stops'] as $stop ) : ?>
                            <?php $place = $points[ $stop ]; ?>
                            <li>
                                <?php echo esc_html( $place['name'] ); ?>
                                <?php if ( $place['tag'] ) : ?>
                                    <small><?php echo esc_html( $place['tag'] ); ?></small>
                                <?php endif; ?>
                                <?php if ( $place['detail'] ) : ?>
                                    <small><?php echo esc_html( $place['detail'] ); ?></small>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </dd>
            <?php endforeach; ?>
        </dl>
    </details>
</figure>
