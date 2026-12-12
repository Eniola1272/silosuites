# Property content and homepage search — 12 December 2026

Client request: populate the four incomplete individual property templates with the descriptions, sleeping arrangements, amenities, house rules and cancellation policies supplied in chat. Preserve Silo 2’s existing source content, the white design and original marketing pages. Fix the duplicated homepage search shown after submitting the native Elementor homepage form.

## Implementation

- Booking **0.5.7** routes `data-ss-design-search` submissions to the configured Our suites page, preserving check-in, check-out and guests. It no longer mounts a second complete search form beneath the native form. The existing date validation and ordinary GET fallback remain.
- Design Importer **0.3.3** bundles seven booking-only native templates. The original homepage/header/footer are not replaced. Updating/importing does not automatically overwrite pages already populated with older template copies.
- Four new property editorial records live in `shared/client-property-editorial.json`. Only spelling, casing, spacing and punctuation were cleaned. Silo 2 retains its original exported description and space list. No DI reference property facts, host text or reviews were copied.
- Every property has native overview/space, sleeping cards, ten illustrated preview amenities, a full categorized amenity dialog, house rules and cancellation text/dialog. Popup bodies remain native Elementor containers, with editor behavior disabled and frontend CSS scope retained.
- The supplied Elevator entry is retained in the four new amenity lists without independent verification. Host review is needed before publishing that factual claim. Dairy/Silo guest rules are kept separate: Dairy does not acquire the Children allowed rule that was only supplied for the silos.
- Dairy retains the construction/borrowed-photo notice above its gallery and in the full-screen viewer; sleeping images are labeled style references. Two sleeping options do not change its two-guest capacity.
- Five native image widgets form each hero. Further native image widgets form an editable additional-gallery container. The viewer includes those extra photographs and maps sleeping-card clicks to matching images, without counting duplicate sleeping photographs again.
- Cached property-specific galleries contain **28 / 26 / 28 / 16 / 8** accessible photos for Silo 1 / 2 / 3 / 4 / Dairy. Three old Dairy links returned HTTP 403. A fresh read-only Hostaway listing check returned seven replacement URLs, and all eight current Dairy images downloaded successfully. No reservation/payment operations were requested.
- Galleries and native editorial content are WordPress-managed snapshots. Inventory, live capacity, selected-date prices and eligible reviews remain Booking/Hostaway components. The client cancellation copy is not substituted for provider quote/payment logic.

## Deployment

Follow `elementor/PROPERTY-IMPORT.md`. Upload the two newer plugin ZIPs, run the Design import and replace each old complete property root with its matching v0.3.3 saved template once. Existing homepage property cards remain the separate native 0.1.5 section. Clear generated Elementor files and page caches after replacement.

This release does not change or exercise reservation/payment/provider synchronization. No live provider writes, card charges, remote template installation or production publishing are performed as part of this change.

## Verification completed locally

- Official fresh WordPress **7.2**, Elementor **4.4.2**, Hello Elementor **3.4.5**, PHP **8.2.29** and an independent SQLite database. No existing site configuration, guest database or provider credentials were copied into QA.
- Imported all seven templates and 121 verified media assets; repeated import reused assets/templates and preserved homepage settings. All five property templates contain four editable native popup containers and their expected gallery counts.
- Saved a popup heading/color through Elementor’s document API, verified the edited style on the frontend after deactivating the importer, and exercised a native popup heading’s actual Elementor editor control. Additional gallery images remained visible/editable in the editor; runtime dialogs were disabled there.
- Browser checks passed for all supplied descriptions, complete space lists, categorized amenity content, house rules and cancellation dialogs; ten outline amenity previews per property; five hero images; full-screen mobile gallery navigation, thumbnails and usable images; three related properties; and one movable booking form in the phone drawer.
- Native homepage HTML search navigated to the configured results page with dates and three guests preserved, one search bar and the expected capacity-filtered results.
- Existing property shortcut opened its calendar and carried dates/guests through a simulated provider quote into WordPress checkout review. No real provider reservation, payment, inventory or messaging write occurred.
- Release packaging passed version/header/stable-tag/changelog consistency, native-widget/ID checks, SVG/media hashes, payload parity and immutable ZIP checks. Both plugin archives match their source files byte for byte. `git diff --check` passed.

QA entry points: `tests/current-staging-setup.php`, `tests/property-content-browser.cjs`, `tests/current-staging-entrypoints.mjs`. The local provider fixture and browser network boundary prevent external account writes. This is local integration evidence; actual staging deployment and external booking/payment/webhook acceptance remain separate.
