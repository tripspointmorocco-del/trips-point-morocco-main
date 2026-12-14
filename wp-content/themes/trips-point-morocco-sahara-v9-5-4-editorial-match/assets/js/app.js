(()=>{'use strict';
const body=document.body;
const drawer=document.querySelector('.mde-ref-mobile-drawer');
const openBtn=document.querySelector('[data-menu-toggle]');
const closeBtn=document.querySelector('[data-menu-close]');
const backTop=document.querySelector('[data-backtop]');

function setMenu(open){
  body.classList.toggle('menu-open',open);
  drawer?.classList.toggle('is-open',open);
  drawer?.setAttribute('aria-hidden',open?'false':'true');
  openBtn?.setAttribute('aria-expanded',open?'true':'false');
}
openBtn?.addEventListener('click',()=>setMenu(!drawer?.classList.contains('is-open')));
closeBtn?.addEventListener('click',()=>setMenu(false));
document.addEventListener('keydown',e=>{if(e.key==='Escape')setMenu(false)});

// Mobile submenu accordion. If WordPress core walker is used, create the toggle buttons here.
document.querySelectorAll('.mde-ref-mobile-nav .menu-item-has-children').forEach(li=>{
  li.classList.add('mde-has-children');
  if(!li.querySelector(':scope > .mde-mobile-submenu-toggle')){
    const btn=document.createElement('button');
    btn.type='button';btn.className='mde-mobile-submenu-toggle';btn.setAttribute('aria-expanded','false');btn.setAttribute('aria-label','Open submenu');
    btn.innerHTML='<span aria-hidden="true">+</span>';
    const sub=li.querySelector(':scope > .sub-menu');
    if(sub) li.insertBefore(btn,sub); else li.appendChild(btn);
  }
});

// Mobile submenu accordion: all closed by default.
document.querySelectorAll('.mde-ref-mobile-nav .mde-mobile-submenu-toggle').forEach(btn=>{
  btn.setAttribute('aria-expanded','false');
  btn.addEventListener('click',()=>{
    const li=btn.closest('.mde-has-children'); if(!li)return;
    const willOpen=!li.classList.contains('is-submenu-open');
    li.parentElement?.querySelectorAll(':scope > .mde-has-children.is-submenu-open').forEach(x=>{
      if(x!==li){x.classList.remove('is-submenu-open');const xb=x.querySelector(':scope > .mde-mobile-submenu-toggle');xb?.setAttribute('aria-expanded','false');const xg=xb?.querySelector('span');if(xg)xg.textContent='+'}
    });
    li.classList.toggle('is-submenu-open',willOpen);btn.setAttribute('aria-expanded',willOpen?'true':'false');const glyph=btn.querySelector('span');if(glyph)glyph.textContent=willOpen?'−':'+';
  });
});



// Lightweight hero photo slider: no external library, keyboard/swipe aware.
document.querySelectorAll('[data-hero-slider]').forEach(slider=>{
  const slides=[...slider.querySelectorAll('[data-hero-slide]')];
  if(slides.length<2)return;
  const reduce=window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const autoplay=slider.dataset.autoplay==='1'&&!reduce;
  const interval=Math.max(3500,parseInt(slider.dataset.interval||'6500',10));
  let index=0,timer=0,startX=null,paused=false;
  const show=(i)=>{
    index=(i+slides.length)%slides.length;
    slides.forEach((s,n)=>{const on=n===index;s.classList.toggle('is-active',on);s.setAttribute('aria-hidden',on?'false':'true')});
  };
  const stop=()=>{if(timer){window.clearInterval(timer);timer=0}};
  const start=()=>{stop();if(autoplay&&!paused)timer=window.setInterval(()=>show(index+1),interval)};
  slider.addEventListener('mouseenter',()=>{paused=true;stop()});
  slider.addEventListener('mouseleave',()=>{paused=false;start()});
  slider.addEventListener('focusin',()=>{paused=true;stop()});
  slider.addEventListener('focusout',()=>{paused=false;start()});
  slider.addEventListener('touchstart',e=>{startX=e.touches?.[0]?.clientX??null},{passive:true});
  slider.addEventListener('touchend',e=>{if(startX===null)return;const x=e.changedTouches?.[0]?.clientX??startX;const dx=x-startX;if(Math.abs(dx)>45)show(index+(dx<0?1:-1));startX=null;start()},{passive:true});
  document.addEventListener('visibilitychange',()=>{document.hidden?stop():start()});
  show(0);start();
});



// Language switcher: click/escape/outside-click safe on every page.
document.querySelectorAll('.tpm9-lang-switch').forEach(box=>{
  const btn=box.querySelector('[data-lang-toggle]');
  const close=()=>{box.classList.remove('is-open');btn?.setAttribute('aria-expanded','false')};
  btn?.addEventListener('click',e=>{e.stopPropagation();const open=!box.classList.contains('is-open');document.querySelectorAll('.tpm9-lang-switch.is-open').forEach(x=>{if(x!==box)x.classList.remove('is-open')});box.classList.toggle('is-open',open);btn.setAttribute('aria-expanded',open?'true':'false')});
  document.addEventListener('click',e=>{if(!box.contains(e.target))close()});
  document.addEventListener('keydown',e=>{if(e.key==='Escape')close()});
});

// Tour tabs.
document.querySelectorAll('[data-tour-filter]').forEach(group=>{
  const grid=document.querySelector('[data-tour-grid]');
  const apply=(filter)=>{if(!grid)return;grid.querySelectorAll(':scope > [data-types]').forEach(card=>{const types=` ${card.dataset.types||''} `;card.hidden=!(filter==='all'||types.includes(` ${filter} `))})};
  const active=group.querySelector('button.is-active'); if(active)apply(active.dataset.filter||'all');
  group.addEventListener('click',e=>{const b=e.target.closest('button[data-filter]');if(!b)return;group.querySelectorAll('button[data-filter]').forEach(x=>x.classList.toggle('is-active',x===b));apply(b.dataset.filter||'all')});
});

// FAQ: one open at a time.
document.querySelectorAll('.mde-faq-list details').forEach(d=>d.addEventListener('toggle',()=>{if(!d.open)return;d.parentElement?.querySelectorAll('details[open]').forEach(o=>{if(o!==d)o.removeAttribute('open')})}));

// Back-to-top.
function syncBackTop(){backTop?.classList.toggle('is-visible',window.scrollY>520)}
syncBackTop();window.addEventListener('scroll',syncBackTop,{passive:true});backTop?.addEventListener('click',()=>window.scrollTo({top:0,behavior:'smooth'}));
})();
