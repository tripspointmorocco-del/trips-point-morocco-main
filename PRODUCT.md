# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

- **Primary:** international travellers planning a Morocco trip and comparing tours before booking direct. Many browse and enquire on their phones.
- **Secondary:** travel agencies and groups who book or resell tours, sometimes for several travellers at once.

Their job: pick a route they trust (Sahara/Merzouga desert tours, multi-day routes between cities, day trips), understand exactly what is included and what it costs, and reach a real person before committing.

## Product Purpose

Trips Point Morocco is a Morocco-based tour operator's website. It presents the tours, lets visitors filter and compare them, and turns interest into a booking request or a booking. Success means a visitor finds a fitting tour, trusts the operator, and gets in touch or books without needing a third-party platform.

## Positioning

A local team in Morocco that plans its own routes and works with drivers, guides and camp hosts it knows by name. It offers both private and shared tours; neither is pushed over the other. Visitors book direct with the people who run the trip, with honest reviews, clear prices and easy WhatsApp or email contact before they commit.

## Operating Context

- Visitors compare against marketplace listings (Viator, GetYourGuide) and other Marrakech operators, often in several tabs on a phone.
- Booking is a mix: some tours are booked or paid on the site, others are confirmed by the team over WhatsApp or email after a request.
- The owner edits content in wp-admin (Tours, Customizer, Trips Point → Tour Content) and has no SSH; changes to data go through wp-admin tools.
- Pushing `main` auto-deploys to the live site.

## Capabilities and Constraints

- WordPress, custom theme `trips-point-morocco-sahara` plus the `tpm-blocks` plugin. Tours are the `mde_tour` post type with `mde_destination` and `mde_tour_type` taxonomies.
- Features: tours archive with destination filter and sorting, tour pages with itinerary, illustrated route map, facts, gallery and booking form, guest reviews with rating/language filters, travel guide/blog, homepage sections editable in the Customizer.
- Visitor-facing copy is editable in the Customizer (`tpm9_copy_defaults()` / `tpm9_mod()`); keep new copy editable the same way.
- All styling lives in the theme's `assets/src/css` and is built to `assets/dist`. Customizer Additional CSS stays empty.
- Owner decisions: no price in the tour header or booking card, and no `#book` "Check availability" links; no Save/favourite button on tours.
- Languages: English only for now. ES/IT/DE switcher entries are ready but appear only once translated subdomains exist; no machine translation.

## Brand Commitments

- Name: Trips Point Morocco. Logo colours (teal, gold, silver) and the existing editorial direction are kept, not replaced.
- Voice: plain, honest and direct, from a local team ("No middlemen between you and the people who run your trip").

## Evidence on Hand

- Real tours, photography and genuine guest reviews in the WordPress database.
- Never write sample or invented reviews, testimonials, ratings, guarantees or claims. Unconfirmed tour details (inclusions, pickup, vehicles) wait for the owner's confirmation.
- Show ratings and booking guarantees only when they are verified.

## Product Principles

1. Trust is earned with facts: real reviews, clear inclusions and a named local team, never inflated claims.
2. Reaching a person is always one step away (WhatsApp or email), for both travellers and agencies.
3. The owner must be able to edit what visitors read without touching code.
4. Comparing tours should be quick on a phone: the important facts are visible without digging.

## Accessibility & Inclusion

- Text contrast at least 4.5:1 (3:1 for large text); gold and WhatsApp green are decorative only, with `--tp-gold-ink`, `--tp-accent-ink` and `--tp-wa-ink` used for text.
- Visible keyboard focus on every control; reduced-motion respected.
