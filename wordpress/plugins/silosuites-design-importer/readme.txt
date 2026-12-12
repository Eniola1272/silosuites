=== Silo Suites Design Importer ===
Contributors: homlay
Requires at least: 6.8
Requires PHP: 7.4
Stable tag: 0.3.3
License: GPLv2 or later

Installs original media and seven current booking/property Elementor templates. Preserves original marketing pages and theme header/footer.

== Installation ==
1. Keep Elementor active. Install Silo Suites Booking 0.5.7 or later for the live-data components.
2. Upload and activate this ZIP as a WordPress plugin.
3. Open Tools > Silo Suites Design > Import Silo Suites design. Wait for all seven saved templates; Continue one step is available if automatic fetch fails.
4. Insert each v0.3.3 template once into a separate draft/private staging page using Elementor Full Width. Do not replace the original Homepage, Hot Springs, Local Guide, header or footer.
5. In Tools > Silo Suites Booking, refresh metadata, save the five property mappings and choose the seven staging page destinations.
6. Review desktop/phone, pricing, routing and edited popup content on the frontend before any production decision.

The importer creates saved templates and Media Library assets only. It never publishes, replaces existing pages, changes Theme Builder conditions, connects to Hostaway or creates bookings. An administrator with unfiltered_html capability must run it. Editorial/popup content uses native Elementor widgets; functional styles/map/gallery/sticky/drawer behavior stay in the named HTML widgets. Property shortcodes use the separate Booking plugin; no prototype fixtures or review snapshots are included.

All five templates contain client-supplied descriptions, sleeping cards, amenities, house rules and cancellation content in native editable widgets and popup containers. Full available galleries are bundled: 28/26/28/16 photos for Silos 1/2/3/4 and eight current Dairy photos. Dairy retains its construction and borrowed-photo notice. Native page content is not automatically overwritten by Hostaway.

The importer can be deactivated after insertion. Repeating an import reuses this version's saved templates and images and preserves client edits. Updating the plugin/importing a new version does not update content already inserted into a page. Use a backed-up review copy to replace the old root once; do not duplicate complete templates on one page. Bundled SVG icons are verified and temporarily permitted only during the controlled import; arbitrary SVG uploads are not enabled. Font and Leaflet licenses are included.

== Changelog ==
= 0.3.3 =
Populate all five property templates with supplied editorial/popup content and complete accessible galleries. Keep five hero images, native editing, Dairy disclosures, and original marketing pages. Requires Booking 0.5.7 for corrected homepage search routing.

= 0.3.2 =
Remove the browser default dialog width limit so the native photo viewer fills the phone viewport. Retain narrow-phone form stacking and locally embedded fonts.

= 0.3.1 =
Refine native Elementor sticky navigation and remove the duplicate heading/frame from the mobile booking drawer. No provider operation change.

= 0.3.0 =
Import only the current seven booking/property templates and original media; no marketing page or header/footer redesign. Native editable Silo 2 popup/sleeping/amenity content, five-photo galleries, mobile photo viewer and booking drawer. Uses Booking 0.5.7 or later for real provider data.

= 0.2.6 =
Synchronise reviewed homepage with native editable six-stay cards, exterior hero, guest reviews, tan family story, image-led guide and FAQs. Preserve custom calendar and footer. Gallery button has no photo count.

= 0.2.4 =
Replaced browser default date inputs in search bar with the custom interactive date-picker dialog (including Utah timezone validation, day range selection and direct query navigation), updated footer with pure black Homlay logo artwork, and updated hero action styling.

= 0.2.3 =
Add a standard one-step form submission that works without fetch or JavaScript, keep admin requests on the current origin, and explain network/login failures. Every submission remains bounded and resumable.

= 0.2.2 =
Import media and templates through small, resumable authenticated requests to avoid a long single import on shared hosting. Preserve completed steps and editorial edits; show accurate progress and pause/retry messages.

= 0.2.1 =
Preserve native Elementor document styles inside editable popup dialogs and refine property heading spacing.

= 0.2.0 =
Added native Silo Suite 2 property templates, four editable popup-content sections, a portable popup runtime, sticky Overview navigation, and a Leaflet area map. Bundles property export photographs. Popup content is edited directly in the property page; separate saved sections are reusable copies. No live booking or checkout.

= 0.1.1 =
Added independent header and footer saved-section templates, each with self-contained styles. Standalone navigation anchors now target the homepage from every page. Updated installer to import all four templates while preserving 0.1.0 releases and prior editorial edits. Mobile navigation closes on link selection, Escape, and outside clicks.

= 0.1.0 =
Initial local-media installer and native homepage templates based on the supplied current-homepage export and approved HTML direction.
