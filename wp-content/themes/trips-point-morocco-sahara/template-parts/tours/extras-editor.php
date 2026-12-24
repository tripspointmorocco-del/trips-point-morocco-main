<?php
/**
 * Row editor for one tour's camp upgrade and activities, used on the dashboard.
 * Args: id, title, stay (keep the page open after saving).
 */
defined( 'ABSPATH' ) || exit;

if ( current_user_can( 'edit_post', $args['id'] ) ) :
    $extras = tpm9_tour_extras( $args['id'] );
    $stay   = ! empty( $args['stay'] );
    wp_enqueue_script( 'tpm9-extras-editor', TPM9_THEME_URI . '/assets/js/extras-editor.js', array(), filemtime( TPM9_THEME_DIR . '/assets/js/extras-editor.js' ), true );
    $rows = $extras['activities'] ?: array( '' => '' );
    ?>
    <details class="tpm92-extras-edit<?php echo $stay ? ' postbox' : ''; ?>" data-extras-editor<?php echo $stay ? ' data-stay' : ''; ?> data-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-tour="<?php echo esc_attr( (string) $args['id'] ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'tpm9_extras_' . $args['id'] ) ); ?>">
        <summary><?php echo esc_html( $args['title'] ?? __( 'Edit accommodation and activities', 'mde' ) ); ?></summary>
        <p><?php esc_html_e( 'Only staff see this. Prices are per person.', 'mde' ); ?></p>
        <label><?php esc_html_e( 'Luxury camp upgrade price (empty hides it)', 'mde' ); ?>
            <input type="number" min="0" step="0.01" data-camp value="<?php echo $extras['camp'] > 0 ? esc_attr( (string) $extras['camp'] ) : ''; ?>">
        </label>
        <p><?php esc_html_e( 'Extra activities', 'mde' ); ?></p>
        <?php foreach ( $rows as $name => $price ) : ?>
            <div class="tpm92-extras-edit__row" data-row>
                <input type="text" data-name value="<?php echo esc_attr( (string) $name ); ?>" aria-label="<?php esc_attr_e( 'Activity name', 'mde' ); ?>" placeholder="<?php esc_attr_e( 'Activity name', 'mde' ); ?>">
                <input type="number" min="0" step="0.01" data-price value="<?php echo esc_attr( (string) $price ); ?>" aria-label="<?php esc_attr_e( 'Price per person', 'mde' ); ?>" placeholder="<?php esc_attr_e( 'Price', 'mde' ); ?>">
                <button type="button" data-remove aria-label="<?php esc_attr_e( 'Remove activity', 'mde' ); ?>">&times;</button>
            </div>
        <?php endforeach; ?>
        <button type="button" class="<?php echo $stay ? 'button' : 'tp-btn tp-btn--outline tp-btn--sm'; ?>" data-add><?php esc_html_e( 'Add activity', 'mde' ); ?></button>
        <button type="button" class="<?php echo $stay ? 'button button-primary' : 'tp-btn tp-btn--sm'; ?>" data-save><?php esc_html_e( 'Save', 'mde' ); ?></button>
        <p role="status" data-status data-incomplete="<?php esc_attr_e( 'Give each activity a name and a price above 0, or remove its row.', 'mde' ); ?>" data-saved="<?php esc_attr_e( 'Saved.', 'mde' ); ?>" data-saving="<?php esc_attr_e( 'Saving…', 'mde' ); ?>" data-failed="<?php esc_attr_e( 'Not saved. Reload the page and try again.', 'mde' ); ?>"></p>
    </details>
<?php endif;
