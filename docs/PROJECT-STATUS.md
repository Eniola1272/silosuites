21 December 2026: Booking 0.5.8 labels generic checkout fee rows using each property’s exact Hostaway extra title and fee-setting ID. Prepayment/status/receipt and saved-order displays are covered; amounts and original reservation finance fields remain unchanged. Read-only real pricing, synthetic integrity and desktop/phone renderer checks passed. Plugin-only local delivery; no Elementor reimport or remote installation. See docs/CHECKOUT-FEE-LABELS-2026-12-21.md.

12 December 2026: Booking 0.5.7 fixes duplicate native homepage search by routing to the configured results page. Design Importer 0.3.3 populates all five native property templates with the client’s editorial/popup content and 106 accessible gallery images. Dairy keeps its construction/borrowed-photo notice; its eight current photo URLs were refreshed through read-only Hostaway metadata. See docs/PROPERTY-CONTENT-2026-12-12.md and elementor/PROPERTY-IMPORT.md. Local delivery only; existing staging pages require template replacement, and no payment/reservation sync acceptance is implied.

WordPress staging delivery — 26 November 2026: Booking 0.3.15 and Design Importer 0.3.2 integrate the reviewed booking design with live-data components. Seven native saved templates, four editable Silo 2 popup containers, five matching gallery photos per property, mobile gallery/drawer, three recommendations, custom staging page routing and homepage-only search insertion are supplied. No marketing/header/footer replacement. Silo 2 is the full source-content example; four other properties still need their remaining original editorial/amenity/policy content before launch. Follow STAGING-INTEGRATION-2026-11-26.md. No remote staging upload has been performed.

Verification: fresh WordPress 7.1.5 / Elementor 4.4.2 / PHP 8.2.29 with isolated SQLite; seven-template import, native edit persistence, popup CSS scope, no duplicate import, importer deactivation and connected frontend browsing tested using synthetic provider responses. Actual WordPress/PHP adapter reads against real Hostaway passed all five properties, each with 61 calendar days and a validated quote; eligible review counts 52/62/34/11/0. No reservations, payment, guest or messaging operations. Stripe access, transactional flow and webhook/reconciliation proof remain pending. Hostinger acceptance checks still require the user's upload and configuration.

Property refinements — 26 November 2026: HTML review adds ten distinct icon amenities and fuller sleeping cards to the sourced Silo 2 example; all five property pages share the framed booking form, persistent mobile booking launcher/drawer, and full-screen photo viewer with thumbnails, arrows, keyboard and swipe. The same form is moved into and returned from the phone drawer so selected dates/guests persist. Latest client ZIP: `releases/silosuites-netlify-client-preview-2026-11-26-property-refinements.zip`. No plugin or Elementor conversion in this review; Booking remains 0.3.13. No staging/live changes.

Search icon and three-card recommendations — 23 November 2026: Find a stay uses a magnifying glass, Book Direct image labels are retained, and Explore other properties has three desktop cards with tablet/phone adaptations. Matching build: Booking 0.3.13. Latest client ZIP: `releases/silosuites-netlify-client-preview-2026-11-23-search-icon-three-cards.zip`. No staging change.

Book Direct labels — 23 November 2026: property photo badges now say Book Direct in the preview and Booking 0.3.12. Client artifact: `releases/silosuites-netlify-client-preview-2026-11-23-book-direct.zip`. No navigation, pricing, booking logic or staging change.

Search partitions — 23 November 2026: the suite search now has distinctly outlined date/guest fields and a separate aligned action. Matching WordPress styles are Booking 0.3.11. Client artifact: `releases/silosuites-netlify-client-preview-2026-11-23-search-partitions.zip`. No staging update or operational change.

Olive date popup — 23 November 2026: the check-in/check-out picker now uses client olive with white text. Distinct selected/range/disabled/focus styling and phone behavior are retained. Matching WordPress styling is Booking 0.3.10. Client preview: `releases/silosuites-netlify-client-preview-2026-11-23-olive-calendar.zip`. No staging update or booking logic change.

Card action label — 22 November 2026: Our suites result links now remain View suite after date selection; sample totals/fee captions are removed from inside those actions. Published starting rates and booking/checkout totals remain. New Netlify archive: `releases/silosuites-netlify-client-preview-2026-11-22-card-actions.zip`. Plugin remains 0.3.9; staging is unchanged.

Map and card refinements — 22 November 2026: exact-location-after-booking copy, a clean circular map logo and Book Now image labels are in the latest Netlify preview. Matching card/native-marker styles are packaged in Booking 0.3.9. No staging page, coordinates, source logo artwork or booking logic changed.

White text on olive buttons — 22 November 2026: the latest HTML/Netlify preview and Booking 0.3.8 use white button text. Palette, card rates and booking behavior remain unchanged. Client archive: `releases/silosuites-netlify-client-preview-2026-11-22-white-text.zip`. No staging update performed.

Client olive and published card rates — 19 November 2026: #81ad7b is the current booking accent. Our suites and recommendation cards show Rates from using the client homepage values. Booking 0.3.7 adds a client-editable marketing starting-rate field; Hostaway quote calculations are unchanged. Latest client bundle: `releases/silosuites-netlify-client-preview-2026-11-19-olive.zip`.

White Our suites update — 19 November 2026: explicit pure-white page/search/card surfaces are included in `releases/silosuites-netlify-client-preview-2026-11-19.zip`, with the existing dated review snapshot. No plugin code or staging page changed.

Netlify client-sharing build — 18 November 2026: `releases/silosuites-netlify-client-preview-2026-11-18.zip` packages the latest booking design with static, anonymous eligible public-review snapshots. No API credentials/backend are needed on Netlify. See NETLIFY-CLIENT-PREVIEW.md for upload steps, scope and extracted-archive testing. No hosted deployment is claimed; plugin version remains 0.3.6.

Gallery and rating layout — 18 November 2026: every local property example now has five property-specific photos, one large/four small, a title rating above the gallery, and two recommendations with View all properties. Booking 0.3.6 matches the two-card behavior and provides a title-rating widget/shortcode. Gallery composition remains in HTML review for later native Elementor conversion. Staging is unchanged.

Property sections and controls — 18 November 2026: each local individual property example now has Meet your hosts (original client photo/copy), four other properties excluding the current suite, and SVG dropdown chevrons. Booking 0.3.5 includes matching control styles and a dynamic related-properties widget/shortcode. Native host-section conversion, full WordPress/staging validation and deployment remain pending; original marketing pages are unchanged.

Review update — 18 November 2026: Booking 0.3.4 adds per-property cached Hostaway review widgets and accessible full-review popups. Local review sections show the public cache for the four silos and an honest Dairy empty state. The Open map link and group inquiry message are removed. PHP live read-only adapter proof and desktop/mobile browser checks pass; no staging deployment or full WordPress integration test has been performed for this release.

White background update — 18 November 2026: the local booking pages, panels and popups now use white. Booking 0.3.3 includes matching widget styles. Staging and the original marketing pages have not been changed.

# Current direction — 16 November 2026

The client wants the original marketing site preserved. Custom design now focuses on booking/search/checkout, using existing copy, US spelling and consistent upright typography. All Four Silos is removed from online catalogs, widgets and quote/calendar access. Its inquiry invitation was also removed on 18 November. See CLIENT-REVISION-2026-11-16.md for the first revised HTML property example and booking-only Netlify package. Earlier homepage redesigns are historical and must not replace the original Homepage, Hot Springs or Local Guide. No live/staging page was changed during this revision. Stripe access remains pending; payment and reservation submission remain disabled.

# Latest booking work — 15 November 2026

Booking plugin 0.3.0 implements the documented Hostaway price calculator, verified provider fee/tax components, fail-closed calendar rules, editable suite records, Elementor/shortcode live browsing components and a WordPress checkout review. An actual non-transactional account probe succeeded for five listing URLs, calendar data and a full itemised quote. See BOOKING-0.3.0.md for the separate synthetic/local evidence.

The user requires checkout entirely inside WordPress and confirms Stripe as the existing processor. Stripe test access, payment-method/auto-payment proof, extras, reservation lifecycle and operational sync tests remain required. Payment/reservation submission is not enabled. All Four Silos is disabled pending actual mapping/relationship verification. No new plugin upload, page publishing, real reservation or payment was performed on staging in this turn.

# Silo Suites implementation status

## Booking Plugin 0.2.1 released — 14 November 2026

Booking plugin version `0.2.1` packaged into `releases/silosuites-booking-0.2.1.zip`. It includes:
- Fix for missing `class-availability-service.php` file packaging that caused the fatal error on activation.
- Phase 4 live availability and quote services: Hostaway calendar adapter, server-side America/Denver date evaluation, composite group blocking for All Four Silos, transient-backed 5-minute calendar caching, and quote calculations with tax and cleaning line items.
- Public REST endpoints: `GET /wp-json/silosuites/v1/availability` and `GET /wp-json/silosuites/v1/quote`.

## Remote staging connection confirmed — 14 November 2026

The user configured `SILOSUITES_HOSTAWAY_ACCOUNT_ID` and `SILOSUITES_HOSTAWAY_CLIENT_SECRET` in `wp-config.php` on the Hostinger staging server (`darkseagreen-butterfly-103736.hostingersite.com`). 

Remote Hostaway authentication succeeded via **Tools → Silo Suites Booking**. The live snapshot returned the 5 active listings:
- **143823**: SILO 2 Luxury King Bed / Sleeps 5 (5 guests, 2 bed, 3 beds, 1 bath)
- **143824**: Silo Suites – Silo 1 (4 guests, 1 bed, 2 beds, 1 bath)
- **143825**: Silo Suites – Silo 4 | Honeymoon Suite with Soaker Tub | Sleeps 4 (4 guests, 1 bed, 2 beds, 1 bath)
- **143826**: Silo Suites – Silo 3 / King Bed Main floor +Queen and Sofa Twin Sleeper Upstairs (5 guests, 2 bed, 3 beds, 1 bath)
- **603415**: Dairy Suite Near Zion Park and Hot Spring (4 guests, 1 bed, 2 beds, 1 bath)

All five listings are mapped to their respective slots. `all-silos` remains unmapped pending creation and cross-listing setup in Hostaway.

## Latest staging status — 12 November 2026

The user reports that the Design Importer 0.2.3 import succeeded after using the recovery update. Treat the staging import as user-confirmed complete; older deployment notes below are historical. Assembly of the imported templates into review pages, global header/footer conditions, and frontend staging review remain outstanding. Booking 0.1.0 remains a diagnostics-only build; live checkout and synchronisation are not enabled by importing templates.

## Current assessment

Design and client editing are well advanced. The site is not booking-ready. Checkout, live availability and booking synchronisation are not enabled in the new build. A rough overall assessment is around halfway to production; this is a scope assessment, not a timeline or a verified percentage. Integration proof can materially change the remaining work.

| Area | Implemented | Still required |
| --- | --- | --- |
| HTML design | Home, stays/search, six property variants, Hot Springs, Local Guide; mobile layouts and sample journey | Client review, complete factual content, remaining refinements |
| Elementor | Homepage, header/footer, Silo Suite 2 property page; native editable popup content; actual import/editor checks | Other suite content and photos; stays/search, Hot Springs and guide conversion; staging integration |
| Listing facts | Silo Suite 2 original export and photos | Five listing identities/room counts returned by API; verify group listing, Dairy direct-booking availability, policies, precise map location |
| API connection | Secure local helper; new server-side booking plugin 0.1.0 diagnostics and mapping; fixture-tested | Local API authentication succeeded; five listing identities recorded. Configure WordPress staging separately; resolve group listing |
| Availability and pricing | Sample date/capacity/group tests | Real provider calendars, restrictions, all-in quotes and fresh revalidation |
| Checkout | Source widget reference and documented candidate hosted route | Verify published booking website, every extra, current processor, payment/reservation outcomes |
| Sync | Parent/child fixture rules | Confirm actual Hostaway cross-listings, channel updates, messaging, webhook/reconciliation behaviour |
| Launch | Local QA and versioned packages | Private staging, real-device tests, performance/SEO, operational acceptance, backup/rollback and written launch approval |

## Technique: what works and what needs care

Native Elementor containers keep text, photos, layouts and popup content editable. The real editor and saved popup style/text changes have been tested, including frontend rendering with the importer deactivated. Elementor does not itself reserve inventory or process a Hostaway booking.

The current saved pages are static per-property pages. Duplicating a page requires replacing its property facts, photos and all popup content. The amenity preview and full popup list are separate native blocks and must both be updated. The navigation anchors and popup CSS IDs are functional hooks: preserve them when rearranging content. Saved reusable popup sections are copies, not synced global records.

For production, move shared interaction/booking behaviour from embedded template code into the versioned functional plugin, while keeping the editorial containers native. This avoids updating code separately on every page and prevents API rates, availability and payment rules from being editable text. Template content can remain editable while a dedicated widget/shortcode owns the booking area. Hostaway must remain the source of live inventory and transaction data.

## Next sequence

1. Completed: privately configure local credentials and authenticate/read five listings. WordPress server configuration remains separate.
2. Resolve the All Four Silos listing not returned by the API; verify its relationships, Dairy publication/availability and remaining source facts.
3. Prove the complete Hostaway-supported checkout route with optional extras and the existing processor. Document any domain handoff and keep the payment page outside an iframe.
4. Connect live search, availability and booking components through the server plugin; preserve dates/guests and provider totals.
5. Under an approved test procedure, verify reservation/payment outcomes, group blocking, channel updates, automations and recovery.
6. Finish remaining Elementor pages and publish only after staging acceptance.


## Confirmed environments — 12 November 2026

- Staging WordPress: https://darkseagreen-butterfly-103736.hostingersite.com/
- Final WordPress domain after approved migration: https://silosuites.com/
- User-provided Hostaway screenshot shows Page 1 of 1, five listings total, each marked Live, including Dairy. This corroborates the five listing identities returned by the API. A separate All Four Silos listing is not shown; group setup remains unresolved.
- The Live badge is evidence of the dashboard status only. It is not proof of direct-booking availability, checkout/payment or linked inventory behaviour.
- WordPress administrator/server access and an approved booking/payment test procedure have not yet been established. No changes have been made to the remote staging site.
- Browser access was unavailable during this review; failure to retrieve the site through a tool is not evidence that the site is down.


## Staging review update — 12 November 2026

Signed-in WordPress dashboard access now works through native Chrome UI. A 718.64 MB local Duplicator backup was created before changes and marked available for disaster recovery. The installed plugin list and template library were inspected. Custom plugin installation is awaiting the browser tool's required confirmation. Existing Home content v0.1.0 was found; the latest property/popup package is not installed yet. The dashboard shows an expired Elementor Pro subscription notice. See STAGING-REVIEW.md for the concrete environment, backup evidence and next actions. Checkout and sync remain unverified.


## Staging plugins installed — 12 November 2026

Design Importer 0.2.1 and Booking 0.1.0 are installed and active on the confirmed Hostinger staging site. Their Tools pages are available. Home content and Complete homepage v0.2.1 have been observed; the full property/popup/media import still requires verification. The Booking page correctly reports missing server credentials and disables its connection check. Local Hostaway authentication remains verified separately. Hosting/server configuration access is now needed to connect the remote plugin securely; no secret was copied into WordPress during installation. Checkout and booking sync remain unverified.


## Ready local update

Importer 0.2.2 is built and tested to process imports in small resumable requests. It has not been installed on staging because Chrome window access became unavailable. The remote installed importer remains 0.2.1, and full template/property-draft verification is still pending. This distinction is independent of the Hostaway credential/configuration and checkout work.


## Design synchronisation — 14 November 2026

Design Importer 0.2.6 brings the reviewed exterior hero, six native property cards, source-labelled guest reviews, Natural Tan story, image-led guide, FAQs and revised closing invitation into Elementor. Header/footer and the custom date picker are retained. The HTML gallery button no longer includes a photo count; Elementor already used count-free wording, retained in this delivery. Homepage quick booking is a labelled sample-calendar preview, not a live checkout connection. Existing staging pages need their inserted template content replaced explicitly; an importer update alone cannot change those instances without overwriting editorial work. No remote installation or page replacement was performed in this turn.
