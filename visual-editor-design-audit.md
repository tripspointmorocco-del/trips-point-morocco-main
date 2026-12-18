# Design audit: hard-coded values (phase 2)

Scope: the theme's source CSS (`assets/src/css/*.css`, admin.css excluded unless stated) and PHP templates. Not covered: the `tpm-blocks` and booking plugin CSS, JavaScript-set styles, and SVG files in uploads. Counts come from a script run on branch `visual-editing-phase-2-audit`.

## Summary

| Area | Finding | Action |
|---|---|---|
| Brand colors as `rgb()` | 16 lines copied the sand, gold, night, accent and heading colors, so a palette change left them behind. | **Fixed** in this branch: now `color-mix()` of the palette tokens (10-skin.css, 09-motion.css, tour.css). |
| Hex colors | 96 hex values, 61 of them `#fff`. The rest are the footer defaults (now variables), the WhatsApp gradient `#0d7a6c`, and two borders and a panel in tour.css and 12-travel-guide.css. | Left. Not palette colors. See below. |
| Border radius | 96 literals bypass `--tp-radius`: `999px` ×29 (pills), `0` ×16, `8px` ×12, `50%` ×9, `16px` ×7, `10px` ×5, `12px` ×3. 55 declarations use the token. | Left. Changing them alters the default look. Candidates to bind to the radius control: the `8px`, `10px`, `12px` and `16px` ones. |
| Shadows | 33 literal shadows, 14 use `--tp-shadow*`. The shadow control cannot reach the literals. | Left. Needs a decision on which literals become tokens. |
| Font weights | 7 declarations ask for more than 700: 760, 820, 820, 800, 720, 760, 750. The DM Sans and Cormorant files only go to 700, so they render at 700. | Left. Warn editors; set them to 700 when convenient (02-base.css:56, 07-home.css:421, 08-content.css:371, tour.css:34, 1334, 1491, 1844). |
| Font families | No literal `font-family` outside the tokens. | None. |
| Page width | One fixed width: 1100px on single post article images (08-content.css:687). | Left. It ignores the new page-width control. |
| Inline SVG | 9 data-URI SVGs in CSS. One has the accent hard-coded (`#0a717d`, the date-chip icon, 04-components.css:765). Others use white or black, or the footer pattern (now variable). PHP icons use `currentColor`. | Date chip left: a data URI cannot read a CSS variable. Convert to a mask image to make it follow the accent. |
| Inline colors in PHP | Only admin screens (`tour-group-prices.php:196`, `migrations.php:174`). | None for the public site. |

## What changed in this branch

Sixteen declarations now derive from palette tokens, with the same values at the default palette:

- Sand `rgb(234 242 243 / x)` → `color-mix(in srgb, var(--tp-sand) x%, transparent)` (9 places in the dark sections and dotted background).
- Gold `rgb(201 154 46 / x)` → `--tp-gold` (3 places).
- Night, accent and heading in the hero overlay, the WhatsApp-adjacent shadow and the tour facts shadow.

One value is not identical at the default: tour.css:1471, the sticky mobile booking bar's shadow, used the old navy `rgb(23 35 64)` from an earlier palette. It now uses the current night color, so the shadow is slightly more teal. Check it on staging.

## Still hard-coded, by risk

1. **Shadows (33)**: the shadow control only moves 14.
2. **Radius literals (27 at 8–16px)**: the radius control only moves 55 declarations.
3. **Weights over 700 (7)**: they look the same as 700 today, so a bolder look cannot be reached by editing them.
4. **Date-chip icon**: the accent color is baked in.
5. **Post article images**: fixed 1100px width.

## Check on staging

- The homepage hero overlay, the dark sections ("why us", trust bar) and the tour facts panel look the same as before at the default palette.
- Change the sand and gold colors in the Customizer: the dark-section borders, text and gold panels should follow.
