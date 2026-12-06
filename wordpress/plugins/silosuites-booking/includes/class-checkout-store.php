<?php
namespace SiloSuites\Booking;
defined('ABSPATH')||exit;

/** Private test-order records. PII and finance snapshots are authenticated/encrypted at rest. */
final class Checkout_Store {
    public static function seal($data) {
        if(!function_exists('openssl_encrypt'))return new \WP_Error('ssb_crypto','Server encryption support is required.');
        $iv=random_bytes(12);$tag='';$key=hash('sha256',wp_salt('secure_auth').'|silosuites-checkout-v1',true);
        $cipher=openssl_encrypt(wp_json_encode($data),'aes-256-gcm',$key,OPENSSL_RAW_DATA,$iv,$tag,'ssb-checkout-v1');
        return $cipher===false?new \WP_Error('ssb_crypto','Private checkout data could not be protected.'):base64_encode($iv.$tag.$cipher);
    }
    public static function open($value) {
        $raw=is_string($value)?base64_decode($value,true):false;
        if($raw===false||strlen($raw)<29)return new \WP_Error('ssb_crypto','Private checkout data could not be read.');
        $key=hash('sha256',wp_salt('secure_auth').'|silosuites-checkout-v1',true);
        $json=openssl_decrypt(substr($raw,28),'aes-256-gcm',$key,OPENSSL_RAW_DATA,substr($raw,0,12),substr($raw,12,16),'ssb-checkout-v1');
        $data=$json===false?null:json_decode($json,true);
        return is_array($data)?$data:new \WP_Error('ssb_crypto','Private checkout data could not be verified.');
    }
    public static function key($id){return is_string($id)&&preg_match('/^[a-f0-9]{32}$/D',$id)?'ssb_order_'.$id:'';}
    public function get($id){$key=self::key($id);return $key?get_option($key,null):null;}
    public function save($row){$key=self::key($row['id']??'');if(!$key)return new \WP_Error('ssb_order','Invalid checkout reference.');$row['updated_at']=time();$old=get_option($key,null);$ok=$old===null?add_option($key,$row,'',false):update_option($key,$row,false);return $ok||get_option($key)===$row?$row:new \WP_Error('ssb_order_store','Checkout state could not be stored. Do not submit again.');}
    public function lock($id){$key=self::key($id);return $key&&add_option($key.'_lock',gmdate('c'),'',false);}
    public function unlock($id){$key=self::key($id);if($key)delete_option($key.'_lock');}
    public function reserve_nights($row,$nights){$taken=[];foreach($nights as $date){$name='ssb_night_'.hash('sha256',$row['listing_id'].'|'.$date);$owner=get_option($name);if($owner===$row['id'])continue;if(!add_option($name,$row['id'],'',false)){foreach($taken as $key)delete_option($key);return new \WP_Error('ssb_checkout_busy','Another checkout is reserving these dates. Wait for its result.');}$taken[]=$name;}return true;}
    public function release_nights($row,$nights){foreach($nights as $date){$key='ssb_night_'.hash('sha256',$row['listing_id'].'|'.$date);if(get_option($key)===$row['id'])delete_option($key);}}
    public function index($kind,$provider_id,$id){$key='ssb_co_idx_'.hash('sha256',$kind.'|'.$provider_id);$old=get_option($key);return $old===$id||(!$old&&add_option($key,$id,'',false));}
    public function indexed($kind,$provider_id){return get_option('ssb_co_idx_'.hash('sha256',$kind.'|'.$provider_id),'');}
    public function register($id){if(!add_option('ssb_checkout_registry_lock',gmdate('c'),'',false))return new \WP_Error('ssb_checkout_busy','Another checkout is being registered. Retry in a moment.');try{$ids=get_option('ssb_checkout_order_ids',[]);if(!is_array($ids)||count($ids)>=200)return new \WP_Error('ssb_order_limit','Test order limit reached. An administrator must review existing tests.');if(!in_array($id,$ids,true)){$ids[]=$id;if(!update_option('ssb_checkout_order_ids',$ids,false))return new \WP_Error('ssb_order_store','Test checkout could not be registered.');}return true;}finally{delete_option('ssb_checkout_registry_lock');}}
}
