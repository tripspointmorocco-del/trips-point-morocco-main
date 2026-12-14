See EDITING.md first for Visual Canvas, staging and roles.

# Trips Point Morocco Native

Version 1.1.0 · Classic WordPress theme with Gutenberg editor styles · WordPress 6.6+ · PHP 8.0+

The theme preserves the Sahara layout and adds a native Tours catalog, destination filters, and tour and contact inquiries. A clean WordPress installation can run the theme and import its demo without optional plugins.

## Install on a test site

1. Go to **Appearance → Themes → Add New → Upload Theme**. Upload the ZIP and activate **Trips Point Morocco Native**.
2. On a fresh install, open **Trips Point → Setup & Migration → Import Demo Content**. The import adds editable pages, posts, FAQs, six sample tours, terms, and local Media Library photos. It fills empty front and posts page assignments. Review sample prices and policies before using them publicly.
3. Open **Settings → Permalinks**, choose your URL format, and save. Use **Post name** on a new site to get paths such as `/tours/`. Preserve your existing setting when migrating.
4. If you already run Sahara, follow the migration workflow below before adding or editing new tours.

## Dashboard editing

| What to change | Where to edit |
| --- | --- |
| Logo, site name and tagline | **Appearance → Customize → Site Identity**, or **Trips Point → Website** for the name and tagline |
| Home hero text, photos, buttons and optional finder | **Appearance → Customize → Trips Point — Design & Content → Homepage Hero** |
| Home sections, text, images and buttons | **Trips Point → Website → Homepage Sections**. For order, visibility and the optional content page, open **Homepage Layout**. |
| Home page body | **Pages → Home**. It renders in the **content** section. Select a different source in **Homepage Layout → Page for the custom content section** if you prefer. |
| Home gallery | **Trips Point → Website → Homepage Photo Gallery → Choose gallery images** |
| Featured tours | **Tours → Edit Tour → Tour details → Feature this tour**. The homepage draws from available tours and tour-type categories. |
| Destination cards | **Tours → Destinations**. Edit a term to change its name, description and photo. Assign destinations to tours. Set the Destinations page to the **Destinations** template. |
| Prices, itinerary, gallery, FAQs and practical details | **Tours → Edit Tour → Tour details**. Use the main editor for the overview, Featured Image for the card and first gallery photo, and taxonomies for filtering. |
| Tour URL filters and text | **Tours** for destination, tour type and duration assignments. **Customizer → Blog, Archives & 404** for labels and page size. |
| Homepage reviews and FAQs | Moderate real tour comments through **Comments**. Edit FAQ questions and answers under **FAQs**. Empty collections are hidden. |
| Inquiry form and inbox | **Customizer → Inquiry Forms** for recipient, form copy and feedback. Add `[tpm_contact_form]` in the Classic Editor or a Shortcode block on a page. The old `[mde_booking_form]` tag now displays a general inquiry form. |
| WhatsApp and floating actions | Enter your number including country code, for example `+212 688 878 684`, under **Customizer → Contact & Booking**. Control the floating link under **Footer & Social**. WhatsApp opens a chat with the configured number. |
| Header, footer and language links | **Appearance → Menus** for menu assignments. **Customizer → Header & Fallback Menu** and **Footer & Social** for shared labels, links and visibility. |
| Widget areas | **Appearance → Widgets** provides **Footer extras** and **Travel Guide sidebar**. |
| Brand and spacing | **Customizer → Brand & Design** and **Typography**. Colors, fonts, radius, content widths, gutters and spacing feed the theme’s CSS variables. `theme.json` supplies Gutenberg presets and baseline editor styles. |
| Blog and regular pages | **Posts**, **Pages** and **Settings → Reading**. Set the Travel Guide page as the posts page. Use the **Full Width** or **Blank Canvas** template for a page built with an optional visual builder. |
| Search, archive and 404 text | **Customizer → Blog, Archives & 404** and **Accessibility & UI Messages** |

Enter each itinerary stop as `Title | Description | Day label` on its own line. Enter each tour FAQ as `Question | Answer`. Featured images, hero slides, galleries and destination photos use attachments selected from the Media Library. Assign a **Duration** term as well as the displayed duration to make a tour filterable.

## Migrate Sahara on a staging copy

1. Clone your existing database and `wp-content/uploads` to staging and keep a restorable backup. Preserve the permalinks. Keep the original theme and plugin files available for rollback.
2. Deactivate the previous tour and booking plugins on staging. Activate this theme. The former plugins must release the `/tours/` route for the new theme.
3. Go to **Trips Point → Setup & Migration → Migrate Sahara Content**. The tool changes legacy `mde_tour` rows to `tour` in place. IDs, slugs, metadata, relationships, attachments, and comments are kept. It copies unset settings from the Sahara theme and creates a missing Destinations page. Re-running the tool processes remaining legacy rows.
4. Verify several existing tour URLs and review their featured images, gallery, duration terms, and links. Add or review destination assignments. The export has tour-type terms and no legacy destination taxonomy rows. If your backups lack the actual upload files, restore or reselect the images.
5. Check stale content, real tour terms, translated routes, live prices, and mail delivery. Existing Contact content is kept. Add `[tpm_contact_form]` to that page if you want the native form there. If you revert the migration, restore the staging backup before switching to the old theme.

## Translation, inquiries and compatibility

The theme uses translatable strings and a POT catalog. The optional language switcher supports Polylang, TranslatePress and WPML when enabled. On a plugin-free site, set manual language links under **Header & Fallback Menu** and maintain the translated pages in WordPress. These links do not reproduce Polylang’s translation routing or generate translations. Recheck the original `/fr/` and `/es/` routes if changing your translation setup.

Tour submissions are emailed through WordPress `wp_mail()` and the form reports delivery acceptance by WordPress. The host must be configured for real email delivery. The form issues inquiries and estimated prices. Live capacity, payments, coupons, WooCommerce checkout and historical booking administration are outside the native theme’s scope. The site can continue to store the old booking data on staging for export or reference.

Gutenberg is included in WordPress. Classic Editor and builders are optional. Builders can render into the standard page body, the Full Width template, or Blank Canvas. Use the Trips Point dashboard and native tour fields for theme-owned layouts. Theme-registered tour routes require this theme or another implementation of the same data model after a theme switch. The records remain in the database.

## Source layout

- `functions.php` loads the modules in `inc/`.
- `inc/content-model.php` registers tours, fields, taxonomies and FAQs.
- `inc/inquiries.php` handles native inquiry forms and mail.
- `inc/admin/import.php` runs the demo import and Sahara migration.
- `template-parts/` and `page-templates/` contain reusable layouts.
- `assets/src/css/` contains source CSS. Run `npm run build` to regenerate `assets/dist/`.
- `demo/content.json` and `demo/media/` contain the sample site data and photos. The bundled demo photos and logo come from the existing Trips Point Morocco site.
