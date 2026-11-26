# Current booking templates 0.3.2 — staging only

Use Design Importer **0.3.2** with Booking **0.3.15**. The Netlify ZIP and older property/homepage templates are not this WordPress delivery.

## What is included

Seven saved native Elementor templates: Our suites, Checkout review, Silo Suite 1, Silo Suite 2, Silo Suite 3, Silo Suite 4 and The Dairy Suite. They use your existing theme header/footer with Elementor Full Width. No Homepage, Hot Springs, Local Guide, header or footer replacement is bundled.

Silo Suite 2 is the full editorial example from the original supplied export, including sleeping cards, ten amenity previews and four editable popup containers. The other four templates have their own five photographs, provider room facts, booking panel, guest reviews, map, original host story and recommendations. Their complete original descriptions, sleeping photos, amenities and policies still need migration/approval before launch; do not duplicate Silo 2 facts into them.

## Installation

Follow [the complete staging guide](../docs/STAGING-INTEGRATION-2026-11-26.md). In brief:

1. Back up staging and its Elementor pages. Preserve original marketing pages and header/footer conditions.
2. Upload and activate Booking 0.3.15, then Design Importer 0.3.2 using Plugins → Add New → Upload Plugin. Replace the previous plugin when prompted.
3. With Elementor active, open Tools → Silo Suites Design → Import Silo Suites design. Wait for all seven templates. If automatic fetch fails, use Continue one step; do not repeatedly start parallel imports.
4. Create separate draft review pages. Use Elementor Full Width and insert the matching **v0.3.2** template from My Templates. Review, then make them Private for logged-in staging review or publish only behind staging's access protection. The importer never publishes or replaces a page.
5. In Tools → Silo Suites Booking, verify server credentials and refresh the metadata. Save the five exact listing mappings. Select the newly created pages under Booking page destinations and save.
6. Once the templates are inserted, the importer may be deactivated; keep Booking and Elementor active. Test the frontend outside the Elementor editor.

Installing/importing a template does not update a copy already inserted into a page. On a backed-up review copy, replace the old top-level property content with the current template once. Avoid duplicate roots, forms, IDs and scripts.

## Client editing

Open the actual page in Elementor, then Navigator/Structure. Property photos, title, paragraphs, sleeping cards, amenity icon lists, host story and buttons are native widgets. Icon-list items are editable individually. Change the icon, text or order through the normal widget controls.

Four source containers are named **Popup — About/Amenities/Rules/Cancellation — edit here**. They are visible as normal blocks in Elementor. Edit those native children, save, and check the frontend popup. These same containers move into dialogs; no separate JavaScript text copy is maintained. Update both the ten-item amenity preview and full amenity list when appropriate. Do not change structural CSS classes/IDs or remove **00 Booking page styles** / **99 Property behavior**.

The gallery uses the five native gallery images plus Silo 2's source sleeping images. Replacing those image widgets updates the photo viewer too. The runtime supplies thumbnail navigation, swipe, keyboard and focus behavior. It is disabled on the editor canvas.

## Booking data and ownership

The Shortcode widgets render production PHP components, not prototype fixtures:

- `[silosuites_search]`: live results and quote browsing.
- `[silosuites_search_form]`: compact homepage form opening the selected results page; insert manually into the original homepage only after backing it up.
- `[silosuites_booking property="silo-2"]`: property-specific live calendar/quote form.
- `[silosuites_facts property="silo-2"]`: capacity/room facts from the verified metadata snapshot.
- `[silosuites_rating property="silo-2"]` and `[silosuites_reviews property="silo-2"]`: eligible published review feed.
- `[silosuites_related_properties property="silo-2"]`: three other individual rentals.
- `[silosuites_checkout]`: revalidated on-site stay review, with payment/reservations disabled.

Never change the shortcode property to another suite unless converting the entire page and all its own content deliberately. Hostaway owns inventory, date-specific prices, capacity and operational data. WordPress → Suite content owns card titles, images, excerpts and published Rates from values. Native editorial copy remains on each Elementor page; it does not automatically overwrite or get overwritten by Hostaway.

Calendar reads are cached for 60 seconds; quote requests refresh availability. Eligible review reads are cached for 15 minutes. Refresh metadata in Tools after changing Hostaway room/currency/stay settings. No reservation/payment/webhook synchronization is enabled in this release. Stripe access and an approved transactional test remain outstanding.

The map is an approximate La Verkin reference. The exact location is not marked and is shared after booking. It uses Leaflet/OSM attribution and the unchanged logo clipped to a circle. No Open map action is included.

Bundled icons are locally authored SVGs with verified hashes. The importer permits only those bundled files during the import step; it does not globally enable SVG uploads. Fonts are locally embedded Playfair Display/Figtree under their included open licenses. No credentials, private guest data, paid addons or Netlify review snapshots are included.
