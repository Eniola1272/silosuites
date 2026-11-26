# Current booking delivery verification 26 November 2026

Design Importer 0.3.2 and Booking 0.3.15 were exercised on an isolated fresh WordPress 7.1.5 / Elementor 4.4.2 / PHP 8.2.29 installation with SQLite integration 1.8.0. No Elementor Pro binary was bundled or required for these page widgets; the staging site's existing global header/footer setup is preserved and still needs its own review.

Seven real Elementor imports succeeded, with 44 original/locally authored media assets. Repeating import reused templates/media, and the original homepage settings stayed unchanged. A native Silo 2 popup heading and its color were edited through the Elementor document save API, persisted, and rendered in its moved dialog with the saved color. The importer was deactivated before frontend tests. Editorial structure uses native containers/headings/text/images/buttons/icon lists; PHP shortcodes supply dynamic booking/review/fact components. Four Silo 2 popup containers and seven icon-list widgets remained native.

`tests/current-staging-setup.php` covers import, idempotence, native saves and selected page routing permissions. `tests/current-staging-browser.mjs` covers five matching property galleries, ten icon amenities/full popup list, rating/reviews, three alternatives, phone gallery/drawer and date/guest state, narrow layout, homepage/results routing, fresh provider-calculated checkout review and blocked/error states. Its provider HTTP is explicitly synthetic, so no real reservation/payment can occur. `tests/booking-plugin.php` and `tests/booking-live-service.php` cover provider parsing, quote reconciliation, invalid input, missing dates/restrictions, permissions, caching and fail-closed errors. Standalone review, card-rate and group exclusion tests also pass.

Separately, `tools/verify_hostaway_wp_staging.php` exercised the actual PHP adapter inside WordPress against the real Hostaway account on 26 November. All five mapped properties returned metadata, 61 calendar days, one validated provider-calculated quote and eligible published review responses. Eligible review counts were Silo 1 52, Silo 2 62, Silo 3 34, Silo 4 11 and Dairy 0. Only aggregate results were printed. The probe allowed authentication, listings, calendars, price calculation and public-review reads; it did not access reservation/guest/payment/message operations and restored local test settings afterward.

The raw Silo 2 JSON was also imported through Elementor’s native local-source importer with the media installer deactivated: all 36 referenced asset URLs resolved to the local Media Library. `tests/current-staging-entrypoints.mjs` verifies the original-style homepage button CSS class opens the correct property calendar and reaches the selected WordPress checkout review without visiting the single-property page.

These checks verify the deliverable locally and its real provider read adapter. They do not verify Hostinger's current configuration, Elementor Pro/theme conditions, real phone hardware, payment processing, reservations, optional extras, webhooks, inventory holds or operational messages. The new files have not been installed remotely. Follow STAGING-INTEGRATION-2026-11-26.md and complete its acceptance checks after upload. Silo 2 has complete supplied editorial content; the other four properties' remaining original copy/policies/amenities still need migration and approval.

The earlier verification notes below describe historical releases and are not the current deployment instructions.

# Elementor homepage verification

## Header and footer release 0.1.1

Separate Header and Footer saved-section JSONs were imported through Elementor in the isolated WordPress site. Both include independent scoped styles and resolve the supplied logo to a local Media Library attachment. Their structure, no additional H1, homepage-targeted anchor links, repeat-import preservation, and access restrictions passed the integration checks.

Browser checks passed at 1440, 768, 390, and 320 px, including no horizontal overflow, local logo loading, correct homepage/phone links, and mobile navigation open/Escape. Desktop and phone screenshots of each standalone section were visually inspected. The previous 0.1.0 release ZIPs are preserved.

These are portable saved sections, designed to be inserted into new Header/Footer parts in Elementor Pro Theme Builder. Global display conditions are deliberately not assigned by the importer. Their actual Pro site-wide placement remains a staging setup step described in the import guide; verification here used standard Elementor section imports and isolated rendering.

## Initial homepage release 0.1.0

11 November 2026. Installer and template release 0.1.0.

The source export `elementor-3801-2026-11-11.json` was preserved. Its original property, family, Hot Springs, and guide photos were downloaded; the new no-pig logo was taken from the user's supplied original file. The new templates contain no borrowed global-style IDs, obsolete placeholder layers, reviews-script embeds, API secrets, or development-server links.

## Real WordPress import

An isolated WordPress installation was created under a temporary directory with a separate SQLite database. Existing Local sites and the live Silo Suites site were not changed. The environment used PHP 8.2.29, WordPress 7.0.1, and Elementor 4.4.0.

The actual Elementor import API accepted both the content-only and complete-page templates. The installer imported all 16 original assets into the Media Library and replaced the template's source image IDs/URLs with local attachments. The complete page contains 45 native containers, 33 headings, 7 images, 23 buttons, 12 text editors, and three small HTML widgets for scoped styles, search preview, and mobile navigation.

Integration checks passed for media/template reuse on repeat import, saving a native headline change, preserving that editorial change when importing again, exactly one native H1, resolving every referenced image to a real local attachment, and rejecting import when unauthenticated.

## Rendering and editing

Desktop and mobile screenshots were inspected from actual imported WordPress pages. Below-the-fold images were scrolled into view and decoded before full-page screenshots. The native search and mobile-menu behaviour were exercised. The verification script checks both page variants at 1440, 1024, 768, 390, and 320 px for horizontal overflow.

The browser checks passed for both page variants at every listed width. The actual WordPress administrator import button was exercised successfully. In the real Elementor editor, the native headline field was edited using keyboard input, the preview updated, and the original text was restored. Detailed results and screenshots are saved in the ignored `test-results/` folder; the editor loading overlay must finish before interacting with the sidebar.

Both imported pages also rendered in fresh HTTP requests with the installer deactivated. The installer was reactivated afterward in the isolated QA site. The packaged release therefore has no continuing frontend dependency on this importer.

## Limits

This verifies the homepage design import. It does not verify Hostaway availability, rates, payments, add-ons, guest messaging, site-wide Theme Builder conditions, physical-phone behaviour, or production Core Web Vitals. The date form is deliberately a preview. The importer does not replace the homepage or modify existing pages, and it can be deactivated after importing.

The complete JSON's portable logo reference is resolved by the installer. When importing that JSON manually without the installer, select the supplied logo in the two Image widgets. The direct content-only JSON relies on the original media host being reachable; the installer bundles originals and removes that dependency.


## Property release 0.2.1

Imported the 0.2.1 payload through Elementor's real template import API into the isolated WordPress 7.0.1 / Elementor 4.4.0 / PHP 8.2.29 site. All ten templates import; 21 original media assets are local. Property content contains 32 native containers, 29 headings, 24 Text Editor widgets, 8 Image widgets and 15 Button widgets. Four HTML widgets supply styles, the preview form, map mount point and interaction runtime. Four popup content containers remain native Elementor content.

`tests/elementor-property-import.php` verifies media remapping, native popup storage, repeat-import deduplication, and saved text edits. A native popup heading was saved with a new title, colour #123456 and 29px size. `tests/elementor-property.mjs` verified all three values in the opened frontend modal while the importer was deactivated. The runtime preserves Elementor's document CSS scope around portalled content, so native style edits survive opening a popup.

Browser checks cover both property-only and complete property pages, all four editorial popups, gallery, hidden-until-sticky Overview navigation, OSM tiles, the safe preview date form, and 768/390/320px widths. The real Elementor editor shows all four popup containers; clicking its native Heading control and typing updates the visible popup-content heading. No runtime modal is created in editor mode. Screenshots: `test-results/elementor-property-popup-editor.png`, `elementor-property-amenities.png`, `elementor-property-desktop.png`, `elementor-property-popup-mobile.png`, and complete-page equivalents.

This is a saved page template for Silo Suite 2, not yet an automated Theme Builder Single template connected to Hostaway property records. Other suites require property-specific content replacement. The booking form remains a design preview; no reservation/payment operation is implemented. Leaflet uses a labelled town reference until verified coordinates are available. No live site was modified.


## Resumable importer release 0.2.2

Staging exposed partial import progress with the monolithic importer, so the browser workflow now uses authenticated small steps: at most one new media asset or saved template per request. Native editorial content and popup structure are unchanged. It preserves completed version history and client edits, reports pending media correctly, and pauses safely on failed requests. The importer version, runtime constant, stable tag and package name increment together. Earlier archives remain unchanged.

Verification: `tests/elementor-batch-import.php` proves one-template steps, durable progress, old-history/edit preservation, deduplication, concurrent lock protection and anonymous rejection. `tests/elementor-batch-media.php` exercises one-image steps and the pending-media flag even with complete template history. `tests/elementor-batch-browser.mjs` verifies real nonce-bearing JSON requests and simulated network-failure pause/retry ending with ten saved templates. The original native import/security checks also run against this version. These are isolated local QA results; staging completion is recorded separately in STAGING-REVIEW.md.


## Importer 0.2.3 network recovery

Local WordPress/Elementor verification passed: PHP syntax, one-template batches, one-media batches, pending-media completion, preserved edits and old history, deduplication, locking, permission checks, and the real nonce-protected browser endpoint. The browser test aborted an automatic request, recovered via a standard POST and redirect, completed automatic retry, and verified the same standard submission with JavaScript disabled. Every path showed ten saved templates. Navigation waits prevent assertions against stale pages. Staging still needs the user to install this update and confirm completion; generic fetch failure alone does not identify its hosting cause.

## Reviewed homepage delivery 0.2.6 — 14 November 2026

Real local WordPress 7.0.1 / Elementor 4.4.0 import passed for all ten templates, with local media resolution, a single H1, native heading editing and saved-edit preservation, repeat-import deduplication, standalone header/footer scope and anonymous rejection. The homepage contains 58 native containers, 37 headings, 31 Text Editors, 14 images and 32 buttons; four HTML widgets supply styles, search, mobile navigation and homepage preview behaviour. Editorial review/FAQ/card content remains native.

Rendered browser checks passed for all six cards, straight View suite arrows, a property-specific sample booking dialog, explicit white/cream dialog backgrounds independent of prototype tokens, native FAQ disclosures, the custom date picker, phone overflow and count-free View all photos gallery opening. Earlier 0.2.5 archives are preserved; 0.2.6 includes the final self-contained dialog colour fix. The design popup does not use live Hostaway pricing or create bookings. No staging installation/page replacement was performed.
