<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

function tpm9_customize_register( $wp_customize ) {
	$wp_customize->add_panel( 'mde_panel', array( 'title' => __( 'Trips Point — Design & Content', 'trips-point-morocco-native' ), 'priority' => 20 ) );

	$wp_customize->add_section( 'mde_brand', array( 'title' => __( 'Brand & Design', 'trips-point-morocco-native' ), 'panel' => 'mde_panel' ) );
	// Defaults come from tpm9_color_settings() so the CSS and the Customizer never disagree.
	$labels = array(
		'mde_color_primary' => array( __( 'Accent (buttons, links, prices)', 'trips-point-morocco-native' ), __( 'Button text switches between dark and white automatically for contrast.', 'trips-point-morocco-native' ) ),
		'mde_color_dark'    => array( __( 'Dark sections (trust bar, “why us”, table headers)', 'trips-point-morocco-native' ), '' ),
		'mde_color_sand'    => array( __( 'Sand (alternate section background)', 'trips-point-morocco-native' ), '' ),
		'mde_color_gold'    => array( __( 'Gold (stars, small labels, accents)', 'trips-point-morocco-native' ), __( 'Small gold text is darkened automatically when needed so it stays readable.', 'trips-point-morocco-native' ) ),
		'mde_color_cream'   => array( __( 'Page background', 'trips-point-morocco-native' ), '' ),
		'mde_color_heading' => array( __( 'Headings', 'trips-point-morocco-native' ), '' ),
		'mde_color_ink'     => array( __( 'Body text', 'trips-point-morocco-native' ), '' ),
		'mde_color_muted'   => array( __( 'Secondary text', 'trips-point-morocco-native' ), '' ),
	);
	foreach ( tpm9_color_settings() as $id => $setting ) {
		$wp_customize->add_setting( $id, array( 'default' => $setting[1], 'sanitize_callback' => 'sanitize_hex_color' ) );
		$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, $id, array( 'label' => $labels[ $id ][0], 'description' => $labels[ $id ][1], 'section' => 'mde_brand' ) ) );
	}
	$wp_customize->add_setting( 'mde_radius', array( 'default' => 12, 'sanitize_callback' => 'absint' ) );
	$wp_customize->add_control( 'mde_radius', array( 'label' => __( 'Corner radius for cards and buttons (px)', 'trips-point-morocco-native' ), 'section' => 'mde_brand', 'type' => 'number', 'input_attrs' => array( 'min' => 0, 'max' => 28 ) ) );

	$wp_customize->add_section( 'mde_typography', array( 'title' => __( 'Typography', 'trips-point-morocco-native' ), 'panel' => 'mde_panel' ) );
	$fonts = wp_list_pluck( tpm9_font_choices(), 0 );
	foreach ( array(
		'mde_body_font'    => array( __( 'Body font', 'trips-point-morocco-native' ), 'dm-sans' ),
		'mde_heading_font' => array( __( 'Heading font', 'trips-point-morocco-native' ), 'cormorant' ),
	) as $id => $data ) {
		$wp_customize->add_setting( $id, array( 'default' => $data[1], 'sanitize_callback' => 'tpm9_sanitize_font' ) );
		$wp_customize->add_control( $id, array( 'label' => $data[0], 'section' => 'mde_typography', 'type' => 'select', 'choices' => $fonts ) );
	}
	foreach ( array(
		'mde_body_scale'    => __( 'Body text size (%)', 'trips-point-morocco-native' ),
		'mde_heading_scale' => __( 'Page and section heading size (%)', 'trips-point-morocco-native' ),
		'mde_hero_scale'    => __( 'Homepage hero heading size (%)', 'trips-point-morocco-native' ),
	) as $id => $label ) {
		$wp_customize->add_setting( $id, array( 'default' => 100, 'sanitize_callback' => 'tpm9_sanitize_font_scale' ) );
		$wp_customize->add_control( $id, array( 'label' => $label, 'section' => 'mde_typography', 'type' => 'number', 'input_attrs' => array( 'min' => 80, 'max' => 140, 'step' => 1 ) ) );
	}

	$wp_customize->add_section( 'mde_hero', array( 'title' => __( 'Homepage Hero', 'trips-point-morocco-native' ), 'panel' => 'mde_panel' ) );
	$text_fields = array(
		'mde_hero_eyebrow'  => array( __( 'Eyebrow', 'trips-point-morocco-native' ), 'Marrakech desert tours | Guided Sahara journeys' ),
		'mde_hero_title'    => array( __( 'Main title', 'trips-point-morocco-native' ), 'The Sahara Is Calling.' ),
		'mde_hero_accent'   => array( __( 'Accent title', 'trips-point-morocco-native' ), 'Will You Answer?' ),
		'mde_hero_subtitle' => array( __( 'Subtitle', 'trips-point-morocco-native' ), 'Ride a camel across the dunes at sunset and spend a night under the Sahara stars. Plan your journey with our local Morocco team.' ),
		'mde_hero_cta'      => array( __( 'Primary button label', 'trips-point-morocco-native' ), 'Begin Your Journey' ),
		'mde_hero_cta2'     => array( __( 'Secondary button label', 'trips-point-morocco-native' ), 'Craft Your Story' ),
		'mde_scroll_label'   => array( __( 'Scroll down label', 'trips-point-morocco-native' ), 'Scroll' ),
	);
	foreach ( $text_fields as $id => $data ) {
		$wp_customize->add_setting( $id, array( 'default' => $data[1], 'sanitize_callback' => 'sanitize_text_field' ) );
		$wp_customize->add_control( $id, array( 'label' => $data[0], 'section' => 'mde_hero', 'type' => 'text' ) );
	}
	// Legacy single image is kept as a fallback for upgrades.
	$wp_customize->add_setting( 'mde_hero_image', array( 'sanitize_callback' => 'absint' ) );
	$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, 'mde_hero_image', array( 'label' => __( 'Legacy hero image (fallback)', 'trips-point-morocco-native' ), 'section' => 'mde_hero', 'mime_type' => 'image' ) ) );
	for ( $slide_i = 1; $slide_i <= 4; $slide_i++ ) {
		$id = 'mde_hero_slide_' . $slide_i . '_image';
		$wp_customize->add_setting( $id, array( 'sanitize_callback' => 'absint' ) );
		$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, $id, array( 'label' => sprintf( __( 'Hero slider photo %d', 'trips-point-morocco-native' ), $slide_i ), 'section' => 'mde_hero', 'mime_type' => 'image' ) ) );
	}
	$wp_customize->add_setting( 'mde_show_site_title', array( 'default'=>true, 'sanitize_callback'=>'wp_validate_boolean', 'transport'=>'refresh' ) );
	$wp_customize->add_control( 'mde_show_site_title', array( 'label'=>__( 'Show the site title next to the logo', 'trips-point-morocco-native' ), 'description'=>__( 'Applies to the header, mobile menu and footer.', 'trips-point-morocco-native' ), 'section'=>'title_tagline', 'type'=>'checkbox', 'priority'=>9 ) );
	$wp_customize->add_setting( 'mde_hero_finder', array( 'default'=>false, 'sanitize_callback'=>'wp_validate_boolean' ) );
	$wp_customize->add_control( 'mde_hero_finder', array( 'label'=>__( 'Show the tour finder instead of the two hero buttons', 'trips-point-morocco-native' ), 'section'=>'mde_hero', 'type'=>'checkbox' ) );
	$wp_customize->add_setting( 'mde_hero_autoplay', array( 'default'=>true, 'sanitize_callback'=>'wp_validate_boolean' ) );
	$wp_customize->add_control( 'mde_hero_autoplay', array( 'label'=>__( 'Autoplay hero slider', 'trips-point-morocco-native' ), 'section'=>'mde_hero', 'type'=>'checkbox' ) );
	$wp_customize->add_setting( 'mde_hero_interval', array( 'default'=>6500, 'sanitize_callback'=>'absint' ) );
	$wp_customize->add_control( 'mde_hero_interval', array( 'label'=>__( 'Slider interval (milliseconds)', 'trips-point-morocco-native' ), 'section'=>'mde_hero', 'type'=>'number', 'input_attrs'=>array('min'=>3500,'max'=>12000,'step'=>500) ) );
	foreach ( array( 'mde_hero_cta_url' => array( __( 'Primary button URL', 'trips-point-morocco-native' ), '' ), 'mde_hero_cta2_url' => array( __( 'Secondary button URL', 'trips-point-morocco-native' ), '' ) ) as $id => $data ) {
		$wp_customize->add_setting( $id, array( 'default' => $data[1], 'sanitize_callback' => 'esc_url_raw' ) );
		$wp_customize->add_control( $id, array( 'label' => $data[0], 'section' => 'mde_hero', 'type' => 'url' ) );
	}

	$wp_customize->add_section( 'mde_home_sections', array( 'title' => __( 'Homepage Sections', 'trips-point-morocco-native' ), 'panel' => 'mde_panel' ) );
	$wp_customize->add_section( 'mde_home_layout', array( 'title' => __( 'Homepage Layout', 'trips-point-morocco-native' ), 'panel' => 'mde_panel' ) );
	$wp_customize->add_setting( 'mde_home_section_order', array(
		'default' => tpm9_sanitize_home_section_order( '' ),
		'sanitize_callback' => 'tpm9_sanitize_home_section_order',
	) );
	$wp_customize->add_control( 'mde_home_section_order', array(
		'label' => __( 'Section order below the hero', 'trips-point-morocco-native' ),
		'description' => __( 'Move the section names into the order you want, separated by commas. Use the visibility checkboxes to hide sections.', 'trips-point-morocco-native' ),
		'section' => 'mde_home_layout',
		'type' => 'textarea',
	) );
	$wp_customize->add_setting( 'mde_home_content_page', array( 'default' => 0, 'sanitize_callback' => 'absint' ) );
	$wp_customize->add_control( 'mde_home_content_page', array(
		'label' => __( 'Page for the custom content section', 'trips-point-morocco-native' ),
		'description' => __( 'Choose another published page for this section, or leave this blank to use the assigned Home page.', 'trips-point-morocco-native' ),
		'section' => 'mde_home_layout',
		'type' => 'dropdown-pages',
	) );
	$wp_customize->add_setting( 'mde_show_gallery', array( 'default' => true, 'sanitize_callback' => 'wp_validate_boolean' ) );
	$wp_customize->add_control( 'mde_show_gallery', array(
		'label'       => __( 'Show the homepage photo gallery', 'trips-point-morocco-native' ),
		'description' => __( 'Choose its photos in Trips Point → Website.', 'trips-point-morocco-native' ),
		'section'     => 'mde_home_layout',
		'type'        => 'checkbox',
	) );
	foreach ( array(
		'mde_home_tour_count' => array( __( 'Tours per category on the homepage', 'trips-point-morocco-native' ), 3 ),
		'mde_home_review_count' => array( __( 'Homepage reviews', 'trips-point-morocco-native' ), 3 ),
		'mde_home_faq_count' => array( __( 'Homepage FAQs', 'trips-point-morocco-native' ), 7 ),
		'mde_home_post_count' => array( __( 'Homepage travel guides', 'trips-point-morocco-native' ), 3 ),
	) as $id => $data ) {
		$wp_customize->add_setting( $id, array( 'default' => $data[1], 'sanitize_callback' => 'absint' ) );
		$wp_customize->add_control( $id, array( 'label' => $data[0], 'section' => 'mde_home_layout', 'type' => 'number', 'input_attrs' => array( 'min' => 1, 'max' => 12 ) ) );
	}
	$home_text = array(
		'mde_tours_kicker' => array( __( 'Tours kicker', 'trips-point-morocco-native' ), 'Our Tours' ),
		'mde_tours_title'  => array( __( 'Tours title', 'trips-point-morocco-native' ), 'Sahara Journeys & Morocco Day Trips' ),
		'mde_tours_intro'  => array( __( 'Tours intro', 'trips-point-morocco-native' ), 'A focused collection of desert routes, day trips and private Morocco experiences — with clear pricing and booking details.' ),
		'mde_story_title'  => array( __( 'Story title', 'trips-point-morocco-native' ), 'Routes with a sense of place.' ),
		'mde_story_text'   => array( __( 'Story text', 'trips-point-morocco-native' ), 'Use this section to explain your local expertise, service standards, vehicles, guides and what makes your company different.' ),
		'mde_faq_title'    => array( __( 'FAQ title', 'trips-point-morocco-native' ), 'Plan your Morocco trip with confidence' ),
		'mde_blog_title'   => array( __( 'Travel guide title', 'trips-point-morocco-native' ), 'Morocco notes for smarter travel' ),
	);
	foreach ( $home_text as $id => $data ) {
		$wp_customize->add_setting( $id, array( 'default' => $data[1], 'sanitize_callback' => 'sanitize_text_field' ) );
		$wp_customize->add_control( $id, array( 'label' => $data[0], 'section' => 'mde_home_sections', 'type' => ( false !== strpos( $id, 'text' ) || false !== strpos( $id, 'intro' ) ) ? 'textarea' : 'text' ) );
	}

	$extra_home = array(
		'mde_why_kicker'    => array( __( 'Why section kicker', 'trips-point-morocco-native' ), 'Why book direct', 'text' ),
		'mde_why_title'     => array( __( 'Why section title', 'trips-point-morocco-native' ), 'Book Morocco direct, travel with confidence', 'text' ),
		'mde_reviews_kicker'=> array( __( 'Reviews kicker', 'trips-point-morocco-native' ), 'Traveller reviews', 'text' ),
		'mde_reviews_title' => array( __( 'Reviews title', 'trips-point-morocco-native' ), 'What our guests say', 'text' ),
		'mde_reviews_intro' => array( __( 'Reviews intro', 'trips-point-morocco-native' ), 'Only approved tour reviews stored on your WordPress site are displayed here.', 'textarea' ),
		'mde_faq_intro'     => array( __( 'FAQ intro', 'trips-point-morocco-native' ), 'Keep these answers practical and specific to your real booking process.', 'textarea' ),
		'mde_blog_kicker'   => array( __( 'Travel guide kicker', 'trips-point-morocco-native' ), 'Travel guide', 'text' ),
		'mde_blog_intro'    => array( __( 'Travel guide intro', 'trips-point-morocco-native' ), 'Useful destination notes and planning articles can support both travellers and organic search.', 'textarea' ),
		'mde_blog_page_kicker' => array( __( 'Blog page kicker', 'trips-point-morocco-native' ), 'Travel guide', 'text' ),
		'mde_blog_page_title' => array( __( 'Blog page title', 'trips-point-morocco-native' ), 'Plan your Morocco trip', 'text' ),
		'mde_blog_page_intro' => array( __( 'Blog page introduction', 'trips-point-morocco-native' ), 'Destination guides, desert planning and practical advice from our team.', 'textarea' ),
		'mde_blog_all_label' => array( __( 'Travel guide “all guides” link label', 'trips-point-morocco-native' ), 'All travel guides', 'text' ),
		'mde_faq_more_text' => array( __( 'FAQ — text below the questions', 'trips-point-morocco-native' ), 'Something else on your mind?', 'text' ),
		'mde_faq_more_link' => array( __( 'FAQ — WhatsApp link label', 'trips-point-morocco-native' ), 'Ask us on WhatsApp', 'text' ),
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
		$wp_customize->add_control( 'mde_why_'.$i.'_title', array( 'label'=>sprintf( __( 'Why item %d — title', 'trips-point-morocco-native' ), $i ), 'section'=>'mde_home_sections', 'type'=>'text' ) );
		$wp_customize->add_setting( 'mde_why_'.$i.'_text', array( 'default'=>$why_defaults[$i-1][1], 'sanitize_callback'=>'sanitize_text_field' ) );
		$wp_customize->add_control( 'mde_why_'.$i.'_text', array( 'label'=>sprintf( __( 'Why item %d — text', 'trips-point-morocco-native' ), $i ), 'section'=>'mde_home_sections', 'type'=>'textarea' ) );
	}

	$wp_customize->add_setting( 'mde_story_image', array( 'sanitize_callback' => 'absint' ) );
	$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, 'mde_story_image', array( 'label' => __( 'Story image', 'trips-point-morocco-native' ), 'section' => 'mde_home_sections', 'mime_type' => 'image' ) ) );
	for ( $i = 1; $i <= 4; $i++ ) {
		$wp_customize->add_setting( 'mde_trust_' . $i . '_title', array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ) );
		$wp_customize->add_control( 'mde_trust_' . $i . '_title', array( 'label' => sprintf( __( 'Trust item %d — title', 'trips-point-morocco-native' ), $i ), 'section' => 'mde_home_sections', 'type' => 'text' ) );
		$wp_customize->add_setting( 'mde_trust_' . $i . '_text', array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ) );
		$wp_customize->add_control( 'mde_trust_' . $i . '_text', array( 'label' => sprintf( __( 'Trust item %d — text', 'trips-point-morocco-native' ), $i ), 'section' => 'mde_home_sections', 'type' => 'text' ) );
	}
	foreach ( array(
		'mde_final_title' => array( __( 'Final CTA title', 'trips-point-morocco-native' ), 'Your Morocco Story Starts Here' ),
		'mde_final_text' => array( __( 'Final CTA text', 'trips-point-morocco-native' ), 'Send your dates, group size and priorities. Build the itinerary before you confirm.' ),
		'mde_final_label' => array( __( 'Final CTA primary button label', 'trips-point-morocco-native' ), 'Browse all tours' ),
		'mde_final_secondary_label' => array( __( 'Final CTA secondary button label', 'trips-point-morocco-native' ), 'Talk to a local expert' ),
		'mde_trust_heading' => array( __( 'Trust bar heading (screen-reader text)', 'trips-point-morocco-native' ), 'Why travel with us' ),
		'mde_tours_request_label' => array( __( 'Tours — custom itinerary link label', 'trips-point-morocco-native' ), 'Ask for a custom itinerary' ),
		'mde_tours_discover_label' => array( __( 'Tours — discover button label (blank uses the category name)', 'trips-point-morocco-native' ), '' ),
		'mde_story_link_label' => array( __( 'Story — link label', 'trips-point-morocco-native' ), 'Read our story' ),
		'mde_comparison_feature_label' => array( __( 'Comparison table — feature column heading', 'trips-point-morocco-native' ), 'Compare' ),
	) as $id => $data ) {
		$wp_customize->add_setting( $id, array( 'default' => $data[1], 'sanitize_callback' => 'sanitize_text_field' ) );
		$wp_customize->add_control( $id, array( 'label' => $data[0], 'section' => 'mde_home_sections', 'type' => 'text' ) );
	}
	foreach ( array(
		'mde_final_url' => array( __( 'Final CTA primary button URL (blank = tours archive)', 'trips-point-morocco-native' ), '' ),
		'mde_final_secondary_url' => array( __( 'Final CTA secondary button URL (blank = WhatsApp/contact)', 'trips-point-morocco-native' ), '' ),
		'mde_tours_request_url' => array( __( 'Tours — custom itinerary link URL (blank = WhatsApp/contact)', 'trips-point-morocco-native' ), '' ),
		'mde_story_link_url' => array( __( 'Story — link URL (blank = About page)', 'trips-point-morocco-native' ), '' ),
	) as $id => $data ) {
		$wp_customize->add_setting( $id, array( 'default' => $data[1], 'sanitize_callback' => 'esc_url_raw' ) );
		$wp_customize->add_control( $id, array( 'label' => $data[0], 'section' => 'mde_home_sections', 'type' => 'url' ) );
	}
	foreach ( array(
		'mde_tours_empty_title' => array( __( 'Tours — empty-state title', 'trips-point-morocco-native' ), 'Tours are ready to be added.' ),
		'mde_tours_empty_text' => array( __( 'Tours — empty-state text', 'trips-point-morocco-native' ), 'Add or publish tours from Tours → Add New. The theme will populate this grid automatically.' ),
		'mde_tours_empty_button' => array( __( 'Tours — empty-state button label', 'trips-point-morocco-native' ), 'Add a tour' ),
		'mde_reviews_empty_title' => array( __( 'Reviews — empty-state title', 'trips-point-morocco-native' ), 'Review section preview' ),
		'mde_reviews_empty_text' => array( __( 'Reviews — empty-state text', 'trips-point-morocco-native' ), 'Approved tour reviews will appear here automatically. No testimonials are fabricated by the theme.' ),
		'mde_faq_empty_title' => array( __( 'FAQ — empty-state title', 'trips-point-morocco-native' ), 'Add FAQ items' ),
		'mde_faq_empty_text' => array( __( 'FAQ — empty-state text', 'trips-point-morocco-native' ), 'Add FAQ entries under FAQs. Published answers will appear here.' ),
	) as $id => $data ) {
		$wp_customize->add_setting( $id, array( 'default' => $data[1], 'sanitize_callback' => 'sanitize_text_field' ) );
		$wp_customize->add_control( $id, array( 'label' => $data[0], 'section' => 'mde_home_sections', 'type' => 'text' ) );
	}

	$show = array( 'hero' => 'Hero', 'trust' => 'Trust bar', 'tours' => 'Tours', 'why' => 'Why book direct', 'story' => 'Story', 'reviews' => 'Reviews', 'faq' => 'FAQ', 'blog' => 'Travel guides', 'final' => 'Final call to action' );
	foreach ( $show as $key => $label ) {
		$id = 'mde_show_' . $key;
		$wp_customize->add_setting( $id, array( 'default' => true, 'sanitize_callback' => 'wp_validate_boolean' ) );
		$wp_customize->add_control( $id, array( 'label' => sprintf( __( 'Show %s section', 'trips-point-morocco-native' ), $label ), 'section' => 'mde_home_layout', 'type' => 'checkbox' ) );
	}


	// Reference-layout controls: glance, comparison, story stats and FAQ media.
	$wp_customize->add_setting( 'mde_show_glance', array( 'default'=>true, 'sanitize_callback'=>'wp_validate_boolean' ) );
	$wp_customize->add_control( 'mde_show_glance', array( 'label'=>__( 'Show “At a glance” box', 'trips-point-morocco-native' ), 'section'=>'mde_home_layout', 'type'=>'checkbox' ) );
	$wp_customize->add_setting( 'mde_glance_kicker', array( 'default'=>'At a glance', 'sanitize_callback'=>'sanitize_text_field' ) );
	$wp_customize->add_control( 'mde_glance_kicker', array( 'label'=>__( 'At a glance — kicker', 'trips-point-morocco-native' ), 'section'=>'mde_home_sections', 'type'=>'text' ) );
	$wp_customize->add_setting( 'mde_glance_text', array( 'default'=>'Use this block for a concise, factual introduction to your company: departures, destinations, typical durations and the service travellers can expect.', 'sanitize_callback'=>'wp_kses_post' ) );
	$wp_customize->add_control( 'mde_glance_text', array( 'label'=>__( 'At a glance — text', 'trips-point-morocco-native' ), 'section'=>'mde_home_sections', 'type'=>'textarea' ) );

	$wp_customize->add_setting( 'mde_show_comparison', array( 'default'=>true, 'sanitize_callback'=>'wp_validate_boolean' ) );
	$wp_customize->add_control( 'mde_show_comparison', array( 'label'=>__( 'Show desert comparison table', 'trips-point-morocco-native' ), 'section'=>'mde_home_layout', 'type'=>'checkbox' ) );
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
	$wp_customize->add_control( 'mde_comparison_rows', array( 'label'=>__( 'Comparison rows — Feature|Column 1|Column 2|Column 3, one row per line', 'trips-point-morocco-native' ), 'section'=>'mde_home_sections', 'type'=>'textarea' ) );

	for ( $i=1; $i<=4; $i++ ) {
		$wp_customize->add_setting( 'mde_why_'.$i.'_metric', array( 'default'=>'', 'sanitize_callback'=>'sanitize_text_field' ) );
		$wp_customize->add_control( 'mde_why_'.$i.'_metric', array( 'label'=>sprintf(__( 'Why item %d — highlight figure (optional, e.g. "4.9/5")', 'trips-point-morocco-native' ),$i), 'section'=>'mde_home_sections', 'type'=>'text' ) );
		$wp_customize->add_setting( 'mde_story_stat_'.$i.'_value', array( 'default'=>'', 'sanitize_callback'=>'sanitize_text_field' ) );
		$wp_customize->add_control( 'mde_story_stat_'.$i.'_value', array( 'label'=>sprintf(__( 'Story stat %d — value (leave empty to hide)', 'trips-point-morocco-native' ),$i), 'section'=>'mde_home_sections', 'type'=>'text' ) );
		$wp_customize->add_setting( 'mde_story_stat_'.$i.'_label', array( 'default'=>array('Tour itineraries','Years of experience','Destinations','Starting price')[$i-1], 'sanitize_callback'=>'sanitize_text_field' ) );
		$wp_customize->add_control( 'mde_story_stat_'.$i.'_label', array( 'label'=>sprintf(__( 'Story stat %d — label', 'trips-point-morocco-native' ),$i), 'section'=>'mde_home_sections', 'type'=>'text' ) );
	}
	$wp_customize->add_setting( 'mde_faq_image', array( 'sanitize_callback'=>'absint' ) );
	$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, 'mde_faq_image', array( 'label'=>__( 'FAQ side image (optional)', 'trips-point-morocco-native' ), 'section'=>'mde_home_sections', 'mime_type'=>'image' ) ) );


	$wp_customize->add_section( 'mde_labels', array( 'title' => __( 'Global Labels & Tour Page Text', 'trips-point-morocco-native' ), 'panel' => 'mde_panel' ) );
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
		'mde_label_info' => array('Info tab','Good to know'),
		'mde_label_reviews' => array('Reviews','Reviews'),
		'mde_label_mobile_book' => array('Mobile sticky booking button','Check availability'),
		'mde_label_date' => array('Date field','Tour date'),
		'mde_label_language' => array('Language field','Guide language'),
		'mde_label_pickup' => array('Pickup','Hotel pickup'),
		'mde_label_name' => array('Full name','Full name'),
		'mde_label_email' => array('Email','Email'),
		'mde_label_phone' => array('Phone / WhatsApp','Phone or WhatsApp'),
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
		'mde_label_day' => array('Itinerary day fallback (format)','Day %d'),
		'mde_label_discover_all' => array('Tours - discover all (format)','Discover all %s'),
		'mde_label_discover_all_tours' => array('Tours - discover all fallback','See all tours'),
		'mde_label_know_before' => array('Know before booking','Know before booking'),
		'mde_label_whats_included' => array("What's included",'What’s included'),
		'mde_label_practical' => array('Practical details','Practical details'),
		'mde_label_important' => array('Important information','Good to know'),
		'mde_label_pickup_meeting' => array('Pickup & meeting point','Pickup and meeting point'),
		'mde_label_languages' => array('Languages','Languages'),
		'mde_label_bring' => array('What to bring / know','What to bring and know'),
		'mde_label_not_suitable' => array('Not suitable for','Not suitable for'),
		'mde_label_questions' => array('Questions','Questions'),
		'mde_label_faq' => array('Frequently asked questions','Frequently asked questions'),
		'mde_label_feedback' => array('Traveller feedback','Traveller feedback'),
		'mde_label_customer_reviews' => array('Customer reviews','Traveller reviews'),
		'mde_label_apply' => array('Apply coupon','Apply'),
		'mde_label_ask_whatsapp' => array('WhatsApp question','Ask a question on WhatsApp'),
		'mde_label_related_kicker' => array('Related tours kicker','More Morocco experiences'),
		'mde_label_related_title' => array('Related tours title','You may also like'),
		'mde_label_instant' => array('Instant confirmation chip','Instant confirmation'),
		'mde_label_morocco_tour' => array('Tour type fallback','Morocco Tour'),
		'mde_label_tours_breadcrumb' => array('Tours breadcrumb','Tours'),
		'mde_label_expand_all' => array('Expand-all toggle','Expand all'),
		'mde_label_collapse_all' => array('Collapse-all toggle','Collapse all'),
		'mde_label_see_more' => array('See more photos button','See More'),
		'mde_label_have_question' => array('Micro-FAQ kicker','Have another question?'),
		'mde_label_travellers_ask' => array('Micro-FAQ title','Travellers ask us this'),
		'mde_label_see_all_questions' => array('See all questions link','See all questions'),
		'mde_label_ask_anything' => array('Ask us anything link','Ask us on WhatsApp'),
		'mde_label_reviews_lower' => array('Reviews count suffix','reviews'),
		'mde_label_popular' => array('Popular badge','Popular'),
		'mde_label_book_whatsapp' => array('Book on WhatsApp button','Book on WhatsApp'),
		'mde_label_review_before_payment' => array('Booking helper text','No payment yet. You review the booking before paying.'),
		'mde_label_js_required' => array('No-JavaScript message','Live availability needs JavaScript.'),
		'mde_label_contact_whatsapp' => array('Contact us on WhatsApp link','Contact us on WhatsApp'),
		'mde_label_contact_team' => array('Contact link when WhatsApp is not configured','Contact us'),
		'mde_label_view_tour' => array('View tour fallback label','View tour'),
		'mde_label_no_tours' => array('No tours title','No tours match these filters'),
		'mde_label_no_tours_hint' => array('No tours hint','Remove a filter to see more tours.'),
		'mde_label_all_destinations' => array('All destinations option','All destinations'),
		'mde_label_all_tour_types' => array('All tour types option','All tour types'),
		'mde_label_filter_all' => array('Tours page: "All" tab','All'),
		'mde_label_filter_destination' => array('Destination filter label','Destination'),
		'mde_label_filter_type' => array('Tour type filter label','Tour type'),
		'mde_label_sort_by' => array('Sort label','Sort by'),
		'mde_label_sort_recommended' => array('Sort option — recommended','Recommended'),
		'mde_label_sort_top_rated' => array('Sort option — top rated','Top rated'),
		'mde_label_sort_price_asc' => array('Sort option — price low to high','Price: low to high'),
		'mde_label_sort_price_desc' => array('Sort option — price high to low','Price: high to low'),
		'mde_label_sort_newest' => array('Sort option — newest','Newest'),
		'mde_label_show_tours' => array('Show tours button','Show tours'),
		'mde_label_clear_filters' => array('Clear filters link','Clear filters'),
		'mde_label_home' => array('Breadcrumb home','Home'),
		'mde_label_sort_reviews' => array('Sort reviews label','Sort reviews'),
		'mde_label_review_recent' => array('Reviews sort — most recent','Most recent'),
		'mde_label_review_highest' => array('Reviews sort — highest rated','Highest rated'),
		'mde_label_review_lowest' => array('Reviews sort — lowest rated','Lowest rated'),
		'mde_label_review_oldest' => array('Reviews sort — oldest first','Oldest first'),
		'mde_label_apply_reviews' => array('Reviews sort — apply button','Apply'),
		'mde_label_no_reviews' => array('No reviews message','No customer reviews yet.'),
		'mde_label_review_singular' => array('Review count - singular (format)','%d review'),
		'mde_label_review_plural' => array('Review count - plural (format)','%d reviews'),
		'mde_label_star' => array('Review bar - star label (format)','%d star'),
		'mde_label_reviews_breakdown' => array('Review bar - accessible label (format)','%1$d of %2$d reviews'),
		'mde_label_verified' => array('Verified booking tag','Verified booking'),
		'mde_label_helpful' => array('Helpful vote button','Helpful'),
		'mde_label_open_map' => array('Meeting map link','Open in OpenStreetMap'),
		'mde_label_view_map' => array('Meeting map fallback link','View meeting point on the map'),
		'mde_msg_link_copied' => array('Booking status — link copied','Link copied'),
		'mde_label_price_on_request' => array('Price on request (tours without a price)','Price on request'),
		'mde_label_faq_short' => array('Tour page FAQ tab','FAQ'),
		'mde_label_finder_destination' => array('Hero tour finder — destination field','Where to?'),
		'mde_label_finder_type' => array('Hero tour finder — trip type field','Kind of trip'),
		'mde_label_find_tours' => array('Hero tour finder — button','Find tours'),
		'mde_label_search_placeholder' => array('Search box placeholder','Search tours and guides'),
		'mde_label_search_button' => array('Search button','Search'),
		'mde_label_review_pending' => array('Review awaiting moderation notice','Your review is awaiting moderation.'),
		'mde_label_comment_title' => array('Comment form title (blog posts)','Leave a comment'),
		'mde_label_comment_submit' => array('Comment form button','Post comment'),
		'mde_label_comment_note' => array('Comment form note','Your email is never published.'),
		'mde_label_comment_field' => array('Comment form — comment field','Comment'),
		'mde_label_comment_name' => array('Comment form — name field','Name'),
		'mde_label_comment_email' => array('Comment form — email field','Email'),
		'mde_label_comment_cookies' => array('Comment form — remember me','Remember my name and email on this browser'),
	);
	foreach ( $labels as $id => $data ) {
		$wp_customize->add_setting( $id, array( 'default'=>$data[1], 'sanitize_callback'=>'sanitize_text_field' ) );
		$wp_customize->add_control( $id, array( 'label'=>$data[0], 'section'=>'mde_labels', 'type'=>'text' ) );
	}

	$wp_customize->add_section( 'mde_navigation', array( 'title' => __( 'Header & Fallback Menu', 'trips-point-morocco-native' ), 'panel' => 'mde_panel' ) );
	foreach ( array(
		'mde_show_header_booking' => __( 'Show booking buttons in the header and mobile menu', 'trips-point-morocco-native' ),
		'mde_show_header_language' => __( 'Show the desktop language selector', 'trips-point-morocco-native' ),
		'mde_show_drawer_language' => __( 'Show language buttons in the mobile menu', 'trips-point-morocco-native' ),
	) as $id => $label ) {
		$wp_customize->add_setting( $id, array( 'default' => true, 'sanitize_callback' => 'wp_validate_boolean' ) );
		$wp_customize->add_control( $id, array( 'label' => $label, 'section' => 'mde_navigation', 'type' => 'checkbox' ) );
	}
	$wp_customize->add_setting( 'mde_menu_fallback', array( 'default' => function_exists( 'tpm9_menu_fallback_default' ) ? tpm9_menu_fallback_default() : '', 'sanitize_callback' => 'sanitize_textarea_field' ) );
	$wp_customize->add_control( 'mde_menu_fallback', array(
		'label'       => __( 'Fallback primary menu — “Label|URL”, one per line', 'trips-point-morocco-native' ),
		'description' => __( 'Used only when no menu is assigned in Appearance → Menus. Prefix dropdown children with “- ”. URL tokens: tours, tours?type=slug, about, contact, travel-guide, /path, or a full URL.', 'trips-point-morocco-native' ),
		'section'     => 'mde_navigation',
		'type'        => 'textarea',
		'input_attrs' => array( 'rows' => 14 ),
	) );

	$wp_customize->add_section( 'mde_accessibility', array( 'title' => __( 'Accessibility & UI Messages', 'trips-point-morocco-native' ), 'panel' => 'mde_panel' ) );
	$ui_text = array(
		'mde_ui_skip_content'        => array( 'Skip-to-content link', 'Skip to content' ),
		'mde_ui_primary_menu'        => array( 'Primary menu label', 'Primary menu' ),
		'mde_ui_mobile_menu'         => array( 'Mobile menu label', 'Mobile menu' ),
		'mde_ui_open_menu'           => array( 'Open-menu label', 'Open menu' ),
		'mde_ui_close_menu'          => array( 'Close-menu label', 'Close menu' ),
		'mde_ui_open_submenu'        => array( 'Open-submenu label', 'Open submenu' ),
		'mde_ui_close_submenu'       => array( 'Close-submenu label', 'Close submenu' ),
		'mde_ui_back_top'            => array( 'Back-to-top label', 'Back to top' ),
		'mde_ui_filter_tours'        => array( 'Tour filter form label', 'Filter tours' ),
		'mde_ui_previous_slide'      => array( 'Hero previous-slide label', 'Previous slide' ),
		'mde_ui_next_slide'          => array( 'Hero next-slide label', 'Next slide' ),
		'mde_ui_pause_slideshow'     => array( 'Hero pause label', 'Pause slideshow' ),
		'mde_ui_play_slideshow'      => array( 'Hero play label', 'Play slideshow' ),
		'mde_ui_featured_photos'     => array( 'Hero region label', 'Featured photos' ),
		'mde_ui_carousel'            => array( 'Hero carousel role label', 'carousel' ),
		'mde_ui_slide_status'        => array( 'Hero slide announcement (format)', 'Slide %1$d of %2$d' ),
		'mde_ui_desert_comparison'   => array( 'Comparison table label', 'Desert comparison' ),
		'mde_ui_breadcrumb'          => array( 'Breadcrumb label', 'Breadcrumb' ),
		'mde_ui_tour_gallery'        => array( 'Tour gallery label', 'Tour gallery' ),
		'mde_ui_see_all_photos'      => array( 'See-all-photos label', 'See all photos' ),
		'mde_ui_open_photo_gallery'  => array( 'Open-gallery label', 'Open photo gallery' ),
		'mde_ui_previous_photo'      => array( 'Previous-photo label', 'Previous photo' ),
		'mde_ui_next_photo'          => array( 'Next-photo label', 'Next photo' ),
		'mde_ui_tour_facts'          => array( 'Tour facts label', 'Tour facts' ),
		'mde_ui_tour_sections'       => array( 'Tour tabs label', 'Tour sections' ),
		'mde_ui_photo_gallery'       => array( 'Lightbox label', 'Photo gallery' ),
		'mde_ui_close_gallery'       => array( 'Close-gallery label', 'Close gallery' ),
		'mde_ui_show_photo'          => array( 'Show-photo label (format)', 'Show photo %d' ),
		'mde_ui_guide_categories'    => array( 'Blog categories label', 'Travel guide categories' ),
		'mde_ui_meeting_map'         => array( 'Meeting map frame title', 'Meeting point map' ),
		'mde_ui_rating_out_of'       => array( 'Rating label (format)', '%d out of 5' ),
		'mde_ui_language'            => array( 'Language switcher label', 'Language' ),
		'mde_ui_change_language'     => array( 'Change-language label (format)', 'Change language, current: %s' ),
		'mde_ui_helpful_thanks'      => array( 'Helpful-vote thank-you', 'Thanks for your feedback' ),
		'mde_ui_voting_unavailable'  => array( 'Helpful-vote unavailable', 'Voting is unavailable right now.' ),
		'mde_ui_rating_average'      => array( 'Rating — screen reader text (%s = score)', 'Rated %s out of 5' ),
		'mde_ui_booking'             => array( 'Booking panel — screen reader label', 'Book this tour' ),
		'mde_ui_find_tour'           => array( 'Hero tour finder — screen reader label', 'Find a tour' ),
		'mde_ui_search_label'        => array( 'Search box — screen reader label', 'Search for:' ),
		'mde_ui_pagination'          => array( 'Pagination — screen reader label', 'Pagination' ),
		'mde_ui_previous_page'       => array( 'Pagination — previous page', 'Previous page' ),
		'mde_ui_next_page'           => array( 'Pagination — next page', 'Next page' ),
		'mde_ui_older_reviews'       => array( 'Review pagination — older', 'Older reviews' ),
		'mde_ui_newer_reviews'       => array( 'Review pagination — newer', 'Newer reviews' ),
		'mde_ui_vote_failed'         => array( 'Review “helpful” vote — failed', 'Could not record your vote.' ),
	);
	foreach ( $ui_text as $id => $data ) {
		$wp_customize->add_setting( $id, array( 'default'=>$data[1], 'sanitize_callback'=>'sanitize_text_field' ) );
		$wp_customize->add_control( $id, array( 'label'=>$data[0], 'section'=>'mde_accessibility', 'type'=>'text' ) );
	}

	$wp_customize->add_section( 'mde_page_text', array( 'title' => __( 'Blog, Archives & 404', 'trips-point-morocco-native' ), 'panel' => 'mde_panel' ) );
	$wp_customize->add_setting( 'mde_show_archive_filters', array( 'default' => true, 'sanitize_callback' => 'wp_validate_boolean' ) );
	$wp_customize->add_control( 'mde_show_archive_filters', array( 'label' => __( 'Show filters on the Tours archive', 'trips-point-morocco-native' ), 'section' => 'mde_page_text', 'type' => 'checkbox' ) );
	$wp_customize->add_setting( 'mde_archive_tour_count', array( 'default' => 0, 'sanitize_callback' => 'absint' ) );
	$wp_customize->add_control( 'mde_archive_tour_count', array(
		'label' => __( 'Tours per archive page', 'trips-point-morocco-native' ),
		'description' => __( 'Use 0 to inherit the site default under Settings → Reading.', 'trips-point-morocco-native' ),
		'section' => 'mde_page_text',
		'type' => 'number',
		'input_attrs' => array( 'min' => 0, 'max' => 48 ),
	) );
	$wp_customize->add_setting( 'mde_archive_guide_count', array( 'default' => 9, 'sanitize_callback' => 'absint' ) );
	$wp_customize->add_control( 'mde_archive_guide_count', array(
		'label' => __( 'Articles per Travel Guide page', 'trips-point-morocco-native' ),
		'section' => 'mde_page_text',
		'type' => 'number',
		'input_attrs' => array( 'min' => 1, 'max' => 24 ),
	) );
	$page_text = array(
		'mde_archive_kicker' => array( 'Blog archive kicker', 'Travel guide', 'text' ),
		'mde_blog_all_guides_label' => array( 'Blog “All guides” label', 'All guides', 'text' ),
		'mde_blog_read_guide_label' => array( 'Featured post link label', 'Read the guide', 'text' ),
		'mde_blog_latest_kicker' => array( 'Blog latest kicker', 'Latest stories', 'text' ),
		'mde_blog_latest_title' => array( 'Blog latest title', 'Morocco travel inspiration', 'text' ),
		'mde_blog_latest_intro' => array( 'Blog latest intro', 'Routes, desert planning, local culture and practical advice for building a better Morocco itinerary.', 'textarea' ),
		'mde_blog_read_label' => array( 'Blog card read label', 'Read', 'text' ),
		'mde_blog_empty_title' => array( 'Blog empty title', 'No travel guides yet', 'text' ),
		'mde_blog_empty_text' => array( 'Blog empty text', 'Published posts appear here automatically.', 'textarea' ),
		'mde_blog_cta_kicker' => array( 'Blog CTA kicker', 'Ready to travel?', 'text' ),
		'mde_blog_cta_title' => array( 'Blog CTA title', 'Turn inspiration into an itinerary', 'text' ),
		'mde_blog_cta_text' => array( 'Blog CTA text', 'Browse our tours or ask the team to shape a route around your dates.', 'textarea' ),
		'mde_blog_cta_primary_label' => array( 'Blog CTA primary label', 'Browse tours', 'text' ),
		'mde_blog_cta_secondary_label' => array( 'Blog CTA secondary label', 'Contact us', 'text' ),
		'mde_archive_no_results' => array( 'Blog archive no results', 'No articles here yet', 'text' ),
		'mde_post_guide_label' => array( 'Post breadcrumb guide label', 'Travel guide', 'text' ),
		'mde_post_category_fallback' => array( 'Post category fallback', 'Morocco Travel', 'text' ),
		'mde_post_sidebar_kicker' => array( 'Post sidebar kicker', 'Plan your trip', 'text' ),
		'mde_post_sidebar_title' => array( 'Post sidebar title', 'Turn this guide into a real itinerary', 'text' ),
		'mde_post_sidebar_text' => array( 'Post sidebar text', 'Compare tours, check durations and ask our team before you book.', 'textarea' ),
		'mde_post_sidebar_button_label' => array( 'Post sidebar button label', 'Explore tours', 'text' ),
		'mde_post_sidebar_whatsapp_label' => array( 'Post sidebar WhatsApp label', 'Ask on WhatsApp', 'text' ),
		'mde_post_related_kicker' => array( 'Related posts kicker', 'Keep planning', 'text' ),
		'mde_post_related_title' => array( 'Related posts title', 'More Morocco travel guides', 'text' ),
		'mde_tour_archive_kicker' => array( 'Tour archive kicker', 'Explore Morocco', 'text' ),
		'mde_tour_archive_title' => array( 'Tour archive title', 'Tours and experiences', 'text' ),
		'mde_tour_archive_intro' => array( 'Tour archive intro', 'Filter by destination, travel style, or duration, then open a tour to send an inquiry.', 'textarea' ),
		'mde_404_kicker' => array( '404 page small label', 'Error 404', 'text' ),
		'mde_label_browse_tours' => array( '404 and empty search — tours button', 'Browse tours', 'text' ),
		'mde_search_results_title' => array( 'Search results title (%s = search words)', 'Results for “%s”', 'text' ),
		'mde_search_empty_title' => array( 'Search — nothing found title', 'Nothing found', 'text' ),
		'mde_search_empty_text' => array( 'Search — nothing found text', 'Try a different word, or browse all tours.', 'text' ),
		'mde_404_title' => array( '404 page title', 'This page wandered off into the dunes', 'text' ),
		'mde_404_text' => array( '404 page text', 'The address may be mistyped or the page may have moved. Search below or head to our tours.', 'textarea' ),
		'mde_404_label' => array( '404 button label', 'Back to the homepage', 'text' ),
	);
	foreach ( $page_text as $id => $data ) {
		$wp_customize->add_setting( $id, array( 'default'=>$data[1], 'sanitize_callback'=> 'textarea' === $data[2] ? 'sanitize_textarea_field' : 'sanitize_text_field' ) );
		$wp_customize->add_control( $id, array( 'label'=>$data[0], 'section'=>'mde_page_text', 'type'=>$data[2] ) );
	}
	foreach ( array(
		'mde_blog_cta_primary_url' => array( 'Blog CTA primary button URL (blank = tours archive)', '' ),
		'mde_blog_cta_secondary_url' => array( 'Blog CTA secondary button URL (blank = contact page)', '' ),
	) as $id => $data ) {
		$wp_customize->add_setting( $id, array( 'default'=>$data[1], 'sanitize_callback'=>'esc_url_raw' ) );
		$wp_customize->add_control( $id, array( 'label'=>$data[0], 'section'=>'mde_page_text', 'type'=>'url' ) );
	}

	$wp_customize->add_section( 'mde_contact', array( 'title' => __( 'Contact & Booking', 'trips-point-morocco-native' ), 'panel' => 'mde_panel' ) );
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

	$wp_customize->add_section( 'mde_footer', array( 'title' => __( 'Footer & Social', 'trips-point-morocco-native' ), 'panel' => 'mde_panel' ) );
	$wp_customize->add_setting( 'mde_footer_about', array( 'default' => 'Morocco tours, desert journeys and tailor-made travel.', 'sanitize_callback' => 'wp_kses_post' ) );
	$wp_customize->add_control( 'mde_footer_about', array( 'label' => 'Footer description', 'section' => 'mde_footer', 'type' => 'textarea' ) );
	foreach ( array( 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'tripadvisor' => 'TripAdvisor' ) as $id => $label ) {
		$wp_customize->add_setting( 'mde_' . $id, array( 'default' => '', 'sanitize_callback' => 'esc_url_raw' ) );
		$wp_customize->add_control( 'mde_' . $id, array( 'label' => $label, 'section' => 'mde_footer', 'type' => 'url' ) );
	}

	foreach ( array(
		'mde_footer_tours_title'=>array('Footer tours heading','Desert tours'),
		'mde_footer_trips_title'=>array('Footer day trips heading','Day trips'),
		'mde_footer_info_title'=>array('Footer info heading','Help and info'),
		'mde_footer_rights'=>array('Footer rights text','All rights reserved.'),
		'mde_whatsapp_label'=>array('Floating WhatsApp title','WhatsApp'),
		'mde_whatsapp_subtitle'=>array('Floating WhatsApp subtitle','Chat with us'),
	) as $id=>$data ) {
		$wp_customize->add_setting($id,array('default'=>$data[1],'sanitize_callback'=>'sanitize_text_field'));
		$wp_customize->add_control($id,array('label'=>$data[0],'section'=>'mde_footer','type'=>'text'));
	}

	$footer_fallbacks = array(
		'mde_footer_tours_links' => array( __( 'Footer tours fallback links — Label|URL, one per line (blank URL = tours archive)', 'trips-point-morocco-native' ), "All Desert Tours|\nPrivate Sahara Tours|\nShared Group Desert Tours|" ),
		'mde_footer_trips_links' => array( __( 'Footer day-trip fallback links — Label|URL, one per line (blank URL = tours archive)', 'trips-point-morocco-native' ), "All Day Trips|\nAtlas Mountains|\nEssaouira|" ),
		'mde_footer_links_links' => array( __( 'Footer info fallback links — Label|URL, one per line (use about, contact, travel-guide or a full URL)', 'trips-point-morocco-native' ), "About Us|about\nContact Us|contact\nTravel Guide|travel-guide" ),
	);
	foreach ( $footer_fallbacks as $id => $data ) {
		$wp_customize->add_setting( $id, array( 'default' => $data[1], 'sanitize_callback' => 'sanitize_textarea_field' ) );
		$wp_customize->add_control( $id, array( 'label' => $data[0], 'section' => 'mde_footer', 'type' => 'textarea' ) );
	}

	foreach ( array(
		'mde_show_footer_language' => __( 'Show the footer language selector', 'trips-point-morocco-native' ),
		'mde_show_floating_whatsapp' => __( 'Show the floating WhatsApp button', 'trips-point-morocco-native' ),
		'mde_show_back_to_top' => __( 'Show the back-to-top button', 'trips-point-morocco-native' ),
	) as $id => $label ) {
		$wp_customize->add_setting( $id, array( 'default' => true, 'sanitize_callback' => 'wp_validate_boolean' ) );
		$wp_customize->add_control( $id, array( 'label' => $label, 'section' => 'mde_footer', 'type' => 'checkbox' ) );
	}
}
add_action( 'customize_register', 'tpm9_customize_register' );

function tpm9_register_site_content_screen() {
	add_theme_page( __( 'Site Content', 'trips-point-morocco-native' ), __( 'Site Content', 'trips-point-morocco-native' ), 'edit_theme_options', 'tpm9-site-content', 'tpm9_site_content_screen' );
}
add_action( 'admin_menu', 'tpm9_register_site_content_screen' );

function tpm9_site_content_screen() {
	tpm9_dashboard_screen( 'website' );
}

/**
 * Point Customizer defaults at the shared copy registry (tpm9_copy_defaults()).
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function tpm9_customize_sync_defaults( $wp_customize ) {
    foreach ( tpm9_copy_defaults() as $key => $value ) {
        $setting = $wp_customize->get_setting( $key );
        if ( $setting ) {
            $setting->default = $value;
        }
    }
}
add_action( 'customize_register', 'tpm9_customize_sync_defaults', 99 );

/** Additional settings for native tour and homepage functionality. */
function tpm_native_customize( $customize ) {
    $customize->add_section( 'tpm_native_inquiries', array(
        'title' => __( 'Inquiry Forms', 'trips-point-morocco-native' ),
        'panel' => 'mde_panel',
    ) );
    $customize->add_setting( 'tpm_inquiry_recipient', array( 'default' => '', 'sanitize_callback' => 'sanitize_email' ) );
    $customize->add_control( 'tpm_inquiry_recipient', array(
        'label' => __( 'Inquiry recipient email', 'trips-point-morocco-native' ),
        'description' => __( 'Leave empty to use your contact email or the WordPress administrator email.', 'trips-point-morocco-native' ),
        'section' => 'tpm_native_inquiries', 'type' => 'email',
    ) );
    foreach ( tpm_native_inquiry_copy() as $key => $default ) {
        $id = 'tpm_inquiry_' . $key;
        $customize->add_setting( $id, array( 'default' => $default, 'sanitize_callback' => 'sanitize_text_field' ) );
        $customize->add_control( $id, array( 'label' => $default, 'section' => 'tpm_native_inquiries' ) );
    }
    foreach ( array(
        'mde_show_content' => array( __( 'Show the Home page body', 'trips-point-morocco-native' ), true ),
        'mde_show_destinations' => array( __( 'Show destinations on the homepage', 'trips-point-morocco-native' ), true ),
    ) as $id => $data ) {
        $customize->add_setting( $id, array( 'default' => $data[1], 'sanitize_callback' => 'wp_validate_boolean' ) );
        $customize->add_control( $id, array( 'label' => $data[0], 'section' => 'mde_home_layout', 'type' => 'checkbox' ) );
    }
    foreach ( array(
        'tpm_destination_title' => array( __( 'Destinations heading', 'trips-point-morocco-native' ), __( 'Explore Morocco by destination', 'trips-point-morocco-native' ), 'mde_home_sections' ),
        'tpm_destination_intro' => array( __( 'Destinations introduction', 'trips-point-morocco-native' ), '', 'mde_home_sections' ),
        'mde_filter_duration' => array( __( 'Duration filter label', 'trips-point-morocco-native' ), __( 'Duration', 'trips-point-morocco-native' ), 'mde_page_text' ),
        'mde_filter_all_durations' => array( __( 'Unfiltered duration label', 'trips-point-morocco-native' ), __( 'Any duration', 'trips-point-morocco-native' ), 'mde_page_text' ),
        'mde_filter_submit' => array( __( 'Apply filters button', 'trips-point-morocco-native' ), __( 'Apply filters', 'trips-point-morocco-native' ), 'mde_page_text' ),
    ) as $id => $data ) {
        $customize->add_setting( $id, array( 'default' => $data[1], 'sanitize_callback' => 'sanitize_text_field' ) );
        $customize->add_control( $id, array( 'label' => $data[0], 'section' => $data[2] ) );
    }
    $customize->add_setting( 'tpm_native_language_links', array( 'default' => '', 'sanitize_callback' => 'sanitize_textarea_field' ) );
    $customize->add_control( 'tpm_native_language_links', array(
        'label' => __( 'Manual language links', 'trips-point-morocco-native' ),
        'description' => __( 'One code | label | URL or page slug per line. Put the main language first. These links are used on sites without a language plugin.', 'trips-point-morocco-native' ),
        'section' => 'mde_navigation', 'type' => 'textarea',
    ) );
    foreach ( array(
        'tpm_width' => array( __( 'Wide content width (px)', 'trips-point-morocco-native' ), 1240, 800, 1800 ),
        'tpm_reading_width' => array( __( 'Reading width (px)', 'trips-point-morocco-native' ), 760, 400, 1000 ),
        'tpm_spacing_scale' => array( __( 'Section spacing (%)', 'trips-point-morocco-native' ), 100, 50, 150 ),
        'tpm_gutter_scale' => array( __( 'Page gutters (%)', 'trips-point-morocco-native' ), 100, 50, 150 ),
    ) as $id => $data ) {
        $customize->add_setting( $id, array( 'default' => $data[1], 'sanitize_callback' => 'absint' ) );
        $customize->add_control( $id, array( 'label' => $data[0], 'section' => 'mde_brand', 'type' => 'number', 'input_attrs' => array( 'min' => $data[2], 'max' => $data[3] ) ) );
    }
}
add_action( 'customize_register', 'tpm_native_customize' );
