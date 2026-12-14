# Changelog

## 10.0.1 — Test pass fixes

- Fixed: labels with placeholders (language button, "Day %d", "Rated %s out of 5",
  slider status, review breakdown, gallery and guest counter labels) printed the theme
  URL or 0, because `get_theme_mod()` runs `sprintf()` on its default. New helper
  `tpm9_format_mod()`; `tpm9_mod()` no longer passes a string default.
- Fixed: card reveal could leave a group hidden after a fast scroll or anchor jump; groups
  above the viewport are now revealed too, and groups already on screen are never hidden.
- Fixed: the tours filter had no layout (fields and buttons touching, 19px "Clear filters").
- Fixed: the mobile "Check availability" bar covered the booking form; it now hides while
  any part of the booking card is visible, and leaves the tab order when hidden.
- Fixed: "Your details" in the booking card showed the browser marker and a double gap.
- Fixed: meeting point map and link had no styles; the link is now a 44px tap target.
- Fixed: on phones the last breadcrumb wrapped under its own separator; it is hidden there,
  since the page title repeats it. Back-to-top no longer covers the booking card.
- Added: fallback SVG favicon until a Site Icon is set.
- Changed: header menus redesigned. Mobile panel: larger items with a staggered entrance,
  current-page marker, sub-menus in a soft panel, "Talk to us" contact rows (real details
  only), segmented language switch, sticky booking footer. Desktop: hover is a soft pill,
  the underline marks only the current page, chevrons turn when a dropdown opens.
- Fixed: the fallback menu marked every item that shared a URL as current (three items
  underlined on /tours/); now only the best match is current, and its parent is marked.
- Added: the site title now shows next to an uploaded logo (header, mobile menu, footer),
  with a "Show the site title next to the logo" switch in Customizer > Site Identity.

## 10.0.0 — Rebuild

### Added
- **Trips Point dashboard** (wp-admin → Trips Point): bookings this month, requests awaiting reply, paid revenue, reviews to approve, departures in the next 14 days, latest booking requests, quick actions and a setup checklist. Compact version as a WordPress Dashboard widget. Booking data shown only to users with `edit_tpm_bookings`.
- Hero **tour finder** (destination and tour type) that submits to the tours archive filters.
- Reusable components in `inc/components.php`: buttons, section heads, tour and post cards, rating, price, breadcrumbs, page header, empty state, pagination, taxonomy select.
- Star-rating radio input for tour reviews (rating now comes first in the form).
- Self-hosted Archivo variable font, registered in theme.json (front end and editor).
- `tools/build.mjs` (dependency-free CSS build) and `tools/lint-php.mjs`; `npm run build`.
- Motion: hero entrance, header shrink on scroll, cross-page view transitions, staggered card reveal, accordion/drawer animations. All disabled under reduced motion.

### Changed
- `functions.php` is now a bootstrap; code split into `inc/` modules (helpers, icons, components, multilingual, setup, assets, reviews, tours, seo, ajax, admin/).
- All templates rewritten on the `tp-` component system; homepage sections moved to `template-parts/home/`.
- New palette (night, saffron, sand). Saved colours equal to the old defaults switch to the new ones; custom choices are kept. Button text contrast is computed automatically.
- Mobile menu and gallery lightbox use native `<dialog>`.
- Visitor-facing default copy replaced: no instructions to the owner are shown on the site. Empty sections (reviews, FAQ, blog, story figures, “At a glance”) hide themselves.
- Required-pages notice moved from every admin screen into the dashboard checklist.

### Removed
- Tailwind bundle in style.css and the 130 KB patch-layer `assets/css/theme.css` (about 165 KB of CSS replaced by about 52 KB, plus 13 KB on tour pages only).
- Duplicate “Travellers ask us this” FAQ block on tour pages.
- Emoji script, generator tag and legacy head links.

## Unreleased

- Booking form: children and infants counters, hotel pickup, special requests, and a coupon field when coupon codes are configured. The party total is capped at the tour capacity.
- Booking, availability, coupon and helpful-vote requests recover from expired nonces on full-page-cached pages (new uncached `tpm9_fresh_nonces` endpoint, one retry on 403).
- Tour pages no longer invent duration, group size, transport, languages or a cancellation policy when a tour leaves them empty.
- Star ratings reflect the real average; tour cards hide the rating until a tour has reviews.
- A missing or zero price shows "Price on request" / "—" instead of "€0".
- Archive price filter and price sorting use the numeric `_mde_price_num`; tours without a price stay listed.
- Demo tours are no longer published automatically on theme switch (opt in with the `tpmtours3_auto_seed_demo` filter).
- Tour-page labels are translatable; review count uses proper plurals.
- Helpful votes only count for approved comments; review sorting only affects the current tour's review list.
- JSON-LD output escapes `<` and `>`.

## 9.5.15

- Bundled a local homepage hero placeholder for sites without configured slider images.
- Made sticky-post handling explicit in the homepage Travel guide preview.
- Added a meta description fallback for the separate posts page using the site tagline.
- Added title-based alt text to Travel guide and related-tour thumbnails.
- Documented the limitations of the cookie-based helpful vote counter.
