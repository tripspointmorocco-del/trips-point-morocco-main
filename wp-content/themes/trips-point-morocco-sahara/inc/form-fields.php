<?php
/**
 * Trips Point → Enquiry forms: order the fields, hide optional ones and add the owner's own,
 * on the contact and "Plan your trip" forms. The booking form is not touched.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Built-in fields that may be hidden. Name, guests, destinations and the contact message stay. */
function tpm9_form_optional_fields() {
    return array(
        'contact' => array( 'email' => __( 'Email', 'mde' ), 'phone' => __( 'Phone', 'mde' ) ),
        'plan'    => array(
            'duration' => __( 'Duration', 'mde' ),
            'budget'   => __( 'Budget', 'mde' ),
            'date'     => __( 'Date', 'mde' ),
            'email'    => __( 'Email', 'mde' ),
            'info'     => __( 'Extra information', 'mde' ),
        ),
    );
}

function tpm9_form_settings( $form ) {
    $all = (array) get_option( 'tpm9_form_fields', array() );
    return array(
        'hide'  => (array) ( $all[ $form ]['hide'] ?? array() ),
        'extra' => (string) ( $all[ $form ]['extra'] ?? '' ),
        'order' => (array) ( $all[ $form ]['order'] ?? array() ),
    );
}

function tpm9_form_shows( $form, $key ) {
    return ! in_array( $key, tpm9_form_settings( $form )['hide'], true );
}

/**
 * Built-in fields in their original order: key => array( admin label, full width, input attributes ).
 * Null attributes mark a text box.
 */
function tpm9_form_builtin( $form ) {
    $name  = array( __( 'Name', 'mde' ), false, 'required maxlength="80" autocomplete="name"' );
    $email = array( __( 'Email', 'mde' ), false, 'type="email" maxlength="120" autocomplete="email"' );
    if ( 'contact' === $form ) {
        return array(
            'name'    => $name,
            'email'   => $email,
            'phone'   => array( __( 'Phone', 'mde' ), true, 'type="tel" maxlength="30" autocomplete="tel"' ),
            'message' => array( __( 'Message', 'mde' ), true, null ),
        );
    }
    return array(
        'destinations' => array( __( 'Destinations', 'mde' ), true, 'required maxlength="120"' ),
        'duration'     => array( __( 'Duration', 'mde' ), false, 'maxlength="60"' ),
        'budget'       => array( __( 'Budget', 'mde' ), false, 'maxlength="60"' ),
        'date'         => array( __( 'Date', 'mde' ), false, 'type="date" min="' . esc_attr( wp_date( 'Y-m-d' ) ) . '"' ),
        'guests'       => array( __( 'Guests', 'mde' ), false, 'required maxlength="80"' ),
        'info'         => array( __( 'Extra information', 'mde' ), true, null ),
        'name'         => $name,
        'email'        => $email,
    );
}

/** Keys in the owner's order; fields without a saved place keep their original one. */
function tpm9_form_order( $form ) {
    $keys  = array_keys( tpm9_form_builtin( $form ) );
    $saved = tpm9_form_settings( $form )['order'];
    return array_values( array_unique( array_merge( array_intersect( $saved, $keys ), $keys ) ) );
}

function tpm9_form_field_html( $form, $key, $attrs ) {
    $mod   = 'mde_' . $form . '_form_' . $key . '_';
    $label = '<label>' . esc_html( tpm9_mod( $mod . 'label' ) );
    if ( 'message' === $key ) {
        return $label . '<textarea name="text" rows="4" maxlength="800" required></textarea></label>';
    }
    $hint = 'date' === $key ? '' : ' placeholder="' . esc_attr( tpm9_mod( $mod . 'placeholder' ) ) . '"';
    if ( 'info' === $key ) {
        return $label . '<textarea name="text" data-draft="' . esc_attr( tpm9_mod( $mod . 'draft' ) ) . '" rows="2" maxlength="800"' . $hint . '></textarea></label>';
    }
    return $label . '<input data-field="' . esc_attr( tpm9_mod( $mod . 'draft' ) ) . '" ' . $attrs . $hint . '></label>';
}

/** The visible built-in fields; short fields that follow each other share a row. */
function tpm9_form_builtin_fields( $form ) {
    $fields = tpm9_form_builtin( $form );
    $html   = '';
    $row    = array();
    $flush  = static function () use ( &$html, &$row ) {
        if ( $row ) {
            $html .= '<div class="tpm-enquiry__row">' . implode( '', $row ) . '</div>';
            $row = array();
        }
    };
    foreach ( tpm9_form_order( $form ) as $key ) {
        if ( ! tpm9_form_shows( $form, $key ) ) {
            continue;
        }
        list( , $full, $attrs ) = $fields[ $key ];
        $field = tpm9_form_field_html( $form, $key, $attrs );
        if ( $full ) {
            $flush();
            $html .= $field;
            continue;
        }
        $row[] = $field;
        if ( 2 === count( $row ) ) {
            $flush();
        }
    }
    $flush();
    return $html;
}

/**
 * One field per line: "Label | text, long or list | required | choice, choice".
 * Everything after the label is optional.
 *
 * @return array<int, array{label:string,type:string,required:bool,choices:string[]}>
 */
function tpm9_parse_form_fields( $text ) {
    $fields = array();
    foreach ( preg_split( '/\R/', (string) $text ) as $line ) {
        $parts = array_map( 'trim', explode( '|', $line ) );
        if ( '' === $parts[0] ) {
            continue;
        }
        $type    = strtolower( $parts[1] ?? '' );
        $choices = array_values( array_filter( array_map( 'trim', explode( ',', $parts[3] ?? '' ) ), 'strlen' ) );
        if ( ! in_array( $type, array( 'long', 'list' ), true ) || ( 'list' === $type && ! $choices ) ) {
            $type = 'text';
        }
        $fields[] = array(
            'label'    => $parts[0],
            'type'     => $type,
            'required' => 'required' === strtolower( $parts[2] ?? '' ),
            'choices'  => $choices,
        );
    }
    return $fields;
}

/** The owner's fields; assets/js/enquiry.js adds any `data-field` to the WhatsApp draft. */
function tpm9_form_extra_fields( $form ) {
    $html = '';
    foreach ( tpm9_parse_form_fields( tpm9_form_settings( $form )['extra'] ) as $field ) {
        $attrs = ' data-field="' . esc_attr( $field['label'] ) . '"' . ( $field['required'] ? ' required' : '' );
        if ( 'list' === $field['type'] ) {
            $control = '<select' . $attrs . '><option value=""></option>';
            foreach ( $field['choices'] as $choice ) {
                $control .= '<option>' . esc_html( $choice ) . '</option>';
            }
            $control .= '</select>';
        } elseif ( 'long' === $field['type'] ) {
            $control = '<textarea' . $attrs . ' rows="3" maxlength="800"></textarea>';
        } else {
            $control = '<input' . $attrs . ' maxlength="120">';
        }
        $html .= '<label>' . esc_html( $field['label'] ) . $control . '</label>';
    }
    return $html;
}

function tpm9_form_fields_menu() {
    add_submenu_page( TPM9_DASHBOARD_SLUG, __( 'Enquiry forms', 'mde' ), __( 'Enquiry forms', 'mde' ), 'manage_options', 'tpm9-forms', 'tpm9_form_fields_screen' );
}
add_action( 'admin_menu', 'tpm9_form_fields_menu', 20 );

function tpm9_form_fields_screen() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    $names = array( 'contact' => __( 'Contact form', 'mde' ), 'plan' => __( 'Plan your trip form', 'mde' ) );
    if ( isset( $_POST['tpm9_forms_save'] ) ) {
        check_admin_referer( 'tpm9_forms' );
        $save = array();
        foreach ( tpm9_form_optional_fields() as $form => $optional ) {
            $hide          = isset( $_POST['hide'][ $form ] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['hide'][ $form ] ) ) : array();
            $places        = isset( $_POST['place'][ $form ] ) ? array_map( 'absint', (array) wp_unslash( $_POST['place'][ $form ] ) ) : array();
            asort( $places );
            $save[ $form ] = array(
                'order' => array_values( array_intersect( array_map( 'sanitize_key', array_keys( $places ) ), array_keys( tpm9_form_builtin( $form ) ) ) ),
                'hide'  => array_values( array_intersect( array_keys( $optional ), $hide ) ),
                'extra' => sanitize_textarea_field( wp_unslash( $_POST['extra'][ $form ] ?? '' ) ),
            );
        }
        update_option( 'tpm9_form_fields', $save );
        do_action( 'litespeed_purge_all' ); // Does nothing without LiteSpeed Cache.
        echo '<div class="notice notice-success"><p>' . esc_html__( 'Forms saved.', 'mde' ) . '</p></div>';
    }
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'Enquiry forms', 'mde' ); ?></h1>
        <p><?php esc_html_e( 'Add your own fields, one per line: Label | type | required | choices. Type is text, long or list; only the label is needed. The order of the lines is the order on the form. Example: Travel style | list | required | Relaxed, Active', 'mde' ); ?></p>
        <form method="post">
            <?php wp_nonce_field( 'tpm9_forms' ); ?>
            <?php foreach ( tpm9_form_optional_fields() as $form => $optional ) : ?>
                <?php $settings = tpm9_form_settings( $form ); ?>
                <h2><?php echo esc_html( $names[ $form ] ); ?></h2>
                <p><?php esc_html_e( 'Position of each field (1 is first):', 'mde' ); ?>
                    <?php foreach ( tpm9_form_order( $form ) as $index => $key ) : ?>
                        <label style="display:inline-block;margin:0 12px 6px 0"><?php echo esc_html( tpm9_form_builtin( $form )[ $key ][0] ); ?> <input type="number" min="1" max="20" class="small-text" name="place[<?php echo esc_attr( $form ); ?>][<?php echo esc_attr( $key ); ?>]" value="<?php echo (int) $index + 1; ?>"></label>
                    <?php endforeach; ?>
                </p>
                <p><?php esc_html_e( 'Hide:', 'mde' ); ?>
                    <?php foreach ( $optional as $key => $label ) : ?>
                        <label style="margin-right:12px"><input type="checkbox" name="hide[<?php echo esc_attr( $form ); ?>][]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, $settings['hide'], true ) ); ?>> <?php echo esc_html( $label ); ?></label>
                    <?php endforeach; ?>
                </p>
                <textarea name="extra[<?php echo esc_attr( $form ); ?>]" rows="5" class="large-text code" aria-label="<?php echo esc_attr( $names[ $form ] ); ?>"><?php echo esc_textarea( $settings['extra'] ); ?></textarea>
            <?php endforeach; ?>
            <?php submit_button( __( 'Save forms', 'mde' ), 'primary', 'tpm9_forms_save' ); ?>
        </form>
    </div>
    <?php
}
