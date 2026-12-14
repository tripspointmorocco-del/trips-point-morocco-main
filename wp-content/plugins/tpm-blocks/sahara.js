(function (wp) {
    const el = wp.element.createElement;
    const { useBlockProps } = wp.blockEditor;
    const { TextareaControl, Notice } = wp.components;
    const name = 'tpm/tour-planning';
    if (!wp.blocks.getBlockType(name)) {
        wp.blocks.registerBlockType(name, {
            apiVersion: 3, title: 'Tour planning', icon: 'location-alt', category: 'theme',
            attributes: {fit:{type:'string',default:''},stops:{type:'string',default:''}},
            supports: { html:false, multiple:false, customClassName:false },
            edit({attributes:{fit='',stops=''},setAttributes}) {
                const invalid = stops.split(/\r?\n/).filter(row=>row.trim()).some(row=>{
                    const a=row.split('|').map(x=>x.trim());
                    return a.length!==3 || a.some(x=>!x) || !Number.isFinite(Number(a[1])) ||
                        !Number.isFinite(Number(a[2])) || Math.abs(Number(a[1]))>90 || Math.abs(Number(a[2]))>180;
                });
                return el('section',useBlockProps(),
                    el('h3',null,'Tour planning'),
                    el(TextareaControl,{label:'Who this tour suits',value:fit,rows:4,onChange:v=>setAttributes({fit:v})}),
                    el(TextareaControl,{label:'Route stops',help:'One stop per line. Use Place | Latitude | Longitude',rows:6,value:stops,onChange:v=>setAttributes({stops:v})}),
                    invalid && el(Notice,{status:'warning',isDismissible:false},'Check each stop and both coordinates before saving.')
                );
            },
            save(){return null;}
        });
    }
    if (!wp.blocks.getBlockType('tpm/page-header')) {
        wp.blocks.registerBlockType('tpm/page-header',{
            apiVersion:3,title:'Sahara page header',category:'theme',icon:'heading',
            supports:{html:false,inserter:false},
            edit(){return el('div',useBlockProps(),'Sahara displays the page title automatically. Edit the title above.');},
            save(){return null;}
        });
    }
})(window.wp);
