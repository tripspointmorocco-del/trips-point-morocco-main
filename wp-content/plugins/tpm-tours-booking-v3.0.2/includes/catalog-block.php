<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

function tpmtours3_register_catalog_block() {
    register_block_type( TPM_TOURS_PRO_DIR . 'blocks/catalog', array( 'render_callback' => 'tpmtours3_render_catalog_block' ) );
}
add_action( 'init', 'tpmtours3_register_catalog_block', 25 );

function tpmtours3_register_catalog_page_template( $templates ) {
    $templates['tpmtours-block-layout.php'] = __( 'Trips Point – Block layout', 'tpm-tours' );
    return $templates;
}
add_filter( 'theme_page_templates', 'tpmtours3_register_catalog_page_template' );

function tpmtours3_catalog_page_template( $template ) {
    if ( is_page() && 'tpmtours-block-layout.php' === get_page_template_slug( get_queried_object_id() ) ) {
        return TPM_TOURS_PRO_DIR . 'templates/tpmtours-block-layout.php';
    }
    return $template;
}
add_filter( 'template_include', 'tpmtours3_catalog_page_template' );

function tpmtours3_render_catalog_block( $attributes, $content, $block ) {
    $limit   = max( 1, min( 24, (int) ( $attributes['limit'] ?? 6 ) ) );
    $columns = max( 1, min( 4, (int) ( $attributes['columns'] ?? 3 ) ) );
    $args    = array(
        'post_type'           => 'mde_tour',
        'post_status'         => 'publish',
        'posts_per_page'      => $limit,
        'no_found_rows'       => true,
        'ignore_sticky_posts' => true,
        'orderby'             => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
    );

    $language = false;
    if ( function_exists( 'pll_current_language' ) ) {
        $context_id = $block->context['postId'] ?? get_the_ID();
        $language   = ( $context_id ? pll_get_post_language( $context_id ) : false ) ?: pll_current_language();
        if ( $language ) {
            $args['lang'] = $language;
        }
    }
    foreach ( array( 'tourType' => 'mde_tour_type', 'destination' => 'mde_destination' ) as $key => $taxonomy ) {
        $term = absint( $attributes[ $key ] ?? 0 );
        if ( $term ) {
            if ( $language ) {
                $term = pll_get_term( $term, $language ) ?: $term;
            }
            $args['tax_query'][] = array( 'taxonomy' => $taxonomy, 'field' => 'term_id', 'terms' => array( $term ) );
        }
    }
    if ( ! empty( $attributes['featuredOnly'] ) ) {
        $args['meta_key']   = '_mde_featured';
        $args['meta_value'] = '1';
    }

    $query = new WP_Query( $args );
    ob_start();
    ?>
    <div <?php echo get_block_wrapper_attributes( array( 'style' => '--tpm-catalog-columns:' . $columns ) ); // WordPress escapes wrapper attributes. ?>>
        <?php if ( $query->posts ) : ?>
            <ul class="tpm-catalog-grid">
                <?php foreach ( $query->posts as $tour ) : ?>
                    <li>
                        <?php
                        $id       = $tour->ID;
                        $duration = tpmtours3_field_value( $id, 'duration' );
                        $price    = tpmtours3_price_number( tpmtours3_field_value( $id, 'price' ) );
                        $price    = function_exists( 'tpm9_offer_price' ) ? tpm9_offer_price( $id, $price ) : $price; // Theme offers.
                        $currency = strtoupper( tpmtours3_field_value( $id, 'currency' ) ?: 'EUR' );
                        $cover    = get_the_post_thumbnail( $id, 'medium_large', array( 'alt' => '' ) );
                        ?>
                        <article class="tpm-catalog-card">
                            <?php if ( $cover ) : ?>
                                <div class="tpm-catalog-card__photo"><?php echo $cover; // WordPress generates and escapes the markup. ?></div>
                            <?php endif; ?>
                            <div class="tpm-catalog-card__content">
                                <?php if ( $duration ) : ?><p><?php echo esc_html( $duration ); ?></p><?php endif; ?>
                                <h3><a href="<?php echo esc_url( get_permalink( $id ) ); ?>"><?php echo esc_html( get_the_title( $id ) ); ?></a></h3>
                                <?php if ( ! empty( $attributes['showExcerpt'] ) && has_excerpt( $id ) ) : ?>
                                    <p><?php echo esc_html( wp_trim_words( get_the_excerpt( $tour ), 24 ) ); ?></p>
                                <?php endif; ?>
                                <?php if ( $price > 0 ) : ?>
                                    <p><strong><?php echo esc_html( sprintf( __( 'From %1$s %2$s', 'tpm-tours' ), number_format_i18n( $price, 2 ), $currency ) ); ?></strong></p>
                                <?php endif; ?>
                            </div>
                        </article>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else : ?>
            <p><?php esc_html_e( 'No tours are currently available for this selection.', 'tpm-tours' ); ?></p>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}
