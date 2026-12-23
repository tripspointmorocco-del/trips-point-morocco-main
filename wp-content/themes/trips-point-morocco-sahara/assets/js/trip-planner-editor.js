/**
 * Editor for tpm/trip-planner: the form as visitors see it. Click a label, the
 * heading or the button to retype it; type in a box to change its example text.
 */
(function (wp, data) {
    const el = wp.element.createElement;
    const __ = wp.i18n.__;
    const { RichText, InspectorControls, useBlockProps } = wp.blockEditor;
    const { PanelBody, ToggleControl, Button } = wp.components;

    function Edit({ attributes, setAttributes }) {
        const value = key => (attributes[key] === undefined ? data.defaults[key] : attributes[key]);
        const set = key => text => setAttributes({ [key]: text });
        const text = (tagName, key, props) => el(RichText, Object.assign({
            tagName, value: value(key), onChange: set(key), allowedFormats: [], disableLineBreaks: true,
        }, props));
        const field = (name, textarea) => el("div", { className: "tpm-field" },
            text("span", name + "_label"),
            name === "date"
                ? el("input", { type: "date", disabled: true, "aria-label": value("date_label") })
                : el(textarea ? "textarea" : "input", {
                    className: "tpm-field__example",
                    rows: textarea ? 2 : undefined,
                    value: value(name + "_placeholder"),
                    "aria-label": __("Example text shown in this box", "mde"),
                    onChange: event => set(name + "_placeholder")(event.target.value),
                })
        );
        const row = (a, b) => el("div", { className: "tpm-enquiry__row" }, field(a), field(b));
        const reset = () => {
            const cleared = {};
            Object.keys(data.defaults).forEach(key => { cleared[key] = undefined; });
            setAttributes(cleared);
        };
        return el("div", useBlockProps(),
            el(InspectorControls, null, el(PanelBody, { title: __("Trip planner form", "mde") },
                el(ToggleControl, {
                    label: __("Show the heading", "mde"),
                    checked: attributes.showHeading,
                    onChange: showHeading => setAttributes({ showHeading }),
                }),
                el("p", null, __("Click any text to change it. Type in a box to change its example. Colours, fonts and corners follow your site design.", "mde")),
                el(Button, { variant: "secondary", onClick: reset }, __("Restore the default texts", "mde"))
            )),
            el("div", { className: "tpm-enquiry tpm-enquiry--plan" },
                attributes.showHeading && text("h2", "title"),
                text("p", "intro"),
                el("form", { onSubmit: event => event.preventDefault() },
                    field("destinations"),
                    row("duration", "budget"),
                    row("date", "guests"),
                    field("info", true),
                    row("name", "email"),
                    text("p", "whatsapp_note"),
                    el("div", { className: "tp-btn tp-btn--primary" }, text("span", "submit"))
                )
            )
        );
    }

    wp.blocks.registerBlockType("tpm/trip-planner", {
        apiVersion: 3,
        title: __("Trip planner form", "mde"),
        category: "tpm-sections",
        icon: "location-alt",
        attributes: data.attributes,
        edit: Edit,
        save: () => null,
        // Swap the old shortcode for the editable form in one click.
        transforms: {
            from: [{
                type: "block",
                blocks: ["core/shortcode"],
                isMatch: ({ text }) => /\[tpm_enquiry[^\]]*type=["']?plan/.test(text || ""),
                transform: ({ text }) => wp.blocks.createBlock("tpm/trip-planner", { showHeading: !/heading=["']?0/.test(text) }),
            }],
        },
    });
})(window.wp, window.TPM9Planner);
