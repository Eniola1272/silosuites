<?php
/** Synthetic Stripe responses only; never reads private keys or calls a provider. */
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type()!=='local' || get_option('siteurl')!=='http://127.0.0.1:4190') throw new RuntimeException('Isolated local QA only');
function ssb_pay_assert($value,$label) {if (!$value) throw new RuntimeException($label);}
use SiloSuites\Booking\Stripe_Test_Client;
$env=[];foreach (['SILOSUITES_STRIPE_TEST_ENABLED','SILOSUITES_STRIPE_TEST_PUBLISHABLE_KEY','SILOSUITES_STRIPE_TEST_SECRET_KEY'] as $name)$env[$name]=getenv($name);
putenv('SILOSUITES_STRIPE_TEST_ENABLED=1');putenv('SILOSUITES_STRIPE_TEST_PUBLISHABLE_KEY=pk_test_fixture');putenv('SILOSUITES_STRIPE_TEST_SECRET_KEY=sk_test_fixture');
wp_set_current_user(1);$client=new Stripe_Test_Client();$key='ssb_stripe_test_'.hash_hmac('sha256','1|'.$client->namespace_key(),wp_salt('nonce'));
$saved=get_option($key,null);delete_option($key);delete_option($key.'_lock');
$calls=[];$intents=[];$idempotency=[];$scenario='normal';
$mock=function($pre,$args,$url)use(&$calls,&$intents,&$idempotency,&$scenario){
 $calls[]=[$args['method'],$url];
 ssb_pay_assert(strpos($url,'https://api.stripe.com/v1/payment_intents')===0,'Only Stripe test intents allowed; no Hostaway writes');
 ssb_pay_assert($args['headers']['Authorization']==='Bearer sk_test_fixture','Synthetic key only');
 ssb_pay_assert($args['redirection']===0 && $args['sslverify']===true && $args['limit_response_size']===262145,'Bounded TLS request');
 ssb_pay_assert($args['headers']['Stripe-Version']===Stripe_Test_Client::API_VERSION,'Pinned Stripe version');
 $reply=function($data,$code=200){return ['headers'=>[],'body'=>wp_json_encode($data),'response'=>['code'=>$code,'message'=>'fixture']];};
 if($scenario==='http')return $reply(['error'=>['message'=>'sensitive fixture provider error']],429);
 if($args['method']==='POST' && substr($url,-16)==='/payment_intents'){
  parse_str($args['body'],$body);ssb_pay_assert($body['amount']==='100' && $body['currency']==='usd' && $body['capture_method']==='manual' && $body['allowed_payment_method_types']===['card'],'Fixed test amount and manual authorization only');
  $idem=$args['headers']['Idempotency-Key'];$id=$idempotency[$idem]??'pi_fixture'.(count($intents)+1);$idempotency[$idem]=$id;
  $intents[$id]=$intents[$id]??['id'=>$id,'object'=>'payment_intent','amount'=>100,'currency'=>'usd','capture_method'=>'manual','livemode'=>false,'metadata'=>$body['metadata'],'status'=>'requires_payment_method','client_secret'=>$id.'_secret_fixture'];
  if($scenario==='timeout'){$scenario='normal';return new WP_Error('timeout','sensitive fixture timeout');}
 }else{
  preg_match('~/payment_intents/(pi_[A-Za-z0-9]+)(/cancel)?$~',$url,$m);$id=$m[1];
  ssb_pay_assert(isset($intents[$id]),'Known owned intent only');
  if(!empty($m[2]))$intents[$id]['status']='canceled';
 }
 $data=$intents[$id];
 if($scenario==='live')$data['livemode']=true;
 if($scenario==='wrong-total')$data['amount']=10000;
 if($scenario==='wrong-owner')$data['metadata']['ssb_test_reference']='another-reference';
 return $reply($data);
};
$call=function($operation,$nonce=null){$r=new WP_REST_Request('POST','/silosuites/v1/stripe-test');$r->set_header('X-WP-Nonce',$nonce??wp_create_nonce('wp_rest'));$r->set_param('operation',$operation);$r->set_param('amount',999999);return SiloSuites\Booking\stripe_test_action($r);};
add_filter('pre_http_request',$mock,10,3);
try {
 ssb_pay_assert($client->configured(),'Test keys accepted');
 putenv('SILOSUITES_STRIPE_TEST_SECRET_KEY=sk_live_fixture');ssb_pay_assert(!(new Stripe_Test_Client())->configured(),'Live key rejected');putenv('SILOSUITES_STRIPE_TEST_SECRET_KEY=sk_test_fixture');
 putenv('SILOSUITES_STRIPE_TEST_ENABLED=0');ssb_pay_assert(is_wp_error($call('start')) && count($calls)===0,'Disabled before network');putenv('SILOSUITES_STRIPE_TEST_ENABLED=1');
 ssb_pay_assert(is_wp_error($call('start','invalid')) && count($calls)===0,'Bad nonce blocked');wp_set_current_user(0);ssb_pay_assert(is_wp_error($call('start')) && count($calls)===0,'Anonymous denied');wp_set_current_user(1);
 $scenario='timeout';$result=$call('start');ssb_pay_assert($result->status===400,'Ambiguous timeout not shown as success');$record=get_option($key);ssb_pay_assert($record['status']==='creating' && !$record['intent_id'],'Reference persisted before network');
 $result=$call('start');$data=$result->get_data();ssb_pay_assert($data['mode']==='test' && count($intents)===1 && $data['reservation_created']===false,'Timeout retry reuses Stripe idempotency key');
 $id=get_option($key)['intent_id'];$before=count($calls);$call('start');ssb_pay_assert(count($intents)===1 && $calls[$before][0]==='GET','Double submit resumes existing intent');
 ssb_pay_assert(strpos(wp_json_encode(get_option($key)),'secret')===false,'No client or API secret persisted');
 $result=$call('reset');ssb_pay_assert($result->status===400,'Cannot reset an uncanceled payment');
 $intents[$id]['status']='requires_capture';$intents[$id]['amount_capturable']=100;$data=$call('status')->get_data();ssb_pay_assert($data['payment_status']==='requires_capture' && $data['captured']===false && !isset($data['client_secret']),'Server verifies authorization; status does not expose client secret');
 foreach(['live','wrong-total','wrong-owner','http'] as $scenario){$result=$call('status');ssb_pay_assert($result->status===400,'Reject '.$scenario);ssb_pay_assert(strpos(wp_json_encode($result->get_data()),'sensitive')===false,'Provider errors redacted');}
 $scenario='normal';add_option($key.'_lock','fixture','',false);$before=count($calls);ssb_pay_assert($call('start')->status===400 && count($calls)===$before,'Concurrent request rejected before network');delete_option($key.'_lock');
 $data=$call('cancel')->get_data();ssb_pay_assert($data['payment_status']==='canceled','Cancellation verified');$before=count($intents);$call('cancel');ssb_pay_assert(count($intents)===$before,'Repeated cancel cannot create another intent');
 ssb_pay_assert($call('reset')->get_data()['payment_status']==='reset' && !get_option($key),'Only verified canceled tests can reset');
 add_option($key,['reference'=>str_repeat('a',64),'created_epoch'=>time()-24*HOUR_IN_SECONDS,'intent_id'=>'','status'=>'creating'],'',false);$before=count($calls);ssb_pay_assert($call('start')->status===400 && count($calls)===$before,'Old ambiguous create cannot outlive idempotency retention');
 echo "PASS: test-only credentials, access/nonce boundaries, fixed authorization amount, no capture/Hostaway calls, ambiguity recovery, duplicate/concurrent protection, owned response validation, redaction and cleanup.\n";
}finally{
 remove_filter('pre_http_request',$mock,10);delete_option($key);delete_option($key.'_lock');if($saved!==null)update_option($key,$saved,false);
 foreach($env as $name=>$value)putenv($value===false?$name:$name.'='.$value);wp_set_current_user(1);
}
