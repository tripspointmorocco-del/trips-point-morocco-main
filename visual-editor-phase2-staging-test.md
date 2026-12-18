# Phase 2 staging test: shared design controls

Deploy branch `visual-editing-phase-2-colors` (commit 94ad85f7) to staging. It contains all phase 2 work, built up in this order:
design controls and footer, shadows, buttons and focus, design preview page, brand-color audit fixes, card padding, tablet and phone overrides, font weight warnings, price and link colors.

Staging only. Do not merge or push to `main` until every step passes.

The phase 1 branch is included. If its staging test is not finished, run `visual-editor-phase1-staging-test.md` first.

## 0. Before you start

1. Back up the staging database. Customizer values are stored there.
2. Deploy the branch. Purge LiteSpeed and any browser cache, because the CSS files changed.
3. Sign in as an administrator. Later steps use an editor account.
4. Take baseline screenshots **before** changing any setting, at 390 px and 1366 px: homepage, a tour page, the tours archive, the Travel Guide listing, a blog post, and the footer.
5. Note the current Customizer values for Brand & Design and Typography, so you can restore them.

## 1. Nothing changes until you change something

| # | Do | Expected |
|---|---|---|
| 1.1 | Compare the baseline screenshots with the same pages on this branch, with no settings changed. | Identical, with one exception: the mobile booking bar shadow on tour pages may be slightly more teal. Record whether it looks different. |
| 1.2 | View the homepage hero overlay, the dark "why us" section and the tour facts panel. | Same as baseline. |
| 1.3 | View page source and find `<style id="tpm9-tokens">`. | Contains the existing colors and radius only. No `--tp-max`, `--tp-footer-*`, `--tp-card-pad`, `--tp-btn-*` or `@media` blocks. |
| 1.4 | Check the PHP error log. | No new notices. |

## 2. Layout and footer controls

Open Customizer → Trips Point → Layout & Footer Look.

| # | Do | Expected |
|---|---|---|
| 2.1 | Maximum page width: set 1100, then 1440. | Content width follows on desktop. The default is 1240. |
| 2.2 | Space between sections: Compact, then Spacious. | Gaps between page sections shrink or grow. Standard returns to baseline. |
| 2.3 | Footer background: pick a clearly different color. | Only the footer background changes. The booking card on a tour page keeps its colors. |
| 2.4 | Footer bottom bar and accent: change each. | The bar, footer titles, icons, top line and focus ring follow. The social icon hover follows the accent. |
| 2.5 | Footer star pattern: 0, then 10. | Pattern disappears, then becomes clearly visible. 3 matches the baseline. |
| 2.6 | Footer logo: Original colours. | The logo shows its own colors instead of white. |
| 2.7 | Set a footer background close to white. | A red warning appears: white text on it is below 4.5:1. The change is still allowed. |
| 2.8 | Set a footer accent close to the footer background. | A warning appears that the accent is below 4.5:1. |
| 2.9 | Empty each footer color field and set pattern 3, logo White. | The footer matches the baseline again. |

## 3. Shadows, buttons, focus

| # | Do | Expected |
|---|---|---|
| 3.1 | Shadows: None, Soft, Strong, Standard. | Cards and button hover shadows follow. Standard matches baseline. Some literal shadows will not change (known gap, see audit). |
| 3.2 | Button shape: Pill, Square, Standard. | Every `tp-btn` button changes, including those in the booking card. Standard matches baseline. |
| 3.3 | Button text: Normal case, then UPPERCASE. | Labels change case and letter spacing. |
| 3.4 | Focus ring color: a dark red such as #8a1f11. Tab through the homepage. | Ring is dark red. |
| 3.5 | Focus ring color: a pale yellow. | The Customizer note says faint colors are ignored. On the site the ring keeps the default color. |
| 3.6 | Focus thickness: 2, 5, 3. | Ring thickness follows. Form fields keep their own glow style. |

## 4. Card padding

| # | Do | Expected |
|---|---|---|
| 4.1 | Card inner spacing: Compact. Check tour cards, blog post cards, the Travel Guide listing (including the featured post) and a call-to-action card. | Inner spacing shrinks. Text wraps cleanly at 320 px. |
| 4.2 | Roomy. | Spacing grows. Nothing overflows at 320 px. |
| 4.3 | Open a tour page. | The booking card spacing is unchanged in both modes. |
| 4.4 | Standard. | Matches baseline. |

## 5. Tablet and phone overrides

| # | Do | Expected |
|---|---|---|
| 5.1 | Set Space between sections on phone to Compact. View the homepage at 390 px and 1024 px. | Only 390 px tightens. 1024 px is unchanged. |
| 5.2 | Set tablet to Spacious, phone back to "Same as larger screens". | Widths 960 px and below grow, including phones, because phone inherits tablet. 1024 px is unchanged. |
| 5.3 | Set Card inner spacing on phone to Roomy. | Only phone-width cards change. |
| 5.4 | Click "Reset tablet and phone overrides". | All four selects return to "Same as larger screens". A line says to publish to keep it. |
| 5.5 | Publish, reload staging at 390 px. | Matches the desktop-derived design. |
| 5.6 | Open the block editor with a layout and switch to the Mobile preview. | The canvas follows the same tablet and phone values. |

## 6. Design preview page

| # | Do | Expected |
|---|---|---|
| 6.1 | In Layout & Footer Look, click "open the design preview". | The Customizer opens with the sample page in its preview. |
| 6.2 | Change the accent, footer, button shape and shadow. | The page updates: headings, buttons, prices, form fields, tables and the footer all change together. |
| 6.3 | Tab through it. | Focus ring visible on every link, button and field. |
| 6.4 | Click the "Send" button and fill the form. | Nothing is submitted. No request leaves the page. |
| 6.5 | Open `/?tpm9_design_preview=1` signed out. | 403 or a login prompt. The page is not indexed. |
| 6.6 | Open it as an editor without theme access. | 403. |

## 7. Palette agreement: editor, preview, public

| # | Do | Expected |
|---|---|---|
| 7.1 | Change the accent color in Customizer without publishing. | The preview shows it. The public site does not. |
| 7.2 | Publish. Open a page in the block editor and the color palette. | The editor canvas uses the same accent. Palette swatches match. |
| 7.3 | Discard a draft change (close the Customizer without publishing). | The saved design returns everywhere. |
| 7.4 | Change the **sand** and **gold** colors. | Dark-section borders, text tints and gold panels follow them (these were hard-coded before). |
| 7.5 | Change the footer colors again. | The booking widget does not recolor. |

## 8. Fonts

Customizer → Typography.

| # | Do | Expected |
|---|---|---|
| 8.1 | Leave the default fonts. | No warning under either control. |
| 8.2 | Heading font: Arial. | A red warning lists weights that will be drawn as regular or bold. It disappears when you go back to Cormorant. |
| 8.3 | Body font: System Sans. | The same style of warning. |
| 8.4 | Check bold labels and the active tour tab on the homepage and a tour page with the default fonts. | Look the same as baseline. Seven weight declarations above 700 were set to 700. |

## 9. Price and link colors

| # | Do | Expected |
|---|---|---|
| 9.1 | Price color: #8a1f11. | Prices on tour cards, the tour page and the design preview change. |
| 9.2 | Price color: a pale yellow. | The warning shows. The site keeps the accent. |
| 9.3 | Link color in text: #8a1f11. | Links inside page and article text change. Buttons and the menu do not. |
| 9.4 | Change the page background to a dark color, with a price color of #8a1f11. | The warning appears if contrast falls under 4.5:1, and the color is ignored. |
| 9.5 | Check the booking card prices. | Unchanged. |
| 9.6 | Empty both fields. | Baseline colors return. |

## 10. Permissions

| # | Do | Expected |
|---|---|---|
| 10.1 | Sign in as an editor without theme options access. Open `/wp-admin/customize.php`. | Access denied. |
| 10.2 | As that editor, request `/?tpm9_design_preview=1`. | 403. |

## 11. Widths and states

Check the homepage, a tour page and the footer at 320, 390, 768, 1024, 1366 and 1920 px, plus 200% zoom, with these combinations:
- All defaults.
- Pill buttons, Roomy cards, Spacious sections, Strong shadows.
- Compact cards, Compact sections, Square buttons, no shadows.
- A footer with custom background and accent.

Look for overflow at 320 px, text under 4.5:1 contrast, and focus rings that are hidden.

## 12. Record results

For each step note Pass, Fail or Not run, with page, width and browser. Send back:
- Every Fail with a screenshot.
- The result of 1.1, in particular whether the mobile booking bar shadow looks different.
- Which shadows and radii did not follow the controls in 3.1 and 3.2. This helps decide what to bind next.
- The PHP error log for the whole run.

## Known gaps, not failures

- 33 literal shadows and about 27 radius values of 8–16px do not follow the shadow and radius controls (see `visual-editor-design-audit.md`).
- The trust bar, header and card background have no color control.
- Page width does not change post article images, which are fixed at 1100 px.
- The block editor has no design preview of its own. It only picks up the saved design.
