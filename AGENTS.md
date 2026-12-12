# Silo Suites project instructions

## Current client direction — 16 November 2026

- 12 December: full supplied property editorial and native popup content is included in Design Importer 0.3.3. Booking 0.5.7 routes the existing native homepage search to results without inserting a second search form. Galleries bundle 28/26/28/16/8 accessible photos; Dairy URLs were refreshed via read-only Hostaway metadata. Preserve Dairy construction/borrowed-photo disclosures and its two-guest capacity. See docs/PROPERTY-CONTENT-2026-12-12.md.

- 8 December: deliver homepage property cards as a separate native Elementor saved-section template so the client can edit card content and layout; this supersedes the shortcode recommendation for that homepage section. Keep live availability actions connected to Booking. Use SVG diagonal arrows, never emoji-prone text arrows, in homepage search/card booking actions.

- 7 December homepage exception: update only the existing property-card area to match the Explore other properties cards, using the dynamic All stay cards widget/shortcode. Show all five published individual properties; preserve the rest of the homepage.
- 7 December: booking guest dropdown menus use client olive #81ad7b with white options; closed fields remain white. Theme property/search/date-dialog controls consistently while preserving native values, capacity/quote changes, keyboard selection and mobile-drawer behavior.

- 26 November HTML review: show ten sourced amenities with individual outline icons, fuller sleeping cards with image labels and existing client text, a framed booking form with calendar/guest icons, a phone booking launcher/drawer preserving the same form, and a full-screen photo viewer with thumbnail strip and circular previous/next controls. Use the supplied DI screenshots for layout only. Keep white surfaces. Native Elementor/plugin migration follows design review; do not imply the HTML revision is already installed.
- Preserve the original live Homepage, Hot Springs and Local Guide designs and client wording. Work on their performance and a minimal availability-search insertion, not a marketing-page redesign.
- Suite search fields have distinct complete borders and spacing: check-in, check-out, guests and submit. Keep the phone grid clearly separated and stack on very narrow screens (23 November).
- Exception to white popup backgrounds: the date/availability picker uses #81ad7b with white text, with distinguishable selected/range/disabled states (client review, 23 November). Other dialogs stay white.
- Olive buttons and selected olive filters use white text and inherited white icons (client review, 22 November).
- Find a stay uses a magnifying-glass icon, not an arrow. Other-property cards use three desktop columns, two tablet columns and one phone column (23 November).
- Property-card photo badges say "Book Direct" (23 November), replacing "Book Now" on the collection and recommendation cards.
- Property-card action links remain "View suite" after date selection; do not replace their label with a calculated total. Keep Rates from separately and retain quote totals in booking/checkout summaries.
- Client olive is #81ad7b (19 November), superseding the brand-board olive for current booking designs. Property cards use the client’s published "Rates from" copy; starting rates are editable marketing content and never override a Hostaway quote.
- Our suites/search canvas, cards and search fields must also stay pure white (client reconfirmed 19 November); retain olive action/selected-filter accents.
- Background preference confirmed 18 November: white for the custom booking pages, panels and popups; olive remains an accent. Preserve the original marketing pages.
- Custom design is limited to search/results, individual property booking pages and checkout. Review HTML first; use the supplied DI Home Rentals image for layout reference only. Never copy its property facts, host biography, badges or reviews.
- Use existing client copy, original photography and the client's palette. Use US spelling (favorite). Do not introduce "distinctive" or new promotional descriptions. Keep headings upright and fonts consistent. Original export typography includes Playfair Display and Figtree.
- Property-page layout: five property-specific gallery images (one large, four small), rating beside the title above the gallery, and three other-property recommendations in a desktop row with a "View all properties" link. Reference images supply layout only.
- All Four Silos is no longer offered. It must never appear as a rental card, available result, calendar/quote/checkout property or widget property selector, even if old mapping/group-verification options exist. As of 18 November, remove the four-silo inquiry message too; do not advertise group reservations.
- The earlier redesigned homepage and importer homepage deliveries through 0.2.6 are historical concepts. Do not deploy them over the original marketing pages. Use tools/build_booking_review.py for the current client preview; it packages booking pages and links marketing navigation to the unchanged live site.
- See docs/CLIENT-REVISION-2026-11-16.md for scope, content provenance and evidence.

## Project direction

- Read `docs/IMPLEMENTATION-PLAN.md` and `docs/HOSTAWAY-DISCOVERY.md` before implementation.
- Design and review the site as a local HTML/CSS/JavaScript prototype before Elementor conversion.
- Use the supplied brief and brand board as the design authority. Preserve the original logo artwork.
- Build editorial content as native, rearrangeable Elementor elements. Use a custom PHP plugin for booking functionality.
- Hostaway remains the system of record for inventory, rates, add-ons, reservations, guests, payments, and operational messaging.
- Verify account capabilities before treating custom checkout, add-ons, tokenised payments, inventory holds, or embedding as supported.
- Never silently lose an add-on or replace the client's current payment-processing arrangement.

## Mandatory plugin versioning

The user requires a version update for every plugin update.

- Every changed plugin build delivered for testing or installation must have a strictly newer semantic version.
- This includes changes to PHP, JavaScript, CSS, dependencies, and packaged resources. Never replace a released ZIP with changed content under the same version.
- Start the first installable development build at `0.1.0`; first accepted production release is `1.0.0`.
- Keep the plugin header, canonical runtime version, stable tag, asset cache versions, changelog, and ZIP name consistent. Track schema versions separately when migrations are needed.
- Add release validation once code exists; document the version change in the final implementation report.
- Changes limited to planning documents or the standalone HTML prototype do not imply that a plugin version already exists.

## Data and environment

- Never place credentials or personal guest data in source, fixtures, Elementor exports, logs, or chat.
- Keep API credentials on the server. No direct browser-to-Hostaway calls.
- Use `America/Denver` date-only semantics for stays; use UTC for operational timestamps.
- All Four Silos shares inventory with the individual silos. Validate the provider relationship, not just the visual filter.
- Use explicit fixture/demo data in the local prototype and simulate payment without collecting card details.
- Keep staging private and do not publish or alter the live site without the written approval required by the brief.
- Do not send messages to outside parties without explicit instructions.
- Account/booking operations must follow the approved test environment and procedure; read-only discovery is not permission to charge, refund, cancel, or alter inventory.

## Delivery quality

- Keep `readme.md` accurate about what exists and what is planned.
- Verify genuine Elementor import/editability on a fresh supported WordPress installation before calling templates importable.
- Package the Elementor kit separately from the custom plugin. Exclude secrets and paid third-party binaries.
- Test booking integrity and duplicate/recovery scenarios, as well as layout and phone usability.

## Elementor delivery

- Current staging release (26 November): Design Importer 0.3.2 and Booking 0.3.15. Use docs/STAGING-INTEGRATION-2026-11-26.md. Seven booking-only saved templates preserve original marketing/header/footer. Silo 2 is the complete supplied editorial example; migrate the other properties' own remaining copy before launch. No payment/reservation/webhook synchronization claim.
- The original reference export is `elementor-3801-2026-11-11.json`; preserve it unchanged.
- `tools/build_elementor.py` dispatches the current booking-only scope to `tools/build_current_booking.py`. Historical homepage templates through 0.2.6 are retained as artifacts, not included in the current payload.
- Canonical release version: `elementor/release.json`. Keep the design-importer PHP header/runtime constant, readme stable tag/changelog, payload, and ZIP names consistent.
- `tools/package_elementor.py` rejects changes to an existing release ZIP without a version increment. Do not bypass that check.
- The design importer only installs media and saved templates. Keep it independent of Hostaway credentials and booking operations; imported editorial content must work with the importer deactivated.
- Current property HTML widgets contain styles, the Leaflet map and interaction behavior. Editorial content and popup bodies stay native. Shortcode widgets render the Booking plugin's real-data components; do not export the prototype's sample search/calendar into the current WordPress delivery.

- Property templates: run `tools/build_property_elementor.py` after `tools/build_elementor.py` before packaging; it recognizes the current scope and does not regenerate historical designs. Native popup containers own editorial content; `elementor/current-booking-runtime.js` supplies current behavior (property-runtime.js is historical). Preserve Elementor document CSS scope when moving content into dialogs, and disable runtime behavior in editor mode. Read `elementor/PROPERTY-IMPORT.md` for client editing instructions.
