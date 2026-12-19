# Visual editor: developer handoff

Site: trips-point-morocco.com (WordPress 7.2, Hostinger, Polylang EN/FR/ES, WooCommerce, LiteSpeed Cache).
Theme: `wp-content/themes/trips-point-morocco-sahara`. All work below is merged to `main` (last: PR #9, `3f6fbdd8`).

Goal: the owner controls the whole site from the dashboard, Elementor-style, without touching code.
Status: about 78% built, about 25% verified. Nothing has been tested in a real editor or on a phone.

## 1. How it works (read first)

- **Section blocks** `tpm/home-*`, `tpm/hero`, `tpm/tour-explorer`, `tpm/latest-guides`: server-rendered, registered in `inc/section-blocks.php` and `inc/home-blocks.php`, edited via `assets/js/section-blocks-editor.js` and `home-blocks-editor.js`.
- **"Convert to editable blocks"**: REST route `GET /tpm9/v1/editable/{section}` (`inc/story.php`) returns serialized block markup built in `inc/home-editable.php`. The editor JS parses it, checks `isValid`, then `replaceBlocks`. Invalid markup shows an error and changes nothing.
- **Layouts**: private post type `tpm_layout` with meta `_tpm9_layout_type`. Types (`tpm9_layout_types()`): blog-listing, tour, post, header, footer, announcement, popup. A layout is created as a draft from Dashboard → Trips Point → Visual editing (`inc/admin/visual-editing.php`) and is live only when published. `tpm9_render_layout($type)` returns '' when none is live, so templates fall back to built-in markup. This fallback is the safety net: keep it.
- **Header**: `template-parts/header/site-header.php` keeps the `<header data-header>` wrapper and the drawer; only the contents come from the layout. `tpm9_header_layout_html()` re-adds `tpm/header-actions` (menu button, `data-menu-toggle`) if missing.
- **Footer**: `footer.php` echoes the layout, else `template-parts/footer/site-footer.php`.
- **Announcement and popup**: `inc/site-notices.php`. Settings are post meta (`_tpm9_n_*`), edited in a "Show settings" meta box. JS is in `assets/js/app.js`, CSS in `assets/src/css/15-section-blocks.css`.
- **Design tokens**: `inc/assets.php` `tpm9_token_declarations()` prints CSS variables on the front end and in the editor iframe. Customizer: Brand & Design and Typography (`inc/customizer.php`). New: button shape, section spacing, page width.
- Docs in repo root: `visual-editor-plan.md`, `visual-editing-guide.md`, `visual-editor-test-report.md`, `visual-editor-staging-checklist.md`.

## 2. Dev notes and gotchas

- Source CSS is `assets/src/css/*.css`. Build: `npm ci` then `npm run build` (`tools/build.mjs`) writes `assets/dist/*.min.*`. The build also rewrites `assets/dist/tour.min.css` and `app.min.js` with no source change; run `git checkout` on them unless you edited `tour.css` or `app.js`.
- Files use CRLF line endings. Keep them.
- Block markup written in PHP must match what the core block's `save()` outputs, or the editor flags "invalid block". This is the main risk in section 3.
- No staging site exists. Do not publish layouts on live to test.
- Minimum workflow per change: branch, PR into `main`, owner merges.

## 3. To do, in priority order

### A. Verification on staging (blocks everything else)
1. Create a staging copy (Hostinger staging or WP Migrate DB). Run `visual-editor-staging-checklist.md` sections 1 to 8 and fix every failure.
2. Open each converted section in the editor: Story, Trust, Hero, Why, Final CTA, Comparison, Gallery, Reviews, FAQ, Tours, Blog. Confirm no "invalid block" notice and no visual change on the live page at 1280, 768 and 393 px.
3. Footer layout: confirm the `core/list`, `core/html` and group markup validates. Same for the announcement and popup default markup in `inc/site-notices.php`.
4. Header layout: mobile drawer, transparent-over-hero state, language switcher, and the menu button when the buttons block is deleted.
5. Announcement bar on the homepage overlay header: confirm it does not cover the logo or break hero spacing. Check the sticky offsets on tour and guide pages (`--tp-header-h`).
6. Booking submit end to end, editor-role permissions (editors edit existing layouts but do not see the Visual editing tab), PageSpeed mobile (no regression), logged-out `/wp-json/tpm9/v1/home` returns forbidden.
7. Real phone test of the homepage and the popup (scroll lock, close, tap targets).

### B. Multilingual (Polylang)
8. Check whether the FR and ES homepages have their own block layouts.
9. Header, footer, announcement and popup layouts are single records, so all languages show the same text. Decide and implement: one layout per language (store `pll_get_post_language`, pick by `pll_current_language()` in `tpm9_layout_post()`), or copy-per-language in the Visual editing tab.
10. Popup and announcement `localStorage` keys are per layout, not per language; fine, but confirm.

### C. Content that freezes on convert
11. Converted reviews, footer link columns and the copyright year become static text. Options: a live reviews block, a footer link block bound to the Menus, and a `{year}` token. Choose and implement.
12. Menu links are still edited in Appearance → Menus. Consider a navigation block that reads the same menu so the owner stays in the visual editor.

### D. Design controls
13. Per-device styling beyond hide: font size and spacing per breakpoint on section blocks.
14. The new "Space between sections" control scales only `.tp-section` (`10-skin.css`). Tour pages (`tour.css`) and parts of the homepage use their own padding. Bring them onto `--tp-space-scale` or document the limit.
15. Check page width above 1240 px does not break the header or the hero at 393 and 1920 px.

### E. Cleanup and security
16. Disable the Classic Editor plugin (it is active with "allow users" on, so editors can bypass blocks).
17. Check `wp-content/mu-plugins` on the server for the many `sc_*` and `*_kinetic-scanner-fix` files. They are not in this repo. Treat as possible malware: scan, compare with a clean copy, remove, rotate credentials if confirmed.
18. Delete unused old theme folders on the server.
19. Delete stale branches: `codex/deploy-dashboard-copy` locally and the `stage*` branches on GitHub.
20. Go-live: after staging passes, repeat checklist sections 1 and 2 on the live site. Rollback: Visual editing → "Use built-in layout" per type, Homepage panel → "Return to classic layout", or revert the merge.

## 4. Known limits (by design, not bugs)

- The header wrapper, the mobile drawer and the menu button stay built in; they carry JS hooks (`[data-header]`, `[data-menu-toggle]`, `is-scrolled`) that plain blocks cannot.
- The tour booking card stays in place on tour layouts.
- The floating WhatsApp button is not part of the footer layout.
- Tours and blog sections keep live blocks (`tpm/tour-explorer`, `tpm/latest-guides`); only their headings are plain blocks.

## 5. Acceptance

Done when: every checklist line passes on staging, the owner publishes each layout once on live without a visual change, FR and ES behave as agreed in item 9, and section E is closed.
