<?php
namespace SiloSuites\Booking;
defined('ABSPATH')||exit;

/** Full-quote Stripe TEST payments. Live keys and live payment objects fail closed. */
final class Checkout_Stripe {
    private $keys;
    public function __construct(){$this->keys=checkout_credentials();}
    public function configured(){return is_array($this->keys)&&preg_match('/^pk_test_[A-Za-z0-9]+$/D',$this->keys['publishable_key']??'')&&preg_match('/^(?:sk|rk)_test_[A-Za-z0-9]+$/D',$this->keys['secret_key']??'');}
    public function public_key(){return $this->configured()?$this->keys['publishable_key']:'';}
    public function credential_scope(){return hash_hmac('sha256',($this->keys['publishable_key']??'').'|'.($this->keys['secret_key']??''),wp_salt('auth'));}
    public function webhook_secret(){return $this->keys['webhook_secret']??'';}
    private function request($method,$path,$body=[],$idem=''){
        if(!$this->configured())return new \WP_Error('ssb_payment_config','Stripe test keys are not configured.');
        if(!(($method==='POST'&&$path==='/payment_intents')||preg_match('~^/payment_intents/pi_[A-Za-z0-9]+$~D',$path)&&$method==='GET'||$method==='POST'&&preg_match('~^/payment_intents/pi_[A-Za-z0-9]+/(?:capture|cancel)$~D',$path)))return new \WP_Error('ssb_payment_operation','Unsupported payment operation.');
        $headers=['Authorization'=>'Bearer '.$this->keys['secret_key'],'Stripe-Version'=>Stripe_Test_Client::API_VERSION,'Accept'=>'application/json','Content-Type'=>'application/x-www-form-urlencoded'];if($idem)$headers['Idempotency-Key']=$idem;
        $args=['method'=>$method,'headers'=>$headers,'timeout'=>25,'redirection'=>0,'sslverify'=>true,'limit_response_size'=>262145];if($method==='POST')$args['body']=http_build_query($body,'','&',PHP_QUERY_RFC3986);
        $r=wp_remote_request('https://api.stripe.com/v1'.$path,$args);
        if(is_wp_error($r)||wp_remote_retrieve_response_code($r)<200||wp_remote_retrieve_response_code($r)>=300)return new \WP_Error('ssb_payment_unverified','Payment state could not be verified. Check this same checkout again; do not start another payment.');
        $raw=wp_remote_retrieve_body($r);$data=strlen($raw)<=262144?json_decode($raw,true):null;
        if(!is_array($data)||($data['object']??'')!=='payment_intent'||($data['livemode']??null)!==false)return new \WP_Error('ssb_payment_mode','Stripe did not return a verified test-mode payment.');
        return $data;
    }
    public function validate($p,$row){
        if(is_wp_error($p))return $p;
        if(!is_array($p)||!is_string($p['id']??null)||!preg_match('/^pi_[A-Za-z0-9]+$/D',$p['id'])||($p['livemode']??null)!==false||($p['amount']??null)!==$row['amount_minor']||($p['currency']??'')!=='usd'||($p['capture_method']??'')!=='manual'||($p['metadata']['ssb_order']??'')!==$row['id']||!in_array($p['status']??'',['requires_payment_method','requires_confirmation','requires_action','processing','requires_capture','succeeded','canceled'],true)||(!empty($row['stripe_id'])&&$p['id']!==$row['stripe_id']))return new \WP_Error('ssb_payment_mismatch','Payment ownership, test mode or amount did not match this checkout.');
        if($p['status']==='succeeded'&&($p['amount_received']??null)!==$row['amount_minor'])return new \WP_Error('ssb_payment_mismatch','The received test amount did not match.');
        if($p['status']==='requires_capture'&&($p['amount_capturable']??null)!==$row['amount_minor'])return new \WP_Error('ssb_payment_mismatch','The authorized test amount did not match.');
        return $p;
    }
    public function create($row){return $this->validate($this->request('POST','/payment_intents',['amount'=>$row['amount_minor'],'currency'=>'usd','capture_method'=>'manual','allowed_payment_method_types'=>['card'],'metadata'=>['ssb_order'=>$row['id'],'ssb_scope'=>'staging_test_no_live_money']],'ssb-order-'.$row['id']),$row);}
    public function get($row){if(empty($row['stripe_id']))return new \WP_Error('ssb_payment_missing','The payment reference is not verified yet.');return $this->validate($this->request('GET','/payment_intents/'.$row['stripe_id']),$row);}
    public function capture($row){$p=$this->get($row);if(is_wp_error($p)||$p['status']==='succeeded')return $p;if($p['status']!=='requires_capture')return new \WP_Error('ssb_payment_state','The test payment is not ready to complete.');return $this->validate($this->request('POST','/payment_intents/'.$row['stripe_id'].'/capture',[],'ssb-capture-'.$row['id']),$row);}
    public function cancel($row){$p=$this->get($row);if(is_wp_error($p)||$p['status']==='canceled')return $p;if($p['status']==='succeeded')return new \WP_Error('ssb_payment_captured','Test payment is already completed. Cancellation/refund needs administrator review.');return $this->validate($this->request('POST','/payment_intents/'.$row['stripe_id'].'/cancel',[],'ssb-cancel-'.$row['id']),$row);}
}
