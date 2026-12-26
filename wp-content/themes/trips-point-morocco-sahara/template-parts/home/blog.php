<?php
/**
 * Homepage section: latest travel-guide posts.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$tpm9_posts = get_posts( array(
    'numberposts'         => tpm9_display_count( 'mde_home_post_count', 3 ),
    'post_status'         => 'publish',
    'ignore_sticky_posts' => true,
) );
if ( ! $tpm9_posts ) {
    return;
}
?>
<section data-tpm9-part="blog" class="tp-section tp-section--paper" aria-labelledby="tp-blog-title">
    <div class="tp-container">
        <?php
        tpm9_section_head( array(
            'kicker' => tpm9_mod( 'mde_blog_kicker' ),
            'title'  => tpm9_mod( 'mde_blog_title' ),
            'intro'  => tpm9_mod( 'mde_blog_intro' ),
            'id'     => 'tp-blog-title',
            'aside'  => tpm9_button( get_theme_mod( 'mde_blog_all_label', __( 'All travel guides', 'mde' ) ), tpm9_destination( 'home_guides', tpm9_travel_guide_url() ), 'text', array( 'icon' => 'arrow-right' ) ),
        ) );
        ?>
        <div class="tp-grid tp-grid--cards" data-reveal-group>
            <?php foreach ( $tpm9_posts as $tpm9_post ) : ?>
                <?php tpm9_post_card( $tpm9_post ); ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
