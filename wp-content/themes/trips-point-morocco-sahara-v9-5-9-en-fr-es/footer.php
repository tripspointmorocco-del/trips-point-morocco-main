<?php if(!defined('ABSPATH'))exit; if(!function_exists('tpm9_opt')){ $f=__DIR__.'/functions.php'; if(is_readable($f)) require_once $f; } ?>
<footer class="mde-ref-footer">
  <div class="mde-ref-container mde-ref-footer__grid">
    <div class="mde-ref-footer__brand">
      <?php tpm9_branding('mde-ref-brand mde-ref-brand--footer'); ?>
      <p><?php echo wp_kses_post(tpm9_opt('footer_about','Morocco tours, Sahara journeys, Atlas experiences and tailor-made travel planned by a local team.')); ?></p>
      <div class="mde-ref-footer__contact">
        <?php if(tpm9_opt('address')):?><span><?php echo esc_html(tpm9_opt('address')); ?></span><?php endif; ?>
        <a href="tel:+<?php echo esc_attr(tpm9_phone_raw()); ?>"><?php echo esc_html(tpm9_phone()); ?></a>
        <a href="mailto:<?php echo esc_attr(tpm9_email()); ?>"><?php echo esc_html(tpm9_email()); ?></a>
      </div>
      <div class="mde-ref-socials">
        <?php foreach(array('facebook'=>'f','instagram'=>'◎','youtube'=>'▶','tripadvisor'=>'◉') as $key=>$icon): if($url=tpm9_opt($key)): ?><a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr(ucfirst($key)); ?>"><?php echo esc_html($icon); ?></a><?php endif; endforeach; ?>
      </div>
    </div>

    <?php foreach(array('footer_tours'=>get_theme_mod('mde_footer_tours_title','Desert Tours'),'footer_trips'=>get_theme_mod('mde_footer_trips_title','Day Trips'),'footer_links'=>get_theme_mod('mde_footer_info_title','Help & Info')) as $loc=>$title): ?>
      <div class="mde-ref-footer__col">
        <h3><?php echo esc_html($title); ?></h3>
        <?php if(has_nav_menu($loc)): ?>
          <?php wp_nav_menu(array('theme_location'=>$loc,'container'=>false,'depth'=>1,'menu_class'=>'mde-ref-footer-menu')); ?>
        <?php else: ?>
          <ul class="mde-ref-footer-menu">
            <?php if('footer_tours'===$loc): ?>
              <li><a href="<?php echo esc_url(tpm9_book_url()); ?>"><?php esc_html_e('All Desert Tours','mde'); ?></a></li>
              <li><a href="<?php echo esc_url(tpm9_book_url()); ?>"><?php esc_html_e('Private Sahara Tours','mde'); ?></a></li>
              <li><a href="<?php echo esc_url(tpm9_book_url()); ?>"><?php esc_html_e('Shared Group Desert Tours','mde'); ?></a></li>
            <?php elseif('footer_trips'===$loc): ?>
              <li><a href="<?php echo esc_url(tpm9_book_url()); ?>"><?php esc_html_e('All Day Trips','mde'); ?></a></li>
              <li><a href="<?php echo esc_url(tpm9_book_url()); ?>"><?php esc_html_e('Atlas Mountains','mde'); ?></a></li>
              <li><a href="<?php echo esc_url(tpm9_book_url()); ?>"><?php esc_html_e('Essaouira','mde'); ?></a></li>
            <?php else: ?>
              <li><a href="<?php echo esc_url(function_exists('tpm9_page_url')?tpm9_page_url('about'):home_url('/about/')); ?>"><?php esc_html_e('About Us','mde'); ?></a></li>
              <li><a href="<?php echo esc_url(function_exists('tpm9_page_url')?tpm9_page_url('contact'):home_url('/contact/')); ?>"><?php esc_html_e('Contact Us','mde'); ?></a></li>
              <li><a href="<?php echo esc_url(function_exists('tpm9_page_url')?tpm9_page_url('travel-guide'):home_url('/travel-guide/')); ?>"><?php esc_html_e('Travel Guide','mde'); ?></a></li>
            <?php endif; ?>
          </ul>
        <?php endif; ?>
        <?php if('footer_links'===$loc && function_exists('tpm9_language_switcher')) tpm9_language_switcher(false); ?>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="mde-ref-container mde-ref-footer__bottom">
    <span>© <?php echo esc_html(gmdate('Y').' '.get_bloginfo('name')); ?>. <?php echo esc_html(get_theme_mod('mde_footer_rights','All rights reserved.')); ?></span>
    <span><?php echo esc_html(tpm9_opt('license')); ?></span>
    <?php if(has_nav_menu('footer_legal')) wp_nav_menu(array('theme_location'=>'footer_legal','container'=>false,'depth'=>1,'menu_class'=>'mde-ref-footer-legal')); ?>
  </div>
</footer>

<button class="mde-ref-backtop" type="button" aria-label="<?php esc_attr_e('Back to top','mde'); ?>" data-backtop>↑</button>
<a class="mde-ref-whatsapp-float" href="<?php echo esc_url(tpm9_whatsapp_url()); ?>" target="_blank" rel="noopener">
  <span class="mde-ref-whatsapp-float__icon"><?php echo tpm9_whatsapp_svg(25); ?></span>
  <span><strong><?php echo esc_html(get_theme_mod('mde_whatsapp_label','WhatsApp')); ?></strong><small><?php echo esc_html(get_theme_mod('mde_whatsapp_subtitle','Chat with us now!')); ?></small></span>
</a>

<?php wp_footer(); ?>
</body></html>
