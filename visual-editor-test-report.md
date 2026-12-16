# Visual editing: test report

Scope: Homepage, Single Tour, Single Page, Blog listing, Blog post. Header, footer, Tours archive, new fields and block-theme conversion are untouched.

**Where it was tested:** locally with PHP stand-ins and headless Chromium, then on the live site (https://trips-point-morocco.com) after the owner asked for the merge. No staging copy was ever used. Every layout was returned to its built-in state after testing; the homepage is currently in block mode (switched on by the owner after testing).

## Result by page type

| Page type | How it is edited | Design unchanged | Function intact | Tested on |
|---|---|---|---|---|
| Homepage | Pages → Home: build from blocks, then add, remove, drag sections; text in the Homepage panel | Same section positions and heights; markup identical apart from wrapper divs and lazy-load attributes WordPress adds | Panel save OK; classic ↔ blocks switch OK, original content restored | Live |
| Single Tour | Trips Point → Visual editing → Single tour layout | Markup identical apart from wrapper divs; dividers and tab bar match | Booking card, gallery, tab scroll-spy, reviews present. Booking submit NOT tested | Live |
| Single Page | Block editor + "Trips Point sections" patterns (9) | Patterns render in the site's fonts and colours; no sideways scroll | Patterns inserted on a draft page, FAQ opens | Live (draft page, since trashed) |
| Blog listing | Visual editing → Blog listing layout | Markup identical apart from wrapper divs | Posts, categories, paging present | Live |
| Blog post | Visual editing → Blog post layout | Markup identical apart from wrapper divs | Article and related guides present | Live |

## Dashboard and plugins
- New dashboard tab "Visual editing" and a private layout type; no existing post type, taxonomy, plugin or admin screen was changed. Existing pages return 200 with no PHP errors.
- Owner's uncommitted plugin edits were never touched.

## Responsiveness
- Phone (393), tablet (768), desktop (1280): no horizontal overflow on the tours archive, Travel Guide, a tour, a blog post and About (headless Chromium, live).
- Homepage at phone width could not be measured (the host blocks automated browsers there). In classic mode its markup matched the original.

## Bugs found and fixed during testing
- Tour layout dropped the Reviews section: the block name `tpm/tour-reviews` already belonged to an older theme block. Renamed to `tpm/tour-traveller-reviews`.
- Wrapper element broke the dividing lines between tour sections: fixed in CSS before release.

## Not tested
Booking submit, editor-role permissions, PageSpeed scores, real-phone check of the homepage, inserting patterns from the "+" panel by hand.
