<?php
/**
 * Import prepared tour copy and illustrated block maps into existing tours.
 *
 * @package TripsPoint
 */

defined( 'ABSPATH' ) || exit;

const TPM9_TOUR_CONTENT_SLUG = 'tpm9-tour-content';
const TPM9_FES_CONTENT_META  = '_tpm9_fes_content_applied';

function tpm9_tour_content_data( $file ) {
    return json_decode( file_get_contents( TPM9_THEME_DIR . '/content/' . $file . '.json' ), true ) ?: array();
}

function tpm9_tour_content_slug( $slug, $index ) {
    if ( isset( $index[ $slug ] ) ) {
        return $slug;
    }
    // WordPress appends a numeric suffix when an imported slug already exists.
    $base = preg_replace( '/-\d+$/', '', $slug );
    return isset( $index[ $base ] ) ? $base : '';
}

function tpm9_tour_content_map( $library, $slug ) {
    $slug = tpm9_tour_content_slug( $slug, $library['tourRoutes'] ?? array() );
    $route_id = $library['tourRoutes'][ $slug ] ?? '';
    if ( ! isset( $library['routes'][ $route_id ] ) ) {
        return array();
    }

    $route = $library['routes'][ $route_id ];
    $layout = $library['layouts'][ $route['layout'] ];
    $styles = array( array( '#232019', 'solid' ), array( '#9a502d', 'dashed' ), array( '#176d6b', 'dotted' ) );
    $first = $route['legs'][0][1][0];
    $last_leg = $route['legs'][ count( $route['legs'] ) - 1 ][1];
    $last = $last_leg[ count( $last_leg ) - 1 ];
    $days = array();
    $points = array();

    foreach ( $route['legs'] as $index => list( $label, $stops ) ) {
        list( $color, $pattern ) = $styles[ $index % count( $styles ) ];
        $days[] = compact( 'label', 'color', 'pattern', 'stops' );
        foreach ( $stops as $stop ) {
            if ( isset( $points[ $stop ] ) ) {
                continue;
            }
            $role = '';
            if ( $stop === $first ) {
                $role = 'start';
            } elseif ( $stop === $route['destination'] ) {
                $role = 'destination';
            } elseif ( $stop === $last ) {
                $role = 'end';
            }
            $points[ $stop ] = array(
                'id'    => $stop,
                'name'  => $library['places'][ $stop ],
                'x'     => $layout[ $stop ][0],
                'y'     => $layout[ $stop ][1],
                'label' => $layout[ $stop ][2] ?? 'above',
                'role'  => $role,
            );
        }
    }

    $summary = __( 'Illustrated route with major stops. Confirm your exact itinerary before departure.', 'mde' );
    return array(
        'terrain' => $route['terrain'],
        'water'   => $route['water'] ?? '',
        'summary' => isset( $route['note'] ) ? $summary . ' ' . $route['note'] : $summary,
        'points'  => array_values( $points ),
        'days'    => $days,
    );
}

function tpm9_tour_content_existing_map( $post ) {
    return has_block( 'tpm/route-map', $post ) || has_shortcode( $post->post_content, 'route_map' );
}

function tpm9_tour_content_editable_tours() {
    return array_filter( get_posts( array(
        'post_type'      => 'mde_tour',
        'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
        'posts_per_page' => -1,
        'orderby'        => 'title ID',
        'order'          => 'ASC',
    ) ), static function ( $post ) {
        return current_user_can( 'edit_post', $post->ID );
    } );
}

function tpm9_tour_content_url() {
    return add_query_arg( 'page', TPM9_TOUR_CONTENT_SLUG, admin_url( 'admin.php' ) );
}

function tpm9_tour_content_menu() {
    add_submenu_page( TPM9_DASHBOARD_SLUG, __( 'Tour Content', 'mde' ), __( 'Tour Content', 'mde' ), 'edit_others_posts', TPM9_TOUR_CONTENT_SLUG, 'tpm9_tour_content_screen' );
}
add_action( 'admin_menu', 'tpm9_tour_content_menu', 20 );

function tpm9_tour_content_screen() {
    $tours = tpm9_tour_content_editable_tours();
    $library = tpm9_tour_content_data( 'routes' );
    $copy = tpm9_tour_content_data( 'tours' );
    $map_enabled = WP_Block_Type_Registry::get_instance()->is_registered( 'tpm/route-map' );
    $moderator = current_user_can( 'moderate_comments' );
    $result = get_transient( 'tpm9_tour_content_notice_' . get_current_user_id() );
    delete_transient( 'tpm9_tour_content_notice_' . get_current_user_id() );
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'Tour Content', 'mde' ); ?></h1>
        <?php if ( is_array( $result ) ) : ?>
            <div class="notice <?php echo esc_attr( $result['error'] ? 'notice-warning' : 'notice-success' ); ?>"><p><?php echo esc_html( $result['message'] ); ?></p></div>
        <?php endif; ?>
        <p><?php esc_html_e( 'Add illustrated maps to the selected tours and apply the prepared copy to the Fes to Marrakech tour. The changes take effect immediately on published tours. Open the tour editor to change the map, copy, itinerary or booking details.', 'mde' ); ?></p>
        <?php if ( ! $map_enabled ) : ?>
            <p><?php esc_html_e( 'Activate Trips Point Morocco – Block Pack to add illustrated maps.', 'mde' ); ?></p>
        <?php endif; ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( 'tpm9_apply_tour_content' ); ?>
            <input type="hidden" name="action" value="tpm9_apply_tour_content">
            <table class="widefat striped">
                <thead><tr>
                    <th scope="col"><?php esc_html_e( 'Select', 'mde' ); ?></th>
                    <th scope="col"><?php esc_html_e( 'Tour', 'mde' ); ?></th>
                    <th scope="col"><?php esc_html_e( 'Illustrated map', 'mde' ); ?></th>
                    <th scope="col"><?php esc_html_e( 'Prepared copy', 'mde' ); ?></th>
                    <th scope="col"><?php esc_html_e( 'Published reviews / goal', 'mde' ); ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ( $tours as $tour ) :
                    $existing_map = tpm9_tour_content_existing_map( $tour );
                    $has_map = '' !== tpm9_tour_content_slug( $tour->post_name, $library['tourRoutes'] ?? array() );
                    $has_copy = '' !== tpm9_tour_content_slug( $tour->post_name, $copy );
                    $copy_applied = $has_copy && get_post_meta( $tour->ID, TPM9_FES_CONTENT_META, true );
                    $can_apply = ( $map_enabled && $has_map && ! $existing_map ) || ( $has_copy && ! $copy_applied );
                    $rating = tpm9_tour_rating( $tour->ID );
                    ?>
                    <tr>
                        <td>
                            <?php if ( $can_apply ) : ?>
                                <label><input type="checkbox" name="tour_ids[]" value="<?php echo esc_attr( (string) $tour->ID ); ?>">
                                    <span class="screen-reader-text"><?php echo esc_html( $tour->post_title . ' (' . $tour->post_name . ')' ); ?></span></label>
                            <?php endif; ?>
                        </td>
                        <th scope="row">
                            <a href="<?php echo esc_url( get_edit_post_link( $tour->ID, 'raw' ) ); ?>"><?php echo esc_html( $tour->post_title ); ?></a>
                            <br><code><?php echo esc_html( $tour->post_name ); ?></code>
                        </th>
                        <td><?php echo esc_html( $existing_map ? __( 'Saved', 'mde' ) : ( $has_map ? __( 'Ready', 'mde' ) : '—' ) ); ?></td>
                        <td><?php echo esc_html( $copy_applied ? __( 'Applied', 'mde' ) : ( $has_copy ? __( 'Ready', 'mde' ) : '—' ) ); ?></td>
                        <td><a href="<?php echo esc_url( add_query_arg( 'p', $tour->ID, admin_url( 'edit-comments.php' ) ) ); ?>"><?php echo esc_html( number_format_i18n( $rating['count'] ) . ' / 4' ); ?></a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ( ! $tours ) : ?>
                    <tr><td colspan="5"><?php esc_html_e( 'No editable tours found.', 'mde' ); ?></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
            <?php if ( $tours ) : ?>
                <p><label><input type="checkbox" name="apply_all" value="1"> <?php esc_html_e( 'Apply every available map and the Fes to Marrakech copy', 'mde' ); ?></label></p>
                <?php submit_button( __( 'Apply prepared tour content', 'mde' ) ); ?>
            <?php endif; ?>
        </form>
        <?php if ( $moderator && $tours ) : ?>
            <?php tpm9_tour_review_import_form( $tours ); ?>
        <?php endif; ?>
    </div>
    <?php
}

function tpm9_tour_content_block( $name, $attrs = array(), $html = '' ) {
    return array(
        'blockName'    => $name,
        'attrs'        => $attrs,
        'innerBlocks'  => array(),
        'innerHTML'    => $html,
        'innerContent' => $html ? array( $html ) : array(),
    );
}

function tpm9_tour_editorial_blocks( $blocks, $copy ) {
    $editorial = array( tpm9_tour_content_block( 'core/paragraph', array(), '<p>' . esc_html( $copy['intro'] ) . '</p>' ) );
    foreach ( $copy['sections'] as list( $heading, $text ) ) {
        $editorial[] = tpm9_tour_content_block( 'core/heading', array(), '<h2 class="wp-block-heading">' . esc_html( $heading ) . '</h2>' );
        $editorial[] = tpm9_tour_content_block( 'core/paragraph', array(), '<p>' . esc_html( $text ) . '</p>' );
    }

    // Replace the overview copy while preserving non-editorial blocks, media and shortcodes.
    $preserved = array();
    foreach ( $blocks as $block ) {
        if ( in_array( $block['blockName'], array( null, 'core/paragraph', 'core/heading', 'core/list' ), true ) ) {
            $html = $block['innerHTML'];
            if ( ! preg_match( '/\[[a-z][\w-]*[\s\]\/]|<(?:img|figure|iframe|video|audio|form|table)\b/i', $html ) ) {
                continue;
            }
        }
        $preserved[] = $block;
    }
    if ( null === tpm9_find_block_attributes( $preserved, 'tpm/tour-planning' ) ) {
        $preserved[] = tpm9_tour_content_block( 'tpm/tour-planning', array( 'fit' => $copy['fit'] ) );
    }
    return array_merge( $editorial, $preserved );
}

function tpm9_apply_prepared_tour( $tour, $map, $copy ) {
    if ( tpm9_tour_content_existing_map( $tour ) || ! WP_Block_Type_Registry::get_instance()->is_registered( 'tpm/route-map' ) ) {
        $map = array();
    }
    if ( get_post_meta( $tour->ID, TPM9_FES_CONTENT_META, true ) ) {
        $copy = array();
    }
    if ( ! $map && ! $copy ) {
        return false;
    }

    $blocks = parse_blocks( $tour->post_content );
    $update = array( 'ID' => $tour->ID );
    if ( $copy ) {
        $blocks = tpm9_tour_editorial_blocks( $blocks, $copy );
        $update['post_excerpt'] = $copy['intro'];
    }
    if ( $map ) {
        $blocks[] = tpm9_tour_content_block( 'tpm/route-map', array( 'inItinerary' => true, 'route' => $map ) );
    }
    $update['post_content'] = serialize_blocks( $blocks );
    $result = wp_update_post( wp_slash( $update ), true );
    if ( is_wp_error( $result ) || ! $result ) {
        return is_wp_error( $result ) ? $result : new WP_Error( 'tour_content_save', __( 'The tour content could not be saved.', 'mde' ) );
    }
    if ( ! $copy ) {
        return true;
    }

    $fields = $copy['details'];
    foreach ( $copy['days'] as $index => list( $heading, $text ) ) {
        $fields['itinerary'][] = implode( ' | ', array( $heading, $text, sprintf( __( 'Day %d', 'mde' ), $index + 1 ) ) );
    }
    foreach ( $fields as $key => $rows ) {
        $value = implode( "\n", $rows );
        if ( ! update_post_meta( $tour->ID, '_mde_' . $key, wp_slash( $value ) ) && $value !== get_post_meta( $tour->ID, '_mde_' . $key, true ) ) {
            return new WP_Error( 'tour_content_meta', __( 'The tour was saved, but a tour detail could not be updated. Try applying the prepared content again.', 'mde' ) );
        }
    }

    $accommodation = (array) get_post_meta( $tour->ID, '_tpm9_itinerary_accommodation', true );
    foreach ( $copy['accommodation'] as $day => $description ) {
        if ( empty( $accommodation[ $day ]['description'] ) ) {
            $accommodation[ $day ]['description'] = $description;
        }
        $accommodation[ $day ]['options'] ??= '';
    }
    if ( ! update_post_meta( $tour->ID, '_tpm9_itinerary_accommodation', wp_slash( $accommodation ) )
        && $accommodation !== get_post_meta( $tour->ID, '_tpm9_itinerary_accommodation', true ) ) {
        return new WP_Error( 'tour_content_accommodation', __( 'The tour was saved, but its accommodation details could not be updated. Try applying the prepared content again.', 'mde' ) );
    }
    update_post_meta( $tour->ID, TPM9_FES_CONTENT_META, '1' );
    return true;
}

function tpm9_tour_content_notice( $message, $error = false ) {
    set_transient( 'tpm9_tour_content_notice_' . get_current_user_id(), compact( 'message', 'error' ), MINUTE_IN_SECONDS );
    wp_safe_redirect( tpm9_tour_content_url() );
    exit;
}

function tpm9_apply_tour_content_action() {
    if ( ! current_user_can( 'edit_others_posts' ) ) {
        wp_die( esc_html__( 'You do not have permission to edit these tours.', 'mde' ), '', array( 'response' => 403 ) );
    }
    check_admin_referer( 'tpm9_apply_tour_content' );
    $tours = tpm9_tour_content_editable_tours();
    if ( empty( $_POST['apply_all'] ) ) {
        $ids = wp_parse_id_list( array_filter( (array) ( $_POST['tour_ids'] ?? array() ), 'is_string' ) );
        $tours = array_filter( $tours, static fn( $post ) => in_array( $post->ID, $ids, true ) );
    }

    $library = tpm9_tour_content_data( 'routes' );
    $editorial = tpm9_tour_content_data( 'tours' );
    $updated = 0;
    $errors = array();
    foreach ( $tours as $tour ) {
        $map = tpm9_tour_content_map( $library, $tour->post_name );
        $copy = $editorial[ tpm9_tour_content_slug( $tour->post_name, $editorial ) ] ?? array();
        $result = tpm9_apply_prepared_tour( $tour, $map, $copy );
        if ( is_wp_error( $result ) ) {
            $errors[] = $tour->post_name . ' — ' . $result->get_error_message();
        } else {
            $updated += (int) $result;
        }
    }
    $message = sprintf( _n( '%d tour updated.', '%d tours updated.', $updated, 'mde' ), $updated );
    tpm9_tour_content_notice( trim( $message . ' ' . implode( ' ', $errors ) ), (bool) $errors );
}
add_action( 'admin_post_tpm9_apply_tour_content', 'tpm9_apply_tour_content_action' );
