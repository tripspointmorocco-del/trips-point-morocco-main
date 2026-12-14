<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/*
 * Sahara V9 runtime guards.
 * The header must never depend on a secondary helper file in order to render.
 */
if ( ! function_exists( 'tpm9_opt' ) ) {
    function tpm9_opt( $key, $default = '' ) { return get_theme_mod( 'mde_' . $key, $default ); }
}
if ( ! function_exists( 'tpm9_phone' ) ) { function tpm9_phone(){ return (string) tpm9_opt('phone','+212 600 000 000'); } }
if ( ! function_exists( 'tpm9_phone_raw' ) ) { function tpm9_phone_raw(){ return preg_replace('/\D+/','',tpm9_phone()); } }
if ( ! function_exists( 'tpm9_email' ) ) { function tpm9_email(){ return sanitize_email(tpm9_opt('email',get_option('admin_email'))); } }
if ( ! function_exists( 'tpm9_whatsapp_url' ) ) { function tpm9_whatsapp_url(){ $n=preg_replace('/\D+/','',(string)tpm9_opt('whatsapp',tpm9_phone_raw())); return $n?'https://wa.me/'.$n:(function_exists('tpm9_localized_home_url')?tpm9_localized_home_url():home_url('/')); } }
if ( ! function_exists( 'tpm9_book_url' ) ) { function tpm9_book_url(){ $u=tpm9_opt('book_url'); if($u)return $u; $a=post_type_exists('mde_tour')?get_post_type_archive_link('mde_tour'):false; return $a?:home_url('/tours/'); } }
if ( ! function_exists( 'tpm9_branding' ) ) {
    function tpm9_branding($class=''){
        echo '<a class="'.esc_attr($class).'" href="'.esc_url(function_exists('tpm9_localized_home_url')?tpm9_localized_home_url():home_url('/')).'" rel="home">';
        if(has_custom_logo()){
            echo wp_get_attachment_image(get_theme_mod('custom_logo'),'medium',false,array('class'=>'mde-ref-logo-img','decoding'=>'async'));
        } else {
            echo '<span class="mde-ref-brand-copy"><strong>'.esc_html(get_bloginfo('name')?:'Trips Point Morocco').'</strong>';
            $tagline=get_bloginfo('description'); if($tagline) echo '<small>'.esc_html($tagline).'</small>';
            echo '</span>';
        }
        echo '</a>';
    }
}

/* Local, request-scoped menu fallback. No global helper can be missing/redeclared. */
$tpm9_render_fallback_menu = static function() {
    $tour_url = function_exists('tpm9_tours_archive_url') ? tpm9_tours_archive_url() : (post_type_exists('mde_tour') ? get_post_type_archive_link('mde_tour') : home_url('/tours/'));
    $items = array(
        array('label'=>__('Desert Tours','mde'),'url'=>$tour_url,'children'=>array(
            array('label'=>__('Private Desert Tours','mde'),'url'=>add_query_arg('type','private-desert-tours',$tour_url)),
            array('label'=>__('Shared Desert Tours','mde'),'url'=>add_query_arg('type','shared-desert-tours',$tour_url)),
            array('label'=>__('Marrakech to Merzouga','mde'),'url'=>$tour_url),
        )),
        array('label'=>__('Day Trips','mde'),'url'=>$tour_url,'children'=>array(
            array('label'=>__('Ouzoud Waterfalls','mde'),'url'=>$tour_url),
            array('label'=>__('Essaouira','mde'),'url'=>$tour_url),
            array('label'=>__('Atlas Mountains','mde'),'url'=>$tour_url),
            array('label'=>__('Agafay Desert','mde'),'url'=>$tour_url),
        )),
        array('label'=>__('Trekking','mde'),'url'=>$tour_url),
        array('label'=>__('Travel Guide','mde'),'url'=>function_exists('tpm9_page_url')?tpm9_page_url('travel-guide'):home_url('/travel-guide/')),
        array('label'=>__('About Us','mde'),'url'=>function_exists('tpm9_page_url')?tpm9_page_url('about'):home_url('/about/')),
        array('label'=>__('Contact','mde'),'url'=>function_exists('tpm9_page_url')?tpm9_page_url('contact'):home_url('/contact/')),
    );
    echo '<ul class="mde-menu">';
    foreach($items as $item){
        $has=!empty($item['children']);
        echo '<li class="mde-menu-item'.($has?' mde-has-children menu-item-has-children':'').'">';
        echo '<a class="mde-menu-link" href="'.esc_url($item['url']).'"><span>'.esc_html($item['label']).'</span>';
        echo '</a>';
        if($has){
            echo '<button type="button" class="mde-mobile-submenu-toggle" aria-expanded="false" aria-label="'.esc_attr__('Open submenu','mde').'"><span aria-hidden="true">+</span></button>';
            echo '<ul class="mde-submenu sub-menu">';
            foreach($item['children'] as $child){ echo '<li class="mde-menu-item mde-submenu-item"><a class="mde-submenu-link" href="'.esc_url($child['url']).'">'.esc_html($child['label']).'</a></li>'; }
            echo '</ul>';
        }
        echo '</li>';
    }
    echo '</ul>';
};
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<?php wp_head(); ?>
</head>
<body <?php body_class('mde-ref-body'); ?>>
<?php wp_body_open(); ?>
<a class="sr-only focus:not-sr-only" href="#primary"><?php esc_html_e('Skip to content','mde'); ?></a>

<header class="mde-ref-header" data-header>
  <div class="mde-ref-header__inner">
    <?php tpm9_branding('mde-ref-brand'); ?>

    <nav class="mde-ref-desktop-nav" aria-label="<?php esc_attr_e('Primary menu','mde'); ?>">
      <?php
      if ( has_nav_menu('primary') ) {
        wp_nav_menu(array(
          'theme_location'=>'primary',
          'container'=>false,
          'menu_class'=>'mde-menu',
          'depth'=>3,
          'fallback_cb'=>false,
        ));
      } else {
        $tpm9_render_fallback_menu();
      }
      ?>
    </nav>

    <div class="mde-ref-header__actions">
      <a class="mde-ref-book" href="<?php echo esc_url(tpm9_book_url()); ?>"><?php echo esc_html(tpm9_opt('book_label','Book Now')); ?></a>
      <?php if(function_exists('tpm9_language_switcher')) tpm9_language_switcher(false); ?>
      <button class="mde-ref-menu-toggle" type="button" aria-expanded="false" aria-controls="mde-mobile-drawer" data-menu-toggle>
        <span class="sr-only"><?php esc_html_e('Open menu','mde'); ?></span>
        <span></span><span></span><span></span>
      </button>
    </div>
  </div>
</header>

<aside id="mde-mobile-drawer" class="mde-ref-mobile-drawer" aria-hidden="true">
  <div class="mde-ref-mobile-head">
    <?php tpm9_branding('mde-ref-brand mde-ref-brand--mobile'); ?>
    <button class="mde-ref-menu-close" type="button" data-menu-close aria-label="<?php esc_attr_e('Close menu','mde'); ?>">×</button>
  </div>
  <nav class="mde-ref-mobile-nav" aria-label="<?php esc_attr_e('Mobile menu','mde'); ?>">
    <?php
    if ( has_nav_menu('primary') ) {
      wp_nav_menu(array(
        'theme_location'=>'primary',
        'container'=>false,
        'menu_class'=>'mde-menu',
        'depth'=>3,
        'fallback_cb'=>false,
      ));
    } else {
      $tpm9_render_fallback_menu();
    }
    ?>
  </nav>
  <div class="mde-ref-mobile-cta">
    <a href="<?php echo esc_url(tpm9_book_url()); ?>"><?php echo esc_html(tpm9_opt('book_label','Book Now')); ?></a>
  </div>
  <?php if(function_exists('tpm9_language_switcher')) tpm9_language_switcher(true); ?>
</aside>
