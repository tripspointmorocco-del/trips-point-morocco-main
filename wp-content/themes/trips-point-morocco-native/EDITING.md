# Trips Point Morocco | Visual editing guide

## Set up on staging

1. Back up the database, uploads, theme and plugins. Use a staging copy with WordPress 6.6+ and PHP 8+. This ZIP uses the existing trips-point-morocco-native folder. Compare any custom edits before replacing that theme.
2. Upload the ZIP under **Appearance → Themes → Add New → Upload Theme**. Activate it and visit the dashboard as an administrator. Skip the demo import on an existing site.
3. Check **Tours**. If your tours use the older Sahara content type, read the staging migration section in README.md before proceeding. Migration changes database records. Verify existing booking plugins and their records independently. The built-in form collects inquiries and does not process payments or confirm inventory.
4. Create a draft page under **Pages → Add New**. In the page sidebar choose **Template → Visual Canvas with site header and footer**. Open **+ → Patterns → Trips Point Morocco → Trips Point homepage**. Fill in the empty fields and choose real photos and links. Preview before publishing. To make it the homepage, publish on staging and select it under **Settings → Reading → A static page**. Leaving the original page on its default template keeps the original homepage layout.

## Edit pages in Gutenberg

- **Reorder sections** — Open List View. Drag a named Group, or use its three-dot menu to duplicate or delete it. To reuse a Group across pages, choose Create pattern and enable syncing if all copies should change together.
- **Add a service** — Expand Services → Service cards. Duplicate a Service card, edit the name and description, select its image and choose Replace. Set alternative text, then select the button and use the link icon to choose the destination. For a bookable tour, use Tours instead.
- **Change the hero** — Select Page hero → Hero text and type the headline and introduction. Select the image to upload or replace it. Set the CTA button text and link. Use one H1 per page.
- **Update a tour** — Open Tours → Add New or edit an existing tour. Enter the overview, excerpt and featured image. In Tour details set the price, duration, gallery, itinerary, pickup, inclusions and featured status. Assign destinations and tour types. Check that each itinerary matches its duration.
- **Reviews and FAQs** — Moderate genuine tour reviews in Comments. Use FAQs for question and answer entries. For a quotation with permission, insert Editable testimonial and fill in the quote and citation.
- **Shared sections** — Groups containing Shortcode blocks show their output in Preview. Change their shared content under Trips Point → Website or Appearance → Customize. Duplicating these groups shares the original data. Use ordinary Groups for independent copy. Empty collections can be hidden.
- **Contact** — Replace setup instructions on the Contact page with the Contact inquiry form pattern and real business details. Configure Inquiry Forms and Contact & Booking in Customize. Verify the WhatsApp number and test delivery to a staging inbox.

## Administrator controls

- **Menus** — Appearance → Menus → choose a menu, add pages or tour category links, drag to reorder, assign its location and save. Verify each destination. For a block-based replacement use Appearance → Widgets → Visual header or Visual footer. Adding the first widget replaces the entire default area. Include navigation and branding. Remove all widgets to restore it.
- **Global design** — Appearance → Customize → Trips Point design controls. Adjust brand colors, fonts, corner radius and section spacing. Individual builder overrides can take precedence. Check phone, tablet and desktop previews.
- **Access** — Under Users assign Trips Content Editor to trusted staff. This role can upload media and edit other users’ published pages, posts and tours, including prices. Changes to published content can go live immediately. It cannot publish new posts, delete posts, manage plugins or change theme settings by default. Administrators publish new drafts. Existing accounts are unchanged. Check plugin permissions with a test account. The role persists after switching themes.
- **Other builders** — Use Visual Canvas or Blank with Elementor, Divi Builder or Beaver Builder. Use one builder per page. Insert [mde_tours], [tpm_contact_form] or [trip_section name="reviews"] in a shortcode-capable widget. Other section names are hero, trust, tours, destinations, comparison, story, gallery, faq, blog, why and final. Gutenberg patterns do not convert automatically into third-party widgets.

## Before launch

Check all languages, mobile navigation, tour prices, booking totals, contact delivery, inquiry storage and access with a non-admin account. Remove demo content and verify policies before accepting requests. Restore the backup if migration must be reversed.

Core page blocks remain editable after a theme change. Custom sections, tour registration and inquiry handling depend on this theme. Visual additions live in inc/visual.php, assets/visual.css and page-templates/visual.php. Header and footer templates provide widget fallbacks. See README.md for the underlying content model and migration.
