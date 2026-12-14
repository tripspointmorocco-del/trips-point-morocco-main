<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

function tpmtours3_rating_field() {
    if ( ! is_singular( 'mde_tour' ) ) { return; }
    $raw   = (string) get_option( 'tpmtours3_review_labels', "Your rating\nChoose…\n5 — Excellent\n4 — Very good\n3 — Good\n2 — Fair\n1 — Poor" );
    $lines = array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $raw ) ), 'strlen' ) );
    $label = $lines[0] ?? __( 'Your rating', 'tpm-tours' );
    $choose = $lines[1] ?? __( 'Choose…', 'tpm-tours' );
    $out = '<p class="comment-form-rating"><label for="mde_rating">' . esc_html( $label ) . '</label><select name="mde_rating" id="mde_rating" required><option value="">' . esc_html( $choose ) . '</option>';
    for ( $rating = 5; $rating >= 1; $rating-- ) {
        $option = $lines[ 7 - $rating ] ?? ( $rating . ' — ' . ( 5 === $rating ? __( 'Excellent', 'tpm-tours' ) : ( 4 === $rating ? __( 'Very good', 'tpm-tours' ) : ( 3 === $rating ? __( 'Good', 'tpm-tours' ) : ( 2 === $rating ? __( 'Fair', 'tpm-tours' ) : __( 'Poor', 'tpm-tours' ) ) ) ) ) );
        $out .= '<option value="' . esc_attr( $rating ) . '">' . esc_html( $option ) . '</option>';
    }
    echo $out . '</select></p>';
}
add_action( 'comment_form_logged_in_after', 'tpmtours3_rating_field' );
add_action( 'comment_form_after_fields', 'tpmtours3_rating_field' );

function tpmtours3_save_rating( $comment_id, $approved, $data ) {
    $post_id = isset($data['comment_post_ID']) ? (int)$data['comment_post_ID'] : 0;
    if ( 'mde_tour' !== get_post_type($post_id) ) { return; }
    if ( isset($_POST['mde_rating']) ) {
        $rating = max(1,min(5,absint($_POST['mde_rating'])));
        update_comment_meta($comment_id,'mde_rating',$rating);
    }
    $email = isset($data['comment_author_email']) ? sanitize_email($data['comment_author_email']) : '';
    if ( $email && tpmtours3_has_verified_booking($post_id,$email) ) {
        update_comment_meta($comment_id,'tpm_verified_booking','1');
    }
}
add_action( 'comment_post', 'tpmtours3_save_rating', 10, 3 );

function tpmtours3_has_verified_booking( $tour_id, $email ) {
    $ids = get_posts(array('post_type'=>'tpm_booking','post_status'=>'publish','numberposts'=>1,'fields'=>'ids','meta_query'=>array(
        'relation'=>'AND',
        array('key'=>'_tpm_tour_id','value'=>(int)$tour_id,'compare'=>'='),
        array('key'=>'_tpm_email','value'=>$email,'compare'=>'='),
        array('key'=>'_tpm_status','value'=>array('paid','confirmed'),'compare'=>'IN'),
    )));
    return ! empty($ids);
}
