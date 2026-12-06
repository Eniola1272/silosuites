# Silo Suites WordPress staging installation

Use this guide for `https://darkseagreen-butterfly-103736.hostingersite.com/`. This installs the reviewed booking design and connects browsing to Hostaway. It does not enable payments or create reservations. Keep the original Homepage, Hot Springs, Local Guide and header/footer.

3 December supplement: for opt-in guest checkout with Stripe TEST payments and real Hostaway test reservations, update Booking to 0.5.1 and follow [the team test setup](GUEST-CHECKOUT-TEAM-TEST-2026-12-03.md). The native design/import steps below are unchanged. Guest testing is disabled until its separate dashboard setup; no Elementor reimport is required for that update.

## Files to use

| File | Install where | Purpose |
| --- | --- | --- |
| `releases/silosuites-booking-0.3.15.zip` | Plugins → Add New → Upload Plugin | Hostaway connection, search, calendars, quotes, reviews, room facts, page routing |
| `releases/silosuites-design-importer-0.3.2.zip` | Plugins → Add New → Upload Plugin | Original media and seven current native Elementor templates |
| `releases/silosuites-booking-templates-0.3.2.zip` | Optional manual Elementor library import | Same template JSONs; unnecessary when using the importer; install its media first |

Do not upload the Netlify preview as a WordPress plugin. Do not insert the historical 0.2.6 homepage or property design. Keep plugin ZIPs zipped for WordPress upload.

## 1 Back up and check staging

Take a complete database and files backup with the site's existing backup tool or hosting backup. Also export/back up the current Elementor pages before replacing any content. Elementor JSON alone is not a complete site backup.

Keep the staging review pages **Private**, so they require an authorized WordPress login, unless the entire staging site already has access protection. A noindex setting alone is not access protection. Do not change silosuites.com.

Confirm Elementor is active. Keep the existing Elementor Pro installation and theme header/footer display conditions. The custom plugins require WordPress 6.8+ and PHP 7.4+; this delivery was tested on a fresh WordPress 7.1.5 / Elementor 4.4.2 / PHP 8.2.29 installation with SQLite for local QA. Hostinger's actual WordPress/PHP/theme combination still needs the checks below.

## 2 Update Booking

Open **Plugins → Add New → Upload Plugin**, choose **silosuites-booking-0.3.15.zip**, then Install Now. If WordPress offers to replace an existing plugin, choose **Replace current with uploaded**. Activate it if needed. Confirm **Silo Suites Booking 0.3.15** appears in Plugins.

Existing Hostaway server configuration and mappings are retained. Never paste keys into chat, Elementor, page content or frontend JavaScript.

## 3 Update the importer and import

Upload **silosuites-design-importer-0.3.2.zip** the same way. Activate it, then open **Tools → Silo Suites Design → Import Silo Suites design**. Keep the tab open until **all seven** templates are ready. Completed imports are resumable; if automatic fetch fails, reload and use **Continue one step** rather than starting parallel imports.

The importer creates saved templates and media only. It does not change existing pages, homepage settings or Theme Builder conditions. Once all templates are inserted, the importer can be deactivated; keep Booking and Elementor active.

## 4 Create seven separate review pages

Create the following pages as drafts, choose **Elementor Full Width**, and open **Edit with Elementor**. Use the folder icon → **My Templates** and insert the matching **v0.3.2** template once. Save each as **Private** for staging review.

| Suggested review page title | Saved template |
| --- | --- |
| Our suites review | Silo Suites — Our suites v0.3.2 |
| Checkout review | Silo Suites — Review your stay v0.3.2 |
| Silo Suite 1 review | Silo Suites — Silo Suite 1 v0.3.2 |
| Silo Suite 2 review | Silo Suites — Silo Suite 2 v0.3.2 |
| Silo Suite 3 review | Silo Suites — Silo Suite 3 v0.3.2 |
| Silo Suite 4 review | Silo Suites — Silo Suite 4 v0.3.2 |
| Dairy Suite review | Silo Suites — The Dairy Suite v0.3.2 |

**Importing/updating a plugin does not update a template already inserted into a page.** On a backed-up review copy, remove the old top-level property content before inserting the current template. Do not append the new template beneath the old one: duplicate IDs/forms/scripts will conflict.

Use the original theme header/footer. These files intentionally contain no replacement marketing pages or global header/footer templates.

Silo Suite 2 is the complete editorial example from the supplied original export. The other four pages have their own five photos, provider room facts, live booking, reviews, map, original host story and recommendations. Their complete descriptions, sleeping details, amenities and policies still need their own original content migrated and approved before launch. Never copy Silo 2 facts into another property.

## 5 Verify the connection and listing mappings

Open **Tools → Silo Suites Booking**. Credentials should say **configured**. Click **Check Hostaway connection and listings** and confirm a new successful timestamp and five listing rows. If configuration is missing, restore the already authorized Account ID and API secret privately in the server environment or wp-config.php. Use the Account ID, not the API-key row ID; do not send either credential in chat.

Set and save these exact mappings:

| Property | Hostaway listing ID |
| --- | --- |
| Silo Suite 1 | 143824 |
| Silo Suite 2 | 143823 |
| Silo Suite 3 | 143826 |
| Silo Suite 4 | 143825 |
| The Dairy Suite | 603415 |

All Four Silos must not appear as an online property. Do not change any Hostaway reservation, calendar or payment setting for this installation.

## 6 Select the staging destinations

On the same Tools page, scroll to **Booking page destinations**. Select the new private review page for each of the seven destinations: Our suites/results, Checkout review and the five individual properties. Click **Save booking page destinations**.

This is essential: search, card links, property calendars and checkout must target the same staging page set. Select a different page for every destination. Drafts cannot be selected; save review pages as Private first. Original URLs remain untouched.

For a connected review of the original navigation, change only the staging header's **Our suites / Book your stay** link destination to the selected results review page. Keep its appearance and Theme Builder conditions unchanged. Original homepage property titles/images/View suite links should target the corresponding selected property review pages. These are link edits on staging, not a marketing redesign. When approved content later replaces canonical pages, update the destination selectors and these links deliberately.

Under **Suite content**, confirm all five card titles. Set an appropriate original featured photo if you want to override the provider's first photo. Edit the card excerpt and published **Rates from** field only as client content. Those marketing prices do not override Hostaway's selected-date quote.

## 7 Add the homepage search without redesigning Home

After the new results page passes testing, back up the original staging homepage and open it in Elementor. Add **one Shortcode widget** at the approved availability-search position containing:

```
[silosuites_search_form]
```

This form opens the selected staging results page with dates and guests. Keep the original homepage sections and wording. Do not insert an old complete-homepage template or a second search widget over an existing one.

For the second, property-specific route, use the existing native **Check availability / Book Direct** button on each homepage property card. In that Button widget's **Advanced → CSS Classes**, add the matching class below without a leading dot. Keep its link pointing to the property's selected review page as a fallback. The active Booking plugin intercepts it and opens that property's live calendar/quote popup; keep a separate View suite/title/image link for visiting the full page.

| Homepage property button | CSS class |
| --- | --- |
| Silo Suite 1 | `ss-quick-silo-1` |
| Silo Suite 2 | `ss-quick-silo-2` |
| Silo Suite 3 | `ss-quick-silo-3` |
| Silo Suite 4 | `ss-quick-silo-4` |
| The Dairy Suite | `ss-quick-dairy` |

If the original homepage still has an All Four Silos booking card or the old four-silo inquiry message, remove that block on the backed-up staging copy. Keep the five individual properties and the rest of the original design.

## 8 Refresh generated styles and caches

Use Elementor's Tools action to regenerate files/data or clear generated files; the label varies by installed version. Purge the staging cache using the existing cache tool. View the actual frontend while logged in, outside the Elementor editor. Live booking behavior is intentionally disabled on the editor canvas.

Exclude the booking REST namespace `/wp-json/silosuites/v1/` (or `?rest_route=/silosuites/v1/...` with plain permalinks) from page/CDN caching. It sends no-store headers. Do not cache `/checkout/` or its selected review equivalent as a static page containing another visitor's state.

## 9 Check the complete browsing journey

Use existing available and unavailable dates; do not create a real test reservation yet.

1. **Homepage/search:** select dates and guests. Confirm the results page receives the same values and shows only eligible individual properties.
2. **Cards:** View suite opens the correct selected property page. Check availability opens that property's calendar. Confirm the title, capacity and images match the same suite.
3. **Availability:** compare a known unavailable date with Hostaway. Blocked nights must be disabled. Calendar reads can be cached for up to 60 seconds; each quote refreshes availability.
4. **Price:** choose an available stay and compare the full quote with Hostaway for the same listing, dates, guests and currency. Fees/taxes must come from Hostaway, not published starting rates or sample calculations.
5. **Checkout review:** continue and confirm property, dates and guests carry over. WordPress recalculates the total. **Payment unavailable** must remain disabled. A quote does not hold inventory.
6. **Each property:** verify the five-photo gallery, matching rating/reviews, three other-property links and correct current-property exclusion. Dairy may show No reviews yet. Reviews are eligible published text only, on Hostaway's ten-point scale; they are cached for 15 minutes.
7. **Silo 2 editing:** change a popup heading or amenity in Elementor, save and reopen the frontend popup. Confirm the change appears. The full list and ten-item preview are separate native lists; update both where appropriate.
8. **Phone:** check the sticky launcher, booking drawer, selected-date/guest continuity, scroll, gallery thumbnails and close behavior. Repeat at a narrow width. There must be one booking form, not a duplicate.
9. **Original pages:** compare Homepage, Hot Springs, Local Guide and header/footer with their backups. Only the approved search insertion should change Home.

If anything differs, report the page URL, property, selected dates, guest count and visible error. Do not send API keys, card details, guest names or reservation screenshots containing personal data.

## What is connected and what remains

| Feature | This build |
| --- | --- |
| Property identity, currency, capacity/stay settings | Server-only metadata snapshot; refresh after provider setting changes |
| Availability and turnover/stay restrictions | Hostaway reads on demand; 60-second calendar cache |
| Selected-date price, mandatory included fees/taxes | Provider priceDetails v2 calculation; fresh availability check |
| Eligible property reviews | Hostaway reads, filtered and cached for 15 minutes |
| Client photos, wording, popup lists, story | Native Elementor / Suite content; not automatically overwritten by Hostaway |
| New WordPress reservations and payments | Disabled |
| Optional checkout extras and Stripe integration | Pending account/test proof |
| Reservation/payment webhooks, reconciliation and operational messages | Not implemented or verified |
| Inventory holds / atomic booking protection | Not implemented; browsing does not reserve dates |

All five properties passed real Hostaway metadata/calendar/quote/review reads through the actual PHP plugin in the isolated WordPress installation on 26 November 2026. Each returned 61 calendar days and a valid provider quote. That verifies the adapter/account reads, not Hostinger's current installation or a completed booking. Staging must pass step 9 after upload.

## Payment and reservation milestone

Update 1 December: test keys for the **same Stripe account already connected to Hostaway** were saved privately and an isolated local Stripe authorization/cancellation passed. Booking 0.4.0 provides opt-in administrator test diagnostics; it does not enable public checkout or copy local keys to staging. See [payment test setup and evidence](PAYMENT-TEST-PROCEDURE.md). Before any Hostaway reservation test, agree a safe listing/date/contact procedure, resolve the existing 100% charge-on-reservation rule, and prove all existing optional extras, taxes and payment-method linkage. Test-mode Stripe keys alone do not make a live Hostaway reservation safe to create.

The next implementation must cover payment authorization/SCA, reservation creation, duplicate prevention, failed/uncertain payment recovery, webhook authentication/retries/reconciliation, provider inventory blocking and existing guest confirmations/automations. Keep the WordPress checkout route; do not substitute a hosted checkout without an approved scope change. No live migration or booking-ready claim until these pass.

## Rollback

Remove the newly inserted homepage Shortcode widget or restore that page revision. Keep the original marketing pages. Restore the previous plugin ZIPs/settings from the staging backup if required. Changing or clearing Booking page destinations returns links to the canonical paths. New saved templates do not overwrite the old versions. Deactivating Booking stops the connected widgets; deactivating the importer leaves imported native content/media intact. Do not delete provider listings or reservations during rollback.
