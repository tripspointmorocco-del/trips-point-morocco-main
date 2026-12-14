<?php
namespace TripsPoint\BlockPack;
defined( 'ABSPATH' ) || exit;

function parts() {
    static $list;
    return $list ??= json_decode( file_get_contents( __DIR__ . '/parts.json' ), true );
}
function section_key( $attrs ) {
    foreach ( array( 'part','section','variant','type','slug','name','key','area','layout' ) as $key ) {
        if ( ! empty( $attrs[$key] ) && is_string( $attrs[$key] ) ) {
            $val = preg_replace( '/^tour-/', '', str_replace( '_','-',sanitize_key( $attrs[$key] ) ) );
            return array( 'good-to-know'=>'info','faqs'=>'faq','inclusions'=>'included','includes'=>'included','booking-card'=>'booking','sidebar'=>'booking','mobile-booking'=>'mobile-book','related-tours'=>'related','quick-facts'=>'facts','navigation'=>'tabs','description'=>'overview' )[$val] ?? $val;
        }
    }
    return 'unspecified';
}
function collect_parts( $blocks, &$variants ) {
    foreach ( $blocks as $b ) {
        if ( 'tpm/tour-part' === $b['blockName'] ) {
            $v = section_key( $b['attrs'] );
            $variants[$v] = 1 + ( $variants[$v] ?? 0 );
        }
        if ( $b['innerBlocks'] ) { collect_parts( $b['innerBlocks'], $variants ); }
    }
}
function sahara_render( $slug, $attrs, $saved, $block ) {
    if ( trim( $saved ) !== '' ) { return $saved; }
    $id = absint( $block->context['postId'] ?? get_the_ID() );
    $post = $id ? get_post( $id ) : null;
    if ( $post && ( post_password_required( $post ) || ( ! is_post_publicly_viewable( $post ) && ! current_user_can( 'read_post', $id ) ) ) ) { return ''; }
    if ( 'tour-part' === $slug ) {
        $part = section_key( $attrs );
        if ( ! $post || $post->post_type !== 'mde_tour' || get_the_ID() !== $id || ! in_array( $part, parts(), true ) || doing_filter( 'the_content' ) || ! is_singular( 'mde_tour' ) ) { return ''; }
        foreach ( array( 'tpm92_gallery','tpm92_lines','tpm92_meta','tpm92_money','tpm92_num','tpm92_rating','tpm9_booking_available','tpm9_breadcrumbs','tpm9_format_mod','tpm9_icon','tpm9_localized_home_url','tpm9_meeting_map','tpm9_page_url','tpm9_rating_html','tpm9_related_tour_ids','tpm9_section_head','tpm9_tour_card','tpm9_tours_archive_url','tpm9_whatsapp_chat_url' ) as $fn ) {
            if ( ! function_exists( $fn ) ) { return ''; }
        }
        ob_start();
        require __DIR__ . '/sahara-tour.php';
        return ob_get_clean();
    }
    if ( 'language-switcher' === $slug && function_exists( 'tpm9_language_switcher' ) ) {
        ob_start();
        tpm9_language_switcher( $attrs['context'] ?? $attrs['location'] ?? 'header' );
        return ob_get_clean();
    }
    if ( 'breadcrumbs' === $slug && $post && function_exists( 'tpm9_breadcrumbs' ) ) {
        $trail = array( array( get_bloginfo( 'name' ), home_url( '/' ) ) );
        if ( 'mde_tour' === $post->post_type && get_post_type_archive_link( 'mde_tour' ) ) {
            $trail[] = array( get_post_type_object( 'mde_tour' )->labels->name, get_post_type_archive_link( 'mde_tour' ) );
        }
        $trail[] = array( get_the_title( $id ), '' );
        ob_start();
        tpm9_breadcrumbs( $trail );
        return ob_get_clean();
    }
    if ( 'article-meta' === $slug && $post ) {
        return '<div ' . get_block_wrapper_attributes() . '><time datetime="' . esc_attr( get_the_date( 'c', $id ) ) . '">' . esc_html( get_the_date( '', $id ) ) . '</time> ' . wp_kses_post( get_the_category_list( ', ', '', $id ) ) . '</div>';
    }
    if ( 'guide-categories' === $slug ) {
        $cats = wp_list_categories( array( 'echo'=>false,'title_li'=>'','hide_empty'=>true,'show_option_none'=>'' ) );
        return trim( $cats ) ? '<ul ' . get_block_wrapper_attributes() . '>' . $cats . '</ul>' : '';
    }
    if ( 'contact-details' === $slug && function_exists( 'tpm9_opt' ) ) {
        $phone = (string) tpm9_opt( 'phone' );
        $mail = sanitize_email( tpm9_opt( 'email' ) );
        $links = array();
        if ( $phone && preg_replace( '/\D/', '', $phone ) !== '212600000000' ) {
            $links[] = '<a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/','',$phone ) ) . '">' . esc_html( $phone ) . '</a>';
        }
        if ( $mail ) { $links[] = '<a href="mailto:' . esc_attr( $mail ) . '">' . esc_html( $mail ) . '</a>'; }
        $chat = function_exists( 'tpm9_whatsapp_chat_url' ) ? tpm9_whatsapp_chat_url() : '';
        if ( $chat ) { $links[] = '<a href="' . esc_url( $chat ) . '">WhatsApp</a>'; }
        return $links ? '<address ' . get_block_wrapper_attributes() . '>' . implode( '<br>', $links ) . '</address>' : '';
    }
    return '';
}
add_action( 'init', static function () {
    if ( 'trips-point-morocco-sahara' !== get_template() ) { return; }
    $names = array();
    $schema = array_fill_keys( array( 'part','section','variant','type','slug','name','key','area','layout','context','location','title','label','align','anchor' ), array( 'type'=>'string' ) );
    foreach ( array( 'article-meta','breadcrumbs','contact-details','guide-categories','language-switcher','tour-part' ) as $slug ) {
        $name = 'tpm/' . $slug;
        if ( \WP_Block_Type_Registry::get_instance()->is_registered( $name ) ) { continue; }
        register_block_type( $name, array(
            'api_version'=>3, 'uses_context'=>array( 'postId','postType' ), 'attributes'=>$schema,
            'render_callback'=>static fn( $a,$s,$b ) => sahara_render( $slug,$a,$s,$b ),
        ) );
        $names[] = $name;
    }
    add_action( 'enqueue_block_editor_assets', static function () use ( $schema,$names ) {
        wp_enqueue_script( 'tpm-sahara-extra', plugins_url( 'extra.js', __FILE__ ), array( 'wp-blocks','wp-block-editor','wp-components','wp-element' ), '1.2.1', true );
        wp_add_inline_script( 'tpm-sahara-extra', 'window.tpmExtra=' . wp_json_encode( array( 'names'=>$names,'schema'=>$schema,'parts'=>parts() ) ) . ';', 'before' );
    }, 111 );
}, 999 );
