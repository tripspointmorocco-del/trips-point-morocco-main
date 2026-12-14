<?php
if(!defined('ABSPATH'))exit;
if ( ! function_exists('tpm9_tour_card') ) {
    function tpm9_tour_card($post_id){
        $u=get_permalink($post_id);$price=get_post_meta($post_id,'_mde_price',true);
        $comments=get_comments(array('post_id'=>$post_id,'status'=>'approve','type'=>'comment','meta_key'=>'mde_rating','number'=>0));
        $review_count=0; foreach($comments as $comment){$r=(int)get_comment_meta($comment->comment_ID,'mde_rating',true);if($r>=1&&$r<=5)$review_count++;}
        echo '<article class="mde-ref-tour-card"><a class="mde-ref-tour-card__image" href="'.esc_url($u).'">';
        if(has_post_thumbnail($post_id)) echo get_the_post_thumbnail($post_id,'large',array('loading'=>'lazy','decoding'=>'async','class'=>'mde-ref-tour-card__img'));
        echo '</a><div class="mde-ref-tour-card__body"><h3><a href="'.esc_url($u).'">'.esc_html(get_the_title($post_id)).'</a></h3>';
        if(has_excerpt($post_id)) echo '<p>'.esc_html(wp_trim_words(get_the_excerpt($post_id),28)).'</p>';
        echo '<div class="mde-ref-tour-card__foot"><div class="mde-ref-tour-card__from"><small>'.esc_html__('From','mde').'</small><strong>'.($price!==''?esc_html('€'.$price):'—').'</strong></div><div class="mde-ref-tour-card__rating"><span class="mde-ref-tour-card__stars mde-ref-tour-card__stars--fixed" aria-hidden="true">★★★★★</span><small class="mde-ref-tour-card__review-count">'.esc_html(number_format_i18n($review_count)).' '.esc_html__('reviews','mde').'</small></div></div></div></article>';
    }
}
get_header();
?>
<main id="primary" class="mde-ref-archive">
  <section class="mde-ref-archive__hero"><div class="mde-ref-container"><span><?php esc_html_e('Explore Morocco','mde'); ?></span><h1><?php esc_html_e('Tours & Experiences','mde'); ?></h1><p><?php esc_html_e('Filter by destination, travel style and budget, then open a tour to check dates and book.','mde'); ?></p></div></section>
  <section class="mde-ref-archive__body"><div class="mde-ref-container">
    <form class="mde-ref-archive-filter" method="get">
      <?php if(taxonomy_exists('mde_destination')) wp_dropdown_categories(array('taxonomy'=>'mde_destination','name'=>'destination','value_field'=>'slug','show_option_all'=>__('All destinations','mde'),'hide_empty'=>true,'selected'=>isset($_GET['destination'])?sanitize_title(wp_unslash($_GET['destination'])):'')); ?>
      <?php if(taxonomy_exists('mde_tour_type')) wp_dropdown_categories(array('taxonomy'=>'mde_tour_type','name'=>'type','value_field'=>'slug','show_option_all'=>__('All tour types','mde'),'hide_empty'=>true,'selected'=>isset($_GET['type'])?sanitize_title(wp_unslash($_GET['type'])):'')); ?>
      <input type="number" min="0" step="1" name="min_price" placeholder="<?php esc_attr_e('Min price','mde'); ?>" value="<?php echo isset($_GET['min_price'])?esc_attr((float)$_GET['min_price']):''; ?>">
      <select name="sort"><option value=""><?php esc_html_e('Recommended','mde'); ?></option><option value="price_asc" <?php selected(isset($_GET['sort'])?sanitize_key(wp_unslash($_GET['sort'])):'','price_asc'); ?>><?php esc_html_e('Price: low to high','mde'); ?></option><option value="price_desc" <?php selected(isset($_GET['sort'])?sanitize_key(wp_unslash($_GET['sort'])):'','price_desc'); ?>><?php esc_html_e('Price: high to low','mde'); ?></option><option value="newest" <?php selected(isset($_GET['sort'])?sanitize_key(wp_unslash($_GET['sort'])):'','newest'); ?>><?php esc_html_e('Newest','mde'); ?></option></select>
      <button><?php esc_html_e('Show tours','mde'); ?></button>
    </form>
    <div class="mde-ref-tour-grid mde-ref-tour-grid--archive"><?php if(have_posts()):while(have_posts()):the_post(); ?><div><?php tpm9_tour_card(get_the_ID()); ?></div><?php endwhile;else:?><div class="mde-ref-empty"><strong><?php esc_html_e('No tours found.','mde'); ?></strong><p><?php esc_html_e('Try removing one of the filters.','mde'); ?></p></div><?php endif; ?></div>
    <div class="mde-ref-pagination"><?php the_posts_pagination(array('mid_size'=>1,'prev_text'=>'←','next_text'=>'→')); ?></div>
  </div></section>
</main>
<?php get_footer(); ?>
