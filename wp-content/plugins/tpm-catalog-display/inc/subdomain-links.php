<?php
defined( 'ABSPATH' ) || exit;

// Remember which published entries to keep out of the English catalogue,
// without editing any translation or depending on Polylang afterwards.
add_action( 'admin_init', static function () {
    if ( ! current_user_can( 'manage_options' ) || ! taxonomy_exists( 'language' ) || ! function_exists( 'pll_languages_list' ) || wp_doing_ajax() ) return;
    $langs = array_diff( pll_languages_list(), array( 'en' ) );
    if ( ! $langs ) return;
    $hidden = array();
    foreach ( array( 'language', 'term_language' ) as $taxonomy ) {
        if ( ! taxonomy_exists( $taxonomy ) ) continue;
        $slugs = array();
        foreach ( $langs as $slug ) $slugs[] = 'language' === $taxonomy ? $slug : 'pll_' . $slug;
        $ids = get_terms( array( 'taxonomy'=>$taxonomy, 'hide_empty'=>false, 'slug'=>$slugs, 'fields'=>'ids' ) );
        if ( ! $ids || is_wp_error( $ids ) ) continue;
        $objects = get_objects_in_term( $ids, $taxonomy );
        if ( ! is_wp_error( $objects ) ) $hidden[$taxonomy] = array_map( 'absint', $objects );
    }
    if ( ! empty( $hidden['language'] ) ) update_option( 'tpm_english_exclusions', $hidden, false );
} );

function tpm_external_languages() {
    $entries = array( 'en'=>array( 'English',home_url( '/' ) ) );
    foreach ( (array) get_option( 'tpm_subdomain_links', array(
        array( 'code'=>'fr','label'=>'Français','url'=>'' ),
        array( 'code'=>'es','label'=>'Español','url'=>'' ),
    ) ) as $row ) {
        if ( ! empty( $row['code'] ) && ! empty( $row['label'] ) ) $entries[$row['code']] = array( $row['label'], $row['url'] ?? '' );
    }
    return $entries;
}

add_action( 'admin_init', static function () {
    register_setting( 'tpm_language_options', 'tpm_subdomain_links', array(
        'type'=>'array',
        'sanitize_callback'=>static function ( $rows ) {
            $saved = array();
            foreach ( array_slice( (array) $rows, 0, 8 ) as $row ) {
                $url = trim( $row['url'] ?? '' );
                $code = strtolower( sanitize_key( $row['code'] ?? '' ) );
                $label = sanitize_text_field( $row['label'] ?? '' );
                if ( ! $url && ! $code && ! $label ) continue;
                $host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
                $domain = preg_replace( '/^www\./', '', strtolower( wp_parse_url( home_url(), PHP_URL_HOST ) ) );
                if ( ! preg_match( '/^[a-z]{2,3}$/D', $code ) || 'en' === $code || ! $label || isset( $saved[$code] ) ||
                    ( $url && ( ! filter_var( $url, FILTER_VALIDATE_URL ) || 'https' !== wp_parse_url( $url, PHP_URL_SCHEME ) || wp_parse_url( $url, PHP_URL_USER ) || substr( $host, -strlen( $domain ) - 1 ) !== '.' . $domain || $host === 'www.' . $domain ) ) ) {
                    add_settings_error( 'tpm_subdomain_links','invalid','Enter a unique language code, a label and a valid HTTPS subdomain URL, or leave the URL empty.' );
                    return get_option( 'tpm_subdomain_links', array() );
                }
                $saved[$code] = array( 'code'=>$code, 'label'=>$label, 'url'=>esc_url_raw( $url, array( 'https' ) ) );
            }
            return array_values( $saved );
        },
    ) );
} );
add_action( 'admin_menu', static function () {
    add_options_page( 'Language links', 'Language links', 'manage_options', 'tpm-language-links', static function () {
        $rows = get_option( 'tpm_subdomain_links', array(
            array( 'code'=>'fr','label'=>'Français','url'=>'' ),
            array( 'code'=>'es','label'=>'Español','url'=>'' ),
        ) );
        $hidden = get_option( 'tpm_english_exclusions', array() );
        ?>
        <div class="wrap"><h1>Language links</h1>
        <p>English is the main site. A language without a URL is shown as unavailable in the header, mobile menu and footer. Add its HTTPS subdomain URL to enable it. Clear all three fields to remove a row.</p>
        <p><?php echo (int) count( $hidden['language'] ?? array() ); ?> translated records reserved outside the English catalogue.</p>
        <form action="options.php" method="post">
        <?php settings_fields( 'tpm_language_options' ); ?>
        <table class="widefat striped"><thead><tr><th>Code</th><th>Language name</th><th>Subdomain URL</th></tr></thead><tbody>
        <?php for ( $i=0; $i<min( 8, count( $rows )+2 ); $i++ ) : ?>
        <tr><?php foreach ( array( 'code','label','url' ) as $key ) : ?>
        <td><input type="<?php echo 'url' === $key ? 'url' : 'text'; ?>" aria-label="<?php echo esc_attr( $key . ' ' . ( $i+1 ) ); ?>" name="tpm_subdomain_links[<?php echo (int) $i; ?>][<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $rows[$i][$key] ?? '' ); ?>" <?php if ( 'url' === $key ) echo 'class="large-text" placeholder="https://fr.trips-point-morocco.com/"'; ?>></td>
        <?php endforeach; ?></tr>
        <?php endfor; ?></tbody></table><?php submit_button(); ?></form></div>
        <?php
    } );
} );

if ( is_admin() ) return;
add_action( 'pre_get_posts', static function ( $q ) {
    $hidden = get_option( 'tpm_english_exclusions', array() )['language'] ?? array();
    if ( ! $hidden || $q->is_singular() ) return;
    if ( $q->get( 'post__in' ) ) {
        $q->set( 'post__in', array_values( array_diff( $q->get( 'post__in' ), $hidden ) ) ?: array( 0 ) );
    } else {
        $q->set( 'post__not_in', array_unique( array_merge( (array) $q->get( 'post__not_in' ), $hidden ) ) );
    }
}, 110 );
add_filter( 'get_terms_args', static function ( $args, $taxonomies ) {
    if ( ! array_intersect( array( 'category','mde_tour_type','mde_destination' ), (array) $taxonomies ) ) return $args;
    $hidden = get_option( 'tpm_english_exclusions', array() )['term_language'] ?? array();
    if ( $hidden ) $args['exclude'] = array_unique( array_merge( wp_parse_id_list( $args['exclude'] ?? array() ), $hidden ) );
    return $args;
}, 100, 2 );

add_action( 'template_redirect', static function () {
    if ( is_preview() || wp_doing_ajax() || ! in_array( $_SERVER['REQUEST_METHOD'] ?? '', array( 'GET','HEAD' ), true ) ) return;
    $path = trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ), '/' );
    $hidden = get_option( 'tpm_english_exclusions', array() )['language'] ?? array();
    if ( preg_match( '~^(fr|es)(/|$)~', $path ) || ( is_singular() && in_array( get_queried_object_id(), $hidden, true ) ) ) {
        $target = preg_match( '~^(fr|es)/tours(/|$)~', $path ) ? '/tours/' : ( in_array( $path, array( 'fr','es' ), true ) ? '/' : '/travel-guide/' );
        if ( $target !== '/' && in_array( $_GET['type'] ?? '', array( 'desert-tours','day-trips-en','private-desert-tours-en','shared-desert-tours-en' ), true ) ) $target = add_query_arg( 'type', sanitize_key( $_GET['type'] ), $target );
        wp_safe_redirect( home_url( $target ), 302 );
        exit;
    }
}, -100 );

add_filter( 'theme_mod_mde_show_drawer_language', '__return_false' );
add_filter( 'theme_mod_mde_show_footer_language', '__return_false' );
function tpm_language_choices( $context ) {
    $footer = 'footer' === $context;
    $html = '<ul class="tpm-options tpm-options--' . esc_attr( $context ) . '">';
    foreach ( tpm_external_languages() as $code=>$item ) {
        $active = 'en' === $code;
        $url = esc_url( $item[1] );
        $name = esc_html( $item[0] );
        $html .= '<li>';
        $html .= $url ? '<a class="tpm-choice" href="' . $url . '" hreflang="' . esc_attr( $code ) . '"' . ( $active ? ' aria-current="true"' : '' ) . '>' : '<span class="tpm-choice" aria-disabled="true" title="Not available yet">';
        $html .= '<b aria-hidden="true">' . esc_html( strtoupper( $code ) ) . '</b><span lang="' . esc_attr( $code ) . '" class="' . ( $footer ? 'screen-reader-text' : 'tpm-language-name' ) . '">' . $name . '</span>';
        if ( ! $footer && $active ) $html .= tpm9_icon( 'check', 16 );
        if ( ! $url ) $html .= '<small' . ( $footer ? ' class="screen-reader-text"' : '' ) . '>Soon</small>';
        $html .= $url ? '</a></li>' : '</span></li>';
    }
    return $html . '</ul>';
}

// Add the two lists inside the existing theme sections, even without Polylang.
function tpm_language_template( $file ) {
    $file = wp_normalize_path( $file );
    return preg_match( '~/template-parts/(header/drawer|footer/site-footer)\.php$~', $file );
}
add_action( 'wp_before_load_template', static function ( $file ) {
    if ( tpm_language_template( $file ) ) ob_start();
}, 999 );
add_action( 'wp_after_load_template', static function ( $file ) {
    if ( ! tpm_language_template( $file ) ) return;
    $html = ob_get_clean();
    $footer = 'site-footer.php' === basename( $file );
    $context = $footer ? 'footer' : 'drawer';
    $section = $footer ? '<div class="tp-footer__lang"><h2 class="tp-footer__title">Language</h2>' : '<div class="tp-drawer__lang"><p class="tp-drawer__label">Language</p>';
    $section .= '<nav aria-label="Language">' . tpm_language_choices( $context ) . '</nav></div>';
    $end = $footer ? strrpos( $html, '</nav>', 0 ) : strrpos( $html, '</div>' );
    if ( $footer ) {
        $bottom = strpos( $html, 'tp-footer__bottom' );
        $end = strrpos( substr( $html, 0, $bottom ?: strlen( $html ) ), '</nav>' );
        if ( false !== $end ) $end += 6;
    }
    echo false === $end ? $html : substr_replace( $html, $section, $end, 0 );
}, 1 );
add_filter( 'theme_mod_mde_show_header_language', static function ( $show ) {
    // Not during wp_footer: the preview reads every setting there, and printing would break its script.
    if ( ! did_action( 'get_template_part_template-parts/header/site-header' ) || doing_action( 'wp_footer' ) || ! function_exists( 'tpm9_icon' ) ) return $show;
    echo '<details class="tp-lang tpm-subdomains" data-dismissable><summary class="tp-lang__button" aria-label="Language: English">' . tpm9_icon( 'globe', 18 ) . '<span>EN</span></summary><nav class="tp-lang__menu" aria-label="Language">' . tpm_language_choices( 'header' ) . '</nav></details>';
    return false;
}, 99 );
add_action( 'wp_head', static function () {
    echo '<style>.tp-header .tpm-subdomains{display:block}.tpm-subdomains summary::after{display:none}.tpm-subdomains summary{list-style:none}@media(max-width:600px){.tp-header .tpm-subdomains summary{padding:.35rem;gap:.2rem;font-size:.72rem}.tp-header .tp-header__actions{gap:.25rem}.tp-header .tp-brand{min-width:0}.tp-header .tp-brand__text{min-width:0}}</style>';
}, 101 );
