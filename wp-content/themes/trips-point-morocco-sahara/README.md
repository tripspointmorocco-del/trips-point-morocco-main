# Trips Point Morocco — Sahara theme

WordPress theme for a Morocco tour operator. Works with the **MDE Tour Manager** and **TPM Tours & Booking** plugins.

## Structure

```
functions.php            bootstrap: loads inc/
inc/
  helpers.php            options, prices, contact links, copy defaults (tpm9_mod)
  icons.php              inline SVG icon set (tpm9_icon)
  components.php         reusable UI: buttons, cards, headers, menus, pagination
  multilingual.php       Polylang / TranslatePress / WPML helpers, language switcher
  setup.php              theme supports, menus, image sizes
  assets.php             enqueue, font preload, colour tokens from the Customizer
  reviews.php            ratings, helpful votes, star input
  tours.php              related tours, fallback images, meeting map
  template-filters.php   tour archive filters and sorting
  seo.php, ajax.php, customizer.php
  admin/                 dashboard and notices
template-parts/          header/, footer/, home/ (one file per homepage section), blog/
assets/src/css/          source CSS (edit these)
assets/dist/             built CSS (committed; do not edit)
assets/js/               app.js (site), tour.js (tour page booking)
tools/                   build.mjs, lint-php.mjs
```

## Development

```
npm ci             # install the pinned build tools locally
npm run build      # build CSS bundles and minify assets/js/app.js
npm run watch      # rebuild on change
npm run lint:php   # php -l on every file
npm run check:js
```

Deploy the built files in `assets/dist` with the theme. WordPress does not need Node or npm on the server. Set `SCRIPT_DEBUG` during development to use the original app.js.

## Editing tours

- Open **Trips Point → Tour Content** to apply prepared illustrated maps and the Fes to Marrakech copy to existing tours. Applying content updates the selected records at their current publication status. Existing illustrated-map blocks and map shortcodes are preserved.
- Open **Tours → Edit** to change the overview, the **Illustrated Route Map** block, and the itinerary, accommodation, facts, and booking fields. The map block’s **Show in the tour itinerary** setting controls its placement.
- Upload a simplified logo (an icon without small text) under **Appearance → Customize → Site Identity → Logo on phones**; it replaces the logo below 720 px.
- Edit the shared fact and tab labels in **Appearance → Customize → Trips Point — Design & Content → Global Labels & Tour Page Text**.
- Add authorized guest feedback under **Trips Point → Tour Content** and approve it under **Comments**. The review tally counts published ratings. Open an individual comment to edit its rating or private source reference.

## Conventions

- Classes use the `tp-` prefix (block__element--modifier). The tour page keeps `tpm92-` classes because `assets/js/tour.js` relies on them.
- Visitor-facing default text lives in `tpm9_copy_defaults()`; read it with `tpm9_mod()`.
- Colours come from Customizer → Trips Point → Brand & Design and are printed as `--tp-*` custom properties.

## Styling rules

- **All styling lives in `assets/src/css`.** Keep Appearance → Customize → Additional CSS empty: rules there are not versioned, load after the theme and end up fighting it with `!important`. Change the source file, run `npm run build`, commit `assets/dist` with it.
- Tokens are in `01-tokens.css`: colours, type scale, spacing (`--tp-space-1` … `--tp-space-10`, 4 px base), radius, shadows, motion. Use them instead of raw values.
- `!important` is only for utilities (`[hidden]`, `.screen-reader-text`, honeypot fields) and the reduced-motion reset.
- Text colours must reach 4.5:1 (3:1 at 24 px or 18.66 px bold). Gold and the brand WhatsApp green are decorative; for text use `--tp-gold-ink`, `--tp-accent-ink` (both computed from the Customizer colours to pass on paper and sand) and `--tp-wa-ink` / `--tp-wa-deep`.
- `10-skin.css` is the final visual layer and still overrides parts of `04`–`08`. When reworking a component, move its rules from the skin into the component file in the same change and check that nothing else moves.

## Plugin hand-over (December 2026)

The theme replaces TPM Catalog Display, TPM Archive Metadata and TPM92 Mobile Tour Tabs. Without SSH, run the data updates from **Tools → Trips Point updates** (administrators only: dry run, apply, rollback, output shown on the page). With SSH, run `tools/migrations/stage2-truthful-tours.php`, then `tools/migrations/stage2b-catalog-data.php` with WP-CLI (dry run first; `apply`; `rollback` if needed) before deactivating them. Retired addresses are redirected from the `tpm9_redirects` option (`inc/redirects.php`).

`tools/migrations/stage6-homepage.php` (same dry run / `apply` / `rollback`) puts the Sahara photo `hero-desert.jpg` under the Sahara headline; pass `photo=<file name or ID>` to choose another.
