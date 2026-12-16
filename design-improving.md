# Trips Point Morocco — Design improvement plan

16 December 2026 · Sahara WordPress theme · Proposed work

**Goal** — Help a traveler compare trips, understand the offer and request a booking from any screen. Preserve the Moroccan photography, editorial typography, teal palette and WordPress editing workflow.

Start with stage 01. Each numbered item is a small, independently reviewable change. Tick it only after its check passes. Keep screenshots and test results with the change. If an item already passes, record the evidence and skip the edit.

## Project map and starting point

- [Graphify report](graphify-out/GRAPH_REPORT.md) and [interactive graph](graphify-out/graph.html) map the Sahara theme. Follow the Asset Loading & Colors, Reusable UI Components, Tour Review Slots and Tour Booking JS communities. Verify inferred links in source.
- [Theme README](wp-content/themes/trips-point-morocco-sahara/README.md), [previous review](Trips-Point-Morocco-Global-Design-Review.md) and [audit screenshots](docs/audit/screenshots/) provide context. The older captures predate the new hero, tabs and booking changes.
- Paths below are relative to `wp-content/themes/trips-point-morocco-sahara/`. CSS filenames refer to `assets/src/css/`. Edit source, rebuild and include the affected files in `assets/dist/`. Keep shared styles in the theme and editable copy in WordPress.
- Local work is already underway in the route map plugin, shared components, tour styles and scripts. Compare the working tree, committed version and live site before touching these files. Preserve unrelated edits.
- The December 16 review found a low-contrast tagline, repeated card images, overlapping floating controls and ambiguous review attribution. The tab tracking and booking fit need interactive reproduction before changing behavior.

## Reality check (verified 16 December 2026 against `main` 2d189bf5)

- **Paths:** every file this plan names exists. `PRODUCT.md` now records users, positioning and owner decisions; `DESIGN.md` does not exist yet (see 00).
- **No staging site.** Pushing `main` auto-deploys to the live site, and the live CDN blocks headless browsers. "Staging" in 25, 30 and 33 therefore means: offline HTML fixtures built from the theme's `assets/dist` CSS (the method used for the selects, date field and route map), a real phone for touch checks, and small commits that can be reverted with `git revert`. Decide whether to create a real staging site before stage 25.
- **No SSH.** Anything that changes WordPress data (review slots, image alt text, rating caches) goes through wp-admin or Tools → Trips Point updates, as a migration with a dry run.
- **Three tour templates.** The tour page is rendered by `single-mde_tour.php` in the theme and also by `wp-content/plugins/tpm-blocks/sahara-tour.php` and `tour.php`; the classic and native themes carry two more copies. Any markup change in stages 19–24 must be made in every copy that is live, or the copies must be consolidated first. Confirm which is active before editing.
- **Uncommitted owner work:** `tour.js` (shared-route-reviews block), `sahara-tour.php`, `tour.php`, `.gitignore`. Stage only your own files; never `git add` a directory.

## Already shipped (do not redo; record evidence in 01)

| Commit | Change | Plan items it touches |
|---|---|---|
| 5416c831 | Select component redesign (40px field, chevron chip, themed list in Chromium), slim archive bar, hero finder selects, `PRODUCT.md` | 09, 18 |
| d1e5b73f | Tour date field matches the selects; booking date and language both 48px | 09, 23 |
| 6f492911 | Route map scales to the screen, no sideways scroll, compact legend at 420px and below | 21 |
| 2d189bf5 | Archive tabs on one line on tablet; archive bar on one line up to 859px; "Clear filters" is a ✕ button on phones; long select values truncate | 09, 18 |
| 3562a792, d879c84d, e68d657c | Review filters (rating, language, sort), always-visible reviews section with four review slots | 02, 03 |
| 1289cad8, 96a6a93a, dbadcbc1 | Save button, Check availability links and the header and booking-card price removed at the owner's request | 22, 24 |

## Design decisions to preserve

| Area | Direction |
|---|---|
| Identity | Cormorant Garamond for editorial headings, DM Sans for forms and reading. Keep the logo and visible tagline. |
| Color | Ivory paper, brown editorial headings, dark teal facts, sand tabs and primary teal actions. Reserve bright gold for accents. |
| Layout | 1240px wide content, 760px reading column, 16–20px mobile gutters. Share edges within each section. |
| Tour | Preserve the connected gallery, facts and tabs, the small desktop gallery seam and the active teal underline. Keep Save and Check availability removed. |
| Booking | **Owner decision (dbadcbc1):** no price in the tour header or the booking card; the card keeps an empty `.tpm92-price-head` only so its layout does not move. Do not re-add a price block or `#book` links without the owner's say-so. Keep catalogue prices, the mobile price bar and the estimated total. No nested scrollbar. |
| Selects and dates | The 16 December redesign is the standard: 40px field (36px in the archive bar, 48px in the booking form), 10px radius, sand chevron or calendar chip that turns teal on hover and focus, 16px text on phones to avoid iOS zoom. The pop-up calendar stays the browser's own. |
| Content | Never write sample reviews, ratings or claims. Unconfirmed tour facts wait for the owner (see `PRODUCT.md`). |
| Editing | Preserve Customizer colors, translated labels, reusable blocks, tour metadata and plugin behavior. |

## A. Establish the baseline and correct trust issues

- [x] **00 · Record the design system** — Run `/impeccable document` to write `DESIGN.md` from the shipped CSS (tokens in `01-tokens.css`, select and date components, tabs, cards). **Pass when** `DESIGN.md` exists and lists the final select, date, tab and archive-bar rules, so later stages extend it instead of re-deriving it. *Done 16 Dec: `DESIGN.md` and `.impeccable/design.json` written; the North Star ("The Travel Journal") and elevation wording are inferred from `PRODUCT.md` and the owner's review, not confirmed, so revise them if they feel wrong.*
- [ ] **01 · Capture current layouts** — Record the commit, active theme, live CSS overrides and test URLs. Capture home, catalogue, private and shared tours, a day trip, guide, article, contact and footer at 390px and 1440px. Build captures from offline fixtures where the live CDN blocks automation, and say so in the record. Add 320px, 393px and 768px, which the plan's matrix uses. **Pass when** each capture identifies its environment, viewport and state.
- [ ] **02 · Trace reviews** — Compare the private Merzouga page's four-review rating with the shared-tour summaries. Trace approved comments and review slots through `inc/reviews.php`, `inc/components.php` and `inc/seo.php`. **Pass when** each rating has a documented source and correct tour ID. Flag uncertain entries for the operator. Include the owner's uncommitted "shared-route-reviews" block in `assets/js/tour.js`, which changes how reviews are shared between route tours; finish or drop it first. Review slots are real comments tagged `_tpm9_review_slot`; changing them is a data edit, so run it as a dry-run migration.
- [ ] **03 · Correct review presentation** — After 02, separate route testimonials from product ratings. Check the homepage aggregate and refresh affected rating caches after approved data corrections. **Pass when** card, tour, sorting and structured data agree. A tour with no eligible reviews shows no invented score. Do not write or imply review text; only the operator supplies it.
- [ ] **04 · Clarify booking promises** — Compare confirmation, payment and cancellation copy against the booking plugin and verified operator terms for each tour type. **Pass when** the card, form and confirmation describe the same next step. Suppress unsupported promotional claims.

## B. Build the global visual foundation

- [ ] **05 · Color and contrast** — Align `01-tokens.css`, `inc/assets.php` and `theme.json`. Use the dark gold text token for the small header tagline. Reconcile the token values first: `01-tokens.css` sets `--tp-gold-ink` to #8a6004, the previous review document lists #85651E, and `inc/assets.php` recomputes it from the Customizer. The 15 December pixel check found no failing text pairs, so confirm the tagline finding on the live page before changing anything. **Pass when** normal text reaches 4.5:1 and large text and essential control boundaries reach 3:1 on their actual backgrounds. *Partly done 16 Dec, look unchanged: header tagline gold to gold-ink (2.6 to 5.6:1), placeholder text 3.6 to 5.3:1, trust-bar text 4.4 to 5.7:1, rating-star outline 1.9 to 3:1, and a new `--tp-field-line` token (3.2:1) for input, select and date borders (were 1.6:1). Token pairs all pass; still to check on the live page: hero kicker and subtitle over photos, footer link states, WhatsApp pill.*
- [ ] **06 · Type hierarchy** — Compare `02-base.css`, `10-skin.css`, `tour.css` and editor styles. Start with 16–17px body text, 22–25px card titles and a 28–32px mobile tour title. **Pass when** the longest title wraps without clipping and remains more prominent than section headings. *Partly done 16 Dec: no text below 12px (eight 10.5-11px labels raised to 12px) and light-weight (300) text below 15px set to regular weight at 14px minimum. Body size, card titles and tour titles are unchanged; the longest-title check needs a real tour page.*
- [ ] **07 · Spacing and alignment** — Define shared spacing steps in `01-tokens.css` and apply them to `03-layout.css`. Begin with 16px mobile card gaps and 24px desktop gaps. **Pass when** adjoining headings, cards and controls align at 320, 390, 768 and 1440px.
- [ ] **08 · Surface styles** — Consolidate card borders, shadows and radii in `04-components.css`. Use restrained elevation for cards and a stronger shadow for sticky tabs. **Pass when** adjacent sections have no double shadows, unwanted gaps or clipped corners.
- [ ] **09 · Controls** — Selects and the date field are done (see "Already shipped"). Remaining: buttons, text inputs, textareas, links, checkbox and radio rows, and validation, in `02-base.css` (base inputs), `04-components.css` (components) and `tour.css` (booking form). Bring text inputs to the same height, border and focus treatment as the selects, and add a visible error state. **Pass when** focus, hover, loading, error and disabled states are distinct, and controls remain usable by touch and keyboard.

## C. Global navigation and contact controls

- [ ] **10 · Header** — Refine `template-parts/header/site-header.php` and `05-header.css`. Test an icon-only mobile logo beside the existing wordmark using the phone logo setting. **Pass when** logo, title, tagline and menu fit at 320px and the desktop action accurately describes its destination.
- [ ] **11 · Mobile drawer and languages** — Test `template-parts/header/drawer.php`, `inc/multilingual.php` and `assets/js/app.js`. **Pass when** keyboard users can enter, navigate, close with Escape and return to the trigger. Every offered language leads to a working destination. The switcher is hidden today by design, because no translated subdomain exists; test it only after the owner saves a language URL.
- [ ] **12 · Floating actions** — Coordinate `template-parts/footer/floating-actions.php`, `06-footer.css` and the tour bar. Reserve space for device safe areas. **Pass when** WhatsApp and back-to-top never cover a card title, route map control or booking action, including while scrolling.
- [ ] **13 · Footer** — Improve logo contrast, group links and tighten mobile spacing in `template-parts/footer/site-footer.php`. **Pass when** contact, language and policy links are readable, verified and reachable without horizontal scrolling.

## D. Tour discovery

- [ ] **14 · Homepage hero** — In `template-parts/home/hero.php` and `07-home.css`, adjust mobile crop and overlay to reveal the caravan. Keep the headline readable across every slide. **Pass when** the subject, headline and primary action are clear at both reference widths.
- [ ] **15 · Homepage sequence** — Test featured Sahara trips first in `template-parts/home/tours.php`. Remove redundant rating presentations and repeated FAQ questions. **Pass when** the first product group supports the hero and visitors can still reach day trips directly.
- [ ] **16 · Shared tour cards** — Standardize the order of image, title, route, duration, trip type, price and reviews in `inc/components.php`. **Pass when** private, shared and day-trip cards can be compared side by side, including missing ratings and price-on-request cases.
- [ ] **17 · Photography** — Inventory repeated images in WordPress. Assign relevant, approved photos and descriptive alternatives. Prioritize the two Merzouga cards and the Essaouira article. **Pass when** neighboring products are visually distinct and crops retain their subject.
- [ ] **18 · Catalogue controls** — Review `archive-mde_tour.php`, `inc/template-filters.php` and `assets/js/catalog.js`. The archive tabs and bar are styled in `10-skin.css` and `04-components.css`, not `catalog.css`; per the README, move the `10-skin.css` rules into the component file in the same change. Tablet is done; on phones the tour-type tabs still hide "Shared desert tours" off-screen with no cue that the row scrolls (a chip-and-fade version was tried and reverted at the owner's request, so propose a lighter cue first). **Pass when** category, sorting, pagination, reset and empty states work together, with the current result count visible.

## E. Tour details and booking

- [ ] **19 · Tour heading and gallery** — Check `single-mde_tour.php`, `inc/tour-title-block.php` and `tour.css`. Verify short and long titles, one image, six images and lightbox controls. **Pass when** the title leads, the gallery retains its proportions and closing the lightbox restores focus.
- [ ] **20 · Facts and sticky tabs** — Test `tour.css` and `assets/js/tour.js` with direct section links, resizing, short sections and rapid scrolling. Adjust active-section logic only if reproduced. **Pass when** exactly one visible section is indicated, links land below the header and offscreen tabs scroll into view without moving the page sideways.
- [ ] **21 · Itinerary and map** — Review the content blocks, `template-parts/tour-route.php` and `wp-content/plugins/tpm-blocks/route-map/` from the repository root. The map now scales to the screen and the legend is compact at 420px and below; still check that map labels stay readable when the map is small. **Pass when** each day, overnight stop, inclusion and exclusion is easy to find, with a readable text route and no covered map labels.
- [ ] **22 · Booking price markup** — **Blocked on an owner decision:** dbadcbc1 removed the price from the header and the booking card on purpose, leaving `.tpm92-price-head` empty. Ask the owner whether the per-person price returns. If it does not, delete the dead workaround (`.tpm92-price-head:empty + #tpm92-booking-form …` and the generated "per person" text for fr and es in `tour.css`, about lines 1754–1790) and decide where the per-guest price in the counter row should sit. If it does, populate `.tpm92-price-head` in PHP using the tour currency, existing formatter and translated label, in all three tour templates. **Pass when** the booking card shows exactly what the owner approved, nothing shifts as guests change, and price on request never shows a false zero.
- [ ] **23 · Compact booking layout** — Measure the card against the actual header, tabs and available dynamic viewport height. Keep desktop sticky positioning while it fits. Allow page scrolling when expanded or too tall. **Pass when** price, date, guest controls and submit action remain reachable without clipping, internal scrolling or a jump when details open.
- [ ] **24 · Mobile booking access** — The owner removed the `#book` "Check availability" links (96a6a93a). Do not re-add them unasked. Propose one option to the owner, for example making the mobile bar's price or a plain "Book" label scroll to the date field, and wait for approval. Keep WhatsApp separate. **Pass when** one tap reaches the date field, the bar moves out of the way and the keyboard leaves the focused field visible.
- [ ] **25 · Booking states** — On a staging copy (none exists yet; see Reality check), or with test bookings approved by the owner, exercise invalid dates, unavailable dates, capacity limits, guest changes, pickup, discounts, slow responses and errors. **Pass when** totals agree with the test quote, stale responses cannot overwrite the latest choice and validation identifies the affected field. Use test bookings only.

## F. Supporting pages

- [ ] **26 · Travel guide** — Review `templates/travel-guide.php`, `12-travel-guide.css` and article cards. Give the guide a distinct image and unambiguous active category. **Pass when** the selected category and first article are easy to identify on a phone.
- [ ] **27 · Article reading** — Check `single.php`, `11-article-blocks.css` and `inc/article-blocks.php`. **Pass when** long articles maintain a readable column, useful headings, responsive images and a relevant next trip.
- [ ] **28 · Contact** — Shorten the tall mobile banner and surface email and WhatsApp immediately. Check the existing enquiry workflow in `inc/enquiry.php` before adding another form. **Pass when** direct contact is visible in the first 390×844 screen and any enabled form has tested success and failure states.
- [ ] **29 · About, search and error pages** — Apply shared headings, breadcrumbs and actions to ordinary pages, search, empty results and `404.php`. **Pass when** visitors can recover to tours or contact in one action and only verified business details appear.

## G. Gaps found in the project review (added 16 December)

Numbered after the rest so existing references stay stable. Stages 34 and 35 are trust and legal basics and belong in the first delivery; the others can follow stage 09.

- [ ] **34 · Form feedback and validation** — The booking form is `novalidate`, and `assets/js/tour.js`, `assets/js/enquiry.js` and `inc/enquiry.php` contain no `aria-live`, `role="alert"`, `aria-invalid` or `aria-describedby`, so a screen-reader user is never told that a date is missing, a quote changed or a request failed. Add a per-field message tied to its field, an error summary that takes focus on a failed submit, and a polite live region for the availability and quote box (`[data-availability]`). Apply the same pattern to the enquiry and review forms. **Pass when** NVDA or VoiceOver announces each error and each new quote, focus lands on the first invalid field, and nothing is conveyed by colour alone.
- [ ] **35 · Privacy and consent** — The theme has no privacy-policy link in the footer or beside any form, no consent line on the enquiry and booking forms, and no cookie notice; the "How to judge" section assumes "consented analytics" that nothing in the theme provides. With the owner, list which scripts actually run (analytics, Rank Math, LiteSpeed, any pixel). Then add a privacy link to the footer and next to each submit button, a short consent line, and load non-essential scripts only after consent where EU visitors require it. The owner supplies the policy text; do not write legal wording. **Pass when** every form and the footer link to a real policy page and no tracker fires before consent.
- [ ] **36 · Print and save as PDF** — The only `@media print` rule is in `09-motion.css`. Travellers print or save an itinerary to share with a group. Add print styles for tour pages: hide the header, floating actions, booking card, gallery and tabs; keep title, facts, itinerary, inclusions, route map and contact line; avoid cutting a day across pages. **Pass when** a print preview of a tour page is readable on A4 with no clipped map or cut-off day.
- [ ] **37 · Unavailable dates** — The native date input cannot grey out unavailable days, and availability is only checked after a date is chosen. Keep the native picker (owner decision) but make the result unmistakable: a message next to the field, the submit action disabled or explained, and the field keeping focus. Record whether the booking plugin can supply unavailable dates, since a custom calendar would only be worth it if it can. **Pass when** an unavailable date can never look like a successful request.
- [x] **38 · Touch targets** — The phone "Clear filters" button on the archive bar is 28px, and several chips, thumbnails and helpful-vote buttons are under 44px (audit A11Y-07). Keep the visible size but extend the hit area to 44px with padding or a pseudo-element. **Pass when** every tappable control on a 390px page has a 44px target or a documented exception, with no overlap between neighbours. *Partly done 16 Dec: the phone archive ✕ button is 36px with a 44px hit area; chips, thumbnails and helpful-vote buttons still to audit.*
- [x] **39 · High contrast and forced colors** — There are no `forced-colors` rules. The select chevron chip, the calendar icon (a background image) and the active tab underline can vanish in Windows High Contrast. Add `@media (forced-colors: active)` rules for `.tp-select`, the date field, tabs, buttons and the focus ring, using system colours. **Pass when** borders, focus and icons remain visible in Chromium with forced colors emulated. *Done 16 Dec for selects, the date field, archive tabs and the clear button, checked with Chromium forced-colors emulation; re-check the booking form and cards in stage 31.*
- [ ] **40 · Dead code and style debt** — Remove leftovers only after checking all three tour templates: the `[data-tpm92-save]` rule in `tour.css`, the empty-price workaround (see 22), the "Check availability" bar logic near the top of `tour.js`, and the five `!important` rules in `tour.css`, `02-base.css` and `09-motion.css` that are not utilities. `10-skin.css` (2,080 lines) and `tour.css` (1,806 lines) still override earlier layers; move rules into the component files whenever a stage touches them, as the README requires. Set a size budget: `main.min.css` 102 KB and `tour.min.css` 32 KB today, so no stage may grow the pair beyond 134 KB, and aim for under 122 KB. **Pass when** the build is smaller or equal and no tour page changes visually.
- [ ] **41 · Select markup convention** — Every `.tp-select` needs `<button type="button"><selectedcontent></selectedcontent></button>` as the first child of its `<select>` so long values truncate in browsers with customizable selects (others ignore it). The booking selects in `wp-content/plugins/tpm-blocks/sahara-tour.php` and `tour.php`, and the classic and native themes, do not have it yet. Add it to every copy that is live, and document the rule in `DESIGN.md` and the README. **Pass when** a search for `class="tp-select"` finds none without the button.

### Audit traceability

Map each finding in `docs/audit/` to a stage so nothing is dropped, and re-test the ones marked verify, since the 15 December work may already have fixed them.

| Audit finding | Stage | Note |
|---|---|---|
| UX-03, A11Y-04, A11Y-05 (WhatsApp pill, fixed elements) | 12 | Include the pill's white-on-green contrast |
| UX-04, A11Y-01, UX-11 (320px overflow, edge to edge facts) | 07, 30 | Verify; measure at 320px |
| UX-05, SEO-09 (hero image and alt) | 14, 17 | |
| UX-06, UX-07 (duplicate FAQ, unverified claims) | 15, 04 | |
| UX-09 (archive hero fills a phone) | 18 | Verify |
| UX-10, UX-13, A11Y-06 (logo, language, "Soon" items) | 10, 11 | |
| A11Y-03, A11Y-07 | 05, 38 | |
| UX-01, UX-02, A11Y-02, SEO-01 | verify | Itinerary visibility, booking above the fold, tour schema; believed fixed on 15 December |
| A11Y-08 (accessibility overlay plugin) | owner | Plugin choice; decide whether it stays, since it can conflict with the theme's own focus styles |
| PERF-01, PERF-05 (WebP, unused fonts) | 32, owner | WebP is a LiteSpeed setting |
| SEO-04, 05, 06, 08 (titles, descriptions, filtered URLs, hreflang) | outside this plan | Keep in the SEO work; filtered archive URLs matter now that filters are more prominent |

## H. Validation and rollout

- [ ] **30 · Responsive regression** — Run the matrix below on offline fixtures and a real phone, then on the live site after each push. Compare against stage 01 and attach before/after captures. **Pass when** all critical journeys work with no obscured actions, accidental horizontal overflow or broken navigation.
- [ ] **31 · Accessibility and localization** — Check keyboard-only use, visible focus, reduced motion, 200% zoom, screen-reader labels, long translations and all enabled languages. **Pass when** navigation, price, errors and booking actions remain understandable and reachable.
- [ ] **32 · Performance** — Compare the same pages and test conditions before and after. Check responsive image sizes, font loading, reserved image dimensions and script cost. Target LCP ≤2.5s, CLS ≤0.1 and INP ≤200ms at the 75th percentile where field data exists. Record unavailable data separately.
- [ ] **33 · Release and monitor** — Record the prior theme revision and export affected WordPress settings and content. Deploy approved changes in small batches (a push to `main` is the deploy), refresh LiteSpeed caches and recheck public pages by comparing the live CSS file with the local build. Revert the affected batch with `git revert`, never a force push, if booking, navigation or pricing regresses. Restore only settings changed by that batch, preserving new bookings.

## Verification matrix

| Screen | Key checks |
|---|---|
| 320×568, 390×844, 430×932 | Logo, language drawer, swipe tabs, map, booking fields and safe areas |
| 719/720px and 999/1000px widths | Gallery rail, layout switch and mobile booking bar |
| 768×1024, 1024×768 | Tablet navigation, title wrapping and sidebar width |
| 1280×640, 1366×768, 1440×900 | Sticky offsets, expanded form, visible submit action and footer boundary |
| 1920×1080 | Maximum widths, image sharpness and reading length |
| Print preview (A4), forced colors, 200% zoom | Itinerary print layout, icons and borders in high contrast, no clipped controls |

Test Chromium, Firefox and Safari where available. Include a real touch device for the date picker, keyboard and sticky controls. Record browser or device gaps explicitly.

### Checks for each code change

Run from the Sahara theme directory with the project dependencies installed. Use the relevant checks for each stage and all checks before release.

```sh
npm run build
npm run lint:php
npm run check:js
git diff --check
```

Check the editor preview and public rendering together. Keep one commit per completed code stage, and stage only your own files because the owner has uncommitted edits. Record WordPress-only edits separately with the object ID, previous value and rollback instructions.

### How to judge the result

Compare catalogue-to-tour visits, booking starts, valid requests, errors and WhatsApp clicks by device using existing consented analytics where available. Keep traffic sources and dates comparable. Track WhatsApp clicks separately from confirmed bookings. If analytics are unavailable, run the same three tasks before and after with representative travelers and record completion, errors and time.

1. Find a private three-day trip from Marrakech and explain what is included.
2. Select a date for two adults, verify the total and locate pickup details.
3. Find a day trip and contact the operator about a custom itinerary.

**First delivery** — Complete stages 00–05 and 34–35, resolve the review and booking wording questions, and publish a baseline comparison before broad visual changes. Independent design work can proceed while operator facts are being confirmed.

## Open decisions for the owner

1. **Booking price:** does a per-person price return to the booking card or tour header? (blocks 22 and part of 24)
2. **Staging:** create a staging site, or keep testing on fixtures and a real phone? (affects 25, 30, 33)
3. **Shared-route reviews:** finish or drop the uncommitted block in `tour.js` before stages 02 and 03.
4. **Tour templates:** which of the theme and plugin tour templates is live, and may the unused copies be removed? (affects 19–24)
5. **Phone tour-type tabs:** is a scroll cue wanted, and in which style? (18)
6. **Languages:** which of ES, IT and DE will get real translated sites, and when? (11, 31) The theme has no right-to-left support; decide whether Arabic is planned before any RTL work.
7. **Privacy:** which trackers run today, and where is the privacy policy page? (35)
8. **Accessibility overlay plugin:** keep it or remove it? (audit A11Y-08)
9. **Unavailable dates:** is the native date picker with a clear message enough, or does the owner want a custom calendar if the booking plugin can supply blocked days? (37)
