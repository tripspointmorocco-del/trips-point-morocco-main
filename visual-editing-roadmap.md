# Trips Point Morocco — Visual editing roadmap

## Decision

Extend the Trips Point dashboard and WordPress block editor. Keep the existing PHP templates as working defaults. A nontechnical editor should be able to open a real page, select what they see, edit it, preview it on a phone and undo the change. Use the existing theme design as the initial preset. Treat this document as an implementation brief, not a record of shipped features.

## Evidence and ownership

This review covers the local Sahara theme and TPM plugins. The earlier visual-editor-test-report.md documents historical tests, not current production configuration. Inspect active layouts, overrides, permissions and saved block versions on a staging copy before writing anything.

| Area | What the repository already provides | What to add |
|---|---|---|
| Dashboard | inc/admin/website-controls.php and inc/admin/visual-editing.php expose Website, Content and Visual editing. Some screens require edit_theme_options. | A task-oriented start screen, searchable controls, links to the owning editor and permission-aware explanations. |
| Layouts | inc/section-blocks.php defines reusable sections and tpm_layout records. assets/js/section-blocks-editor.js previews home sections but shows labels for non-home sections. | Preview a selected real tour or article. Support shared template drafts and a prominent scope indicator. |
| Home | Homepage panel, block ordering and optional conversion of some sections to ordinary blocks. | Inline text, photo and link editing with clear ownership. Label converted sections as independent. Never silently convert or disconnect a section. |
| Brand | inc/customizer.php, inc/assets.php and theme.json already cover palette, fonts, size and radius settings. | Make the editor, PHP styles and frontend agree. Expose component colors, spacing, button styles and header/footer variants. |
| Tours | Booking plugin tour-editor.php supports gallery sorting. Group pricing has its own admin screen. Tour layout covers overview, itinerary/map, inclusions, info, FAQ and reviews. | Guided per-tour editor with a complete rendered preview, using the current timeline and existing booking data. |
| Maps | tpm-blocks/route-map/editor.js supports points, days, terrain, line styles and a Merzouga preset. | Direct manipulation, reusable routes, clear map modes and stop consistency checks. |
| Articles | Post body, blog layouts, guide patterns, article styling and scrollable tables. | Stronger article presets, visual table operations, related tour selection and a real post preview. |
| Navigation and catalog | Menu locations, fallback menus, editable term introductions, archive filters and Customizer settings. | Preview header, drawer, footer, archives and category overrides as visitors see them. |
| Existing content | tpm-blocks/README.txt warns about legacy aliases and unknown attributes. | Inventory saved blocks, protect unsupported markup, exercise round-trip saves on copied records. |

Paths without a plugin name are relative to wp-content/themes/trips-point-morocco-sahara. Inspect actual rendering paths before changing them.

## Proposed dashboard

| Destination | First action | Scope |
|---|---|---|
| Edit a page | Find a page, article, category or tour by name or URL | One item |
| Page layouts | Choose a template, then a real preview item | All items using that layout |
| Header and footer | Switch desktop, drawer and footer views | Site-wide |
| Design | Preview colors, type, buttons and spacing | Site-wide |
| Media and reusable sections | Find a gallery, CTA, table or route and see where it is used | Local copy or explicitly shared |
| Review changes | Compare drafts, check mobile and restore | Show all affected records |

Keep current dashboard links working. Route each task to an existing editor where practical. Show a visible label such as “This tour”, “All tours” or “Entire site” before the first edit and again before publication. If the user lacks access, offer the permitted local edit instead of granting broad administrator rights.

## Delivery order

### 1. Make one complete editing journey work

Start with the private Marrakech–Merzouga tour. Add a sample record picker to Single tour layout. Render real sections through the current templates in a scoped preview. On selection, offer Edit content, Edit layout or Edit global style as appropriate. Provide a return path to the same selection after saving. Disable real bookings, payments, outbound messages and analytics inside previews.

**Pass when** a content editor can change the tour overview, replace a photo, reorder the gallery, preview the phone layout and restore the prior content. A second tour must remain unchanged. An administrator can separately preview an FAQ layout change on both tours before publishing.

### 2. Build the shared design controls

Connect existing theme settings to the block editor palette and typography. Keep old values until explicitly changed. Add global controls for maximum width, section gaps, card padding, border radius, shadow, button variants and focus styles. Allow optional tablet and phone overrides with an inherit/reset action. Include actual examples of headings, prices, links, form fields and a table in the preview.

Use the current Deep Petroleum footer as a test. Make its background, bottom bar, gold accents, pattern opacity and logo treatment configurable. Audit fixed CSS values and inline SVG colors. Warn about low contrast and missing font weights. Keep font options limited to available, licensed files.

**Pass when** one draft palette change appears in the editor and preview, reset restores the saved design, and changing the footer does not recolor the booking widget.

### 3. Make text, images and links editable in context

Use native RichText, Media Library and link pickers where possible. Add Replace, Crop or focal point, mobile image, caption, alt text and decorative-image controls. Show cover and gallery roles, reorder handles, keyboard alternatives and a lightbox preview. Warn before replacing shared media globally. Preserve attachment IDs, responsive sizes and original files.

For links offer Page, Tour, Category, Section, Booking form, WhatsApp, Email, Phone and External URL. Store internal references by ID where supported. Explain existing custom destination precedence. Preview the resolved destination and flag missing targets. Keep a distinction between a default link and an explicit override.

**Pass when** an editor can replace a hero image, adjust its phone crop and link a button to a category without copying a URL. Existing gallery order survives save and reload.

### 4. Make navigation and listings editable

Expose logo variants, header CTA, drawer ordering, footer columns, contact details, social links and legal links. Reuse WordPress menu locations. Identify fallback content and explain when a saved menu overrides it. Preview the current language and only show configured destinations.

Add templates for all tours, tour types and destinations. Start from the existing archive. Make the hero, introduction, quick answer, filter visibility, sort defaults, card fields, grid columns, FAQ and closing CTA individually configurable. Use explicit per-category overrides and a reset to shared layout. Keep archive queries, pagination, canonical links and dynamic prices under application control.

**Pass when** a menu change can be checked on desktop and phone, a single category can override its hero without changing others, and zero, one and many results render correctly.

### 5. Simplify tour editing, tables and maps

Group fields into Basics, Media, Route and timeline, Inclusions, Prices, Booking display, FAQ and Preview. Keep existing field owners and the current timeline. Do not restore removed itinerary boxes. Offer booking-strip button labels and visibility, gallery layout and map width presets. Protect the booking engine, validation, calculations, payment logic and required anchors.

Provide two clearly named table types. Editorial tables use native table editing with row and column operations, header cells, captions, alignment and phone preview. Tour price tables read the existing group price records and link to their editor. Never store a second price in a layout. Flag malformed ranges and preview currency and per-person labels with realistic group sizes.

Distinguish illustrated routes, uploaded images and driving directions. Support point dragging with keyboard controls, day reordering, day and stop labels, undo, template duplication and phone preview. Preserve stable point identifiers. Explain that illustration coordinates are schematic. Resolve driving directions from verified places, never from illustration pixels. Flag mismatches between the map and the timeline.

**Pass when** an editor can add a day, reorder stops, restore a route and edit a comparison table without HTML. A test price change on staging must agree across every affected card, table and booking quote.

### 6. Finish articles and reusable patterns

Provide guided starting layouts for travel guides, destination comparisons, About, Contact, FAQ and day trips. Offer article cover, excerpt, byline, table of contents, image gallery, comparison, map, related tours and CTA controls. Reuse existing sections before introducing blocks. Let editors choose automatic or manual recommendations. Display real author and date data.

A pattern should insert an independent copy by default. Shared sections must show usage and affected pages before updates. Explain local overrides and how to revert to inherited values.

**Pass when** someone can draft a guide with a gallery, comparison table, route and linked tour, then change the article without altering the shared blog template.

### 7. Release safely

Start permissions and rollback work in phase 1. Finish with a dashboard health check, onboarding examples and a short task guide. Separate content editing, design management, pricing and publishing permissions. Check authorization on every write, including REST previews. Do not expose customer or booking records to layout editors.

Verify what revisions actually restore for block content, metadata, menus, options and theme settings. Add versioned snapshots for uncovered values. Preview a diff and support a scoped rollback. Keep the original template fallback available. Back up existing content and validate any migration on staging before production.

**Pass when** an editor cannot alter protected settings, an administrator can undo a published layout change, and an untouched legacy block survives open, preview and save without losing attributes.

## Release checklist

- Test widths 320, 390, 768, 1024, 1366 and 1920, plus landscape and 200% zoom. Check keyboard use, focus, drawer, sticky booking panel, table scrolling and gallery controls.
- Test published, draft, inherited, overridden, missing-media and empty-data states. Exercise one short day trip and one long desert tour.
- Compare the editor preview and public view at the same width. Record differences and check for duplicate section IDs, booking forms and structured data.
- Run theme PHP and JavaScript checks, rebuild CSS and inspect the scoped diff. Keep live transactions and real messages disabled in previews.
- Give a nontechnical tester five tasks without guidance. Replace a photo, change a link, edit a route, update a table and restore a draft. Record where they get stuck before expanding the editor.
- Deliver one reversible change at a time. Publishing main deploys the website. Keep editor work off main until tested and approved.
