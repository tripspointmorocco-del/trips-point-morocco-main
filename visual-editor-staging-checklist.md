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

---

## 8. Added since: convert to blocks, style controls, header, footer, bar, popup

Run after sections 1 to 6 pass. Use a private window for anything a visitor would see.

### 8a. Convert to editable blocks (homepage)
For each of Story, Trust, Hero, Why book direct, Final call to action, Comparison, Gallery, Reviews, FAQ, Tours, Blog:
- [ ] Select the block, press **Convert to editable blocks**. No error message, no "invalid block" warning afterwards.
- [ ] Update. The live section looks the same as before at 1280 / 768 / 393.
- [ ] Edit one heading and one button label in the editor. The live page follows.
- [ ] Tours: the tour tabs still filter. Blog: the latest guides still list.
- [ ] Gallery: images keep their grid and open as before.
- [ ] FAQ: items open and close; only one behaviour change is acceptable (note it).

### 8b. Style controls
- [ ] Select a section block: set a background colour, text colour and padding. The live page matches.
- [ ] Visibility panel: "Hide on phones/tablets" hides it at 393 px and not at 1280; "Hide on desktop" does the reverse.
- [ ] A block hidden in both is still visible, dimmed, in the editor.

### 8c. Header (Visual editing → Header)
- [ ] Before publishing, the live header is unchanged.
- [ ] Publish. Logo, menu and buttons look the same at 1280 and 393.
- [ ] Mobile: the menu button opens the drawer and the drawer links work.
- [ ] Homepage: header is transparent over the hero, solid after scrolling.
- [ ] Delete the buttons block, Update: the menu button still appears.
- [ ] Add a paragraph block between logo and menu: it shows and nothing wraps badly at 393 px.
- [ ] Language switcher still switches EN / FR / ES.

### 8d. Footer (Visual editing → Footer)
- [ ] Open the layout: no "invalid block" warnings.
- [ ] Publish. Compare with the old footer: logo, about text, contact, social icons, link columns, legal line.
- [ ] Every link goes to the right page. The language switcher works.
- [ ] Edit a link label, Update: the live footer follows.
- [ ] Floating WhatsApp button still shows.
- [ ] **Use built-in layout** brings the old footer back.

### 8e. Announcement bar
- [ ] Publish the sample. The bar shows at the top of every page, above the logo row.
- [ ] Homepage: the bar sits on the hero and does not hide the logo.
- [ ] Scroll: the bar disappears and the header keeps its normal height.
- [ ] Press ×: it closes; reload and open another page: still closed.
- [ ] Edit the text, Update: the bar shows again.
- [ ] Set "Hide after" to yesterday: the bar is gone. Set "Homepage only": it shows only on the homepage.
- [ ] 393 px: text wraps cleanly and × is easy to tap.

### 8f. Popup
- [ ] Publish with delay 3: it opens after 3 seconds, page behind is dimmed and does not scroll.
- [ ] × and a click outside both close it. Escape closes it.
- [ ] Reload: it does not open again. Set "Show again after" to 0: it opens on every visit.
- [ ] It does not open while the mobile menu or a tour photo viewer is open.
- [ ] Its button link works. 393 px: it fits and can be scrolled.
- [ ] **Use built-in layout** (back to draft): no popup.

### 8g. Languages and cache
- [ ] Visit /fr/ and /es/: header, footer, bar and popup show (same text in every language, known limit).
- [ ] Clear LiteSpeed cache after publishing and confirm the change appears for a logged-out visitor.
