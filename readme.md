# Silo Suites

Latest plugin update — 7 December 2026. Booking 0.5.4 is a local search-placeholder/UI release; upload it to staging and clear caches. The user’s 3 December screenshot confirms the preceding guest-test checkout is installed, enabled and privately configured on staging; no completed remote reservation/webhook proof has been supplied. Native template delivery remains 26 November 2026. Preserve the original Homepage, Hot Springs, Local Guide and theme header/footer. Custom design covers booking search/results, individual properties and checkout review.

## Install on WordPress staging

Follow [the staging installation guide](docs/STAGING-INTEGRATION-2026-11-26.md).

- [Booking 0.5.4](releases/silosuites-booking-0.5.4.zip): adds the initial suite-search prompt and themes guest dropdowns in client olive with white text and includes the 0.5.1 checkout implementation. Adds opt-in, private staging guest checkout using Stripe TEST payments and real administrator-scoped Hostaway test reservations. Includes optional extras, encrypted private records, recovery, authenticated webhook receivers and the 0.4.1 card-image fix. **Disabled until configured on staging; real Hostaway write/delivery acceptance remains pending.** Follow the [team test setup](docs/GUEST-CHECKOUT-TEAM-TEST-2026-12-03.md). Prior browsing release: [0.3.15](releases/silosuites-booking-0.3.15.zip).
- [Design Importer 0.3.2](releases/silosuites-design-importer-0.3.2.zip): original media and seven native Elementor booking/property templates. It creates saved templates only; it never publishes or replaces pages.
- [Native template ZIP 0.3.2](releases/silosuites-booking-templates-0.3.2.zip): optional manual Elementor import after the importer installs media.
- [Client editing instructions](elementor/PROPERTY-IMPORT.md): photos, sleeping cards, icon lists and native popup containers.

Installing/importing does not update a copy already inserted into an existing Elementor page. Replace the old root once on a backed-up review copy. Select the seven new destinations in Tools → Silo Suites Booking to connect search, individual properties and checkout without changing original URLs.

The 7 December search-placeholder update (Booking 0.5.4) adds an olive search icon, Search to see available properties, and a short instruction below results-page search before the first request. It is removed when searching begins, with existing results/no-match/error feedback retained. Homepage search-only widgets stay unchanged. Local browser review passed at 1440/390/320px, including initial no-network state, valid-link loading, results, no matches, errors and invalid URL date fallback. Upload the plugin and clear caches; no Elementor reimport is needed. Not installed remotely by the agent.

The 7 December dropdown update needs only Booking 0.5.2 and cache clearing, not an Elementor reimport. Guest menus in the property panel, search and date dialog use #81ad7b with white text; closed fields stay white without the nested native-select border. Local Chromium checks passed for pointer/touch, keyboard/typeahead/Escape/Tab, native form values, quote callbacks, dialog/panel guest continuity, sticky overflow and phone drawers at 1440/768/390/320px. The ZIP installed in isolated WordPress and availability, provider-quote and guest-checkout regression suites passed with synthetic providers. This does not verify Safari/VoiceOver or install the change on Hostinger. Payment/reservation/webhook logic is unchanged.

The 2 December card-image fix needs only the Booking 0.4.1 plugin update and cache clearing, not an Elementor reimport. Using the real 1350×900 Silo 2 and 600×900 Silo 4 photos, local browser verification reproduced the mismatched heights with Elementor's later height:auto rule, then confirmed equal 3:2 frames at 1440, 1024, 768, 390 and 320px, aligned desktop titles, preserved related-card proportions and no horizontal overflow or runtime errors. No Hostaway/payment behavior changed; this is local verification, not a remote staging deployment.

Silo Suite 2 contains the supplied complete editorial example. The other four property templates have verified individual photos, provider room facts, live-data components, original host story and related rentals; their remaining original descriptions, sleeping details, amenities and policies still need migration/approval before launch.

## What works

Hostaway authentication/mapping, five individual properties, on-demand calendar reads, provider-calculated selected-date quotes, capacity/stay restrictions, eligible published reviews and ten-point ratings. All Four Silos is excluded from online inventory and inquiry messaging. Calendars cache for 60 seconds; quotes refresh availability. Reviews cache for 15 minutes. Property metadata refresh is an administrator action after provider setting changes.

WordPress Suite content owns card titles, excerpts, featured images and published Rates from values. Elementor owns editorial content and popup text. Those marketing fields do not override Hostaway quotes or get silently overwritten by provider changes. Header/footer and original marketing content remain outside this delivery.

Actual plugin/PHP reads against the real Hostaway account passed for all five properties on 26 November: metadata, 61 calendar days, a valid provider quote and eligible review responses. Fresh WordPress/Elementor testing covers native import/edit persistence, repeated import, importer deactivation, page routing and the search/property/checkout browsing journey. See [verification](docs/ELEMENTOR-VERIFICATION.md). Hostinger installation still needs the guide's acceptance checks after the user uploads these files.

## Guest checkout testing and remaining acceptance

On 3 December the user confirmed Stripe test cards with clearly labelled real Hostaway test reservations. Booking 0.5.1 implements that opt-in staging flow, authorized only for one configured individual suite/date range and a private team code. It authorizes the full provider quote, rechecks dates/totals/extras, creates the real test reservation, verifies its finance and blocked nights, and captures Stripe TEST money. No test card is attached to Hostaway and it stays unpaid there. Private contact/settings records use authenticated encryption. Ambiguous creates are reconciled by the persisted source reference rather than re-sent. Signed/authenticated webhook receivers and scheduled/manual reconciliation are implemented; real delivery must still be accepted on the host.

Actual Stripe TEST authorization/capture/refund of a $395 fixture quote passed, with Hostaway simulated. The native local WordPress guest-browser flow also passed using real Stripe-hosted test fields, actual guest cookies/access/CSRF, declined-card retry, test capture/receipt and phone layout; that test payment was refunded and its simulated reservation canceled. Actual new Hostaway quote parsing with a quantity extra passed separately after preserving its nullable finance aliases. Synthetic WordPress integrity tests and guest-screen fixture checks passed, including blocking payment preparation after a failed extra reprice. During those local development tests no real Hostaway reservation was created and no live funds moved. The user subsequently supplied a staging screenshot confirming installed/enabled test checkout, stored keys and an approved Silo 1 test window; actual reservation and callback acceptance remain unverified. The suite/date and controlled tester contact must be configured for the first real test. This is not production checkout enablement; server/channel/automation/webhook/SCA acceptance and live financial linkage are still required. A browsing quote is not an inventory hold. No live migration is authorized.

For key entry with paste and reveal controls, run `python3 tools/configure_stripe_test.py --browser` locally. The one-use loopback form accepts test keys only and verifies secret-key account access through Stripe's read-only account endpoint before private storage. This does not prove publishable-key pairing, Hostaway account linkage, or payment operation. See [payment test procedure](docs/PAYMENT-TEST-PROCEDURE.md).

## HTML and Netlify design review

[Latest client preview](releases/silosuites-netlify-client-preview-2026-11-26-property-refinements.zip) is static design review with sample dates/prices and a dated anonymous public-review snapshot. It is not the WordPress installation package. Build it with `python3 tools/build_booking_review.py --with-review-snapshot`; [Netlify notes](docs/NETLIFY-CLIENT-PREVIEW.md).

Local HTML: run `python3 tools/serve.py` and open http://127.0.0.1:4173/stays.html. The server serves only prototype assets. Credentials stay in ignored private server configuration or .secrets, never in frontend files, templates, archives or chat.

## Rebuild releases

`python3 tools/build_elementor.py` builds the current booking-only templates and importer payload using elementor/release.json. `python3 tools/build_property_elementor.py` recognizes this scope and does not regenerate historical designs. Run `python3 tools/package_elementor.py` and `python3 tools/package_booking.py` only after required tests pass. Every changed delivered plugin build must use a strictly newer semantic version; immutable release checks must not be bypassed.

Earlier marketing redesigns and importer releases through 0.2.6 remain historical artifacts, not templates to deploy over the client's original site. See [client direction](docs/CLIENT-REVISION-2026-11-16.md), [implementation plan](docs/IMPLEMENTATION-PLAN.md), [Hostaway discovery](docs/HOSTAWAY-DISCOVERY.md) and [project history](docs/PROJECT-STATUS.md).
