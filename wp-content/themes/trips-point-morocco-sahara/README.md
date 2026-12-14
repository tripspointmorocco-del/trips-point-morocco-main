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

## Conventions

- Classes use the `tp-` prefix (block__element--modifier). The tour page keeps `tpm92-` classes because `assets/js/tour.js` relies on them.
- Visitor-facing default text lives in `tpm9_copy_defaults()`; read it with `tpm9_mod()`.
- Colours come from Customizer → Trips Point → Brand & Design and are printed as `--tp-*` custom properties.
