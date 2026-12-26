<?php
/**
 * Section blocks: every existing page section as a block the owner can add, remove
 * and reorder in the block editor.
 *
 * Each block is server-rendered by the template part the site already uses, so the
 * markup, CSS and behaviour are identical to today. Text and photos keep coming from
 * the same settings (edit them in the Homepage panel or the Customizer).
 *
 * Also registers the private `tpm_layout` post type: one record per page type that has
 * no content of its own (blog listing, tour, post). Its block list drives that template;
 * with no blocks saved, the template renders exactly as before.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Section block definitions. Names are stored in saved content: never rename them.
 *
 * @return array<string, array{title:string, part:string, group:string, single:bool, description:string}>
 */
function tpm9_section_block_defs() {
    $home = static function ( $slug, $title, $description, $single = true ) {
        return array(
            'title'       => $title,
            'part'        => 'template-parts/home/' . $slug,
            'group'       => 'home',
            'single'      => $single,
            'description' => $description,
        );
    };
    $post = static function ( $title, $description ) {
        return array( 'title' => $title, 'part' => '', 'group' => 'post', 'single' => true, 'description' => $description );
    };
    $blog = static function ( $title, $description ) {
        return array( 'title' => $title, 'part' => '', 'group' => 'blog', 'single' => true, 'description' => $description );
    };
    $tour = static function ( $title, $description ) {
        return array( 'title' => $title, 'part' => '', 'group' => 'tour', 'single' => true, 'description' => $description );
    };
    $archive = static function ( $title, $description ) {
        return array( 'title' => $title, 'part' => '', 'group' => 'archive', 'single' => true, 'description' => $description );
    };
    return array(
        'tours-hero'        => $archive( __( 'Tours hero', 'mde' ), __( 'Photo, heading, totals and introduction.', 'mde' ) ),
        'tours-results'     => $archive( __( 'Tour list and filters', 'mde' ), __( 'Type tabs, filters, tour cards and page numbers. Filled from your tours.', 'mde' ) ),
        'tours-category'    => $archive( __( 'Tour category text', 'mde' ), __( 'The text about the chosen tour type or destination.', 'mde' ) ),
        'tour-overview'     => $tour( __( 'Tour overview', 'mde' ), __( 'The overview text, highlights and who the tour suits.', 'mde' ) ),
        'tour-itinerary'    => $tour( __( 'Tour itinerary and map', 'mde' ), __( 'The route map and the day-by-day plan.', 'mde' ) ),
        'tour-included'     => $tour( __( 'Included and excluded', 'mde' ), __( 'What the price includes and what it does not.', 'mde' ) ),
        'tour-info'         => $tour( __( 'Good to know', 'mde' ), __( 'Languages, important information and who the tour is not suited to.', 'mde' ) ),
        'tour-faq'          => $tour( __( 'Tour questions (FAQ)', 'mde' ), __( 'Questions and answers for this tour.', 'mde' ) ),
        'tour-traveller-reviews' => $tour( __( 'Tour traveller reviews', 'mde' ), __( 'Approved reviews and the review form.', 'mde' ) ),
        'blog-header'       => $blog( __( 'Blog header and categories', 'mde' ), __( 'The page title, introduction and category chips.', 'mde' ) ),
        'blog-page-content' => $blog( __( 'Blog page text', 'mde' ), __( 'The text written in the Travel Guide page itself, shown above the posts.', 'mde' ) ),
        'blog-posts'        => $blog( __( 'Blog posts', 'mde' ), __( 'The featured post, the post grid and the page numbers.', 'mde' ) ),
        'blog-cta'          => $blog( __( 'Blog call to action', 'mde' ), __( 'The closing title and two buttons.', 'mde' ) ),
        'post-article'    => $post( __( 'Blog post article', 'mde' ), __( 'The post title, photo, text and call to action. Place other sections before or after it.', 'mde' ) ),
        'post-related'    => $post( __( 'Related travel guides', 'mde' ), __( 'Three more guides, chosen from the same category.', 'mde' ) ),
        'home-hero'       => $home( 'hero', __( 'Homepage hero', 'mde' ), __( 'Photo slider, headline and buttons.', 'mde' ) ),
        'home-trust'      => $home( 'trust', __( 'Trust bar', 'mde' ), __( 'Four short promises under the hero.', 'mde' ) ),
        'home-tours'      => $home( 'tours', __( 'Tours by category', 'mde' ), __( 'Tour cards grouped in tabs.', 'mde' ) ),
        'home-comparison' => $home( 'comparison', __( 'Desert comparison table', 'mde' ), __( 'Compare the desert trips side by side.', 'mde' ) ),
        'home-why'        => $home( 'why', __( 'Why book direct', 'mde' ), __( 'Four reasons to book with you.', 'mde' ) ),
        'home-story'      => $home( 'story', __( 'Our story', 'mde' ), __( 'Photo, text, figures and the extra story blocks.', 'mde' ) ),
        'home-faq'        => $home( 'faq', __( 'Questions (FAQ)', 'mde' ), __( 'Frequently asked questions.', 'mde' ) ),
        'home-reviews'    => $home( 'reviews', __( 'Traveller reviews', 'mde' ), __( 'Approved tour reviews.', 'mde' ) ),
        'home-blog'       => $home( 'blog', __( 'Travel guides', 'mde' ), __( 'Latest travel guide articles.', 'mde' ) ),
        'home-content'    => $home( 'content', __( 'Content from a page', 'mde' ), __( 'Shows the page chosen in the Customizer.', 'mde' ) ),
        'home-final'      => $home( 'final', __( 'Final call to action', 'mde' ), __( 'Closing title and two buttons.', 'mde' ) ),
    );
}

/**
 * Render one section block through its template part.
 */
function tpm9_render_section_block( $slug, $attrs = array() ) {
    $defs = tpm9_section_block_defs();
    if ( ! isset( $defs[ $slug ] ) ) {
        return '';
    }
    $part = $defs[ $slug ]['part'];
    $args = array();
    if ( 'archive' === $defs[ $slug ]['group'] ) {
        if ( ! is_post_type_archive( 'mde_tour' ) && ! is_tax( array( 'mde_destination', 'mde_tour_type' ) ) ) {
            return '';
        }
        if ( 'tours-results' === $slug ) {
            $part = 'template-parts/tours/archive-results';
        }
    } elseif ( 'tour' === $defs[ $slug ]['group'] ) {
        // Tour blocks print one section of the tour page, from the data single-mde_tour.php prepared.
        $args = tpm9_tour_layout_flags();
        if ( ! $args ) {
            return '';
        }
        // `tour-traveller-reviews` avoids the theme's older `tpm/tour-reviews` block (a review card grid).
        $part = 'template-parts/tour/section-' . ( 'tour-traveller-reviews' === $slug ? 'reviews' : substr( $slug, 5 ) );
    } elseif ( 'blog' === $defs[ $slug ]['group'] ) {
        // Blog blocks only make sense on the listing, with the query landing.php set.
        $args = tpm9_blog_layout_flags();
        if ( ! $args ) {
            return '';
        }
        $part = 'template-parts/blog/landing-' . ( 'blog-page-content' === $slug ? 'content' : substr( $slug, 5 ) );
    } elseif ( 'post' === $defs[ $slug ]['group'] ) {
        // Post blocks only make sense on a post, with the flags single.php set.
        if ( ! is_singular( 'post' ) ) {
            return '';
        }
        $part = 'post-article' === $slug ? 'template-parts/blog/post-article' : 'template-parts/blog/post-related';
        $args = tpm9_post_layout_flags();
    }
    ob_start();
    if ( 'tours-hero' === $slug ) {
        tpm9_tour_archive_hero();
    } elseif ( 'tours-category' === $slug ) {
        tpm9_tour_archive_category();
    } else {
        get_template_part( $part, null, $args );
    }
    $html = trim( (string) ob_get_clean() );
    if ( '' === $html ) {
        return '';
    }
    // The wrapper lets a section sit full width inside narrow page text (see 15-section-blocks.css).
    // It also carries the editor's colour, spacing and show/hide choices; with none chosen it is unchanged.
    $classes = 'tpm9-section-block tpm9-section-block--' . $slug;
    if ( ! empty( $attrs['hideMobile'] ) ) {
        $classes .= ' tpm9-hide-mobile';
    }
    if ( ! empty( $attrs['hideDesktop'] ) ) {
        $classes .= ' tpm9-hide-desktop';
    }
    if ( ! empty( $attrs['hideTablet'] ) ) {
        $classes .= ' tpm9-hide-tablet';
    }
    if ( in_array( $attrs['textSize'] ?? '', array( 'small', 'large', 'xlarge' ), true ) ) {
        $classes .= ' tpm9-text-' . $attrs['textSize'];
    }
    foreach ( array( 'textSizeTablet' => 'tablet', 'textSizeMobile' => 'phone' ) as $key => $device ) {
        if ( in_array( $attrs[ $key ] ?? '', array( 'normal', 'small', 'large', 'xlarge' ), true ) ) {
            $classes .= ' tpm9-text-' . $device . '-' . $attrs[ $key ];
        }
    }
    if ( ! empty( $attrs['backgroundColor'] ) || ! empty( $attrs['textColor'] ) || ! empty( $attrs['gradient'] ) || ! empty( $attrs['style'] ) ) {
        $classes .= ' tpm9-section-block--styled';
    }
    $wrapper = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes( array( 'class' => $classes ) ) : 'class="' . esc_attr( $classes ) . '"';
    // app.js fades these in on scroll (09-motion.css); reduced motion turns it off.
    $reveal = empty( $attrs['animate'] ) ? '' : ' data-reveal-group';
    return '<div ' . $wrapper . $reveal . '>' . $html . '</div>';
}

/**
 * Tour data (`ctx`) single-mde_tour.php hands to the tour blocks.
 */
function tpm9_tour_layout_flags( $set = null ) {
    static $flags = array();
    if ( is_array( $set ) ) {
        $flags = $set;
    }
    return $flags;
}

/**
 * Names of every block in a saved layout (children included).
 *
 * @return string[]
 */
function tpm9_layout_block_names( $type ) {
    $post = tpm9_layout_post( $type );
    if ( ! $post ) {
        return array();
    }
    $names = array();
    $walk  = static function ( $blocks ) use ( &$walk, &$names ) {
        foreach ( $blocks as $block ) {
            if ( ! empty( $block['blockName'] ) ) {
                $names[] = $block['blockName'];
            }
            if ( ! empty( $block['innerBlocks'] ) ) {
                $walk( $block['innerBlocks'] );
            }
        }
    };
    $walk( parse_blocks( $post->post_content ) );
    return array_values( array_unique( $names ) );
}

/**
 * Keep only the tour tabs whose section is in the saved layout, so the tab bar never links to
 * a section the owner removed. Unknown anchors are kept.
 */
function tpm9_tour_tabs_for_layout( $tabs ) {
    if ( ! tpm9_layout_post( 'tour' ) ) {
        return $tabs;
    }
    $present = tpm9_layout_block_names( 'tour' );
    $defs    = tpm9_section_block_defs();
    foreach ( array_keys( $tabs ) as $anchor ) {
        $slug = 'reviews' === $anchor ? 'tour-traveller-reviews' : 'tour-' . $anchor;
        if ( isset( $defs[ $slug ] ) && ! in_array( 'tpm/' . $slug, $present, true ) ) {
            unset( $tabs[ $anchor ] );
        }
    }
    return $tabs;
}

/**
 * Values template-parts/blog/landing.php hands to the blog blocks (the query and page).
 */
function tpm9_blog_layout_flags( $set = null ) {
    static $flags = array();
    if ( is_array( $set ) ) {
        $flags = $set;
    }
    return $flags;
}

/**
 * Values single.php hands to the post blocks (for example whether this is a travel guide).
 */
function tpm9_post_layout_flags( $set = null ) {
    static $flags = array();
    if ( is_array( $set ) ) {
        $flags = $set;
    }
    return $flags;
}

function tpm9_register_section_blocks() {
    $script = 'tpm9-section-blocks-editor';
    wp_register_script( $script, get_theme_file_uri( 'assets/js/section-blocks-editor.js' ), array(
        'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render', 'wp-data', 'wp-hooks', 'wp-compose',
    ), tpm9_asset_version( 'assets/js/section-blocks-editor.js' ), true );

    $editor = array();
    foreach ( tpm9_section_block_defs() as $slug => $def ) {
        $name = 'tpm/' . $slug;
        if ( WP_Block_Type_Registry::get_instance()->is_registered( $name ) ) {
            continue;
        }
        $settings = array(
            'api_version' => 3,
            'title'       => $def['title'],
            'description' => $def['description'],
            'category'    => 'tpm-sections',
            'attributes'  => array(
                'hideMobile'  => array( 'type' => 'boolean', 'default' => false ),
                'hideDesktop' => array( 'type' => 'boolean', 'default' => false ),
                'hideTablet'  => array( 'type' => 'boolean', 'default' => false ),
                'animate'     => array( 'type' => 'boolean', 'default' => false ),
                'textSizeTablet' => array( 'type' => 'string', 'default' => '', 'enum' => array( '', 'normal', 'small', 'large', 'xlarge' ) ),
                'textSizeMobile' => array( 'type' => 'string', 'default' => '', 'enum' => array( '', 'normal', 'small', 'large', 'xlarge' ) ),
                'textSize'    => array( 'type' => 'string', 'default' => '', 'enum' => array( '', 'small', 'large', 'xlarge' ) ),
            ),
            'supports'    => array(
                'html'            => false,
                'multiple'        => ! $def['single'],
                'customClassName' => false,
                'reusable'        => true, // Can be saved as a pattern and used on other pages.
                'color'           => array( 'background' => true, 'gradients' => true, 'text' => true, 'link' => false ),
                'spacing'         => array( 'padding' => true, 'margin' => true ),
            ),
        );
        register_block_type( $name, $settings + array(
            'editor_script'   => $script,
            'render_callback' => static function ( $attrs ) use ( $slug ) {
                return tpm9_render_section_block( $slug, (array) $attrs );
            },
        ) );
        $editor[ $name ] = $settings + array( 'group' => $def['group'] );
    }
    wp_add_inline_script( $script, 'window.TPM9SectionBlocks = ' . wp_json_encode( array(
        'blocks'     => $editor,
        'panelSlot'  => 'tpm9-home-panel/home',
        'icons'      => array_keys( tpm9_icon_paths() ),
        'editable'   => array( 'tpm/home-story' => 'story', 'tpm/home-trust' => 'trust', 'tpm/home-why' => 'why', 'tpm/home-final' => 'final', 'tpm/home-hero' => 'hero', 'tpm/home-comparison' => 'comparison', 'tpm/home-reviews' => 'reviews', 'tpm/home-faq' => 'faq', 'tpm/home-tours' => 'tours', 'tpm/home-blog' => 'blog' ),
    ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';', 'before' );
}
add_action( 'init', 'tpm9_register_section_blocks', 55 );

/**
 * Inserter category and pattern category for the theme's sections.
 */
function tpm9_section_block_categories( $categories ) {
    array_unshift( $categories, array( 'slug' => 'tpm-sections', 'title' => __( 'Trips Point sections', 'mde' ), 'icon' => null ) );
    return $categories;
}
add_filter( 'block_categories_all', 'tpm9_section_block_categories' );

function tpm9_button_icons( $html, $block ) {
    foreach ( array( 'tpmIcon' => true, 'tpmIconAfter' => false ) as $key => $before ) {
        $icon = tpm9_icon( (string) ( $block['attrs'][ $key ] ?? '' ), 18 );
        if ( '' === $icon ) {
            continue;
        }
        $pattern = $before ? '~(<(?:a|button)\b[^>]*wp-block-button__link[^>]*>)~' : '~(</(?:a|button)>)~';
        $html    = preg_replace_callback( $pattern, static function ( $m ) use ( $icon, $before ) {
            return $before ? $m[1] . $icon . ' ' : ' ' . $icon . $m[1];
        }, $html, 1 );
    }
    return $html;
}
add_filter( 'render_block_core/button', 'tpm9_button_icons', 10, 2 );

function tpm9_register_section_pattern_category() {
    register_block_pattern_category( 'tpm-sections', array( 'label' => __( 'Trips Point sections', 'mde' ) ) );
}
add_action( 'init', 'tpm9_register_section_pattern_category' );

/* Layouts for page types without content of their own ------------------------ */

/**
 * Page types that can have a block layout (slug => label).
 */
function tpm9_layout_types() {
    return array(
        'blog-listing' => __( 'Blog listing', 'mde' ),
        'tour'         => __( 'Single tour', 'mde' ),
        'tours'        => __( 'Tours archive', 'mde' ),
        'post'         => __( 'Blog post', 'mde' ),
        'header'       => __( 'Header', 'mde' ),
        'footer'       => __( 'Footer', 'mde' ),
        'announcement' => __( 'Announcement bar', 'mde' ),
        'popup'        => __( 'Popup', 'mde' ),
    );
}

function tpm9_register_layout_post_type() {
    register_post_type( 'tpm_layout', array(
        'labels'              => array( 'name' => __( 'Page layouts', 'mde' ), 'singular_name' => __( 'Page layout', 'mde' ) ),
        'public'              => false,
        'show_ui'             => true,
        'show_in_menu'        => false,
        'show_in_rest'        => true,
        'supports'            => array( 'title', 'editor', 'revisions' ),
        'capability_type'     => 'page',
        'map_meta_cap'        => true,
        'exclude_from_search' => true,
        'rewrite'             => false,
        'query_var'           => false,
        'can_export'          => true,
    ) );
}
add_action( 'init', 'tpm9_register_layout_post_type' );

/**
 * The live layout post for a page type, or null. A layout is live when it is published;
 * a draft keeps the owner's work but the page uses its built-in layout.
 */
function tpm9_layout_post( $type, $lang = null ) {
    if ( ! isset( tpm9_layout_types()[ $type ] ) ) {
        return null;
    }
    if ( null === $lang ) {
        $lang = tpm9_layout_current_lang();
    }
    $found = get_posts( array(
        'post_type'        => 'tpm_layout',
        'post_status'      => 'publish',
        'meta_key'         => '_tpm9_layout_type', // phpcs:ignore WordPress.DB.SlowDBQuery
        'meta_value'       => $type, // phpcs:ignore WordPress.DB.SlowDBQuery
        'posts_per_page'   => 20,
        'no_found_rows'    => true,
        'suppress_filters' => true,
    ) );
    // A live layout for the visitor's language wins; otherwise the shared one (no language).
    $shared = null;
    foreach ( $found as $post ) {
        $post_lang = (string) get_post_meta( $post->ID, '_tpm9_layout_lang', true );
        if ( '' !== $lang && $post_lang === $lang ) {
            return $post;
        }
        if ( '' === $post_lang ) {
            $shared = $post;
        }
    }
    return $shared;
}

/**
 * Site languages from Polylang as slug => name, or an empty array without it.
 */
function tpm9_layout_langs() {
    if ( ! function_exists( 'pll_languages_list' ) ) {
        return array();
    }
    $slugs = (array) pll_languages_list();
    $names = (array) pll_languages_list( array( 'fields' => 'name' ) );
    return count( $slugs ) === count( $names ) ? array_combine( $slugs, $names ) : array();
}

/**
 * Language of the current visitor, or '' without Polylang.
 */
function tpm9_layout_current_lang() {
    if ( ! function_exists( 'pll_current_language' ) ) {
        return '';
    }
    return (string) pll_current_language();
}

/**
 * Block markup that reproduces a page type's built-in layout, used as the starting point.
 */
function tpm9_layout_default_markup( $type ) {
    if ( 'footer' === $type && function_exists( 'tpm9_footer_editable_markup' ) ) {
        return tpm9_footer_editable_markup();
    }
    if ( in_array( $type, array( 'announcement', 'popup' ), true ) && function_exists( 'tpm9_notice_default_markup' ) ) {
        return tpm9_notice_default_markup( $type );
    }
    if ( 'tours' === $type ) {
        // The tour list is locked against removal: without it the page shows no tours.
        return "<!-- wp:tpm/tours-hero /-->\n\n<!-- wp:tpm/tours-results {\"lock\":{\"remove\":true}} /-->\n\n<!-- wp:tpm/tours-category /-->" . ( function_exists( 'tpm_catalog_hero' ) ? '' : "\n\n<!-- wp:tpm/home-final /-->" ); // The plugin's page has no closing banner.
    }
    $blocks = array(
        'header'       => array( 'site-brand', 'primary-menu', 'header-actions' ),
        'blog-listing' => array( 'blog-header', 'blog-page-content', 'blog-posts', 'blog-cta' ),
        'post'         => array( 'post-article', 'post-related' ),
        'tour'         => array( 'tour-overview', 'tour-itinerary', 'tour-included', 'tour-info', 'tour-faq', 'tour-traveller-reviews' ),
    );
    return implode( "\n\n", array_map( static function ( $slug ) {
        return '<!-- wp:tpm/' . $slug . ' /-->';
    }, $blocks[ $type ] ?? array() ) );
}

/**
 * Rendered layout for a page type, or '' so the template keeps its built-in markup.
 */
function tpm9_render_layout( $type ) {
    $post = tpm9_layout_post( $type );
    if ( ! $post || ! has_blocks( $post->post_content ) ) {
        return '';
    }
    $html = do_blocks( $post->post_content );
    return 'footer' === $type ? str_replace( '{year}', wp_date( 'Y' ), $html ) : $html;
}

/**
 * Give the editor the real site stylesheet on screens that preview section blocks
 * (pages and layouts), so a block looks in the editor like it does on the site.
 * WordPress scopes these rules to the editor canvas, and other screens are unchanged.
 */
function tpm9_section_preview_styles( $settings, $context ) {
    $post = isset( $context->post ) ? $context->post : null;
    if ( ! $post ) {
        return $settings;
    }
    // Layouts and every page (the homepage, About, Contact, Terms, Checkout and the rest).
    if ( 'tpm_layout' !== $post->post_type && 'page' !== $post->post_type ) {
        return $settings;
    }
    $file = TPM9_THEME_DIR . '/assets/dist/main.min.css';
    if ( is_readable( $file ) ) {
        $settings['styles'][] = array(
            'css'     => (string) file_get_contents( $file ), // phpcs:ignore WordPress.WP.AlternativeFunctions
            'baseURL' => get_theme_file_uri( 'assets/dist/' ),
        );
    }
    return $settings;
}
add_filter( 'block_editor_settings_all', 'tpm9_section_preview_styles', 20, 2 );

/* Homepage: block layout or classic layout ------------------------------------ */

/**
 * Whether a list of parsed blocks (or any of their children) holds a homepage section block.
 */
function tpm9_blocks_have_home_section( $blocks ) {
    foreach ( (array) $blocks as $block ) {
        if ( ! empty( $block['blockName'] ) && ( 0 === strpos( $block['blockName'], 'tpm/home-' ) || in_array( $block['blockName'], array( 'tpm/hero', 'tpm/tour-explorer', 'tpm/latest-guides' ), true) ) ) {
            return true;
        }
        if ( ! empty( $block['innerBlocks'] ) && tpm9_blocks_have_home_section( $block['innerBlocks'] ) ) {
            return true;
        }
    }
    return false;
}

/**
 * True when the front page's own content holds section blocks. Then the homepage prints
 * that content; otherwise it keeps the classic layout (order and switches from settings).
 */
function tpm9_home_uses_blocks( $post = null ) {
    $post = get_post( $post );
    return $post && 'page' === $post->post_type && has_blocks( $post->post_content )
        && tpm9_blocks_have_home_section( parse_blocks( $post->post_content ) );
}

/**
 * The homepage of every language: the front page plus its Polylang translations.
 *
 * @return int[] Page IDs, the main one first.
 */
function tpm9_home_front_ids() {
    $front = (int) get_option( 'page_on_front' );
    if ( ! $front ) {
        return array();
    }
    $ids = array( $front );
    if ( function_exists( 'pll_get_post' ) ) {
        foreach ( array_keys( tpm9_layout_langs() ) as $slug ) {
            $translated = (int) pll_get_post( $front, $slug );
            if ( $translated && ! in_array( $translated, $ids, true ) ) {
                $ids[] = $translated;
            }
        }
    }
    return $ids;
}

/**
 * Block markup that reproduces the classic homepage: same sections, same order, hidden
 * sections left out.
 */
function tpm9_home_build_markup() {
    $slugs = array();
    if ( get_theme_mod( 'mde_show_hero', true ) ) {
        $slugs[] = 'hero';
    }
    foreach ( tpm9_home_section_order() as $section ) {
        if ( 'content' === $section || get_theme_mod( 'mde_show_' . $section, true ) ) {
            $slugs[] = $section;
        }
    }
    $defs = tpm9_section_block_defs();
    $out  = array();
    foreach ( $slugs as $slug ) {
        if ( isset( $defs[ 'home-' . $slug ] ) ) {
            $out[] = '<!-- wp:tpm/home-' . $slug . ' /-->';
        }
    }
    return implode( "\n\n", $out );
}

/**
 * Switch the front page between block layout and classic layout.
 *
 * "build" replaces the page content with section blocks (the old content is kept in a meta
 * backup and in revisions). "reset" removes the section blocks so the classic layout returns.
 *
 * @return string|WP_Error New mode: "blocks" or "classic".
 */
function tpm9_home_switch_layout( $action, $id = 0 ) {
    $id = $id ? (int) $id : (int) get_option( 'page_on_front' );
    if ( $id && ! in_array( $id, tpm9_home_front_ids(), true ) ) {
        return new WP_Error( 'tpm9_not_home', __( 'That page is not a homepage.', 'mde' ), array( 'status' => 400 ) );
    }
    $post = $id ? get_post( $id ) : null;
    if ( ! $post || 'page' !== $post->post_type ) {
        return new WP_Error( 'tpm9_no_front_page', __( 'Choose a static front page in Settings → Reading first.', 'mde' ), array( 'status' => 400 ) );
    }
    if ( 'build' === $action ) {
        if ( ! tpm9_home_uses_blocks( $post ) && '' !== trim( $post->post_content ) && ! get_post_meta( $id, '_tpm9_content_before_blocks', true ) ) {
            update_post_meta( $id, '_tpm9_content_before_blocks', wp_slash( $post->post_content ) );
        }
        $result = wp_update_post( wp_slash( array( 'ID' => $id, 'post_content' => tpm9_home_build_markup() ) ), true );
        return is_wp_error( $result ) ? $result : 'blocks';
    }
    if ( 'reset' === $action ) {
        $kept = array();
        foreach ( parse_blocks( $post->post_content ) as $block ) {
            if ( ! tpm9_blocks_have_home_section( array( $block ) ) ) {
                $kept[] = $block;
            }
        }
        $content = serialize_blocks( $kept );
        if ( '' === trim( $content ) ) {
            $content = (string) get_post_meta( $id, '_tpm9_content_before_blocks', true );
        }
        $result = wp_update_post( wp_slash( array( 'ID' => $id, 'post_content' => $content ) ), true );
        return is_wp_error( $result ) ? $result : 'classic';
    }
    return new WP_Error( 'tpm9_bad_action', __( 'Unknown action.', 'mde' ), array( 'status' => 400 ) );
}
