<?php
namespace SiloSuites\Booking;
defined('ABSPATH')||exit;

function checkout_settings(){ $s=get_option('ssb_checkout_settings',[]);return is_array($s)?$s:[]; }
function checkout_credentials(){
    $stored=get_option('ssb_checkout_credentials','');$keys=$stored?Checkout_Store::open($stored):[];if(is_wp_error($keys))return [];
    foreach(['publishable_key'=>'SILOSUITES_STRIPE_TEST_PUBLISHABLE_KEY','secret_key'=>'SILOSUITES_STRIPE_TEST_SECRET_KEY','webhook_secret'=>'SILOSUITES_STRIPE_TEST_WEBHOOK_SECRET'] as $field=>$name){$value=defined($name)?constant($name):getenv($name);if(is_string($value)&&$value!=='')$keys[$field]=$value;}
    return $keys;
}
function checkout_safe_environment(){
    $host=wp_parse_url(home_url(),PHP_URL_HOST);$local=wp_get_environment_type()==='local'&&in_array($host,['127.0.0.1','localhost','[::1]'],true);
    // The explicitly supplied staging hostname is accepted even if the host leaves WP's environment unset.
    return $local || (is_ssl() && (wp_get_environment_type()==='staging'||$host==='darkseagreen-butterfly-103736.hostingersite.com'));
}
function checkout_test_enabled(){
    $s=checkout_settings();return checkout_safe_environment()&&!empty($s['enabled'])&&!empty($s['team_ack'])&&!empty($s['code_hash'])&&isset(properties()[$s['property']??''])&&(new Checkout_Stripe())->configured()&&(new Hostaway_Client())->configured()&&function_exists('openssl_encrypt');
}
function checkout_origin_allowed($request){
    $u=wp_parse_url(home_url());$origin=($u['scheme']??'https').'://'.($u['host']??'').(isset($u['port'])?':'.$u['port']:'');
    return $request->get_header('Origin')===$origin;
}
function checkout_browser($create=false){
    $value=$_COOKIE['ssb_checkout_browser']??'';
    if(!is_string($value)||!preg_match('/^[a-f0-9]{64}$/D',$value)){
        if(!$create)return null;
        $value=bin2hex(random_bytes(32));setcookie('ssb_checkout_browser',$value,['expires'=>time()+2*HOUR_IN_SECONDS,'path'=>'/','secure'=>is_ssl(),'httponly'=>true,'samesite'=>'Strict']);$_COOKIE['ssb_checkout_browser']=$value;
    }
    return ['hash'=>hash_hmac('sha256',$value,wp_salt('nonce')),'csrf'=>hash_hmac('sha256','csrf|'.$value,wp_salt('nonce'))];
}
function checkout_granted($browser){$grant=get_transient('ssb_co_grant_'.$browser['hash']);$s=checkout_settings();return is_array($grant)&&($grant['revision']??'')===($s['code_revision']??null)&&($grant['expires']??0)>time();}
function checkout_permission($request){
    if(!checkout_safe_environment()||!checkout_origin_allowed($request))return new \WP_Error('ssb_checkout_origin','This test checkout accepts same-site requests on private staging only.',['status'=>403]);
    if(substr($request->get_route(),-5)==='/boot')return true;
    $b=checkout_browser();if(!$b||!hash_equals($b['csrf'],(string)$request->get_header('X-SSB-CSRF'))||!checkout_granted($b))return new \WP_Error('ssb_checkout_session','Open the team test checkout and enter the access code again.',['status'=>403]);
    return true;
}
function checkout_boot($request){
    $b=checkout_browser(true);$s=checkout_settings();
    if(!checkout_test_enabled())return new \WP_Error('ssb_checkout_disabled','Guest test checkout is not configured yet.',['status'=>403]);
    $code=$request->get_param('access_code');
    if(is_string($code)&&$code!==''){
        $key='ssb_co_access_'.hash_hmac('sha256',$_SERVER['REMOTE_ADDR']??'unknown',wp_salt('nonce'));$n=(int)get_transient($key);
        if($n>=8)return new \WP_Error('ssb_rate_access','Too many access attempts. Wait 15 minutes.',['status'=>429]);
        if(strlen($code)>128||!wp_check_password($code,$s['code_hash'])){set_transient($key,$n+1,15*MINUTE_IN_SECONDS);return new \WP_Error('ssb_checkout_code','The team access code was not accepted.',['status'=>403]);}
        delete_transient($key);
        set_transient('ssb_co_grant_'.$b['hash'],['revision'=>$s['code_revision'],'expires'=>time()+2*HOUR_IN_SECONDS],2*HOUR_IN_SECONDS);
    }
    $granted=checkout_granted($b);
    return ['mode'=>'test','csrf'=>$b['csrf'],'granted'=>$granted,'fixture'=>$granted?['property'=>$s['property'],'property_name'=>properties()[$s['property']],'check_in'=>$s['check_in'],'check_out'=>$s['check_out']]:null];
}
function checkout_api($request){
    $permission=checkout_permission($request);if(is_wp_error($permission))return $permission;
    if(strlen($request->get_body())>16384)return public_response(new \WP_Error('ssb_checkout_size','Checkout request is too large.'));
    $budget=public_budget();if(is_wp_error($budget))return public_response($budget);
    $action=basename($request->get_route());if($action==='boot')return public_response(checkout_boot($request));
    $browser=checkout_browser();$service=new Checkout_Service();
    if($action==='quote'){
        $result=$service->quote($request->get_param('selection'),$request->get_param('extras')??[]);
        if(!is_wp_error($result)){unset($result['quote']['finance_components']);$result=['mode'=>'test','quote'=>$result['quote'],'fees'=>$result['fees']];}
    }elseif($action==='start')$result=$service->start($request->get_param('selection'),$request->get_param('guest'),$request->get_param('extras')??[],$browser['hash']);
    elseif($action==='status')$result=$service->current($browser['hash'],true);
    elseif($action==='cancel')$result=$service->cancel($browser['hash']);
    elseif($action==='reset'){$reset=$service->reset($browser['hash']);$result=is_wp_error($reset)?$reset:['mode'=>'test','state'=>'empty'];}
    else $result=new \WP_Error('ssb_checkout_action','Unsupported checkout action.');
    return public_response($result);
}
add_action('rest_api_init',function(){
    foreach(['boot','quote','start','status','cancel','reset'] as $action)register_rest_route('silosuites/v1','/checkout/'.$action,['methods'=>'POST','permission_callback'=>__NAMESPACE__.'\\checkout_permission','callback'=>__NAMESPACE__.'\\checkout_api']);
    register_rest_route('silosuites/v1','/checkout/stripe-webhook',['methods'=>'POST','permission_callback'=>'__return_true','callback'=>__NAMESPACE__.'\\checkout_stripe_webhook']);
    register_rest_route('silosuites/v1','/checkout/hostaway-webhook',['methods'=>'POST','permission_callback'=>'__return_true','callback'=>__NAMESPACE__.'\\checkout_hostaway_webhook']);
});

function checkout_queue($event,$id){
    $key='ssb_co_event_'.hash('sha256',$event);if(get_transient($key))return true;
    $scheduled=wp_schedule_single_event(time()+1,'ssb_checkout_reconcile',[$id],true);if(is_wp_error($scheduled)||($scheduled!==true&&!wp_next_scheduled('ssb_checkout_reconcile',[$id])))return false;
    set_transient($key,1,2*DAY_IN_SECONDS);return true;
}
function checkout_note_hook($name){if(in_array($name,['stripe','hostaway'],true))update_option('ssb_checkout_hook_'.$name,gmdate('c'),false);}
function checkout_stripe_webhook($request){
    $raw=$request->get_body();$secret=(new Checkout_Stripe())->webhook_secret();$header=$request->get_header('Stripe-Signature');
    if(!checkout_safe_environment()||!preg_match('/^whsec_[A-Za-z0-9]+$/D',$secret)||strlen($raw)>1048576||strlen($header)>4096)return new \WP_REST_Response(['accepted'=>false],400);
    $timestamp=null;$signatures=[];foreach(explode(',',$header) as $part){$p=explode('=',$part,2);if(count($p)!==2)continue;if($p[0]==='t'&&ctype_digit($p[1]))$timestamp=(int)$p[1];if($p[0]==='v1'&&preg_match('/^[a-f0-9]{64}$/D',$p[1]))$signatures[]=$p[1];}
    if(!$timestamp||abs(time()-$timestamp)>300)return new \WP_REST_Response(['accepted'=>false],400);
    $expected=hash_hmac('sha256',$timestamp.'.'.$raw,$secret);$valid=false;foreach($signatures as $sig)if(hash_equals($expected,$sig))$valid=true;
    if(!$valid)return new \WP_REST_Response(['accepted'=>false],400);
    $e=json_decode($raw,true);if(!is_array($e)||($e['livemode']??null)!==false||!preg_match('/^evt_[A-Za-z0-9]+$/D',$e['id']??''))return new \WP_REST_Response(['accepted'=>false],400);
    checkout_note_hook('stripe');
    $pid=$e['data']['object']['id']??'';$store=new Checkout_Store();$id=is_string($pid)?$store->indexed('stripe',$pid):'';
    if(!$id){$candidate=$e['data']['object']['metadata']['ssb_order']??'';$row=is_string($candidate)?$store->get($candidate):null;if(is_array($row)&&$row['mode']==='test')$id=$candidate;}
    if(!$id)return new \WP_REST_Response(['accepted'=>true],200);
    return new \WP_REST_Response(['accepted'=>checkout_queue('stripe|'.$e['id'],$id)],get_transient('ssb_co_event_'.hash('sha256','stripe|'.$e['id']))?200:503);
}
function checkout_hostaway_authenticated($header){
    $keys=checkout_credentials();$secret=$keys['hostaway_webhook_secret']??'';
    if($header==='')$header=$_SERVER['HTTP_AUTHORIZATION']??$_SERVER['REDIRECT_HTTP_AUTHORIZATION']??'';
    if($header===''&&isset($_SERVER['PHP_AUTH_USER'],$_SERVER['PHP_AUTH_PW']))$header='Basic '.base64_encode($_SERVER['PHP_AUTH_USER'].':'.$_SERVER['PHP_AUTH_PW']);
    $decoded=is_string($header)&&strpos($header,'Basic ')===0?base64_decode(substr($header,6),true):false;
    return checkout_safe_environment()&&strlen($secret)>=24&&is_string($decoded)&&hash_equals('ss-checkout:'.$secret,$decoded);
}
// WordPress Application Password auth must not interpret Hostaway's dedicated Basic credentials.
add_filter('rest_authentication_errors',function($error){
    $route=$GLOBALS['wp']->query_vars['rest_route']??($_GET['rest_route']??'');
    if($route!=='/silosuites/v1/checkout/hostaway-webhook')return $error;
    $header=$_SERVER['HTTP_AUTHORIZATION']??$_SERVER['REDIRECT_HTTP_AUTHORIZATION']??'';
    if($header===''&&isset($_SERVER['PHP_AUTH_USER'],$_SERVER['PHP_AUTH_PW']))$header='Basic '.base64_encode($_SERVER['PHP_AUTH_USER'].':'.$_SERVER['PHP_AUTH_PW']);
    return checkout_hostaway_authenticated($header)?null:$error;
},100);
function checkout_hostaway_webhook($request){
    if(!checkout_hostaway_authenticated($request->get_header('Authorization'))||strlen($request->get_body())>1048576)return new \WP_REST_Response(['accepted'=>false],401);
    $e=json_decode($request->get_body(),true);if(!is_array($e))return new \WP_REST_Response(['accepted'=>false],400);
    checkout_note_hook('hostaway');
    $reservation=$e['data']['reservation']['id']??$e['data']['id']??$e['reservation']['id']??$e['data']['reservationId']??$e['reservationId']??$e['Reservation']['id']??$e['data']['Reservation']['id']??null;
    $id=is_scalar($reservation)?(new Checkout_Store())->indexed('hostaway',(string)$reservation):'';
    if(!$id){$source=$e['data']['reservation']['source']??$e['data']['source']??$e['reservation']['source']??$e['Reservation']['source']??$e['data']['Reservation']['source']??'';if(is_string($source)&&preg_match('/^sswp-test-([a-f0-9]{32})$/D',$source,$m)){ $row=(new Checkout_Store())->get($m[1]);if(is_array($row)&&$row['reference']===$source)$id=$m[1];}}
    if(!$id)return new \WP_REST_Response(['accepted'=>true],200);
    $queued=checkout_queue('hostaway|'.hash('sha256',$request->get_body()),$id);return new \WP_REST_Response(['accepted'=>$queued],$queued?200:503);
}
add_action('ssb_checkout_reconcile',function($id){(new Checkout_Service())->resume($id);});
add_filter('cron_schedules',function($s){$s['ssb_checkout_minute']=['interval'=>60,'display'=>'Silo Suites test checkout reconciliation'];return $s;});
add_action('init',function(){if(checkout_test_enabled()&&!wp_next_scheduled('ssb_checkout_sweep'))wp_schedule_event(time()+60,'ssb_checkout_minute','ssb_checkout_sweep');});
add_action('ssb_checkout_sweep',function(){
    if(!checkout_safe_environment())return;update_option('ssb_checkout_last_sweep',gmdate('c'),false);$store=new Checkout_Store();$rows=[];foreach(get_option('ssb_checkout_order_ids',[]) as $id){$r=$store->get($id);if(is_array($r)&&$r['created_at']>time()-30*DAY_IN_SECONDS&&!in_array($r['status'],['canceled','reservation_canceled'],true))$rows[]=$r;}
    usort($rows,function($a,$b){return ($a['updated_at']??0)<=>($b['updated_at']??0);});foreach(array_slice($rows,0,3) as $r)(new Checkout_Service())->resume($r['id']);
});
register_deactivation_hook(dirname(__DIR__).'/silosuites-booking.php',function(){
    wp_clear_scheduled_hook('ssb_checkout_sweep');foreach(get_option('ssb_checkout_order_ids',[]) as $id)wp_clear_scheduled_hook('ssb_checkout_reconcile',[$id]);
});

add_action('admin_menu',function(){add_management_page('Silo Suites guest checkout','Silo Suites guest checkout','manage_options','silosuites-guest-checkout',__NAMESPACE__.'\\checkout_admin_page');});
add_action('admin_enqueue_scripts',function($hook){if($hook==='tools_page_silosuites-guest-checkout'&&current_user_can('manage_options'))wp_enqueue_script('silosuites-checkout-admin',plugins_url('assets/checkout-admin.js',dirname(__DIR__).'/silosuites-booking.php'),[],VERSION,true);});
add_action('admin_post_ssb_checkout_save',function(){
    if(!current_user_can('manage_options'))wp_die('Administrator access required.','',['response'=>403]);check_admin_referer('ssb_checkout_save');
    $old=checkout_settings();$keys=checkout_credentials();$error='';
    foreach(['publishable_key','secret_key','webhook_secret','hostaway_webhook_secret'] as $field){$v=trim((string)wp_unslash($_POST[$field]??''));if($v!=='')$keys[$field]=$v;}
    if(!preg_match('/^pk_test_[A-Za-z0-9]+$/D',$keys['publishable_key']??'')||!preg_match('/^(?:sk|rk)_test_[A-Za-z0-9]+$/D',$keys['secret_key']??''))$error='Use complete Stripe test keys. Live keys are not accepted in team testing.';
    if(!empty($keys['webhook_secret'])&&!preg_match('/^whsec_[A-Za-z0-9]+$/D',$keys['webhook_secret']))$error='The Stripe test webhook secret is invalid.';
    if(!empty($keys['hostaway_webhook_secret'])&&(strlen($keys['hostaway_webhook_secret'])<24||strlen($keys['hostaway_webhook_secret'])>128||preg_match('/[\r\n:]/',$keys['hostaway_webhook_secret'])))$error='Use a Hostaway webhook password of 24–128 characters without colons or newlines.';
    $property=sanitize_key(wp_unslash($_POST['property']??''));$in=sanitize_text_field(wp_unslash($_POST['check_in']??''));$out=sanitize_text_field(wp_unslash($_POST['check_out']??''));$dates=(new Availability_Service())->validate_dates($in,$out);
    if(!isset(properties()[$property])||is_wp_error($dates))$error='Choose an individual suite and a valid future test stay of at most 30 nights.';
    $code=(string)wp_unslash($_POST['access_code']??'');if($code!==''&&(strlen($code)<16||strlen($code)>128))$error='Use a team access code of at least 16 characters.';
    $hash=$code!==''?wp_hash_password($code):($old['code_hash']??'');if(!$hash)$error='Set a private team access code.';
    if(!checkout_safe_environment())$error='This tool can run only on local or HTTPS staging, never the live production site.';
    if(!$error){$sealed=Checkout_Store::seal($keys);if(is_wp_error($sealed))$error=$sealed->get_error_message();else{update_option('ssb_checkout_credentials',$sealed,false);update_option('ssb_checkout_settings',['enabled'=>isset($_POST['enabled']),'team_ack'=>isset($_POST['team_ack']),'property'=>$property,'check_in'=>$in,'check_out'=>$out,'code_hash'=>$hash,'code_revision'=>$code!==''?wp_generate_uuid4():($old['code_revision']??wp_generate_uuid4())],false);}}
    set_transient('ssb_checkout_notice_'.get_current_user_id(),$error?:'Team checkout settings saved. Run the staging acceptance test before inviting testers.',120);wp_safe_redirect(admin_url('tools.php?page=silosuites-guest-checkout'));exit;
});
add_action('admin_post_ssb_checkout_reconcile',function(){if(!current_user_can('manage_options'))wp_die('Administrator access required.','',['response'=>403]);check_admin_referer('ssb_checkout_reconcile');$id=sanitize_key(wp_unslash($_POST['order']??''));$r=(new Checkout_Service())->resume($id);set_transient('ssb_checkout_notice_'.get_current_user_id(),is_wp_error($r)?$r->get_error_message():$r['message'],120);wp_safe_redirect(admin_url('tools.php?page=silosuites-guest-checkout'));exit;});
function checkout_admin_page(){
    if(!current_user_can('manage_options'))return;$s=checkout_settings();$keys=checkout_credentials();$notice=get_transient('ssb_checkout_notice_'.get_current_user_id());delete_transient('ssb_checkout_notice_'.get_current_user_id());
    echo '<div class="wrap"><h1>Silo Suites guest test checkout</h1><p><strong>Stripe test money + real Hostaway test reservations.</strong> Only the configured suite and date range can be reserved. Hostaway may send its normal messages or create scheduled charges. No test payment method is attached to its live processor, and reservations remain unpaid in Hostaway. Cancel each test reservation in Hostaway afterward.</p>';
    if($notice)echo '<div class="notice notice-info"><p>'.esc_html($notice).'</p></div>';
    echo '<p>Checkout enabled: <strong>'.(checkout_test_enabled()?'Yes':'No').'</strong>. Credentials configured: '.((new Checkout_Stripe())->configured()?'test keys present':'missing').'. Public live payments are unavailable.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ssb_checkout_save">';wp_nonce_field('ssb_checkout_save');
    echo '<table class="form-table"><tr><th>Test suite</th><td><select name="property">';foreach(properties() as $slug=>$label)echo '<option value="'.esc_attr($slug).'" '.selected($s['property']??'',$slug,false).'>'.esc_html($label).'</option>';echo '</select></td></tr>';
    foreach(['check_in'=>'Test check-in (Utah date)','check_out'=>'Test check-out (Utah date)'] as $field=>$label)echo '<tr><th>'.esc_html($label).'</th><td><input type="date" name="'.esc_attr($field).'" required value="'.esc_attr($s[$field]??'').'"></td></tr>';
    foreach(['publishable_key'=>'Stripe test publishable key','secret_key'=>'Stripe test secret key','webhook_secret'=>'Stripe test webhook signing secret (optional until configured)','hostaway_webhook_secret'=>'Hostaway webhook password (optional until configured)','access_code'=>'Private team access code (16+ characters)'] as $field=>$label)echo '<tr><th><label for="ssb-co-'.esc_attr($field).'">'.esc_html($label).'</label></th><td><input class="regular-text" data-ssb-setup-secret id="ssb-co-'.esc_attr($field).'" type="password" autocomplete="new-password" name="'.esc_attr($field).'" value=""><p class="description">Paste here. Leave blank to keep the existing value. '.(!empty($keys[$field])||($field==='access_code'&&!empty($s['code_hash']))?'Already stored.':'Not stored.').'</p></td></tr>';
    echo '</table><p><label><input type="checkbox" id="ssb-checkout-reveal"> Show setup fields while entering them</label></p><label><input type="checkbox" name="team_ack" '.checked(!empty($s['team_ack']),true,false).'> I approve real test reservations for this suite/date range and accept the temporary inventory block and configured Hostaway automations. Testers will use contact details they control.</label><p><label><input type="checkbox" name="enabled" '.checked(!empty($s['enabled']),true,false).'> Enable guest checkout for the team on staging</label></p>';submit_button('Save team test setup');echo '</form><h2>Webhook destinations</h2><p>Stripe TEST events: <code>'.esc_html(rest_url('silosuites/v1/checkout/stripe-webhook')).'</code></p><p>Hostaway unified reservation events: <code>'.esc_html(rest_url('silosuites/v1/checkout/hostaway-webhook')).'</code>, Basic Auth username <code>ss-checkout</code> and the password entered above. Webhooks require independent delivery verification; guest status checks and reconciliation remain available.</p><h2>Test orders</h2><table class="widefat striped"><thead><tr><th>Reference</th><th>State</th><th>Hostaway ID</th><th>Verify again</th></tr></thead><tbody>';
    foreach(array_reverse(get_option('ssb_checkout_order_ids',[])) as $id){$r=(new Checkout_Store())->get($id);if(!is_array($r))continue;echo '<tr><td>'.esc_html($id).'</td><td>'.esc_html($r['status']).'</td><td>'.esc_html($r['reservation_id']).'</td><td><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ssb_checkout_reconcile"><input type="hidden" name="order" value="'.esc_attr($id).'">';wp_nonce_field('ssb_checkout_reconcile');echo '<button class="button">Reconcile this test</button></form></td></tr>';}
    echo '</tbody></table><h2>Delivery checks (UTC)</h2><p>Last authenticated Stripe test event: '.esc_html(get_option('ssb_checkout_hook_stripe','Not received')).'<br>Last authenticated Hostaway event: '.esc_html(get_option('ssb_checkout_hook_hostaway','Not received')).'<br>Last scheduled reconciliation run: '.esc_html(get_option('ssb_checkout_last_sweep','Not run')).'</p><p>Do not delete an unresolved order or its processing lock. Investigate the exact provider reference to avoid duplicate reservations. This page intentionally shows no guest contact or card information.</p></div>';
}
