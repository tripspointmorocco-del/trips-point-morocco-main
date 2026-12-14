<?php
if ( ! defined('ABSPATH') ) exit;

/*
 * V9.1 template safety layer.
 * These guarded fallbacks make the front page resilient to stale OPcache or a
 * partially replaced older theme folder. On a normal install functions.php
 * already defines them, so this block does nothing.
 */
if ( ! function_exists('tpm9_opt') ) {
    function tpm9_opt($key,$default=''){ return get_theme_mod('mde_'.$key,$default); }
}
if ( ! function_exists('tpm9_first_tour_image_id') ) {
    function tpm9_first_tour_image_id($offset=0){
        if(!post_type_exists('mde_tour')) return 0;
        $ids=get_posts(array('post_type'=>'mde_tour','post_status'=>'publish','posts_per_page'=>8,'fields'=>'ids','meta_query'=>array(array('key'=>'_thumbnail_id','compare'=>'EXISTS')),'no_found_rows'=>true));
        return isset($ids[$offset]) ? (int)get_post_thumbnail_id($ids[$offset]) : 0;
    }
}
if ( ! function_exists('tpm9_site_rating') ) {
    function tpm9_site_rating(){
        if(!post_type_exists('mde_tour')) return array('average'=>0,'count'=>0);
        $comments=get_comments(array('status'=>'approve','post_type'=>'mde_tour','meta_key'=>'mde_rating','number'=>0));
        $total=0;$count=0;
        foreach($comments as $c){$r=(int)get_comment_meta($c->comment_ID,'mde_rating',true);if($r>=1&&$r<=5){$total+=$r;$count++;}}
        return array('average'=>$count?round($total/$count,1):0,'count'=>$count);
    }
}
if ( ! function_exists('tpm9_ref_icon') ) {
    function tpm9_ref_icon($name,$size=22){ return '<span aria-hidden="true">◆</span>'; }
}
if ( ! function_exists('tpm9_ref_comparison_rows') ) {
    function tpm9_ref_comparison_rows(){
        return array(
            array(__('Distance from Marrakech','mde'),'~560 km','~360 km','~450 km'),
            array(__('Minimum tour length','mde'),__('3 days / 2 nights','mde'),__('2 days / 1 night','mde'),__('3 days / 2 nights','mde')),
            array(__('Dune character','mde'),__('High golden dunes','mde'),__('Smaller, rocky desert','mde'),__('Remote large dunes','mde')),
        );
    }
}
if ( ! function_exists('tpm9_whatsapp_url') ) {
    function tpm9_whatsapp_url(){ $n=preg_replace('/\\D+/','',(string)tpm9_opt('whatsapp',tpm9_opt('phone',''))); return $n?'https://wa.me/'.$n:home_url('/contact/'); }
}
if ( ! function_exists('tpm9_tour_card') ) {
    function tpm9_tour_card($post_id){
        $url=get_permalink($post_id);$title=get_the_title($post_id);$price=get_post_meta($post_id,'_mde_price',true);
        $comments=get_comments(array('post_id'=>$post_id,'status'=>'approve','type'=>'comment','meta_key'=>'mde_rating','number'=>0));
        $review_count=0; foreach($comments as $comment){$r=(int)get_comment_meta($comment->comment_ID,'mde_rating',true);if($r>=1&&$r<=5)$review_count++;}
        echo '<article class="mde-ref-tour-card"><a class="mde-ref-tour-card__image" href="'.esc_url($url).'">';
        if(has_post_thumbnail($post_id)) echo get_the_post_thumbnail($post_id,'large',array('loading'=>'lazy','decoding'=>'async','class'=>'mde-ref-tour-card__img'));
        echo '</a><div class="mde-ref-tour-card__body"><h3><a href="'.esc_url($url).'">'.esc_html($title).'</a></h3>';
        if(has_excerpt($post_id)) echo '<p>'.esc_html(wp_trim_words(get_the_excerpt($post_id),24)).'</p>';
        echo '<div class="mde-ref-tour-card__foot"><div class="mde-ref-tour-card__from"><small>'.esc_html__('From','mde').'</small><strong>'.($price!==''?esc_html('€'.$price):'—').'</strong></div><div class="mde-ref-tour-card__rating"><span class="mde-ref-tour-card__stars mde-ref-tour-card__stars--fixed" aria-hidden="true">★★★★★</span><small class="mde-ref-tour-card__review-count">'.esc_html(number_format_i18n($review_count)).' '.esc_html__('reviews','mde').'</small></div></div></div></article>';
    }
}

get_header();

$archive = post_type_exists('mde_tour') ? get_post_type_archive_link('mde_tour') : home_url('/tours/');
$hero_ids = array();
for ( $slide_i = 1; $slide_i <= 4; $slide_i++ ) {
    $slide_id = absint( get_theme_mod( 'mde_hero_slide_' . $slide_i . '_image' ) );
    if ( $slide_id ) $hero_ids[] = $slide_id;
}
$legacy_hero_id = absint( get_theme_mod('mde_hero_image') );
if ( $legacy_hero_id && ! in_array( $legacy_hero_id, $hero_ids, true ) ) array_unshift( $hero_ids, $legacy_hero_id );
if ( count($hero_ids) < 3 ) {
    for ( $slide_i = 0; $slide_i < 6 && count($hero_ids) < 4; $slide_i++ ) {
        $tour_img = tpm9_first_tour_image_id($slide_i);
        if ( $tour_img && ! in_array($tour_img,$hero_ids,true) ) $hero_ids[]=$tour_img;
    }
}
$hero_ids = array_values(array_unique(array_filter(array_map('absint',$hero_ids))));
$hero_autoplay = (bool) get_theme_mod('mde_hero_autoplay',true);
$hero_interval = max(3500,min(12000,absint(get_theme_mod('mde_hero_interval',6500))));
$story_id = absint(get_theme_mod('mde_story_image'));
if ( ! $story_id ) $story_id = tpm9_first_tour_image_id(1);
$faq_image_id = absint(get_theme_mod('mde_faq_image'));
$rating = tpm9_site_rating();
$tour_count = post_type_exists('mde_tour') ? (int) wp_count_posts('mde_tour')->publish : 0;
$cta1 = get_theme_mod('mde_hero_cta_url') ?: $archive;
$cta2 = get_theme_mod('mde_hero_cta2_url') ?: home_url('/plan-your-trip/');

$terms = taxonomy_exists('mde_tour_type') ? get_terms(array('taxonomy'=>'mde_tour_type','hide_empty'=>true,'orderby'=>'name','order'=>'ASC')) : array();
if ( is_wp_error($terms) ) $terms = array();
if ( ! empty($terms) ) {
  $order = array('private-desert-tours'=>10,'shared-desert-tours'=>20,'private-day-trips'=>30,'shared-day-trips'=>40,'day-trips'=>45,'trekking'=>50);
  usort($terms, static function($a,$b) use ($order){ return ($order[$a->slug] ?? 999) <=> ($order[$b->slug] ?? 999); });
}
$active_filter = ! empty($terms) ? $terms[0]->slug : 'all';
?>
<main id="primary" class="mde-ref-main">

<section class="mde-ref-hero mde-hero-slider" data-hero-slider data-autoplay="<?php echo $hero_autoplay ? '1':'0'; ?>" data-interval="<?php echo esc_attr($hero_interval); ?>">
  <div class="mde-ref-hero__media mde-hero-slides" aria-live="off">
    <?php if($hero_ids): foreach($hero_ids as $slide_index=>$slide_id): ?>
      <div class="mde-hero-slide <?php echo 0===$slide_index?'is-active':''; ?>" data-hero-slide aria-hidden="<?php echo 0===$slide_index?'false':'true'; ?>">
        <?php echo wp_get_attachment_image($slide_id,'mde-hero',false,array('class'=>'mde-ref-hero__img','loading'=>0===$slide_index?'eager':'lazy','fetchpriority'=>0===$slide_index?'high':'auto','decoding'=>'async','sizes'=>'100vw')); ?>
      </div>
    <?php endforeach; else: ?>
      <div class="mde-hero-slide is-active" data-hero-slide aria-hidden="false"><div class="mde-ref-hero__fallback"></div></div>
    <?php endif; ?>
  </div>
  <div class="mde-ref-hero__shade"></div>
  <div class="mde-ref-container mde-ref-hero__content">
    <?php if($rating['count']): ?>
      <div class="mde-ref-rating-pill"><span>★</span><strong><?php echo esc_html(number_format_i18n($rating['average'],1)); ?>/5</strong><em>·</em><span><?php echo esc_html(number_format_i18n($rating['count'])); ?> <?php esc_html_e('approved reviews','mde'); ?></span></div>
    <?php endif; ?>
    <div class="mde-ref-eyebrow"><?php echo esc_html(get_theme_mod('mde_hero_eyebrow','Morocco desert journeys — planned by a local team')); ?></div>
    <h1 class="mde-ref-hero__title"><span><?php echo esc_html(get_theme_mod('mde_hero_title','Morocco, Written in Sand.')); ?></span><em><?php echo esc_html(get_theme_mod('mde_hero_accent','Travel Beyond the Horizon.')); ?></em></h1>
    <p class="mde-ref-hero__lead"><?php echo esc_html(get_theme_mod('mde_hero_subtitle','Desert journeys, day trips and private routes across Morocco — designed around clear itineraries, local support and direct booking.')); ?></p>
    <div class="mde-ref-hero__buttons"><a class="mde-ref-btn mde-ref-btn--primary" href="<?php echo esc_url($cta1); ?>"><?php echo esc_html(get_theme_mod('mde_hero_cta','Begin Your Journey')); ?></a><a class="mde-ref-btn mde-ref-btn--ghost" href="<?php echo esc_url($cta2); ?>"><?php echo esc_html(get_theme_mod('mde_hero_cta2','Craft Your Story')); ?></a></div>
  </div>
  <a class="tpm95-scroll-down" href="#tpm95-after-hero" aria-label="<?php echo esc_attr(get_theme_mod('mde_scroll_label','Scroll down')); ?>">
    <span><?php echo esc_html(get_theme_mod('mde_scroll_label','Scroll down')); ?></span>
    <i aria-hidden="true"></i>
  </a>
</section>
<div id="tpm95-after-hero" class="tpm95-scroll-anchor" aria-hidden="true"></div>

<?php if(get_theme_mod('mde_show_trust',true)): ?>
<section class="mde-ref-trust">
  <div class="mde-ref-container mde-ref-trust__grid">
  <?php
  $trust_defaults = array(
    array('star', tpm9_opt('license') ?: __('Morocco-based team','mde'), __('Direct local planning and support','mde')),
    array('users', $rating['count'] ? number_format_i18n($rating['average'],1).' / 5 Average' : __('Local operator','mde'), $rating['count'] ? number_format_i18n($rating['count']).' '.__('approved traveller reviews','mde') : __('Direct local support','mde')),
    array('heart', __('Direct Planning','mde'), __('Clear contact with the local team','mde')),
    array('check', __('Fast Replies','mde'), __('WhatsApp and email support','mde')),
  );
  for($i=1;$i<=4;$i++): $d=$trust_defaults[$i-1];
  ?>
    <div class="mde-ref-trust__item">
      <div class="mde-ref-trust__icon"><?php echo tpm9_ref_icon($d[0],23); ?></div>
      <div><strong><?php echo esc_html(get_theme_mod('mde_trust_'.$i.'_title',$d[1]) ?: $d[1]); ?></strong><span><?php echo esc_html(get_theme_mod('mde_trust_'.$i.'_text',$d[2]) ?: $d[2]); ?></span></div>
    </div>
  <?php endfor; ?>
  </div>
</section>
<?php endif; ?>

<?php if(get_theme_mod('mde_show_tours',true)): ?>
<section class="mde-ref-section mde-ref-section--cream" id="tours">
  <div class="mde-ref-container">
    <div class="mde-ref-section-head mde-ref-section-head--left">
      <span><?php echo esc_html(get_theme_mod('mde_tours_kicker','Our Tours')); ?></span>
      <h2><?php echo esc_html(get_theme_mod('mde_tours_title','Sahara Journeys & Morocco Day Trips')); ?></h2>
      <p><?php echo esc_html(get_theme_mod('mde_tours_intro','A focused collection of desert routes, day trips and private Morocco experiences — with clear pricing and booking details.')); ?></p>
    </div>

    <?php if(get_theme_mod('mde_show_glance',true)): ?>
      <div class="mde-ref-glance">
        <span><?php echo esc_html(get_theme_mod('mde_glance_kicker','At a glance')); ?></span>
        <p><?php echo wp_kses_post(get_theme_mod('mde_glance_text','Use this block for a concise, factual introduction to your company: where tours depart, the main destinations you cover, typical trip lengths and what is included.')); ?></p>
      </div>
    <?php endif; ?>

    <?php if(!empty($terms)): ?>
      <div class="mde-ref-tour-tabs" data-tour-filter>
        <?php foreach(array_slice($terms,0,6) as $index=>$term): ?>
          <button class="mde-ref-tour-tab <?php echo 0===$index?'is-active':''; ?>" data-filter="<?php echo esc_attr($term->slug); ?>"><?php echo esc_html($term->name); ?></button>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="mde-ref-tour-grid" data-tour-grid data-initial-filter="<?php echo esc_attr($active_filter); ?>">
    <?php
    $q = post_type_exists('mde_tour') ? new WP_Query(array(
      'post_type'=>'mde_tour','posts_per_page'=>9,'post_status'=>'publish','orderby'=>array('menu_order'=>'ASC','date'=>'DESC'),'no_found_rows'=>true
    )) : null;
    if($q && $q->have_posts()):
      while($q->have_posts()): $q->the_post();
        $card_terms = get_the_terms(get_the_ID(),'mde_tour_type');
        $slugs = $card_terms && !is_wp_error($card_terms) ? wp_list_pluck($card_terms,'slug') : array();
        ?>
        <div data-types="<?php echo esc_attr(implode(' ',$slugs)); ?>"><?php tpm9_tour_card(get_the_ID()); ?></div>
        <?php
      endwhile; wp_reset_postdata();
    else:
      ?>
      <div class="mde-ref-empty">
        <strong><?php esc_html_e('Tours are ready to be added.','mde'); ?></strong>
        <p><?php esc_html_e('Keep MDE Tour Manager active, then add or publish tours from Tours → Add New. The theme will populate this grid automatically.','mde'); ?></p>
        <?php if(current_user_can('edit_posts')): ?><a href="<?php echo esc_url(admin_url('post-new.php?post_type=mde_tour')); ?>"><?php esc_html_e('Add a tour','mde'); ?></a><?php endif; ?>
      </div>
      <?php
    endif;
    ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if(get_theme_mod('mde_show_comparison',true)): ?>
<section class="mde-ref-section mde-ref-comparison">
  <div class="mde-ref-container">
    <div class="mde-ref-section-head mde-ref-section-head--center">
      <span><?php echo esc_html(get_theme_mod('mde_comparison_kicker','Desert comparison')); ?></span>
      <h2><?php echo esc_html(get_theme_mod('mde_comparison_title','Choose Your Desert: Merzouga, Zagora or Chigaga')); ?></h2>
      <p><?php echo esc_html(get_theme_mod('mde_comparison_intro','Help travellers compare Morocco’s main desert experiences at a glance.')); ?></p>
    </div>
    <?php
      $comparison_rows = tpm9_ref_comparison_rows();
      $comparison_destinations = array(
        get_theme_mod('mde_compare_col_1','Merzouga'),
        get_theme_mod('mde_compare_col_2','Zagora'),
        get_theme_mod('mde_compare_col_3','Erg Chigaga'),
      );
    ?>
    <div class="mde-ref-table-wrap">
      <table class="mde-ref-compare-table">
        <thead>
          <tr>
            <th><?php esc_html_e('Feature','mde'); ?></th>
            <?php foreach($comparison_destinations as $destination): ?>
              <th><?php echo esc_html($destination); ?></th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach($comparison_rows as $row): ?>
            <tr>
              <?php foreach($row as $cell): ?><td><?php echo esc_html($cell); ?></td><?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="mde-ref-compare-cards" aria-label="<?php echo esc_attr__('Desert comparison','mde'); ?>">
      <?php foreach($comparison_destinations as $destination_index => $destination): ?>
        <article class="mde-ref-compare-card">
          <h3><?php echo esc_html($destination); ?></h3>
          <dl>
            <?php foreach($comparison_rows as $row): ?>
              <div class="mde-ref-compare-card__row">
                <dt><?php echo esc_html($row[0] ?? ''); ?></dt>
                <dd><?php echo esc_html($row[$destination_index + 1] ?? ''); ?></dd>
              </div>
            <?php endforeach; ?>
          </dl>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if(get_theme_mod('mde_show_why',true)): ?>
<section class="mde-ref-section mde-ref-why">
  <div class="mde-ref-container">
    <div class="mde-ref-section-head mde-ref-section-head--center mde-ref-section-head--light">
      <span><?php echo esc_html(get_theme_mod('mde_why_kicker','Why Trips Point Morocco')); ?></span>
      <h2><?php echo esc_html(get_theme_mod('mde_why_title','Book Morocco Direct, Travel With Confidence')); ?></h2>
      <p><?php echo esc_html(get_theme_mod('mde_why_intro','Show the concrete reasons travellers can trust your company and book directly.')); ?></p>
    </div>
    <div class="mde-ref-why-grid">
    <?php
    $why_icons=array('shield','star','money','clock');
    $why_defaults=array(
      array('Local Operator Details','Add your real licence and registration details here.'),
      array('Traveller Feedback','Use real approved reviews and your actual service standards.'),
      array('Direct Booking','Explain your direct-booking process and pricing clearly.'),
      array('Fast Contact','Tell customers how quickly you normally reply.'),
    );
    for($i=1;$i<=4;$i++): $d=$why_defaults[$i-1];
    ?>
      <div class="mde-ref-why-card">
        <div class="mde-ref-why-card__metric"><?php echo esc_html(get_theme_mod('mde_why_'.$i.'_metric',array('LOCAL','REVIEWS','DIRECT','FAST')[$i-1])); ?></div>
        <div class="mde-ref-why-card__icon"><?php echo tpm9_ref_icon($why_icons[$i-1],27); ?></div>
        <h3><?php echo esc_html(get_theme_mod('mde_why_'.$i.'_title',$d[0])); ?></h3>
        <p><?php echo esc_html(get_theme_mod('mde_why_'.$i.'_text',$d[1])); ?></p>
      </div>
    <?php endfor; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if(get_theme_mod('mde_show_story',true)): ?>
<section class="mde-ref-story">
  <div class="mde-ref-story__media">
    <?php if($story_id): ?><?php echo wp_get_attachment_image($story_id,'mde-hero',false,array('class'=>'mde-ref-story__img','loading'=>'lazy','decoding'=>'async')); ?><?php else: ?><div class="mde-ref-story__fallback"></div><?php endif; ?>
  </div>
  <div class="mde-ref-story__content">
    <span><?php echo esc_html(get_theme_mod('mde_story_kicker','Local knowledge · real Morocco')); ?></span>
    <h2><?php echo esc_html(get_theme_mod('mde_story_title','Routes With a Sense of Place')); ?></h2>
    <p><?php echo esc_html(get_theme_mod('mde_story_text','Tell your real story here: your local team, your routes, your guides, your vehicles and what travellers can expect when they book directly with you.')); ?></p>
    <div class="mde-ref-story__stats">
      <?php for($i=1;$i<=4;$i++): ?>
        <div><strong><?php echo esc_html(get_theme_mod('mde_story_stat_'.$i.'_value',array($tour_count?:'—','—','—','—')[$i-1])); ?></strong><span><?php echo esc_html(get_theme_mod('mde_story_stat_'.$i.'_label',array('Tour itineraries','Years of experience','Destinations','Starting price')[$i-1])); ?></span></div>
      <?php endfor; ?>
    </div>
    <a class="mde-ref-text-link" href="<?php echo esc_url(function_exists('tpm9_page_url')?tpm9_page_url('about'):home_url('/about/')); ?>"><?php esc_html_e('Discover our story','mde'); ?> →</a>
  </div>
</section>
<?php endif; ?>

<?php if(get_theme_mod('mde_show_reviews',true)): ?>
<section class="mde-ref-section mde-ref-reviews">
  <div class="mde-ref-container">
    <div class="mde-ref-section-head mde-ref-section-head--center">
      <span><?php echo esc_html(get_theme_mod('mde_reviews_kicker','Traveller reviews')); ?></span>
      <h2><?php echo esc_html(get_theme_mod('mde_reviews_title','What Our Guests Say')); ?></h2>
      <p><?php echo esc_html(get_theme_mod('mde_reviews_intro','Only approved reviews stored on this WordPress site are displayed here.')); ?></p>
    </div>
    <?php $reviews=get_comments(array('status'=>'approve','number'=>3,'post_type'=>'mde_tour','meta_key'=>'mde_rating')); ?>
    <?php if($reviews): ?>
    <div class="mde-ref-review-grid">
      <?php foreach($reviews as $review): $rr=max(1,min(5,(int)get_comment_meta($review->comment_ID,'mde_rating',true))); ?>
      <blockquote class="mde-ref-review-card">
        <div class="mde-ref-quote">“</div>
        <p><?php echo esc_html(wp_trim_words($review->comment_content,42)); ?></p>
        <footer><span class="mde-ref-review-avatar"><?php echo esc_html(mb_strtoupper(mb_substr($review->comment_author,0,1))); ?></span><div><strong><?php echo esc_html($review->comment_author); ?></strong><small><?php echo esc_html(get_the_title($review->comment_post_ID)); ?> · <?php echo esc_html($rr); ?>/5</small></div></footer>
      </blockquote>
      <?php endforeach; ?>
    </div>
    <?php elseif(current_user_can('moderate_comments')): ?>
      <div class="mde-ref-empty mde-ref-empty--compact"><strong><?php esc_html_e('Review section preview','mde'); ?></strong><p><?php esc_html_e('Approved tour reviews will appear here automatically. No testimonials are fabricated by the theme.','mde'); ?></p></div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<?php if(get_theme_mod('mde_show_faq',true)): ?>
<section class="mde-ref-section mde-ref-faq">
  <div class="mde-ref-container">
    <div class="mde-ref-section-head mde-ref-section-head--center">
      <span><?php echo esc_html(get_theme_mod('mde_faq_kicker','Frequently asked questions')); ?></span>
      <h2><?php echo esc_html(get_theme_mod('mde_faq_title','Plan Your Morocco Trip With Confidence')); ?></h2>
      <p><?php echo esc_html(get_theme_mod('mde_faq_intro','Everything travellers need to know before booking.')); ?></p>
    </div>
    <div class="mde-ref-faq-layout <?php echo $faq_image_id?'has-image':''; ?>">
      <div class="mde-ref-faq-list mde-faq-list">
      <?php $faqs=post_type_exists('mde_faq')?get_posts(array('post_type'=>'mde_faq','numberposts'=>7,'post_status'=>'publish','orderby'=>'menu_order title','order'=>'ASC')):array(); ?>
      <?php if($faqs): foreach($faqs as $faq): ?>
        <details><summary><span><?php echo esc_html($faq->post_title); ?></span><b>+</b></summary><div><?php echo wp_kses_post(wpautop($faq->post_content)); ?></div></details>
      <?php endforeach; elseif(current_user_can('edit_posts')): ?>
        <div class="mde-ref-empty mde-ref-empty--compact"><strong><?php esc_html_e('Add FAQ items','mde'); ?></strong><p><?php esc_html_e('FAQ entries created by MDE Tour Manager will be displayed here.','mde'); ?></p></div>
      <?php endif; ?>
      </div>
      <?php if($faq_image_id): ?><div class="mde-ref-faq-media"><?php echo wp_get_attachment_image($faq_image_id,'large',false,array('loading'=>'lazy','decoding'=>'async')); ?></div><?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if(get_theme_mod('mde_show_blog',true)): ?>
<section class="mde-ref-section mde-ref-blog">
  <div class="mde-ref-container">
    <div class="mde-ref-section-head mde-ref-section-head--left">
      <span><?php echo esc_html(get_theme_mod('mde_blog_kicker','Morocco travel guide')); ?></span>
      <h2><?php echo esc_html(get_theme_mod('mde_blog_title','Morocco Notes for Smarter Travel')); ?></h2>
      <p><?php echo esc_html(get_theme_mod('mde_blog_intro','Expert advice, destination guides and practical planning notes from your team.')); ?></p>
    </div>
    <div class="mde-ref-blog-grid">
      <?php $posts=get_posts(array('numberposts'=>3,'post_status'=>'publish')); foreach($posts as $p): ?>
      <article class="mde-ref-blog-card">
        <a class="mde-ref-blog-card__image" href="<?php echo esc_url(get_permalink($p)); ?>"><?php if(has_post_thumbnail($p)) echo get_the_post_thumbnail($p,'mde-card',array('loading'=>'lazy','decoding'=>'async')); ?></a>
        <div><small><?php $cats=get_the_category($p->ID); echo esc_html($cats ? $cats[0]->name : __('Travel Guide','mde')); ?></small><h3><a href="<?php echo esc_url(get_permalink($p)); ?>"><?php echo esc_html(get_the_title($p)); ?></a></h3><p><?php echo esc_html(wp_trim_words(get_the_excerpt($p),22)); ?></p></div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="mde-ref-final-cta">
  <div class="mde-ref-container">
    <h2><?php echo esc_html(get_theme_mod('mde_final_title','Your Morocco Story Starts Here')); ?></h2>
    <p><?php echo esc_html(get_theme_mod('mde_final_text','Send your dates, group size and priorities. Build the itinerary before you confirm.')); ?></p>
    <div><a class="mde-ref-btn mde-ref-btn--white" href="<?php echo esc_url($archive); ?>"><?php esc_html_e('Browse all desert tours','mde'); ?></a><a class="mde-ref-btn mde-ref-btn--outline" href="<?php echo esc_url(tpm9_whatsapp_url()); ?>" target="_blank" rel="noopener"><?php esc_html_e('Speak to a local expert','mde'); ?></a></div>
  </div>
</section>

</main>
<?php get_footer(); ?>
