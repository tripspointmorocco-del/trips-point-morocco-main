(function (wp) {
    const { registerBlockType } = wp.blocks;
    const { useBlockProps } = wp.blockEditor;
    const { Button, SelectControl, TextControl, TextareaControl, ToggleControl, Notice } = wp.components;
    const { createElement: el, useState } = wp.element;
    const { __, sprintf } = wp.i18n;
    const Preview = wp.serverSideRender.ServerSideRender || wp.serverSideRender;
    const t = (message) => __(message, 'tpm-blocks');
    const blockName = 'tpm/route-map';

    const terrains = [
        { label: t('Atlas mountains and desert'), value: 'desert' },
        { label: t('Mountains'), value: 'mountains' },
        { label: t('Coast'), value: 'coast' },
    ];
    const roles = [
        { label: t('Waypoint'), value: '' },
        { label: t('Start / return city'), value: 'start' },
        { label: t('Destination / camp'), value: 'destination' },
        { label: t('End city'), value: 'end' },
    ];
    const patterns = [
        { label: t('Solid'), value: 'solid' },
        { label: t('Dashed'), value: 'dashed' },
        { label: t('Dotted'), value: 'dotted' },
        { label: t('Dash and dot'), value: 'dash-dot' },
    ];
    const labels = [
        { label: t('Automatic'), value: '' },
        { label: t('Above the marker'), value: 'above' },
        { label: t('Below the marker'), value: 'below' },
    ];
    const blank = {
        terrain: 'desert',
        points: [
            { id: 'start', role: 'start' },
            { id: 'destination', role: 'destination' },
        ],
        days: [{ color: '#232019', pattern: 'solid', stops: ['start', 'destination'] }],
    };

    function updateItem(items, index, changes) {
        return items.map((item, i) => i === index ? { ...item, ...changes } : item);
    }

    function removeItem(items, index) {
        return items.filter((item, i) => i !== index);
    }

    function replaceItem(items, index, value) {
        return items.map((item, i) => i === index ? value : item);
    }

    registerBlockType(blockName, {
        apiVersion: 3,
        title: t('Illustrated Route Map'),
        category: 'widgets',
        icon: 'location-alt',
        attributes: { route: { type: 'object' }, inItinerary: { type: 'boolean', default: false } },
        supports: { html: false, multiple: false },
        edit({ attributes, setAttributes }) {
            const wrapper = useBlockProps();
            const [preview, showPreview] = useState(false);
            const saved = attributes.route;
            const hasRoute = Array.isArray(saved?.points) && Array.isArray(saved?.days);
            const route = hasRoute ? saved : blank;
            const { points, days } = route;
            const update = (changes) => setAttributes({ route: { ...route, ...changes } });
            const updatePoint = (index, changes) => update({ points: updateItem(points, index, changes) });
            const updateDay = (index, changes) => update({ days: updateItem(days, index, changes) });
            const removePoint = (index) => {
                const id = points[index].id;
                update({
                    points: removeItem(points, index),
                    days: days.map((day) => ({ ...day, stops: day.stops.filter((stop) => stop !== id) })),
                });
            };
            const addPoint = () => {
                const next = { id: 'point-' + Date.now() };
                const destination = points.findIndex((point) => point.role === 'destination');
                const index = destination === -1 ? points.length : destination;
                update({ points: [...points.slice(0, index), next, ...points.slice(index)] });
            };
            const addDay = () => {
                const previous = days[days.length - 1];
                const nextPattern = patterns[days.length % patterns.length].value;
                const nextColor = ['#232019', '#232019', '#9a502d', '#176d6b'][days.length % 4];
                const lastStop = previous?.stops[previous.stops.length - 1];
                update({
                    days: [...days, { color: nextColor, pattern: nextPattern, stops: lastStop ? [lastStop] : [] }],
                });
            };
            const options = [
                { label: t('Select a place'), value: '' },
                ...points.map((point, i) => ({
                    label: point.name?.trim() || sprintf(t('Unnamed place %d'), i + 1),
                    value: point.id,
                })),
            ];
            const named = new Set(points.filter((point) => point.name?.trim()).map((point) => point.id));
            const ready = days.some((day) => new Set(day.stops.filter((id) => named.has(id))).size > 1);

            return el('section', wrapper,
                el('h3', null, t('Illustrated Route Map')),
                el(ToggleControl, {
                    label: t('Show in the tour itinerary'),
                    help: t('On Sahara tour pages, show this map above the day-by-day itinerary.'),
                    checked: attributes.inItinerary,
                    onChange: (inItinerary) => setAttributes({ inItinerary }),
                }),
                !hasRoute && window.tpmMerzougaRoute && el(Button, {
                    variant: 'secondary',
                    onClick: () => setAttributes({ route: window.tpmMerzougaRoute }),
                }, t('Load 3-day Merzouga route')),
                el(SelectControl, {
                    label: t('Terrain'), options: terrains, value: route.terrain,
                    onChange: (terrain) => update({ terrain }),
                }),
                el(TextControl, {
                    label: t('River or valley name (optional)'),
                    help: t('Enter a name such as Drâa Valley to show a blue waterway.'),
                    value: route.water || '',
                    onChange: (water) => update({ water }),
                }),
                el(TextControl, {
                    label: t('Distance and driving time'),
                    value: route.summary || '',
                    onChange: (summary) => update({ summary }),
                }),
                el('h4', null, t('Places')),
                ...points.map((point, i) => el('fieldset', { key: point.id },
                    el('legend', null, sprintf(t('Place %d'), i + 1)),
                    el(TextControl, {
                        label: t('Place name'), value: point.name || '',
                        onChange: (name) => updatePoint(i, { name }),
                    }),
                    el(SelectControl, {
                        label: t('Marker'), options: roles, value: point.role || '',
                        onChange: (role) => updatePoint(i, { role }),
                    }),
                    el(TextControl, {
                        label: point.role === 'destination' ? t('Destination label') : t('Extra detail (optional)'),
                        value: point.note || '',
                        onChange: (note) => updatePoint(i, { note }),
                    }),
                    el('details', null,
                        el('summary', null, t('Adjust label and marker position')),
                        ...[['x', t('Left to right (%)')], ['y', t('Top to bottom (%)')]].map(([key, label]) =>
                            el(TextControl, {
                                key, label, type: 'number', min: 0, max: 100,
                                help: t('Leave empty to position automatically.'),
                                value: point[key] ?? '',
                                onChange: (value) => updatePoint(i, { [key]: value }),
                            })
                        ),
                        el(SelectControl, {
                            label: t('Label position'), options: labels, value: point.label || '',
                            onChange: (label) => updatePoint(i, { label }),
                        }),
                    ),
                    el(Button, { variant: 'tertiary', isDestructive: true, onClick: () => removePoint(i) }, t('Remove place')),
                )),
                el(Button, { variant: 'secondary', onClick: addPoint }, t('Add place')),
                el('h4', null, t('Days')),
                el('p', null, t('Choose the places in travel order. For a round trip, select the start city as the final stop.')),
                ...days.map((day, i) => el('fieldset', { key: i },
                    el('legend', null, sprintf(t('Day %d'), i + 1)),
                    el(TextControl, {
                        label: t('Legend label'), placeholder: sprintf(t('Day %d'), i + 1), value: day.label || '',
                        onChange: (label) => updateDay(i, { label }),
                    }),
                    el(TextareaControl, {
                        label: t('Day itinerary (optional)'), value: day.description || '',
                        onChange: (description) => updateDay(i, { description }),
                    }),
                    el(TextControl, {
                        label: t('Line color'), type: 'color', value: day.color || '#232019',
                        onChange: (color) => updateDay(i, { color }),
                    }),
                    el(SelectControl, {
                        label: t('Line pattern'), options: patterns, value: day.pattern || 'solid',
                        onChange: (pattern) => updateDay(i, { pattern }),
                    }),
                    ...day.stops.map((id, stopIndex) => el('div', { key: stopIndex },
                        el(SelectControl, {
                            label: sprintf(t('Stop %d'), stopIndex + 1), options, value: id,
                            onChange: (stop) => updateDay(i, { stops: replaceItem(day.stops, stopIndex, stop) }),
                        }),
                        el(Button, {
                            variant: 'tertiary', isDestructive: true,
                            onClick: () => updateDay(i, { stops: removeItem(day.stops, stopIndex) }),
                        }, t('Remove stop')),
                    )),
                    el(Button, {
                        variant: 'secondary', onClick: () => updateDay(i, { stops: [...day.stops, ''] }),
                    }, t('Add stop')),
                    el(Button, { variant: 'tertiary', isDestructive: true, onClick: () => update({ days: removeItem(days, i) }) }, t('Remove day')),
                )),
                el(Button, { variant: 'secondary', onClick: addDay }, t('Add day')),
                ready ? el(ToggleControl, {
                    label: t('Show map preview'), checked: preview, onChange: showPreview,
                }) : el(Notice, { status: 'info', isDismissible: false }, t('Name two places and add both to a day to draw the route.')),
                ready && preview && el(Preview, { block: blockName, attributes: { route }, httpMethod: 'POST' }),
            );
        },
        save() {
            return null;
        },
    });
})(window.wp);
