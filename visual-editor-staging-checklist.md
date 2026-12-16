# Staging checklist: visual editing

Run on the staging copy (branch `staging-editor`, with a copy of the live database).
Tick each line. Anything that fails: note the page and what you saw, and send it back.

## 0. Before you start
- [ ] Staging runs `staging-editor`, not `main`.
- [ ] Settings → Reading: "A static page" is the homepage.
- [ ] Take screenshots of Homepage, one tour, the Travel Guide, one blog post, one page at 1280, 768 and 393 px (these are your "before").

## 1. Nothing changed yet (most important)
With no layout published and the homepage still classic, every page must look exactly like your "before" shots.
- [ ] Homepage   - [ ] Tours archive   - [ ] A tour   - [ ] Travel Guide   - [ ] A blog post   - [ ] A page
- [ ] No PHP warnings on screen; browser console has no new errors.

## 2. Homepage
- [ ] Pages → Home opens; the Homepage panel is in the toolbar.
- [ ] Page layout → **Build from current homepage** → Confirm. The page reloads with blocks.
- [ ] Preview and the live page look the same as "before" (1280 / 768 / 393).
- [ ] Hero image still loads first (no blank hero flash).
- [ ] Add a section with **+**, drag one up/down, delete one. Update. The live page follows.
- [ ] A block's sidebar button opens the Homepage panel; change a title, save, the page updates.
- [ ] **Return to classic layout** restores the old homepage.

## 3. Single pages
- [ ] Open any page, press **+** → Patterns → Trips Point sections: all 7 insert and look right, also on a phone.
- [ ] A "Final call to action" block inserted in a page spans the full width, no sideways scroll.

## 4. Blog listing, blog posts, single tour
For each of *Blog listing*, *Blog post*, *Single tour* (Trips Point → Visual editing):
- [ ] **Edit the layout** opens the editor with the blocks; the note about publishing is shown.
- [ ] Before publishing, the live page is unchanged.
- [ ] Publish: the live page looks the same as "before".
- [ ] Reorder, remove one block, Update: the live page follows.
- [ ] **Use built-in layout** returns to the original; reopening the layout keeps your work.

Tour extras:
- [ ] Remove "Included and excluded": its tab disappears from the tab bar, no dead link.
- [ ] Booking: pick a date, change travellers, submit a test booking. It arrives as before.
- [ ] Tab scroll highlights the right tab; the route map and day-by-day plan open and close.
- [ ] Reviews load and the review form works.
- [ ] Sticky booking card and the mobile "book" bar still appear.

## 5. Dashboard and Customizer
- [ ] Trips Point dashboard: Overview, Website, Content, Bookings, Settings all open as before.
- [ ] Trips Point → Visual editing lists the five page types with correct status.
- [ ] Appearance → Customize still opens and saves; Homepage Layout note about blocks is shown.
- [ ] Log in as an Editor: can edit an existing layout's blocks; cannot see the Visual editing tab.

## 6. Speed and safety
- [ ] Homepage score is no worse than before (PageSpeed or Lighthouse, mobile).
- [ ] Logged out, the REST address `/wp-json/tpm9/v1/home` answers "forbidden", not data.

## 7. Go-live
Only when everything above passes: ask for the merge of `staging-editor` into `main`, then repeat
sections 1 and 2 on the live site. Rollback: Visual editing → Use built-in layout (each page type)
and Homepage panel → Return to classic layout; or revert the merge.
