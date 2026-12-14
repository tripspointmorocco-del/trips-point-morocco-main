<?php
if ( post_password_required() ) { return; }
?>
<div id="comments" class="tpm9-comments">
  <?php if ( have_comments() ) : ?>
    <ol class="tpm9-review-list"><?php wp_list_comments(array('style'=>'ol','short_ping'=>true,'avatar_size'=>0,'callback'=>'tpm9_comment_callback')); ?></ol>
    <?php the_comments_pagination(array('prev_text'=>'←','next_text'=>'→')); ?>
  <?php else: ?>
    <p class="tpm9-no-reviews"><?php esc_html_e('No customer reviews yet.','mde'); ?></p>
  <?php endif; ?>
  <div class="tpm9-review-form">
    <?php comment_form(array('title_reply'=>__('Write a review','mde'),'label_submit'=>__('Submit review','mde'),'comment_notes_before'=>'','comment_notes_after'=>'')); ?>
  </div>
</div>
