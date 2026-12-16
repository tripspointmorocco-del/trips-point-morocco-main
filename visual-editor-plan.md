# Visual editing plan: Homepage, Single Tour, Single Page, Blog listing, Blog posts

Branch: `staging-editor` (never merged to `main` until it has passed on the staging copy).
Editor: the built-in WordPress block editor (decided). No new plugin.

## Scope

In: Homepage, Single Tour, Single Page, Blog listing, individual blog posts.
Add, edit, remove and rearrange sections without code, keeping today's design, dashboard,
functionality and responsiveness.

Out: header, footer, Tours Archive, new dynamic fields, full block-theme conversion.

## What exists today (so we build on it, not around it)

| Page type | Today | Gap |
|---|---|---|
| Single Page | `page.php` already prints `the_content()` and a `tpm/page-header` block | Already editable. Missing: section patterns, wide/full-width layout, editor looks different from the site |
| Blog post | `single.php` prints `the_content()` (reading time, byline, trust, CTA, related are fixed) | Body editable. Header/CTA/related blocks are fixed |
| Homepage | `front-page.php` renders template parts in an order saved in the Customizer; text lives in theme mods. A Homepage panel (shipped) edits those settings | Sections can be hidden/reordered but not added, duplicated or removed, and not edited on the page |
| Blog listing | `home.php` -> `template-parts/blog/landing.php`, copy in theme mods | Fixed layout |
| Single Tour | `single-mde_tour.php` (500 lines), content from tour fields | Fixed section order. New dynamic fields are out of scope, so only layout can be editable |

Already in the theme: `theme.json`, `editor-styles` (`editor.min.css`), `align-wide`, blocks `tpm/hero`,
`tpm/tour-explorer`, `tpm/faq`, `tpm/tour-reviews`, `tpm/section`, `tpm/page-header`, route map.

## Architecture

**Section blocks.** Each existing section is exposed as a server-rendered block that calls the
existing template part, so markup, CSS and behaviour stay identical. Block settings hold only
what the section already reads (counts, show/hide); text keeps coming from the same settings,
shown in the block's sidebar. No new data model.

**Layouts as block lists.**
- Homepage: the Home page's own content holds the blocks.
- Blog listing, Single Tour, Blog post chrome: one block list each, stored in a private
  `tpm_layout` post type (one record per page type), edited in the normal block editor.
- Single Tour keeps its two-column structure: blocks arrange the main column; the sticky
  booking card stays fixed so booking and forms cannot be removed by accident.

**Safe fallback.** If a layout has no blocks yet, the template renders exactly as today.
Switching on is per page type and reversible (delete the layout to return to the old output).

## Stages (each is testable on staging on its own)

0. **Staging setup.** Owner creates the Hostinger staging site and deploys `staging-editor`.
   Baseline screenshots of all five page types at 1280 / 768 / 393 for later comparison.
1. **Foundation (built and live-tested, see the test report).** Done: 12 homepage section blocks registered from the existing template parts (`inc/section-blocks.php`), a "Trips Point sections" block and pattern category, the private `tpm_layout` type with safe fallback, real site CSS in the editor preview for the front page and layouts, and a block button that opens the Homepage panel. Wide/full alignment already worked. Not yet verified: how the preview looks in the real editor (needs staging).
   Original scope: Editor styles match the front end; wide/full alignment; a "Trips Point
   sections" pattern category; section-block registry; capability check; block allow-list.
2. **Single Page and Blog post body (built and live-tested, see the test report).** Done: six section patterns (intro, image + text, three highlights, call to action, key facts, gallery) plus the three travel-guide patterns under "Trips Point sections"; `single.php` split into article and related parts with a Blog post layout hook (output verified identical to before when no layout exists); blocks "Blog post article" and "Related travel guides"; section blocks can sit full width inside page text. The Single Page template already used the editor and needed no change. Not yet verified: patterns in the real inserter and the layout screen (needs staging).
   Original scope: Section patterns (intro, image + text, FAQ, call to
   action, gallery, itinerary); post layout chrome as blocks (byline, CTA, related guides).
3. **Homepage (built and live-tested, see the test report).** Done: `front-page.php` prints the Home page's blocks when it holds section blocks, otherwise the classic layout (unchanged); "Build from current homepage" and "Return to classic layout" in the Homepage panel (REST route `/tpm9/v1/home/layout`), with the old content kept as a backup and in revisions; in block mode the panel hides order/show switches. Logic tested with the real block parser. Not yet verified on staging: how blocks render on the real homepage, hero image loading priority, and the layout switch in the real editor.
   Original scope: Section blocks for hero, trust, tours, comparison, why, story (with extra
   blocks), gallery, FAQ, reviews, blog, content, final. One-click "Build from current
   homepage" so the owner starts from what is live. Homepage panel and Customizer keep working.
4. **Blog listing (built and live-tested, see the test report).** Done: `landing.php` split into header, page text, posts and call-to-action parts with four matching blocks; a saved Blog listing layout can reorder, remove or add sections around them; with no layout the output is identical to before (verified for the main posts page and the Travel Guide page). Not yet verified on staging: the layout screen and the live listing in both entry points (`home.php`, `page-blog.php`).
   Original scope: Header, filter chips, post grid, pagination and CTA as blocks.
5. **Single Tour (built and live-tested, see the test report).** Done: the six main-column sections (overview + who it suits, itinerary and map, included, good to know, FAQ, reviews) moved unchanged into `template-parts/tour/` with matching blocks; a saved Single tour layout can reorder or remove them and add other blocks in that column; the tab bar drops tabs for removed sections. Output with no layout is identical to before (10,407 characters, no warnings, in a stand-in run). Fixed and not movable by design: title and meta, gallery, key facts, tab bar, the booking card (form, `tour.js` hooks), related tours, mobile booking bar, lightbox. Deviation from the original scope: related tours stay fixed because they sit outside the main column. Confirmed: `single-mde_tour.php` is the live tour template (nothing overrides it). Not yet verified on staging: a real tour, booking submit, tabs scroll-spy, route map and reviews in layout mode.
   Original scope: Overview, itinerary + route map, included, info, FAQ, reviews, related as
   blocks in the main column; booking card and gallery locked in place.
6. **Dashboard and roles (built and live-tested, see the test report).** Done: dashboard tab **Visual editing** (`inc/admin/visual-editing.php`) listing the five page types with status, opening each page type's layout (created as a draft from the built-in blocks on first use, identified by meta so it survives publishing), "Use built-in layout" to switch back, an editor notice explaining publish/draft, wrapped-section spacing fix for tour dividers (verified identical in Chromium), and `visual-editing-guide.md`. Roles: administrators create and switch layouts; editors edit existing layouts' blocks. Not yet verified on staging: the admin screens and the redirect into the real editor.
   Original scope: "Edit visually" shortcuts per page type in the existing dashboard;
   editor roles; short owner guide.
7. **Verification and rollout (local checks done; staging checks and go-live pending).** Done locally: all changed PHP and JS lint clean; original vs new output identical for blog posts (normal and travel guide), blog listing (both entry points) and the tour page; homepage build/reset logic; layout create/switch/permissions; tour divider spacing and the patterns checked in Chromium (no overflow at 1280 and 393; stacking; full-width blocks); no new front-end scripts (editor and admin only); front-end CSS growth about 0.2 KB. Note: PR #1 merged Stage 1 into `main` (live) on 2026-12-16 14:25 UTC; verified healthy (home, tours, travel guide 200, REST route and `tpm_layout` present, no PHP errors); it changes nothing for visitors. Pending: `visual-editor-staging-checklist.md` on the staging copy, then owner-approved merge of the remaining stages.
   Original scope: Full matrix below; then merge to `main` only with owner approval.

## Verification matrix (every stage)

- Look: before/after screenshots identical for a page with no edits (1280, 768, 393, 320).
- Edit: add, remove, duplicate, reorder, save, reload; edit text and swap an image.
- Function: booking form submit, date picker, selects, tour tabs, route map, FAQ accordion,
  reviews, language switch, search, cart/commerce pages untouched.
- Responsive: no horizontal overflow; tap targets >= 44px; contrast per `DESIGN.md`.
- Dashboard: existing screens and the Homepage panel still work; Customizer settings in sync.
- Performance: no new front-end script or stylesheet on pages that do not use a block.
- Rollback: deleting a layout restores the previous output.

## Risks

- Tour template is large; blocks must not change booking markup or `tour.js` hooks.
- Editors can delete sections; mitigate with locked blocks and the "Build from current" reset.
- Stored block markup depends on block names; names are fixed in Stage 1 and not renamed later.
- Multilingual links (`multilingual.php`) must resolve in block output.

## Needs from the owner

- Staging site address and a way to deploy the `staging-editor` branch to it.
- A staging database copy, so the real homepage and tours can be tested.

## Live test notes (2026-12-16)

Run on the live site after the Stage 2–7 merge (homepage build/reorder/reset, blog listing, tour and blog post layouts published briefly, compared with pre-merge snapshots, then returned to the built-in layout).

- **Fixed:** the tour layout's reviews block was named `tpm/tour-reviews`, which the theme already registers (`inc/home-blocks.php`, a review card grid). Registration was skipped and Reviews disappeared from a published layout. The section block is now `tpm/tour-traveller-reviews`. Block names are stored in saved content, so a new section block must not reuse any name in `inc/home-blocks.php` or the `tpm-blocks` plugin's `blocks.json` unless it registers first (it does: init priority 55 vs 900).
- **Changed:** the tour layout renders inside the content column (same point in the page as the built-in sections) instead of before the page header.
- **Not run on live:** booking submit, editor-role permissions, PageSpeed, a phone-width browser pass.

## Later changes (2026-12-16)

- **Our Story redesign.** `template-parts/home/story.php` now prints alternating editorial rows with painted brush-stroke photos (masks in `assets/images/masks/`). Row data comes from one function, `tpm9_story_data()` (`inc/story.php`), so the template and the editor conversion cannot drift. Old `.tp-story` layout CSS was removed; only the figures block (`.tp-story__stats`) remains.
- **Convert to editable blocks.** The Our Story section block has a sidebar button that replaces it with ordinary group, heading, paragraph, image and link blocks (REST `GET /tpm9/v1/editable/story`). Live-tested: 0 invalid blocks, an edit saved and showed on the public page. After conversion the text is edited in the canvas and the Homepage panel / Customizer no longer drive that section. The automatic tour-count figure is not converted.
- **Still preview blocks (edited in the Homepage panel):** hero, trust bar, tours, comparison, why book direct, FAQ, reviews, travel guides, page content, final call to action, gallery. Data-driven ones (tours, reviews, FAQ, guides) should stay that way; trust, why and final call to action are the next candidates but contain icons and an inline SVG.
- **Open items:** booking submit, editor-role permissions, PageSpeed scores, Safari mask check, typing in the canvas by hand, homepage at phone width on a real device.
