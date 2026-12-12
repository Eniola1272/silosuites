# Booking templates 0.3.3 — staging

Use Design Importer **0.3.3** and Booking **0.5.7**. This delivery preserves the existing Homepage, Hot Springs, Local Guide and theme header/footer. It contains seven saved Elementor page templates: Our suites, Checkout review, and five individual property pages.

All five property templates now have native descriptions, space details, sleeping cards, ten illustrated amenity previews, categorized full amenities, house rules and cancellation content. Silo 2 retains its original export copy; the other four use the content supplied on 12 December, with spelling/punctuation corrections only. Dairy retains its construction/borrowed-photo notice and two-guest limit. The supplied Elevator amenity is included as supplied; the host should confirm its accuracy before publishing.

The hero contains five photographs. “View all photos” opens each complete accessible gallery: Silo 1: 28, Silo 2: 26, Silo 3: 28, Silo 4: 16, Dairy: 8. A fresh read-only Hostaway listing check supplied current URLs for all eight Dairy photographs, replacing the stale inaccessible links. The galleries use saved public listing metadata, not a continuous photo sync.

## Install and replace

1. Back up staging and save an Elementor revision or export of each existing property page.
2. Plugins → Add New → Upload Plugin: upload **silosuites-booking-0.5.7.zip**, replace the old version and keep it active. Existing settings and credentials are retained. This fixes native homepage search routing; it does not enable payment or create a reservation.
3. Upload **silosuites-design-importer-0.3.3.zip**, replace the old version and activate it.
4. Tools → Silo Suites Design → Import. Leave the page open until all seven saved templates are listed. Continue one step is available if automatic import pauses. The larger galleries add media; importing does not replace existing page content.
5. Open each existing property page in Elementor. Remove the old complete property root, then insert the matching **v0.3.3** template once from My Templates. Keep Elementor Full Width and the existing header/footer. Save to a review copy first if needed. Do not append the new complete page below the old one.
6. Keep the current Our suites and checkout pages if already correct. Updated versions are included for consistency, but their replacement is optional. In Tools → Silo Suites Booking, confirm the seven page destinations still point to the intended existing pages.
7. Clear Elementor generated files/data and the site/page cache. Test the homepage search: select dates/guests and submit. It should navigate to Our suites with those values and show one results search bar. Remove any old, manually inserted second results widget from the homepage; Booking no longer inserts one after submission.
8. Check every property’s description, sleeping images, amenity popup, rules, cancellation and gallery on desktop and phone. Test both View suite and Check availability. The importer can be deactivated afterward.

The separate native homepage-card template remains **0.1.5**; do not replace the original homepage with a historical redesigned template.

## Editing content and popups

Use Elementor Structure/Navigator. The property’s Overview, Sleeping, Amenities, House rule cards and Cancellation preview contain normal Heading, Text Editor, Image, Button and Icon List widgets. Reorder or edit them normally.

The four native containers named **Popup — About / Amenities / Rules / Cancellation — edit here** own their popup bodies. They are visible in the Elementor editor and become dialogs on the frontend. Edit these widgets directly; editing a visible preview does not automatically change its corresponding popup, so update both where the copy appears twice.

The first five native Image widgets make the hero. The **Full gallery — additional editable photographs** container holds the remaining gallery images. Add/reorder native Image widgets inside it; retain the image widget CSS class `ssc-gallery-extra-image`. Sleeping card images are independently editable, and clicking them opens the matching gallery image when it exists.

Keep the named styles/behavior HTML widgets: they provide local fonts, responsive layout, gallery, popup, sticky submenu, mobile booking drawer and approximate Leaflet map. Runtime is disabled in Elementor editor mode. Native image and text widgets remain editable with the importer deactivated.

Booking shortcode widgets own live operational data: facts, eligible reviews, availability, provider quotes, related-property links and checkout. Preserve their property slugs. Native editorial content, marketing Rates from values and gallery photos are snapshots managed in WordPress; they do not overwrite Hostaway. API credentials remain server-side.

This layout delivery does not verify external webhook delivery, actual reservation creation, payment capture or channel synchronization. Guest test checkout remains separately opt-in under the existing approved procedure; live production payments remain unavailable.
