<?php
/** Isolated WordPress checkout integrity tests. All provider calls use explicit synthetic data. */
if(!defined('WP_CLI')||!WP_CLI||wp_get_environment_type()!=='local'||get_option('siteurl')!=='http://127.0.0.1:4190')throw new RuntimeException('Local QA only');
use SiloSuites\Booking\Checkout_Store;
use SiloSuites\Booking\Checkout_Service;
function co_assert($ok,$why){if(!$ok)throw new RuntimeException($why);}
function co_ok($r,$why){co_assert(!is_wp_error($r),$why.(is_wp_error($r)?': '.$r->get_error_message():''));return $r;}
$names=['ssb_checkout_settings','ssb_checkout_credentials','ssb_checkout_order_ids','ssb_property_mapping','ssb_listing_snapshot','ssb_inventory_revision'];$original=[];foreach($names as $n)$original[$n]=get_option($n,null);
$env=[];foreach(['SILOSUITES_HOSTAWAY_ACCOUNT_ID','SILOSUITES_HOSTAWAY_CLIENT_SECRET','SILOSUITES_STRIPE_TEST_PUBLISHABLE_KEY','SILOSUITES_STRIPE_TEST_SECRET_KEY'] as $name)$env[$name]=getenv($name);
putenv('SILOSUITES_HOSTAWAY_ACCOUNT_ID=999999');putenv('SILOSUITES_HOSTAWAY_CLIENT_SECRET=synthetic-hostaway');putenv('SILOSUITES_STRIPE_TEST_PUBLISHABLE_KEY=pk_test_synthetic');putenv('SILOSUITES_STRIPE_TEST_SECRET_KEY=sk_test_synthetic');
$date='2027-01-12';$out='2027-01-14';$selection=['property'=>'silo-2','check_in'=>$date,'check_out'=>$out,'guests'=>2];$guest=['first_name'=>'Synthetic','last_name'=>'Tester','email'=>'checkout-fixture@example.invalid','phone'=>'+12025550100','consent'=>true];
update_option('ssb_checkout_settings',['enabled'=>true,'team_ack'=>true,'property'=>'silo-2','check_in'=>$date,'check_out'=>$out,'code_hash'=>wp_hash_password('synthetic-team-access-code'),'code_revision'=>'synthetic-revision'],false);
update_option('ssb_checkout_credentials',Checkout_Store::seal(['webhook_secret'=>'whsec_synthetic','hostaway_webhook_secret'=>'synthetic-hostaway-webhook-password']),false);
update_option('ssb_property_mapping',['silo-2'=>'143823'],false);update_option('ssb_listing_snapshot',['listings'=>[['id'=>'143823','personCapacity'=>5,'bedroomsNumber'=>2,'bedsNumber'=>3,'bathroomsNumber'=>1,'currencyCode'=>'USD','minNights'=>1,'maxNights'=>30]]],false);delete_option('ssb_checkout_order_ids');
$calls=[];$payments=[];$idempotency=[];$reservations=[];$scenario='normal';$create_count=0;$capture_count=0;
$component=function($name,$value,$mandatory=1){return ['type'=>$name==='tax'?'tax':($name==='baseRate'?'accommodation':'fee'),'name'=>$name,'title'=>$name,'alias'=>null,'value'=>$value,'total'=>$value,'isIncludedInTotalPrice'=>1,'isMandatory'=>$mandatory,'isOverriddenByUser'=>0,'isDeleted'=>0,'isQuantitySelectable'=>0];};
$mock=function($pre,$args,$url)use(&$calls,&$payments,&$idempotency,&$reservations,&$scenario,&$create_count,&$capture_count,$component,$date,$out){
 $calls[]=[$args['method'],$url];co_assert(($args['redirection']??null)===0&&($args['sslverify']??null)===true,'TLS with no credential redirects');
 $reply=function($result,$host=true){return ['headers'=>[],'response'=>['code'=>200,'message'=>'fixture'],'body'=>wp_json_encode($host?['status'=>'success','result'=>$result]:$result)];};
 if(strpos($url,'https://api.stripe.com/v1/')===0){
  co_assert(($args['headers']['Authorization']??'')==='Bearer sk_test_synthetic','Synthetic Stripe key only');
  if($url==='https://api.stripe.com/v1/payment_intents'){
   parse_str($args['body'],$b);co_assert($b['capture_method']==='manual'&&$b['allowed_payment_method_types']===['card'],'Manual test cards only');$idem=$args['headers']['Idempotency-Key'];$id=$idempotency[$idem]??'pi_synthetic'.(count($payments)+1);$idempotency[$idem]=$id;
   $payments[$id]=$payments[$id]??['id'=>$id,'object'=>'payment_intent','livemode'=>false,'capture_method'=>'manual','amount'=>(int)$b['amount'],'currency'=>'usd','metadata'=>$b['metadata'],'status'=>'requires_payment_method','client_secret'=>$id.'_secret_synthetic','amount_received'=>0,'amount_capturable'=>0];
   if($scenario==='stripe-timeout'){$scenario='normal';return new WP_Error('timeout','sensitive fixture error');}
  }else{
   co_assert((bool)preg_match('~/payment_intents/(pi_[A-Za-z0-9]+)(/(capture|cancel))?$~',$url,$m),'No unrelated Stripe operation');$id=$m[1];co_assert(isset($payments[$id]),'Known payment only');
   if(($m[3]??'')==='capture'){++$capture_count;co_assert($payments[$id]['status']==='requires_capture','Capture authorized only');co_assert(count($reservations)>0,'Never capture before real reservation verified');$payments[$id]['status']='succeeded';$payments[$id]['amount_received']=$payments[$id]['amount'];$payments[$id]['amount_capturable']=0;if($scenario==='capture-timeout'){$scenario='normal';return new WP_Error('timeout','sensitive capture result');}}
   if(($m[3]??'')==='cancel'){$payments[$id]['status']='canceled';$payments[$id]['amount_capturable']=0;}
  }
  $p=$payments[$id];if($scenario==='stripe-live')$p['livemode']=true;if($scenario==='stripe-wrong-total')$p['amount']++;
  return $reply($p,false);
 }
 co_assert(strpos($url,'https://api.hostaway.com/v1/')===0,'Only allowlisted providers');$path=substr($url,strlen('https://api.hostaway.com/v1'));
 if($path==='/accessTokens')return $reply(['access_token'=>'synthetic-token','expires_in'=>3600],false);
 if($path==='/listingFeeSettings/143823')return $reply([['id'=>77,'feeType'=>'otherFees','feeTitle'=>'Synthetic optional extra','feeAppliedPer'=>'reservation','amount'=>20,'amountType'=>'flat','isMandatory'=>0,'isQuantitySelectable'=>1]]);
 if(strpos($path,'/listings/143823/calendar?')===0){parse_str(parse_url($url,PHP_URL_QUERY),$query);$days=[];for($d=new DateTimeImmutable($query['startDate']);$d<=new DateTimeImmutable($query['endDate']);$d=$d->modify('+1 day')){$s=$d->format('Y-m-d');$blocked=$scenario==='taken';foreach($reservations as $r)if($r['status']!=='cancelled'&&$s>=$r['arrivalDate']&&$s<$r['departureDate'])$blocked=true;$days[]=['date'=>$s,'isAvailable'=>$blocked?0:1,'minimumStay'=>1,'maximumStay'=>30,'closedOnArrival'=>0,'closedOnDeparture'=>0,'price'=>150];}return $reply($days);}
 if($path==='/listings/143823/calendar/priceDetails'){
  $b=json_decode($args['body'],true);$lines=[$component('baseRate',$scenario==='price-change'?320:300),$component('cleaningFee',35),$component('tax',20)];
  foreach($b['components']??[] as $extra){co_assert($extra['listingFeeSettingId']===77&&$extra['quantity']>=1,'Provider matched optional fee');if($scenario!=='drop-extra'){$line=$component('otherFees',20*$extra['quantity'],0);$line['listingFeeSettingId']=77;$line['quantity']=$extra['quantity'];$line['isQuantitySelectable']=1;$lines[]=$line;}}
  return $reply(['totalPrice'=>array_sum(array_column($lines,'total')),'components'=>$lines]);
 }
 if(strpos($path,'/reservations?provider=')===0){
  ++$create_count;co_assert($args['method']==='POST'&&strpos($url,'forceOverbooking')===false&&strpos($url,'validatePaymentMethod')===false,'No forced booking or raw-card validation');
  $b=json_decode($args['body'],true);co_assert($b['isPaid']===0&&$b['channelId']===2000&&$b['status']==='new','Test stays unpaid/direct');co_assert(strpos($b['guestName'],'TEST ')===0&&strpos($b['hostNote'],'NO LIVE PAYMENT')!==false,'Explicit real test labeling');foreach(['ccNumber','cvc','paymentMethodId','stripeGuestId'] as $field)co_assert(!isset($b[$field]),'No test card/PM attached to live Hostaway');
  parse_str(parse_url($url,PHP_URL_QUERY),$q);$id=(string)(9000+count($reservations));$r=$b+['id'=>(int)$id,'source'=>$q['provider']];$reservations[$id]=$r;
  if($scenario==='reservation-timeout'){$scenario='normal';return new WP_Error('timeout','sensitive reservation result');}
  if($scenario==='finance-missing')$reservations[$id]['financeField']=[];
  return $reply($r);
 }
 if(preg_match('~^/reservations/([0-9]+)$~',$path,$m)){co_assert($args['method']==='GET','No cancel/update/payment route');return $reply($reservations[$m[1]]);}
 if(strpos($path,'/reservations?')===0){parse_str(parse_url($url,PHP_URL_QUERY),$q);return $reply(isset($q['guestEmail'])?array_values(array_filter($reservations,function($r)use($q){return $r['guestEmail']===$q['guestEmail'];})):array_values($reservations));}
 throw new RuntimeException('Unexpected synthetic provider route');
};
add_filter('pre_http_request',$mock,1,3);$store=new Checkout_Store();$service=new Checkout_Service();
$authorize=function($row)use(&$payments){$id=$store_id=$row['stripe_id'];$payments[$id]['status']='requires_capture';$payments[$id]['amount_capturable']=$payments[$id]['amount'];};
$start=function($browser,$extras=[])use($service,$selection,$guest){$guest['email']='checkout-'.substr(hash('sha256',$browser),0,10).'@example.invalid';return co_ok($service->start($selection,$guest,$extras,hash('sha256',$browser)),'Start checkout');};
try{
 co_assert(SiloSuites\Booking\checkout_test_enabled(),'Configured test checkout gate');
 $priced=co_ok($service->quote($selection,[['id'=>77,'quantity'=>2]]),'Provider quote');co_assert($priced['quote']['total']===395.0&&count($priced['quote']['finance_components'])===4,'Full provider extras and finance retained');
 co_assert(is_wp_error($service->quote($selection,[['id'=>999,'quantity'=>1]])),'Unknown extras fail');$scenario='drop-extra';co_assert(is_wp_error($service->quote($selection,[['id'=>77,'quantity'=>1]])),'Silently missing extra fails');$scenario='normal';
 $scenario='stripe-timeout';$a=$service->start($selection,$guest,[],hash('sha256','one'));co_assert(is_wp_error($a),'Uncertain create not success');$a=$start('one');co_assert(count($payments)===1,'Stripe timeout reused idempotency');$row=$store->get($a['order_reference']);co_assert(strpos(wp_json_encode($row),'example.invalid')===false&&strpos(wp_json_encode($row),'_secret_')===false,'No plaintext contact/client secrets stored');
 co_ok($service->current(hash('sha256','one'),true),'Resume existing card form');co_assert(count($payments)===1,'Reload cannot create duplicate payment');co_assert(is_wp_error($service->resume($row['id'],hash('sha256','attacker'))),'Browser ownership enforced');
 $authorize($row);$scenario='reservation-timeout';$first=co_ok($service->current(hash('sha256','one')),'Uncertain reservation');co_assert($first['state']==='reservation_uncertain'&&$create_count===1&&$capture_count===0,'Timeout never captured');
 $confirmed=co_ok($service->current(hash('sha256','one')),'Reconcile same reservation');co_assert($confirmed['state']==='confirmed_test'&&$create_count===1&&$capture_count===1&&$confirmed['live_money_paid']===false,'One reservation, one test capture after reconciliation');
 co_ok($service->current(hash('sha256','one')),'Repeated confirmation');co_assert($create_count===1&&$capture_count===1,'Confirmation replay cannot duplicate reserve/capture');co_assert(strpos(wp_json_encode($confirmed),'example.invalid')===false,'Guest response excludes stored contact');
 foreach($reservations as &$r)$r['status']='cancelled';unset($r);$c=co_ok($service->current(hash('sha256','one')),'Observe Hostaway cancellation');co_assert($c['state']==='reservation_canceled','Provider cancellation reflected');co_ok($service->reset(hash('sha256','one')),'Reset canceled test');
 $before=$create_count;$b=$start('conflict');$authorize($store->get($b['order_reference']));$scenario='taken';$c=co_ok($service->current(hash('sha256','conflict')),'Taken dates');co_assert($c['state']==='canceled'&&$create_count===$before,'Cross-channel taken dates cancel authorization without reservation');$scenario='normal';
 $b=$start('price');$authorize($store->get($b['order_reference']));$scenario='price-change';$c=co_ok($service->current(hash('sha256','price')),'Changed price');co_assert($c['state']==='canceled'&&$create_count===$before,'Changed provider price cancels before booking');$scenario='normal';
 $b=$start('capture');$authorize($store->get($b['order_reference']));$scenario='capture-timeout';co_assert(is_wp_error($service->current(hash('sha256','capture'))),'Ambiguous capture not success');$cc=$capture_count;$c=co_ok($service->current(hash('sha256','capture')),'Reconcile captured intent');co_assert($c['state']==='confirmed_test'&&$capture_count===$cc,'Capture timeout resolves through GET without another capture');
 $used=$guest;$used['email']='checkout-'.substr(hash('sha256','capture'),0,10).'@example.invalid';co_assert(is_wp_error($service->start($selection,$used,[],hash('sha256','different-browser'))),'Existing guest/payment-profile email rejected before creating test payment');
 foreach($reservations as &$r)$r['status']='cancelled';unset($r);co_ok($service->current(hash('sha256','capture')),'Cancel captured fixture');
 $b=$start('finance',[['id'=>77,'quantity'=>2]]);$authorize($store->get($b['order_reference']));$scenario='finance-missing';$before=$capture_count;co_assert(is_wp_error($service->current(hash('sha256','finance')))&&$capture_count===$before,'Missing reservation finance blocks capture');$scenario='normal';
 $browser=hash('sha256','finance');$row=$store->get($b['order_reference']);$store->lock($row['id']);$before=$create_count;co_assert(is_wp_error($service->current($browser))&&$create_count===$before,'Concurrent fulfillment lock');$store->unlock($row['id']);
 $seal=co_ok(Checkout_Store::seal(['synthetic'=>'private']),'Seal');co_assert(Checkout_Store::open($seal)['synthetic']==='private'&&is_wp_error(Checkout_Store::open(substr($seal,0,-4).'AAAA')),'Authenticated encryption rejects tampering');
 $_COOKIE=[];$req=new WP_REST_Request('POST','/silosuites/v1/checkout/boot');$req->set_header('Origin','https://unrelated.invalid');co_assert(is_wp_error(SiloSuites\Booking\checkout_permission($req)),'Foreign-origin POST denied');$req->set_header('Origin','http://127.0.0.1:4190');$req->set_param('access_code','synthetic-team-access-code');$boot=co_ok(SiloSuites\Booking\checkout_boot($req),'Private team access');co_assert($boot['granted']===true,'Team code grants browser session');
 $req=new WP_REST_Request('POST','/silosuites/v1/checkout/status');$req->set_header('Origin','http://127.0.0.1:4190');$req->set_header('X-SSB-CSRF','wrong');co_assert(is_wp_error(SiloSuites\Booking\checkout_permission($req)),'Invalid guest CSRF denied');$req->set_header('X-SSB-CSRF',$boot['csrf']);co_assert(SiloSuites\Booking\checkout_permission($req)===true,'Valid private guest session accepted');
 $event=['id'=>'evt_synthetic','livemode'=>false,'type'=>'payment_intent.succeeded','data'=>['object'=>['id'=>$row['stripe_id']]]];$raw=wp_json_encode($event);$req=new WP_REST_Request('POST');$req->set_body($raw);$req->set_header('Stripe-Signature','t='.time().',v1='.str_repeat('0',64));co_assert(SiloSuites\Booking\checkout_stripe_webhook($req)->status===400,'Bad webhook signature denied');$stamp=time();$req->set_header('Stripe-Signature','t='.$stamp.',v1='.hash_hmac('sha256',$stamp.'.'.$raw,'whsec_synthetic'));co_assert(SiloSuites\Booking\checkout_stripe_webhook($req)->status===200,'Signed event queued');co_assert(SiloSuites\Booking\checkout_stripe_webhook($req)->status===200,'Duplicate signed event idempotent');
 $req=new WP_REST_Request('POST');$req->set_body(wp_json_encode(['data'=>['id'=>$row['reservation_id']]]));co_assert(SiloSuites\Booking\checkout_hostaway_webhook($req)->status===401,'Unauthenticated provider event denied');$req->set_header('Authorization','Basic '.base64_encode('ss-checkout:synthetic-hostaway-webhook-password'));co_assert(SiloSuites\Booking\checkout_hostaway_webhook($req)->status===200,'Authenticated Hostaway event queued');
 $GLOBALS['wp']->query_vars['rest_route']='/silosuites/v1/checkout/hostaway-webhook';$_SERVER['HTTP_AUTHORIZATION']='Basic '.base64_encode('ss-checkout:synthetic-hostaway-webhook-password');co_assert(apply_filters('rest_authentication_errors',new WP_Error('invalid_username','synthetic'))===null,'Dedicated Basic auth survives WordPress Application Password handling');$GLOBALS['wp']->query_vars['rest_route']='/wp/v2/users';co_assert(is_wp_error(apply_filters('rest_authentication_errors',new WP_Error('invalid_username','synthetic'))),'Webhook auth cannot bypass other WordPress routes');unset($_SERVER['HTTP_AUTHORIZATION']);
 wp_set_current_user(1);ob_start();SiloSuites\Booking\checkout_admin_page();$html=ob_get_clean();co_assert(strpos($html,'sk_test_synthetic')===false&&strpos($html,'synthetic-hostaway-webhook-password')===false&&strpos($html,'checkout-fixture@example.invalid')===false,'Admin rendering does not expose stored keys or guest contact');
 $home=get_option('home');$https=$_SERVER['HTTPS']??null;$_SERVER['HTTPS']='on';update_option('home','https://silosuites.com');co_assert(!SiloSuites\Booking\checkout_test_enabled(),'Production hostname fails closed');update_option('home',$home);if($https===null)unset($_SERVER['HTTPS']);else $_SERVER['HTTPS']=$https;
 echo "PASS: full provider extras/finance, encrypted guest storage, private guest sessions/CSRF, test-only gates, payment and reservation timeout recovery, duplicate/concurrent protection, taken dates, changed totals, capture reconciliation, finance persistence, cancellation observation, signed/replayed webhooks and no live/card-to-Hostaway writes.\n";
}finally{
 remove_filter('pre_http_request',$mock,1);global $wpdb;
 foreach(['ssb_order_','ssb_co_','ssb_night_'] as $prefix){$keys=$wpdb->get_col($wpdb->prepare("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",$wpdb->esc_like($prefix).'%'));foreach($keys as $key)delete_option($key);}
 foreach(get_option('ssb_checkout_order_ids',[]) as $id)wp_clear_scheduled_hook('ssb_checkout_reconcile',[$id]);delete_option('ssb_checkout_registry_lock');
 foreach($original as $name=>$value){if($value===null)delete_option($name);else update_option($name,$value,false);}foreach($env as $name=>$value)putenv($value===false?$name:$name.'='.$value);
}
