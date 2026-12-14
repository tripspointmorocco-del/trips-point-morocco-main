<?php
defined( 'ABSPATH' ) || exit;

add_action( 'widgets_init', static function () {
    foreach ( array( 'header', 'footer' ) as $area ) {
        register_sidebar( array(
            'id' => 'tp-visual-' . $area,
            'name' => 'Visual ' . $area . ' (replaces default)',
            'description' => 'Add a Group with your complete layout. Remove all widgets to restore the theme version.',
            'before_sidebar' => '<' . $area . ' class="tp-visual-area">',
            'after_sidebar' => '</' . $area . '>',
            'before_widget' => '<div id="%1$s" class="%2$s">',
            'after_widget' => '</div>',
        ) );
    }
}, 11 );

add_action( 'admin_init', static function () {
    if ( ! current_user_can( 'manage_options' ) || get_role( 'tpm_content_editor' ) ) { return; }
    // Additive only. Never change existing users or existing roles.
    add_role( 'tpm_content_editor', 'Trips Content Editor', array_fill_keys( array(
        'read', 'upload_files', 'edit_posts', 'edit_others_posts', 'edit_published_posts',
        'edit_pages', 'edit_others_pages', 'edit_published_pages',
    ), true ) );
} );

add_action( 'wp_enqueue_scripts', static function () {
    wp_enqueue_style( 'tpm-visual', get_theme_file_uri( 'assets/visual.css' ), array(), TPM9_THEME_VERSION );
}, 40 );
add_action( 'after_setup_theme', static function () { add_editor_style( 'assets/visual.css' ); }, 20 );

function tpm_visual_parts() {
    return array(
        'hero' => 'Shared hero and tour finder', 'trust' => 'Travel benefits',
        'tours' => 'Featured tours by category', 'destinations' => 'Destinations',
        'comparison' => 'Desert comparison', 'story' => 'Company story',
        'gallery' => 'Photo gallery', 'reviews' => 'Traveller reviews',
        'faq' => 'Frequently asked questions', 'blog' => 'Travel guide',
        'why' => 'Why travel with us', 'final' => 'Shared call to action',
    );
}

add_shortcode( 'trip_section', static function ( $atts ) {
    static $active = array(), $counts = array();
    $key = sanitize_key( (string) ( $atts['name'] ?? '' ) );
    if ( ! isset( tpm_visual_parts()[ $key ] ) || isset( $active[ $key ] ) ) {
        return '';
    }
    $active[ $key ] = true;
    ob_start();
    get_template_part( 'template-parts/home/' . $key );
    $html = ob_get_clean();
    unset( $active[ $key ] );
    $counts[ $key ] = 1 + ( $counts[ $key ] ?? 0 );
    if ( $counts[ $key ] > 1 ) {
        // Keep repeated sections' local anchors and accessibility references distinct.
        $ids = array();
        $scan = new WP_HTML_Tag_Processor( $html );
        while ( $scan->next_tag() ) {
            $id = $scan->get_attribute( 'id' );
            if ( is_string( $id ) ) {
                $ids[ $id ] = $id . '-' . $key . '-' . $counts[ $key ];
            }
        }
        $scan = new WP_HTML_Tag_Processor( $html );
        while ( $scan->next_tag() ) {
            foreach ( array( 'id', 'for', 'aria-controls', 'aria-labelledby', 'aria-describedby', 'href' ) as $attr ) {
                $value = $scan->get_attribute( $attr );
                if ( ! is_string( $value ) ) { continue; }
                if ( 'href' === $attr ) {
                    if ( str_starts_with( $value, '#' ) && isset( $ids[ substr( $value, 1 ) ] ) ) {
                        $scan->set_attribute( $attr, '#' . $ids[ substr( $value, 1 ) ] );
                    }
                } else {
                    $new = implode( ' ', array_map( static fn( $word ) => $ids[ $word ] ?? $word, explode( ' ', $value ) ) );
                    if ( $new !== $value ) { $scan->set_attribute( $attr, $new ); }
                }
            }
        }
        return $scan->get_updated_html();
    }
    return $html;
} );

add_action( 'init', static function () {
    register_block_pattern_category( 'tpm-trips', array( 'label' => 'Trips Point Morocco' ) );
    $pattern = static function ( $slug, $name, $markup ) {
        register_block_pattern( 'tpm-trips/' . $slug, array(
            'title' => $name, 'categories' => array( 'tpm-trips' ), 'content' => $markup,
        ) );
    };
    $group = static function ( $name, $class, $body ) {
        $attrs = array( 'metadata' => array( 'name' => $name ), 'className' => $class );
        return '<!-- wp:group ' . wp_json_encode( $attrs ) . ' --><div class="wp-block-group ' . esc_attr( $class ) . '">' . $body . '</div><!-- /wp:group -->';
    };
    $short = static fn( $code ) => '<!-- wp:shortcode -->' . $code . '<!-- /wp:shortcode -->';
    $parts = array();
    foreach ( tpm_visual_parts() as $key => $title ) {
        $parts[ $key ] = $group( $title, 'tp-live', $short( '[trip_section name="' . $key . '"]' ) );
        $pattern( $key, $title, $parts[ $key ] );
    }
    $image = '<!-- wp:image /-->';
    $text = '<!-- wp:paragraph {"placeholder":"Description"} --><p></p><!-- /wp:paragraph -->';
    $buttons = '<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button {"metadata":{"name":"CTA button and link"}} --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button"></a></div><!-- /wp:button --></div><!-- /wp:buttons -->';
    $heading = static fn( $level, $label ) => '<!-- wp:heading ' . wp_json_encode( array( 'level' => $level, 'placeholder' => $label ) ) . ' --><h' . $level . ' class="wp-block-heading"></h' . $level . '><!-- /wp:heading -->';
    $hero = $group( 'Page hero', 'tp-module tp-split', $group( 'Hero text', 'tp-copy', $heading( 1, 'Hero title' ) . $text . $buttons ) . $image );
    $card = $group( 'Service card', 'tp-service', $image . $heading( 3, 'Service name' ) . $text . $buttons );
    $services = $group( 'Services', 'tp-module', $heading( 2, 'Services heading' ) . $group( 'Service cards', 'tp-services', str_repeat( $card, 3 ) ) );
    $pattern( 'testimonial', 'Editable testimonial', $group( 'Guest testimonial', 'tp-module', '<!-- wp:quote --><blockquote class="wp-block-quote"><!-- wp:paragraph {"placeholder":"Approved guest quote"} --><p></p><!-- /wp:paragraph --></blockquote><!-- /wp:quote -->' ) );
    $pattern( 'page-hero', 'Editable page hero', $hero );
    $pattern( 'services', 'Editable services grid', $services );
    $pattern( 'service', 'Single service card', $card );
    $pattern( 'contact', 'Contact inquiry form', $group( 'Contact form', 'tp-module', $short( '[tpm_contact_form]' ) ) );
    $pattern( 'home', 'Trips Point homepage', $hero . $parts['tours'] . $services . $parts['reviews'] . $parts['faq'] . $parts['final'] );
}, 20 );
