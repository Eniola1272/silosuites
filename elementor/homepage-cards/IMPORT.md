# Editable homepage property cards

Standalone native Elementor section **0.1.5**, separate from the seven-page booking kit. Use Booking **0.5.6** for current SVG actions and the existing Hostaway availability popups. The Design Importer is not needed for this section.

## Add it to the existing homepage

1. Back up the staging homepage. Install/replace Booking 0.5.6 and keep Elementor active.
2. Open **Templates → Saved Templates → Import Templates** and select `silosuites-homepage-property-cards-0.1.5.json`. If using the bundle ZIP, extract it first and import its JSON file. Elementor can show its normal warning because the template includes scoped styles and a small booking-link script; these are part of this reviewed section.
3. Edit the existing homepage with Elementor. At the current property-card section, open the template library folder → **My Templates**, then insert **Silo Suites — Editable homepage property cards v0.1.5**. Keep the existing section heading and surrounding homepage content. Remove the old card grid or shortcode once the new section is in place, so cards are not duplicated.
4. Update the page, clear staging caches and inspect the frontend outside the Elementor editor. Check all five properties, View suite destinations and each Check availability popup. This file does not publish or replace any page automatically.

The template references the client's public Media Library photos. The fresh Elementor import copied all five into the local Media Library. If hosting blocks a source download, select the matching bundled JPEG in that Image widget; all five backup photos are included under `photos/` in the bundle. Do not enable unrestricted SVG uploads: arrow SVGs are embedded and need no Media Library upload.

## What the client can edit

Use Elementor's Structure/Navigator panel. Each card is named after its property and contains native Image, Heading, Text Editor and Button widgets. Change its photo, Book Direct label, title, guest/bed caption, published Rates from line, button labels/colors and View suite link. Drag the named card container to reorder the cards. Layout uses three desktop, two tablet and one phone columns.

Keep **00 Card layout and local fonts — keep**, **99 Booking destinations — keep**, and the `ss-quick-silo-1` / `ss-quick-silo-2` / `ss-quick-silo-3` / `ss-quick-silo-4` / `ss-quick-dairy` button classes. These supply layout, SVG arrows, mapped staging destinations and the property-specific availability action. Runtime enhancement is disabled in the Elementor editor; SVG CSS fallback keeps the icons visible there. Explicitly edited custom View suite destinations are respected.

This native version is an editable snapshot, not an automatically generated property feed. Editing Suite content or Hostaway will not silently overwrite its card text/photos/rates. Add/remove cards manually if the published collection changes. Marketing rates do not set the checkout price. Hostaway still verifies dates, guest capacity and the full date-specific quote through Booking. The Dairy caption uses the current public maximum of **2 guests**, verified on 8 December 2026.

## Local verification

Fresh isolated WordPress 7.0.1 core verified against official checksums, Elementor 4.4.2, Hello Elementor and Booking 0.5.6. Elementor's real import API accepted the section: 27 native containers, 5 images, 5 headings, 15 text editors, 10 buttons and 2 HTML behavior/style widgets; no shortcodes. All five images resolved to local attachments; repeat import reused media. Native title/rate/color/image edits and card reordering persisted through Elementor save. The actual editor's Title control updated the preview and was restored.

Frontend checks cover native content, client-edited link preservation, mapped property-page destinations, per-property popup/capacity using a simulated provider, SVG arrows, phone/desktop layouts and overflow. Screenshots are stored in local test results. This is local import/design verification, not remote staging deployment, real reservation/payment or webhook acceptance. No live page was changed.

Fonts are locally embedded under the included SIL Open Font Licenses. No paid Elementor binaries, credentials, test contacts or guest records are included.
