<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Find one post by an exact title without using deprecated the deprecated title lookup function.
 *
 * @param string $title     Exact post title.
 * @param string $post_type Post type slug.
 * @return WP_Post|null
 */
function tpmtours3_find_post_by_title( $title, $post_type = 'post' ) {
    $query = new WP_Query( array(
        'post_type'              => $post_type,
        'post_status'            => 'any',
        'posts_per_page'         => 1,
        'title'                  => (string) $title,
        'orderby'                => 'ID',
        'order'                  => 'ASC',
        'no_found_rows'          => true,
        'ignore_sticky_posts'    => true,
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false,
    ) );

    return ! empty( $query->posts ) && $query->posts[0] instanceof WP_Post
        ? $query->posts[0]
        : null;
}

function tpmtours3_demo_image_attachment( $index, $post_id = 0 ) {
    $index=max(1,min(8,(int)$index));$source=TPM_TOURS_PRO_DIR.'assets/demo/demo-tour-'.$index.'.webp';if(!is_readable($source))return 0;$uploads=wp_upload_dir();if(!empty($uploads['error']))return 0;$name='tpm-v3-demo-'.$index.'.webp';$dest=trailingslashit($uploads['path']).$name;if(!file_exists($dest)&&!copy($source,$dest))return 0;$url=trailingslashit($uploads['url']).$name;$existing=attachment_url_to_postid($url);if($existing)return(int)$existing;$attachment=wp_insert_attachment(array('post_mime_type'=>'image/webp','post_title'=>'TPM Demo Image '.$index,'post_status'=>'inherit'),$dest,$post_id);if(is_wp_error($attachment)||!$attachment)return 0;require_once ABSPATH.'wp-admin/includes/image.php';$metadata=wp_generate_attachment_metadata($attachment,$dest);if($metadata)wp_update_attachment_metadata($attachment,$metadata);return(int)$attachment;
}
function tpmtours3_term($name,$taxonomy){$term=term_exists($name,$taxonomy);if(!$term)$term=wp_insert_term($name,$taxonomy);if(is_wp_error($term))return 0;return(int)(is_array($term)?$term['term_id']:$term);}

function tpmtours3_create_demo_tours(){
    tpmtours3_register_content();
    $defs=array(
      array('Private 3-Day Marrakech to Merzouga Desert Tour',195,140,'3 Days / 2 Nights','Marrakech → Merzouga','Private','Best Seller','Private Desert Tours','Merzouga'),
      array('Marrakech to Fes Desert Tour via Merzouga',225,160,'3 Days / 2 Nights','Marrakech → Fes','Private','Private 3 Days','Private Desert Tours','Merzouga'),
      array('Fes to Marrakech Desert Tour via Sahara',225,160,'3 Days / 2 Nights','Fes → Marrakech','Private','Private 3 Days','Private Desert Tours','Merzouga'),
      array('Shared 3-Day Sahara Tour from Marrakech',95,75,'3 Days / 2 Nights','Marrakech → Merzouga','Shared','Great Value','Shared Desert Tours','Merzouga'),
      array('2-Day Zagora Desert Tour from Marrakech',85,65,'2 Days / 1 Night','Marrakech → Zagora','Shared','Short Escape','Shared Desert Tours','Zagora'),
      array('Aït Ben Haddou & Ouarzazate Day Trip',39,29,'1 Day','Marrakech → Ouarzazate','Shared','Day Trip','Day Trips','Ouarzazate'),
      array('Essaouira Atlantic Coast Day Trip',35,25,'1 Day','Marrakech → Essaouira','Shared','Coastal Escape','Day Trips','Essaouira'),
      array('Atlas Mountains & Imlil Day Experience',45,32,'1 Day','Marrakech → Imlil','Small Group','Mountain Day','Day Trips','Atlas Mountains'),
    );
    foreach($defs as $i=>$d){
      $existing=tpmtours3_find_post_by_title($d[0],'mde_tour');if($existing)continue;
      $overview='This editable demo itinerary shows how a complete Morocco tour page can look. Replace the route notes, timings, accommodation, meals, cancellation policy and operational details with your real offer before launch.';
      $id=wp_insert_post(array('post_type'=>'mde_tour','post_status'=>'publish','post_title'=>$d[0],'post_excerpt'=>'A flexible Morocco experience with clear inclusions, route highlights and direct booking. Demo content — edit before launch.','post_content'=>$overview,'menu_order'=>$i));if(!$id||is_wp_error($id))continue;
      $meta=array('price'=>$d[1],'price_num'=>$d[1],'child_price'=>$d[2],'infant_price'=>0,'currency'=>'EUR','old_price'=>round($d[1]*1.12),'duration'=>$d[2+1],'location'=>$d[4],'private_shared'=>$d[5],'badge'=>$d[6],'group_size'=>'Up to 12 guests','transport'=>'Air-conditioned vehicle','languages'=>'English, French, Arabic','start_time'=>'07:30','meeting_point'=>'Pickup from your accommodation or an agreed central point','cancellation'=>'Free cancellation up to 24 hours before departure','capacity'=>12,'featured'=>'1','instant_confirmation'=>'1','reserve_pay_later'=>'1','highlights'=>"Cross changing Moroccan landscapes\nVisit historic villages and viewpoints\nTravel with local driver support\nEnjoy clear pickup and itinerary information",'itinerary'=>"Departure & first landscapes | Meet your driver and begin the route with planned scenic stops. | Day 1\nMain experience | Continue through the route highlights and overnight area described in the tour. | Day 2\nFinal journey | Complete the experience and continue to the final city or return point. | Final day",'included'=>"Transport described in the tour\nDriver / local support\nAccommodation when stated\nMeals when stated",'excluded'=>"Flights\nTravel insurance\nPersonal expenses\nOptional activities not listed",'important_info'=>"Bring comfortable walking shoes\nCarry water and sun protection\nTemperatures can change significantly between day and night",'not_suitable'=>"Travellers who cannot manage the driving time stated in the itinerary",'faq'=>"Can this tour be private? | Private options depend on the selected itinerary. Update this answer with your real policy.\nWhere is pickup? | Add your exact pickup zones and timing rules.\nWhat happens after booking? | The booking system records the request and can redirect to WooCommerce payment when available.");
      foreach($meta as $k=>$v)update_post_meta($id,'_mde_'.$k,$v);
      $type=tpmtours3_term($d[7],'mde_tour_type');$dest=tpmtours3_term($d[8],'mde_destination');if($type)wp_set_post_terms($id,array($type),'mde_tour_type');if($dest)wp_set_post_terms($id,array($dest),'mde_destination');$att=tpmtours3_demo_image_attachment($i+1,$id);if($att){set_post_thumbnail($id,$att);$gallery=array($att);for($g=1;$g<=4;$g++){$next=(($i+$g)%8)+1;$ga=tpmtours3_demo_image_attachment($next,$id);if($ga&&!in_array($ga,$gallery,true))$gallery[]=$ga;}update_post_meta($id,'_mde_gallery_ids',implode(',',$gallery));}update_post_meta($id,'_tpm_demo','1');
    }
    update_option('tpmtours3_demo_installed',1,false);
}

function tpmtours3_create_demo_faqs(){
    tpmtours3_register_content();$faqs=array('How do I book a tour?'=>'Choose a tour, select a date and guest count, then submit the booking form. If WooCommerce checkout is enabled you can continue to payment; otherwise the request is sent to the operator for confirmation.','Can I customise a private itinerary?'=>'Private itineraries can be adapted when the operator offers that option. Replace this demo answer with your exact policy and any price rules.','What should I bring for a Sahara tour?'=>'Comfortable footwear, sun protection, water and a light layer for cooler evenings are common essentials. Adapt this list to the season and route.','Where do tours depart from?'=>'Pickup rules vary by tour. Add the exact hotels, meeting points, timing windows and any areas that require a supplement.');foreach($faqs as $q=>$a){if(tpmtours3_find_post_by_title($q,'mde_faq'))continue;wp_insert_post(array('post_type'=>'mde_faq','post_status'=>'publish','post_title'=>$q,'post_content'=>$a));}}

function tpmtours3_create_demo_blogs(){
    $cat=term_exists('Morocco Travel Guide','category');if(!$cat)$cat=wp_insert_term('Morocco Travel Guide','category');$cat_id=is_wp_error($cat)?0:(int)(is_array($cat)?$cat['term_id']:$cat);
    $posts=array(
      array('Merzouga or Zagora: Which Desert Trip Fits Your Schedule?','Compare driving time, dune landscapes and typical tour lengths before choosing a desert route.','Merzouga is the classic choice for travellers seeking the high Erg Chebbi dunes, while Zagora can work for shorter itineraries. Your best option depends on available days, departure city and how much driving you are comfortable with.\n\nUse this starter article as a framework, then add accurate journey times, seasonal notes and your own route recommendations.'),
      array('What to Pack for a Sahara Desert Tour','A practical starter checklist for warm days, cool evenings and long road journeys.','Pack lightweight layers, comfortable closed shoes, sun protection and a reusable water bottle. Desert temperatures can shift quickly after sunset, so a warmer layer can be useful even when daytime conditions are hot.\n\nReplace this demo text with a season-specific checklist based on your vehicles, camps and activities.'),
      array('Best Time for a Morocco Desert Tour','How seasons affect heat, cold nights, daylight and the overall Sahara experience.','Spring and autumn are popular because daytime temperatures are often easier for long sightseeing days. Winter can bring cold nights, while summer can be extremely hot in desert areas.\n\nAdd your own operational calendar and route-specific advice before publishing this guide.'),
      array('Marrakech to Merzouga: What the Road Journey Is Really Like','Set expectations for the High Atlas, kasbah country, valleys and the final approach to Erg Chebbi.','A multi-day Marrakech to Merzouga route is part road trip and part destination experience. The changing landscapes, village stops and mountain passes are a major part of the journey, not just the transfer to the dunes.\n\nUse this demo post to explain realistic driving hours and where your tours stop.'),
      array('Private vs Shared Desert Tours in Morocco','A simple comparison of flexibility, budget, group size and pace.','Shared tours usually reduce the per-person price and follow a fixed schedule. Private trips can offer more control over stops and pace, but the exact level of flexibility depends on the operator and itinerary.\n\nUpdate this article with your real vehicle sizes, departure rules and private-tour customisation policy.'),
      array('Aït Ben Haddou: A Useful Stop on the Road South','Why this historic ksar is commonly included on routes between Marrakech and the desert.','Aït Ben Haddou is a well-known fortified settlement near Ouarzazate and a common stop on southern Morocco itineraries. Travellers should allow time to walk, take photos and understand how the visit fits into the day’s driving schedule.\n\nAdd local access details, guide arrangements and current practical information before launch.'),
    );
    foreach($posts as $i=>$p){if(tpmtours3_find_post_by_title($p[0],'post'))continue;$id=wp_insert_post(array('post_type'=>'post','post_status'=>'publish','post_title'=>$p[0],'post_excerpt'=>$p[1],'post_content'=>wpautop(str_replace("\n\n","\n\n",$p[2])),'post_category'=>$cat_id?array($cat_id):array()));if($id&&!is_wp_error($id)){$att=tpmtours3_demo_image_attachment(($i%8)+1,$id);if($att)set_post_thumbnail($id,$att);update_post_meta($id,'_tpm_demo','1');}}
    update_option('tpmtours3_demo_installed',1,false);
}
