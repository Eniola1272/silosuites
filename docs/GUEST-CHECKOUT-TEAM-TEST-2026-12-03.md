# Guest checkout team test — Booking 0.5.1

This release implements the test mode selected by the user: **Stripe test cards, with clearly labelled real Hostaway test reservations**. It does not enable live monetary payments or mark Stripe test money paid in Hostaway. No real Hostaway reservation was created during local development, and this ZIP has not been installed on Hostinger by the agent.

## Enable it on WordPress staging

1. Upload `releases/silosuites-booking-0.5.1.zip` through Plugins → Add New → Upload Plugin. Replace the installed Silo Suites Booking plugin and keep it active. Existing Hostaway settings/mapping and the 0.4.1 card-image fix are retained. No new Elementor/importer/template upload is needed.
2. In Tools → Silo Suites Booking, confirm the Hostaway connection and five mappings are still valid. Confirm the Checkout destination points to the page containing the current Checkout widget or `[silosuites_checkout]` shortcode. Use the WordPress staging site, not the static Netlify preview.
3. Open **Tools → Silo Suites guest checkout**. Choose one suite and a future check-in/check-out range the team can temporarily block. This is the test window; all other dates/properties remain browsing-only at checkout.
4. Paste the same Stripe **test** publishable and secret keys into this page. The keys saved on the Mac are not transferred by a plugin upload. The setup fields support paste and a show/hide checkbox; blank fields keep previously stored values. Set a private team access code of at least 16 characters. Do not put any of these values into chat, Elementor, or a public link.
5. Read/check the acknowledgement for real test reservations and Hostaway automations, check **Enable guest checkout for the team on staging**, and save. Clear the staging page/CDN cache. HTTPS is required; the supplied staging hostname is recognized without changing wp-config.php. Production domains cannot run this test checkout.
6. Open the normal booking journey in a private browser window, choose the configured suite/dates, and continue to the existing WordPress checkout page. Enter the private team code. If the URL contains different dates, use the displayed button to switch to the configured test window.

Hostinger access is not needed just to enter Stripe keys or the test window: the new administrator page stores them privately with authenticated encryption. If a firewall, REST restriction or global site password blocks callbacks, its configuration may still need adjustment.

## First end-to-end test

Use a **new email alias the tester controls that has never been used for a Hostaway reservation**, plus a phone they control. Existing reservation contacts are rejected before a payment is created to reduce payment-profile reuse risk. Do not use a real guest identity or real card details.

Review the Hostaway-calculated stay total, fees/taxes and selected extras. Selectable quantities are re-priced by the provider. Click **Update extras and total** after changing extras; contact fields remain filled, and consent must be confirmed for the current review.

For the first payment, use Stripe's success test card `4242 4242 4242 4242`, a future expiry and a three-digit test CVC. Card entry stays in Stripe-hosted fields. [Official Stripe test values](https://docs.stripe.com/testing).

Expected sequence:

1. Stripe test authorization succeeds for the server-calculated total.
2. WordPress rechecks availability and the full price/extra breakdown.
3. Hostaway receives one direct-channel reservation without a payment card, forced overbooking, or a paid flag. Its guest name begins TEST; source/host note identify the exact test reference and state that no live payment occurred.
4. WordPress retrieves that reservation and verifies the source, suite, dates, guests, currency, total and finance components, then checks that the stay nights are blocked in Hostaway.
5. Only then does WordPress capture the Stripe TEST payment. The receipt displays the Hostaway reservation ID and explicitly labels payment as test mode with no real money paid.

If a result is uncertain, use **Check this checkout** or the administrator's **Reconcile this test** button. Do not make another reservation to resolve a timeout. An ambiguous Hostaway create is searched by its saved source reference and is never automatically submitted again. Processing/night locks fail closed for investigation rather than expiring into a duplicate booking.

In Hostaway, inspect the test reservation's dates, guest count, optional extras and total. Inspect Guest Payments for pending/failed automatic charges: this account has a 100% charge-on-reservation rule. The plugin does not attach test payment methods to its live processor or mark the reservation paid. Do not add a real card to the test reservation. Existing scheduled charges and operational messages are separate from the Stripe test transaction.

Then **cancel the exact test reservation manually in Hostaway**, verify inventory release there and on the connected channels, and use Check this checkout/Reconcile again so WordPress observes cancellation. Cancellation is not a refund. Stripe test payments involve no real funds; if desired, refund the test transaction from Stripe's test dashboard. Use a new controlled email alias for another independent reservation test.

## Webhooks and ongoing reconciliation

The Tools page shows the exact callback URLs, last authenticated event timestamps and last scheduled reconciliation timestamp.

- In Stripe **test mode**, configure the displayed Stripe endpoint for PaymentIntent events and paste that endpoint's test `whsec_…` secret into the setup page. Raw-body signature verification, timestamp tolerance, duplicate-event handling and server-side payment retrieval are implemented.
- In Hostaway's unified webhook settings, configure the displayed Hostaway endpoint with Basic Auth username `ss-checkout` and a private password of 24–128 characters. Enter the same password in WordPress. The callback authenticates, queues only matching local orders, and verifies provider state again. Dedicated Basic credentials are scoped to this route and do not grant WordPress access.
- Check actual delivery success in both providers and the UTC timestamps on the Tools page. A firewall/private-site plugin must allow these specific authenticated callbacks. A global HTTP password may need endpoint exceptions. Never place credentials in callback URLs.
- Guest status checks, manual reconciliation and the scheduled one-minute sweep provide recovery paths. Verify that scheduled runs actually execute on Hostinger; a configured cron hook alone is not proof. Do not rely on a laptop server for hosted callbacks.

Do not call webhook/channel synchronization accepted until real delivery, blocked dates and cancellation propagation are observed on staging.

## Verification already completed locally

- Actual new guest JavaScript/CSS with explicit browser fixtures: private access, complete itemized total, optional quantity changes, retained contact fields, consent, declined payment/retry, receipt polling, no duplicate start, and no overflow at 1440/768/390/320px. These visual tests simulated Stripe's UI and Hostaway responses; they did not create reservations.
- Isolated WordPress/PHP synthetic integration: guest session/CSRF and production guards, authenticated encryption, unknown/dropped extras, full finance persistence, Stripe-create/Hostaway-create/capture timeouts, duplicate/concurrent requests, taken dates, changed prices, cancellation observation, signed/replayed events and scoped Basic Auth. Existing browsing/quote and fixed Stripe diagnostic regressions passed.
- Actual Stripe TEST API through the new full-quote service: $395 fixture total including two optional units, manual authorization, capture after a simulated Hostaway reservation, repeated status with no second booking/capture, and verified refund. No real Hostaway calls, real cards or live funds in that test.
- Native local WordPress guest-browser flow also passed with actual cookies/access-code/CSRF handling and real Stripe-hosted test fields: optional quantity pricing, declined card/retry, test authorization/capture, simulated Hostaway verification, receipt and phone layout. Its exact test payment was refunded and its simulated reservation canceled. Hostaway remained a strict local simulator; this did not prove a live Hostaway write.
- Actual Hostaway metadata/calendar/fee/price reads through the new checkout parser: Silo 2, two January nights, base quote $438.56 and $576.56 with one selected quantity-based extra. Six optional fees and four selected finance components were validated. These were temporary read/calculation observations, not promises of current prices or held dates. Real nullable aliases were preserved rather than invented; no reservation/card/payment endpoint was permitted by that probe.

The final immutable 0.5.1 ZIP was installed into the isolated WordPress instance. Guest-checkout integration, existing booking/availability, provider quote and Stripe diagnostics regression suites all passed against the installed ZIP. PHP/JavaScript syntax, archive/source equality, version consistency, credential-pattern scan and whitespace checks also passed. This local installation is separate from Hostinger staging.

## Acceptance still required

The first real Hostaway create/receipt and financial-field round trip, inventory/channel blocking and cancellation, real guest/host automation behavior, hosted callback delivery, browser authentication/SCA and staging-specific guest sessions remain acceptance checks. The user confirmed Stripe-test/real-reservation mode; the suite/date choice and private tester contact must be supplied/configured before that inventory test. Live production payments require a separate supported Hostaway/Stripe financial linkage and live rollout; switching keys alone is not supported by this build.

Completed test records are retained privately for investigation, not automatically deleted. Define retention, export/deletion, alerts and recovery ownership before production use. Keep backups with the server salts needed to decrypt private records.
