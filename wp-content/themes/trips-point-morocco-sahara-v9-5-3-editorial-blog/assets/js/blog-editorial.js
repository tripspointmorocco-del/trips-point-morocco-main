(function(){
  'use strict';
  const root=document.querySelector('[data-tpm953-article-content]');
  if(!root) return;

  const slugify=(s,i)=>{
    const base=(s||'section').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');
    return base || ('section-'+i);
  };
  const headings=[...root.querySelectorAll('h2')];
  const mobile=document.querySelector('[data-tpm953-toc-mobile]');
  const desktop=document.querySelector('[data-tpm953-toc-desktop]');
  const links=[];
  headings.forEach((h,i)=>{
    if(!h.id) h.id='guide-'+slugify(h.textContent,i);
    const label=(h.textContent||'').trim();
    [mobile,desktop].forEach((host)=>{
      if(!host) return;
      const a=document.createElement('a');
      a.href='#'+h.id;
      a.textContent=label;
      a.dataset.target=h.id;
      a.addEventListener('click',e=>{
        e.preventDefault();
        const header=document.querySelector('.mde-ref-header');
        const offset=(header?header.getBoundingClientRect().height:74)+18;
        const y=h.getBoundingClientRect().top+window.scrollY-offset;
        window.scrollTo({top:y,behavior:'smooth'});
      });
      host.appendChild(a);
      links.push(a);
    });
  });

  // tables become readable cards on phones without horizontal scrolling
  root.querySelectorAll('table').forEach(table=>{
    const headers=[...table.querySelectorAll('thead th')].map(x=>x.textContent.trim());
    table.querySelectorAll('tbody tr').forEach(row=>{
      [...row.children].forEach((cell,i)=>{ if(headers[i]) cell.dataset.label=headers[i]; });
    });
  });

  // FAQ-friendly details blocks
  root.querySelectorAll('details').forEach(d=>d.classList.add('tpm953-faq-detail'));

  const setActive=id=>{
    links.forEach(a=>a.classList.toggle('is-active',a.dataset.target===id));
    const active=mobile&&mobile.querySelector('a.is-active');
    if(active) active.scrollIntoView({behavior:'smooth',block:'nearest',inline:'center'});
  };
  if(!headings.length){
    const mobileWrap=document.querySelector('[data-tpm953-mobile-contents]');
    const desktopWrap=document.querySelector('.tpm953-desktop-toc');
    if(mobileWrap) mobileWrap.hidden=true;
    if(desktopWrap) desktopWrap.hidden=true;
  }
  if(headings.length){
    setActive(headings[0].id);
    const io=new IntersectionObserver(entries=>{
      const visible=entries.filter(e=>e.isIntersecting).sort((a,b)=>a.boundingClientRect.top-b.boundingClientRect.top);
      if(visible[0]) setActive(visible[0].target.id);
    },{rootMargin:'-18% 0px -68% 0px',threshold:[0,1]});
    headings.forEach(h=>io.observe(h));
  }

  const bar=document.querySelector('.tpm953-reading-progress span');
  const update=()=>{
    if(!bar) return;
    const article=document.querySelector('.tpm953-guide-article');
    if(!article) return;
    const top=article.offsetTop;
    const total=Math.max(1,article.offsetHeight-window.innerHeight);
    const pct=Math.max(0,Math.min(1,(window.scrollY-top)/total));
    bar.style.transform='scaleX('+pct+')';
  };
  update(); window.addEventListener('scroll',update,{passive:true}); window.addEventListener('resize',update,{passive:true});
})();
