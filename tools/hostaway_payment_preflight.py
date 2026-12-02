#!/usr/bin/env python3
"""Read configuration only: auto-payment rules, listing fees and public-key mode.

No reservation, guest, charge, message or inventory endpoint is permitted.
"""
import json
import time
from datetime import datetime, timezone
from urllib.error import HTTPError
from urllib.request import Request, build_opener
from hostaway_discover import NoRedirect, read_private, request_json, save_private

LISTINGS = ('143824', '143823', '143826', '143825', '603415')
PATHS = {'/guestPayments/autoPayment'} | {
    prefix + listing for listing in LISTINGS
    for prefix in ('/listingFeeSettings/', '/stripe/publishableKey/')
}


def read_config(path, token):
    if path not in PATHS:
        raise ValueError('Outside read-only configuration allowlist')
    request = Request('https://api.hostaway.com/v1' + path, method='GET',
                      headers={'Authorization': 'Bearer ' + token, 'Accept': 'application/json'})
    with build_opener(NoRedirect()).open(request, timeout=25) as response:
        raw = response.read(2097153)
    if len(raw) > 2097152:
        raise ValueError('Unexpectedly large response')
    payload = json.loads(raw)
    if not isinstance(payload, dict) or payload.get('status') != 'success':
        raise ValueError('Unexpected provider response')
    return payload


def attempt(path, token):
    try:
        return read_config(path, token)
    except HTTPError as error:
        return {'unverified': True, 'http_status': error.code}
    except Exception:
        return {'unverified': True}


def records(payload):
    rows = payload.get('result')
    if not isinstance(rows, list) or any(not isinstance(row, dict) for row in rows):
        return None
    count = payload.get('count')
    if count is not None and int(count) > len(rows):
        return None  # An incomplete rule catalogue cannot prove a safe test.
    return rows


def main():
    credentials = read_private('hostaway.json')
    try:
        cached = read_private('hostaway-token.json')
    except FileNotFoundError:
        cached = {}
    account = str(credentials['account_id'])
    token = cached.get('access_token')
    if not token or cached.get('account_id') != account or cached.get('expires_at', 0) < time.time() + 60:
        auth = request_json('/accessTokens', auth={'grant_type': 'client_credentials', 'client_id': account,
                            'client_secret': credentials['client_secret'], 'scope': 'general'})
        token = auth['access_token']
        save_private('hostaway-token.json', {'account_id': account, 'access_token': token,
                                             'expires_at': time.time() + auth['expires_in']})
        time.sleep(1)
    report = {'checked_at_utc': datetime.now(timezone.utc).isoformat(),
              'scope': 'Configuration reads only. No payments or reservations created.', 'properties': []}
    payment = attempt('/guestPayments/autoPayment', token)
    rules = records(payment)
    report['auto_payment_rules_verified'] = rules is not None
    if rules is not None:
        fields = ('id', 'guestAutoInvoiceId', 'type', 'triggerEvent', 'triggerTimeDelta',
                  'paymentMethod', 'paymentProvider', 'flatFee', 'percentageFee', 'isRestOfPay')
        report['auto_payment_rules'] = [{field: row.get(field) for field in fields} for row in rules]
    else:
        report['auto_payment_http_status'] = payment.get('http_status')
    for listing in LISTINGS:
        row = {'listing_id': listing}
        fee_payload = attempt('/listingFeeSettings/' + listing, token)
        fees = records(fee_payload)
        row['fees_verified'] = fees is not None
        if fees is not None:
            fields = ('id', 'feeType', 'feeTitle', 'feeAppliedPer', 'amount', 'amountType',
                      'isMandatory', 'isQuantitySelectable')
            row['fees'] = [{field: fee.get(field) for field in fields} for fee in fees]
            row['optional_fee_count'] = sum(fee.get('isMandatory') not in (1, '1', True) for fee in fees)
        key_payload = attempt('/stripe/publishableKey/' + listing, token)
        result = key_payload.get('result')
        key = result.get('stripePublishableApiKey', '') if isinstance(result, dict) else ''
        row['hostaway_stripe_key_mode'] = 'test' if isinstance(key, str) and key.startswith('pk_test_') else 'live' if isinstance(key, str) and key.startswith('pk_live_') else 'unverified'
        # Persist only key mode, never the returned key or raw account response.
        report['properties'].append(row)
    save_private('hostaway-payment-preflight.json', report)
    print(json.dumps({'scope': report['scope'], 'auto_payment_rules_verified': rules is not None,
        'auto_payment_rule_count': len(rules) if rules is not None else None,
        'rules': [{field: rule.get(field) for field in ('type', 'triggerEvent', 'triggerTimeDelta', 'paymentProvider')}
                  for rule in report.get('auto_payment_rules', [])],
        'properties': [{field: row.get(field) for field in ('listing_id', 'fees_verified', 'optional_fee_count', 'hostaway_stripe_key_mode')}
                       for row in report['properties']]}))


if __name__ == '__main__':
    try:
        main()
    except Exception:
        raise SystemExit('Configuration read could not complete. Credentials and provider payloads suppressed. No booking/payment changes made.') from None
