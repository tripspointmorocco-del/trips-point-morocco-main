<?php
/**
 * Tour fields registered with WordPress, so the block editor and the REST API know them
 * (audit Stage 9). The booking plugin still owns the editing screen and saves the values;
 * nothing is sanitised differently here.
 *
 * Only the fields the public tour page shows are exposed. Booking internals (capacity,
 * blocked dates, payment options) stay out of the REST API.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Public tour fields (without the _mde_ prefix) and their descriptions.
 *
 * @return array<string, string>
 */
function tpm9_tour_meta_fields() {
    return array(
        'price'          => 'Price per adult (number or text such as "195")',
        'old_price'      => 'Earlier price, only when the tour was really sold at it',
        'currency'       => 'Currency code, e.g. EUR',
        'duration'       => 'Duration, e.g. "3 Days / 2 Nights"',
        'location'       => 'Route, e.g. "Marrakech → Merzouga"',
        'private_shared' => 'Private or Shared',
        'group_size'     => 'Group size',
        'transport'      => 'Transport',
        'languages'      => 'Guide languages, comma separated',
        'start_time'     => 'Start time',
        'meeting_point'  => 'Meeting point',
        'cancellation'   => 'Cancellation terms',
        'highlights'     => 'Highlights, one per line',
        'itinerary'      => 'Itinerary, one day per line: Title | Description | Day label',
        'included'       => 'Included, one per line',
        'excluded'       => 'Not included, one per line',
        'important_info' => 'What to bring and know, one per line',
        'not_suitable'   => 'Not suitable for, one per line',
        'faq'            => 'FAQ, one per line: Question | Answer',
        'gallery_ids'    => 'Gallery image IDs, comma separated',
    );
}

add_action( 'init', static function () {
    if ( ! post_type_exists( 'mde_tour' ) ) {
        return;
    }
    // REST only returns registered meta for post types that support custom fields.
    add_post_type_support( 'mde_tour', 'custom-fields' );
    foreach ( tpm9_tour_meta_fields() as $key => $description ) {
        register_post_meta( 'mde_tour', '_mde_' . $key, array(
            'type'          => 'string',
            'description'   => $description,
            'single'        => true,
            'show_in_rest'  => true,
            'auth_callback' => static function ( $allowed, $meta_key, $post_id ) {
                return current_user_can( 'edit_post', $post_id );
            },
        ) );
    }
}, 20 );

// The custom-fields support above would add WordPress's raw "Custom Fields" box to the
// classic tour screen; the booking plugin's own fields are the place to edit tours.
add_action( 'add_meta_boxes_mde_tour', static function () {
    remove_meta_box( 'postcustom', 'mde_tour', 'normal' );
}, 20 );
