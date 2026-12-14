<?php
if(!defined('ABSPATH'))exit;
get_header();
$paged=max(1,(int)get_query_var('paged'),(int)get_query_var('page'));
$q=new WP_Query(array('post_type'=>'post','post_status'=>'publish','posts_per_page'=>9,'paged'=>$paged,'ignore_sticky_posts'=>false));
get_template_part('template-parts/blog-landing',null,array('query'=>$q,'custom_query'=>true));
wp_reset_postdata();
get_footer();
