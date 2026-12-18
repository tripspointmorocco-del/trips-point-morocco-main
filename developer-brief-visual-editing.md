# Trips Point Morocco | WordPress visual editing brief

Website: https://trips-point-morocco.com/

## What I want to achieve

I want a nontechnical member of our travel team to open the WordPress dashboard, find a page or tour, select a section in a visual preview, change its content, check the result on mobile and desktop, and safely publish or undo the change. The current website design is the approved starting point. The reference to premium ThemeForest themes describes ease of use and polish. I am not asking for a redesign.

Please quote **Phase 1 as a standalone milestone**. Estimate the later phases separately. Start with a read-only review of the current project and demonstrate each milestone on staging before production release.

## What you will inherit

- A custom WordPress theme in `wp-content/themes/trips-point-morocco-sahara` and custom plugins including `tpm-blocks`, `tpm-tours-booking-v3.0.2` and `tpm-catalog-display`.
- An existing Trips Point dashboard, Visual editing screen, WordPress block editor, shared layouts stored as `tpm_layout`, a Homepage panel, Customizer, theme.json, tour gallery, group pricing, timeline and illustrated route editor.
- Existing layouts for single tours, blog posts and the blog listing. Some editor sections show a label instead of rendered content. Check the active theme, saved layouts, plugin versions and actual data sources on staging before estimating changes.
- Useful starting files in the theme: `inc/admin/visual-editing.php`, `inc/admin/website-controls.php`, `inc/section-blocks.php`, `assets/js/section-blocks-editor.js`, `single-mde_tour.php` and `template-parts/tour/`.

Prefer extending the existing native WordPress editor and components. If you propose an external builder, new paid plugins or a migration, explain the benefits, recurring costs, performance impact, compatibility and exit plan before implementation.

## Phase 1 | A complete visual editing workflow for one tour

Use “Private 3-Day Marrakech to Merzouga Desert Tour” and a second, shorter tour with different content. Do not hardcode their IDs.

### 1A. Audit and prototype

- Map each visible section to its actual source, who may change it and whether it affects a single tour or a shared template.
- Record current screenshots, booking behavior and key URLs. Back up the staging database, media, settings and code. Demonstrate a restore method.
- Show a simple working prototype or wireframe with a section list, central preview and contextual settings. Agree on which controls belong to each role before extending the editor.

### 1B. Read-only preview

- In Trips Point → Visual editing → Single tour, let me search for and select a real tour. Selecting it must not change the website or set that tour as a global default.
- Render real data and current theme styles for title, gallery, facts, booking strip, tabs, overview, route, timeline, inclusions, prices, FAQ, reviews and booking card where present. Indicate empty or unavailable sections clearly.
- Provide desktop, tablet and phone previews. Prevent booking submissions, payment, outbound messages and analytics in preview. Never expose private content to unauthorized users.
- Checkpoint: switch between two tours and show me the difference without saving anything. The existing public pages must remain unchanged.

### 1C. Edit one tour

- Click the overview to edit its text. Select a gallery image to replace it, change the cover or reorder photos using the Media Library. Show the draft changes immediately. Provide keyboard alternatives to dragging.
- Keep “This tour only” visible. Reuse existing fields and attachment IDs. Never overwrite a shared media file when changing one tour.
- Use the existing editor for complex fields outside this pilot. Open the correct control and return to the selected tour and section without losing unsaved edits.
- Support cancel, undo, draft preview and restore for the pilot fields, including gallery order and cover image. Explain which metadata requires extra revision handling.
- Checkpoint: change the overview and gallery on tour A, preview it on mobile, save on staging and restore the original. Tour B must remain unchanged throughout.

### 1D. Edit the shared layout

- Clearly separate “Edit this tour” from “Edit layout for all tours”. Show the affected scope before saving. Restrict shared layout and global style changes to authorized users.
- Let an administrator move the FAQ section in an unpublished shared layout draft, preview it on both tours, discard it or apply it on staging, then restore the previous layout.
- Preserve booking form placement and behavior, navigation anchors, map rendering, prices, gallery controls and existing saved blocks. Keep one instance of each required component. Show the current built-in fallback.
- Checkpoint: an ordinary content editor cannot change the shared layout through either the interface or a direct request. The administrator can restore the previous layout without losing tour content.

## Future milestones | Estimate separately

| Milestone | Expected controls |
|---|---|
| 2. Global design | Brand palette, local fonts, heading and body sizes, spacing, container widths, cards, buttons, borders, shadows and responsive overrides with inherit and reset. Match the editor to frontend styles. |
| 3. Pages, images and links | Edit homepage, About, Contact and landing sections in context. Replace images, crop for mobile, set focal points, captions and alt text. Pick internal pages, tours, categories, anchors, phone, email, WhatsApp or external links. |
| 4. Header, footer and catalog | Edit logo variants, desktop and mobile menus, booking CTA, language selector, footer columns, social links and copyright. Preview archive and category hero, introduction, cards, filters, sorting and per-category overrides. |
| 5. Advanced tours, maps and tables | Edit facts, timeline, stops, route labels, colors, presets and directions. Add accessible editorial comparison tables. Keep commercial pricing tables linked to the existing pricing engine. Allow booking display changes without changing calculations or payment logic. |
| 6. Travel Guide and library | Edit articles, author information, cover, table of contents, related tours, galleries and CTAs. Provide reusable patterns with explicit shared versus independent copies. |
| 7. Handover and quality | Role-specific help, change history, export and restore, compatibility checks, test results, operating guide and recorded training. Basic permissions, backups and rollback apply from day one. |

## Quality and release requirements

- Work on a staging copy with anonymized customer data and disabled live transactions. Use a separate Git branch. Pushing main deploys this site. Do not push main, publish live changes, replace plugins or migrate production data without my explicit approval.
- Preserve current URLs, search metadata, structured data, accessibility, responsive behavior and booking logic. Do not edit WordPress core. Keep existing tours editable and preserve unknown legacy block attributes.
- Enforce permissions server-side, validate and sanitize input, and escape output. Keep editor-only assets off public pages. Document new dependencies and compare public performance before and after.
- Check 320, 390, 768, 1024 and 1440 px, landscape, keyboard navigation and 200% zoom. Compare the original and updated frontend using identical content. Check long titles, missing images, no price, disabled booking and empty sections.
- Run the existing PHP and JavaScript checks and rebuild generated assets from source. Report any tests you cannot run. Test booking calculations and form validation with test data only.

## What I expect at handover

1. Staging demo and a short recording showing all Phase 1 checkpoints from a nontechnical editor’s perspective.
2. Source code in my repository, including editable source assets, build instructions, dependency list and a scoped reviewable diff.
3. Test report with before and after screenshots, known limitations, migration notes if applicable, and tested rollback instructions.
4. A short guide explaining where to edit each field, what changes globally, how to preview and how to recover an earlier version.

## Please include in your proposal

- Fixed price or estimated hours and rate for each Phase 1 substage, timeline, exclusions and a separate estimate for later milestones.
- What you will reuse, what you will build, and how you will prevent duplicated data and protect current booking functionality.
- Any recurring licenses, ownership terms, access needed, maintenance arrangements and post-delivery bug-fix period.
- One example of a comparable WordPress visual editing system you have built, preferably a short dashboard demo.

The acceptance demo is simple. A member of our team should be able to replace an image, reorder the gallery, change a tour description, check the phone layout and undo the edits without touching code or accidentally changing another tour.
