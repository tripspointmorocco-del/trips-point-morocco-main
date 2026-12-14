<?php
defined( 'ABSPATH' ) || exit;
$tpm_display = tpm_classic_post_fields( get_the_ID() );
tpm9_page_header( array(
    'title' => get_the_title(),
    'kicker' => $tpm_display['kicker'] ?? '',
    'intro' => post_password_required() ? '' : wpautop( $tpm_display['intro'] ?? '' ),
    'crumbs' => tpm_classic_crumbs(),
) );
?>
<article <?php post_class( 'tp-section tp-section--paper' ); ?>>
    <?php the_post_thumbnail( 'large', array( 'class' => 'tp-container tp-container--narrow tp-article__image' ) ); ?>
    <div class="tp-container tp-container--narrow tp-prose">
        <?php the_content(); wp_link_pages(); ?>
    </div>
</article>
<?php if ( comments_open() || get_comments_number() ) : ?>
    <div class="tp-container tp-container--narrow tp-section--tight"><?php comments_template(); ?></div>
<?php endif; ?>
