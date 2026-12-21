=== Silo Suites Booking ===
Contributors: homlay
Requires at least: 6.8
Requires PHP: 7.4
Stable tag: 0.5.8
License: GPLv2 or later

Server-side Hostaway live availability search, property mapping and quote calculation.

== Installation ==
1. Install and activate on the private WordPress staging site.
2. Configure SILOSUITES_HOSTAWAY_ACCOUNT_ID and SILOSUITES_HOSTAWAY_CLIENT_SECRET in private environment variables or wp-config.php. Never add credentials to Elementor, frontend JS, exports, logs or chat.
3. Open Tools > Silo Suites Booking and run the read-only connection check.
4. Map the five individual properties to the verified listing IDs.

By default Hostaway operations remain browsing only: authentication, listing metadata, calendar availability, price calculation and public review reads. Version 0.5.0 adds a separately enabled, access-code-protected staging guest TEST checkout that can create real test reservations for one administrator-approved suite/date window. It never attaches Stripe test payment methods to Hostaway or marks test money paid there. API tokens remain server-only. Provider error bodies are not displayed or logged.

This plugin is independent of Silo Suites Design Importer. Tools > Silo Suites guest checkout configures the opt-in staging guest flow. The existing checkout widget/shortcode switches to guest testing only after setup; no template reimport is required. Hosted Stripe TEST card fields authorize the server-owned Hostaway quote, then the service creates one real test reservation, verifies its details/finance and blocked dates, and captures the Stripe TEST payment. No real funds move and Hostaway remains unpaid. Live production checkout is not supported by this test release. Real account/inventory behavior must be accepted on staging before declaring booking synchronization verified.

Private team access requires a 16+ character code, a same-site browser session and CSRF protection. Tester contacts, quote snapshots and optional admin-entered Stripe/webhook secrets are encrypted using authenticated server-side encryption. Server constants/environment keys remain supported. Use a new controlled test email alias never used for a Hostaway reservation; an existing contact is rejected to avoid payment-profile reuse. Test reservations carry an explicit TEST name, source reference and host note. Normal Hostaway automations may still run. No payment method is attached to its live processor.

Stripe test and authenticated Hostaway webhook receivers queue idempotent server reconciliation; scheduled reconciliation and manual status/admin checks are also available. Real external webhook delivery and cron operation need acceptance checks on the host. An ambiguous reservation create is never repeated automatically; a persisted provider reference is searched instead. Unresolved orders/night locks fail closed for administrator investigation. Cancel real test reservations manually in Hostaway and check their state again before resetting the guest checkout. Captured Stripe TEST activity is not real money and must not be recorded as an offline live payment.

== Optional Stripe test diagnostics ==
Set WP_ENVIRONMENT_TYPE to local or staging, SILOSUITES_STRIPE_TEST_ENABLED to boolean true, and configure SILOSUITES_STRIPE_TEST_PUBLISHABLE_KEY / SILOSUITES_STRIPE_TEST_SECRET_KEY in protected server configuration. Equivalent environment variables are supported (enable flag: 1). HTTPS is required on staging; local HTTP is accepted only on loopback. This does not enable public checkout. Keys must be test-mode keys from the existing Hostaway-connected Stripe account.

Only an administrator with a valid REST session nonce can start, inspect, cancel or reset a test. The server fixes the amount at $1 USD, currency USD, cards only and manual capture. No capture endpoint exists. Retry the same test after a timeout; do not manually delete its local state. A server reference is stored before network I/O and reused with Stripe idempotency. After 23 hours an unresolved creation requires investigation rather than automatic recreation. A stalled request lock also fails closed for investigation. Reset is allowed only after provider-verified cancellation. Test records contain references/status only, no API/client secrets or card details. Credentials and this diagnostic are not automatically configured by uploading the ZIP.

Deactivate to stop the checkout and diagnostics. When guest testing is enabled, a one-minute reconciliation job is registered. Deactivation clears the plugin's recurring/single reconciliation hooks and preserves private order/settings records for investigation. Do not delete unresolved orders, night locks or server token caches as an attempted recovery. Define a retention/export/deletion procedure before production use; completed test orders are not automatically deleted.

== Changelog ==
= 0.5.8 =
Label checkout price components with their exact Hostaway fee-catalogue titles, matched by listingFeeSettingId. Apply the same labels to payment and receipt summaries, including existing test orders with a saved catalogue. Preserve all provider finance fields, amounts, quantities and totals.

= 0.5.7 =
Route the existing native homepage search to the configured results page with dates/guests. Do not inject a second search bar below it. No provider/payment changes.

= 0.5.6 =
Replace diagonal text arrows with inline SVG icons in dynamic availability cards and calendar actions, inheriting button text color and avoiding mobile emoji substitution. No pricing, reservation or payment behavior change.

= 0.5.5 =
Reuse the Explore other properties card design for All stay cards / silosuites_properties: white rounded cards, fixed landscape photos, Book Direct badges, client rates, olive availability buttons and outlined View suite links. Keep all published individual suites and use the existing section width with three/two/one responsive columns. No changes to Hostaway, checkout or marketing page content.

= 0.5.4 =
Keep the initial search prompt usable when a URL contains an invalid date: render Choose a date instead of throwing during label formatting. Includes the 0.5.3 search placeholder and 0.5.2 themed guest dropdowns.

= 0.5.3 =
Show an olive search icon and Search to see available properties prompt below the suite search before the first request. Hide the prompt on loading, results, empty results and errors; keep the homepage search-only widget unchanged. Includes 0.5.2 themed guest dropdowns. No Hostaway or payment behavior changes.

= 0.5.2 =
Theme property, search and availability guest dropdowns with client olive #81ad7b and white text. Preserve native form values and booking change events, keyboard navigation, Escape/Tab behavior and mobile/dialog placement. Remove the nested browser field border; keep page fields white and carry the search guest selection into the calendar. No payment, reservation or Hostaway adapter change.

= 0.5.1 =
Keep property-panel guidance accurate when guest testing is enabled. Prevent advancing from a failed extra reprice, display the checkout reference for recovery, and clear the used email alias when starting another test.

= 0.5.0 =
Add opt-in private-staging guest checkout with server-priced optional extras and finance snapshots, hosted Stripe TEST payment authorization/capture, real administrator-scoped Hostaway test reservations, reservation/finance/inventory verification, encrypted private records, same-site sessions/CSRF and team code. Add authenticated idempotent webhook receivers, scheduled/manual reconciliation and recovery without blindly retrying reservation creation. Preserve the 0.4.1 portrait-card fix. No live keys or live monetary payment enabled.

= 0.4.1 =
Constrain suite-card photos to a shared landscape frame with cover cropping, including portrait Silo Suite 4 images under Elementor's height:auto rule. Preserve related-card proportions and reserve image space before loading. No booking or payment behavior changed.

= 0.4.0 =
Add opt-in, administrator-only Stripe test authorization diagnostics with hosted Payment Element, fixed $1 USD manual authorization, server-verified status and cancellation. Reject live keys/production environments, require REST nonce/capability, persist idempotency before network I/O, reject mismatched test responses and block duplicate/concurrent or expired ambiguous retries. Public checkout and all Hostaway reservation/payment writes remain disabled.

= 0.3.15 =
Use singular room/bed/bathroom labels for a count of one in provider room facts and cards. No Hostaway adapter or transactional behavior change.

= 0.3.14 =
Add the reviewed inline property booking form backed by Hostaway calendars and quotes, selected staging page routing, a homepage-only search form and provider room facts. Preserve date/guest state across property and related widgets. Payment and reservation writes remain disabled.

= 0.3.13 =
Use a magnifying glass on Find a stay. Show three other-property cards across on desktop, two columns on tablets and one on phones. Retain Book Direct labels and exclude the current property.

= 0.3.12 =
Rename the property photo label to Book Direct. Destinations and booking behavior are unchanged.

= 0.3.11 =
Give date, guest and submit controls separate outlined areas with consistent spacing and alignment. Preserve the two-column phone layout and stack fields on very narrow screens. No search or booking logic changed.

= 0.3.10 =
Theme the date/availability popup in client olive with white text, preserving distinct selected, range, disabled and focus states. Other dialogs remain white. No date, quote or booking logic changed.

= 0.3.9 =
Show Book Now on property card images. Clip existing native template map-logo corners to match the circular marker design. No pricing or booking behavior changed.

= 0.3.8 =
Use white text on olive booking buttons, matching the client review preference. No booking or pricing logic changed.

= 0.3.7 =
Match the client olive #81ad7b. Add published Rates from copy to property cards, with defaults from the client homepage and an editable Suite content field. Keep marketing starting rates separate from Hostaway date-specific quotes, fees and tax.

= 0.3.6 =
Limit Explore other properties to two alternatives and use View all properties. Add a Property rating widget/shortcode sharing the public review response and its display rules; no fabricated rating for empty properties. Gallery composition is updated in the HTML review using verified property-specific photo sets.

= 0.3.5 =
Use consistent SVG date/guest chevrons. Add Explore other properties widget mode and shortcode, excluding the current suite and retaining valid search dates and guests. Offer only the five individual rentals. Host story/photo remain native editorial content for the reviewed Elementor layout.

= 0.3.4 =
Add cached, per-property Hostaway reviews with visible published text from supported sources, excluding Airbnb and private guest fields. Add a Guest reviews Elementor mode and shortcode, accessible review dialogs, retry and empty states. Remove the four-silo inquiry message from booking components and the Open map action from enhanced property templates. No reservation or payment operations added.

= 0.3.3 =
Use white backgrounds for booking widgets, checkout review, loading panels and availability popup summaries. Preserve visible calendar selection states.

= 0.3.2 =
Clarify the permanent inquiry-only group policy in setup/admin text and remove the unused group URL branch. Five individual properties are mapped for online booking.

= 0.3.1 =
Remove All Four Silos from the public rental catalog, search results, booking widget options and API property allowlist. Retain only the client-approved contact invitation. Use original-site font families with upright headings. Existing group data is retained privately; no reservation or inventory record is deleted.

= 0.3.0 =
Live calendar and provider-authoritative quote browsing with the documented version-2 priceDetails endpoint. Remove estimated fees/tax and unverified composite group quotes. Add client-editable property records, an Elementor Booking widget and shortcodes for dynamic cards, search, single-property booking and on-site checkout review. Enhance existing design card actions. Payment and reservation creation remain disabled pending Stripe/Hostaway test proof. No hosted checkout handoff.

= 0.2.1 =
* Bugfix: Ensure class-availability-service.php is packaged with the plugin to prevent fatal missing-file errors on activation.
* Phase 4 live availability and quote services: Hostaway calendar endpoint adapter, server-side America/Denver date validation, minimum-stay and capacity rules, multi-silo composite availability for All Four Silos, transient-backed calendar caching, quote generation with tax and fee line items, and public REST endpoints (/wp-json/silosuites/v1/availability and /wp-json/silosuites/v1/quote).

= 0.2.0 =
Phase 4 live availability and quote services: Hostaway calendar endpoint adapter, server-side America/Denver date validation, minimum-stay and capacity rules, multi-silo composite availability for All Four Silos, transient-backed calendar caching, quote generation with tax and fee line items, and public REST endpoints (/wp-json/silosuites/v1/availability and /wp-json/silosuites/v1/quote).

= 0.1.0 =
Initial development foundation: server-only Hostaway authentication, bounded listing metadata reads, token caching/refresh, redacted failures, admin diagnostics and validated property mapping. No live checkout or booking-sync claim.

== On-site components ==
Add the Silo Suites Booking widget in Elementor and choose All stay cards, Search, Single suite booking, Checkout review, or Guest reviews.
Shortcodes: [silosuites_properties], [silosuites_search], [silosuites_booking property="silo-2"], [silosuites_checkout], [silosuites_reviews property="silo-2"].
Create a WordPress checkout page at /checkout/ with the Checkout review widget or shortcode. Update Suite content records for editorial titles, descriptions and featured images. Refresh Hostaway metadata after updating this plugin so capacity, currency and stay limits are current.
Existing 0.2.6 design card actions are enhanced when the plugin is active; no fixtures are used in those live dialogs. Unknown/unmapped properties fail closed. All Four Silos is not an online rental option. The group inquiry message is also removed; old provider mapping settings cannot restore group booking.

Reviews are cached for 15 minutes. Only published guest-to-host reviews with bookingEngineVisibility=1, isHidden=0, isCancelled=0, a rating and public text are displayed. Airbnb text and unsupported channels are excluded. Counts and averages describe the displayed eligible reviews on Hostaway's 10-point scale. Guest names, private feedback and reservation IDs are excluded. Use Hostaway visibility controls to hide a review. A live WordPress connection and property mapping are required; no reviews are bundled into the plugin.

Explore other properties: [silosuites_related_properties property="silo-2"], or choose Explore other properties in the booking widget. Property selects the current suite to exclude. Cards use client-editable Suite content and verified provider metadata; no speculative rates are shown. Existing redesigned .sp-property pages receive this section automatically. Host story/photo remain native editorial content, not plugin-owned copy.

Title rating: [silosuites_rating property="silo-2"] or Property rating widget mode. Place it beside the native property title above the gallery, and give the reviews section the HTML ID sp-reviews. Ratings reuse the eligible visible review count and ten-point scale; unrated properties show No reviews yet. Related properties now show at most three alternatives, plus View all properties.

Card starting rates: edit Suite content > the individual property > Property card starting rate. Values are in USD; leave blank to hide the starting rate. These are published marketing prices, not live calendar prices or stay totals. Hostaway remains authoritative for the price after dates are chosen. Original published defaults: Silo 1 $150, Silo 2 $165, Silo 3 $165, Silo 4 $159, Dairy $159.

Staging page routing: Tools > Silo Suites Booking > Booking page destinations. Choose separate published/private WordPress pages for results, checkout and each individual property. Existing marketing pages and slugs are not changed.
Homepage search only: [silosuites_search_form]. Property room metadata: [silosuites_facts property="silo-2"]. Metadata is refreshed by the administrator; calendars are read on demand with a 60-second cache, quotes refresh the calendar, and eligible reviews use a 15-minute cache. No webhook/reservation/payment synchronization is installed in this build.
