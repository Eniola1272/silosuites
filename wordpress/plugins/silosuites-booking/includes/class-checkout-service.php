<?php
namespace SiloSuites\Booking;
defined('ABSPATH')||exit;

/** Staging-only guest test checkout: authorize -> real reservation -> verify -> test capture. */
final class Checkout_Service {
    private $store;private $host;private $stripe;private $availability;
    public function __construct(){$this->store=new Checkout_Store();$this->host=new Hostaway_Client();$this->stripe=new Checkout_Stripe();$this->availability=new Availability_Service($this->host);}
    public function quote($selection,$selected=[]) {
        if(!checkout_test_enabled())return new \WP_Error('ssb_checkout_disabled','Guest test checkout is not enabled on this server.');
        $settings=checkout_settings();
        if(!is_array($selection)||($selection['property']??'')!==($settings['property']??'')||($selection['check_in']??'')!==($settings['check_in']??'')||($selection['check_out']??'')!==($settings['check_out']??''))return new \WP_Error('ssb_checkout_window','These dates are outside the team reservation test window configured by the administrator.');
        $p=$this->availability->property($selection['property']);if(is_wp_error($p))return $p;
        $fees=$this->host->listing_fees($p['id']);if(is_wp_error($fees))return $fees;
        if(!is_array($selected)||count($selected)>30)return new \WP_Error('ssb_extras','Choose valid optional extras.');
        $catalog=[];foreach($fees as $fee)$catalog[(string)$fee['id']]=$fee;
        $extras=[];$seen=[];
        foreach($selected as $item){
            if(!is_array($item)||!isset($item['id'],$item['quantity'])||!preg_match('/^[1-9][0-9]*$/D',(string)$item['id'])||!preg_match('/^(?:[1-9]|1[0-9]|20)$/D',(string)$item['quantity']))return new \WP_Error('ssb_extras','Choose valid extra quantities.');
            $id=(string)$item['id'];$fee=$catalog[$id]??null;
            if(!$fee||$fee['mandatory']||isset($seen[$id])||(!$fee['quantity_selectable']&&(int)$item['quantity']!==1))return new \WP_Error('ssb_extras','An extra is not selectable for this suite.');
            $seen[$id]=true;$extras[]=['listingFeeSettingId'=>(int)$id,'name'=>$fee['name'],'quantity'=>(int)$item['quantity']];
        }
        $q=$this->availability->generate_quote($selection['property'],$selection['check_in'],$selection['check_out'],$selection['guests']??null,true,$extras,true);
        if(is_wp_error($q))return $q;
        if($q['currency']!=='USD')return new \WP_Error('ssb_currency','This team payment test supports the configured USD account only.');
        foreach($extras as $extra){$found=false;foreach($q['finance_components'] as $line)if(($line['listingFeeSettingId']??null)===$extra['listingFeeSettingId']&&!$line['isDeleted']&&$line['isIncludedInTotalPrice']&&(!$line['isQuantitySelectable']||($line['quantity']??null)===$extra['quantity']))$found=true;if(!$found)return new \WP_Error('ssb_extra_missing','The provider did not include a selected extra in the stay total.');}
        return ['quote'=>$this->label_fee_components($q,$fees),'fees'=>$fees,'selected'=>$selected,'listing'=>$p];
    }
    /** Both arrays retain the same calculator row order. Change display titles only. */
    private function label_fee_components($quote,$fees){
        $catalog=[];
        foreach($fees as $fee)if(is_array($fee)&&isset($fee['id'],$fee['title'])&&is_string($fee['title'])&&trim($fee['title'])!=='')$catalog[(string)$fee['id']]=$fee;
        foreach($quote['components'] as $index=>$component){
            $title_key=strtolower(preg_replace('/[\s_-]+/u','',$component['title']));
            if(!in_array($title_key,['otherfee','otherfees'],true))continue;
            $line=$quote['finance_components'][$index]??null;
            if(!is_array($line)||($line['type']??'')!=='fee'||!isset($line['listingFeeSettingId']))continue;
            $fee=$catalog[(string)$line['listingFeeSettingId']]??null;
            // Never guess an extra from its amount or the shared otherFees name.
            if(!$fee||($fee['name']??null)!==($line['name']??null)||sanitize_key($line['name'])!==$component['name']||sanitize_key($line['type'])!==$component['type']||(float)$line['total']!==(float)$component['total'])continue;
            $quote['components'][$index]['title']=sanitize_text_field($fee['title']);
        }
        return $quote;
    }
    private function guest($data){
        if(!is_array($data))return new \WP_Error('ssb_guest','Enter the tester contact information.');
        foreach(['first_name','last_name','email','phone'] as $field)if(!is_string($data[$field]??null))return new \WP_Error('ssb_guest','Enter valid tester contact fields.');
        $first=sanitize_text_field($data['first_name']??'');$last=sanitize_text_field($data['last_name']??'');$email=sanitize_email($data['email']??'');$phone=sanitize_text_field($data['phone']??'');
        $digits=preg_replace('/\D/','',$phone);
        if(!$first||!$last||mb_strlen($first)>70||mb_strlen($last)>70||!is_email($email)||strlen($email)>254||!preg_match('/^\+?[0-9 ()\-]{7,30}$/D',$phone)||strlen($digits)<7||strlen($digits)>15||($data['consent']??null)!==true)return new \WP_Error('ssb_guest','Enter your name, valid email and phone, and confirm these are test contacts you control.');
        return ['first_name'=>$first,'last_name'=>$last,'email'=>$email,'phone'=>$phone];
    }
    public function start($selection,$guest,$selected,$browser){
        if(!checkout_test_enabled())return new \WP_Error('ssb_checkout_disabled','Guest test checkout is disabled.');
        $session='ssb_co_session_'.$browser;
        // One active order per browser. A lock covers the read-create-write sequence.
        if(!add_option($session.'_lock',gmdate('c'),'',false))return new \WP_Error('ssb_checkout_busy','This checkout is already being prepared. Wait and resume it.');
        try{
            $existing=get_option($session,'');if($existing)return $this->resume($existing,$browser,true);
            $guest=$this->guest($guest);if(is_wp_error($guest))return $guest;
            $unused=$this->host->unused_test_contact($guest['email']);if(is_wp_error($unused))return $unused;
            $priced=$this->quote($selection,$selected);if(is_wp_error($priced))return $priced;
            $amount=(int)round($priced['quote']['total']*100);if($amount<50||$amount>99999999)return new \WP_Error('ssb_payment_amount','The stay total is outside the supported test payment range.');
            $id=str_replace('-','',wp_generate_uuid4());$sealed=Checkout_Store::seal(['guest'=>$guest,'priced'=>$priced]);if(is_wp_error($sealed))return $sealed;
            $row=['id'=>$id,'browser'=>$browser,'scope'=>$this->stripe->credential_scope(),'reference'=>'sswp-test-'.$id,'mode'=>'test','selection'=>['property'=>$selection['property'],'check_in'=>$selection['check_in'],'check_out'=>$selection['check_out'],'guests'=>$priced['quote']['guests']],'listing_id'=>$priced['listing']['id'],'amount_minor'=>$amount,'status'=>'payment_creating','stripe_id'=>'','reservation_id'=>'','reservation_attempted'=>false,'created_at'=>time(),'private'=>$sealed];
            $registered=$this->store->register($id);if(is_wp_error($registered))return $registered;
            $saved=$this->store->save($row);if(is_wp_error($saved))return $saved;
            if(!add_option($session,$id,'',false))return new \WP_Error('ssb_order_store','The active checkout could not be stored. Contact the administrator before retrying.');
            return $this->resume($id,$browser,true);
        }finally{delete_option($session.'_lock');}
    }
    public function current($browser,$include_secret=false){$id=get_option('ssb_co_session_'.$browser,'');return $id?$this->resume($id,$browser,$include_secret):['mode'=>'test','state'=>'empty'];}
    private function fingerprint($quote){$rows=[];foreach($quote['finance_components'] as $r)$rows[]=[$r['alias'],$r['name'],$r['type'],(int)round($r['total']*100),$r['isIncludedInTotalPrice'],$r['isDeleted'],$r['quantity']??null];sort($rows);return hash('sha256',wp_json_encode($rows));}
    private function nights($row){return $this->availability->get_stay_nights_list($row['selection']['check_in'],(int)((new \DateTimeImmutable($row['selection']['check_in']))->diff(new \DateTimeImmutable($row['selection']['check_out']))->days));}
    private function verify_reservation($r,$row,$private){
        if(!is_array($r)||!ctype_digit((string)($r['id']??''))||($r['source']??'')!==$row['reference']||(string)($r['listingMapId']??'')!==(string)$row['listing_id']||(int)($r['channelId']??0)!==2000||($r['arrivalDate']??'')!==$row['selection']['check_in']||($r['departureDate']??'')!==$row['selection']['check_out']||(int)($r['numberOfGuests']??0)!==$row['selection']['guests']||strtolower($r['guestEmail']??'')!==strtolower($private['guest']['email'])||($r['currency']??'')!=='USD'||!isset($r['totalPrice'])||!is_numeric($r['totalPrice'])||(int)round($r['totalPrice']*100)!==$row['amount_minor'])return new \WP_Error('ssb_reservation_mismatch','Hostaway reservation details need administrator review. No additional reservation will be created.');
        if(($r['status']??'')==='cancelled')return 'cancelled';
        if(!in_array($r['status']??'',['new','modified'],true)||!empty($r['isPaid']))return new \WP_Error('ssb_reservation_state','The live reservation state requires review. Test money must not be treated as a live payment.');
        $finance=$r['financeField']??null;if(!is_array($finance))return new \WP_Error('ssb_finance_persistence','Hostaway reservation finance details could not be verified.');
        foreach($private['priced']['quote']['finance_components'] as $line){
            if($line['isDeleted']||!$line['isIncludedInTotalPrice'])continue;
            $found=false;foreach($finance as $f)if(is_array($f)&&($f['name']??'')===$line['name']&&($f['type']??'')===$line['type']&&($f['alias']??null)===$line['alias']&&isset($f['total'])&&is_numeric($f['total'])&&abs((float)$f['total']-$line['total'])<0.005&&empty($f['isDeleted'])&&(!isset($f['isIncludedInTotalPrice'])||!empty($f['isIncludedInTotalPrice']))&&(!$line['isQuantitySelectable']||(int)($f['quantity']??0)===($line['quantity']??1)))$found=true;
            if(!$found)return new \WP_Error('ssb_finance_persistence','A selected price component or extra was not verified on the reservation.');
        }
        return true;
    }
    private function persist(&$row){$r=$this->store->save($row);if(is_wp_error($r))return $r;$row=$r;return true;}
    private function fail_before_reservation(&$row,$message){
        $p=$this->stripe->cancel($row);$row['status']=is_wp_error($p)?'review_required':'canceled';$row['message']=$message;$saved=$this->persist($row);if(is_wp_error($saved))return $saved;if($row['status']==='canceled')$this->store->release_nights($row,$this->nights($row));return $this->view($row);
    }
    public function resume($id,$browser=null,$include_secret=false){
        $row=$this->store->get($id);if(!is_array($row)||($browser!==null&&!hash_equals($row['browser'],$browser)))return new \WP_Error('ssb_order_missing','This checkout could not be found for your session.');
        if(!$this->store->lock($id))return new \WP_Error('ssb_checkout_busy','This checkout is processing. Check its status again in a moment.');
        try{
            if(($row['mode']??'')!=='test'||!hash_equals($row['scope'],$this->stripe->credential_scope()))return new \WP_Error('ssb_order_scope','The test payment configuration changed. An administrator must reconcile this checkout.');
            $private=Checkout_Store::open($row['private']);if(is_wp_error($private))return $private;
            if(!$row['stripe_id']){
                if(time()-$row['created_at']>23*HOUR_IN_SECONDS)return new \WP_Error('ssb_payment_reconcile','This unresolved payment needs administrator reconciliation. It will not be recreated.');
                $pi=$this->stripe->create($row);if(is_wp_error($pi))return $pi;
                $row['stripe_id']=$pi['id'];if(is_wp_error($saved=$this->persist($row)))return $saved;
                if(!$this->store->index('stripe',$pi['id'],$id))return new \WP_Error('ssb_order_index','The payment reference needs administrator review.');
            }else $pi=$this->stripe->get($row);
            if(is_wp_error($pi))return $pi;
            $row['payment_status']=$pi['status'];
            if(!$row['reservation_attempted']&&!checkout_test_enabled())return $this->fail_before_reservation($row,'The team test was disabled. No reservation was created.');
            // A possibly-sent Hostaway create is reconciled, never blindly repeated.
            if($row['reservation_attempted']&&!$row['reservation_id']){
                $r=$this->host->find_checkout_test($row['reference'],$row['listing_id'],$row['selection']['check_in'],$row['selection']['check_out']);
                if(is_wp_error($r))return $r;
                if(!$r){$row['status']='reservation_uncertain';$row['message']='The reservation result is being reconciled. Do not make another booking. An administrator may need to review it.';$this->persist($row);return $this->view($row);}
                $verified=$this->verify_reservation($r,$row,$private);if(is_wp_error($verified))return $verified;
                $row['reservation_id']=(string)$r['id'];if(is_wp_error($saved=$this->persist($row)))return $saved;
            }
            if(!$row['reservation_id']&&$pi['status']==='requires_capture'){
                if(!checkout_test_enabled())return $this->fail_before_reservation($row,'The team test was disabled. No reservation was created.');
                if(time()-$row['created_at']>30*MINUTE_IN_SECONDS)return $this->fail_before_reservation($row,'This checkout expired before a reservation was created. Start a new test.');
                $lock=$this->store->reserve_nights($row,$this->nights($row));if(is_wp_error($lock))return $this->fail_before_reservation($row,$lock->get_error_message());
                $fresh=$this->quote($row['selection'],$private['priced']['selected']);
                if(is_wp_error($fresh))return $this->fail_before_reservation($row,'These dates or extras could not be reconfirmed. No new reservation was created.');
                if((int)round($fresh['quote']['total']*100)!==$row['amount_minor']||$this->fingerprint($fresh['quote'])!==$this->fingerprint($private['priced']['quote']))return $this->fail_before_reservation($row,'The provider price changed. Review a fresh total before booking.');
                $g=$private['guest'];$payload=['channelId'=>2000,'listingMapId'=>(int)$row['listing_id'],'status'=>'new','isPaid'=>0,'guestFirstName'=>'TEST '.$g['first_name'],'guestLastName'=>$g['last_name'],'guestName'=>'TEST '.$g['first_name'].' '.$g['last_name'],'guestEmail'=>$g['email'],'phone'=>$g['phone'],'numberOfGuests'=>$row['selection']['guests'],'arrivalDate'=>$row['selection']['check_in'],'departureDate'=>$row['selection']['check_out'],'totalPrice'=>$fresh['quote']['total'],'currency'=>'USD','hostNote'=>'SILO SUITES TEAM TEST '.$row['reference'].'. Stripe TEST payment only. NO LIVE PAYMENT. Cancel after testing.','financeField'=>$fresh['quote']['finance_components']];
                $row['reservation_attempted']=true;$row['status']='reservation_creating';if(is_wp_error($saved=$this->persist($row)))return $saved;
                $r=$this->host->create_checkout_test($row['reference'],$payload);
                if(is_wp_error($r)||!is_array($r)||!ctype_digit((string)($r['id']??''))||($r['source']??'')!==$row['reference']){$row['status']='reservation_uncertain';$row['message']='The reservation request needs reconciliation. Do not submit another booking.';$this->persist($row);return $this->view($row);}
                $row['reservation_id']=(string)$r['id'];if(is_wp_error($saved=$this->persist($row)))return $saved;
            }
            if($row['reservation_id']){
                $r=$this->host->checkout_reservation($row['reservation_id']);if(is_wp_error($r))return $r;
                $verified=$this->verify_reservation($r,$row,$private);if(is_wp_error($verified))return $verified;
                if(!$this->store->index('hostaway',$row['reservation_id'],$id))return new \WP_Error('ssb_order_index','The reservation reference needs administrator review.');
                if($verified==='cancelled'){
                    if($pi['status']==='requires_capture'){$cancel=$this->stripe->cancel($row);if(is_wp_error($cancel))return $cancel;$row['payment_status']=$cancel['status'];}
                    $row['status']='reservation_canceled';$row['message']='The Hostaway test reservation was canceled. Stripe activity was test mode only.';$this->store->release_nights($row,$this->nights($row));update_option('ssb_inventory_revision',wp_generate_uuid4(),false);
                }else{
                    $calendar=$this->host->calendar($row['listing_id'],$row['selection']['check_in'],$row['selection']['check_out']);if(is_wp_error($calendar))return $calendar;
                    foreach($this->nights($row) as $night)if(!isset($calendar[$night])||$calendar[$night]['is_available']){$row['status']='inventory_sync_pending';$row['message']='The test reservation exists; waiting to verify its blocked dates.';$this->persist($row);return $this->view($row);}
                    if(empty($row['inventory_verified'])){$row['inventory_verified']=true;update_option('ssb_inventory_revision',wp_generate_uuid4(),false);}
                    if($pi['status']==='requires_capture'){
                        $row['status']='payment_capturing';if(is_wp_error($saved=$this->persist($row)))return $saved;
                        $pi=$this->stripe->capture($row);if(is_wp_error($pi))return $pi;$row['payment_status']=$pi['status'];
                    }
                    if($pi['status']==='succeeded'){$row['status']='confirmed_test';$row['message']='Test reservation confirmed in Hostaway. Stripe test payment completed; no real money was paid. Cancel the real test reservation in Hostaway after testing.';$this->store->release_nights($row,$this->nights($row));}
                    else{$row['status']='review_required';$row['message']='A real test reservation exists, but payment completion needs administrator review. Do not book again.';}
                }
            }elseif(!$row['reservation_attempted']){
                $row['status']=$pi['status']==='canceled'?'canceled':'payment_pending';
                if($pi['status']==='succeeded'){$row['status']='review_required';$row['message']='Test payment was captured outside this checkout. An administrator must review it; no reservation was created.';}
            }
            if(is_wp_error($saved=$this->persist($row)))return $saved;
            return $this->view($row,$include_secret?$pi:null);
        }finally{$this->store->unlock($id);}
    }
    private function view($row,$pi=null){
        $data=['mode'=>'test','state'=>$row['status'],'order_reference'=>$row['id'],'selection'=>$row['selection'],'amount_minor'=>$row['amount_minor'],'currency'=>'USD','payment_status'=>$row['payment_status']??'requires_payment_method','reservation_id'=>$row['reservation_id'],'real_reservation'=>(bool)$row['reservation_id'],'live_money_paid'=>false,'message'=>$row['message']??'Team test only. This will temporarily reserve real dates in Hostaway after test payment authorization.'];
        $private=Checkout_Store::open($row['private']);if(is_wp_error($private))return $private;
        $data['quote']=$this->label_fee_components($private['priced']['quote'],$private['priced']['fees']??[]);unset($data['quote']['finance_components']);
        if(is_array($pi)&&!$row['reservation_attempted']&&in_array($pi['status'],['requires_payment_method','requires_confirmation','requires_action'],true)){
            $secret=$pi['client_secret']??'';if(!is_string($secret)||strpos($secret,$row['stripe_id'].'_secret_')!==0||!preg_match('/^pi_[A-Za-z0-9]+_secret_[A-Za-z0-9]+$/D',$secret))return new \WP_Error('ssb_payment_form','Stripe test form could not be verified.');
            $data['client_secret']=$secret;$data['publishable_key']=$this->stripe->public_key();
        }
        return $data;
    }
    public function reset($browser){
        $id=get_option('ssb_co_session_'.$browser,'');if(!$id)return true;
        $r=$this->resume($id,$browser);if(is_wp_error($r))return $r;
        if(!in_array($r['state'],['canceled','reservation_canceled'],true))return new \WP_Error('ssb_checkout_active','Finish or cancel the existing test before starting another.');
        delete_option('ssb_co_session_'.$browser);return true;
    }
    public function cancel($browser){
        $id=get_option('ssb_co_session_'.$browser,'');$row=$this->store->get($id);
        if(!is_array($row)||!hash_equals($row['browser'],$browser))return new \WP_Error('ssb_order_missing','No active checkout was found.');
        if(!$this->store->lock($id))return new \WP_Error('ssb_checkout_busy','Checkout is processing. Check its status before canceling.');
        try{
            if($row['reservation_attempted'])return new \WP_Error('ssb_reservation_cleanup','The real reservation must be reconciled or canceled in Hostaway. Do not start another booking.');
            if(!hash_equals($row['scope'],$this->stripe->credential_scope()))return new \WP_Error('ssb_order_scope','An administrator must review the changed test configuration.');
            if(!$row['stripe_id']){
                if(time()-$row['created_at']>23*HOUR_IN_SECONDS)return new \WP_Error('ssb_payment_reconcile','An administrator must reconcile the old payment attempt.');
                $p=$this->stripe->create($row);if(is_wp_error($p))return $p;$row['stripe_id']=$p['id'];if(is_wp_error($saved=$this->persist($row)))return $saved;
            }
            return $this->fail_before_reservation($row,'Test checkout canceled before a reservation was created.');
        }finally{$this->store->unlock($id);}
    }
}
