<?php
/**
 * Itinerary timeline: the ordered steps of a tour (pickup, transfers, stops, return).
 *
 * The team edits the steps in the "Itinerary timeline" box of the tour editor; the single
 * tour page draws them as a dotted vertical timeline in the Itinerary section. Steps are
 * stored in the `_tpm9_timeline` post meta as an array of
 * array( 'type' => …, 'title' => …, 'detail' => …, 'duration' => … ).
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

const TPM9_TIMELINE_META = '_tpm9_timeline';
const TPM9_TIMELINE_MAX  = 60;

/**
 * Step types an editor can choose, in the order of the editor's list.
 *
 * @return array<string, string> Type => label.
 */
function tpm9_timeline_types() {
    return array(
        'start'    => __( 'Start / pickup', 'mde' ),
        'travel'   => __( 'Transfer (minibus, 4x4, walk)', 'mde' ),
        'stop'     => __( 'Stop', 'mde' ),
        'main'     => __( 'Main stop (highlighted)', 'mde' ),
        'optional' => __( 'Optional stop', 'mde' ),
        'end'      => __( 'End / return', 'mde' ),
    );
}

/**
 * Clean a list of posted or stored steps. Rows without a title (a transfer may have only
 * a duration) are dropped; unknown types become plain stops.
 *
 * @param mixed $steps Raw steps.
 * @return array<int, array<string, string>>
 */
function tpm9_timeline_clean( $steps ) {
    if ( ! is_array( $steps ) ) {
        return array();
    }
    $types = tpm9_timeline_types();
    $clean = array();
    foreach ( $steps as $step ) {
        if ( ! is_array( $step ) ) {
            continue;
        }
        $type = isset( $step['type'] ) && is_string( $step['type'] ) && isset( $types[ $step['type'] ] ) ? $step['type'] : 'stop';
        $row  = array( 'type' => $type );
        // Optional day number: the step is shown inside that day of the itinerary.
        $day        = isset( $step['day'] ) && is_scalar( $step['day'] ) ? (int) preg_replace( '/\D/', '', (string) $step['day'] ) : 0;
        $row['day'] = $day >= 1 && $day <= 30 ? (string) $day : '';
        foreach ( array( 'title', 'detail', 'duration' ) as $field ) {
            $value        = isset( $step[ $field ] ) && is_scalar( $step[ $field ] ) ? sanitize_text_field( (string) $step[ $field ] ) : '';
            $row[ $field ] = function_exists( 'mb_substr' ) ? mb_substr( $value, 0, 200 ) : substr( $value, 0, 200 );
        }
        if ( '' === $row['title'] && ! ( 'travel' === $type && '' !== $row['duration'] ) ) {
            continue;
        }
        $clean[] = $row;
        if ( count( $clean ) >= TPM9_TIMELINE_MAX ) {
            break;
        }
    }
    return $clean;
}

/**
 * Timeline steps for a tour, built only from its illustrated route map (the tpm/route-map block
 * attributes): the first stop starts the trip, the last ends it, the map's destination is the
 * highlighted stop, and a transfer sits between two stops. No times or places are invented.
 * With "Day 1", "Day 2"… legs, the stop where a day starts or ends says so.
 *
 * @param array $route Route attributes: 'points' (id, name, role) and 'days' (label, stops).
 * @return array<int, array<string, string>> Steps, or an empty array when the map has no usable route.
 */
function tpm9_timeline_from_route( $route ) {
    if ( ! is_array( $route ) || empty( $route['points'] ) || empty( $route['days'] ) || ! is_array( $route['points'] ) || ! is_array( $route['days'] ) ) {
        return array();
    }
    $points = array();
    foreach ( $route['points'] as $point ) {
        if ( is_array( $point ) && ! empty( $point['id'] ) && ! empty( $point['name'] ) ) {
            $points[ (string) $point['id'] ] = array( 'name' => (string) $point['name'], 'role' => (string) ( $point['role'] ?? '' ) );
        }
    }
    // Flatten the legs; a stop that ends one day and starts the next appears once, under the day it ends.
    $stops = array();
    foreach ( $route['days'] as $day ) {
        $label    = is_array( $day ) && isset( $day['label'] ) && is_string( $day['label'] ) ? $day['label'] : '';
        $numbered = (bool) preg_match( '/^Day\s*(\d+)$/i', trim( $label ), $match );
        $number   = $numbered ? (string) (int) $match[1] : '';
        $ids      = is_array( $day ) && isset( $day['stops'] ) && is_array( $day['stops'] ) ? array_values( $day['stops'] ) : array();
        foreach ( $ids as $n => $id ) {
            if ( ! is_string( $id ) || ! isset( $points[ $id ] ) ) {
                continue;
            }
            $last = $stops ? count( $stops ) - 1 : -1;
            if ( $last >= 0 && $stops[ $last ]['id'] === $id && 0 === $n ) {
                continue;
            }
            $stops[] = array( 'id' => $id, 'day' => $number );
        }
    }
    if ( count( $stops ) < 2 ) {
        return array();
    }
    $steps = array();
    $last  = count( $stops ) - 1;
    foreach ( $stops as $i => $stop ) {
        $point = $points[ $stop['id'] ];
        $type  = 0 === $i ? 'start' : ( $i === $last ? 'end' : ( 'destination' === $point['role'] ? 'main' : 'stop' ) );
        if ( $i > 0 ) {
            $steps[] = array( 'type' => 'travel', 'title' => __( 'Drive', 'mde' ), 'detail' => '', 'duration' => '', 'day' => $stop['day'] );
        }
        $steps[] = array( 'type' => $type, 'title' => $point['name'], 'detail' => '', 'duration' => '', 'day' => $stop['day'] );
    }
    return tpm9_timeline_clean( $steps );
}

/**
 * The saved timeline of a tour.
 *
 * @param int $id Tour ID.
 * @return array<int, array<string, string>>
 */
function tpm9_tour_timeline( $id ) {
    return tpm9_timeline_clean( get_post_meta( $id, TPM9_TIMELINE_META, true ) );
}

/**
 * Print the timeline.
 *
 * @param array $steps Steps from tpm9_tour_timeline().
 */
function tpm9_render_timeline( $steps ) {
    if ( ! $steps ) {
        return;
    }
    $travel_title = tpm9_mod( 'mde_tour_timeline_travel' );
    $optional     = tpm9_mod( 'mde_tour_timeline_optional' );
    $last         = count( $steps ) - 1;
    $day_format   = tpm9_format_mod( 'mde_label_day', __( 'Day %d', 'mde' ) );
    $shown_day    = '';
    ?>
    <ol class="tpm92-timeline" role="list" aria-label="<?php echo esc_attr( tpm9_mod( 'mde_tour_timeline_label' ) ); ?>">
        <?php foreach ( $steps as $i => $step ) : ?>
            <?php
            $type  = $step['type'];
            $title = '' !== $step['title'] ? $step['title'] : $travel_title;
            // A transfer reads "Minibus (45 minutes)"; a stop keeps its details and time on the second line.
            $meta = array_filter( array( $step['detail'], '' !== $step['duration'] ? '(' . $step['duration'] . ')' : '' ), 'strlen' );
            // A small "Day 2" label above the first step of each day.
            $day_label = '';
            if ( '' !== $step['day'] && $step['day'] !== $shown_day ) {
                $shown_day = $step['day'];
                $day_label = sprintf( $day_format, (int) $step['day'] );
            }
            ?>
            <li class="tpm92-timeline__step tpm92-timeline__step--<?php echo esc_attr( $type ); ?><?php echo $i === $last ? ' is-last' : ''; ?>">
                <span class="tpm92-timeline__node" aria-hidden="true"><?php echo 'travel' === $type ? tpm9_icon( 'pin', 18 ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                <div class="tpm92-timeline__text">
                    <?php if ( '' !== $day_label ) : ?><span class="tpm92-timeline__day"><?php echo esc_html( $day_label ); ?></span><?php endif; ?>
                    <strong><?php echo esc_html( $title ); ?></strong>
                    <?php if ( 'travel' === $type ) : ?>
                        <?php if ( '' !== $step['duration'] ) : ?><small>(<?php echo esc_html( $step['duration'] ); ?>)</small><?php endif; ?>
                        <?php if ( '' !== $step['detail'] ) : ?><small><?php echo esc_html( $step['detail'] ); ?></small><?php endif; ?>
                    <?php elseif ( $meta ) : ?>
                        <small><?php echo esc_html( implode( ' ', $meta ) ); ?></small>
                    <?php endif; ?>
                    <?php if ( 'optional' === $type && '' !== $optional ) : ?>
                        <em class="tpm92-timeline__badge"><?php echo esc_html( $optional ); ?></em>
                    <?php endif; ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ol>
    <?php
}

/* Editor box ------------------------------------------------------------ */

function tpm9_timeline_box() {
    add_meta_box( 'tpm9-timeline', __( 'Itinerary timeline', 'mde' ), 'tpm9_timeline_fields', 'mde_tour', 'normal', 'default' );
}
add_action( 'add_meta_boxes_mde_tour', 'tpm9_timeline_box' );

/**
 * The timeline replaces the booking plugin's day-by-day "Itinerary" box in the tour editor.
 * Only the box is hidden: the plugin saves its rows only when the box is submitted, so tours
 * keep their saved days, and a tour without timeline steps still shows them.
 */
function tpm9_hide_plugin_itinerary_box() {
    remove_meta_box( 'tpmtours3_itinerary', 'mde_tour', 'normal' );
}
add_action( 'add_meta_boxes_mde_tour', 'tpm9_hide_plugin_itinerary_box', 99 );

/**
 * One editable step.
 *
 * @param array<string, string> $step Step values (empty for the template row).
 */
function tpm9_timeline_row( $step ) {
    $step = wp_parse_args( $step, array( 'type' => 'stop', 'title' => '', 'detail' => '', 'duration' => '', 'day' => '' ) );
    ?>
    <div class="tpm9-tl-row" data-tl-row>
        <label>
            <span><?php esc_html_e( 'Type', 'mde' ); ?></span>
            <select name="tpm9_timeline_type[]">
                <?php foreach ( tpm9_timeline_types() as $value => $label ) : ?>
                    <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $step['type'], $value ); ?>><?php echo esc_html( $label ); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            <span><?php esc_html_e( 'Title', 'mde' ); ?></span>
            <input type="text" name="tpm9_timeline_title[]" value="<?php echo esc_attr( $step['title'] ); ?>" maxlength="200" placeholder="<?php esc_attr_e( 'Ouzoud Waterfalls', 'mde' ); ?>">
        </label>
        <label>
            <span><?php esc_html_e( 'Details', 'mde' ); ?></span>
            <input type="text" name="tpm9_timeline_detail[]" value="<?php echo esc_attr( $step['detail'] ); ?>" maxlength="200" placeholder="<?php esc_attr_e( 'Lunch, guided visit, boat ride', 'mde' ); ?>">
        </label>
        <label>
            <span><?php esc_html_e( 'Duration', 'mde' ); ?></span>
            <input type="text" name="tpm9_timeline_duration[]" value="<?php echo esc_attr( $step['duration'] ); ?>" maxlength="200" placeholder="<?php esc_attr_e( '45 minutes', 'mde' ); ?>">
        </label>
        <label>
            <span><?php esc_html_e( 'Day', 'mde' ); ?></span>
            <input type="number" name="tpm9_timeline_day[]" value="<?php echo esc_attr( $step['day'] ); ?>" min="1" max="30" placeholder="–">
        </label>
        <span class="tpm9-tl-actions">
            <button type="button" class="button" data-tl-up aria-label="<?php esc_attr_e( 'Move step up', 'mde' ); ?>">↑</button>
            <button type="button" class="button" data-tl-down aria-label="<?php esc_attr_e( 'Move step down', 'mde' ); ?>">↓</button>
            <button type="button" class="button" data-tl-remove aria-label="<?php esc_attr_e( 'Remove step', 'mde' ); ?>">×</button>
        </span>
    </div>
    <?php
}

/**
 * @param WP_Post $post Tour being edited.
 */
function tpm9_timeline_fields( $post ) {
    wp_nonce_field( 'tpm9_timeline_' . $post->ID, 'tpm9_timeline_nonce' );
    $steps = tpm9_tour_timeline( $post->ID );
    ?>
    <p class="description"><?php esc_html_e( 'The steps of the trip in order, shown as a timeline in the Itinerary section. Use “Transfer” for the drive between places (its duration is shown in brackets). The timeline stays hidden while there are no steps. Titles of transfers can stay empty to use the default label. Give the first step of each day a day number (1, 2, 3…) to label where that day starts; steps after it follow the same day until the next number.', 'mde' ); ?></p>
    <div class="tpm9-tl" data-tpm9-timeline>
        <div data-tl-list>
            <?php foreach ( $steps as $step ) { tpm9_timeline_row( $step ); } ?>
        </div>
        <template data-tl-template><?php tpm9_timeline_row( array() ); ?></template>
        <p><button type="button" class="button button-secondary" data-tl-add>+ <?php esc_html_e( 'Add a step', 'mde' ); ?></button></p>
    </div>
    <?php
}

/**
 * @param int $post_id Tour ID.
 */
function tpm9_timeline_save( $post_id ) {
    if ( ! isset( $_POST['tpm9_timeline_nonce'] )
        || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tpm9_timeline_nonce'] ) ), 'tpm9_timeline_' . $post_id )
        || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE )
        || wp_is_post_revision( $post_id )
        || ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }
    $columns = array();
    foreach ( array( 'type', 'title', 'detail', 'duration', 'day' ) as $field ) {
        $raw = isset( $_POST[ 'tpm9_timeline_' . $field ] ) ? wp_unslash( $_POST[ 'tpm9_timeline_' . $field ] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitised in tpm9_timeline_clean().
        $columns[ $field ] = is_array( $raw ) ? array_values( $raw ) : array();
    }
    $steps = array();
    foreach ( $columns['type'] as $i => $type ) {
        $steps[] = array(
            'type'     => $type,
            'title'    => $columns['title'][ $i ] ?? '',
            'detail'   => $columns['detail'][ $i ] ?? '',
            'duration' => $columns['duration'][ $i ] ?? '',
            'day'      => $columns['day'][ $i ] ?? '',
        );
    }
    $steps = tpm9_timeline_clean( $steps );
    if ( $steps ) {
        update_post_meta( $post_id, TPM9_TIMELINE_META, wp_slash( $steps ) );
    } else {
        delete_post_meta( $post_id, TPM9_TIMELINE_META );
    }
}
add_action( 'save_post_mde_tour', 'tpm9_timeline_save' );

function tpm9_timeline_admin_assets( $hook ) {
    $screen = get_current_screen();
    if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! $screen || 'mde_tour' !== $screen->post_type ) {
        return;
    }
    wp_enqueue_script( 'tpm9-timeline-editor', get_theme_file_uri( 'assets/js/tour-timeline-editor.js' ), array(), tpm9_asset_version( 'assets/js/tour-timeline-editor.js' ), true );
    wp_add_inline_style( 'wp-admin', '
        .tpm9-tl-row{display:grid;grid-template-columns:minmax(10rem,1.1fr) minmax(8rem,1.2fr) minmax(8rem,1.6fr) minmax(6rem,.8fr) 4.5rem auto;gap:8px;align-items:end;padding:10px 0;border-bottom:1px solid #dcdcde}
        .tpm9-tl-row label{display:grid;gap:2px;font-size:12px}
        .tpm9-tl-row input,.tpm9-tl-row select{width:100%;max-width:none}
        .tpm9-tl-actions{display:flex;gap:4px}
        @media (max-width:900px){.tpm9-tl-row{grid-template-columns:1fr 1fr}.tpm9-tl-actions{grid-column:1/-1}}
    ' );
}
add_action( 'admin_enqueue_scripts', 'tpm9_timeline_admin_assets' );
