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
npm run build      # build assets/dist from assets/src/css
npm run watch      # rebuild on change
npm run lint:php   # php -l on every file
npm run check:js
```

No npm install is needed: the tools use Node built-ins only.

## Editing tours

- Open **Trips Point → Tour Content** to apply prepared illustrated maps and the Fes to Marrakech copy to existing tours. Applying content updates the selected records at their current publication status. Existing illustrated-map blocks and map shortcodes are preserved.
- Open **Tours → Edit** to change the overview, the **Illustrated Route Map** block, and the itinerary, accommodation, facts, and booking fields. The map block’s **Show in the tour itinerary** setting controls its placement.
- Edit the shared fact and tab labels in **Appearance → Customize → Trips Point — Design & Content → Global Labels & Tour Page Text**.
- Add authorized guest feedback under **Trips Point → Tour Content** and approve it under **Comments**. The review tally counts published ratings. Open an individual comment to edit its rating or private source reference.

## Conventions

- Classes use the `tp-` prefix (block__element--modifier). The tour page keeps `tpm92-` classes because `assets/js/tour.js` relies on them.
- Visitor-facing default text lives in `tpm9_copy_defaults()`; read it with `tpm9_mod()`.
- Colours come from Customizer → Trips Point → Brand & Design and are printed as `--tp-*` custom properties.
