# Phase 3 staging test: links and hero photos (first slice)

Deploy branch `visual-editing-phase-3-hero-image` (commit 17674610) to staging. It contains phase 3 so far, on top of phases 1 and 2:
- link destinations saved by reference, with a picker for the two hero buttons;
- hero photo focal point, phone focal point, phone photo, alt text and decorative switch.

Staging only. Do not merge or push to `main` until every step passes.

Not in this slice, so do not test it yet: story photos, tour gallery roles and reorder handles, the lightbox preview, the warning before replacing shared media, link pickers on other buttons, and native in-page text editing.

If phase 1 and 2 staging tests are not finished, run those first. This branch includes their changes.

## 0. Before you start

1. Back up the staging database. Both features save theme settings.
2. Deploy the branch. Purge LiteSpeed and the browser cache, because CSS and JS changed.
3. Sign in as an administrator. Some steps use an editor account.
4. Open the homepage at 390 px and 1366 px and take screenshots. This is your baseline.
5. In the Customizer, note the current hero button labels and any addresses in the older "button link" settings.
6. Have ready: two pages (one you can unpublish), one tour, one tour category, and two photos with an obvious subject off-centre (for example a person at the far left).

## 1. Nothing changes until you change something

| # | Do | Expected |
|---|---|---|
| 1.1 | Compare the homepage with the baseline, with no settings changed. | Identical: hero photo position, both buttons and their destinations. |
| 1.2 | View source and look at the hero photo `<img>`. | Has class `tp-hero__img` and no `style` attribute. No `<picture>` around it. |
| 1.3 | Click both hero buttons. | They go where they went before. |
| 1.4 | Check the PHP error log. | No new notices. |

## 2. Hero button links

Open Pages → Home, open the Homepage panel, then the Hero group.

| # | Do | Expected |
|---|---|---|
| 2.1 | Look at "Main button link" and "Second button link". | Each says "Default: …" (the old address, or the built-in destination) and has a "Send visitors to" menu set to Default destination. |
| 2.2 | Main button: choose **Category**, then search for and pick your tour category. | The panel shows "Goes to: <category name>" and its address. The text says "Override". |
| 2.3 | Click Save homepage, then View homepage. | The main button opens the category page. |
| 2.4 | Reload the panel. | The choice is still there. |
| 2.5 | Change the category's slug in its settings, then click the button again. | It still goes to the category. No address was copied. |
| 2.6 | Second button: choose **Page**, pick a page, save. | Button opens that page. |
| 2.7 | Unpublish that page. Reload the panel. | A yellow warning says it is not published or no longer exists, and that the button uses its default. |
| 2.8 | Click the button on the homepage. | It goes to its default destination, not a 404. |
| 2.9 | Republish the page. | Warning disappears. Button goes to the page again. |
| 2.10 | Choose **Tour**, pick a tour, save. | Button opens the tour. |
| 2.11 | Choose **Section of this page → Tours**, save. | Button scrolls to the tours section. |
| 2.12 | Choose **WhatsApp**. | Preview shows the wa.me address. If no number is set in the Customizer, a warning says so and the button keeps its default. |
| 2.13 | Choose **Email** and enter `a@example.com`; then **Phone** and enter `+212 600 123 456`. | Preview shows `mailto:` and `tel:` addresses without spaces in the number. |
| 2.14 | Choose **Web address** and enter `javascript:alert(1)`; save. | Nothing is saved as a link (field is empty after reload). Button keeps its default. |
| 2.15 | Choose **Web address** and enter `https://example.com`. | Button opens it. |
| 2.16 | Click **Reset to default** on each, save. | Both return to their old destinations. Hero matches the baseline. |
| 2.17 | Confirm the menu does **not** offer "Booking form". | Not offered (no booking form on the homepage). |
| 2.18 | Category search: type part of a name. | Results include tour types, destinations and blog categories. Results appear within a second. |

## 3. Hero photo details

In the Homepage panel → Hero, open "Photo details" under Slider photo 1.

| # | Do | Expected |
|---|---|---|
| 3.1 | Open the box without a photo chosen. | The focal point says "Choose the photo first." |
| 3.2 | Choose a photo with an off-centre subject. | The focal point picker shows it. |
| 3.3 | Click the subject. Save. View the homepage at 1366 px. | The subject stays in view. View source: the `<img>` has `style="--tp-fx:…%;--tp-fy:…%"`. |
| 3.4 | Reload the panel. | The focal point is still marked. |
| 3.5 | Set a different **Phone focal point**. Save. View at 390 px. | On a phone width the other point is in view. At 1366 px the first point is used. |
| 3.6 | Click Reset on the phone focal point. | Phones follow the desktop point again. |
| 3.7 | Reset both. | The photo is centred as in the baseline and the `style` attribute is gone. |
| 3.8 | Choose a **Different photo on phones**. Save. | At 719 px and below the other photo shows; above it, the original. View source: `<picture>` with a `<source media="(max-width: 719px)">`. |
| 3.9 | Remove the phone photo. | `<picture>` disappears. |
| 3.10 | Enter a description and save. | The `<img>` has that `alt`. Clearing it returns the Media Library alt. |
| 3.11 | Switch on **Decorative**. | The `<img>` has `alt=""`. |
| 3.12 | Slider photos 2, 3 and 4: repeat 3.3 on one of them. | Each photo keeps its own settings. Photo 1 is unaffected. |
| 3.13 | Check the slider rotation, pause and next buttons. | Work as before. The first image loads eagerly, others lazily. |
| 3.14 | Check the original files in the Media Library. | Not changed or resized. Same attachment IDs and sizes. |

## 4. The roadmap pass test

As a nontechnical tester with no guidance, in 10 minutes:
1. Replace the hero image.
2. Adjust how it looks on a phone.
3. Link the main hero button to a category.

Note where they hesitate or ask what something means. Record exact wording they read out loud. Fix the wording before building more.

## 5. Permissions

| # | Do | Expected |
|---|---|---|
| 5.1 | As an editor without theme options access, open the Homepage panel. | It does not appear (unchanged). |
| 5.2 | As that editor, request `/wp-json/tpm9/v1/link-search?type=page&q=a`. | 403. |
| 5.3 | As that editor, POST to `/wp-json/tpm9/v1/link-resolve`. | 403. |
| 5.4 | Signed out, request the same URLs. | 401 or 403. |
| 5.5 | As an administrator, search type `tour` and `category`. | Only published pages and tours, never drafts. Categories by name. |

## 6. Languages

If Polylang is active on staging:

| # | Do | Expected |
|---|---|---|
| 6.1 | Link a button to a page that has a translation, then view the homepage in the other language. | The button opens the translated page. |
| 6.2 | Link to a page with no translation. | Opens the original page, no error. |

Record what happens with categories in each language.

## 7. Widths and states

Check the homepage hero at 320, 390, 768, 1024, 1366 and 1920 px, and at 200% zoom:
- Default settings.
- Focal point and phone focal point set.
- A phone photo set.
- A hero with a single photo, and one with four.
- Hero with the finder switched on (the second button shows as a text link under the form).

Look for the subject being cut off, text over the photo losing contrast, or a gap beside the photo (the `<picture>` wrapper).

## 8. Record results

For each step note Pass, Fail or Not run, with page, width and browser. Send back:
- Every Fail with a screenshot.
- Step 2.5, 2.8 and 6.1 results in particular (links survive changes, broken targets fall back, translations).
- Where the nontechnical tester got stuck (section 4).
- The PHP error log for the whole run.

## Known gaps, not failures

- Only slider photos 1 to 4 have photo details. The older single hero image and images set inside the hero block use the default crop.
- The focal point is not a crop box. The photo is cropped by the browser to keep that point in view.
- The focal point picker shows the whole photo, not a phone-shaped frame. Judge the phone result in the Mobile preview or on a phone.
- Only the two hero buttons use the link picker. Other buttons and menus still use plain addresses.
- "Booking form" links work in the system but are not offered on the homepage.
- Only the Tours and Photo gallery sections can be linked as sections, because other homepage sections have no anchor yet.
