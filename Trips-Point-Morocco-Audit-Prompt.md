# Trips Point Morocco — Complete Website Audit and Improvement Plan

## Role
Act as a Senior UI/UX Designer, Design Director, Senior Full-Stack Developer and WordPress Architect with over 15 years of professional experience in premium travel websites, design systems, conversion optimization, responsive development, WordPress, PHP, JavaScript, CSS, MySQL, SEO, accessibility, performance and security.

## Project context
- Production: https://trips-point-morocco.com/
- Repository: https://github.com/tripspointmorocco-del/trips-point-morocco-main.git
- Design reference: https://www.marrakech-desert-trips.com/
- Industry: Morocco travel, private tours, Sahara desert tours and day trips.

Transform the existing website into a premium, trustworthy, high-converting, responsive, scalable and fully dynamic platform that is easily editable from the WordPress dashboard. Use the reference for inspiration without copying proprietary assets or identity.

## Main task
Perform a comprehensive audit and produce a prioritized implementation plan. Do not modify files or production yet. Inspect the actual website, repository and WordPress installation wherever access is available. Support every finding with evidence; distinguish verified problems from suspected issues. Document access limitations.

## Phase 1 — Project discovery
Analyze themes, child themes, plugins, PHP templates, CSS/JS, CPTs, taxonomies, custom fields, metadata, blocks, page builders, database, REST APIs, dependencies, Git, hosting and caching. Identify hardcoded content, duplicated functionality, unused assets, deprecated code, conflicts, PHP/JS errors, missing dependencies, database inconsistencies and non-editable components. Produce an architecture map.

## Phase 2 — Visual design audit
Inspect homepage, archives, categories, single tours, desert tours, day trips, blog archive and articles, about, contact, booking, search, 404, header, footer and mobile navigation. Evaluate hierarchy, alignment, spacing, typography, colors, images, proportions, radii, shadows, icons, readability, brand consistency and conversion. Capture screenshots where possible and identify responsible selectors, templates and files.

## Phase 3 — Unified design system
Create a warm, elegant, authentic and modern Moroccan travel design system. Review existing branding before changing it. Define primary, secondary, accent, background, surface, text, muted, border and semantic colors; responsive H1–H6, body, labels, navigation, buttons, prices and badges; a consistent spacing grid, containers, padding and gaps. Standardize buttons, tour/blog cards, badges, forms, filters, dropdowns, tabs, accordions, galleries, testimonials, breadcrumbs, booking widgets and CTAs. Centralize values in CSS variables, theme settings or global styles. Avoid excessive shadows, gradients and harsh borders.

## Phase 4 — Header and navigation
Review compact header height, logo proportions, alignment, sticky behavior, dropdowns, booking CTA, language selector, mobile hamburger and side navigation, keyboard accessibility. Keep English active and configurable language links for future subdomains. Prevent overflow, layout shifts and obstruction.

## Phase 5 — Homepage
Audit hero, trust indicators, featured tours, categories, destinations, why choose us, experiences, testimonials, FAQs, blog, booking CTAs and footer. Communicate what the company offers, why it is trustworthy, available tours and how to book. Make every section dashboard-editable. Never fabricate ratings, reviews or customer counts.

## Phase 6 — Single tour pages
Verify and audit existing selectors: `tpm92-gallery`, `tpm92-gallery-side`, `tpm92-gallery-all`, `tpm92-facts`, `tpm92-tabs`, `tp-container`, `tp-trust__list`, `tp-archive-bar`.
- Heading: full available width, appropriate typography, breadcrumbs, ratings and location; avoid unnecessary wrapping without sacrificing mobile readability.
- Gallery: responsive grid, image proportions, desktop radius, mobile structure, lightbox, loading and controls.
- Facts: compact layout, consistent icons, labels, spacing and colors.
- Tabs: sticky navigation, touch scrolling, hidden unnecessary scrollbar, automatic active-tab visibility, scroll synchronization and sticky header compatibility.
- Content: overview, highlights, itinerary, maps, accommodation, inclusions/exclusions, important information, FAQs, reviews and related tours.
- Booking: pricing, forms, dates, travelers, WhatsApp, desktop sidebar, mobile booking bar, validation and confirmation. Avoid obstructing content.

## Phase 7 — Archives and categories
Use consistent hero design with dynamic category/type content. Improve filters, sorting, cards, grids, navigation, pagination, empty/loading states and mobile controls. Remove redundant elements only after verifying functionality and accessibility. Generate content dynamically from WordPress.

## Phase 8 — Blog
Improve archive layout, featured images, article heroes, reading width, typography, authors, metadata, table of contents, related articles, internal links and mobile readability. Maintain brand consistency.

## Phase 9 — Responsive audit
Test widths 320, 375, 390, 430, 768, 1024, 1280, 1440 and 1920px. Identify overflow, broken grids, overlap, image sizing, spacing, font sizes, unusable buttons, sticky conflicts, menus, galleries, filters and booking issues. Prioritize mobile-first development.

## Phase 10 — WordPress CMS architecture
Review existing editing architecture before recommending Gutenberg, Elementor, Classic Editor or another solution. Avoid competing editing systems without justification. Administrators must manage homepage sections, heroes, tours, categories, prices, galleries, itineraries, accommodation, maps, reviews, FAQs, posts, header/footer, menus, contact details, WhatsApp, language links, colors, typography and global styles without source-code edits. Use suitable WordPress APIs, CPTs, taxonomies, fields, reusable templates and dynamic queries. Separate content from presentation. Preserve content, URLs, metadata and database records.

## Phase 11 — Code quality
Review PHP errors, unsafe type conversions, hooks, JS errors, duplicated CSS, excessive !important, hardcoded values, inline styles, unused scripts, invalid HTML, compatibility, coding standards, validation, escaping, nonces and database queries. Investigate TPM Blocks and tpm-catalog-display if installed. Resolve root causes rather than hiding errors through cache purges or disabled reporting.

## Phase 12 — Performance
Measure LCP, INP, CLS, TTFB, image optimization, responsive images, WebP/AVIF, lazy loading, fonts, CSS/JS, render-blocking resources, queries, page/object caching and third-party scripts. Target LCP ≤ 2.5s, INP ≤ 200ms, CLS ≤ 0.1, no avoidable overflow and no unresolved critical frontend errors. Do not guarantee untested scores.

## Phase 13 — SEO and accessibility
Audit headings, metadata, canonicals, XML sitemaps, robots, structured data, tour schema eligibility, breadcrumbs, internal links, alt text, broken links, redirects, Rank Math and CPT indexing. Review WCAG 2.2 AA: contrast, keyboard navigation, focus, labels, menus, touch targets, screen readers and reduced motion.

## Phase 14 — Security and reliability
Review core versions, plugin/theme vulnerabilities, permissions, authentication, REST permissions, form security, backups, SSL, logging and staging/production configuration. Never expose secrets or perform destructive operations or production deployments without explicit approval.

## Phase 15 — Deliverables
Create these files in `docs/audit/`:

1. `PROJECT_AUDIT.md`
2. `UI_UX_AUDIT.md`
3. `DESIGN_SYSTEM.md`
4. `WORDPRESS_ARCHITECTURE.md`
5. `PERFORMANCE_AUDIT.md`
6. `SEO_ACCESSIBILITY_AUDIT.md`
7. `IMPLEMENTATION_PLAN.md`
8. `TESTING_CHECKLIST.md`

Include executive summary, architecture, issues, evidence/screenshots, root causes, affected pages/components/files/selectors, solutions, benefits, effort, dependencies, risks and acceptance criteria.

Priorities: P0 critical (functionality/security/data); P1 high (UX/mobile/booking/editing); P2 medium (consistency/maintainability/performance); P3 low (optional refinements).

| ID | Issue | Evidence | Root cause | Affected files | Proposed solution | Priority | Effort | Acceptance criteria |
|---|---|---|---|---|---|---|---|---|

## Phase 16 — Implementation roadmap
1. Backups, staging and stabilization.
2. Critical PHP, JS, plugin and database issues.
3. Design system and global styles.
4. Header, footer and navigation.
5. Homepage optimization.
6. Tour pages and booking experience.
7. Archives, filters and blog.
8. WordPress editing architecture.
9. Responsive design and accessibility.
10. Performance, SEO and security.
11. Regression testing and production deployment.

For each stage define objectives, tasks, files, dependencies, effort, risks, testing, rollback and definition of done.

## Strict rules
- Do not rebuild unnecessarily or add unjustified plugins.
- Do not duplicate functionality or hardcode editable content.
- Do not delete content, break URLs or overwrite unrelated Git changes.
- Do not use temporary CSS patches as permanent architectural solutions.
- Do not claim fixes without testing.
- Distinguish verified and suspected issues; document untested areas.
- Preserve business functionality and prioritize maintainability and scalability.

## Final instruction
Start with discovery and audit only. Inspect the actual repository, WordPress installation and live website wherever access is available. Produce a professional, evidence-based audit and actionable roadmap. Recommend the best future architecture. Wait for my approval before implementation or production changes.
