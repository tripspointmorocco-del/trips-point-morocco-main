(function (wp, pack) {
    const el = wp.element.createElement;
    const seen = new Set();
    for (const [name, kind] of Object.entries(pack.blocks)) {
        if (wp.blocks.getBlockType(name)) continue;
        const title = name.slice(4).replace(/-/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
        const enabled = pack.native || ['title','image','content'].includes(kind);
        const insert = enabled && !seen.has(kind);
        seen.add(kind);
        wp.blocks.registerBlockType(name, {
            title: 'TPM · ' + title, category: 'theme', icon: 'location-alt', apiVersion: 3,
            usesContext: ['postId','postType'],
            attributes: {level:{type:'number',default:1},textAlign:{type:'string'}},
            supports: {html:false,inserter:insert},
            edit({attributes,context,setAttributes}) {
                const props = wp.blockEditor.useBlockProps();
                const label = wp.data.useSelect(select => {
                    if (kind !== 'title' || !context.postId || !context.postType) return '';
                    const value = select('core').getEditedEntityRecord('postType',context.postType,context.postId)?.title;
                    return typeof value === 'string' ? value : value?.raw;
                }, [context.postId,context.postType]);
                if (kind === 'title') {
                    const level = Math.min(6,Math.max(1,Math.trunc(attributes.level || 1)));
                    return el(wp.element.Fragment,null,
                        el(wp.blockEditor.InspectorControls,null,el(wp.components.PanelBody,{title},
                            el(wp.components.SelectControl,{label:'Heading level',value:String(level),
                                options:[1,2,3,4,5,6].map(n=>({label:'H'+n,value:String(n)})),
                                onChange:v=>setAttributes({level:Number(v)})}))),
                        el('h'+level,props,label || 'Tour title'));
                }
                const note = !enabled ? 'Requires Trips Point Morocco Native. Check the active theme before saving.'
                    : kind.startsWith('home/') || ['site-header','site-footer','floating','contact'].includes(kind)
                    ? 'Shared section · Edit in Customize. Preview on the site.'
                    : 'Dynamic section · Preview with a tour. Edit the source under Tours.';
                return el('div',props,el('div',{style:{border:'1px solid #b5ccc6',padding:'1rem',borderRadius:'6px'}},
                    el('strong',null,title),el('div',null,note)));
            },
            save(){return null;}
        });
    }
})(window.wp, window.tpmPack);
