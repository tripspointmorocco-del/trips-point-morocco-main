<?php
/**
 * The header and footer in the canvas: logo, name, menu, footer texts and links.
 *
 * They are the same on every page and live in the theme settings (the name and tagline in the
 * site's own options), so any tour or page open in the canvas can change them.
 *
 * @package TripsPoint
 */

defined( 'ABSPATH' ) || exit;

/** Settings the canvas may change: name => array( kind, value when never set, label ). */
function tpm9_site_fields() {
    return array(
        'custom_logo'            => array( 'image', 0, __( 'Logo', 'mde' ) ),
        'mde_logo_small'         => array( 'image', 0, __( 'Logo on phones', 'mde' ) ),
        'mde_show_site_title'    => array( 'switch', 1, __( 'Show the name beside the logo', 'mde' ) ),
        'blogname'               => array( 'title', '', __( 'Site name', 'mde' ) ),
        'blogdescription'        => array( 'text', '', __( 'Line under the name', 'mde' ) ),
        'mde_menu_fallback'      => array( 'menu', tpm9_menu_fallback_default(), __( 'Menu', 'mde' ) ),
        'mde_book_label'         => array( 'title', __( 'Book now', 'mde' ), __( 'Text on the booking button', 'mde' ) ),
        'mde_footer_about'       => array( 'body', tpm9_copy_defaults()['mde_footer_about'], __( 'About your company', 'mde' ) ),
        'mde_address'            => array( 'text', '', __( 'Address', 'mde' ) ),
        'mde_phone'              => array( 'phone', '', __( 'Phone', 'mde' ) ),
        'mde_email'              => array( 'email', '', __( 'Email', 'mde' ) ),
        'mde_hours'              => array( 'text', '', __( 'Opening hours', 'mde' ) ),
        'mde_facebook'           => array( 'url', '', 'Facebook' ),
        'mde_instagram'          => array( 'url', '', 'Instagram' ),
        'mde_youtube'            => array( 'url', '', 'YouTube' ),
        'mde_tripadvisor'        => array( 'url', '', 'Tripadvisor' ),
        'mde_footer_tours_title' => array( 'title', __( 'Desert tours', 'mde' ), __( 'Column title', 'mde' ) ),
        'mde_footer_trips_title' => array( 'title', __( 'Day trips', 'mde' ), __( 'Column title', 'mde' ) ),
        'mde_footer_info_title'  => array( 'title', __( 'Help and info', 'mde' ), __( 'Column title', 'mde' ) ),
        'mde_footer_tours_links' => array( 'links', "All Desert Tours|\nPrivate Sahara Tours|\nShared Group Desert Tours|", __( 'Footer links', 'mde' ) ),
        'mde_footer_trips_links' => array( 'links', "All Day Trips|\nAtlas Mountains|\nEssaouira|", __( 'Footer links', 'mde' ) ),
        'mde_footer_links_links' => array( 'links', "About Us|about\nContact Us|contact\nTravel Guide|travel-guide", __( 'Footer links', 'mde' ) ),
        'mde_footer_rights'      => array( 'text', __( 'All rights reserved.', 'mde' ), __( 'Rights text', 'mde' ) ),
        'mde_license'            => array( 'text', '', __( 'Licence number', 'mde' ) ),
    );
}

/** The site name and tagline are WordPress options; everything else is a theme setting. */
function tpm9_site_is_option( $key ) {
    return in_array( $key, array( 'blogname', 'blogdescription' ), true );
}

/** Whether this person may change the header and footer. */
function tpm9_site_allowed() {
    return current_user_can( 'edit_theme_options' ) && current_user_can( 'manage_options' );
}

/** Current values as saved, before plugins adjust them for display. */
function tpm9_site_values() {
    $values = array();
    foreach ( tpm9_site_fields() as $key => $field ) {
        $value = tpm9_canvas_raw_setting( $key ) ?? $field[1];
        if ( in_array( $field[0], array( 'image', 'switch' ), true ) ) {
            $value = (int) $value;
        } else {
            $value = str_replace( "\r\n", "\n", (string) $value );
            $value = tpm9_site_is_option( $key ) ? wp_specialchars_decode( $value, ENT_QUOTES ) : $value;
        }
        $values[ $key ] = $value;
    }
    return $values;
}

/** Whether the header and footer can be edited in the open canvas. */
function tpm9_canvas_site() {
    return ( tpm9_canvas_id() || tpm9_canvas_listing() ) && tpm9_site_allowed();
}

/** Escaped footer text; in the canvas, wrapped so it can be edited. */
function tpm9_canvas_site_text( $key, $value ) {
    $text = esc_html( $value );
    return tpm9_canvas_site() ? '<span data-tpm9-site="' . esc_attr( $key ) . '">' . $text . '</span>' : $text;
}

/** What the canvas script needs, or null when this person may not edit the header and footer. */
function tpm9_site_config() {
    if ( ! tpm9_canvas_site() ) {
        return null;
    }
    $menus = admin_url( 'nav-menus.php' );
    $lists = array();
    foreach ( array( 'primary' => 'mde_menu_fallback', 'footer_tours' => 'mde_footer_tours_links', 'footer_trips' => 'mde_footer_trips_links', 'footer_links' => 'mde_footer_links_links' ) as $location => $key ) {
        $lists[ $key ] = has_nav_menu( $location ) ? $menus : ''; // A WordPress menu is shown instead of these lines.
    }
    if ( '' !== trim( tpm9_header_menu_links() ) ) {
        $lists['mde_menu_fallback'] = (string) get_edit_post_link( tpm9_layout_post( 'header' ), 'raw' );
    }
    $places = array( 'tours' => __( 'All tours', 'mde' ) );
    foreach ( get_pages( array( 'sort_column' => 'post_title' ) ) as $page ) {
        $path = str_replace( untrailingslashit( home_url() ), '', get_permalink( $page ) );
        $places[ $path ] = html_entity_decode( get_the_title( $page ), ENT_QUOTES, 'UTF-8' );
    }
    return array(
        'values'  => tpm9_site_values(),
        'labels'  => array_map( static function ( $field ) {
            return $field[2];
        }, tpm9_site_fields() ),
        'lists'   => $lists,
        'places'  => $places,
        'images'  => current_user_can( 'upload_files' ),
        'text'    => array(
            'open'     => __( 'Header and footer', 'mde' ),
            'note'     => __( 'The header and footer are the same on every page.', 'mde' ),
            'logo'     => __( 'Logo and name', 'mde' ),
            'menu'     => __( 'Menu', 'mde' ),
            'links'    => __( 'Footer links', 'mde' ),
            'social'   => __( 'Social media', 'mde' ),
            'texts'    => __( 'Footer texts', 'mde' ),
            'pick'     => __( 'Choose photo', 'mde' ),
            'noPhone'  => __( 'Use the main logo', 'mde' ),
            'nameNote' => __( 'The site name is also used in search results and emails.', 'mde' ),
            'label'    => __( 'Text', 'mde' ),
            'url'      => __( 'Address', 'mde' ),
            'sub'      => __( 'Put in the dropdown above', 'mde' ),
            'main'     => __( 'Take out of the dropdown', 'mde' ),
            'addLink'  => __( 'Add a link', 'mde' ),
            'linkNote' => __( 'Pick one of your pages, or paste a full address (https://…). A tour type without tours stays hidden on the site.', 'mde' ),
            'elsewhere' => __( 'This list is managed in WordPress. Edit it there', 'mde' ),
            'socialNote' => __( 'Paste the address of your profile. Leave it empty to hide the icon.', 'mde' ),
            'cancel'   => __( 'Cancel', 'mde' ),
            'later'    => __( 'Save to see this change on the page.', 'mde' ),
        ),
    );
}

/** One cleaned "Label|address" line, or an error text for the address. */
function tpm9_site_link_line( $line, $menu ) {
    $line  = ltrim( $line );
    $child = $menu && 0 === strpos( $line, '-' );
    $parts = explode( '|', $child ? substr( $line, 1 ) : $line, 2 );
    $label = ltrim( sanitize_text_field( $parts[0] ), '- ' );
    $url   = trim( $parts[1] ?? '' );
    if ( '' === $label ) {
        return '' === $url ? '' : new WP_Error( 'tpm9_link', __( 'Every link needs a text.', 'mde' ), array( 'status' => 400 ) );
    }
    if ( '' !== $url && ! preg_match( '~^(tours(\?[\w=&%.-]+)?|about|contact|travel-guide|plan-your-trip)$~', $url ) ) {
        $clean = preg_match( '~^(https?://[^\s/]+|/|#|mailto:|tel:)~i', $url ) ? esc_url_raw( $url ) : '';
        if ( '' === $clean ) {
            /* translators: %s: text of the link. */
            return new WP_Error( 'tpm9_link', sprintf( __( 'The address of “%s” does not look right. Use a full address such as https://… or a path such as /contact/.', 'mde' ), $label ), array( 'status' => 400 ) );
        }
        $url = $clean;
    }
    return ( $child ? '- ' : '' ) . $label . '|' . $url;
}

/**
 * Checks the edited header and footer parts.
 *
 * @param array $data What the canvas sent: 'site' new values, 'siteWas' the values it started from.
 * @return array|WP_Error Settings to write.
 */
function tpm9_site_changes( $data ) {
    $edits = isset( $data['site'] ) && is_array( $data['site'] ) ? array_intersect_key( array_filter( $data['site'], 'is_scalar' ), tpm9_site_fields() ) : array();
    if ( ! $edits ) {
        return array();
    }
    if ( ! tpm9_site_allowed() ) {
        return new WP_Error( 'tpm9_site', __( 'Only an administrator can change the header and footer.', 'mde' ), array( 'status' => 403 ) );
    }
    $error = static function ( $message ) {
        return new WP_Error( 'tpm9_site', $message, array( 'status' => 400 ) );
    };
    $now = tpm9_site_values();
    $out = array();
    foreach ( $edits as $key => $value ) {
        list( $kind, , $label ) = tpm9_site_fields()[ $key ];
        // Another tab or person may have changed the header since this page was opened.
        if ( ( $data['siteWas'][ $key ] ?? null ) !== $now[ $key ] ) {
            return new WP_Error( 'tpm9_changed', __( 'The header or footer was changed somewhere else since you opened this page. Copy anything you need, then reload the page.', 'mde' ), array( 'status' => 409 ) );
        }
        $text = trim( (string) $value );
        switch ( $kind ) {
            case 'image':
                $new = absint( $value );
                if ( ! current_user_can( 'upload_files' ) || ( $new && ! wp_attachment_is_image( $new ) ) || ( ! $new && 'custom_logo' === $key ) ) {
                    return $error( __( 'That photo is no longer in the media library.', 'mde' ) );
                }
                break;
            case 'switch':
                $new = (bool) $value;
                break;
            case 'body':
                $new = wp_kses_post( $text );
                break;
            case 'email':
                $new = sanitize_email( $text );
                if ( '' !== $text && ! is_email( $new ) ) {
                    return $error( __( 'That email address does not look right.', 'mde' ) );
                }
                break;
            case 'url':
                $new = preg_match( '~^https?://~i', $text ) ? esc_url_raw( $text ) : '';
                if ( '' !== $text && '' === $new ) {
                    /* translators: %s: name of the social network. */
                    return $error( sprintf( __( 'The %s address must start with https://', 'mde' ), $label ) );
                }
                break;
            case 'menu':
            case 'links':
                $lines = array();
                $saved = explode( "\n", $now[ $key ] );
                foreach ( explode( "\n", str_replace( "\r", '', (string) $value ) ) as $line ) {
                    $line = in_array( $line, $saved, true ) ? $line : tpm9_site_link_line( $line, 'menu' === $kind ); // Untouched lines stay exactly as they were.
                    if ( is_wp_error( $line ) ) {
                        return $line;
                    }
                    if ( '' !== trim( $line ) ) {
                        $lines[] = $line;
                    }
                }
                if ( ! $lines ) {
                    return $error( __( 'Keep at least one link in each list.', 'mde' ) );
                }
                $new = implode( "\n", $lines );
                break;
            default:
                $new = sanitize_text_field( $text );
                if ( '' === $new && 'title' === $kind ) {
                    /* translators: %s: name of the field. */
                    return $error( sprintf( __( '“%s” cannot be empty.', 'mde' ), $label ) );
                }
                if ( 'phone' === $kind && '' !== $new && ! preg_match( '/\d/', $new ) ) {
                    return $error( __( 'That phone number does not look right.', 'mde' ) );
                }
        }
        $out[ $key ] = tpm9_site_is_option( $key ) ? sanitize_option( $key, $new ) : $new;
    }
    return $out;
}
