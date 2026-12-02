# Silo Suites

Current staging delivery — 26 November 2026. Preserve the original Homepage, Hot Springs, Local Guide and theme header/footer. Custom design covers booking search/results, individual properties and checkout review.

## Install on WordPress staging

Follow [the staging installation guide](docs/STAGING-INTEGRATION-2026-11-26.md).

- [Booking 0.4.0](releases/silosuites-booking-0.4.0.zip): existing Hostaway browsing plus opt-in administrator-only Stripe test authorization diagnostics. Public checkout/reservations remain disabled. Prior staging browsing release: [0.3.15](releases/silosuites-booking-0.3.15.zip).
- [Design Importer 0.3.2](releases/silosuites-design-importer-0.3.2.zip): original media and seven native Elementor booking/property templates. It creates saved templates only; it never publishes or replaces pages.
- [Native template ZIP 0.3.2](releases/silosuites-booking-templates-0.3.2.zip): optional manual Elementor import after the importer installs media.
- [Client editing instructions](elementor/PROPERTY-IMPORT.md): photos, sleeping cards, icon lists and native popup containers.

Installing/importing does not update a copy already inserted into an existing Elementor page. Replace the old root once on a backed-up review copy. Select the seven new destinations in Tools → Silo Suites Booking to connect search, individual properties and checkout without changing original URLs.

Silo Suite 2 contains the supplied complete editorial example. The other four property templates have verified individual photos, provider room facts, live-data components, original host story and related rentals; their remaining original descriptions, sleeping details, amenities and policies still need migration/approval before launch.

## What works

Hostaway authentication/mapping, five individual properties, on-demand calendar reads, provider-calculated selected-date quotes, capacity/stay restrictions, eligible published reviews and ten-point ratings. All Four Silos is excluded from online inventory and inquiry messaging. Calendars cache for 60 seconds; quotes refresh availability. Reviews cache for 15 minutes. Property metadata refresh is an administrator action after provider setting changes.

WordPress Suite content owns card titles, excerpts, featured images and published Rates from values. Elementor owns editorial content and popup text. Those marketing fields do not override Hostaway quotes or get silently overwritten by provider changes. Header/footer and original marketing content remain outside this delivery.

Actual plugin/PHP reads against the real Hostaway account passed for all five properties on 26 November: metadata, 61 calendar days, a valid provider quote and eligible review responses. Fresh WordPress/Elementor testing covers native import/edit persistence, repeated import, importer deactivation, page routing and the search/property/checkout browsing journey. See [verification](docs/ELEMENTOR-VERIFICATION.md). Hostinger installation still needs the guide's acceptance checks after the user uploads these files.

## Booking operations still pending

Public payments and reservation creation remain disabled. On 1 December the user saved test keys privately; Stripe account-read access, hosted form/key pairing, a declined test card, retry on the same PaymentIntent, server-verified $1 manual test authorization and cancellation passed locally. Booking 0.4.0 adds that opt-in administrator diagnostic; it cannot capture or create Hostaway reservations. It is not configured or installed on Hostinger by this local work. A read-only configuration check found a 100% charge-on-reservation rule and live-mode Hostaway Stripe public keys for all five properties. Its applicability to the intended direct test still needs verification. Six optional listing fees were returned for each silo, and none for Dairy; eligibility and reservation/payment persistence remain unproven. An approved safe test procedure, reservation/payment lifecycle, duplicate/recovery handling, webhooks/reconciliation and provider inventory/message proof are required before calling the site booking-ready. A browsing quote is not an inventory hold. No live migration is authorized by this staging delivery.

For key entry with paste and reveal controls, run `python3 tools/configure_stripe_test.py --browser` locally. The one-use loopback form accepts test keys only and verifies secret-key account access through Stripe's read-only account endpoint before private storage. This does not prove publishable-key pairing, Hostaway account linkage, or payment operation. See [payment test procedure](docs/PAYMENT-TEST-PROCEDURE.md).

## HTML and Netlify design review

[Latest client preview](releases/silosuites-netlify-client-preview-2026-11-26-property-refinements.zip) is static design review with sample dates/prices and a dated anonymous public-review snapshot. It is not the WordPress installation package. Build it with `python3 tools/build_booking_review.py --with-review-snapshot`; [Netlify notes](docs/NETLIFY-CLIENT-PREVIEW.md).

Local HTML: run `python3 tools/serve.py` and open http://127.0.0.1:4173/stays.html. The server serves only prototype assets. Credentials stay in ignored private server configuration or .secrets, never in frontend files, templates, archives or chat.

## Rebuild releases

`python3 tools/build_elementor.py` builds the current booking-only templates and importer payload using elementor/release.json. `python3 tools/build_property_elementor.py` recognizes this scope and does not regenerate historical designs. Run `python3 tools/package_elementor.py` and `python3 tools/package_booking.py` only after required tests pass. Every changed delivered plugin build must use a strictly newer semantic version; immutable release checks must not be bypassed.

Earlier marketing redesigns and importer releases through 0.2.6 remain historical artifacts, not templates to deploy over the client's original site. See [client direction](docs/CLIENT-REVISION-2026-11-16.md), [implementation plan](docs/IMPLEMENTATION-PLAN.md), [Hostaway discovery](docs/HOSTAWAY-DISCOVERY.md) and [project history](docs/PROJECT-STATUS.md).
