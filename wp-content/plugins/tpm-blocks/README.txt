Version 1.2.1 supports both head and header with the same Sahara tour heading. No stored content changes.
Version 1.2.0 adds six Sahara compatibility blocks and a tour-part layout report. Test on staging. Check Tools > TPM Blocks for unknown layouts. Do not resave legacy templates until attributes and rendered output are checked. Based on Sahara 10.2.0 template markup. Original block schemas were unavailable. Tour parts render on single-tour templates outside the post body.
Version 1.1.0 includes Sahara support for tour-planning, tour-title and page-header. Sahara renders the route and titles. The other dynamic widgets remain Native-only.
Trips Point Morocco Block Pack
Use on a staging backup with Trips Point Morocco Native (including Visual 1.1).
Deactivate TPM Tour Title first. Upload this ZIP as a plugin and activate.
Check Tools > TPM Blocks. It scans saved database content only, not filesystem templates.
The manifest blocks.json includes compatibility aliases. Only the first name per renderer is offered for insertion.
This is a replacement for dynamic self-closing blocks. The original child theme schema was unavailable.
Back up the raw template before saving. Do not resave legacy blocks with nested content, static HTML
or custom attributes until you have compared their serialized markup on staging. Unrecognized settings
may be lost. Restore the original provider for any incompatible block.
The title previews in the editor. Other dynamic sections have labeled placeholders. Preview on a real tour.
Most sections depend on Native PHP helpers and frontend scripts. No new booking or payment engine is installed.
Use tour sections once in a single-tour template, not inside its overview. Native already displays those
sections around the overview and the plugin suppresses duplicate major sections there. Avoid inserting
header/footer when already provided by a theme. No database migrations or automatic post edits.
To roll back, deactivate the pack and restore the original provider and any edited templates from backup.
Tour markup adapted from Trips Point Morocco Native, GPL-2.0-or-later.
