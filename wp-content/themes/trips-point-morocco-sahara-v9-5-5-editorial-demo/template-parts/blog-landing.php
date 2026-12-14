<?php
if ( ! defined( 'ABSPATH' ) ) exit;
$q = isset($args['query']) && $args['query'] instanceof WP_Query ? $args['query'] : $GLOBALS['wp_query'];
$is_custom_query = isset($args['custom_query']) && $args['custom_query'];
$posts = $q->posts;
$featured = !empty($posts) ? $posts[0] : null;
$secondary = array_slice($posts,1,2);
$latest = array_slice($posts,3);
if ( count($latest) < 3 ) $latest = array_slice($posts,0);
$kicker = get_theme_mod('mde_blog_page_kicker','Morocco Travel Guides');
$title = get_theme_mod('mde_blog_page_title','Plan Your Perfect Morocco Trip');
$intro = get_theme_mod('mde_blog_page_intro','Expert planning notes, destination guides and practical Morocco travel advice from our team.');
$categories = get_categories(array('hide_empty'=>true,'number'=>7));
?>
<main id="primary" class="tpm952-blog">
  <section class="tpm952-blog-hero">
    <div class="mde-ref-container">
      <p class="tpm952-blog-kicker"><?php echo esc_html($kicker); ?></p>
      <h1><?php echo esc_html($title); ?></h1>
      <p class="tpm952-blog-intro"><?php echo esc_html($intro); ?></p>
      <?php if($categories): ?><nav class="tpm952-blog-cats" aria-label="<?php esc_attr_e('Travel guide categories','mde'); ?>"><a class="is-active" href="<?php echo esc_url(get_post_type_archive_link('post') ?: home_url('/')); ?>"><?php esc_html_e('All guides','mde'); ?></a><?php foreach($categories as $cat): ?><a href="<?php echo esc_url(get_category_link($cat)); ?>"><?php echo esc_html($cat->name); ?></a><?php endforeach; ?></nav><?php endif; ?>
    </div>
  </section>

  <?php if($featured): setup_postdata($featured); ?>
  <section class="tpm952-blog-featured mde-ref-container" aria-labelledby="tpm952-featured-title">
    <div class="tpm952-featured-main">
      <a class="tpm952-featured-media" href="<?php echo esc_url(get_permalink($featured)); ?>"><?php if(has_post_thumbnail($featured)): echo get_the_post_thumbnail($featured,'large',array('loading'=>'eager','fetchpriority'=>'high','decoding'=>'async')); else: ?><span class="tpm952-media-fallback" aria-hidden="true"></span><?php endif; ?></a>
      <div class="tpm952-featured-body">
        <p class="tpm952-blog-category"><?php $cats=get_the_category($featured); echo esc_html($cats?$cats[0]->name:__('Morocco Travel','mde')); ?></p>
        <h2 id="tpm952-featured-title"><a href="<?php echo esc_url(get_permalink($featured)); ?>"><?php echo esc_html(get_the_title($featured)); ?></a></h2>
        <p><?php echo esc_html(wp_trim_words(get_the_excerpt($featured),34)); ?></p>
        <a class="tpm952-read" href="<?php echo esc_url(get_permalink($featured)); ?>"><?php esc_html_e('Read the guide','mde'); ?> <span>→</span></a>
      </div>
    </div>
    <?php if($secondary): ?><div class="tpm952-featured-side"><?php foreach($secondary as $post): setup_postdata($post); ?><article class="tpm952-side-card">
      <a class="tpm952-side-media" href="<?php the_permalink(); ?>"><?php if(has_post_thumbnail()): the_post_thumbnail('medium_large',array('loading'=>'lazy','decoding'=>'async')); else: ?><span class="tpm952-media-fallback" aria-hidden="true"></span><?php endif; ?></a>
      <div><p class="tpm952-blog-category"><?php $cats=get_the_category(); echo esc_html($cats?$cats[0]->name:__('Morocco Travel','mde')); ?></p><h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3><p><?php echo esc_html(wp_trim_words(get_the_excerpt(),18)); ?></p></div>
    </article><?php endforeach; ?></div><?php endif; ?>
  </section>
  <?php wp_reset_postdata(); endif; ?>

  <?php if($posts): ?>
  <section class="tpm952-blog-latest">
    <div class="mde-ref-container">
      <div class="tpm952-blog-section-head"><div><p class="tpm952-blog-kicker"><?php esc_html_e('Latest stories','mde'); ?></p><h2><?php esc_html_e('Morocco travel inspiration','mde'); ?></h2></div><p><?php esc_html_e('Routes, desert planning, local culture and practical advice for building a better Morocco itinerary.','mde'); ?></p></div>
      <div class="tpm952-blog-grid">
        <?php foreach($latest as $post): setup_postdata($post); ?><article class="tpm952-blog-card">
          <a class="tpm952-blog-card-media" href="<?php the_permalink(); ?>"><?php if(has_post_thumbnail()): the_post_thumbnail('medium_large',array('loading'=>'lazy','decoding'=>'async')); else: ?><span class="tpm952-media-fallback" aria-hidden="true"></span><?php endif; ?></a>
          <div class="tpm952-blog-card-body"><p class="tpm952-blog-category"><?php $cats=get_the_category(); echo esc_html($cats?$cats[0]->name:__('Morocco Travel','mde')); ?></p><h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3><p><?php echo esc_html(wp_trim_words(get_the_excerpt(),24)); ?></p><div class="tpm952-blog-meta"><span><?php echo esc_html(get_the_date('M j, Y')); ?></span><a href="<?php the_permalink(); ?>"><?php esc_html_e('Read','mde'); ?> →</a></div></div>
        </article><?php endforeach; wp_reset_postdata(); ?>
      </div>
      <?php if(!$is_custom_query && function_exists('the_posts_pagination')): ?><div class="tpm952-pagination"><?php the_posts_pagination(array('mid_size'=>1,'prev_text'=>'←','next_text'=>'→')); ?></div><?php endif; ?>
    </div>
  </section>
  <?php else: ?>
  <section class="mde-ref-container tpm952-blog-empty"><h2><?php esc_html_e('Travel guides are coming soon.','mde'); ?></h2><p><?php esc_html_e('Add WordPress posts and they will appear here automatically.','mde'); ?></p></section>
  <?php endif; ?>

  <section class="tpm952-blog-cta"><div class="mde-ref-container"><p class="tpm952-blog-kicker"><?php esc_html_e('Ready to travel?','mde'); ?></p><h2><?php esc_html_e('Turn inspiration into a Morocco itinerary.','mde'); ?></h2><p><?php esc_html_e('Explore available tours or ask the local team to shape a route around your dates and travel style.','mde'); ?></p><div><a class="mde-ref-btn mde-ref-btn--primary" href="<?php echo esc_url(function_exists('tpm9_tours_archive_url')?tpm9_tours_archive_url():home_url('/tours/')); ?>"><?php esc_html_e('Browse tours','mde'); ?></a><a class="mde-ref-btn mde-ref-btn--outline" href="<?php echo esc_url(function_exists('tpm9_page_url')?tpm9_page_url('contact'):home_url('/contact/')); ?>"><?php esc_html_e('Speak to a local expert','mde'); ?></a></div></div></section>
</main>
