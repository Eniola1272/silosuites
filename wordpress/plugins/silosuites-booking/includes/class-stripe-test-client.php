<?php
namespace SiloSuites\Booking;
defined('ABSPATH') || exit;

/** Test-only authorization adapter. No capture, live-key, refund or Hostaway operations. */
final class Stripe_Test_Client {
    const API_VERSION = '2026-11-18.endive';
    private $public;
    private $secret;
    public function __construct() {
        $this->public = defined('SILOSUITES_STRIPE_TEST_PUBLISHABLE_KEY') ? (string) SILOSUITES_STRIPE_TEST_PUBLISHABLE_KEY : (string) getenv('SILOSUITES_STRIPE_TEST_PUBLISHABLE_KEY');
        $this->secret = defined('SILOSUITES_STRIPE_TEST_SECRET_KEY') ? (string) SILOSUITES_STRIPE_TEST_SECRET_KEY : (string) getenv('SILOSUITES_STRIPE_TEST_SECRET_KEY');
    }
    public function configured() {
        return (bool) preg_match('/^pk_test_[A-Za-z0-9]+$/D', $this->public) && (bool) preg_match('/^(?:sk|rk)_test_[A-Za-z0-9]+$/D', $this->secret);
    }
    public function publishable_key() { return $this->configured() ? $this->public : ''; }
    public function namespace_key() { return hash_hmac('sha256', $this->public.'|'.$this->secret, wp_salt('auth')); }
    private function request($method, $path, $body = [], $idempotency = '') {
        if (!$this->configured()) return new \WP_Error('ssb_stripe_config', 'Stripe test keys are not configured. Live keys are never accepted here.');
        $allowed = ($method === 'POST' && $path === '/payment_intents') ||
            ($method === 'GET' && preg_match('~^/payment_intents/pi_[A-Za-z0-9]+$~D', $path)) ||
            ($method === 'POST' && preg_match('~^/payment_intents/pi_[A-Za-z0-9]+/cancel$~D', $path));
        if (!$allowed) return new \WP_Error('ssb_stripe_operation', 'Unsupported Stripe test operation.');
        $headers = ['Authorization'=>'Bearer '.$this->secret, 'Accept'=>'application/json', 'Content-Type'=>'application/x-www-form-urlencoded', 'Stripe-Version'=>self::API_VERSION];
        if ($idempotency !== '') $headers['Idempotency-Key'] = $idempotency;
        $args = ['method'=>$method, 'timeout'=>20, 'redirection'=>0, 'sslverify'=>true, 'limit_response_size'=>262145, 'headers'=>$headers];
        if ($method === 'POST') $args['body'] = http_build_query($body, '', '&', PHP_QUERY_RFC3986);
        $response = wp_remote_request('https://api.stripe.com/v1'.$path, $args);
        if (is_wp_error($response)) return new \WP_Error('ssb_stripe_network', 'Stripe did not return a verified result. Retry this same test to reconcile it; do not start another payment.');
        $code = wp_remote_retrieve_response_code($response);
        $raw = wp_remote_retrieve_body($response);
        if ($code < 200 || $code >= 300) return new \WP_Error('ssb_stripe_http', 'Stripe test request was not accepted. Verify access or retry this same test. Provider details are suppressed.');
        if (strlen($raw)>262144) return new \WP_Error('ssb_stripe_size', 'Stripe response exceeded the permitted size.');
        $data = json_decode($raw, true);
        if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE || ($data['object']??'') !== 'payment_intent' || ($data['livemode']??null) !== false) return new \WP_Error('ssb_stripe_mode', 'The response was not a verified test-mode PaymentIntent.');
        return $data;
    }
    public function validate($intent, $reference) {
        if (is_wp_error($intent)) return $intent;
        if (!is_array($intent) || !is_string($reference) || !preg_match('/^[a-f0-9]{64}$/D',$reference) || !is_string($intent['id']??null) || !is_array($intent['metadata']??null) || !is_string($intent['metadata']['ssb_test_reference']??null)) return new \WP_Error('ssb_stripe_schema', 'Stripe test response could not be validated.');
        if (!preg_match('/^pi_[A-Za-z0-9]+$/D', $intent['id']??'') || ($intent['livemode']??null) !== false || ($intent['amount']??null) !== 100 || ($intent['currency']??'') !== 'usd' || ($intent['capture_method']??'') !== 'manual' || !hash_equals($reference, (string)($intent['metadata']['ssb_test_reference']??'')) || !in_array($intent['status']??'', ['requires_payment_method','requires_confirmation','requires_action','processing','requires_capture','canceled','succeeded'], true)) return new \WP_Error('ssb_stripe_mismatch', 'Stripe test amount, ownership or authorization state could not be verified.');
        if (($intent['status']??'') === 'requires_capture' && ($intent['amount_capturable']??null) !== 100) return new \WP_Error('ssb_stripe_amount', 'Stripe test authorization amount could not be verified.');
        return $intent;
    }
    public function create($reference) {
        if (!preg_match('/^[a-f0-9]{64}$/D', $reference)) return new \WP_Error('ssb_stripe_reference', 'Invalid server test reference.');
        return $this->validate($this->request('POST', '/payment_intents', ['amount'=>100, 'currency'=>'usd', 'capture_method'=>'manual', 'allowed_payment_method_types'=>['card'], 'metadata'=>['ssb_test_reference'=>$reference,'ssb_scope'=>'test_authorization_no_reservation']], 'ssb-test-create-'.$reference), $reference);
    }
    public function retrieve($id, $reference) {
        if (!is_string($id) || !preg_match('/^pi_[A-Za-z0-9]+$/D', $id)) return new \WP_Error('ssb_stripe_id', 'Invalid test payment reference.');
        $result = $this->validate($this->request('GET', '/payment_intents/'.$id), $reference);
        if (!is_wp_error($result) && $result['id'] !== $id) return new \WP_Error('ssb_stripe_mismatch','The test payment reference did not match.');
        return $result;
    }
    public function cancel($id, $reference) {
        $current = $this->retrieve($id, $reference);
        if (is_wp_error($current) || $current['status'] === 'canceled') return $current;
        if ($current['status'] === 'succeeded') return new \WP_Error('ssb_stripe_captured', 'This test was captured outside this tool. Inspect it in the Stripe test dashboard; this tool cannot refund or capture.');
        $result = $this->validate($this->request('POST', '/payment_intents/'.$id.'/cancel', [], 'ssb-test-cancel-'.$reference), $reference);
        if (!is_wp_error($result) && ($result['id'] !== $id || $result['status'] !== 'canceled')) return new \WP_Error('ssb_stripe_cancel', 'Test cancellation was not verified. Retry reconciliation.');
        return $result;
    }
}
