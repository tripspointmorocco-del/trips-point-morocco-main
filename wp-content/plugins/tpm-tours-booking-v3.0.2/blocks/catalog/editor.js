/* global wp */
(function () {
    'use strict';

    const { registerBlockType } = wp.blocks;
    const { InspectorControls, useBlockProps } = wp.blockEditor;
    const { PanelBody, RangeControl, SelectControl, ToggleControl } = wp.components;
    const { useSelect } = wp.data;
    const { createElement: el, Fragment } = wp.element;
    const { __ } = wp.i18n;
    const ServerSideRender = wp.serverSideRender.default || wp.serverSideRender;
    const name = 'tpm-tours/catalog';

    function options(records) {
        return [{ label: __('All', 'tpm-tours'), value: 0 }].concat(
            (records || []).map((term) => ({ label: term.name, value: term.id }))
        );
    }

    registerBlockType(name, {
        edit({ attributes, setAttributes, context }) {
            const terms = useSelect((select) => {
                const store = select('core');
                const query = { per_page: 100, orderby: 'name', hide_empty: false };
                return {
                    types: store.getEntityRecords('taxonomy', 'mde_tour_type', query),
                    destinations: store.getEntityRecords('taxonomy', 'mde_destination', query)
                };
            }, []);

            return el(Fragment, null,
                el(InspectorControls, null,
                    el(PanelBody, { title: __('Tour selection', 'tpm-tours') },
                        el(SelectControl, {
                            label: __('Tour type', 'tpm-tours'), value: attributes.tourType,
                            options: options(terms.types), disabled: !terms.types,
                            onChange: (tourType) => setAttributes({ tourType: Number(tourType) })
                        }),
                        el(SelectControl, {
                            label: __('Destination', 'tpm-tours'), value: attributes.destination,
                            options: options(terms.destinations), disabled: !terms.destinations,
                            onChange: (destination) => setAttributes({ destination: Number(destination) })
                        }),
                        el(ToggleControl, {
                            label: __('Featured tours only', 'tpm-tours'), checked: attributes.featuredOnly,
                            onChange: (featuredOnly) => setAttributes({ featuredOnly })
                        }),
                        el(RangeControl, {
                            label: __('Maximum tours', 'tpm-tours'), value: attributes.limit, min: 1, max: 24,
                            onChange: (limit) => setAttributes({ limit })
                        })
                    ),
                    el(PanelBody, { title: __('Card layout', 'tpm-tours') },
                        el(RangeControl, {
                            label: __('Columns', 'tpm-tours'), value: attributes.columns, min: 1, max: 4,
                            onChange: (columns) => setAttributes({ columns })
                        }),
                        el(ToggleControl, {
                            label: __('Show tour excerpts', 'tpm-tours'), checked: attributes.showExcerpt,
                            onChange: (showExcerpt) => setAttributes({ showExcerpt })
                        })
                    )
                ),
                el('div', useBlockProps(), el(ServerSideRender, {
                    block: name, attributes, urlQueryArgs: context.postId ? { post_id: context.postId } : {},
                    skipBlockSupportAttributes: true
                }))
            );
        },
        save() { return null; }
    });
}());
