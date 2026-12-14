<?php
defined( 'ABSPATH' ) || exit;
$tpm_display = tpm_classic_post_fields( get_the_ID() );
?>
<article <?php post_class( 'tp-article' ); ?>>
    <header class="tp-page-header tp-page-header--sand">
        <div class="tp-container tp-container--narrow">
            <?php tpm9_breadcrumbs( tpm_classic_crumbs() ); ?>
            <?php if ( ! empty( $tpm_display['kicker'] ) ) : ?><p class="tp-kicker"><?php echo esc_html( $tpm_display['kicker'] ); ?></p><?php endif; ?>
            <h1 class="tp-page-header__title"><?php the_title(); ?></h1>
            <?php if ( ! post_password_required() && ! empty( $tpm_display['intro'] ) ) : ?><div class="tp-page-header__intro"><?php echo wp_kses_post( wpautop( $tpm_display['intro'] ) ); ?></div><?php endif; ?>
            <p class="tp-article__meta"><time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time></p>
        </div>
    </header>
    <?php the_post_thumbnail( 'mde-hero', array( 'class' => 'tp-container tp-article__image tp-article__image--wide' ) ); ?>
    <div class="tp-container tp-article__layout tp-classic-article">
        <div class="tp-article__body">
            <div class="tp-prose"><?php the_content(); wp_link_pages(); ?></div>
            <?php the_tags( '<div class="tp-tags">', ' ', '</div>' ); ?>
        </div>
        <aside class="tp-article__aside"><?php get_template_part( 'template-parts/content/planning' ); ?></aside>
    </div>
</article>
<?php
$tpm_related = get_posts( array( 'numberposts' => 3, 'exclude' => array( get_the_ID() ), 'category__in' => wp_get_post_categories( get_the_ID() ), 'suppress_filters' => false ) );
if ( $tpm_related ) :
?>
<section class="tp-section tp-section--paper">
    <div class="tp-container">
        <h2><?php echo esc_html( get_theme_mod( 'mde_post_related_title', __( 'Related travel guides', 'mde' ) ) ); ?></h2>
        <div class="tp-grid tp-grid--cards"><?php foreach ( $tpm_related as $tpm_post ) { tpm9_post_card( $tpm_post ); } ?></div>
    </div>
</section>
<?php endif; ?>
<?php if ( comments_open() || get_comments_number() ) : ?>
<div class="tp-container tp-container--narrow tp-section"><?php comments_template(); ?></div>
<?php endif; ?>
