=== TPM Tours & Booking ===
Contributors: tripspointmorocco
Tags: tours, booking, woocommerce, travel, morocco
Requires at least: 6.4
Requires PHP: 7.4
Stable tag: 3.1.1

Tour data, availability, reviews and booking logic for Trips Point Morocco. The active theme supplies individual tour templates. The included catalogue block can be placed on any page.

== Features ==
* Backwards-compatible mde_tour post type and _mde_* tour fields
* Tour destinations and types
* Prices for adult / child / infant and per-tour currency
* Capacity and blocked-date availability checks
* Server-side booking validation and rate limiting
* Booking records with reference numbers and status
* Optional WooCommerce order/payment handoff
* Coupon validation
* Verified-booking review flag when a reviewer email matches a paid/confirmed booking
* Admin booking details and settings
* Block Editor for tours and pages, with repeatable itinerary and FAQ fields and a Media Library gallery
* Dynamic Tour Catalogue block with destination, type, and homepage-featured filters
* Demo tours, FAQs and Morocco travel-guide posts

== Editing the site ==

Open Tours → All Tours to edit a tour. Use the main editor for its overview and Featured image for its cover. The boxes below the editor control the gallery, itinerary, FAQ, price, capacity, and availability.

Open Pages and insert the Tour Catalogue block where you want tours to appear. Its block settings control the selection and card layout. Select the Trips Point – Block layout template to build the main page area entirely with blocks, including on the static homepage. Use the active theme's controls for the header and footer.

With Polylang, publish a linked tour translation and its translated destination and type for each language. The catalogue shows published tours in the page's language. To use a block-built homepage, assign a static homepage under Settings → Reading and link its translated pages in Polylang.

== Important ==
Deactivate older MDE Tour Manager / TPM Tours Data copies before activating this plugin. The plugin uses a unique tpmtours3_* namespace, but keeping legacy managers active can create duplicate admin screens or save hooks.

Demo content must be reviewed and replaced before public launch.
