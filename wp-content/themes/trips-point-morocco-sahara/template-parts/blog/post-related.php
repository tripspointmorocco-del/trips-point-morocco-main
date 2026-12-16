<?php
/**
 * Blog post: related travel guides.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$tpm9_cats = tpm9_post_categories();
$tpm9_related = get_posts( array(
    'post_type'           => 'post',
    'post_status'         => 'publish',
    'numberposts'         => 3,
    'post__not_in'        => array( get_the_ID() ),
    'category__in'        => wp_list_pluck( $tpm9_cats, 'term_id' ),
    'ignore_sticky_posts' => true,
) );
if ( count( $tpm9_related ) < 3 ) {
    $tpm9_related = array_merge( $tpm9_related, get_posts( array(
        'post_type'           => 'post',
        'post_status'         => 'publish',
        'numberposts'         => 3 - count( $tpm9_related ),
        'post__not_in'        => array_merge( array( get_the_ID() ), wp_list_pluck( $tpm9_related, 'ID' ) ),
        'ignore_sticky_posts' => true,
    ) ) );
}
if ( $tpm9_related ) :
    ?>
    <section class="tp-section tp-section--sand tp-related-guides" aria-labelledby="tp-related-title">
        <div class="tp-container">
            <?php
            tpm9_section_head( array(
                'kicker' => get_theme_mod( 'mde_post_related_kicker', __( 'Keep planning', 'mde' ) ),
                'title'  => get_theme_mod( 'mde_post_related_title', __( 'More Morocco travel guides', 'mde' ) ),
                'id'     => 'tp-related-title',
            ) );
            ?>
            <div class="tp-grid tp-grid--cards">
                <?php foreach ( $tpm9_related as $tpm9_post ) : ?>
                    <?php tpm9_post_card( $tpm9_post ); ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>
