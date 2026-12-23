---
name: Trips Point Morocco
description: Moroccan editorial travel for a local tour operator. Warm paper, teal ink, serif headlines, gold used sparingly.
colors:
  teal-action: "#0a717d"
  teal-night: "#0f3a44"
  teal-bright: "#1296ab"
  paper-ivory: "#fcfbf8"
  surface-white: "#ffffff"
  mist-teal: "#eaf2f3"
  silver-line: "#d3dbdf"
  brown-heading: "#542201"
  ink-brown: "#3a2413"
  muted-slate: "#5f6b70"
  gold-accent: "#c99a2e"
  gold-ink: "#8a6004"
  success-green: "#23704a"
  danger-red: "#a3321f"
  whatsapp-deep: "#075e54"
typography:
  display:
    fontFamily: "Cormorant Garamond, Georgia, serif"
    fontSize: "clamp(2.75rem, 1.35rem + 6vw, 6.25rem)"
    fontWeight: 500
    lineHeight: 1.15
  headline:
    fontFamily: "Cormorant Garamond, Georgia, serif"
    fontSize: "clamp(1.875rem, 1.45rem + 1.8vw, 2.75rem)"
    fontWeight: 600
    lineHeight: 1.15
  title:
    fontFamily: "Cormorant Garamond, Georgia, serif"
    fontSize: "clamp(1.375rem, 1.2rem + 0.7vw, 1.75rem)"
    fontWeight: 600
    lineHeight: 1.15
  body:
    fontFamily: "DM Sans, system-ui, sans-serif"
    fontSize: "1.0625rem"
    fontWeight: 400
    lineHeight: 1.65
  label:
    fontFamily: "DM Sans, system-ui, sans-serif"
    fontSize: "0.8125rem"
    fontWeight: 600
    letterSpacing: "0.08em"
rounded:
  sm: "8px"
  md: "12px"
  lg: "18px"
  field: "10px"
  pill: "999px"
spacing:
  xs: "4px"
  sm: "8px"
  md: "16px"
  lg: "24px"
  xl: "32px"
  section: "clamp(4rem, 2.8rem + 4.5vw, 7rem)"
components:
  button-primary:
    backgroundColor: "{colors.teal-action}"
    textColor: "{colors.surface-white}"
    rounded: "{rounded.sm}"
    height: "48px"
  button-dark:
    backgroundColor: "{colors.teal-night}"
    textColor: "{colors.surface-white}"
    rounded: "{rounded.sm}"
    height: "48px"
  select:
    backgroundColor: "{colors.surface-white}"
    textColor: "{colors.teal-night}"
    rounded: "{rounded.field}"
    height: "40px"
  date-field:
    backgroundColor: "{colors.surface-white}"
    textColor: "{colors.teal-night}"
    rounded: "{rounded.field}"
    height: "40px"
  tab:
    textColor: "{colors.muted-slate}"
  tab-active:
    textColor: "{colors.teal-action}"
  archive-bar:
    backgroundColor: "{colors.paper-ivory}"
    textColor: "{colors.teal-night}"
---

# Design System: Trips Point Morocco

<!-- Qualitative language below is inferred from PRODUCT.md and the owner's own Global Design Review ("Moroccan Editorial Travel"); it was not confirmed in an interview. Revise any line that feels wrong. -->

## Overview
**Creative North Star: "The Travel Journal"** *(inferred)*

A well-kept field journal from a local team: warm ivory paper, serif headlines in brown ink, teal for everything the visitor can act on, and a little gold. Photography of the Sahara, kasbahs and camps carries the emotion; the interface stays calm and gets out of the way so a traveller can compare tours, read what is included and reach a person.

The system keeps the existing brand rather than replacing it. It is meant to feel premium, modern and authentic, never like a travel-template or a marketplace listing.

**Key Characteristics:**
- Serif display voice (Cormorant Garamond) over a clear sans interface (DM Sans).
- Teal does the work; gold decorates; brown only for selected editorial headings.
- Light borders and tonal surfaces at rest; soft shadows only on things that float.
- One shape language for controls: rounded 8-12px, never sharp, pills only for badges.
- Everything the owner can change (colours, radius, labels) comes from the Customizer, so nothing is hard-coded to a look.

## Colors
A warm paper ground with a cool teal accent and a restrained gold.

### Primary
- **Action Teal** (#0a717d): buttons, links, active tab, focus ring, calendar and chevron chips on hover. White text on it is 5.7:1.
- **Night Teal** (#0f3a44): functional headings, form labels, select text, footer and dark bands, dark buttons.

### Secondary
- **Bright Teal** (#1296ab): logo-derived accent for illustration and large decoration only.
- **Gold** (#c99a2e): decorative accents, the active-tab underline, stars. Never for text.
- **Gold Ink** (#8a6004): the only gold allowed for text on light surfaces (5.4:1). Recomputed from the Customizer in `inc/assets.php`.

### Neutral
- **Ivory Paper** (#fcfbf8): page background. **Surface White** (#ffffff): cards, fields, popups.
- **Mist Teal** (#eaf2f3): soft surfaces, facts, FAQ, chip circles. Despite the token name `--tp-sand`, it is a cool grey-teal.
- **Silver Line** (#d3dbdf): borders and dividers. **Brown Heading** (#542201) and **Ink Brown** (#3a2413): editorial headings and body text. **Muted Slate** (#5f6b70): secondary text (5.3:1 on paper).
- **Success** (#23704a), **Danger** (#a3321f), **WhatsApp Deep** (#075e54, text and button fills; the bright WhatsApp green is for icons only).

### Named Rules
**The Teal Works, Gold Decorates Rule.** Anything clickable or focused is teal; gold is only ever ornament or the underline of the active tab.
**The Ink Contrast Rule.** Text uses `--tp-gold-ink`, `--tp-accent-ink` and `--tp-wa-ink`, never the bright brand colours. Normal text reaches 4.5:1 on paper and on mist.

## Typography
**Display Font:** Cormorant Garamond (500 and 600, italic for emphasis), fallback Georgia. **Body Font:** DM Sans, fallback system sans. Both are self-hosted; Anta is used for the header tagline only.

### Hierarchy
- **Display** (500, up to 6.25rem, line-height 1.15): homepage headline only.
- **Headline** (600, 1.875-2.75rem): page and section headings. **Title** (600, 1.375-1.75rem): cards, sub-sections, prices.
- **Body** (400, 1.0625rem, line-height 1.65, measure 65-75ch): reading text. **Label** (600, 0.8125rem, 0.08em tracking, uppercase): tabs, buttons, nav. Uppercase tracking is reserved for these.
- Form text is 16px on phones so iPhones do not zoom into fields.
- No text is smaller than 12px (labels, badges, kickers, chips use 12px uppercase), and text under 15px is never weight 300.

## Layout
Content is 1240px wide with a 760px reading column and a fluid gutter (`clamp(1.25rem, 4vw, 2.5rem)`). Spacing follows a 4px scale (4, 8, 12, 16, 24, 32, 48, 64, 96, 128). Breakpoints in use: 720px (tablet), 860px (archive bar), 1024px (gallery and tour layout), 1280px. Filters and tabs stay on one line on tablet; on phones they scroll or shrink rather than wrap.

## Elevation & Depth
Flat with soft lift. Boxed cards carry the card shadow; bands, lists and rows stay flat, using 1px borders and tonal fills.

**Shadow Vocabulary:** `--tp-shadow-card` 0 18px 40px -10px rgb(15 45 52 / 0.34), 0 6px 14px rgb(15 45 52 / 0.14) (every boxed card at rest: tour, review, post, feature, contact, price, route, booking and FAQ cards); `--tp-shadow-card-hover` 0 28px 56px -12px rgb(15 45 52 / 0.42), 0 10px 20px rgb(15 45 52 / 0.16) (tour, post and catalog card hover); `--tp-shadow-sm` 0 2px 12px rgb(15 45 52 / 0.07) (small raised details); `--tp-shadow` 0 8px 32px rgb(15 45 52 / 0.12) (floating); `--tp-shadow-lg` 0 20px 60px rgb(15 45 52 / 0.22) (hero finder). Controls use 0 1px 2px rgb(15 45 52 / 0.05), rising to 0 2px 6px rgb(15 45 52 / 0.07) on hover.

## Shapes
Radius is Customizer-editable (12px default): cards and gallery 12px, small controls and buttons 8px, fields and selects 10px, feature panels 18px, pills (badges, chips) 999px. Decorative borders are 1px silver; form fields use `--tp-field-line` (brown at 52%, 3.2:1) so their edge is always visible; focus uses a 2px teal outline with a 2px offset.

## Components

### Buttons
Confident and plain. 48px tall (44px minimum), DM Sans 600 with 0.08em tracking, 8px radius. Primary is Action Teal with white text, hover darkens to 80% teal; dark is Night Teal; outline fills with Night Teal on hover. Arrow icons slide 3px on hover; press scales to 0.98; disabled is 55% opacity. One primary action per view.

### Selects and the date field
One field family. 40px tall (36px in the archive bar, 48px in the booking form), white fill, 1px line-strong border, 10px radius, Night Teal text at medium weight. A 24px Mist Teal circle at the right holds the chevron or calendar icon; on hover and focus the border turns teal and the circle turns solid teal with a white icon. Where `appearance: base-select` is supported (Chromium 135+) the list opens as a white 12px-radius panel with a soft shadow, a mist highlight on hover and a teal check on the current choice; elsewhere the native list is used. Long values truncate with an ellipsis, which needs `<button type="button"><selectedcontent></selectedcontent></button>` as the first child of every `.tp-select select`. The calendar pop-up stays the browser's own. Disabled fields use a soft mist fill and muted text.

### Tabs
Uppercase, tracked labels with a gold underline on the active tab and teal text. Centred in one row on tablet and wider, scrolling on phones. Hover shows the underline at 35% opacity.

### Archive bar
A slim hairline strip: result count on the left, inline filters on the right. On tablet it stays on one line with inline labels; on phones the labels are visually hidden, the count shrinks and "Clear filters" becomes a small round close button.

### Cards, forms and navigation
Tour cards are white 12px-radius panels with a soft shadow at rest, an image, a serif title, route and duration, and the price per person (only real data; ratings only when reviews exist). Form inputs are 48px with visible labels, never placeholder-only, and a teal focus ring. The sticky header, drawer and footer use Night Teal with ivory text.

## Do's and Don'ts

### Do:
- **Do** use `--tp-*` tokens for every colour, radius, shadow and space; the Customizer feeds them.
- **Do** keep all styling in `assets/src/css`, rebuild `assets/dist` and keep Additional CSS empty.
- **Do** use the 40px select/date field and its chip for every new dropdown or date control.
- **Do** keep text contrast at 4.5:1 (3:1 for large text) using the `-ink` tokens.
- **Do** keep a visible focus ring and respect `prefers-reduced-motion`.

### Don't:
- **Don't** use gold for text or bright WhatsApp green behind white text.
- **Don't** add hard offset shadows, glass blur, gradient text or heavy ornament on content.
- **Don't** use gold (`--tp-gold`) for text on a white or light surface (use `--tp-gold-ink`), or set placeholder or helper text below 4.5:1.
- **Don't** write sample reviews, invented ratings or unverified claims.
- **Don't** re-add the tour price block, "Check availability" links or the Save button (owner decisions).
- **Don't** wrap archive filters onto several lines on tablet or phone.
