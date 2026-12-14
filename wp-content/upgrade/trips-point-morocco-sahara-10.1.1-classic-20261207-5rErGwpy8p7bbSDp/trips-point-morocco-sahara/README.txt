=== Trips Point Morocco — Sahara ===
Contributors: tripspointmorocco
Requires at least: 6.4
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 9.5.15
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Tags: custom-menu, custom-logo, featured-images, translation-ready, right-sidebar

A conversion-focused Morocco tour theme: photo hero slider, tour archive with
filters, a detailed tour page with a booking funnel, and an editorial blog.

== Description ==

Trips Point Morocco — Sahara is a classic WordPress theme built for small tour
operators. It ships a custom homepage, a tour archive with destination/type/
price filters, a tour detail page with gallery, itinerary, reviews and a
booking panel, plus a blog landing and single-post layout.

The theme is intentionally **not self-contained**. Tour post types, taxonomies,
tour meta and the booking AJAX endpoints are provided by companion plugins:

* MDE Tour Manager — `mde_tour`, `mde_faq`, `mde_tour_type`, `mde_destination`
* TPM Tours & Booking V3 — booking endpoints and demo content

Without those plugins the theme still loads: tour sections show empty states
and the booking panel falls back to WhatsApp.

== Installation ==

1. Copy this folder to `wp-content/themes/trips-point-morocco-sahara`.
2. Activate **Appearance → Themes → Trips Point Morocco — Sahara**.
3. Install and activate the companion plugins listed above.
4. Visit **Settings → Permalinks** and save once.
5. Configure **Appearance → Customize** (colors, contact details, WhatsApp
   number, homepage copy, CTA URLs) and **Appearance → Menus**.

== Frequently Asked Questions ==

= Why is the language switcher missing? =
It only renders when a multilingual plugin (Polylang, TranslatePress or WPML)
provides at least two distinct language URLs.

= Why does the booking form fall back to WhatsApp? =
The booking post type or plugin is not active. Activate TPM Tours & Booking V3
to use the AJAX booking flow.

== Copyright ==

Trips Point Morocco — Sahara, Copyright 2026 Trips Point Morocco.
Released under the GNU General Public License v2 or later.

Bundled resources:
* Tailwind CSS utilities, MIT License, https://tailwindcss.com
* The theme bundles a homepage hero placeholder. Slider photos are supplied by
  the site owner.

== Changelog ==

See `CHANGELOG.md` in the theme folder. The current version is 9.5.15.
