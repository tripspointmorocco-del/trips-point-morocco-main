(function(){
  'use strict';
  const root=document.querySelector('[data-tpm954-article-content]');
  if(!root) return;

  const slugify=(s,i)=>{
    const base=(s||'section').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');
    return base || ('section-'+i);
  };
  const headings=[...root.querySelectorAll('h2')];
  const mobile=document.querySelector('[data-tpm954-toc-mobile]');
  const desktop=document.querySelector('[data-tpm954-toc-desktop]');
  const links=[];

  headings.forEach((h,i)=>{
    if(!h.id) h.id='guide-'+slugify(h.textContent,i);
    h.classList.add('tpm954-section-heading');
    const label=(h.textContent||'').trim();
    [mobile,desktop].forEach(host=>{
      if(!host) return;
      const a=document.createElement('a');
      a.href='#'+h.id;
      a.textContent=label;
      a.dataset.target=h.id;
      a.addEventListener('click',e=>{
        e.preventDefault();
        const header=document.querySelector('.mde-ref-header');
        const offset=(header?header.getBoundingClientRect().height:82)+18;
        window.scrollTo({top:h.getBoundingClientRect().top+window.scrollY-offset,behavior:'smooth'});
      });
      host.appendChild(a); links.push(a);
    });
  });

  // Give mobile table cards meaningful labels without changing editor markup.
  root.querySelectorAll('table').forEach(table=>{
    const headers=[...table.querySelectorAll('thead th')].map(x=>x.textContent.trim());
    table.querySelectorAll('tbody tr').forEach(row=>{
      [...row.children].forEach((cell,i)=>{ if(headers[i]) cell.dataset.label=headers[i]; });
    });
  });

  // Accessibility helpers for Gutenberg Details/FAQ blocks.
  root.querySelectorAll('details').forEach(d=>d.classList.add('tpm954-faq-detail'));

  const setActive=id=>{
    links.forEach(a=>a.classList.toggle('is-active',a.dataset.target===id));
    const active=mobile&&mobile.querySelector('a.is-active');
    if(active && window.innerWidth<780) active.scrollIntoView({behavior:'smooth',block:'nearest',inline:'center'});
  };
  if(!headings.length){
    document.querySelector('[data-tpm954-mobile-contents]')?.setAttribute('hidden','hidden');
    document.querySelector('.tpm954-desktop-toc')?.setAttribute('hidden','hidden');
  } else {
    setActive(headings[0].id);
    const io=new IntersectionObserver(entries=>{
      const visible=entries.filter(e=>e.isIntersecting).sort((a,b)=>a.boundingClientRect.top-b.boundingClientRect.top);
      if(visible[0]) setActive(visible[0].target.id);
    },{rootMargin:'-18% 0px -68% 0px',threshold:[0,1]});
    headings.forEach(h=>io.observe(h));
  }

  const bar=document.querySelector('.tpm954-reading-progress span');
  const update=()=>{
    if(!bar) return;
    const article=document.querySelector('.tpm954-guide-article');
    if(!article) return;
    const start=article.getBoundingClientRect().top+window.scrollY;
    const total=Math.max(1,article.offsetHeight-window.innerHeight);
    const pct=Math.max(0,Math.min(1,(window.scrollY-start)/total));
    bar.style.transform='scaleX('+pct+')';
  };
  update();
  window.addEventListener('scroll',update,{passive:true});
  window.addEventListener('resize',update,{passive:true});
})();
