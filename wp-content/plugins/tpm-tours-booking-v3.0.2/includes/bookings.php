<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Labels and default text for the public booking responses.
 */
function tpmtours3_booking_copy_fields() {
    return array(
        'invalid_tour' => array( __( 'Invalid tour', 'tpm-tours' ), __( 'Invalid tour.', 'tpm-tours' ) ),
        'invalid_date' => array( __( 'Invalid or past date', 'tpm-tours' ), __( 'Choose a valid future date.', 'tpm-tours' ) ),
        'blocked_date' => array( __( 'Blocked date', 'tpm-tours' ), __( 'This date is not available.', 'tpm-tours' ) ),
        'capacity' => array( __( 'Not enough places ({count} = places available)', 'tpm-tours' ), __( 'Only {count} places remain for this date.', 'tpm-tours' ) ),
        'coupon_limit' => array( __( 'Too many coupon attempts', 'tpm-tours' ), __( 'Too many coupon attempts. Please wait and try again.', 'tpm-tours' ) ),
        'coupon_missing' => array( __( 'Missing coupon', 'tpm-tours' ), __( 'Enter a coupon code.', 'tpm-tours' ) ),
        'coupon_invalid' => array( __( 'Invalid coupon', 'tpm-tours' ), __( 'The coupon code is not valid.', 'tpm-tours' ) ),
        'coupon_success' => array( __( 'Coupon applied ({code} = coupon, {percent} = discount number)', 'tpm-tours' ), __( '{code} applied: {percent}% off.', 'tpm-tours' ) ),
        'busy' => array( __( 'Availability update in progress', 'tpm-tours' ), __( 'Availability is being updated. Please try again.', 'tpm-tours' ) ),
        'insert_failed' => array( __( 'Could not save the booking', 'tpm-tours' ), __( 'Could not create the booking. Please try again.', 'tpm-tours' ) ),
        'booking_limit' => array( __( 'Too many booking attempts', 'tpm-tours' ), __( 'Too many booking attempts. Please wait and try again.', 'tpm-tours' ) ),
        'invalid_request' => array( __( 'Invalid booking request', 'tpm-tours' ), __( 'Invalid request.', 'tpm-tours' ) ),
        'contact_required' => array( __( 'Required contact details missing', 'tpm-tours' ), __( 'Please complete all required contact fields.', 'tpm-tours' ) ),
        'checkout' => array( __( 'Booking created with online checkout', 'tpm-tours' ), __( 'Booking created. Continue to secure checkout.', 'tpm-tours' ) ),
        'pay_later' => array( __( 'Pay-later reservation received', 'tpm-tours' ), __( 'Reservation request received. We will confirm availability and payment steps shortly.', 'tpm-tours' ) ),
        'request_received' => array( __( 'Booking request received', 'tpm-tours' ), __( 'Booking request received. We will confirm the details shortly.', 'tpm-tours' ) ),
    );
}

function tpmtours3_booking_message( $key, $tokens = array() ) {
    list( , $default ) = tpmtours3_booking_copy_fields()[ $key ];
    $text = (string) get_theme_mod( 'mde_booking_response_' . $key, null );
    return strtr( '' === $text ? $default : $text, $tokens );
}

function tpmtours3_coupon_map() {
    $raw = (string) get_option('tpmtours3_coupon_codes','');
    $out = array();
    foreach ( preg_split('/\r\n|\r|\n/',$raw) as $line ) {
        $parts = array_map('trim',explode(':',$line,2));
        if ( 2 === count($parts) && $parts[0] !== '' ) { $out[strtoupper($parts[0])] = max(0,min(100,(float)$parts[1])); }
    }
    return $out;
}

function tpmtours3_is_blocked_date( $tour_id, $date ) {
    $raw = (string)get_post_meta($tour_id,'_mde_blocked_dates',true);
    foreach ( preg_split('/\r\n|\r|\n/',$raw) as $line ) {
        $line = trim($line); if(!$line) continue;
        if ( false !== strpos($line,'..') ) {
            list($start,$end)=array_map('trim',explode('..',$line,2));
            if($date >= $start && $date <= $end) return true;
        } elseif ( $date === $line ) { return true; }
    }
    return false;
}

function tpmtours3_booking_guest_count( $tour_id, $date ) {
    $ids = get_posts(array('post_type'=>'tpm_booking','post_status'=>'publish','numberposts'=>-1,'fields'=>'ids','meta_query'=>array(
        'relation'=>'AND',
        array('key'=>'_tpm_tour_id','value'=>(int)$tour_id,'compare'=>'='),
        array('key'=>'_tpm_date','value'=>$date,'compare'=>'='),
        array('key'=>'_tpm_status','value'=>array('pending','paid','confirmed'),'compare'=>'IN'),
    )));
    $total=0; $hold=max(5,(int)get_option('tpmtours3_hold_minutes',30));
    foreach($ids as $id){
        $status=get_post_meta($id,'_tpm_status',true);
        // Only bookings waiting on an online (WooCommerce) payment release their hold.
        // Request / pay-later bookings keep their places until an admin cancels them.
        if('pending'===$status && (int)get_post_meta($id,'_tpm_wc_order_id',true)){
            $created=(int)get_post_meta($id,'_tpm_created_ts',true);
            if($created && (time()-$created) > $hold*MINUTE_IN_SECONDS){ update_post_meta($id,'_tpm_status','expired'); continue; }
        }
        $total += max(1,(int)get_post_meta($id,'_tpm_guests',true));
    }
    return $total;
}

function tpmtours3_availability( $tour_id, $date, $guests ) {
    if ( ! $tour_id || 'mde_tour' !== get_post_type($tour_id) || 'publish' !== get_post_status( $tour_id ) ) return array(false,0,tpmtours3_booking_message( 'invalid_tour' ));
    $today = wp_date('Y-m-d');
    if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parts ) || ! checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] ) || $date < $today ) {
        return array( false, 0, tpmtours3_booking_message( 'invalid_date' ) );
    }
    if ( tpmtours3_is_blocked_date($tour_id,$date) ) return array(false,0,tpmtours3_booking_message( 'blocked_date' ));
    $capacity_meta = get_post_meta( $tour_id, '_mde_capacity', true );
    $capacity = '' === $capacity_meta ? 12 : max( 1, (int) $capacity_meta );
    $used=tpmtours3_booking_guest_count($tour_id,$date);
    $remaining=max(0,$capacity-$used);
    if($guests>$remaining) return array(false,$remaining,tpmtours3_booking_message( 'capacity', array( '{count}' => $remaining ) ));
    return array(true,$remaining,get_theme_mod( 'mde_msg_available', __( 'Available', 'tpm-tours' ) ));
}

function tpmtours3_booking_subtotal( $tour_id, $adults, $children, $infants ) {
    $adult_price = tpmtours3_price_number( get_post_meta( $tour_id, '_mde_price', true ) );
    // Children keep a share of the standard adult price; only adults get group prices.
    $base_price  = $adult_price;
    $adult_price = (float) apply_filters( 'tpmtours3_adult_price', $adult_price, $tour_id, $adults );
    $child_value = get_post_meta( $tour_id, '_mde_child_price', true );
    $child_price = '' === $child_value ? round( $base_price * 0.7, 2 ) : tpmtours3_price_number( $child_value );
    $infant_price = tpmtours3_price_number( get_post_meta( $tour_id, '_mde_infant_price', true ) );
    return $adult_price * $adults + $child_price * $children + $infant_price * $infants;
}

function tpmtours3_check_availability_ajax() {
    check_ajax_referer('tpmtours3_booking','nonce');
    $tour_id=isset($_POST['tour_id'])?absint($_POST['tour_id']):0;
    $date=isset($_POST['date'])?sanitize_text_field(wp_unslash($_POST['date'])):'';
    $guests=max(1,isset($_POST['guests'])?absint($_POST['guests']):1);
    list($ok,$remaining,$message)=tpmtours3_availability($tour_id,$date,$guests);
    wp_send_json(array('success'=>$ok,'remaining'=>$remaining,'message'=>$message));
}
add_action('wp_ajax_tpmtours3_check_availability','tpmtours3_check_availability_ajax');
add_action('wp_ajax_nopriv_tpmtours3_check_availability','tpmtours3_check_availability_ajax');


function tpmtours3_validate_coupon_ajax(){
    check_ajax_referer('tpmtours3_booking','nonce');
    if(!tpmtours3_rate_limit_ok('coupon',20)) wp_send_json_error(array('message'=>tpmtours3_booking_message( 'coupon_limit' )),429);
    $tour_id=isset($_POST['tour_id'])?absint($_POST['tour_id']):0;
    $adults=max(1,isset($_POST['adults'])?absint($_POST['adults']):1);$children=isset($_POST['children'])?absint($_POST['children']):0;$infants=isset($_POST['infants'])?absint($_POST['infants']):0;
    $code=isset($_POST['coupon'])?strtoupper(sanitize_text_field(wp_unslash($_POST['coupon']))):'';
    if(!$tour_id||!$code)wp_send_json_error(array('message'=>tpmtours3_booking_message( 'coupon_missing' )),400);
    $map=tpmtours3_coupon_map();if(!isset($map[$code]))wp_send_json_error(array('message'=>tpmtours3_booking_message( 'coupon_invalid' )),400);
    $subtotal=tpmtours3_booking_subtotal($tour_id,$adults,$children,$infants);$discount=round((float)apply_filters('tpmtours3_discountable_subtotal',$subtotal,$tour_id,$adults)*($map[$code]/100),2);$total=max(0,$subtotal-$discount);
    wp_send_json_success(array('code'=>$code,'percent'=>$map[$code],'discount'=>$discount,'total'=>$total,'message'=>tpmtours3_booking_message( 'coupon_success', array( '{code}' => $code, '{percent}' => $map[$code] ) )));
}
add_action('wp_ajax_tpmtours3_validate_coupon','tpmtours3_validate_coupon_ajax');
add_action('wp_ajax_nopriv_tpmtours3_validate_coupon','tpmtours3_validate_coupon_ajax');

/**
 * Fixed-window rate limit per client IP. The window starts at the first attempt
 * and is not extended by later attempts.
 *
 * @param string $bucket Limit name.
 * @param int    $limit  Attempts allowed per hour.
 */
function tpmtours3_rate_limit_ok( $bucket = 'booking', $limit = 12 ){
    $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
    $ip = (string) apply_filters( 'tpmtours3_client_ip', $ip );
    $key = 'tpm3_rate_' . sanitize_key( $bucket ) . '_' . md5( $ip );
    $now = time();
    $state = get_transient( $key );
    if ( ! is_array( $state ) || empty( $state['start'] ) || ( $now - (int) $state['start'] ) >= HOUR_IN_SECONDS ) {
        $state = array( 'count' => 0, 'start' => $now );
    }
    if ( (int) $state['count'] >= (int) $limit ) { return false; }
    $state['count'] = (int) $state['count'] + 1;
    set_transient( $key, $state, max( 1, HOUR_IN_SECONDS - ( $now - (int) $state['start'] ) ) );
    return true;
}

function tpmtours3_booking_reference() { return 'TPM-' . wp_date('ymd') . '-' . strtoupper(wp_generate_password(6,false,false)); }

function tpmtours3_reserve_booking( $tour_id, $date, $guests, $title, $meta ) {
    global $wpdb;

    // Availability and the resulting hold must be serialized for each tour date.
    $lock = hash( 'sha256', DB_NAME . ':' . $wpdb->posts . ':' . $tour_id . ':' . $date );
    $locked = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, %d)', $lock, 5 ) );
    if ( '1' !== (string) $locked ) {
        return new WP_Error( 'booking_busy', tpmtours3_booking_message( 'busy' ), array( 'status' => 503 ) );
    }

    try {
        list( $available, $remaining, $message ) = tpmtours3_availability( $tour_id, $date, $guests );
        if ( ! $available ) {
            return new WP_Error( 'booking_unavailable', $message, array( 'status' => 409, 'remaining' => $remaining ) );
        }

        $booking_id = wp_insert_post( array(
            'post_type'   => 'tpm_booking',
            'post_status' => 'publish',
            'post_title'  => $title,
            'meta_input'  => $meta,
        ), true );
        if ( ! $booking_id || is_wp_error( $booking_id ) ) {
            return new WP_Error( 'booking_insert_failed', tpmtours3_booking_message( 'insert_failed' ), array( 'status' => 500 ) );
        }

        return $booking_id;
    } finally {
        $wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
    }
}

function tpmtours3_submit_booking_ajax() {
    check_ajax_referer('tpmtours3_booking','nonce');
    if(!tpmtours3_rate_limit_ok()) wp_send_json_error(array('message'=>tpmtours3_booking_message( 'booking_limit' )),429);
    if(!empty($_POST['website'])) wp_send_json_error(array('message'=>tpmtours3_booking_message( 'invalid_request' )),400);
    $tour_id=isset($_POST['tour_id'])?absint($_POST['tour_id']):0;
    $date=isset($_POST['date'])?sanitize_text_field(wp_unslash($_POST['date'])):'';
    $adults=max(1,isset($_POST['adults'])?absint($_POST['adults']):1);
    $children=isset($_POST['children'])?absint($_POST['children']):0;
    $infants=isset($_POST['infants'])?absint($_POST['infants']):0;
    $guests=$adults+$children+$infants;
    $name=isset($_POST['name'])?sanitize_text_field(wp_unslash($_POST['name'])):'';
    $email=isset($_POST['email'])?sanitize_email(wp_unslash($_POST['email'])):'';
    $phone=isset($_POST['phone'])?sanitize_text_field(wp_unslash($_POST['phone'])):'';
    $country=isset($_POST['country'])?sanitize_text_field(wp_unslash($_POST['country'])):'';
    $whatsapp=isset($_POST['whatsapp'])?sanitize_text_field(wp_unslash($_POST['whatsapp'])):'';
    $tour_type=isset($_POST['tour_type'])?sanitize_text_field(wp_unslash($_POST['tour_type'])):'';
    $language=isset($_POST['language'])?sanitize_text_field(wp_unslash($_POST['language'])):'';
    if ( '' === $language ) {
        if ( function_exists( 'pll_current_language' ) ) { $language = (string) pll_current_language( 'name' ); }
        elseif ( function_exists( 'trp_custom_language_switcher' ) ) { $language = (string) determine_locale(); }
        else { $language = (string) determine_locale(); }
    }
    $payment_choice=isset($_POST['payment_choice'])?sanitize_key(wp_unslash($_POST['payment_choice'])):'pay_now';
    if(!in_array($payment_choice,array('pay_now','pay_later'),true))$payment_choice='pay_now';
    $pay_later_enabled='1'===(string)get_post_meta($tour_id,'_mde_reserve_pay_later',true);
    if('pay_later'===$payment_choice&&!$pay_later_enabled)$payment_choice='pay_now';
    $hotel_pickup=!empty($_POST['hotel_pickup'])?'1':'0';
    $pickup_location=isset($_POST['pickup_location'])?sanitize_text_field(wp_unslash($_POST['pickup_location'])):'';
    $special=isset($_POST['special_requests'])?sanitize_textarea_field(wp_unslash($_POST['special_requests'])):'';
    $coupon=isset($_POST['coupon'])?strtoupper(sanitize_text_field(wp_unslash($_POST['coupon']))):'';
    if(!$tour_id || 'mde_tour'!==get_post_type($tour_id) || !$name || !$email || !is_email($email) || !$phone){ wp_send_json_error(array('message'=>tpmtours3_booking_message( 'contact_required' )),400); }

    $subtotal=tpmtours3_booking_subtotal($tour_id,$adults,$children,$infants);
    $discount=0;
    if($coupon){$map=tpmtours3_coupon_map();if(isset($map[$coupon])){$discount=round((float)apply_filters('tpmtours3_discountable_subtotal',$subtotal,$tour_id,$adults)*($map[$coupon]/100),2);}else{wp_send_json_error(array('message'=>tpmtours3_booking_message( 'coupon_invalid' )),400);}}
    $total=max(0,$subtotal-$discount);
    $currency=strtoupper((string)get_post_meta($tour_id,'_mde_currency',true)); if(!$currency)$currency='EUR';
    $ref=tpmtours3_booking_reference();

    $meta=array('_tpm_reference'=>$ref,'_tpm_tour_id'=>$tour_id,'_tpm_date'=>$date,'_tpm_adults'=>$adults,'_tpm_children'=>$children,'_tpm_infants'=>$infants,'_tpm_guests'=>$guests,'_tpm_name'=>$name,'_tpm_email'=>$email,'_tpm_phone'=>$phone,'_tpm_country'=>$country,'_tpm_whatsapp'=>$whatsapp,'_tpm_tour_type'=>$tour_type,'_tpm_language'=>$language,'_tpm_payment_choice'=>$payment_choice,'_tpm_hotel_pickup'=>$hotel_pickup,'_tpm_pickup_location'=>$pickup_location,'_tpm_special_requests'=>$special,'_tpm_coupon'=>$coupon,'_tpm_subtotal'=>$subtotal,'_tpm_discount'=>$discount,'_tpm_total'=>$total,'_tpm_currency'=>$currency,'_tpm_status'=>'pending','_tpm_created_ts'=>time());
    $booking_id = tpmtours3_reserve_booking( $tour_id, $date, $guests, $ref . ' — ' . get_the_title( $tour_id ) . ' — ' . $name, $meta );
    if ( is_wp_error( $booking_id ) ) {
        $error = $booking_id->get_error_data();
        $status = $error['status'];
        unset( $error['status'] );
        wp_send_json_error( array( 'message' => $booking_id->get_error_message() ) + $error, $status );
    }

    $redirect=''; $mode=get_option('tpmtours3_woocommerce_mode','auto');
    if('pay_later'!==$payment_choice && 'request'!==$mode && function_exists('wc_create_order') && class_exists('WC_Product_Simple')){
        $order_id=tpmtours3_create_wc_order($booking_id,$tour_id,$total,$currency,$name,$email,$phone,$country,$date,$guests,$ref);
        if($order_id){ update_post_meta($booking_id,'_tpm_wc_order_id',$order_id); $order=wc_get_order($order_id); if($order) $redirect=$order->get_checkout_payment_url(); }
    }
    tpmtours3_send_booking_emails($booking_id);
    wp_send_json_success(array('reference'=>$ref,'message'=>$redirect?tpmtours3_booking_message( 'checkout' ):('pay_later'===$payment_choice?tpmtours3_booking_message( 'pay_later' ):tpmtours3_booking_message( 'request_received' )),'redirect'=>$redirect));
}
add_action('wp_ajax_tpmtours3_submit_booking','tpmtours3_submit_booking_ajax');
add_action('wp_ajax_nopriv_tpmtours3_submit_booking','tpmtours3_submit_booking_ajax');

function tpmtours3_get_or_create_product($tour_id,$price){
    if(!class_exists('WC_Product_Simple')) return 0;
    $pid=absint(get_post_meta($tour_id,'_tpm_wc_product_id',true));
    if($pid && wc_get_product($pid)) return $pid;
    try{$product=new WC_Product_Simple();$product->set_name(get_the_title($tour_id).' — Tour Booking');$product->set_status('publish');$product->set_catalog_visibility('hidden');$product->set_virtual(true);$product->set_tax_status('none');$product->set_regular_price((string)$price);$product->set_price((string)$price);$pid=$product->save();if($pid){update_post_meta($tour_id,'_tpm_wc_product_id',$pid);update_post_meta($pid,'_tpm_tour_id',$tour_id);}return (int)$pid;}catch(Exception $e){return 0;}
}

function tpmtours3_create_wc_order($booking_id,$tour_id,$total,$currency,$name,$email,$phone,$country,$date,$guests,$ref){
    try{
        $pid=tpmtours3_get_or_create_product($tour_id,max(0.01,$total)); if(!$pid)return 0; $product=wc_get_product($pid); if(!$product)return 0;
        $order=wc_create_order(); if(is_wp_error($order))return 0;
        $item=new WC_Order_Item_Product();$item->set_product($product);$item->set_name(get_the_title($tour_id).' — '.$date);$item->set_quantity(1);$item->set_subtotal($total);$item->set_total($total);$item->add_meta_data(__('Tour date','tpm-tours'),$date,true);$item->add_meta_data(__('Guests','tpm-tours'),$guests,true);$item->add_meta_data(__('Booking reference','tpm-tours'),$ref,true);$order->add_item($item);
        $parts=preg_split('/\s+/',trim($name),2);$order->set_billing_first_name($parts[0]);if(!empty($parts[1]))$order->set_billing_last_name($parts[1]);$order->set_billing_email($email);$order->set_billing_phone($phone);if(strlen($country)===2)$order->set_billing_country(strtoupper($country));$order->set_currency($currency);$order->update_meta_data('_tpm_booking_id',$booking_id);$order->update_meta_data('_tpm_booking_reference',$ref);$order->calculate_totals(false);$order->set_status('pending');$order->save();return (int)$order->get_id();
    }catch(Exception $e){return 0;}
}

function tpmtours3_send_booking_emails($booking_id){
    $tour_id=(int)get_post_meta($booking_id,'_tpm_tour_id',true);$ref=get_post_meta($booking_id,'_tpm_reference',true);$name=get_post_meta($booking_id,'_tpm_name',true);$email=get_post_meta($booking_id,'_tpm_email',true);$date=get_post_meta($booking_id,'_tpm_date',true);$guests=get_post_meta($booking_id,'_tpm_guests',true);$total=get_post_meta($booking_id,'_tpm_total',true);$currency=get_post_meta($booking_id,'_tpm_currency',true);$language=get_post_meta($booking_id,'_tpm_language',true);$payment_choice=get_post_meta($booking_id,'_tpm_payment_choice',true);
    $subject='New tour booking '.$ref; $message="Booking: $ref\nTour: ".get_the_title($tour_id)."\nDate: $date\nGuests: $guests\nLanguage: $language\nPayment preference: $payment_choice\nCustomer: $name\nEmail: $email\nTotal: $total $currency\n"; $message.=(string)apply_filters('tpmtours3_booking_email_extra','',$booking_id,'team'); $admin=sanitize_email(get_option('tpmtours3_booking_email',get_option('admin_email'))); if($admin)wp_mail($admin,$subject,$message); if($email)wp_mail($email,sprintf(__('We received your booking %s','tpm-tours'),$ref),sprintf(__("Hello %s,\n\nWe received your booking request for %s on %s. Reference: %s.\n\nWe will confirm the final details by email or WhatsApp.",'tpm-tours'),$name,get_the_title($tour_id),$date,$ref).(string)apply_filters('tpmtours3_booking_email_extra','',$booking_id,'customer'));
}

function tpmtours3_order_status_sync($order_id,$from,$to){
    $order = wc_get_order( $order_id );
    if ( ! $order ) {
        return;
    }
    $booking_id = (int) $order->get_meta( '_tpm_booking_id', true );
    $map = array('processing'=>'paid','completed'=>'confirmed','on-hold'=>'pending','pending'=>'pending','cancelled'=>'cancelled','refunded'=>'refunded','failed'=>'failed');
    if ( $booking_id && isset( $map[ $to ] ) ) {
        $previous = (string) get_post_meta( $booking_id, '_tpm_status', true );
        update_post_meta( $booking_id, '_tpm_status', $map[ $to ] );
        // Its hold had expired, so the places may have been sold again: tell the operator.
        if ( 'expired' === $previous && in_array( $map[ $to ], array( 'paid', 'confirmed' ), true ) ) {
            update_post_meta( $booking_id, '_tpm_capacity_check', '1' );
            $admin = sanitize_email( get_option( 'tpmtours3_booking_email', get_option( 'admin_email' ) ) );
            if ( $admin ) {
                wp_mail(
                    $admin,
                    sprintf( 'Check capacity: late payment for booking %s', get_post_meta( $booking_id, '_tpm_reference', true ) ),
                    sprintf( "Booking %s was paid after its payment hold expired. Its places were released in the meantime, so check that the tour date (%s) is not overbooked.\n\n%s", get_post_meta( $booking_id, '_tpm_reference', true ), get_post_meta( $booking_id, '_tpm_date', true ), admin_url( 'post.php?post=' . $booking_id . '&action=edit' ) )
                );
            }
        }
    }
}
add_action('woocommerce_order_status_changed','tpmtours3_order_status_sync',10,3);

function tpmtours3_booking_columns($cols){$new=array();foreach($cols as $k=>$v){$new[$k]=$v;if('title'===$k){$new['tpm_date']=__('Tour date','tpm-tours');$new['tpm_status']=__('Status','tpm-tours');$new['tpm_total']=__('Total','tpm-tours');}}return $new;}
add_filter('manage_tpm_booking_posts_columns','tpmtours3_booking_columns');
function tpmtours3_booking_column($col,$id){if('tpm_date'===$col)echo esc_html(get_post_meta($id,'_tpm_date',true));if('tpm_status'===$col)echo esc_html(get_post_meta($id,'_tpm_status',true));if('tpm_total'===$col)echo esc_html(get_post_meta($id,'_tpm_total',true).' '.get_post_meta($id,'_tpm_currency',true));}
add_action('manage_tpm_booking_posts_custom_column','tpmtours3_booking_column',10,2);

function tpmtours3_booking_meta_box_register(){ add_meta_box('tpmtours3_booking_details',__('Booking details','tpm-tours'),'tpmtours3_booking_meta_box','tpm_booking','normal','high'); }
add_action('add_meta_boxes_tpm_booking','tpmtours3_booking_meta_box_register');
function tpmtours3_booking_meta_box($post){
    wp_nonce_field('tpmtours3_booking_admin','tpmtours3_booking_admin_nonce');
    $tour_id=(int)get_post_meta($post->ID,'_tpm_tour_id',true);$fields=array(
      __('Reference','tpm-tours')=>get_post_meta($post->ID,'_tpm_reference',true),
      __('Tour','tpm-tours')=>$tour_id?get_the_title($tour_id):'',
      __('Date','tpm-tours')=>get_post_meta($post->ID,'_tpm_date',true),
      __('Guests','tpm-tours')=>get_post_meta($post->ID,'_tpm_guests',true),
      __('Customer','tpm-tours')=>get_post_meta($post->ID,'_tpm_name',true),
      __('Email','tpm-tours')=>get_post_meta($post->ID,'_tpm_email',true),
      __('Phone','tpm-tours')=>get_post_meta($post->ID,'_tpm_phone',true),
      __('WhatsApp','tpm-tours')=>get_post_meta($post->ID,'_tpm_whatsapp',true),
      __('Language','tpm-tours')=>get_post_meta($post->ID,'_tpm_language',true),
      __('Payment preference','tpm-tours')=>get_post_meta($post->ID,'_tpm_payment_choice',true),
      __('Pickup','tpm-tours')=>get_post_meta($post->ID,'_tpm_pickup_location',true),
      __('Special requests','tpm-tours')=>get_post_meta($post->ID,'_tpm_special_requests',true),
      __('Total','tpm-tours')=>get_post_meta($post->ID,'_tpm_total',true).' '.get_post_meta($post->ID,'_tpm_currency',true),
      __('WooCommerce order','tpm-tours')=>get_post_meta($post->ID,'_tpm_wc_order_id',true),
    );
    if('1'===get_post_meta($post->ID,'_tpm_capacity_check',true)){echo '<div class="notice notice-warning inline"><p>'.esc_html__('This booking was paid after its payment hold expired. Check that the tour date is not overbooked, then save the booking.','tpm-tours').'</p></div>';}
    echo '<table class="widefat striped" style="max-width:900px"><tbody>';foreach($fields as $label=>$value){echo '<tr><th style="width:190px">'.esc_html($label).'</th><td>'.nl2br(esc_html((string)$value)).'</td></tr>';}echo '</tbody></table>';
    $status=get_post_meta($post->ID,'_tpm_status',true);echo '<p><label><strong>'.esc_html__('Status','tpm-tours').'</strong><br><select name="tpmtours3_admin_status">';foreach(tpmtours3_booking_statuses() as $st){echo '<option value="'.esc_attr($st).'" '.selected($status,$st,false).'>'.esc_html(ucfirst($st)).'</option>';}echo '</select></label></p>';
}
function tpmtours3_save_booking_admin($post_id){if(!isset($_POST['tpmtours3_booking_admin_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tpmtours3_booking_admin_nonce'])),'tpmtours3_booking_admin'))return;if(!current_user_can('edit_post',$post_id))return;if(isset($_POST['tpmtours3_admin_status'])){$status=sanitize_key(wp_unslash($_POST['tpmtours3_admin_status']));if(in_array($status,tpmtours3_booking_statuses(),true)){update_post_meta($post_id,'_tpm_status',$status);if('pending'!==$status)delete_post_meta($post_id,'_tpm_capacity_check');}}}
function tpmtours3_booking_statuses(){return array('pending','paid','confirmed','cancelled','refunded','expired','failed');}
add_action('save_post_tpm_booking','tpmtours3_save_booking_admin');
