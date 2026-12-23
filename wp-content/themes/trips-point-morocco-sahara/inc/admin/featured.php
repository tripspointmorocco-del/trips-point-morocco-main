<?php
/**
 * Trips Point → Featured logos: add, remove, reorder and change the platforms
 * in the strip above the footer.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

const TPM9_FEATURED_SLUG = 'tpm9-featured';

function tpm9_featured_menu() {
    add_submenu_page( TPM9_DASHBOARD_SLUG, __( 'Featured logos', 'mde' ), __( 'Featured logos', 'mde' ), 'edit_theme_options', TPM9_FEATURED_SLUG, 'tpm9_featured_screen' );
}
add_action( 'admin_menu', 'tpm9_featured_menu', 20 );

function tpm9_featured_url( $args = array() ) {
    return add_query_arg( array( 'page' => TPM9_FEATURED_SLUG ) + $args, admin_url( 'admin.php' ) );
}

/** The media library picker is only needed on this screen. */
function tpm9_featured_assets() {
    if ( isset( $_GET['page'] ) && TPM9_FEATURED_SLUG === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        wp_enqueue_media();
    }
}
add_action( 'admin_enqueue_scripts', 'tpm9_featured_assets' );

function tpm9_featured_handle() {
    if ( ! current_user_can( 'edit_theme_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to change these logos.', 'mde' ), '', array( 'response' => 403 ) );
    }
    check_admin_referer( 'tpm9_featured' );
    $input = isset( $_POST['featured'] ) && is_array( $_POST['featured'] ) ? wp_unslash( $_POST['featured'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- tpm9_featured_sanitize().
    update_option( TPM9_FEATURED_OPTION, tpm9_featured_sanitize( $input ), true );
    do_action( 'litespeed_purge_all' ); // Does nothing without LiteSpeed Cache.
    wp_safe_redirect( tpm9_featured_url( array( 'done' => 'saved' ) ) );
    exit;
}
add_action( 'admin_post_tpm9_featured', 'tpm9_featured_handle' );

/** One platform row. $index is a number, or __i__ in the template for new rows. */
function tpm9_featured_row( $index, array $item ) {
    $field   = 'featured[items][' . $index . ']';
    $preview = $item['logo'] ? (string) wp_get_attachment_image_url( $item['logo'], 'medium' ) : '';
    $bundled = tpm9_featured_logo( $item['name'] );
    if ( '' === $preview && $bundled ) {
        $preview = TPM9_THEME_URI . '/assets/img/featured/' . $bundled[0];
    }
    ?>
    <tr>
        <td>
            <img src="<?php echo esc_url( $preview ); ?>" alt="" style="display:block;max-width:120px;max-height:48px;margin-bottom:6px"<?php echo $preview ? '' : ' hidden'; ?>>
            <input type="hidden" name="<?php echo esc_attr( $field ); ?>[logo]" value="<?php echo (int) $item['logo']; ?>">
            <button type="button" class="button" data-act="choose"><?php esc_html_e( 'Choose logo', 'mde' ); ?></button>
            <button type="button" class="button-link" data-act="clear"<?php echo $item['logo'] ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove image', 'mde' ); ?></button>
        </td>
        <td><input type="text" class="widefat" name="<?php echo esc_attr( $field ); ?>[name]" value="<?php echo esc_attr( $item['name'] ); ?>" aria-label="<?php esc_attr_e( 'Platform name', 'mde' ); ?>"></td>
        <td><input type="url" class="widefat" name="<?php echo esc_attr( $field ); ?>[url]" value="<?php echo esc_attr( $item['url'] ); ?>" placeholder="https://" aria-label="<?php esc_attr_e( 'Link to your listing', 'mde' ); ?>"></td>
        <td style="white-space:nowrap">
            <button type="button" class="button" data-act="up" aria-label="<?php esc_attr_e( 'Move up', 'mde' ); ?>">&uarr;</button>
            <button type="button" class="button" data-act="down" aria-label="<?php esc_attr_e( 'Move down', 'mde' ); ?>">&darr;</button>
            <button type="button" class="button button-link-delete" data-act="remove"><?php esc_html_e( 'Remove', 'mde' ); ?></button>
        </td>
    </tr>
    <?php
}

function tpm9_featured_screen() {
    $data  = tpm9_featured();
    $saved = isset( $_GET['done'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'Featured logos', 'mde' ); ?></h1>
        <?php if ( $saved ) : ?>
            <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Logos saved.', 'mde' ); ?></p></div>
        <?php endif; ?>
        <p><?php esc_html_e( 'The strip above the footer. Keep only platforms where your company really is listed. With no rows, the strip is hidden.', 'mde' ); ?></p>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="tpm9-featured-form">
            <input type="hidden" name="action" value="tpm9_featured">
            <?php wp_nonce_field( 'tpm9_featured' ); ?>
            <p>
                <label><?php esc_html_e( 'Heading, first line', 'mde' ); ?> <input type="text" name="featured[title]" value="<?php echo esc_attr( $data['title'] ); ?>" placeholder="<?php esc_attr_e( 'We Are', 'mde' ); ?>"></label>
                <label style="margin-left:1em"><?php esc_html_e( 'Coloured line', 'mde' ); ?> <input type="text" name="featured[accent]" value="<?php echo esc_attr( $data['accent'] ); ?>" placeholder="<?php esc_attr_e( 'Featured In', 'mde' ); ?>"></label>
            </p>
            <table class="widefat striped">
                <thead><tr>
                    <th scope="col"><?php esc_html_e( 'Logo', 'mde' ); ?></th>
                    <th scope="col"><?php esc_html_e( 'Platform name', 'mde' ); ?></th>
                    <th scope="col"><?php esc_html_e( 'Link to your listing', 'mde' ); ?></th>
                    <th scope="col"><?php esc_html_e( 'Order', 'mde' ); ?></th>
                </tr></thead>
                <tbody>
                    <?php
                    foreach ( array_values( $data['items'] ) as $index => $item ) {
                        tpm9_featured_row( $index, $item );
                    }
                    ?>
                </tbody>
            </table>
            <p><button type="button" class="button" id="tpm9-featured-add"><?php esc_html_e( 'Add logo', 'mde' ); ?></button></p>
            <p class="submit"><button type="submit" class="button button-primary"><?php esc_html_e( 'Save logos', 'mde' ); ?></button></p>
        </form>
        <template id="tpm9-featured-new"><?php tpm9_featured_row( '__i__', array( 'name' => '', 'logo' => 0, 'url' => '' ) ); ?></template>
        <script>
        (function () {
            var form = document.getElementById('tpm9-featured-form');
            var body = form.querySelector('tbody');
            var next = body.rows.length;
            document.getElementById('tpm9-featured-add').addEventListener('click', function () {
                body.insertAdjacentHTML('beforeend', document.getElementById('tpm9-featured-new').innerHTML.replace(/__i__/g, next++));
                body.lastElementChild.querySelector('input[type="text"]').focus();
            });
            function picture(row, id, url) {
                var img = row.querySelector('img');
                row.querySelector('input[type="hidden"]').value = id;
                img.hidden = !url;
                img.src = url || '';
                row.querySelector('[data-act="clear"]').hidden = !id;
            }
            body.addEventListener('click', function (event) {
                var button = event.target.closest('[data-act]');
                if (!button) { return; }
                var row = button.closest('tr');
                var act = button.dataset.act;
                if (act === 'remove') { row.remove(); }
                if (act === 'up' && row.previousElementSibling) { body.insertBefore(row, row.previousElementSibling); button.focus(); }
                if (act === 'down' && row.nextElementSibling) { body.insertBefore(row.nextElementSibling, row); button.focus(); }
                if (act === 'clear') { picture(row, 0, ''); }
                if (act === 'choose') {
                    var frame = wp.media({ library: { type: 'image' }, multiple: false });
                    frame.on('select', function () {
                        var file = frame.state().get('selection').first().toJSON();
                        picture(row, file.id, file.sizes && file.sizes.medium ? file.sizes.medium.url : file.url);
                    });
                    frame.open();
                }
            });
            // Rows are saved in the order they are shown, whatever their field numbers are.
        })();
        </script>
    </div>
    <?php
}
