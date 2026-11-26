<?php
/** Synthetic provider fixture. This file must never be installed on staging or bundled. */
if(wp_get_environment_type()!=='local'||get_option('siteurl')!=='http://127.0.0.1:4190')return;
putenv('SILOSUITES_HOSTAWAY_ACCOUNT_ID=999998');putenv('SILOSUITES_HOSTAWAY_CLIENT_SECRET=synthetic-staging-qa');
function ssc_fixture_http($pre,$args,$url){
 if(!empty($GLOBALS['ssc_real_read_proof']))return $pre;
 if(strpos($url,'https://api.hostaway.com/v1/')!==0)return $pre;
 $json=function($data,$code=200){return ['headers'=>[],'response'=>['code'=>$code],'body'=>wp_json_encode($data)];};
 if(strpos($url,'/accessTokens')!==false)return $json(['access_token'=>'synthetic-token','expires_in'=>3600]);
 $ids=['143824'=>['Silo Suite 1',4,1,2],'143823'=>['Silo Suite 2',5,2,3],'143826'=>['Silo Suite 3',5,2,3],'143825'=>['Silo Suite 4',4,1,2],'603415'=>['The Dairy Suite',4,1,2]];
 if(strpos($url,'/listings?')!==false){$rows=[];foreach($ids as $id=>$r)$rows[]=['id'=>$id,'name'=>$r[0],'personCapacity'=>$r[1],'bedroomsNumber'=>$r[2],'bedsNumber'=>$r[3],'bathroomsNumber'=>1,'currencyCode'=>'USD','minNights'=>1,'maxNights'=>27];return $json(['status'=>'success','result'=>$rows]);}
 if(preg_match('#/listings/[0-9]+/calendar\?#',$url)){
  parse_str(wp_parse_url($url,PHP_URL_QUERY),$q);$rows=[];$today=(new DateTimeImmutable('now',new DateTimeZone('America/Denver')))->format('Y-m-d');$blocked=(new DateTimeImmutable($today))->modify('+10 days')->format('Y-m-d');
  for($d=$q['startDate'];$d<=$q['endDate'];$d=(new DateTimeImmutable($d))->modify('+1 day')->format('Y-m-d'))$rows[]=['date'=>$d,'isAvailable'=>$d===$blocked?0:1,'minimumStay'=>1,'maximumStay'=>27,'closedOnArrival'=>0,'closedOnDeparture'=>0];
  return $json(['status'=>'success','result'=>$rows]);
 }
 if(preg_match('#/listings/[0-9]+/calendar/priceDetails$#',$url)){
  $body=json_decode($args['body'],true);if($args['method']!=='POST'||($body['version']??0)!==2)throw new Exception('Unexpected price calculation request');
  return $json(['status'=>'success','result'=>['totalPrice'=>365.6,'components'=>[['type'=>'accommodation','name'=>'baseRate','title'=>'Base rate','total'=>290,'isIncludedInTotalPrice'=>1],['type'=>'fee','name'=>'cleaningFee','title'=>'Cleaning fee','total'=>35,'isIncludedInTotalPrice'=>1],['type'=>'tax','name'=>'occupancyTax','title'=>'Tax','total'=>40.6,'isIncludedInTotalPrice'=>1]]]]);
 }
 if(strpos($url,'/reviews?')!==false){parse_str(wp_parse_url($url,PHP_URL_QUERY),$q);$id=$q['listingMapIds'][0];$rows=$id==='603415'?[]:[['id'=>100,'listingMapId'=>$id,'type'=>'guest-to-host','status'=>'published','bookingEngineVisibility'=>1,'isHidden'=>0,'isCancelled'=>0,'channelId'=>2002,'publicReview'=>'Synthetic staging integration review only.','rating'=>10,'submittedAt'=>'2026-11-01 12:00:00']];return $json(['status'=>'success','result'=>$rows]);}
 throw new Exception('Blocked non-browsing provider operation in isolated test.');
}
add_filter('pre_http_request','ssc_fixture_http',999,3);
