<?php
/** Isolated fee-label integration. Synthetic or recorded public pricing only; never transactional. */
if(!defined('WP_CLI')||!WP_CLI||wp_get_environment_type()!=='local'||get_option('siteurl')!=='http://127.0.0.1:4190')throw new RuntimeException('Local QA only');
use SiloSuites\Booking\Checkout_Service;
use SiloSuites\Booking\Hostaway_Client;
function fee_assert($yes,$message){if(!$yes)throw new RuntimeException($message);}
function fee_ok($r){fee_assert(!is_wp_error($r),is_wp_error($r)?$r->get_error_message():'Unexpected error');return $r;}
$names=['ssb_checkout_settings','ssb_property_mapping','ssb_listing_snapshot'];$old=[];foreach($names as $name)$old[$name]=get_option($name,null);
$env=[];foreach(['SILOSUITES_HOSTAWAY_ACCOUNT_ID','SILOSUITES_HOSTAWAY_CLIENT_SECRET','SILOSUITES_STRIPE_TEST_PUBLISHABLE_KEY','SILOSUITES_STRIPE_TEST_SECRET_KEY'] as $name)$env[$name]=getenv($name);
putenv('SILOSUITES_HOSTAWAY_ACCOUNT_ID=999997');putenv('SILOSUITES_HOSTAWAY_CLIENT_SECRET=synthetic-fee-labels');putenv('SILOSUITES_STRIPE_TEST_PUBLISHABLE_KEY=pk_test_synthetic');putenv('SILOSUITES_STRIPE_TEST_SECRET_KEY=sk_test_synthetic');
$selection=['property'=>'silo-2','check_in'=>'2027-01-14','check_out'=>'2027-01-16','guests'=>2];
update_option('ssb_checkout_settings',['enabled'=>true,'team_ack'=>true,'code_hash'=>wp_hash_password('synthetic-fee-label-access'),'code_revision'=>'synthetic-fee-label-revision','property'=>'silo-2','check_in'=>$selection['check_in'],'check_out'=>$selection['check_out']],false);
update_option('ssb_property_mapping',['silo-2'=>'143823'],false);update_option('ssb_listing_snapshot',['listings'=>[['id'=>'143823','personCapacity'=>5,'bedroomsNumber'=>2,'bedsNumber'=>3,'bathroomsNumber'=>1,'currencyCode'=>'USD','minNights'=>1,'maxNights'=>30]]],false);
$fee=function($id,$title,$amount,$quantity=0,$name='otherFees'){return ['id'=>$id,'feeType'=>$name,'feeTitle'=>$title,'feeAppliedPer'=>'reservation','amount'=>$amount,'amountType'=>'flat','isMandatory'=>0,'isQuantitySelectable'=>$quantity];};
$catalog=[$fee(177,'Hot Springs Day pass',69,1),$fee(178,'Mini Photography Session',125),$fee(179,'Silo Suite Black Coffee Mug',10,1),$fee(180,'Silo Suites Canvas Tote Bag',20,1),$fee(181,'Early Check In',25,0,'earlyCheckinFee'),$fee(182,'Late Check Out',25,0,'lateCheckoutFee')];
$line=function($name,$title,$amount,$type='fee'){return ['type'=>$type,'name'=>$name,'title'=>$title,'alias'=>null,'value'=>(float)$amount,'total'=>(float)$amount,'isIncludedInTotalPrice'=>1,'isOverriddenByUser'=>0,'isMandatory'=>1,'isDeleted'=>0,'isQuantitySelectable'=>0];};
$scenario='normal';$recorded=null;$raw=null;$calls=[];
$mock=function($pre,$args,$url)use(&$scenario,&$recorded,&$raw,&$calls,$catalog,$line){
 $calls[]=$url;$reply=function($data,$wrap=true){return ['headers'=>[],'response'=>['code'=>200],'body'=>wp_json_encode($wrap?['status'=>'success','result'=>$data]:$data)];};
 if($url==='https://api.hostaway.com/v1/accessTokens')return $reply(['access_token'=>'synthetic-label-token','expires_in'=>3600],false);
 if($url==='https://api.hostaway.com/v1/listingFeeSettings/143823')return $reply($recorded?$recorded['fees']:array_reverse($catalog));
 if(strpos($url,'https://api.hostaway.com/v1/listings/143823/calendar?')===0){parse_str(parse_url($url,PHP_URL_QUERY),$q);$rows=[];for($d=$q['startDate'];$d<=$q['endDate'];$d=(new DateTimeImmutable($d))->modify('+1 day')->format('Y-m-d'))$rows[]=['date'=>$d,'isAvailable'=>1,'minimumStay'=>1,'maximumStay'=>30,'closedOnArrival'=>0,'closedOnDeparture'=>0];return $reply($rows);}
 if($url==='https://api.hostaway.com/v1/listings/143823/calendar/priceDetails'){
  fee_assert($args['method']==='POST','Calculator operation');
  if($recorded){$raw=$recorded['quote'];return $reply($raw);}
  $request=json_decode($args['body'],true);$lines=[$line('baseRate','Base rate',270,'price'),$line('cleaningFee','Cleaning fee',35)];
  foreach($request['components']??[] as $extra){$f=null;foreach($catalog as $c)if($c['id']===$extra['listingFeeSettingId'])$f=$c;fee_assert($f!==null,'Known synthetic extra');$amount=$scenario==='same-amount'&&in_array($f['id'],[179,180],true)?20:$f['amount'];$c=$line($f['feeType'],$f['feeType']==='otherFees'?'Other fees':($f['feeType']==='earlyCheckinFee'?'Early check-in fee':'Late checkout fee'),$amount*$extra['quantity']);$c['value']=(float)$amount;$c['listingFeeSettingId']=$f['id'];$c['quantity']=$extra['quantity'];$c['isMandatory']=0;$c['isQuantitySelectable']=$f['isQuantitySelectable'];$lines[]=$c;}
  if($scenario==='unknown-id'){$c=$line('otherFees','Other fees',20);$c['listingFeeSettingId']=999;$lines[]=$c;}
  if($scenario==='no-id')$lines[]=$line('otherFees','Other fees',20);
  if($scenario==='reversed')$lines=array_reverse($lines);
  if($scenario==='clear-title')foreach($lines as &$c)if(($c['listingFeeSettingId']??null)===177)$c['title']='Hostaway-specific pass description';unset($c);
  $lines[]=$line('occupancyTax','Occupancy tax',37.8,'tax');$raw=['totalPrice'=>array_sum(array_column($lines,'total')),'components'=>$lines];return $reply($raw);
 }
 throw new RuntimeException('Blocked non-pricing operation');
};
add_filter('pre_http_request',$mock,1,3);
try{
 $service=new Checkout_Service();$selected=[['id'=>177,'quantity'=>10],['id'=>178,'quantity'=>1],['id'=>179,'quantity'=>1],['id'=>180,'quantity'=>1],['id'=>181,'quantity'=>1],['id'=>182,'quantity'=>1]];
 foreach(['normal','same-amount','reversed'] as $scenario){
  $priced=fee_ok($service->quote($selection,$selected));$q=$priced['quote'];$titles=array_column($q['components'],'title');
  foreach(['Hot Springs Day pass','Mini Photography Session','Silo Suite Black Coffee Mug','Silo Suites Canvas Tote Bag','Base rate','Early check-in fee','Late checkout fee','Cleaning fee','Occupancy tax'] as $title)fee_assert(in_array($title,$titles,true),'Specific fee label: '.$title);
  fee_assert(!in_array('Other fees',$titles,true),'All four identified custom fees labeled');
  if($scenario==='normal'){$public=$priced;unset($public['quote']['finance_components']);$public['mode']='test';$public['component_fee_ids']=array_map(function($r){return $r['listingFeeSettingId']??null;},$q['finance_components']);file_put_contents('/Users/mac/Pictures/projects/silosuites/test-results/checkout-fee-labels.json',wp_json_encode($public));}
  fee_assert($q['total']===$raw['totalPrice'],'Provider total unchanged');
  foreach($q['components'] as $i=>$c)fee_assert($c['total']===(float)$raw['components'][$i]['total'],'Each amount unchanged');
  $payload=[];foreach($selected as $item){foreach($catalog as $c)if($c['id']===$item['id'])$payload[]=['listingFeeSettingId'=>$item['id'],'name'=>$c['feeType'],'quantity'=>$item['quantity']];}
  $baseline=fee_ok((new Hostaway_Client())->price_details('143823',$selection['check_in'],$selection['check_out'],2,true,$payload,true));fee_assert($q['finance_components']===$baseline['finance_components'],'Reservation finance data untouched');
 }
 $scenario='normal';$empty=fee_ok($service->quote($selection));fee_assert(count($empty['quote']['components'])===3,'Deselected extras disappear');
 foreach(['unknown-id','no-id'] as $scenario){$q=fee_ok($service->quote($selection,[]))['quote'];fee_assert(in_array('Other fees',array_column($q['components'],'title'),true),'Unmatched fees are never guessed from price');}
 $scenario='clear-title';$q=fee_ok($service->quote($selection,$selected))['quote'];fee_assert(in_array('Hostaway-specific pass description',array_column($q['components'],'title'),true),'Already descriptive titles preserved');
 $scenario='normal';$priced=fee_ok($service->quote($selection,$selected));$stored=$priced;foreach($stored['quote']['components'] as $i=>&$c)$c['title']=$stored['quote']['finance_components'][$i]['title'];unset($c);
 $view=new ReflectionMethod(Checkout_Service::class,'view');$view->setAccessible(true);
 $row=['status'=>'requires_payment_method','id'=>str_repeat('a',32),'selection'=>$selection,'amount_minor'=>(int)round($stored['quote']['total']*100),'reservation_id'=>'','private'=>SiloSuites\Booking\Checkout_Store::seal(['priced'=>$stored])];
 $display=fee_ok($view->invoke($service,$row));fee_assert(in_array('Mini Photography Session',array_column($display['quote']['components'],'title'),true),'Existing generic saved order is labeled');fee_assert(!isset($display['quote']['finance_components']),'Private finance details do not leave view');
 $path='/Users/mac/Pictures/projects/silosuites/.secrets/checkout-fee-label-proof.json';if(is_file($path)){
  $recorded=json_decode(file_get_contents($path),true);$verified=fee_ok($service->quote($selection,array_map(function($r){return ['id'=>$r['listingFeeSettingId'],'quantity'=>$r['quantity']];},$recorded['selected'])));$q=$verified['quote'];$count=0;
  foreach($recorded['quote']['components'] as $i=>$c)if($c['name']==='otherFees'&&$c['isIncludedInTotalPrice']&&!$c['isDeleted']){foreach($recorded['fees'] as $f)if((int)$f['id']===(int)$c['listingFeeSettingId'])fee_assert($q['components'][$i]['title']===$f['feeTitle'],'Actual provider catalogue label');++$count;}
  fee_assert($count>0&&$q['total']===(float)$recorded['quote']['totalPrice'],'Recorded provider quote and custom fee labels');echo 'PASS: actual read-only provider pricing replay, '.$count." correctly named custom fees.\n";
 }
 foreach($calls as $url)fee_assert(strpos($url,'/reservations')===false&&strpos($url,'api.stripe.com')===false,'No reservation or payment operations');
 echo "PASS: exact-ID fee labels, multiple generic rows and equal amounts, provider order changes, existing descriptive labels, unknown/missing IDs, removed extras, saved-order labels and unchanged provider amounts/finance.\n";
}finally{remove_filter('pre_http_request',$mock,1);foreach($old as $name=>$v){if($v===null)delete_option($name);else update_option($name,$v,false);}foreach($env as $name=>$v)putenv($v===false?$name:$name.'='.$v);}
