(()=>{'use strict';
const cfg=window.TPM9Tour||{};
const form=document.getElementById('tpm9-booking-form');
const money=(v)=>{try{return new Intl.NumberFormat(document.documentElement.lang||'en',{style:'currency',currency:cfg.currency||'EUR',maximumFractionDigits:2}).format(Number(v)||0)}catch(e){return `${cfg.currency||'EUR'} ${Number(v||0).toFixed(2)}`}};
const state={adults:1,children:0,infants:0,discount:0,coupon:''};
const totalGuests=()=>state.adults+state.children+state.infants;
const rawSubtotal=()=>state.adults*(+cfg.adultPrice||0)+state.children*(+cfg.childPrice||0)+state.infants*(+cfg.infantPrice||0);
const sync=()=>{
  ['adults','children','infants'].forEach(k=>{document.querySelectorAll(`[data-counter-value="${k}"]`).forEach(x=>x.textContent=state[k]);document.querySelectorAll(`[data-hidden-counter="${k}"]`).forEach(x=>x.value=state[k])});
  const subtotal=rawSubtotal(),discount=Math.max(0,state.discount||0),total=Math.max(0,subtotal-discount);
  document.querySelector('[data-summary-label]')?.replaceChildren(document.createTextNode(`${state.adults} adult${state.adults===1?'':'s'}${state.children?`, ${state.children} child${state.children===1?'':'ren'}`:''}${state.infants?`, ${state.infants} infant${state.infants===1?'':'s'}`:''}`));
  const se=document.querySelector('[data-summary-subtotal]');if(se)se.textContent=money(subtotal);
  const dr=document.querySelector('[data-discount-row]');const de=document.querySelector('[data-summary-discount]');if(dr)dr.hidden=!(discount>0);if(de)de.textContent=`−${money(discount)}`;
  const te=document.querySelector('[data-summary-total]');if(te)te.textContent=money(total);
};

document.querySelectorAll('input[name="payment_choice"]').forEach(r=>r.addEventListener('change',()=>{const t=form?.querySelector('[data-submit-text]');if(t)t.textContent=r.checked&&r.value==='pay_later'?'Request reservation':'Book / continue'}));
document.querySelectorAll('[data-counter][data-action]').forEach(btn=>btn.addEventListener('click',()=>{const k=btn.dataset.counter;if(!(k in state))return;const min=k==='adults'?1:0,max=+cfg.capacity||20;state[k]=Math.max(min,Math.min(max,state[k]+(btn.dataset.action==='inc'?1:-1)));state.discount=0;state.coupon='';sync();checkAvailability(false)}));
const date=form?.querySelector('[name="date"]');if(date){const d=new Date(),iso=new Date(d.getTime()-d.getTimezoneOffset()*60000).toISOString().slice(0,10);date.min=iso;date.addEventListener('change',()=>checkAvailability(true))}
const pickup=form?.querySelector('[data-pickup-toggle]');const pickupExtra=form?.querySelector('[data-pickup-extra]');pickup?.addEventListener('change',()=>{if(pickupExtra)pickupExtra.hidden=!pickup.checked});

document.querySelector('[data-itinerary-toggle]')?.addEventListener('click',e=>{const ds=[...document.querySelectorAll('.tpm9-itinerary__day')],willOpen=ds.some(d=>!d.open);ds.forEach(d=>d.open=willOpen);e.currentTarget.textContent=willOpen?'Collapse all':'Expand all'});
document.querySelectorAll('.tpm9-tour-faq details').forEach(d=>d.addEventListener('toggle',()=>{if(!d.open)return;d.parentElement?.querySelectorAll('details[open]').forEach(x=>{if(x!==d)x.removeAttribute('open')})}));


const heroImg=document.querySelector('.tpm9-gallery__hero');
document.querySelectorAll('[data-gallery-thumb] img').forEach(img=>img.closest('button')?.addEventListener('click',()=>{if(!heroImg)return;const oldSrc=heroImg.src,oldSet=heroImg.srcset;heroImg.src=img.currentSrc||img.src;if(img.srcset)heroImg.srcset=img.srcset;img.src=oldSrc;if(oldSet)img.srcset=oldSet}));
const saveBtn=document.querySelector('[data-tpm9-save]');if(saveBtn){try{const arr=JSON.parse(localStorage.getItem('tpm9_saved_tours')||'[]');if(arr.includes(String(saveBtn.dataset.tour||''))){saveBtn.classList.add('is-saved');saveBtn.textContent='Saved'}}catch(_e){}}

document.querySelector('[data-tpm9-share]')?.addEventListener('click',async()=>{try{if(navigator.share)await navigator.share({title:document.title,url:location.href});else{await navigator.clipboard.writeText(location.href);alert('Link copied')}}catch(e){}});
document.querySelector('[data-tpm9-save]')?.addEventListener('click',e=>{const b=e.currentTarget,k='tpm9_saved_tours';let arr=[];try{arr=JSON.parse(localStorage.getItem(k)||'[]')}catch(_e){}const id=String(b.dataset.tour||'');const i=arr.indexOf(id);if(i>=0){arr.splice(i,1);b.classList.remove('is-saved');b.textContent='Save'}else{arr.push(id);b.classList.add('is-saved');b.textContent='Saved'}localStorage.setItem(k,JSON.stringify(arr))});

async function checkAvailability(show){if(!form||!date?.value||!cfg.bookingActive)return;const box=form.querySelector('[data-availability]');if(show&&box){box.className='tpm9-availability is-checking';box.textContent=cfg.messages?.checking||'Checking…'}const data=new FormData();data.set('action','tpmtours3_check_availability');data.set('nonce',cfg.nonce||'');data.set('tour_id',cfg.tourId||'');data.set('date',date.value);data.set('guests',totalGuests());try{const r=await fetch(cfg.ajaxUrl,{method:'POST',credentials:'same-origin',body:data});const j=await r.json();if(box){box.className=`tpm9-availability ${j.success?'is-ok':'is-error'}`;box.textContent=j.message||j.data?.message||(j.success?'Available':'Unavailable')}}catch(e){if(show&&box){box.className='tpm9-availability is-error';box.textContent=cfg.messages?.error||'Could not check availability'}}}

form?.querySelector('[data-coupon-check]')?.addEventListener('click',async()=>{state.discount=0;state.coupon=(form.querySelector('[name="coupon"]')?.value||'').trim().toUpperCase();const box=form.querySelector('[data-booking-message]');if(!state.coupon){if(box){box.className='tpm9-booking-message is-error';box.textContent='Enter a coupon code first.'}sync();return}const data=new FormData();data.set('action','tpmtours3_validate_coupon');data.set('nonce',cfg.nonce||'');data.set('tour_id',cfg.tourId||'');data.set('adults',state.adults);data.set('children',state.children);data.set('infants',state.infants);data.set('coupon',state.coupon);try{const r=await fetch(cfg.ajaxUrl,{method:'POST',credentials:'same-origin',body:data});const j=await r.json();if(j.success){state.discount=+j.data.discount||0;if(box){box.className='tpm9-booking-message is-success';box.textContent=j.data.message||'Coupon applied.'}}else{state.discount=0;if(box){box.className='tpm9-booking-message is-error';box.textContent=j.data?.message||'Invalid coupon.'}}}catch(e){if(box){box.className='tpm9-booking-message is-error';box.textContent=cfg.messages?.error||'Could not validate coupon.'}}sync()});

form?.addEventListener('submit',async e=>{e.preventDefault();const msg=form.querySelector('[data-booking-message]'),btn=form.querySelector('.tpm9-booking-submit');if(!cfg.bookingActive){if(msg){msg.className='tpm9-booking-message is-error';msg.textContent='The booking plugin is not active. Please contact us on WhatsApp.'}return}for(const el of form.querySelectorAll('[data-required]')){if(!el.value.trim()){el.closest('details')?.setAttribute('open','');el.focus();if(msg){msg.className='tpm9-booking-message is-error';msg.textContent='Please complete all required fields.'}return}}
 if(btn){btn.disabled=true;btn.classList.add('is-loading')}if(msg){msg.className='tpm9-booking-message is-info';msg.textContent=cfg.messages?.sending||'Creating booking…'}
 const data=new FormData(form);data.set('action','tpmtours3_submit_booking');data.set('nonce',cfg.nonce||'');data.set('adults',state.adults);data.set('children',state.children);data.set('infants',state.infants);
 try{const r=await fetch(cfg.ajaxUrl,{method:'POST',credentials:'same-origin',body:data});const j=await r.json();if(j.success){if(msg){msg.className='tpm9-booking-message is-success';msg.textContent=`${j.data?.message||'Booking created.'}${j.data?.reference?' Reference: '+j.data.reference:''}`}if(j.data?.redirect){setTimeout(()=>location.href=j.data.redirect,700)}}else{if(msg){msg.className='tpm9-booking-message is-error';msg.textContent=j.data?.message||cfg.messages?.error||'Booking failed.'}}}catch(err){if(msg){msg.className='tpm9-booking-message is-error';msg.textContent=cfg.messages?.error||'Booking failed.'}}finally{if(btn){btn.disabled=false;btn.classList.remove('is-loading')}}
});
sync();
})();
