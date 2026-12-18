# Phase 1 staging test: Marrakech–Merzouga tour

Branch: `visual-editing-phase-1` (commit 2b162bc6). Run this on a staging copy only, never on production. Nothing in it should be pushed to `main` until every step passes.

## 0. Before you start

1. Back up the staging database and `wp-content/uploads`.
2. Deploy the branch to staging. If the theme CSS is served from a cache, purge it (LiteSpeed).
3. Sign in as an **administrator**. Later steps also use an **editor** account (no theme options access) and a second tour, "Tour B": any other published tour with a gallery and an FAQ.
4. Write down tour A's current overview text, gallery order, price and FAQ. You will compare against these.
5. Open tour A's public page at 390 px and 1366 px wide and take a screenshot of each. This is your baseline.

## 1. The public tour page did not change

The tour data preparation moved into a new function, so check the page still renders the same.

| # | Do | Expected |
|---|---|---|
| 1.1 | Open tour A and tour B on the public site. | Same as baseline: gallery, facts, booking strip, tabs, all six sections, booking card. |
| 1.2 | Click each tab. | Each jumps to its section. |
| 1.3 | Check the PHP error log. | No new notices or fatals. |
| 1.4 | Run a test booking quote only (no payment): change guests and date. | The price updates as before. |

If this fails, stop and report. It is the highest-risk change.

## 2. Open the Single tour layout

1. Go to Trips Point dashboard → Visual editing → Single tour → **Edit the layout**.
2. Expected: the layout opens as a draft with six tour section blocks. A notice reads "Editing: all tours. This layout is shared by every page of this type…".
3. Open the document settings sidebar → **Preview with a tour**.

| # | Do | Expected |
|---|---|---|
| 2.1 | Look at the default sample. | Merzouga tour is chosen if its title contains "Merzouga". |
| 2.2 | Look at the six blocks. | Each shows the real section for tour A, styled like the site. No grey placeholders. |
| 2.3 | Try to click a button, link or FAQ item inside a preview. | Nothing happens. The preview is inert. |
| 2.4 | Pick tour B in the sample list. | All sections reload with tour B's content. Reload the page: tour B is still chosen. |
| 2.5 | Pick a tour that has no FAQ (or a draft tour). | The FAQ block says it has nothing to show for the chosen tour. No error. |
| 2.6 | Open the browser network tab. | Requests go to `/tpm9/v1/tour-preview`. No booking, payment or email requests. |

## 3. Selection actions and return path

| # | Do | Expected |
|---|---|---|
| 3.1 | Select the **Tour overview** block. | The sidebar lists Edit content (this tour only), Edit layout (all tours), Edit global style (entire site). |
| 3.2 | Click **Edit content of …** for tour A. | Tour A's editor opens with a notice "You are editing this tour only…" and a **Back to the tour layout** button. |
| 3.3 | Change one sentence in the overview. Click Update. | Saved. |
| 3.4 | Click **Back to the tour layout**. | The layout reopens with the Tour overview block already selected, and the preview shows the new sentence. |
| 3.5 | Open **Open site style**. | The Customizer opens. |

## 4. The journey from the roadmap

Use tour A.

| # | Do | Expected |
|---|---|---|
| 4.1 | Change the overview text (done in 3.3). | Public tour A shows it. Tour B is unchanged. |
| 4.2 | Replace the cover photo in the tour editor. | Public tour A shows the new photo. Tour B keeps its own. |
| 4.3 | Reorder the gallery. | Public order matches. Reload the editor: order survives. |
| 4.4 | In the layout editor, switch to preview mode **Mobile** (Preview menu in the top bar). | Sections reflow to phone width. Tables scroll, nothing overflows. Note any difference from the public page at 390 px. |
| 4.5 | Restore: in tour A, open the Revisions panel and restore the previous revision. | The overview text returns. |
| 4.6 | Check the gallery and price after the restore. | **Known gap:** revisions cover the page body only. Gallery order and price may stay as they are now. Record exactly what did and did not come back. |
| 4.7 | Compare tour B with its baseline. | Unchanged. |

## 5. Administrator FAQ layout change on both tours

1. In the layout editor, drag **Tour questions (FAQ)** above **Tour overview**.
2. Switch the sample between tour A and tour B. Expected: the order is the same in both previews, and each shows its own questions.
3. Open the publish panel. Expected: a "Who this changes" section says **All tours**.
4. Do **not** publish yet. Open the public tour pages. Expected: both still use the built-in order, because the layout is a draft.
5. Publish. Expected: both tours show FAQ first, and the tab bar follows.
6. Undo: Visual editing → **Use built-in layout**. Expected: both tours return to the original order, and the layout stays as a draft.

## 6. Permissions

| # | Do | Expected |
|---|---|---|
| 6.1 | As an **editor**, open Visual editing in the dashboard. | Access denied (needs theme options). Expected and unchanged. |
| 6.2 | As an editor, open the layout directly from its edit URL. | You can edit blocks. The sample list shows only tours you can edit. Record what you see. |
| 6.3 | As an editor, request `/wp-json/tpm9/v1/tour-preview?tour=<draft tour you cannot edit>&section=tour-faq`. | 403. |
| 6.4 | Signed out, request the same URL for a published tour. | 401 or 403. |
| 6.5 | As an editor without theme access, select a tour block. | Edit content and layout actions show. Site style says it is managed by an administrator. |

## 7. Widths and states

Check the layout editor and the public tour page at 320, 390, 768, 1024, 1366 and 1920 px, plus 200% zoom. Use keyboard only once: Tab through the sample picker, the sidebar buttons and the back link.

Also check these states: a short day trip, a long desert tour, a tour with no photos, a tour with no map.

## 8. Record the results

For each step note Pass, Fail or Not run, plus the page, width and browser. Send back:
- Every Fail with a screenshot and the browser console / PHP log lines.
- The result of 4.6 (what the restore did not bring back).
- The result of 6.2.

## After it passes

Do not merge. Review the diff on the branch first, then decide on the next phase.
