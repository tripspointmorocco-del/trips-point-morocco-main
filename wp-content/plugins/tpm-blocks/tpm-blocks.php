<?php
/**
 * Plugin Name: Trips Point Morocco – Block Pack
 * Description: Sahara tour planning and title compatibility plus Native theme sections. Includes Tools → TPM Blocks.
 * Version: 1.2.1
 * Requires at least: 6.6
 * Requires PHP: 8.0
 * License: GPL-2.0-or-later
 */
namespace TripsPoint\BlockPack;
defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/sahara-extra.php';
require_once __DIR__ . '/route-map/route-map.php';
function native_ready() {
    return function_exists( 'tpm_native_inquiry_form' ) && function_exists( 'tpm92_meta' ) && function_exists( 'tpm9_tour_card' );
}

function display( $kind, $attrs, $saved, $block ) {
    static $running = array();
    if ( trim( $saved ) !== '' ) { return $saved; }
    if ( isset( $running[$kind] ) ) { return ''; }
    $running[$kind] = true;
    try {
        $id = absint( $block->context['postId'] ?? get_the_ID() );
        $native = native_ready();
        $home = str_starts_with( $kind, 'home/' );
        $site = in_array( $kind, array( 'site-header', 'site-footer', 'floating', 'contact', 'grid' ), true );
        if ( ! $site && ! $home ) {
            $post = get_post( $id );
            if ( ! $post || ( ! is_post_publicly_viewable( $post ) && ! current_user_can( 'read_post', $id ) ) || post_password_required( $post ) ) { return ''; }
            if ( $native && is_singular( 'tour' ) && doing_filter( 'the_content' ) && get_queried_object_id() === $id &&
                in_array( $kind, array( 'title','header','meta','gallery','facts','tabs','overview','content','highlights','itinerary','included','info','faq','reviews','booking','related','mobile-book','breadcrumbs' ), true ) ) { return ''; }
            if ( 'title' === $kind && 'trips-point-morocco-sahara' === get_template() && is_singular( 'mde_tour' ) && doing_filter( 'the_content' ) && $id === get_queried_object_id() ) { return ''; }
            if ( 'title' === $kind ) {
                $level = min( 6, max( 1, (int) ( $attrs['level'] ?? 1 ) ) );
                $class = 'tpm92-title';
                if ( in_array( $attrs['textAlign'] ?? '', array( 'left','right','center' ), true ) ) {
                    $class .= ' has-text-align-' . $attrs['textAlign'];
                }
                return sprintf( '<h%1$d %2$s>%3$s</h%1$d>', $level, get_block_wrapper_attributes( array( 'class' => $class ) ), esc_html( wp_strip_all_tags( get_the_title( $id ) ) ) );
            }
            if ( 'image' === $kind ) { return get_the_post_thumbnail( $id, 'large' ); }
            if ( 'content' === $kind ) {
                if ( doing_filter( 'the_content' ) ) { return ''; }
                return render_block( array( 'blockName'=>'core/post-content', 'attrs'=>array(), 'innerBlocks'=>array(), 'innerHTML'=>'', 'innerContent'=>array() ) );
            }
            if ( ! in_array( $post->post_type, array( 'tour','mde_tour' ), true ) ) { return ''; }
        }
        if ( ! $native ) { return ''; }
        if ( 'contact' === $kind ) { return do_shortcode( '[tpm_contact_form]' ); }
        if ( 'grid' === $kind ) { return do_shortcode( '[mde_tours]' ); }
        if ( in_array( $kind, array( 'duration','location','group_size','transport','cancellation','languages','private_shared' ), true ) ) {
            return esc_html( (string) tpm92_meta( $id, $kind ) );
        }
        ob_start();
        if ( $home ) {
            get_template_part( 'template-parts/' . $kind );
        } elseif ( 'site-header' === $kind ) {
            get_template_part( 'template-parts/header/site-header' );
            get_template_part( 'template-parts/header/drawer' );
        } elseif ( 'site-footer' === $kind ) {
            get_template_part( 'template-parts/footer/site-footer' );
        } elseif ( 'floating' === $kind ) {
            get_template_part( 'template-parts/footer/floating-actions' );
        } elseif ( 'card' === $kind ) {
            tpm9_tour_card( $id );
        } elseif ( 'rating' === $kind ) {
            $rating = tpm92_rating( $id );
            if ( $rating['count'] ) { echo tpm9_rating_html( $rating['average'], $rating['count'] ); }
        } elseif ( 'breadcrumbs' === $kind ) {
            tpm9_breadcrumbs( array( array( get_bloginfo( 'name' ), home_url( '/' ) ), array( get_the_title( $id ), '' ) ) );
        } elseif ( get_the_ID() === $id ) {
            require __DIR__ . '/tour.php';
        }
        return ob_get_clean();
    } finally {
        unset( $running[$kind] );
    }
}

add_action( 'init', static function () {
    $registry = \WP_Block_Type_Registry::get_instance();
    $map = json_decode( file_get_contents( __DIR__ . '/blocks.json' ), true );
    $sahara = 'trips-point-morocco-sahara' === get_template();
    if ( $sahara ) {
        // Preserve Sahara's existing rendering and route extraction.
        foreach ( array( 'tpm/tour-planning', 'tpm/page-header' ) as $legacy ) {
            if ( ! $registry->is_registered( $legacy ) ) {
                register_block_type( $legacy, array(
                    'api_version' => 3,
                    'attributes' => 'tpm/tour-planning' === $legacy ? array(
                        'fit' => array( 'type'=>'string', 'default'=>'' ),
                        'stops' => array( 'type'=>'string', 'default'=>'' ),
                    ) : array(),
                ) );
            }
        }
        add_action( 'enqueue_block_editor_assets', static function () {
            wp_enqueue_script( 'tpm-sahara-fields', plugins_url( 'sahara.js', __FILE__ ),
                array( 'wp-blocks','wp-block-editor','wp-components','wp-element' ), '1.2.1', true );
        }, 110 );
    }
    $list = array();
    foreach ( $map as $slug => $kind ) {
        $name = 'tpm/' . $slug;
        if ( $registry->is_registered( $name ) ) { continue; }
        $list[$name] = $kind;
        register_block_type( $name, array(
            'api_version'=>3,
            'uses_context'=>array( 'postId','postType' ),
            'attributes'=>array( 'level'=>array( 'type'=>'number','default'=>1 ), 'textAlign'=>array( 'type'=>'string' ) ),
            'supports'=>array( 'html'=>false ),
            'render_callback'=>static fn( $a, $s, $b ) => display( $kind, $a, $s, $b ),
        ) );
    }
    add_action( 'enqueue_block_editor_assets', static function () use ( $list ) {
        wp_enqueue_script( 'tpm-pack-editor', plugins_url( 'editor.js', __FILE__ ), array( 'wp-blocks','wp-block-editor','wp-element','wp-core-data','wp-data','wp-components' ), '1.2.1', true );
        wp_add_inline_script( 'tpm-pack-editor', 'window.tpmPack=' . wp_json_encode( array( 'blocks'=>$list, 'native'=>native_ready() ) ) . ';', 'before' );
    }, 100 );
}, 900 );

add_action( 'admin_menu', static function () {
    add_management_page( 'TPM Blocks', 'TPM Blocks', 'manage_options', 'tpm-block-report', static function () {
        global $wpdb;
        if ( ! current_user_can( 'manage_options' ) ) { return; }
        echo '<div class="wrap"><h1>TPM Blocks 1.2.1</h1><p>' . ( native_ready() ? 'Native theme helpers detected.' : ( 'trips-point-morocco-sahara' === get_template() ? 'Sahara mode: tour planning and automatic titles. Native-only widgets are unavailable.' : 'Native theme helpers missing.' ) ) . '</p>';
        echo '<p>Saved posts and templates only. Registration does not verify frontend rendering or the editor script.</p>';
        $found = array(); $variants = array();
        $last = 0;
        do {
            $rows = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_content FROM {$wpdb->posts} WHERE ID > %d AND post_type != 'revision' AND post_status NOT IN ('trash','auto-draft') AND post_content LIKE %s ORDER BY ID LIMIT 100", $last, '%wp:tpm/%' ) );
            foreach ( $rows as $row ) {
                $last = (int) $row->ID;
                preg_match_all( '~<!--\\s+wp:(tpm/[a-z0-9-]+)\\b~', $row->post_content, $matches );
                if ( false !== strpos( $row->post_content, 'wp:tpm/tour-part' ) ) {
                    collect_parts( parse_blocks( $row->post_content ), $variants );
                }
                foreach ( $matches[1] as $name ) { $found[$name] = 1 + ( $found[$name] ?? 0 ); }
            }
        } while ( count( $rows ) === 100 );
        foreach ( $variants as $v => $n ) {
            echo '<p>Tour part <code>' . esc_html( $v ) . '</code> × ' . (int) $n . ' — ' . ( in_array( $v, parts(), true ) ? 'Known layout' : 'Check original layout' ) . '</p>';
        }
        ksort( $found );
        if ( ! $found ) { echo '<p>No saved TPM blocks found in the database.</p>'; }
        foreach ( $found as $name => $count ) {
            echo '<p><code>' . esc_html( $name ) . '</code> × ' . (int) $count . ' — ' . ( \WP_Block_Type_Registry::get_instance()->is_registered( $name ) ? 'Registered in PHP' : '<strong>Missing</strong>' ) . '</p>';
        }
        echo '</div>';
    } );
} );
