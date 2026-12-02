<?php
namespace SiloSuites\Booking;
defined('ABSPATH') || exit;

function stripe_test_enabled() {
    $flag = defined('SILOSUITES_STRIPE_TEST_ENABLED') ? SILOSUITES_STRIPE_TEST_ENABLED === true : getenv('SILOSUITES_STRIPE_TEST_ENABLED') === '1';
    $host = wp_parse_url(home_url(), PHP_URL_HOST);
    $transport = is_ssl() || (wp_get_environment_type() === 'local' && in_array($host, ['127.0.0.1','localhost','[::1]'], true));
    return $flag && $transport && in_array(wp_get_environment_type(), ['local','staging'], true) && (new Stripe_Test_Client())->configured();
}
function stripe_test_permission($request) {
    if (!current_user_can('manage_options') || !wp_verify_nonce($request->get_header('X-WP-Nonce'), 'wp_rest')) return new \WP_Error('ssb_stripe_forbidden', 'Administrator access and a valid session are required.', ['status'=>403]);
    if (!stripe_test_enabled()) return new \WP_Error('ssb_stripe_disabled', 'Stripe test diagnostics are disabled for this environment.', ['status'=>403]);
    return true;
}
/** A persisted reference is written before network I/O; ambiguous retries reuse it. */
function stripe_test_action($request) {
    $permission = stripe_test_permission($request);
    if (is_wp_error($permission)) return $permission;
    $action = $request->get_param('operation');
    if (!in_array($action, ['start','status','cancel','reset'], true)) return public_response(new \WP_Error('ssb_stripe_action','Choose a supported test operation.'));
    $client = new Stripe_Test_Client();
    $name = 'ssb_stripe_test_'.hash_hmac('sha256', get_current_user_id().'|'.$client->namespace_key(), wp_salt('nonce'));
    $lock = $name.'_lock';
    // A stalled request fails closed. Administrators can investigate the exact reference rather than create another intent.
    if (!add_option($lock, gmdate('c'), '', false)) return public_response(new \WP_Error('ssb_stripe_busy','A test request is running or needs investigation. Wait and retry; do not create another test.'));
    try {
        $record = get_option($name, []);
        if (!is_array($record) || ($record && (!is_string($record['reference']??null) || !preg_match('/^[a-f0-9]{64}$/D',$record['reference']) || !is_int($record['created_epoch']??null) || !is_string($record['intent_id']??null)))) return public_response(new \WP_Error('ssb_stripe_record','The stored test reference needs administrator investigation. No new payment will be created.'));
        if ($action === 'reset') {
            if (!$record || empty($record['intent_id'])) return public_response(new \WP_Error('ssb_stripe_reset','Reconcile and cancel the existing test before starting a new one.'));
            $previous=$client->retrieve($record['intent_id'],$record['reference']);
            if (is_wp_error($previous)) return public_response($previous);
            if ($previous['status']!=='canceled') return public_response(new \WP_Error('ssb_stripe_reset','Cancel the existing test authorization before starting a new one.'));
            delete_option($name);
            return public_response(['mode'=>'test','amount_minor'=>100,'currency'=>'USD','payment_status'=>'reset','reservation_created'=>false,'captured'=>false,'message'=>'Canceled test reference cleared. Open the test form to start another.']);
        }
        if (!$record) {
            if ($action !== 'start') return public_response(new \WP_Error('ssb_stripe_missing','No test authorization exists for this administrator.'));
            $record = ['reference'=>hash('sha256', wp_generate_uuid4()), 'created_at_utc'=>gmdate('c'), 'created_epoch'=>time(), 'intent_id'=>'', 'status'=>'creating'];
            if (!add_option($name, $record, '', false)) return public_response(new \WP_Error('ssb_stripe_store','Could not store a test reference. No request sent.'));
        }
        if (empty($record['intent_id'])) {
            // Stripe idempotency retention is finite. Never replay an ambiguous create after 23 hours.
            if (time()-(int)$record['created_epoch']>23*HOUR_IN_SECONDS) return public_response(new \WP_Error('ssb_stripe_reconcile','This unresolved test is too old to retry safely. Reconcile it in Stripe test mode using its server reference.'));
            $intent = $client->create($record['reference']);
        } else $intent = $client->retrieve($record['intent_id'], $record['reference']);
        if (is_wp_error($intent)) return public_response($intent);
        $record['intent_id']=$intent['id'];$record['status']=$intent['status'];$record['checked_at_utc']=gmdate('c');
        if (!update_option($name,$record,false) && get_option($name)!==$record) return public_response(new \WP_Error('ssb_stripe_store','Payment state could not be stored. Retry this same test to reconcile it.'));
        if ($action === 'cancel') {
            $intent=$client->cancel($record['intent_id'],$record['reference']);
            if (is_wp_error($intent)) return public_response($intent);
            $record['status']=$intent['status'];$record['checked_at_utc']=gmdate('c');update_option($name,$record,false);
        }
        $data=['mode'=>'test','amount_minor'=>100,'currency'=>'USD','payment_status'=>$intent['status'],'reservation_created'=>false,'captured'=>false];
        if ($intent['status']==='succeeded') {$data['captured']=true;$data['message']='This test was captured outside this tool. Inspect Stripe test mode. No reservation exists.';}
        elseif ($intent['status']==='requires_capture') $data['message']='Test authorization verified. No funds captured and no Hostaway reservation created. Cancel the test authorization to finish.';
        elseif ($intent['status']==='canceled') $data['message']='Test authorization canceled. No Hostaway reservation was created.';
        else $data['message']='Test only. Use Stripe test card details. This does not reserve any dates.';
        if ($action==='start' && in_array($intent['status'],['requires_payment_method','requires_confirmation','requires_action'],true)) {
            $secret=$intent['client_secret']??'';
            if (!is_string($secret) || strpos($secret,$intent['id'].'_secret_')!==0 || !preg_match('/^pi_[A-Za-z0-9]+_secret_[A-Za-z0-9]+$/D',$secret)) return public_response(new \WP_Error('ssb_stripe_secret','Stripe did not return a usable test form.'));
            $data['client_secret']=$secret;$data['publishable_key']=$client->publishable_key();
        }
        return public_response($data);
    } finally { delete_option($lock); }
}
add_action('rest_api_init',function(){
    register_rest_route('silosuites/v1','/stripe-test',['methods'=>'POST','permission_callback'=>__NAMESPACE__.'\\stripe_test_permission','callback'=>__NAMESPACE__.'\\stripe_test_action']);
});
add_action('admin_menu',function(){add_management_page('Silo Suites Stripe test','Silo Suites Stripe test','manage_options','silosuites-stripe-test',__NAMESPACE__.'\\stripe_test_page');});
function stripe_test_page() {
    if (!current_user_can('manage_options')) return;
    echo '<div class="wrap"><h1>Silo Suites Stripe test</h1><p>Administrator-only $1.00 USD test authorization. No capture, booking, guest emails or Hostaway writes. Use Stripe test cards only.</p>';
    if (!stripe_test_enabled()) {echo '<p>Disabled. Configure test keys and explicitly enable diagnostics in a local or HTTPS staging environment. Public checkout stays disabled.</p></div>';return;}
    echo '<div id="ssb-stripe-test"><button class="button button-primary" data-start>Open test payment form / resume</button> <button class="button" data-status>Check status</button> <button class="button" data-cancel>Cancel test authorization</button> <button class="button" data-reset>Start another test after cancellation</button><p role="status" aria-live="polite" data-message></p><form hidden><div data-payment-element></div><button type="submit" class="button button-primary">Authorize $1.00 in Stripe test mode</button></form></div></div>';
}
add_action('admin_enqueue_scripts',function($hook){
    if ($hook!=='tools_page_silosuites-stripe-test' || !current_user_can('manage_options') || !stripe_test_enabled()) return;
    wp_enqueue_script('silosuites-stripe-js','https://js.stripe.com/v3/',[],null,true);
    wp_enqueue_script('silosuites-stripe-test',plugins_url('assets/stripe-test.js',dirname(__DIR__).'/silosuites-booking.php'),['silosuites-stripe-js'],VERSION,true);
    wp_add_inline_script('silosuites-stripe-test','window.SiloSuitesStripeTest='.wp_json_encode(['endpoint'=>rest_url('silosuites/v1/stripe-test'),'nonce'=>wp_create_nonce('wp_rest')],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).';','before');
    wp_enqueue_style('silosuites-stripe-test',plugins_url('assets/stripe-test.css',dirname(__DIR__).'/silosuites-booking.php'),[],VERSION);
});
