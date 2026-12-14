<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

function tpm9_customize_register( $wp_customize ) {
	$wp_customize->add_panel( 'mde_panel', array( 'title' => __( 'Trips Point — Design & Content', 'mde' ), 'priority' => 20 ) );

	$wp_customize->add_section( 'mde_brand', array( 'title' => __( 'Brand & Design', 'mde' ), 'panel' => 'mde_panel' ) );
	$colors = array(
		'mde_color_primary' => array( __( 'Primary / terracotta CTA', 'mde' ), '#b5522a' ),
		'mde_color_dark'    => array( __( 'Dark Atlas / text background', 'mde' ), '#20342f' ),
		'mde_color_sand'    => array( __( 'Sand background', 'mde' ), '#f1dfbd' ),
		'mde_color_gold'    => array( __( 'Saffron / gold accent', 'mde' ), '#d5a13a' ),
		'mde_color_cream'   => array( __( 'Warm cream background', 'mde' ), '#fcf8f1' ),
		'mde_color_ink'     => array( __( 'Main text color', 'mde' ), '#2d251f' ),
		'mde_color_muted'   => array( __( 'Muted text color', 'mde' ), '#756a60' ),
	);
	foreach ( $colors as $id => $data ) {
		$wp_customize->add_setting( $id, array( 'default' => $data[1], 'sanitize_callback' => 'sanitize_hex_color' ) );
		$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, $id, array( 'label' => $data[0], 'section' => 'mde_brand' ) ) );
	}
	$wp_customize->add_setting( 'mde_radius', array( 'default' => 10, 'sanitize_callback' => 'absint' ) );
	$wp_customize->add_control( 'mde_radius', array( 'label' => __( 'Card corner radius (px)', 'mde' ), 'section' => 'mde_brand', 'type' => 'number', 'input_attrs' => array( 'min' => 0, 'max' => 36 ) ) );

	$wp_customize->add_section( 'mde_hero', array( 'title' => __( 'Homepage Hero', 'mde' ), 'panel' => 'mde_panel' ) );
	$text_fields = array(
		'mde_hero_eyebrow'  => array( __( 'Eyebrow', 'mde' ), 'Morocco desert journeys · Local team' ),
		'mde_hero_title'    => array( __( 'Main title', 'mde' ), 'Morocco, Written in Sand.' ),
		'mde_hero_accent'   => array( __( 'Accent title', 'mde' ), 'Travel Beyond the Horizon.' ),
		'mde_hero_subtitle' => array( __( 'Subtitle', 'mde' ), 'Expert-led desert tours from Marrakech, Fes, Casablanca and Agadir — Sahara journeys planned by a local Morocco team.' ),
		'mde_hero_cta'      => array( __( 'Primary button label', 'mde' ), 'Begin Your Journey' ),
		'mde_hero_cta2'     => array( __( 'Secondary button label', 'mde' ), 'Craft Your Story' ),
		'mde_scroll_label'   => array( __( 'Scroll down label', 'mde' ), 'Scroll down' ),
	);
	foreach ( $text_fields as $id => $data ) {
		$wp_customize->add_setting( $id, array( 'default' => $data[1], 'sanitize_callback' => 'sanitize_text_field' ) );
		$wp_customize->add_control( $id, array( 'label' => $data[0], 'section' => 'mde_hero', 'type' => 'text' ) );
	}
	// Legacy single image is kept as a fallback for upgrades.
	$wp_customize->add_setting( 'mde_hero_image', array( 'sanitize_callback' => 'absint' ) );
	$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, 'mde_hero_image', array( 'label' => __( 'Legacy hero image (fallback)', 'mde' ), 'section' => 'mde_hero', 'mime_type' => 'image' ) ) );
	for ( $slide_i = 1; $slide_i <= 4; $slide_i++ ) {
		$id = 'mde_hero_slide_' . $slide_i . '_image';
		$wp_customize->add_setting( $id, array( 'sanitize_callback' => 'absint' ) );
		$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, $id, array( 'label' => sprintf( __( 'Hero slider photo %d', 'mde' ), $slide_i ), 'section' => 'mde_hero', 'mime_type' => 'image' ) ) );
	}
	$wp_customize->add_setting( 'mde_hero_autoplay', array( 'default'=>true, 'sanitize_callback'=>'wp_validate_boolean' ) );
	$wp_customize->add_control( 'mde_hero_autoplay', array( 'label'=>__( 'Autoplay hero slider', 'mde' ), 'section'=>'mde_hero', 'type'=>'checkbox' ) );
	$wp_customize->add_setting( 'mde_hero_interval', array( 'default'=>6500, 'sanitize_callback'=>'absint' ) );
	$wp_customize->add_control( 'mde_hero_interval', array( 'label'=>__( 'Slider interval (milliseconds)', 'mde' ), 'section'=>'mde_hero', 'type'=>'number', 'input_attrs'=>array('min'=>3500,'max'=>12000,'step'=>500) ) );
	foreach ( array( 'mde_hero_cta_url' => array( __( 'Primary button URL', 'mde' ), '' ), 'mde_hero_cta2_url' => array( __( 'Secondary button URL', 'mde' ), '' ) ) as $id => $data ) {
		$wp_customize->add_setting( $id, array( 'default' => $data[1], 'sanitize_callback' => 'esc_url_raw' ) );
		$wp_customize->add_control( $id, array( 'label' => $data[0], 'section' => 'mde_hero', 'type' => 'url' ) );
	}

	$wp_customize->add_section( 'mde_home_sections', array( 'title' => __( 'Homepage Sections', 'mde' ), 'panel' => 'mde_panel' ) );
	$home_text = array(
		'mde_tours_kicker' => array( __( 'Tours kicker', 'mde' ), 'Our Tours' ),
		'mde_tours_title'  => array( __( 'Tours title', 'mde' ), 'Sahara Journeys & Morocco Day Trips' ),
		'mde_tours_intro'  => array( __( 'Tours intro', 'mde' ), 'A focused collection of desert routes, day trips and private Morocco experiences — with clear pricing and booking details.' ),
		'mde_story_title'  => array( __( 'Story title', 'mde' ), 'Routes with a sense of place.' ),
		'mde_story_text'   => array( __( 'Story text', 'mde' ), 'Use this section to explain your local expertise, service standards, vehicles, guides and what makes your company different.' ),
		'mde_faq_title'    => array( __( 'FAQ title', 'mde' ), 'Plan your Morocco trip with confidence' ),
		'mde_blog_title'   => array( __( 'Travel guide title', 'mde' ), 'Morocco notes for smarter travel' ),
	);
	foreach ( $home_text as $id => $data ) {
		$wp_customize->add_setting( $id, array( 'default' => $data[1], 'sanitize_callback' => 'sanitize_text_field' ) );
		$wp_customize->add_control( $id, array( 'label' => $data[0], 'section' => 'mde_home_sections', 'type' => ( false !== strpos( $id, 'text' ) || false !== strpos( $id, 'intro' ) ) ? 'textarea' : 'text' ) );
	}

	$extra_home = array(
		'mde_why_kicker'    => array( __( 'Why section kicker', 'mde' ), 'Why book direct', 'text' ),
		'mde_why_title'     => array( __( 'Why section title', 'mde' ), 'Book Morocco direct, travel with confidence', 'text' ),
		'mde_reviews_kicker'=> array( __( 'Reviews kicker', 'mde' ), 'Traveller reviews', 'text' ),
		'mde_reviews_title' => array( __( 'Reviews title', 'mde' ), 'What our guests say', 'text' ),
		'mde_reviews_intro' => array( __( 'Reviews intro', 'mde' ), 'Only approved tour reviews stored on your WordPress site are displayed here.', 'textarea' ),
		'mde_faq_intro'     => array( __( 'FAQ intro', 'mde' ), 'Keep these answers practical and specific to your real booking process.', 'textarea' ),
		'mde_blog_kicker'   => array( __( 'Travel guide kicker', 'mde' ), 'Travel guide', 'text' ),
		'mde_blog_intro'    => array( __( 'Travel guide intro', 'mde' ), 'Useful destination notes and planning articles can support both travellers and organic search.', 'textarea' ),
		'mde_blog_page_kicker' => array( __( 'Blog page kicker', 'mde' ), 'Morocco Travel Guides', 'text' ),
		'mde_blog_page_title' => array( __( 'Blog page title', 'mde' ), 'Plan Your Perfect Morocco Trip', 'text' ),
		'mde_blog_page_intro' => array( __( 'Blog page introduction', 'mde' ), 'Expert planning notes, destination guides and practical Morocco travel advice from our team.', 'textarea' ),
	);
	foreach ( $extra_home as $id => $data ) {
		$wp_customize->add_setting( $id, array( 'default'=>$data[1], 'sanitize_callback'=>'sanitize_text_field' ) );
		$wp_customize->add_control( $id, array( 'label'=>$data[0], 'section'=>'mde_home_sections', 'type'=>$data[2] ) );
	}
	$why_defaults = array(
		array( 'Direct local contact', 'Speak with the team arranging your route instead of a distant marketplace.' ),
		array( 'Clear itineraries', 'Know the route, the inclusions and the travel style before you confirm.' ),
		array( 'Flexible private trips', 'Adjust timing and stops when the selected tour is offered as a private journey.' ),
		array( 'Support that stays close', 'Keep one clear contact channel for pre-trip questions and on-route support.' ),
	);
	for ( $i = 1; $i <= 4; $i++ ) {
		$wp_customize->add_setting( 'mde_why_'.$i.'_title', array( 'default'=>$why_defaults[$i-1][0], 'sanitize_callback'=>'sanitize_text_field' ) );
		$wp_customize->add_control( 'mde_why_'.$i.'_title', array( 'label'=>sprintf( __( 'Why item %d — title', 'mde' ), $i ), 'section'=>'mde_home_sections', 'type'=>'text' ) );
		$wp_customize->add_setting( 'mde_why_'.$i.'_text', array( 'default'=>$why_defaults[$i-1][1], 'sanitize_callback'=>'sanitize_text_field' ) );
		$wp_customize->add_control( 'mde_why_'.$i.'_text', array( 'label'=>sprintf( __( 'Why item %d — text', 'mde' ), $i ), 'section'=>'mde_home_sections', 'type'=>'textarea' ) );
	}

	$wp_customize->add_setting( 'mde_story_image', array( 'sanitize_callback' => 'absint' ) );
	$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, 'mde_story_image', array( 'label' => __( 'Story image', 'mde' ), 'section' => 'mde_home_sections', 'mime_type' => 'image' ) ) );
	for ( $i = 1; $i <= 4; $i++ ) {
		$wp_customize->add_setting( 'mde_trust_' . $i . '_title', array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ) );
		$wp_customize->add_control( 'mde_trust_' . $i . '_title', array( 'label' => sprintf( __( 'Trust item %d — title', 'mde' ), $i ), 'section' => 'mde_home_sections', 'type' => 'text' ) );
		$wp_customize->add_setting( 'mde_trust_' . $i . '_text', array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ) );
		$wp_customize->add_control( 'mde_trust_' . $i . '_text', array( 'label' => sprintf( __( 'Trust item %d — text', 'mde' ), $i ), 'section' => 'mde_home_sections', 'type' => 'text' ) );
	}
	foreach ( array( 'mde_final_title' => array( __( 'Final CTA title', 'mde' ), 'Your Morocco story starts here' ), 'mde_final_text' => array( __( 'Final CTA text', 'mde' ), 'Send your dates, group size and priorities. Build the final itinerary before you confirm.' ), 'mde_final_label' => array( __( 'Final CTA button label', 'mde' ), 'Plan my trip' ) ) as $id => $data ) {
		$wp_customize->add_setting( $id, array( 'default' => $data[1], 'sanitize_callback' => 'sanitize_text_field' ) );
		$wp_customize->add_control( $id, array( 'label' => $data[0], 'section' => 'mde_home_sections', 'type' => 'text' ) );
	}
	$wp_customize->add_setting( 'mde_final_url', array( 'default' => '', 'sanitize_callback' => 'esc_url_raw' ) );
	$wp_customize->add_control( 'mde_final_url', array( 'label' => __( 'Final CTA button URL', 'mde' ), 'section' => 'mde_home_sections', 'type' => 'url' ) );

	$show = array( 'trust' => 'Trust bar', 'tours' => 'Tours', 'why' => 'Why book direct', 'story' => 'Story', 'reviews' => 'Reviews', 'faq' => 'FAQ', 'blog' => 'Travel guides' );
	foreach ( $show as $key => $label ) {
		$id = 'mde_show_' . $key;
		$wp_customize->add_setting( $id, array( 'default' => true, 'sanitize_callback' => 'wp_validate_boolean' ) );
		$wp_customize->add_control( $id, array( 'label' => sprintf( __( 'Show %s section', 'mde' ), $label ), 'section' => 'mde_home_sections', 'type' => 'checkbox' ) );
	}


	// Reference-layout controls: glance, comparison, story stats and FAQ media.
	$wp_customize->add_setting( 'mde_show_glance', array( 'default'=>true, 'sanitize_callback'=>'wp_validate_boolean' ) );
	$wp_customize->add_control( 'mde_show_glance', array( 'label'=>__( 'Show “At a glance” box', 'mde' ), 'section'=>'mde_home_sections', 'type'=>'checkbox' ) );
	$wp_customize->add_setting( 'mde_glance_kicker', array( 'default'=>'At a glance', 'sanitize_callback'=>'sanitize_text_field' ) );
	$wp_customize->add_control( 'mde_glance_kicker', array( 'label'=>__( 'At a glance — kicker', 'mde' ), 'section'=>'mde_home_sections', 'type'=>'text' ) );
	$wp_customize->add_setting( 'mde_glance_text', array( 'default'=>'Use this block for a concise, factual introduction to your company: departures, destinations, typical durations and the service travellers can expect.', 'sanitize_callback'=>'wp_kses_post' ) );
	$wp_customize->add_control( 'mde_glance_text', array( 'label'=>__( 'At a glance — text', 'mde' ), 'section'=>'mde_home_sections', 'type'=>'textarea' ) );

	$wp_customize->add_setting( 'mde_show_comparison', array( 'default'=>true, 'sanitize_callback'=>'wp_validate_boolean' ) );
	$wp_customize->add_control( 'mde_show_comparison', array( 'label'=>__( 'Show desert comparison table', 'mde' ), 'section'=>'mde_home_sections', 'type'=>'checkbox' ) );
	foreach ( array(
		'mde_comparison_kicker'=>array('Comparison kicker','Desert comparison'),
		'mde_comparison_title'=>array('Comparison title','Choose Your Desert: Merzouga, Zagora or Chigaga'),
		'mde_comparison_intro'=>array('Comparison intro','Help travellers compare Morocco’s main desert experiences at a glance.'),
		'mde_compare_col_1'=>array('Comparison column 1','Merzouga'),
		'mde_compare_col_2'=>array('Comparison column 2','Zagora'),
		'mde_compare_col_3'=>array('Comparison column 3','Erg Chigaga'),
		'mde_why_intro'=>array('Why section intro','Show the concrete reasons travellers can trust your company and book directly.'),
		'mde_story_kicker'=>array('Story kicker','Local knowledge · real Morocco'),
		'mde_faq_kicker'=>array('FAQ kicker','Frequently asked questions'),
	) as $id=>$data ) {
		$wp_customize->add_setting( $id, array( 'default'=>$data[1], 'sanitize_callback'=>'sanitize_text_field' ) );
		$wp_customize->add_control( $id, array( 'label'=>$data[0], 'section'=>'mde_home_sections', 'type'=>'text' ) );
	}
	$wp_customize->add_setting( 'mde_comparison_rows', array( 'default'=>"Distance from Marrakech|~560 km (9–10 hrs)|~360 km (6–7 hrs)|~450 km (8–9 hrs)\nMinimum tour length|3 days / 2 nights|2 days / 1 night|3 days / 2 nights\nDune character|High golden dunes|Smaller, rocky desert|Remote large dunes\nCrowd level|Popular, more camps|Moderate|Remote, fewer visitors", 'sanitize_callback'=>'sanitize_textarea_field' ) );
	$wp_customize->add_control( 'mde_comparison_rows', array( 'label'=>__( 'Comparison rows — Feature|Column 1|Column 2|Column 3, one row per line', 'mde' ), 'section'=>'mde_home_sections', 'type'=>'textarea' ) );

	for ( $i=1; $i<=4; $i++ ) {
		$wp_customize->add_setting( 'mde_why_'.$i.'_metric', array( 'default'=>array('LOCAL','REVIEWS','DIRECT','FAST')[$i-1], 'sanitize_callback'=>'sanitize_text_field' ) );
		$wp_customize->add_control( 'mde_why_'.$i.'_metric', array( 'label'=>sprintf(__( 'Why item %d — metric / symbol', 'mde' ),$i), 'section'=>'mde_home_sections', 'type'=>'text' ) );
		$wp_customize->add_setting( 'mde_story_stat_'.$i.'_value', array( 'default'=>'—', 'sanitize_callback'=>'sanitize_text_field' ) );
		$wp_customize->add_control( 'mde_story_stat_'.$i.'_value', array( 'label'=>sprintf(__( 'Story stat %d — value', 'mde' ),$i), 'section'=>'mde_home_sections', 'type'=>'text' ) );
		$wp_customize->add_setting( 'mde_story_stat_'.$i.'_label', array( 'default'=>array('Tour itineraries','Years of experience','Destinations','Starting price')[$i-1], 'sanitize_callback'=>'sanitize_text_field' ) );
		$wp_customize->add_control( 'mde_story_stat_'.$i.'_label', array( 'label'=>sprintf(__( 'Story stat %d — label', 'mde' ),$i), 'section'=>'mde_home_sections', 'type'=>'text' ) );
	}
	$wp_customize->add_setting( 'mde_faq_image', array( 'sanitize_callback'=>'absint' ) );
	$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, 'mde_faq_image', array( 'label'=>__( 'FAQ side image (optional)', 'mde' ), 'section'=>'mde_home_sections', 'mime_type'=>'image' ) ) );


	$wp_customize->add_section( 'mde_labels', array( 'title' => __( 'Global Labels & Tour Page Text', 'mde' ), 'panel' => 'mde_panel' ) );
	$labels = array(
		'mde_label_all_tours' => array('All tours','All tours'),
		'mde_label_share' => array('Share','Share'),
		'mde_label_save' => array('Save','Save'),
		'mde_label_from' => array('From','From'),
		'mde_label_per_person' => array('Per person','per person'),
		'mde_label_overview' => array('Overview tab','Overview'),
		'mde_label_highlights' => array('Highlights','Highlights'),
		'mde_label_itinerary' => array('Itinerary','Itinerary'),
		'mde_label_included' => array('Included','Included'),
		'mde_label_not_included' => array('Not included','Not included'),
		'mde_label_info' => array('Info tab','Info'),
		'mde_label_reviews' => array('Reviews','Reviews'),
		'mde_label_book_tour' => array('Book tour button','Check availability & continue'),
		'mde_label_mobile_book' => array('Mobile sticky booking button','Check availability'),
		'mde_label_date' => array('Date field','Tour date'),
		'mde_label_language' => array('Language field','Preferred language'),
		'mde_label_adults' => array('Adults','Adults'),
		'mde_label_children' => array('Children','Children'),
		'mde_label_infants' => array('Infants','Infants'),
		'mde_label_pickup' => array('Pickup','Hotel pickup'),
		'mde_label_name' => array('Full name','Full name'),
		'mde_label_email' => array('Email','Email'),
		'mde_label_phone' => array('Phone / WhatsApp','Phone / WhatsApp'),
		'mde_label_country' => array('Country','Country'),
		'mde_label_requests' => array('Special requests','Special requests'),
		'mde_label_total' => array('Estimated total','Estimated total'),
		'mde_label_likely_sellout' => array('Likely to sell out','Likely to sell out'),
		'mde_label_new_activity' => array('New activity','New activity'),
		'mde_label_duration' => array('Duration','Duration'),
		'mde_label_group_size' => array('Group size','Group size'),
		'mde_label_transport' => array('Transport','Transport'),
		'mde_label_cancellation' => array('Cancellation','Cancellation'),
		'mde_label_about_activity' => array('About this activity','About this activity'),
		'mde_label_experience' => array('Experience','Experience'),
		'mde_label_day_by_day' => array('Day by day','Day by day'),
		'mde_label_know_before' => array('Know before booking','Know before booking'),
		'mde_label_whats_included' => array("What's included","What's included"),
		'mde_label_practical' => array('Practical details','Practical details'),
		'mde_label_important' => array('Important information','Important information'),
		'mde_label_pickup_meeting' => array('Pickup & meeting point','Pickup & meeting point'),
		'mde_label_languages' => array('Languages','Languages'),
		'mde_label_bring' => array('What to bring / know','What to bring / know'),
		'mde_label_not_suitable' => array('Not suitable for','Not suitable for'),
		'mde_label_questions' => array('Questions','Questions'),
		'mde_label_faq' => array('Frequently asked questions','Frequently asked questions'),
		'mde_label_feedback' => array('Traveller feedback','Traveller feedback'),
		'mde_label_customer_reviews' => array('Customer reviews','Customer reviews'),
		'mde_label_participants' => array('Participants','Participants'),
		'mde_label_your_details' => array('Your details','Your details'),
		'mde_label_pay_online' => array('Pay online','Pay online'),
		'mde_label_request_reservation' => array('Request reservation','Request reservation'),
		'mde_label_coupon' => array('Coupon code','Coupon code'),
		'mde_label_apply' => array('Apply coupon','Apply'),
		'mde_label_ask_whatsapp' => array('WhatsApp question','Ask a question on WhatsApp'),
		'mde_label_related_kicker' => array('Related tours kicker','More Morocco experiences'),
		'mde_label_related_title' => array('Related tours title','You may also like'),
	);
	foreach ( $labels as $id => $data ) {
		$wp_customize->add_setting( $id, array( 'default'=>$data[1], 'sanitize_callback'=>'sanitize_text_field' ) );
		$wp_customize->add_control( $id, array( 'label'=>$data[0], 'section'=>'mde_labels', 'type'=>'text' ) );
	}

	$wp_customize->add_section( 'mde_contact', array( 'title' => __( 'Contact & Booking', 'mde' ), 'panel' => 'mde_panel' ) );
	$contact = array(
		'mde_phone'       => array( 'Phone', '+212 600 000 000', 'text' ),
		'mde_whatsapp'    => array( 'WhatsApp digits', '212600000000', 'text' ),
		'mde_email'       => array( 'Email', 'contact@example.com', 'email' ),
		'mde_address'     => array( 'Address', 'Marrakech, Morocco', 'text' ),
		'mde_book_url'    => array( 'Book button URL', '', 'url' ),
		'mde_book_label'  => array( 'Book button label', 'Book Now', 'text' ),
		'mde_license'     => array( 'Licence / registration text', '', 'text' ),
	);
	foreach ( $contact as $id => $data ) {
		$cb = 'url' === $data[2] ? 'esc_url_raw' : ( 'email' === $data[2] ? 'sanitize_email' : 'sanitize_text_field' );
		$wp_customize->add_setting( $id, array( 'default' => $data[1], 'sanitize_callback' => $cb ) );
		$wp_customize->add_control( $id, array( 'label' => $data[0], 'section' => 'mde_contact', 'type' => $data[2] ) );
	}

	$wp_customize->add_section( 'mde_footer', array( 'title' => __( 'Footer & Social', 'mde' ), 'panel' => 'mde_panel' ) );
	$wp_customize->add_setting( 'mde_footer_about', array( 'default' => 'Morocco tours, desert journeys and tailor-made travel.', 'sanitize_callback' => 'wp_kses_post' ) );
	$wp_customize->add_control( 'mde_footer_about', array( 'label' => 'Footer description', 'section' => 'mde_footer', 'type' => 'textarea' ) );
	foreach ( array( 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'tripadvisor' => 'TripAdvisor' ) as $id => $label ) {
		$wp_customize->add_setting( 'mde_' . $id, array( 'default' => '', 'sanitize_callback' => 'esc_url_raw' ) );
		$wp_customize->add_control( 'mde_' . $id, array( 'label' => $label, 'section' => 'mde_footer', 'type' => 'url' ) );
	}

	foreach ( array(
		'mde_footer_tours_title'=>array('Footer tours heading','Desert Tours'),
		'mde_footer_trips_title'=>array('Footer day trips heading','Day Trips'),
		'mde_footer_info_title'=>array('Footer info heading','Help & Info'),
		'mde_footer_rights'=>array('Footer rights text','All rights reserved.'),
		'mde_whatsapp_label'=>array('Floating WhatsApp title','WhatsApp'),
		'mde_whatsapp_subtitle'=>array('Floating WhatsApp subtitle','Chat with us now!'),
	) as $id=>$data ) {
		$wp_customize->add_setting($id,array('default'=>$data[1],'sanitize_callback'=>'sanitize_text_field'));
		$wp_customize->add_control($id,array('label'=>$data[0],'section'=>'mde_footer','type'=>'text'));
	}

	$wp_customize->add_setting( 'mde_mobile_bar', array( 'default' => true, 'sanitize_callback' => 'wp_validate_boolean' ) );
	$wp_customize->add_control( 'mde_mobile_bar', array( 'label' => __( 'Sticky mobile CTA bar', 'mde' ), 'section' => 'mde_footer', 'type' => 'checkbox' ) );
}
add_action( 'customize_register', 'tpm9_customize_register' );
