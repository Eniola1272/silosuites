# Payment integration: current evidence and test procedure

3 December update: Booking 0.5.1 now implements the selected Stripe-TEST/real-Hostaway-test-reservation guest flow, disabled until administrator setup. Use [the current team test guide](GUEST-CHECKOUT-TEAM-TEST-2026-12-03.md). The 0.4.0 diagnostic milestone below remains historical. Actual real-reservation and remote delivery acceptance is still pending.

Status: 1 December 2026. Booking 0.4.0 adds administrator-only Stripe test authorization diagnostics. Hostaway and public checkout remain read-only. No live payment, Hostaway reservation or inventory mutation has been made. A real Stripe test-mode authorization was verified and canceled without capture.

The user saved test-mode Stripe keys privately and confirmed they belong to the account connected to Hostaway. Stripe account-read access and the actual Payment Element/key pairing passed locally. Only the five live properties are available for Hostaway testing. The user proposed manually cancelling test reservations afterward. This is a workable cleanup approach to assess, not yet an approved property/date/contact test or proof that a test payment can flow through Hostaway's live processor.

## Read-only evidence

`tools/hostaway_payment_preflight.py` accepts only GET requests for account auto-payment rules, listing fee settings and Stripe publishable-key configuration for the five mapped properties. Authentication can refresh the API token. It cannot call reservation, guest, charge, message or inventory endpoints. Responses are bounded, redirects refused and sanitized configuration saved privately. Neither tokens nor public key values are printed or retained in the report.

On 1 December:

- One auto-payment rule was returned: online-card charge, reservation trigger, zero-hour delta, 100%, zero flat fee. The provider field was null. Listing/channel applicability, execution timing and whether the rule attempts a charge without a saved payment method are not established by that record alone.
- Hostaway returned live-mode Stripe publishable keys for all five listings. That does not verify which connected Stripe account owns them or whether a separate custom test-mode payment can be associated with Hostaway.
- Each silo returned nine listing fee settings: six optional and three mandatory. Dairy returned no settings. A returned fee is not proof of eligibility, selectable quantities, correct taxes, or persistence on a completed reservation. No existing extra may be silently omitted.

These results are configuration reads, not an end-to-end reservation/payment test. Raw credentials and provider responses are excluded from deliverables.

## Private Stripe entry

Run `python3 tools/configure_stripe_test.py --browser`. Add `--no-open` to receive a local URL without opening a browser automatically. If an earlier terminal prompt is still active, cancel it with Ctrl+C first.

The one-use page binds to 127.0.0.1, uses no external UI assets, supports paste and show/hide, rejects live keys and cross-origin/foreign-host requests, and requires a per-run token. It makes only a Stripe GET /v1/account verification before using the existing private atomic file writer. Secret-key verification is not proof that the publishable key matches or that the account is the Hostaway-connected account. The page clears fields after a successful save and the server exits. The command times out after 15 minutes.

Ten automated synthetic tests and a headless Chrome smoke test passed, covering form entry/reveal/hide/submit/clear, live-key rejection, request boundaries, verification/save failures, credential suppression and duplicate submission. Those tests used fake keys and an in-memory saver, with no Stripe or Hostaway requests. The user subsequently submitted the form successfully and real secret-key account verification passed.

## Booking 0.4.0 diagnostics

Upload the new Booking ZIP as a replacement on private staging only when ready to configure it. No Elementor/importer update is needed for this administrator tool. Uploading the ZIP does not transfer the local private keys to Hostinger or enable guest checkout.

Server configuration requires `WP_ENVIRONMENT_TYPE` set to `staging`, `SILOSUITES_STRIPE_TEST_ENABLED` boolean true, and the test publishable/secret keys in `SILOSUITES_STRIPE_TEST_PUBLISHABLE_KEY` / `SILOSUITES_STRIPE_TEST_SECRET_KEY`. Environment-variable equivalents are supported (enable flag `1`). Never paste keys in Elementor, documentation or chat. HTTPS staging or loopback local HTTP is required; the tool fails closed in production or with live keys. Open Tools → Silo Suites Stripe test as an administrator.

The diagnostic authorizes a fixed $1 USD with manual capture through Stripe-hosted fields, reconciles the status on the server and cancels the test authorization. There is no capture, refund, guest or Hostaway operation. Declines stay on the same PaymentIntent; network uncertainty retries the persisted reference/idempotency key. Client/API secrets and card details are not stored in test records. Only provider-verified canceled tests can reset. A stale lock or creation unresolved after 23 hours needs investigation rather than silent recreation.

Synthetic PHP integration tests passed in a fresh isolated WordPress database with WordPress 7.0.1, PHP 8.2.29 and SQLite integration 1.8.0. All 3,507 copied core files matched the official WordPress checksum manifest. The existing Hostaway adapter and availability/quote tests also passed sequentially.

Actual Stripe/WordPress browser verification passed: hosted form and key pairing, declined test card, retry on the same intent, $1 USD manual authorization verified by the PHP server, no phone overflow at 390px, and provider-verified cancellation. No funds captured, no real card used, no guest email, and no Hostaway operation. The isolated PHP network boundary refused all external requests outside the Stripe test-intent paths. One browser run failed at the temporary QA login before reaching Stripe; after login verification the complete run passed. This is local proof, not remote staging acceptance.

Initial creation used the older `payment_method_types` parameter, which this API version rejected; it was corrected to documented `allowed_payment_method_types` for pinned API version `2026-11-18.endive`. A complete recent-test-intent read verified no matching intent before clearing the rejected local reference. No blind idempotency-key change was used.

Remaining payment acceptance includes authentication/SCA, full server-owned stay quotes/extras, reservation/payment linkage, signed webhooks, financial reconciliation and controlled live inventory blocking/cancellation. The $1 diagnostic is not production payment enablement.

## Controlled reservation test before public payment enablement

1. Verify the Stripe test connection and hosted payment form independently, without creating Hostaway reservations or collecting real card details. Label test payment success as test payment success; never display a confirmed stay without a verified Hostaway reservation.
2. Resolve the live payment rule's applicability and the supported reservation/payment linkage. Do not attach a Stripe test payment method to a live-mode Hostaway processor, switch the account's global processor to test mode, or disable automations for ordinary guests.
3. Prepare one specific listing, available arrival/departure in America/Denver, guest count, test contact controlled by the user, exact server quote/extras, and expected messages/charges. Record a concrete approved procedure before creating the reservation. Read-only discovery and a cancellation question do not authorize a live inventory write or money movement.
4. During the approved test, verify the reservation record, guest/extras/financial fields, selected dates becoming unavailable and duplicate/recovery behavior. Inventory and payment state must be reconciled through supported APIs; a browser success screen alone is insufficient. Never force overbooking.
5. The user can cancel the direct test reservation in Hostaway: Reservations → select the exact test → Cancel Reservation → confirm. Record the test ID and verify calendar availability afterward, including any provider cross-listing/channel propagation. Do not cancel any other reservation.
6. Check scheduled charges, payment status and messages separately. Cancellation does not recall messages already sent and must not be treated as a refund. Any live charge/refund requires a separately agreed operation; test-mode Stripe activity never proves the live payment path.

Hostaway documents [direct reservation cancellation and calendar release](https://support.hostaway.com/hc/en-us/articles/360034407293-Reservations-Delete-vs-Cancel-a-Reservation), [Stripe refunds as separate payment actions](https://support.hostaway.com/hc/en-us/articles/18904034424219-Guest-Payments-Refunds), and [configuration/reservation/payment endpoints](https://api.hostaway.com/documentation). Account-specific behavior still needs the controlled proof above.
