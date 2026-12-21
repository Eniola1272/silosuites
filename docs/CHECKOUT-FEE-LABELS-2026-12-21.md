# Checkout fee labels — Booking 0.5.8

The checkout price calculator supplied generic “Other fees” titles for several different extras. The optional-extras catalog already had the actual product/service names. This update labels those summary rows using the exact fee title from the same property's Hostaway catalog, matched through `listingFeeSettingId`.

Only generic display titles change. Existing descriptive rate/cleaning/early-arrival/late-departure/tax titles are preserved. All provider amounts, quantities, inclusion/deletion flags, original finance fields, payment amounts and booking verification remain unchanged. Duplicate prices and the shared `otherFees` type are never used as a guessed identity. An unmatched fee retains the provider title.

The labels apply before payment, in payment/status/receipt summaries and to older saved test orders that retain their original fee catalog. Older orders use their saved catalog without extra provider reads, repricing, reservation resubmission or changing their stored finance data.

## Install

1. Back up staging, then upload `releases/silosuites-booking-0.5.8.zip` in Plugins → Add New → Upload Plugin.
2. Replace the previous Silo Suites Booking version and keep it active. Existing credentials, mappings, checkout settings and private order records are preserved.
3. Clear page/CDN caches and reload checkout. For a new quote, select extras and click Update extras and total. Existing active test orders can be checked/reloaded normally; do not create a replacement order simply to refresh a label.
4. Confirm each extra has its current Hostaway name and the total is unchanged for the same quote. No Elementor template or Design Importer update is required.

This release is packaged locally; it has not been installed on staging by the agent. It does not enable live production payments or change the previously approved test-reservation procedure.

## Evidence

- Read-only Hostaway fee catalogs were checked for all five individual properties. Titles differ by property and are taken from each property's own catalog.
- The real Silo 1 calculator response for a future two-night stay with selected extras contained four generic custom-fee rows. A replay through the actual PHP checkout service resolved them to Hot Springs Day pass, Mini Photography Session, Silo Suite Black Coffee Mug and Silo Suites Canvas Tote Bag. No reservation, guest, charge, message or inventory mutation was performed.
- Isolated WordPress 7.0.1 / PHP 8.2.29 tests passed for exact fee-ID matching, equal-priced different extras, reordered calculator/catalog rows, retained descriptive titles, unknown/missing IDs, deselection, older encrypted orders and unchanged provider finance data/totals.
- The existing guest-checkout integrity suite passed, including price changes, finance persistence, duplicate/recovery protection and simulated reservation/payment transitions. The browsing/quote regression suite passed.
- The actual checkout JavaScript rendered the PHP-tested fixture labels with the same $1,237.80 synthetic total. Extras could be deselected, with no page overflow at 1440, 390 and 320 pixels. Browser tests blocked external provider/payment requests.

Tests: `tests/checkout-fee-labels.php`, `tests/checkout-fee-labels-browser.cjs`, `tests/guest-checkout.php`, `tests/booking-live-service.php`. The optional recorded-price replay reads only the ignored private `.secrets/checkout-fee-label-proof.json`; it is never bundled. `tools/verify_checkout_fee_labels.py` is limited to authentication, fee catalog reads and the non-transactional price calculator.

Hostaway documents calculator components and their fee-setting identifiers in the [API reference](https://hostaway.github.io/api/). Label resolution here is verified against the actual account response rather than inferred from amounts.
