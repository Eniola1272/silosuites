# Netlify client design preview — 23 November 2026

Deliver `releases/silosuites-netlify-client-preview-2026-11-26-property-refinements.zip`. This package contains the current booking/search/property/checkout design only. The original marketing homepage, Hot Springs and Local Guide are linked on the unchanged live website.

## Upload

1. Unzip the archive into a folder.
2. Open [Netlify Drop](https://app.netlify.com/drop).
3. Upload the extracted folder containing `index.html` and `assets` (not the source project or the WordPress plugins).
4. Share the resulting Netlify preview URL with the client. Open Our suites first, then any property page.

No build command, PHP server, plugin installation, API key or environment variable is required. Netlify's [manual deployment instructions](https://docs.netlify.com/deploy/create-deploys/#drag-and-drop) require the built/output folder; manual upload does not run a build.

## Included

- The five individual properties, five property-specific gallery photographs each, title ratings, hosts section, and two other-property recommendations with View all properties.
- Playfair Display and Figtree served locally, with their licenses.
- Photo, amenities, source-content, house-rule and review popups; mobile navigation; sample date/guest selection; disabled payment review.
- A dated snapshot of already-eligible, anonymous public review display fields: Silo 1 (52), Silo 2 (62), Silo 3 (34), Silo 4 (11), Dairy (0). Each property page labels the snapshot date, 18 November 2026. Dairy shows No reviews yet.
- Netlify redirects, JavaScript MIME headers, robots/noindex instructions, and root-level index.html.

The snapshot is public testimonial content already approved for the property review sections. Only text, rating, source label and submitted month are exported, plus property-level totals/average and snapshot timestamp. Guest/reviewer names, reservation IDs, private feedback, raw provider records, credentials and PHP are excluded. An export validation gate rejects review text containing email/phone contact patterns. Snapshot JSON exists only in the generated distribution and delivery archive, not source fixtures. Airbnb text remains excluded.

## Build again

```sh
python3 tools/build_booking_review.py --with-review-snapshot
```

This reads the existing private, filtered review cache; it makes no Hostaway requests. To refresh the eligible review content beforehand, run the separate read-only `python3 tools/cache_hostaway_reviews.py`, then rebuild. The standard build without the flag remains a booking-only static archive without embedded reviews.

## Scope and verification

Dates, availability, prices and checkout are demonstrative. The preview does not reserve dates, charge payments or sync a booking. Review content is a saved snapshot rather than a live feed. All API reads required for the review design have been replaced in this distribution with static JSON paths; the local development API and production WordPress integration are unchanged.

The delivered ZIP is extracted into a clean temporary folder and served by an ordinary static HTTP server for `tests/netlify-client-preview.mjs`. Checks cover the root collection, all property pages, static rating/review content, five-photo galleries, two recommendations, source host content, dialogs, phone overflow/navigation, demo checkout, and absence of Hostaway/local API requests or missing files. This verifies the archive locally; it does not claim a Netlify deployment or a staging update.

No plugin code changed for this build; Booking remains 0.3.6. No original live or WordPress staging page is changed.

19 November update: Our suites now explicitly paints the full page canvas, search fields, listing cards, image placeholders, empty-results area, header and footer pure white, including the Netlify root page. Olive buttons and selected filters remain. The review snapshot is still dated 18 November. This is a standalone preview/CSS build; no plugin update or staging change.

19 November olive/card-rate update: the current bundle uses #81ad7b and Rates from values from the preferred live homepage, corroborated by the original export. This preserves upright Playfair Display/Figtree styling and white backgrounds. Published starting rates are separate from date-specific totals. The corresponding WordPress changes are Booking 0.3.7; no staging update is performed.

22 November update: olive action buttons and selected olive filters now use white labels/icons in the preview; Booking 0.3.8 matches the olive related-property button style. The olive remains #81ad7b and page backgrounds stay white. No operational code or staging page changed.

22 November map/card update: the area note and marker popup explain that the exact location is shared after booking. The original logo is clipped into one clean circular marker with no extra pulse ring; no image artwork or coordinates changed. Suite/recommendation image labels say Book Now and retain their existing property-detail destinations. Booking 0.3.9 supplies matching card labels and legacy native-map corner clipping; map editorial copy remains part of the HTML/native-content conversion.

22 November card action update: date-selected result cards retain View suite instead of replacing the link label with a sample total and fee/tax caption. Rates from copy, date/guest carry, availability filtering and booking/checkout quote summaries are preserved. The production plugin already keeps View suite separate from its card quote; no plugin code/version change is required (remains 0.3.9).

23 November update: the date picker uses #81ad7b with white headings, date labels, days and controls. Dark-green selection endpoints/action and a translucent range distinguish active dates; unavailable days remain crossed out and dimmed. Other dialogs/page backgrounds stay white. Booking 0.3.10 includes matching availability-popup styles; behavior and staging remain unchanged.

23 November search partitions: check-in, check-out and guest controls now each have a complete outlined box, with even gaps and a separately aligned olive submit button. Desktop stays four columns; phones use a clear two-by-two grid and very narrow screens stack. Matching widget styles are Booking 0.3.11. Search logic, the olive calendar and white page backgrounds are unchanged.

23 November label update: collection and other-property photo badges now say Book Direct. The existing property-detail destinations and View suite actions remain unchanged. Matching WordPress build: Booking 0.3.12.

23 November combined update: Book Direct photo labels are retained; Find a stay uses a white magnifying-glass icon. Explore other properties shows three alternatives in a desktop row, two columns on tablets and one on phones, excluding the current suite. Matching plugin: Booking 0.3.13. No booking logic or staging update.

Verification: the extracted client ZIP passed the static preview browser checks for all five properties, snapshot reviews, galleries and popups, mobile navigation, and disabled sample checkout. Focused preview and plugin-widget checks confirmed the search icon, Book Direct labels, current-property exclusion, three/two/one columns at 1440/768/390 px, and no horizontal overflow. Desktop recommendation cards and the phone search button were visually inspected. Plugin packaging, PHP/JavaScript syntax and whitespace checks passed. No staging upload or live booking operation was performed.

26 November property refinements: the latest archive uses ten icon amenities, fuller sleeping cards and the client's original photos/copy in the Silo 2 example. All five property pages share a framed booking form, sticky desktop panel, and phone booking drawer; the form is reused so its selected dates/guests survive closing, reopening and resizing. The phone photo viewer fills the screen and includes thumbnails, circular arrows, keyboard and swipe controls. White backgrounds, #81ad7b actions, five-photo page galleries, three related cards and original marketing navigation remain. Booking 0.3.13 and Elementor templates are unchanged; these are HTML review changes only.

Validation: the extracted archive passed `tests/netlify-client-preview.mjs`. `tests/property-refinements-browser.mjs` checks the ten displayed and fourteen full-dialog amenities, sleeping cards, sticky desktop panel, date-label/icon spacing, 390/320px drawer state/focus and review flow, photo thumbnails/arrows/swipe, responsive form restoration and overflow. Desktop section and phone drawer/gallery screenshots were visually inspected. No actual phone hardware test, WordPress import, staging update or live booking/payment operation is claimed.
