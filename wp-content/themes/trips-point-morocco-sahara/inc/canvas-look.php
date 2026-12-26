<?php
/**
 * Colours and spacing of a page's sections, set in the canvas.
 *
 * Saved on the section's own block, so they move, copy and disappear with it. Visitors get one
 * small stylesheet in the head and a class on the section; a page without any gets nothing.
 *
 * @package TripsPoint
 */

defined( 'ABSPATH' ) || exit;

const TPM9_LOOK = 'tpm9Look';

/** CSS for each setting. {s} is the section and {v} the value. The canvas script fills in the same rules. */
function tpm9_look_rules() {
    // Form fields, solid buttons and boxes with their own background keep their own text colour.
    $own = array( '.tp-accordion__icon', '.tpm9-cv-handle', 'input', 'select', 'textarea', 'button' );
    $clear = ':is(.tp-btn--light,.tp-btn--outline,.tp-btn--text)'; // Buttons that show the section behind them.
    $cards = array( '.tp-tour-card', '.tp-post-card', '.tp-compare', '.tp-cta-card', '.tp-contact__card', '.tp-contact__form', '.tpm-enquiry form', '.tp-about__feature', '.is-style-article-callout' );
    foreach ( array_merge( array( '.tp-btn:not(' . $clear . ')', '.wp-block-button__link', '.tp-contact__intro' ), $cards ) as $box ) {
        array_push( $own, '{s} ' . $box, '{s} ' . $box . ' *' ); // Inside the section: it may be such a box itself.
    }
    $own = implode( ',', $own );
    return array(
        // Page text has no space around it, so a coloured one gets some.
        'bg'    => '{s}{background:{v}!important}{s}:not(.tp-section,.tp-trust,.tp-final,.tp-ourstory){padding:clamp(1.5rem,3vw,2.5rem) clamp(1rem,3vw,2rem)}',
        'color' => '{s},{s} :not(' . $own . '),{s} li:not(' . $own . ')::marker{color:{v}!important}'
            . '{s} ' . $clear . ':not(.tp-btn--text,' . $own . '){background:transparent!important;border-color:{v}!important}'
            . '{s} :is(' . implode( ',', $cards ) . '){color:var(--tp-ink)}',
        'size'  => '{s}:is(h1,h2,h3,h4,p),{s} :is(h1,h2,h3,h4,p,li,dt,dd,summary,figcaption,th,td){zoom:{v}%}{s} :is(li,dt,dd,summary,figcaption,th,td) :is(h1,h2,h3,h4,p,li){zoom:1}',
        'pad'   => '{s}{padding-block:{v}px!important}{s}.tp-hero{padding-top:calc(var(--tp-header-h) + var(--tp-admin-bar) + {v}px)!important}', // The header lies over the slideshow.
        'hide'  => '@media(max-width:767px){{s}{display:none!important}}',
    );
}

/** The class for a set of values: the same values share one. */
function tpm9_look_class( $row ) {
    return 'tpm9-look-' . substr( md5( wp_json_encode( $row ) ), 0, 8 );
}

/** Writes a section's settings on its block. */
function tpm9_look_set( $block, $look ) {
    $row = tpm9_style_row_clean( $look );
    if ( tpm9_style_row_clean( $block['attrs'][ TPM9_LOOK ] ?? null ) === $row ) {
        return $block;
    }
    if ( null === $block['blockName'] ) { // Text from before the block editor has nowhere to keep them.
        $block['blockName'] = 'core/freeform';
        $block              = tpm9_blk_group( array( 'className' => 'tpm9-text' ), 'div', array( $block ) );
    }
    unset( $block['attrs'][ TPM9_LOOK ] );
    if ( $row ) {
        $block['attrs'][ TPM9_LOOK ] = $row;
    }
    return $block;
}

add_filter( 'render_block', static function ( $html, $block ) {
    $row = empty( $block['attrs'][ TPM9_LOOK ] ) || tpm9_canvas_id() ? array() : tpm9_style_row_clean( $block['attrs'][ TPM9_LOOK ] ); // The canvas shows its own preview.
    if ( ! $row ) {
        return $html;
    }
    $tag = new WP_HTML_Tag_Processor( $html );
    while ( $tag->next_tag() ) {
        // A live section sits in a wrapper that has no box of its own.
        if ( ! $tag->has_class( 'tpm9-section-block' ) && ! in_array( $tag->get_tag(), array( 'STYLE', 'SCRIPT', 'LINK' ), true ) ) {
            $tag->add_class( tpm9_look_class( $row ) );
            break;
        }
    }
    return $tag->get_updated_html();
}, 20, 2 );

add_action( 'wp_head', static function () {
    $post = is_singular( 'page' ) && ! tpm9_canvas_id() ? get_queried_object() : null;
    if ( ! $post || false === strpos( $post->post_content, '"' . TPM9_LOOK . '"' ) ) {
        return;
    }
    $css = array();
    tpm9_page_blocks( parse_blocks( $post->post_content ), static function ( $n, $block ) use ( &$css ) {
        $row   = tpm9_style_row_clean( $block['attrs'][ TPM9_LOOK ] ?? null );
        $class = tpm9_look_class( $row );
        if ( $row && ! isset( $css[ $class ] ) ) {
            $css[ $class ] = '';
            foreach ( $row as $name => $value ) {
                $css[ $class ] .= strtr( tpm9_look_rules()[ $name ], array( '{s}' => 'body .' . $class . ':not(#_)', '{v}' => $value ) );
            }
        }
        return $block;
    } );
    echo '<style id="tpm9-look">' . implode( '', $css ) . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed rules with cleaned colours and numbers.
}, 101 );

/** What the canvas script needs. */
function tpm9_look_config() {
    return array(
        'rules' => array_replace( tpm9_look_rules(), array( 'hide' => '{s}{opacity:.45}' ) ), // Still there to edit, but faded.
        'text'  => tpm9_style_texts(),
    );
}

/* The page editor must know the setting, or it would drop it when the page is saved there. */
add_filter( 'register_block_type_args', static function ( $args, $name ) {
    if ( 0 === strpos( $name, 'tpm/' ) ) {
        $args['attributes'] = (array) ( $args['attributes'] ?? array() ) + array( TPM9_LOOK => array( 'type' => 'object' ) );
    }
    return $args;
}, 10, 2 );
add_action( 'enqueue_block_editor_assets', static function () {
    wp_add_inline_script( 'wp-hooks', 'wp.hooks.addFilter("blocks.registerBlockType","tpm9/look",function(s){return Object.assign({},s,{attributes:Object.assign({},s.attributes,{' . TPM9_LOOK . ':{type:"object"}})})});' );
} );
