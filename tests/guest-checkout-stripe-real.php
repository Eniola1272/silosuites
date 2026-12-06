<?php
/** Opt-in REAL Stripe TEST authorization/capture/refund; Hostaway stays strictly simulated. */
if(!defined('WP_CLI')||!WP_CLI||wp_get_environment_type()!=='local'||!defined('SILOSUITES_QA_FIXTURES')||SILOSUITES_QA_FIXTURES!==true||get_option('siteurl')!=='http://127.0.0.1:4190'||getenv('SILOSUITES_HOSTAWAY_ACCOUNT_ID')!=='999999'||getenv('SILOSUITES_HOSTAWAY_CLIENT_SECRET')!=='synthetic-hostaway')throw new RuntimeException('Isolated simulated-Hostaway QA only');
use SiloSuites\Booking\Checkout_Service;
use SiloSuites\Booking\Checkout_Store;
use SiloSuites\Booking\Checkout_Stripe;
function co_real_assert($v){if(!$v)throw new RuntimeException('Test provider verification failed; private details suppressed.');}
$stripe=new Checkout_Stripe();co_real_assert($stripe->configured());$service=new Checkout_Service();$browser=hash('sha256',wp_generate_uuid4());$id='';$captured=false;$refunded=false;$proof=[];
try{
 $reservations=get_option('ssb_qa_simulated_reservations',[]);co_real_assert(!$reservations);
 $settings=SiloSuites\Booking\checkout_settings();$selection=['property'=>'silo-2','check_in'=>$settings['check_in'],'check_out'=>$settings['check_out'],'guests'=>2];
 $order=$service->start($selection,['first_name'=>'Synthetic','last_name'=>'Browser Tester','email'=>'qa-'.substr($browser,0,12).'@example.invalid','phone'=>'+12025550100','consent'=>true],[['id'=>77,'quantity'=>2]],$browser);co_real_assert(!is_wp_error($order));
 $id=$order['order_reference'];$store=new Checkout_Store();$row=$store->get($id);co_real_assert($row['amount_minor']===39500);
 $keys=SiloSuites\Booking\checkout_credentials();
 $confirm=wp_remote_post('https://api.stripe.com/v1/payment_intents/'.$row['stripe_id'].'/confirm',['timeout'=>25,'sslverify'=>true,'redirection'=>0,'limit_response_size'=>262145,'headers'=>['Authorization'=>'Bearer '.$keys['secret_key'],'Stripe-Version'=>SiloSuites\Booking\Stripe_Test_Client::API_VERSION,'Content-Type'=>'application/x-www-form-urlencoded','Idempotency-Key'=>'ssb-qa-confirm-'.$id],'body'=>http_build_query(['payment_method'=>'pm_card_visa'])]);
 co_real_assert(!is_wp_error($confirm)&&wp_remote_retrieve_response_code($confirm)===200);$p=json_decode(wp_remote_retrieve_body($confirm),true);co_real_assert(($p['livemode']??null)===false&&$p['status']==='requires_capture');
 $done=$service->current($browser);co_real_assert(!is_wp_error($done)&&$done['state']==='confirmed_test'&&$done['live_money_paid']===false);$captured=true;
 $again=$service->current($browser);co_real_assert(!is_wp_error($again)&&$again['reservation_id']===$done['reservation_id']);
 $real=$stripe->get($row);co_real_assert(!is_wp_error($real)&&$real['livemode']===false&&$real['status']==='succeeded'&&$real['amount_received']===39500);
 $refund=wp_remote_post('https://api.stripe.com/v1/refunds',['timeout'=>25,'sslverify'=>true,'redirection'=>0,'limit_response_size'=>262145,'headers'=>['Authorization'=>'Bearer '.$keys['secret_key'],'Stripe-Version'=>SiloSuites\Booking\Stripe_Test_Client::API_VERSION,'Content-Type'=>'application/x-www-form-urlencoded','Idempotency-Key'=>'ssb-qa-refund-'.$id],'body'=>http_build_query(['payment_intent'=>$row['stripe_id'],'reason'=>'requested_by_customer'])]);
 co_real_assert(!is_wp_error($refund)&&wp_remote_retrieve_response_code($refund)===200);$r=json_decode(wp_remote_retrieve_body($refund),true);co_real_assert(($r['object']??'')==='refund'&&($r['payment_intent']??'')===$row['stripe_id']&&($r['amount']??null)===39500&&($r['status']??'')==='succeeded');$refunded=true;
 $proof=['mode'=>'Stripe TEST','amount_minor'=>39500,'server_quote_with_extra'=>true,'authorization_capture'=>true,'refund_verified'=>true,'duplicate_resume_verified'=>true,'hostaway'=>'synthetic simulator only','live_reservations_created'=>false,'live_money_moved'=>false];
 echo wp_json_encode($proof)."\n";
}catch(Throwable $e){echo 'Real Stripe TEST flow did not complete. Credential/provider details suppressed. Reconcile the same test order before retrying.';throw new RuntimeException('Stripe TEST verification incomplete');}
finally{
 if($id){$row=(new Checkout_Store())->get($id);if(!$captured&&is_array($row)&&$row['stripe_id'])$stripe->cancel($row);$rows=get_option('ssb_qa_simulated_reservations',[]);foreach($rows as &$r)$r['status']='cancelled';unset($r);update_option('ssb_qa_simulated_reservations',$rows,false);$service->current($browser);}
 if($captured&&!$refunded)echo 'Stripe TEST payment captured but refund not verified. Inspect the existing local QA order; no live money moved.';
}
