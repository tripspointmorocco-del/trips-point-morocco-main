<?php
/**
 * Settings → Language links: the subdomains of other language versions.
 *
 * Same screen, option (`tpm_subdomain_links`) and validation as the former Catalog
 * Display plugin; registered only when that plugin is inactive so it is never shown
 * twice. The links are rendered by tpm9_language_switcher() (inc/multilingual.php).
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Validate the rows: two- or three-letter code, a label, and an optional HTTPS URL
 * on a subdomain of this site (for example https://fr.example.com/).
 *
 * @param mixed $rows Submitted rows.
 * @return array
 */
function tpm9_sanitize_language_links( $rows ) {
    $saved  = array();
    $domain = preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) );
    foreach ( array_slice( (array) $rows, 0, 8 ) as $row ) {
        $row   = (array) $row;
        $url   = trim( (string) ( $row['url'] ?? '' ) );
        $code  = strtolower( sanitize_key( $row['code'] ?? '' ) );
        $label = sanitize_text_field( $row['label'] ?? '' );
        if ( '' === $url && '' === $code && '' === $label ) {
            continue;
        }
        $host    = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
        $bad_url = '' !== $url && (
            ! filter_var( $url, FILTER_VALIDATE_URL )
            || 'https' !== wp_parse_url( $url, PHP_URL_SCHEME )
            || wp_parse_url( $url, PHP_URL_USER )
            || substr( $host, -strlen( $domain ) - 1 ) !== '.' . $domain
            || 'www.' . $domain === $host
        );
        if ( ! preg_match( '/^[a-z]{2,3}$/D', $code ) || 'en' === $code || '' === $label || isset( $saved[ $code ] ) || $bad_url ) {
            add_settings_error( 'tpm_subdomain_links', 'invalid', __( 'Enter a unique language code, a label and a valid HTTPS subdomain URL, or leave the URL empty.', 'mde' ) );
            return get_option( 'tpm_subdomain_links', array() );
        }
        $saved[ $code ] = array(
            'code'  => $code,
            'label' => $label,
            'url'   => esc_url_raw( $url, array( 'https' ) ),
        );
    }
    return array_values( $saved );
}

function tpm9_register_language_links() {
    if ( tpm9_catalog_plugin_active() ) {
        return;
    }
    register_setting( 'tpm_language_options', 'tpm_subdomain_links', array(
        'type'              => 'array',
        'sanitize_callback' => 'tpm9_sanitize_language_links',
        'default'           => array(),
    ) );
}
add_action( 'admin_init', 'tpm9_register_language_links' );

function tpm9_language_links_menu() {
    if ( tpm9_catalog_plugin_active() ) {
        return;
    }
    add_options_page( __( 'Language links', 'mde' ), __( 'Language links', 'mde' ), 'manage_options', 'tpm-language-links', 'tpm9_language_links_page' );
}
add_action( 'admin_menu', 'tpm9_language_links_menu' );

function tpm9_language_links_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    $rows = array_values( (array) get_option( 'tpm_subdomain_links', array() ) );
    // Spanish, Italian and German are filled in, so only their address is left to add.
    $codes = array_map( static function ( $row ) {
        return strtolower( (string) ( $row['code'] ?? '' ) );
    }, $rows );
    foreach ( tpm9_default_languages() as $language ) {
        if ( ! in_array( $language['code'], $codes, true ) ) {
            $rows[] = $language;
        }
    }
    // Always offer two empty rows for new languages.
    $rows = array_merge( $rows, array_fill( 0, 2, array( 'code' => '', 'label' => '', 'url' => '' ) ) );
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'Language links', 'mde' ); ?></h1>
        <p><?php esc_html_e( 'English is this site. Add the other language versions by their subdomain. A language appears in the header, menu and footer once it has a URL. As soon as one language has a URL here, this list replaces the automatic Polylang switcher; clear every URL to go back to it.', 'mde' ); ?></p>
        <p><?php esc_html_e( 'Spanish, Italian and German are ready: paste each address (for example https://es.trips-point-morocco.com/) when that version is online, then Save. Clear a row to remove a language.', 'mde' ); ?></p>
        <form method="post" action="options.php">
            <?php settings_fields( 'tpm_language_options' ); ?>
            <table class="widefat striped" style="max-width:760px">
                <thead><tr>
                    <th scope="col"><?php esc_html_e( 'Code', 'mde' ); ?></th>
                    <th scope="col"><?php esc_html_e( 'Label', 'mde' ); ?></th>
                    <th scope="col"><?php esc_html_e( 'URL (https://fr.your-domain)', 'mde' ); ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ( $rows as $i => $row ) : ?>
                    <tr>
                        <td><input type="text" name="tpm_subdomain_links[<?php echo (int) $i; ?>][code]" value="<?php echo esc_attr( $row['code'] ?? '' ); ?>" size="4" maxlength="3" aria-label="<?php esc_attr_e( 'Code', 'mde' ); ?>" placeholder="fr"></td>
                        <td><input type="text" name="tpm_subdomain_links[<?php echo (int) $i; ?>][label]" value="<?php echo esc_attr( $row['label'] ?? '' ); ?>" aria-label="<?php esc_attr_e( 'Label', 'mde' ); ?>" placeholder="Français"></td>
                        <td><input type="url" class="regular-text" name="tpm_subdomain_links[<?php echo (int) $i; ?>][url]" value="<?php echo esc_attr( $row['url'] ?? '' ); ?>" aria-label="<?php esc_attr_e( 'URL', 'mde' ); ?>"></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php submit_button(); ?>
        </form>
    </div>
    <?php
}
