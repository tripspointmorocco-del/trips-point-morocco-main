<?php
/**
 * Multilingual helpers: Polylang, TranslatePress and WPML, with no hard dependency.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function tpm9_current_lang() {
    if ( function_exists( 'pll_current_language' ) ) {
        $lang = pll_current_language( 'slug' );
        if ( $lang ) return sanitize_key( $lang );
    }
    return sanitize_key( determine_locale() );
}
function tpm9_localized_home_url() {
    if ( function_exists( 'pll_home_url' ) ) {
        $url = pll_home_url();
        if ( $url ) return $url;
    }
    return home_url( '/' );
}
function tpm9_page_url( $path ) {
    $path = trim( (string) $path, '/' );
    if ( '' === $path ) return tpm9_localized_home_url();
    $page = get_page_by_path( $path );
    if ( $page instanceof WP_Post && 'publish' === $page->post_status ) {
        if ( function_exists( 'pll_get_post' ) ) {
            $translated_id = pll_get_post( $page->ID );
            if ( $translated_id && 'publish' === get_post_status( $translated_id ) ) {
                return get_permalink( $translated_id );
            }
        }
        return get_permalink( $page );
    }
    if ( function_exists( 'pll_home_url' ) ) {
        return trailingslashit( pll_home_url() ) . user_trailingslashit( $path );
    }
    return home_url( '/' . user_trailingslashit( $path ) );
}
function tpm9_tours_archive_url() {
    $url = post_type_exists( 'mde_tour' ) ? get_post_type_archive_link( 'mde_tour' ) : false;
    if ( $url ) return $url;
    return tpm9_page_url( 'tours' );
}

function tpm9_travel_guide_url() {
    $posts_page = (int) get_option( 'page_for_posts' );
    if ( $posts_page && function_exists( 'pll_get_post' ) ) {
        $posts_page = pll_get_post( $posts_page ) ?: $posts_page;
    }
    if ( $posts_page && 'publish' === get_post_status( $posts_page ) ) {
        return get_permalink( $posts_page );
    }

    foreach ( array( 'travel-guide', 'blogs', 'blog' ) as $guide_path ) {
        $guide_page = get_page_by_path( $guide_path );
        if ( $guide_page && 'publish' === $guide_page->post_status ) {
            return tpm9_page_url( $guide_path );
        }
    }

    return tpm9_localized_home_url();
}

/**
 * The other languages planned for the site, in switcher order after English. Each one is
 * offered on Settings → Language links and shows in the switcher once it has a URL.
 *
 * @return array<int, array{code:string,label:string,url:string}>
 */
function tpm9_default_languages() {
    return array(
        array( 'code' => 'en', 'label' => 'English', 'url' => '' ),
        array( 'code' => 'es', 'label' => 'Español', 'url' => '' ),
        array( 'code' => 'it', 'label' => 'Italiano', 'url' => '' ),
        array( 'code' => 'de', 'label' => 'Deutsch', 'url' => '' ),
    );
}

/**
 * Language subdomains saved under Settings → Language links (option `tpm_subdomain_links`,
 * shared with the former Catalog Display plugin so saved links carry over).
 *
 * @return array<int, array{code:string,label:string,url:string}> Rows with a code and label.
 */
function tpm9_subdomain_languages() {
    $rows  = array();
    $saved = get_option( 'tpm_subdomain_links', false );
    foreach ( (array) ( false === $saved ? tpm9_default_languages() : $saved ) as $row ) {
        if ( ! is_array( $row ) || empty( $row['code'] ) || empty( $row['label'] ) ) {
            continue;
        }
        $rows[] = array(
            'code'  => (string) $row['code'],
            'label' => (string) $row['label'],
            'url'   => isset( $row['url'] ) ? (string) $row['url'] : '',
            // Value of the hreflang attribute (set in Settings → Language links); defaults to the code.
            'hreflang' => ! empty( $row['hreflang'] ) ? (string) $row['hreflang'] : strtolower( (string) $row['code'] ),
        );
    }
    return $rows;
}

function tpm9_language_items() {
    $items = array();

    // Custom links (Settings → Language links) win over any translation plugin: when at least one
    // language has an address there, the switcher is exactly that list and nothing else.
    $custom = array_values( array_filter( tpm9_subdomain_languages(), static function ( $row ) {
        return '' !== $row['url'];
    } ) );
    if ( $custom ) {
        $home = wp_parse_url( (string) get_option( 'home' ) );
        $main = strtolower( preg_replace( '/^www\./', '', (string) ( $home['host'] ?? '' ) ) );
        $host = strtolower( preg_replace( '/^www\./', '', (string) preg_replace( '/:\d+$/', '', isset( $_SERVER['HTTP_HOST'] ) ? wp_unslash( $_SERVER['HTTP_HOST'] ) : '' ) ) );
        // English is added at the main address unless it has its own row (for example en.example.com).
        if ( ! in_array( 'en', wp_list_pluck( $custom, 'code' ), true ) ) {
            $items[] = array(
                'code'    => 'EN',
                'name'    => 'English',
                'url'     => ( ! empty( $home['scheme'] ) ? $home['scheme'] : 'https' ) . '://' . $main . '/',
                'hreflang' => 'en',
                'current' => '' === $host || $host === $main,
            );
        }
        foreach ( $custom as $row ) {
            $row_host = strtolower( (string) wp_parse_url( $row['url'], PHP_URL_HOST ) );
            $items[]  = array(
                'code'    => strtoupper( $row['code'] ),
                'name'    => $row['label'],
                'url'     => $row['url'],
                'hreflang' => $row['hreflang'],
                'current' => '' !== $row_host && $row_host === $host,
            );
        }
        return $items;
    }

    // Polylang: stays on the current translated page whenever a translation exists.
    if ( function_exists( 'pll_the_languages' ) ) {
        $langs = pll_the_languages( array( 'raw' => 1, 'hide_if_empty' => 0, 'hide_if_no_translation' => 0 ) );
        if ( is_array( $langs ) ) {
            foreach ( $langs as $lang ) {
                $code = isset( $lang['slug'] ) ? strtolower( (string) $lang['slug'] ) : '';
                $items[] = array(
                    'code'    => strtoupper( $code ),
                    'name'    => isset( $lang['name'] ) ? (string) $lang['name'] : strtoupper( $code ),
                    'url'     => isset( $lang['url'] ) ? (string) $lang['url'] : '',
                    'current' => ! empty( $lang['current_lang'] ),
                );
            }
        }
        return $items;
    }

    // TranslatePress.
    if ( function_exists( 'trp_custom_language_switcher' ) && apply_filters( 'trp_allow_tp_to_run', true ) ) {
        $langs = trp_custom_language_switcher();
        if ( is_array( $langs ) ) {
            $current_locale = determine_locale();
            foreach ( $langs as $lang ) {
                $raw_code = isset( $lang['short_language_name'] ) ? (string) $lang['short_language_name'] : ( isset( $lang['language_code'] ) ? (string) $lang['language_code'] : '' );
                $code = strtolower( substr( $raw_code, 0, 2 ) );
                $items[] = array(
                    'code'    => strtoupper( $code ),
                    'name'    => isset( $lang['language_name'] ) ? (string) $lang['language_name'] : strtoupper( $code ),
                    'url'     => isset( $lang['current_page_url'] ) ? (string) $lang['current_page_url'] : '',
                    'current' => isset( $lang['language_code'] ) && 0 === stripos( $current_locale, (string) $lang['language_code'] ),
                );
            }
        }
        return $items;
    }

    // No translation plugin: English here, other languages on their own subdomains
    // (Settings → Language links). Entries without a URL yet are left out.
    if ( ! function_exists( 'icl_get_languages' ) ) {
        $items[] = array(
            'code'    => 'EN',
            'name'    => 'English',
            'url'     => home_url( '/' ),
            'current' => true,
        );
        foreach ( tpm9_subdomain_languages() as $row ) {
            $items[] = array(
                'code'    => strtoupper( $row['code'] ),
                'name'    => $row['label'],
                'url'     => $row['url'],
                'current' => false,
            );
        }
        return $items;
    }

    // WPML compatibility without a hard dependency.
    if ( function_exists( 'icl_get_languages' ) ) {
        $langs = icl_get_languages( 'skip_missing=0&orderby=code' );
        if ( is_array( $langs ) ) {
            foreach ( $langs as $lang ) {
                $code = isset( $lang['language_code'] ) ? strtolower( (string) $lang['language_code'] ) : '';
                $items[] = array(
                    'code'    => strtoupper( $code ),
                    'name'    => ! empty( $lang['native_name'] ) ? (string) $lang['native_name'] : ( ! empty( $lang['translated_name'] ) ? (string) $lang['translated_name'] : strtoupper( $code ) ),
                    'url'     => isset( $lang['url'] ) ? (string) $lang['url'] : '',
                    'current' => ! empty( $lang['active'] ),
                );
            }
        }
    }
    return $items;
}

/**
 * Language links that lead somewhere: at least two distinct destinations.
 *
 * @return array<int, array{code:string,name:string,url:string,current:bool}>
 */
function tpm9_language_links() {
    $items = array();
    foreach ( tpm9_language_items() as $item ) {
        // Language part of a code or locale: 'fr', 'fr_FR' and 'fr-FR' give FR; 'ber' stays BER.
        $code = strtoupper( substr( preg_split( '/[_-]/', (string) ( $item['code'] ?? '' ) )[0], 0, 3 ) );
        $url  = (string) ( $item['url'] ?? '' );
        if ( '' === $code || '' === $url ) {
            continue;
        }
        $items[] = array(
            'code'    => $code,
            'name'    => ! empty( $item['name'] ) ? (string) $item['name'] : $code,
            'url'     => $url,
            'hreflang' => ! empty( $item['hreflang'] ) ? (string) $item['hreflang'] : strtolower( $code ),
            'current' => ! empty( $item['current'] ),
        );
    }
    if ( count( $items ) < 2 || count( array_unique( wp_list_pluck( $items, 'url' ) ) ) < 2 ) {
        return array();
    }
    return $items;
}

/**
 * Language switcher for the header, drawer and footer: a button showing the current
 * language that opens a menu of all of them.
 *
 * Nothing renders on a single-language install, so there are no dead links.
 *
 * @param string $context header | drawer | footer.
 */
function tpm9_language_switcher( $context = 'header' ) {
    $context = in_array( $context, array( 'drawer', 'footer' ), true ) ? $context : 'header';
    if ( ! get_theme_mod( 'mde_show_' . $context . '_language', true ) ) {
        return;
    }
    $items = tpm9_language_links();
    if ( ! $items ) {
        return;
    }
    $label = get_theme_mod( 'mde_ui_language', __( 'Language', 'mde' ) );

    $current = $items[0];
    foreach ( $items as $item ) {
        if ( $item['current'] ) {
            $current = $item;
            break;
        }
    }
    /* translators: %s: current language name. */
    $button_label = $current['code'] . ' — ' . sprintf( tpm9_format_mod( 'mde_ui_change_language', __( 'Change language, current: %s', 'mde' ) ), $current['name'] );

    // The same disclosure everywhere: one button for the current language, the others in its menu.
    echo '<details class="tp-lang tp-lang--' . esc_attr( $context ) . '" data-no-translation data-dismissable>';
    echo '<summary class="tp-lang__button" aria-label="' . esc_attr( $button_label ) . '">' . tpm9_icon( 'globe', 18 ) . '<span aria-hidden="true">' . esc_html( $current['code'] ) . '</span>' . tpm9_icon( 'chevron', 14, 'tp-lang__chevron' ) . '</summary>';
    echo '<nav class="tp-lang__menu" aria-label="' . esc_attr( $label ) . '"><ul>';
    foreach ( $items as $item ) {
        $lc = $item['hreflang'];
        printf(
            '<li><a href="%1$s" hreflang="%2$s" lang="%2$s"%3$s><span>%4$s</span>%5$s</a></li>',
            esc_url( $item['url'] ),
            esc_attr( $lc ),
            $item['current'] ? ' aria-current="page"' : '',
            esc_html( $item['name'] ),
            $item['current'] ? tpm9_icon( 'check', 16 ) : ''
        );
    }
    echo '</ul></nav></details>';
}

/**
 * Back-compat alias for templates written before 10.0.
 *
 * @param string $context header | drawer | footer.
 */
function tpm9512_language_button( $context = 'header' ) {
    tpm9_language_switcher( $context );
}

/**
 * <link rel="alternate" hreflang> tags in the head, from Settings → Language links.
 * Only when custom links are in use; Polylang's own tags are then dropped (see above).
 */
function tpm9_has_custom_language_links() {
    return (bool) array_filter( tpm9_subdomain_languages(), static function ( $row ) {
        return '' !== $row['url'];
    } );
}

/**
 * One set of hreflang tags only: when custom language links are in use they drive the
 * switcher, so Polylang's own tags (which point at its folders) are dropped. Two sets
 * with different addresses for the same language make search engines ignore both.
 */
function tpm9_drop_polylang_hreflang( $hreflangs ) {
    return tpm9_has_custom_language_links() ? array() : $hreflangs;
}
add_filter( 'pll_rel_hreflang_attributes', 'tpm9_drop_polylang_hreflang' );

function tpm9_hreflang_head() {
    if ( ! tpm9_has_custom_language_links() ) {
        return;
    }
    foreach ( tpm9_language_links() as $item ) {
        printf( '<link rel="alternate" hreflang="%s" href="%s">' . "\n", esc_attr( $item['hreflang'] ), esc_url( $item['url'] ) );
        if ( 'en' === strtolower( $item['code'] ) ) {
            printf( '<link rel="alternate" hreflang="x-default" href="%s">' . "\n", esc_url( $item['url'] ) );
        }
    }
}
add_action( 'wp_head', 'tpm9_hreflang_head', 5 );
