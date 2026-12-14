<?php
/**
 * Plugin Name: TPM Demo Content — Real Photos
 * Description: Imports editable Trips Point Morocco demo tours/blogs with real Creative Commons photographs downloaded into the WordPress Media Library. No SVG or generated demo artwork.
 * Version: 1.1.0
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Text Domain: tpm-demo-real
 */
if ( ! defined('ABSPATH') ) exit;

function tpmdemo11_find_post_by_title($title,$post_type='post'){
    $q=new WP_Query(array('post_type'=>$post_type,'post_status'=>'any','posts_per_page'=>1,'title'=>(string)$title,'orderby'=>'ID','order'=>'ASC','no_found_rows'=>true,'ignore_sticky_posts'=>true,'update_post_meta_cache'=>false,'update_post_term_cache'=>false));
    return !empty($q->posts)&&$q->posts[0] instanceof WP_Post ? $q->posts[0] : null;
}
function tpmdemo11_term($name,$tax){$t=term_exists($name,$tax);if(!$t)$t=wp_insert_term($name,$tax);if(is_wp_error($t))return 0;return(int)(is_array($t)?$t['term_id']:$t);}

function tpmdemo11_sources(){
    return array(
      1=>array('title'=>'Camel in Erg Chebbi','url'=>'https://upload.wikimedia.org/wikipedia/commons/thumb/2/28/Camel_in_Erg_Chebbi.jpg/1280px-Camel_in_Erg_Chebbi.jpg','source'=>'https://commons.wikimedia.org/wiki/File:Camel_in_Erg_Chebbi.jpg','author'=>'ThartmannWiki / Thomas Hartmann','license'=>'CC BY-SA 4.0','license_url'=>'https://creativecommons.org/licenses/by-sa/4.0/','alt'=>'Camel in the Erg Chebbi dunes near Merzouga, Morocco'),
      2=>array('title'=>'Morocco desert camp','url'=>'https://upload.wikimedia.org/wikipedia/commons/thumb/b/b4/Morocco_desert_camp.jpg/1280px-Morocco_desert_camp.jpg','source'=>'https://commons.wikimedia.org/wiki/File:Morocco_desert_camp.jpg','author'=>'Isabeldianamadrid','license'=>'CC BY-SA 4.0','license_url'=>'https://creativecommons.org/licenses/by-sa/4.0/','alt'=>'Real desert camp tents in Morocco'),
      3=>array('title'=>'Ait Ben Haddou','url'=>'https://upload.wikimedia.org/wikipedia/commons/1/1e/AitBenHaddou.jpg','source'=>'https://commons.wikimedia.org/wiki/File:AitBenHaddou.jpg','author'=>'Travisbickle86','license'=>'CC BY-SA 3.0','license_url'=>'https://creativecommons.org/licenses/by-sa/3.0/','alt'=>'Ait Ben Haddou ksar near Ouarzazate, Morocco'),
      4=>array('title'=>'Morocco Sahara caravan','url'=>'https://upload.wikimedia.org/wikipedia/commons/1/1a/Maroc_Sahara_caravane.jpg','source'=>'https://commons.wikimedia.org/wiki/File:Maroc_Sahara_caravane.jpg','author'=>'Bachmont','license'=>'CC BY 2.0','license_url'=>'https://creativecommons.org/licenses/by/2.0/','alt'=>'Camel caravan crossing the Moroccan Sahara dunes'),
      5=>array('title'=>'Sahara Erg Chebbi','url'=>'https://upload.wikimedia.org/wikipedia/commons/thumb/c/ca/Sahara_Erg_Chebbi.JPG/1280px-Sahara_Erg_Chebbi.JPG','source'=>'https://commons.wikimedia.org/wiki/File:Sahara_Erg_Chebbi.JPG','author'=>'Silas Stock','license'=>'CC BY-SA 3.0','license_url'=>'https://creativecommons.org/licenses/by-sa/3.0/','alt'=>'Sahara dunes beside Erg Chebbi in Morocco'),
      6=>array('title'=>'Atlas Mountains Morocco','url'=>'https://upload.wikimedia.org/wikipedia/commons/thumb/3/3c/Morocco%2C_Atlas_Mountain.jpg/1280px-Morocco%2C_Atlas_Mountain.jpg','source'=>'https://commons.wikimedia.org/wiki/File:Morocco,_Atlas_Mountain.jpg','author'=>'Dupont66','license'=>'CC BY 4.0','license_url'=>'https://creativecommons.org/licenses/by/4.0/','alt'=>'Village landscape in the Atlas Mountains of Morocco'),
      7=>array('title'=>'Essaouira port','url'=>'https://upload.wikimedia.org/wikipedia/commons/thumb/6/65/Essaouira%27s_port.jpg/1280px-Essaouira%27s_port.jpg','source'=>'https://commons.wikimedia.org/wiki/File:Essaouira%27s_port.jpg','author'=>'Haythem El Bougrini','license'=>'CC BY-SA 4.0','license_url'=>'https://creativecommons.org/licenses/by-sa/4.0/','alt'=>'Essaouira Atlantic port in Morocco'),
      8=>array('title'=>'Ouzoud Falls Morocco','url'=>'https://upload.wikimedia.org/wikipedia/commons/thumb/d/d9/Ouzoud_Falls_Morocco.jpg/960px-Ouzoud_Falls_Morocco.jpg','source'=>'https://commons.wikimedia.org/wiki/File:Ouzoud_Falls_Morocco.jpg','author'=>'Yoobaby','license'=>'CC BY-SA 4.0','license_url'=>'https://creativecommons.org/licenses/by-sa/4.0/','alt'=>'Ouzoud waterfalls in Morocco'),
    );
}

function tpmdemo11_attachment($index,$post_id=0){
    $sources=tpmdemo11_sources(); if(empty($sources[$index])) return new WP_Error('bad_photo','Unknown photo index.'); $s=$sources[$index];
    $existing=get_posts(array('post_type'=>'attachment','post_status'=>'inherit','posts_per_page'=>1,'fields'=>'ids','meta_key'=>'_tpmdemo11_index','meta_value'=>(string)$index,'no_found_rows'=>true));
    if($existing) return (int)$existing[0];
    require_once ABSPATH.'wp-admin/includes/file.php';
    require_once ABSPATH.'wp-admin/includes/media.php';
    require_once ABSPATH.'wp-admin/includes/image.php';
    $tmp=download_url($s['url'],60);
    if(is_wp_error($tmp)) return $tmp;
    $file=array('name'=>'trips-point-real-photo-'.$index.'.jpg','tmp_name'=>$tmp);
    $att=media_handle_sideload($file,$post_id,$s['title']);
    if(is_wp_error($att)){@unlink($tmp);return $att;}
    update_post_meta($att,'_tpmdemo11_index',(string)$index);
    update_post_meta($att,'_wp_attachment_image_alt',$s['alt']);
    update_post_meta($att,'_tpmdemo11_source',$s['source']);
    update_post_meta($att,'_tpmdemo11_author',$s['author']);
    update_post_meta($att,'_tpmdemo11_license',$s['license']);
    update_post_meta($att,'_tpmdemo11_license_url',$s['license_url']);
    wp_update_post(array('ID'=>$att,'post_excerpt'=>'Photo: '.$s['author'].' — '.$s['license'],'post_content'=>'Source: '.$s['source']."\nLicense: ".$s['license_url']));
    return (int)$att;
}
function tpmdemo11_titles(){return array(
  array('Private 3-Day Marrakech to Merzouga Desert Tour',195,140,'3 Days / 2 Nights','Marrakech → Merzouga','Private','Best Seller','Private Desert Tours','Merzouga'),
  array('Marrakech to Fes Desert Tour via Merzouga',225,160,'3 Days / 2 Nights','Marrakech → Fes','Private','Private 3 Days','Private Desert Tours','Merzouga'),
  array('Fes to Marrakech Desert Tour via Sahara',225,160,'3 Days / 2 Nights','Fes → Marrakech','Private','Private 3 Days','Private Desert Tours','Merzouga'),
  array('Shared 3-Day Sahara Tour from Marrakech',95,75,'3 Days / 2 Nights','Marrakech → Merzouga','Shared','Great Value','Shared Desert Tours','Merzouga'),
  array('2-Day Zagora Desert Tour from Marrakech',85,65,'2 Days / 1 Night','Marrakech → Zagora','Shared','Short Escape','Shared Desert Tours','Zagora'),
  array('Aït Ben Haddou & Ouarzazate Day Trip',39,29,'1 Day','Marrakech → Ouarzazate','Shared','Day Trip','Day Trips','Ouarzazate'),
  array('Essaouira Atlantic Coast Day Trip',35,25,'1 Day','Marrakech → Essaouira','Shared','Coastal Escape','Day Trips','Essaouira'),
  array('Atlas Mountains & Imlil Day Experience',45,32,'1 Day','Marrakech → Imlil','Small Group','Mountain Day','Day Trips','Atlas Mountains'),
);}
function tpmdemo11_install_tours(){
    if(!post_type_exists('mde_tour')) return new WP_Error('missing_cpt','Activate TPM Tours & Booking first.');
    $errors=array();
    foreach(tpmdemo11_titles() as $i=>$d){
        $e=tpmdemo11_find_post_by_title($d[0],'mde_tour');$id=$e?(int)$e->ID:0;
        // Never overwrite a real tour that happens to share a demo title.
        if($id&&'1'!==get_post_meta($id,'_tpm_demo',true))continue;
        if(!$id){$id=wp_insert_post(array('post_type'=>'mde_tour','post_status'=>'publish','post_title'=>$d[0],'post_excerpt'=>'Editable Morocco tour demo with real photography, itinerary and booking fields. Replace demo operational details before accepting customers.','post_content'=>'Discover a Morocco itinerary designed around clear logistics, local stops and direct booking. This starter content is fully editable. Replace timings, accommodation, meals, pickup rules and policies with your real offer before launch.','menu_order'=>$i));if(!$id||is_wp_error($id))continue;update_post_meta($id,'_tpm_demo','1');}
        $meta=array('price'=>$d[1],'price_num'=>$d[1],'child_price'=>$d[2],'infant_price'=>0,'currency'=>'EUR','old_price'=>round($d[1]*1.12),'duration'=>$d[3],'location'=>$d[4],'private_shared'=>$d[5],'badge'=>$d[6],'group_size'=>'Up to 12 guests','transport'=>'Air-conditioned vehicle','languages'=>'English, French, Arabic','start_time'=>'07:30','meeting_point'=>'Pickup from your accommodation or an agreed central meeting point','cancellation'=>'Free cancellation up to 24 hours before departure','capacity'=>12,'featured'=>'1','instant_confirmation'=>'1','reserve_pay_later'=>'1','likely_sellout'=>($i<3?'1':'0'),'highlights'=>"Travel through changing Moroccan landscapes\nVisit viewpoints, villages and historic stops\nClear pickup and direct local support\nSmall-group or private format depending on the tour\nComfortable transport and planned rest stops",'itinerary'=>"Departure and first landscapes | Meet your driver, confirm pickup and begin the journey with scenic stops. | Day 1\nRoute highlights and local experience | Continue through the main route with time for viewpoints, villages and activities. | Day 2\nFinal journey | Complete the itinerary and continue to the final city or return point. | Final day",'included'=>"Transport described in the tour\nDriver / local support\nAccommodation when stated\nMeals when stated\nPickup according to the tour rules",'excluded'=>"Flights\nTravel insurance\nPersonal expenses\nOptional activities not listed",'important_info'=>"Bring comfortable walking shoes\nCarry water and sun protection\nBring a warm layer for cooler evenings\nKeep travel documents and valuables with you",'not_suitable'=>'Travellers who cannot manage the driving time stated in the itinerary','faq'=>"Can this tour be private? | Private options depend on the selected itinerary.\nWhere is pickup? | Add your exact pickup zones and timing rules.\nWhat happens after booking? | You receive a booking reference and continue to checkout or confirmation.");
        foreach($meta as $k=>$v)update_post_meta($id,'_mde_'.$k,$v);
        $type=tpmdemo11_term($d[7],'mde_tour_type');$dest=tpmdemo11_term($d[8],'mde_destination');if($type)wp_set_post_terms($id,array($type),'mde_tour_type');if($dest)wp_set_post_terms($id,array($dest),'mde_destination');
        $gallery=array();$main=tpmdemo11_attachment($i+1,$id);if(is_wp_error($main)){$errors[]=$d[0].': '.$main->get_error_message();}else{set_post_thumbnail($id,$main);$gallery[]=$main;}
        for($g=1;$g<=5;$g++){$idx=(($i+$g)%8)+1;$ga=tpmdemo11_attachment($idx,$id);if(!is_wp_error($ga)&&$ga&&!in_array($ga,$gallery,true))$gallery[]=$ga;}
        if($gallery)update_post_meta($id,'_mde_gallery_ids',implode(',',$gallery));
    }
    return $errors;
}
function tpmdemo11_install_blogs(){
    $cat=term_exists('Morocco Travel Guide','category');if(!$cat)$cat=wp_insert_term('Morocco Travel Guide','category');$cid=is_wp_error($cat)?0:(int)(is_array($cat)?$cat['term_id']:$cat);
    $posts=array(
      array('Merzouga or Zagora: Which Desert Trip Fits Your Schedule?','Compare driving time, dune landscapes and typical tour lengths before choosing a desert route.',5),
      array('What to Pack for a Sahara Desert Tour','A practical checklist for warm days, cool evenings and long road journeys.',4),
      array('Best Time for a Morocco Desert Tour','How seasons affect heat, cool nights, daylight and the Sahara experience.',1),
      array('Marrakech to Merzouga: What the Road Journey Is Really Like','Set expectations for the High Atlas, kasbah country, valleys and the final approach to Erg Chebbi.',3),
      array('Private vs Shared Desert Tours in Morocco','A practical comparison of flexibility, budget, group size and pace.',2),
      array('Essaouira Day Trip: What to Expect from the Atlantic Coast','A starter guide to the medina, coast and a relaxed day away from Marrakech.',7),
    );
    foreach($posts as $p){$e=tpmdemo11_find_post_by_title($p[0],'post');$id=$e?(int)$e->ID:0;if(!$id){$id=wp_insert_post(array('post_type'=>'post','post_status'=>'publish','post_title'=>$p[0],'post_excerpt'=>$p[1],'post_content'=>wpautop('Editable demo travel-guide content. Expand it with your own verified route details, seasonal advice, pickup information and practical tips before publishing.'),'post_category'=>$cid?array($cid):array()));if(!$id||is_wp_error($id))continue;update_post_meta($id,'_tpm_demo','1');}$att=tpmdemo11_attachment($p[2],$id);if(!is_wp_error($att)&&$att)set_post_thumbnail($id,$att);}
}
function tpmdemo11_menu(){if(post_type_exists('mde_tour'))add_submenu_page('edit.php?post_type=mde_tour','Demo Real Photos','Demo Real Photos','manage_options','tpm-demo-real-photos','tpmdemo11_page');}
add_action('admin_menu','tpmdemo11_menu',95);
function tpmdemo11_page(){
    if(!current_user_can('manage_options'))return;$msg='';$errors=array();
    if(isset($_POST['tpmdemo11_action'])&&check_admin_referer('tpmdemo11_do')){$errors=tpmdemo11_install_tours();tpmdemo11_install_blogs();$msg='Demo tours, blog posts and real photographs were installed/refreshed.';}
    echo '<div class="wrap"><h1>Trips Point Morocco — Demo Real Photos</h1>';
    if($msg)echo '<div class="notice notice-success"><p>'.esc_html($msg).'</p></div>';
    if($errors){echo '<div class="notice notice-warning"><p><strong>Some photos could not be downloaded:</strong></p><ul>';foreach($errors as $e)echo '<li>'.esc_html($e).'</li>';echo '</ul><p>You can run the importer again later.</p></div>';}
    echo '<p>This importer uses <strong>real photographs</strong> from Wikimedia Commons, downloads them once into your WordPress Media Library, and stores source/author/license details on each attachment. No SVG or AI demo artwork is used. Your server needs outgoing HTTPS access during the import.</p>';
    echo '<form method="post">';wp_nonce_field('tpmdemo11_do');echo '<input type="hidden" name="tpmdemo11_action" value="install"><p><button class="button button-primary button-hero">Install / Refresh Demo Tours + Real Photos</button></p></form>';
    echo '<p>After import, the images are local Media Library files. You may deactivate this plugin; imported posts and photos remain.</p></div>';
}
function tpmdemo11_notice(){if(!current_user_can('activate_plugins'))return;if(!post_type_exists('mde_tour'))echo '<div class="notice notice-warning"><p><strong>TPM Demo Real Photos:</strong> Activate TPM Tours & Booking before importing demo tours.</p></div>';}
add_action('admin_notices','tpmdemo11_notice');
