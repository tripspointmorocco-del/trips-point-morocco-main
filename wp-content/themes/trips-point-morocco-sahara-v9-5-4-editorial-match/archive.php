<?php
if(!defined('ABSPATH'))exit;
get_header();
$title=get_the_archive_title();
$desc=get_the_archive_description();
?>
<main id="primary" class="tpm952-blog tpm952-blog-archive">
<section class="tpm952-blog-hero tpm952-blog-hero--compact"><div class="mde-ref-container"><p class="tpm952-blog-kicker"><?php esc_html_e('Morocco Travel Guides','mde'); ?></p><h1><?php echo wp_kses_post($title); ?></h1><?php if($desc): ?><div class="tpm952-blog-intro"><?php echo wp_kses_post($desc); ?></div><?php endif; ?></div></section>
<section class="tpm952-blog-latest"><div class="mde-ref-container"><div class="tpm952-blog-grid"><?php if(have_posts()): while(have_posts()):the_post(); ?><article class="tpm952-blog-card"><a class="tpm952-blog-card-media" href="<?php the_permalink(); ?>"><?php if(has_post_thumbnail()):the_post_thumbnail('medium_large',array('loading'=>'lazy','decoding'=>'async'));else:?><span class="tpm952-media-fallback" aria-hidden="true"></span><?php endif;?></a><div class="tpm952-blog-card-body"><p class="tpm952-blog-category"><?php $cats=get_the_category();echo esc_html($cats?$cats[0]->name:__('Morocco Travel','mde'));?></p><h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2><p><?php echo esc_html(wp_trim_words(get_the_excerpt(),24)); ?></p><div class="tpm952-blog-meta"><span><?php echo esc_html(get_the_date('M j, Y')); ?></span><a href="<?php the_permalink(); ?>"><?php esc_html_e('Read','mde'); ?> →</a></div></div></article><?php endwhile;else:?><p><?php esc_html_e('No articles found.','mde'); ?></p><?php endif;?></div><div class="tpm952-pagination"><?php the_posts_pagination(array('mid_size'=>1,'prev_text'=>'←','next_text'=>'→')); ?></div></div></section></main>
<?php get_footer(); ?>
