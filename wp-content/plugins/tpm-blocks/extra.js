(function(w,config){
    const el=w.element.createElement;
    for(const name of config.names){
        if(w.blocks.getBlockType(name)) continue;
        const title=name.slice(4).replace(/-/g,' ').replace(/\b\w/g,c=>c.toUpperCase());
        w.blocks.registerBlockType(name,{
            apiVersion:3, title:'Sahara · '+title, category:'theme', icon:'layout',
            attributes:config.schema, supports:{html:false,inserter:false},
            edit({attributes:a,setAttributes}){
                const tour=name==='tpm/tour-part';
                const field=tour?['part','section','variant','type','slug','name','key','area','layout'].find(k=>a[k])||'part':a.location?'location':'context';
                const options=tour?config.parts:['header','drawer','footer'];
                const value=a[field]||'';
                return el('div',w.blockEditor.useBlockProps(),el('strong',null,title),
                    tour||name==='tpm/language-switcher'
                    ?el(w.components.SelectControl,{label:tour?'Tour section':'Position',value,
                        options:[{label:value||'Keep current setting',value},...options.filter(x=>x!==value).map(x=>({label:x,value:x}))],
                        onChange:v=>setAttributes({[field]:v})})
                    :el('p',null,'Uses the current WordPress content and theme settings. Preview on the site.'),
                    el(w.blockEditor.InnerBlocks,{allowedBlocks:[],renderAppender:false}));
            },
            save(){return el(w.blockEditor.InnerBlocks.Content);}
        });
    }
})(window.wp,window.tpmExtra);
