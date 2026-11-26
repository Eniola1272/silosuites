<?php
/** Read-only real-account proof through the actual WordPress plugin. Local QA only. */
if(!defined('WP_CLI')||wp_get_environment_type()!=='local'||get_option('siteurl')!=='http://127.0.0.1:4190')throw new Exception('Isolated local QA only.');
$keys=['ssb_listing_snapshot','ssb_property_mapping','ssb_last_check'];$old=[];foreach($keys as $key)$old[$key]=get_option($key,null);
$oldAccount=getenv('SILOSUITES_HOSTAWAY_ACCOUNT_ID');$oldSecret=getenv('SILOSUITES_HOSTAWAY_CLIENT_SECRET');$tokenKey=null;$success=false;
try{
 $dir=dirname(__DIR__).'/.secrets';$file=$dir.'/hostaway.json';
 if(is_link($dir)||is_link($file)||(fileperms($dir)&0077)||(fileperms($file)&0077))throw new Exception('Private permissions');
 $private=json_decode(file_get_contents($file),true);if(!is_array($private)||empty($private['account_id'])||empty($private['client_secret']))throw new Exception('Private configuration');
 putenv('SILOSUITES_HOSTAWAY_ACCOUNT_ID='.$private['account_id']);putenv('SILOSUITES_HOSTAWAY_CLIENT_SECRET='.$private['client_secret']);unset($private);
 $GLOBALS['ssc_real_read_proof']=true;wp_set_current_user(1);
 add_filter('pre_http_request',function($pre,$args,$url){
  if(strpos($url,'https://api.hostaway.com/')!==0)return $pre;
  $path=wp_parse_url($url,PHP_URL_PATH);$method=$args['method'];
  $allowed=($method==='POST'&&($path==='/v1/accessTokens'||preg_match('#^/v1/listings/[0-9]+/calendar/priceDetails$#',$path)))||($method==='GET'&&($path==='/v1/listings'||$path==='/v1/reviews'||preg_match('#^/v1/listings/[0-9]+/calendar$#',$path)));
  return $allowed?$pre:new WP_Error('qa_readonly','Non-browsing operation blocked.');
 },1000,3);
 $client=new \SiloSuites\Booking\Hostaway_Client();$tokenKey=$client->cache_namespace();delete_transient('ssb_discovery_cooldown');$rows=\SiloSuites\Booking\refresh_metadata();if(is_wp_error($rows))throw new Exception('Metadata check');
 $map=['silo-1'=>'143824','silo-2'=>'143823','silo-3'=>'143826','silo-4'=>'143825','dairy'=>'603415'];if(is_wp_error(\SiloSuites\Booking\save_mapping($map)))throw new Exception('Mapping check');
 $service=new \SiloSuites\Booking\Availability_Service();$reviews=new \SiloSuites\Booking\Review_Service();$today=$service->get_today_in_utah();$until=(new DateTimeImmutable($today))->modify('+60 days')->format('Y-m-d');$report=[];
 foreach($map as $slug=>$listing){
  $calendar=$service->calendar_range($slug,$today,$until);if(is_wp_error($calendar))throw new Exception('Calendar check');$days=$calendar['days'];$candidate=null;
  foreach($days as $i=>$row){
   $n=max(2,(int)$row['minimum_stay']);if($n>14||!$row['available']||$row['closed_arrival']||!isset($days[$i+$n])||$days[$i+$n]['closed_departure'])continue;
   $open=true;for($j=0;$j<$n;$j++)if(!$days[$i+$j]['available'])$open=false;
   if($open){$candidate=[$row['date'],$days[$i+$n]['date']];break;}
  }
  $quoteStatus='No eligible candidate within the bounded calendar window';
  if($candidate){$quote=$service->generate_quote($slug,$candidate[0],$candidate[1],2,true);if(is_wp_error($quote))throw new Exception('Quote check');if($quote['holds_inventory']||$quote['checkout_enabled']||$quote['total']<=0)throw new Exception('Browsing-only contract');$quoteStatus='Provider-calculated quote validated';}
  $public=$reviews->get($slug);if(is_wp_error($public))throw new Exception('Review check');
  $report[$slug]=['calendar_days'=>count($days),'quote'=>$quoteStatus,'eligible_review_count'=>$public['count'],'inventory_held'=>false,'payment_enabled'=>false];
 }
 echo wp_json_encode(['verified_at_utc'=>gmdate('c'),'scope'=>'Actual WordPress/PHP plugin with real Hostaway metadata/calendar/price/review requests; no reservation, payment, guest or messaging operations','properties'=>$report],JSON_PRETTY_PRINT).PHP_EOL;$success=true;
}catch(Throwable $e){fwrite(STDERR,"Real-account browsing proof stopped. Credentials and provider payloads suppressed.\n");}
finally{
 if($tokenKey)delete_transient($tokenKey);$GLOBALS['ssc_real_read_proof']=false;
 putenv('SILOSUITES_HOSTAWAY_ACCOUNT_ID'.($oldAccount!==false?'='.$oldAccount:''));putenv('SILOSUITES_HOSTAWAY_CLIENT_SECRET'.($oldSecret!==false?'='.$oldSecret:''));
 foreach($old as $key=>$value){if($value===null)delete_option($key);else update_option($key,$value,false);}
}
if(!$success)exit(1);
