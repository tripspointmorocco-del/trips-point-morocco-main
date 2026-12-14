<?php
/**
 * Travel-guide author and editorial review details.
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$tpm9_author     = (int) get_post_field( 'post_author', get_the_ID() );
$tpm9_credential = get_post_meta( get_the_ID(), '_tpm9_editorial_credential', true );
$tpm9_reviewer   = get_post_meta( get_the_ID(), '_tpm9_editorial_reviewer', true );
$tpm9_portrait   = absint( get_post_meta( get_the_ID(), '_tpm9_editorial_portrait', true ) );
$tpm9_bio        = trim( get_the_author_meta( 'description', $tpm9_author ) );
?>
<div class="tp-article__byline">
    <?php if ( $tpm9_portrait ) : ?>
        <?php echo wp_get_attachment_image( $tpm9_portrait, 'thumbnail', false, array( 'alt' => '', 'class' => 'tp-article__portrait', 'sizes' => '48px' ) ); ?>
    <?php endif; ?>
    <div>
        <p>
            <?php
            printf(
                /* translators: %s: author link. */
                esc_html__( 'Written by %s', 'mde' ),
                '<a href="' . esc_url( get_author_posts_url( $tpm9_author ) ) . '">' . esc_html( get_the_author_meta( 'display_name', $tpm9_author ) ) . '</a>'
            );
            ?>
        </p>
        <?php if ( $tpm9_credential ) : ?><p><?php echo esc_html( $tpm9_credential ); ?></p><?php endif; ?>
        <?php if ( $tpm9_bio ) : ?><p><?php echo esc_html( $tpm9_bio ); ?></p><?php endif; ?>
        <?php if ( $tpm9_reviewer ) : ?>
            <p><?php echo esc_html( sprintf( /* translators: %s: reviewer name. */ __( 'Reviewed by %s', 'mde' ), $tpm9_reviewer ) ); ?></p>
        <?php endif; ?>
    </div>
</div>
