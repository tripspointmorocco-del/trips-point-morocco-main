<?php
namespace TripsPoint\BlockPack\RouteMap;

defined( 'ABSPATH' ) || exit;

const BLOCK = 'tpm/route-map';
const STYLE = 'tpm-illustrated-route';
const TOUR_TYPES = array( 'mde_tour', 'tour' );
const SAMPLE_SLUG = 'private-3-day-merzouga';
const SAMPLE_TITLE = 'Private 3-Day Marrakech to Merzouga Desert Tour';
const DASHES = array( 'solid' => '', 'dashed' => '9 7', 'dotted' => '1 7', 'dash-dot' => '11 6 1 6' );

function copy_fields() {
    return array(
        'title'       => array( __( 'Illustrated map heading', 'tpm-blocks' ), __( 'Illustrated route map', 'tpm-blocks' ) ),
        'scroll_hint' => array( __( 'Mobile map scrolling hint', 'tpm-blocks' ), __( 'Scroll sideways to explore the map', 'tpm-blocks' ) ),
        'legend'      => array( __( 'Map legend screen reader label', 'tpm-blocks' ), __( 'Map legend', 'tpm-blocks' ) ),
        'north'       => array( __( 'Compass screen reader label', 'tpm-blocks' ), __( 'North', 'tpm-blocks' ) ),
        'north_short' => array( __( 'Compass letter for north', 'tpm-blocks' ), __( 'N', 'tpm-blocks' ) ),
        'stops'       => array( __( 'Stops by day toggle', 'tpm-blocks' ), __( 'Stops by day', 'tpm-blocks' ) ),
        'day'         => array( __( 'Fallback day label ({count} = day number)', 'tpm-blocks' ), __( 'Day {count}', 'tpm-blocks' ) ),
        'start'       => array( __( 'Start marker', 'tpm-blocks' ), __( 'START', 'tpm-blocks' ) ),
        'start_end'   => array( __( 'Combined start and end marker', 'tpm-blocks' ), __( 'START · END', 'tpm-blocks' ) ),
        'end'         => array( __( 'End marker', 'tpm-blocks' ), __( 'END', 'tpm-blocks' ) ),
        'destination' => array( __( 'Fallback destination marker', 'tpm-blocks' ), __( 'DESTINATION', 'tpm-blocks' ) ),
    );
}

function copy_text( $key, $tokens = array() ) {
    list( , $default ) = copy_fields()[ $key ];
    $text = (string) get_theme_mod( 'mde_route_map_' . $key, null );
    return strtr( '' === $text ? $default : $text, $tokens );
}

function sample() {
    static $route;
    if ( null === $route ) {
        $route = json_decode( file_get_contents( __DIR__ . '/merzouga.json' ), true );
    }
    return $route;
}

add_action( 'init', static function () {
    wp_register_style( STYLE, plugins_url( 'style.css', __FILE__ ), array(), '1.0.5' );
    register_block_type( __DIR__, array(
        'render_callback' => static fn( $attributes ) => render( $attributes['route'] ?? array() ),
    ) );
    wp_add_inline_script( 'tpm-route-map-editor-script', 'window.tpmMerzougaRoute = ' . wp_json_encode(
        sample(),
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) . ';', 'before' );
    add_shortcode( 'route_map', __NAMESPACE__ . '\\shortcode' );
} );

function is_sample( $post ) {
    return $post && (
        in_array( $post->post_name, array( SAMPLE_SLUG, sanitize_title( SAMPLE_TITLE ) ), true )
        || SAMPLE_TITLE === $post->post_title
    );
}

function tour_by_slug( $slug ) {
    if ( '' === $slug ) {
        return null;
    }
    $query = array( 'post_type' => TOUR_TYPES, 'post_status' => 'publish', 'posts_per_page' => 1 );
    $posts = get_posts( array_merge( $query, array( 'name' => $slug ) ) );
    if ( $posts ) {
        return reset( $posts );
    }
    if ( SAMPLE_SLUG === $slug ) {
        return tour_by_slug( sanitize_title( SAMPLE_TITLE ) )
            ?: ( get_posts( array_merge( $query, array( 'title' => SAMPLE_TITLE ) ) )[0] ?? null );
    }
    return null;
}

// Read the tour's saved block without applying content filters or expanding shortcodes.
function find_route_block( $blocks ) {
    foreach ( $blocks as $block ) {
        if ( BLOCK === $block['blockName'] ) {
            return $block;
        }
        $nested = find_route_block( $block['innerBlocks'] );
        if ( $nested ) {
            return $nested;
        }
    }
    return null;
}

function shortcode( $attributes ) {
    $attributes = shortcode_atts( array( 'tour' => '' ), $attributes, 'route_map' );
    $slug = sanitize_title( $attributes['tour'] );
    $post = $attributes['tour'] ? tour_by_slug( $slug ) : get_post();

    if ( ! $post || ! in_array( $post->post_type, TOUR_TYPES, true )
        || post_password_required( $post )
        || ( ! is_post_publicly_viewable( $post ) && ! current_user_can( 'read_post', $post->ID ) ) ) {
        return '';
    }
    $block = find_route_block( parse_blocks( $post->post_content ) );
    return render( $block ? ( $block['attrs']['route'] ?? array() ) : ( is_sample( $post ) ? sample() : array() ) );
}

// Give the existing Merzouga tour a map before an editor saves its own copy.
add_filter( 'the_content', static function ( $content ) {
    if ( ! is_singular( TOUR_TYPES ) || ! in_the_loop() || ! is_main_query() ) {
        return $content;
    }
    $post = get_post();
    if ( ! is_sample( $post ) || (int) $post->ID !== get_queried_object_id() || post_password_required( $post )
        || has_shortcode( $post->post_content, 'route_map' ) ) {
        return $content;
    }
    if ( str_contains( $content, 'class="tpm-illustrated-route"' ) || find_route_block( parse_blocks( $post->post_content ) ) ) {
        return $content;
    }
    return $content . render( sample() );
}, 15 );

function plain_text( $value ) {
    return is_string( $value ) ? sanitize_text_field( $value ) : '';
}

function position( $value, $fallback ) {
    return is_numeric( $value ) ? min( 100, max( 0, (float) $value ) ) : $fallback;
}

function normalize( $route ) {
    $route = is_array( $route ) ? $route : array();
    $points = array();
    foreach ( (array) ( $route['points'] ?? array() ) as $point ) {
        if ( ! is_array( $point ) ) {
            continue;
        }
        $id = sanitize_key( plain_text( $point['id'] ?? '' ) );
        $name = plain_text( $point['name'] ?? '' );
        if ( '' === $id || '' === $name || isset( $points[ $id ] ) ) {
            continue;
        }
        $points[ $id ] = array(
            'name' => $name,
            'note' => plain_text( $point['note'] ?? '' ),
            'role' => $point['role'] ?? '',
            'label' => $point['label'] ?? '',
            'x' => $point['x'] ?? null,
            'y' => $point['y'] ?? null,
        );
    }

    $days = array();
    foreach ( (array) ( $route['days'] ?? array() ) as $day ) {
        if ( ! is_array( $day ) ) {
            continue;
        }
        $stops = array();
        foreach ( (array) ( $day['stops'] ?? array() ) as $stop ) {
            $stop = sanitize_key( plain_text( $stop ) );
            if ( isset( $points[ $stop ] ) && end( $stops ) !== $stop ) {
                $stops[] = $stop;
            }
        }
        if ( count( $stops ) < 2 ) {
            continue;
        }
        $pattern = plain_text( $day['pattern'] ?? '' );
        $days[] = array(
            'label' => plain_text( $day['label'] ?? '' ) ?: copy_text( 'day', array( '{count}' => count( $days ) + 1 ) ),
            'description' => is_string( $day['description'] ?? null ) ? sanitize_textarea_field( $day['description'] ) : '',
            'color' => sanitize_hex_color( plain_text( $day['color'] ?? '' ) ) ?: '#232019',
            'dash' => DASHES[ $pattern ] ?? '',
            'stops' => $stops,
        );
    }
    $visited = array();
    foreach ( $days as $day ) {
        foreach ( $day['stops'] as $stop ) {
            $visited[ $stop ] = true;
        }
    }
    $points = array_intersect_key( $points, $visited );
    $last_day = end( $days );
    $last_stops = $last_day['stops'] ?? array();
    $last_stop = end( $last_stops );
    $i = 0;
    foreach ( $points as $id => &$point ) {
        $point['x'] = round( 120 + 715 * position( $point['x'], 100 * $i / max( 1, count( $points ) - 1 ) ) / 100, 2 );
        $point['y'] = round( 80 + 254 * position( $point['y'], 25 + ( $i % 3 ) * 25 ) / 100, 2 );
        $point['below'] = 'below' === $point['label'] || ( 'above' !== $point['label'] && $i % 2 === 1 );
        $point['tag'] = match ( $point['role'] ) {
            'start' => copy_text( $id === $last_stop ? 'start_end' : 'start' ),
            'end' => copy_text( 'end' ),
            'destination' => $point['note'] ?: copy_text( 'destination' ),
            default => '',
        };
        $point['detail'] = 'destination' === $point['role'] ? '' : $point['note'];
        ++$i;
    }
    unset( $point );
    // Older imported maps stored this boilerplate before any route-specific note.
    $summary = trim( plain_text( $route['summary'] ?? '' ) );
    $prefix  = 'Illustrated route with major stops. Confirm your exact itinerary before departure.';
    if ( 0 === strpos( $summary, $prefix ) ) {
        $summary = ltrim( substr( $summary, strlen( $prefix ) ) );
    }
    $terrain = $route['terrain'] ?? 'desert';
    return array(
        'points' => $points,
        'days' => $days,
        'terrain' => in_array( $terrain, array( 'mountains', 'desert', 'coast' ), true ) ? $terrain : 'desert',
        'water' => plain_text( $route['water'] ?? '' ),
        'summary' => $summary,
    );
}

function render( $route ) {
    $map = normalize( $route );
    if ( ! $map['days'] ) {
        return '';
    }
    wp_enqueue_style( STYLE );
    ob_start();
    require __DIR__ . '/figure.php';
    return ob_get_clean();
}

function route_paths( $days, $points ) {
    $paths = array();
    $traversals = array();
    foreach ( $days as $day ) {
        $path = '';
        $previous = null;
        foreach ( $day['stops'] as $stop ) {
            $point = $points[ $stop ];
            $end = $point['x'] . ' ' . $point['y'];
            if ( null === $previous ) {
                $path = 'M ' . $end;
            } else {
                $from = $points[ $previous ];
                $forward = strcmp( $previous, $stop ) < 0;
                $key = $forward ? $previous . '/' . $stop : $stop . '/' . $previous;
                $overlap = $traversals[ $key ] ?? 0;
                $traversals[ $key ] = $overlap + 1;
                $dx = $point['x'] - $from['x'];
                $dy = $point['y'] - $from['y'];
                $length = hypot( $dx, $dy );
                if ( $overlap && $length ) {
                    // Bend repeat legs away from the first line while keeping both markers shared.
                    $side = ( $overlap % 2 ? 1 : -1 ) * ( $forward ? 1 : -1 );
                    $offset = min( $length / 4, 22 + 8 * intdiv( $overlap - 1, 2 ) ) * $side / $length;
                    $bend_x = round( ( $from['x'] + $point['x'] ) / 2 - $dy * $offset, 2 );
                    $bend_y = round( ( $from['y'] + $point['y'] ) / 2 + $dx * $offset, 2 );
                    $path .= " Q $bend_x $bend_y $end";
                } else {
                    $path .= ' L ' . $end;
                }
            }
            $previous = $stop;
        }
        $paths[] = $path;
    }
    return $paths;
}
