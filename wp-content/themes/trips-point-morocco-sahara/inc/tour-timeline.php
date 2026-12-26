<?php
/**
 * Itinerary timeline: the ordered steps of a tour (pickup, transfers, stops, return).
 *
 * The team edits the steps in the "Itinerary timeline" box of the tour editor; the single
 * tour page draws them as a dotted vertical timeline in the Itinerary section. Steps are
 * stored in the `_tpm9_timeline` post meta as an array of
 * array( 'type' => …, 'title' => …, 'detail' => …, 'duration' => …, 'day' => …, 'links' => … ).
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
 * Icons available for accommodation, dining and other links within a step.
 */
function tpm9_timeline_link_icons() {
    return array(
        'tent'     => __( 'Camp / tent', 'mde' ),
        'bed'      => __( 'Hotel / bed', 'mde' ),
        'house'    => __( 'Riad / guesthouse', 'mde' ),
        'utensils' => __( 'Restaurant / meal', 'mde' ),
        'coffee'   => __( 'Café', 'mde' ),
        'pin'      => __( 'Place / location', 'mde' ),
        'globe'    => __( 'Website', 'mde' ),
        'star'     => __( 'Other / highlight', 'mde' ),
        ''         => __( 'No icon', 'mde' ),
    );
}

/**
 * Clean the optional links on a timeline step. A label without a URL is still useful
 * as a non-clickable accommodation or dining label.
 *
 * @return array<int, array{label:string,icon:string,url:string}>
 */
function tpm9_timeline_clean_links( $links ) {
    if ( ! is_array( $links ) ) {
        return array();
    }
    $icons = tpm9_timeline_link_icons();
    $clean = array();
    foreach ( $links as $link ) {
        if ( ! is_array( $link ) || ! isset( $link['label'] ) || ! is_string( $link['label'] ) ) {
            continue;
        }
        $label = sanitize_text_field( $link['label'] );
        if ( '' === $label ) {
            continue;
        }
        $icon = isset( $link['icon'] ) && is_string( $link['icon'] ) && isset( $icons[ $link['icon'] ] ) ? $link['icon'] : '';
        $url  = isset( $link['url'] ) && is_string( $link['url'] ) ? esc_url_raw( trim( $link['url'] ), array( 'http', 'https' ) ) : '';
        $clean[] = array(
            'label' => function_exists( 'mb_substr' ) ? mb_substr( $label, 0, 200 ) : substr( $label, 0, 200 ),
            'icon'  => $icon,
            'url'   => $url,
        );
    }
    return $clean;
}

/**
 * A step's details: bold, italic and links are kept. The 200 limit counts the words shown;
 * a longer text is cut as plain text so no tag is left open.
 */
function tpm9_timeline_detail( $html ) {
    $html  = trim( tpm9_inline_html( preg_replace( '/[\r\n\t]+/', ' ', $html ) ) );
    $plain = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' );
    if ( mb_strlen( $plain ) <= 200 ) {
        return $html;
    }
    return esc_html( mb_substr( $plain, 0, 200 ) );
}

/**
 * Clean a list of posted or stored steps. Rows without a title (a transfer may have only
 * a duration) are dropped; unknown types become plain stops.
 *
 * @param mixed $steps Raw steps.
 * @return array<int, array<string, mixed>>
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
        $detail        = isset( $step['detail'] ) && is_scalar( $step['detail'] ) ? tpm9_timeline_detail( (string) $step['detail'] ) : '';
        foreach ( array( 'title', 'duration' ) as $field ) {
            $value        = isset( $step[ $field ] ) && is_scalar( $step[ $field ] ) ? sanitize_text_field( (string) $step[ $field ] ) : '';
            $row[ $field ] = function_exists( 'mb_substr' ) ? mb_substr( $value, 0, 200 ) : substr( $value, 0, 200 );
        }
        $row['detail'] = $detail;
        if ( '' === $row['title'] && ! ( 'travel' === $type && '' !== $row['duration'] ) ) {
            continue;
        }
        $links = tpm9_timeline_clean_links( $step['links'] ?? array() );
        if ( $links ) {
            $row['links'] = $links;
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
 * @return array<int, array<string, mixed>> Steps, or an empty array when the map has no usable route.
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
 * @return array<int, array<string, mixed>>
 */
function tpm9_tour_timeline( $id ) {
    return tpm9_timeline_clean( get_post_meta( $id, TPM9_TIMELINE_META, true ) );
}

/**
 * Print the timeline.
 *
 * @param array $steps Steps from tpm9_tour_timeline().
 * @param string $list_id Optional ID for the main-stops toggle.
 */
function tpm9_render_timeline( $steps, $list_id = '' ) {
    if ( ! $steps ) {
        return;
    }
    $travel_title = tpm9_mod( 'mde_tour_timeline_travel' );
    $optional     = tpm9_mod( 'mde_tour_timeline_optional' );
    $last         = count( $steps ) - 1;
    $day_format   = tpm9_format_mod( 'mde_label_day', __( 'Day %d', 'mde' ) );
    $shown_day    = '';
    ?>
    <ol class="tpm92-timeline"<?php if ( $list_id ) : ?> id="<?php echo esc_attr( $list_id ); ?>"<?php endif; ?> role="list" aria-label="<?php echo esc_attr( tpm9_mod( 'mde_tour_timeline_label' ) ); ?>"<?php echo tpm9_canvas_list( 'timeline' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
        <?php foreach ( $steps as $i => $step ) : ?>
            <?php
            $type  = $step['type'];
            $title = '' !== $step['title'] ? $step['title'] : $travel_title;
            // A transfer reads "Minibus (45 minutes)"; a stop keeps its details and time on the second line.
            $meta = array_filter( array( tpm9_inline_html( $step['detail'] ), '' !== $step['duration'] ? esc_html( '(' . $step['duration'] . ')' ) : '' ), 'strlen' );
            // Each step carries its day's label so it can move to the first visible
            // step when transfers and other secondary stops are hidden.
            $starts_day = '' !== $step['day'] && $step['day'] !== $shown_day;
            if ( $starts_day ) {
                $shown_day = $step['day'];
            }
            $day_label = '' !== $shown_day ? sprintf( $day_format, (int) $shown_day ) : '';
            $secondary = ! tpm9_canvas_tour() && in_array( $type, array( 'travel', 'stop', 'optional' ), true ); // The canvas shows every step.
            ?>
            <li class="tpm92-timeline__step tpm92-timeline__step--<?php echo esc_attr( $type ); ?><?php echo $i === $last ? ' is-last' : ''; ?>"<?php if ( $secondary ) : ?> data-timeline-secondary<?php endif; ?>>
                <span class="tpm92-timeline__node" aria-hidden="true"><?php echo 'travel' === $type ? tpm9_icon( 'pin', 18 ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                <div class="tpm92-timeline__text">
                    <?php if ( '' !== $day_label ) : ?><span class="tpm92-timeline__day" data-timeline-day="<?php echo esc_attr( $shown_day ); ?>"<?php echo $starts_day ? '' : ' hidden'; ?>><?php echo esc_html( $day_label ); ?></span><?php endif; ?>
                    <?php if ( tpm9_canvas_tour() ) : ?>
                        <?php echo tpm9_canvas_step( $step ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the helper. ?>
                    <?php else : ?>
                    <strong><?php echo esc_html( $title ); ?></strong>
                    <?php endif; ?>
                    <?php if ( tpm9_canvas_tour() ) : ?>
                    <?php elseif ( 'travel' === $type ) : ?>
                        <?php if ( '' !== $step['duration'] ) : ?><small>(<?php echo esc_html( $step['duration'] ); ?>)</small><?php endif; ?>
                        <?php if ( '' !== $step['detail'] ) : ?><small><?php echo tpm9_inline_html( $step['detail'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Passed through wp_kses. ?></small><?php endif; ?>
                    <?php elseif ( $meta ) : ?>
                        <small><?php echo implode( ' ', $meta ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each part is escaped above. ?></small>
                    <?php endif; ?>
                    <?php if ( 'optional' === $type && '' !== $optional ) : ?>
                        <em class="tpm92-timeline__badge"><?php echo esc_html( $optional ); ?></em>
                    <?php endif; ?>
                    <?php if ( ! empty( $step['links'] ) ) : ?>
                        <div class="tpm92-timeline__links">
                            <?php foreach ( $step['links'] as $link ) : ?>
                                <?php
                                $url = esc_url( $link['url'], array( 'http', 'https' ) );
                                $icon = tpm9_icon( $link['icon'], 16 );
                                ?>
                                <?php if ( $url ) : ?>
                                    <a class="tpm92-timeline__link" href="<?php echo $url; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>"><?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme icon. ?><span><?php echo esc_html( $link['label'] ); ?></span></a>
                                <?php else : ?>
                                    <span class="tpm92-timeline__link"><?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme icon. ?><span><?php echo esc_html( $link['label'] ); ?></span></span>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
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
 * One editable accommodation or other link.
 */
function tpm9_timeline_link_row( $link ) {
    $link = wp_parse_args( $link, array( 'label' => '', 'icon' => 'tent', 'url' => '' ) );
    ?>
    <div class="tpm9-tl-link-row" data-tl-link>
        <label>
            <span><?php esc_html_e( 'Icon', 'mde' ); ?></span>
            <select data-tl-link-field="icon">
                <?php foreach ( tpm9_timeline_link_icons() as $value => $label ) : ?>
                    <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $link['icon'], $value ); ?>><?php echo esc_html( $label ); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            <span><?php esc_html_e( 'Button text', 'mde' ); ?></span>
            <input type="text" data-tl-link-field="label" maxlength="200" value="<?php echo esc_attr( $link['label'] ); ?>" placeholder="<?php esc_attr_e( 'Camp, hotel or restaurant name', 'mde' ); ?>">
        </label>
        <label>
            <span><?php esc_html_e( 'Link URL', 'mde' ); ?></span>
            <input type="text" data-tl-link-field="url" inputmode="url" value="<?php echo esc_attr( $link['url'] ); ?>" placeholder="https://…">
        </label>
        <button type="button" class="button" data-tl-link-remove aria-label="<?php esc_attr_e( 'Remove link', 'mde' ); ?>">×</button>
    </div>
    <?php
}

/**
 * One editable step.
 *
 * @param array<string, mixed> $step Step values (empty for the template row).
 */
function tpm9_timeline_row( $step ) {
    $step = wp_parse_args( $step, array( 'type' => 'stop', 'title' => '', 'detail' => '', 'duration' => '', 'day' => '', 'links' => array() ) );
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
        <input type="hidden" name="tpm9_timeline_links[]" data-tl-links-value value="<?php echo esc_attr( wp_json_encode( $step['links'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) ); ?>">
        <details class="tpm9-tl-links"<?php echo $step['links'] ? ' open' : ''; ?>>
            <summary><?php esc_html_e( 'Accommodation, dining & other links', 'mde' ); ?></summary>
            <div data-tl-links-list>
                <?php foreach ( $step['links'] as $link ) { tpm9_timeline_link_row( $link ); } ?>
            </div>
            <button type="button" class="button button-secondary" data-tl-link-add>+ <?php esc_html_e( 'Add a link', 'mde' ); ?></button>
            <p class="description"><?php esc_html_e( 'Choose an icon and enter the name or button text. Leave the URL empty to show a label without a link.', 'mde' ); ?></p>
        </details>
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
    <p class="description"><?php esc_html_e( 'Start, main stops and return stay visible when visitors view the shortened timeline. Choose “Main stop” for any place that should always be visible.', 'mde' ); ?></p>
    <div class="tpm9-tl" data-tpm9-timeline>
        <input type="hidden" name="tpm9_timeline_links_present" value="1">
        <div data-tl-list>
            <?php foreach ( $steps as $step ) { tpm9_timeline_row( $step ); } ?>
        </div>
        <template data-tl-template><?php tpm9_timeline_row( array() ); ?></template>
        <template data-tl-link-template><?php tpm9_timeline_link_row( array() ); ?></template>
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
    // One JSON field per step keeps links with their step when the rows move and avoids
    // PHP's max_input_vars limit when a tour has many accommodation options.
    $has_link_fields = isset( $_POST['tpm9_timeline_links_present'] ) || isset( $_POST['tpm9_timeline_links'] );
    $raw_links = isset( $_POST['tpm9_timeline_links'] ) ? wp_unslash( $_POST['tpm9_timeline_links'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Decoded below and cleaned with the steps.
    if ( $has_link_fields ) {
        if ( ! is_array( $raw_links ) || count( $raw_links ) !== count( $columns['type'] ) ) {
            return;
        }
        $raw_links = array_values( $raw_links );
    } else {
        // A tour editor opened before this feature cannot safely overwrite saved links.
        foreach ( tpm9_tour_timeline( $post_id ) as $saved_step ) {
            if ( ! empty( $saved_step['links'] ) ) {
                return;
            }
        }
    }
    $steps = array();
    foreach ( $columns['type'] as $i => $type ) {
        $links = $has_link_fields && is_string( $raw_links[ $i ] ) ? json_decode( $raw_links[ $i ], true ) : array();
        if ( $has_link_fields && ( ! is_string( $raw_links[ $i ] ) || ! is_array( $links ) ) ) {
            return;
        }
        $steps[] = array(
            'type'     => $type,
            'title'    => $columns['title'][ $i ] ?? '',
            'detail'   => $columns['detail'][ $i ] ?? '',
            'duration' => $columns['duration'][ $i ] ?? '',
            'day'      => $columns['day'][ $i ] ?? '',
            'links'    => $links,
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
    tpm9_enqueue_style( 'tpm9-admin', 'assets/dist/admin.min.css' );
}
add_action( 'admin_enqueue_scripts', 'tpm9_timeline_admin_assets' );
