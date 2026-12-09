(function(){'use strict';
const global=window.SiloSuitesBooking||{};
if(window.elementorFrontend&&window.elementorFrontend.isEditMode())return;
const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const arrowUpRight='<svg class="ssb-direction-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 18 18 6M6 6h12v12"/></svg>';
const date=(y,m,d)=>new Date(Date.UTC(y,m,d)).toISOString().slice(0,10),parts=new Intl.DateTimeFormat('en-CA',{timeZone:'America/Denver',year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(new Date());
const part=t=>parts.find(p=>p.type===t).value,today=`${part('year')}-${part('month')}-${part('day')}`;
const add=(s,n)=>{const d=new Date(s+'T12:00:00Z');d.setUTCDate(d.getUTCDate()+n);return d.toISOString().slice(0,10)},horizon=add(today,365);
const label=s=>s&&Number.isFinite(Date.parse(s+'T12:00:00Z'))?new Intl.DateTimeFormat('en-US',{timeZone:'UTC',month:'short',day:'numeric'}).format(new Date(s+'T12:00:00Z')):'Choose a date';
const valid=s=>/^\d{4}-\d{2}-\d{2}$/.test(s.in)&&/^\d{4}-\d{2}-\d{2}$/.test(s.out)&&s.in>=today&&s.out>s.in&&s.out<=horizon&&(Date.parse(s.out)-Date.parse(s.in))/86400000<=30;
const money=(v,c)=>new Intl.NumberFormat('en-US',{style:'currency',currency:c}).format(v);
function safeURL(s){try{const u=new URL(s,location.href);return ['https:','http:'].includes(u.protocol)&&!u.username&&!u.password?u.href:'#';}catch{return '#';}}
async function api(config,path,params={},signal){const u=new URL(config.api+path,location.href);Object.entries(params).forEach(([k,v])=>u.searchParams.set(k,v));const response=await fetch(u,{credentials:'same-origin',cache:'no-store',signal,headers:{Accept:'application/json'}});let body;try{body=await response.json()}catch{throw Error('The booking service did not respond. Please retry.')}if(!response.ok||body.status==='error')throw Error(body.message||'Unable to check this stay. Please retry.');return body;}
const queryState=()=>{const q=new URLSearchParams(location.search);return {in:q.get('check_in')||'',out:q.get('check_out')||'',guests:Number(q.get('guests')||2)}};
const request=s=>({check_in:s.in,check_out:s.out,guests:s.guests});
function quoteHTML(q){return `<div class="ssb-quote">${q.components.filter(c=>c.included&&!c.deleted).map(c=>`<div><span>${esc(c.title)}</span><span>${esc(money(c.total,q.currency))}</span></div>`).join('')}<div class="ssb-total"><strong>Total</strong><strong>${esc(money(q.total,q.currency))}</strong></div></div><p class="ssb-note">Availability and price checked with Hostaway. No dates are held.</p>`;}
function carryDates(url,state){const target=new URL(safeURL(url),location.href);if(valid(state))Object.entries(request(state)).forEach(([k,v])=>target.searchParams.set(k,v));return target.href;}
function startingRate(p){const r=p.starting_rate;if(!r||r.currency!=='USD'||!Number.isInteger(r.amount_minor)||r.amount_minor<=0||r.amount_minor>100000000)return '';return '<p class="ssb-starting-rate">Rates from '+esc(new Intl.NumberFormat('en-US',{style:'currency',currency:'USD',minimumFractionDigits:r.amount_minor%100?2:0,maximumFractionDigits:2}).format(r.amount_minor/100))+'</p>'; }
function card(p){return `<article class="ssb-card">${p.image?`<a class="ssb-card-image" href="${esc(safeURL(p.url))}"><img src="${esc(safeURL(p.image))}" alt="${esc(p.name)}" loading="lazy"><span class="ssb-card-label">Book Direct</span></a>`:''}<h3>${esc(p.name)}</h3><p>${p.capacity?`Up to ${esc(p.capacity)} ${Number(p.capacity)===1?'guest':'guests'} · ${esc(p.bedrooms)} ${Number(p.bedrooms)===1?'bedroom':'bedrooms'} · ${esc(p.beds)} ${Number(p.beds)===1?'bed':'beds'}`:esc(p.reason)}</p><p>${esc(p.description)}</p>${startingRate(p)}<div data-ssb-card-quote="${esc(p.slug)}"></div><button type="button" data-ssb-book="${esc(p.slug)}" ${p.connected?'':'disabled'}>Check availability ${arrowUpRight}</button><a class="ssb-view" href="${esc(safeURL(p.url))}">View suite →</a></article>`;}
// Keep the native field for FormData and booking listeners; theme its visible UI.
// The list is portalled into the current dialog (or body) to escape sticky-panel clipping.
let openGuestSelect=null,guestSelectId=0;
function guestSelect(select){
 const field=document.createElement('div'),old=select.parentElement;
 field.className=(old.className+' ssb-guest-field').trim();old.replaceWith(field);field.append(...old.childNodes);
 const wrap=document.createElement('span'),button=document.createElement('button'),value=document.createElement('span'),chevron=document.createElementNS('http://www.w3.org/2000/svg','svg'),path=document.createElementNS('http://www.w3.org/2000/svg','path'),list=document.createElement('div');
 wrap.className='ssb-select';button.type='button';button.className='ssb-select-trigger';button.setAttribute('role','combobox');button.setAttribute('aria-label',select.getAttribute('aria-label')||'Number of guests');button.setAttribute('aria-haspopup','listbox');button.setAttribute('aria-expanded','false');
 list.id='ssb-guests-'+(++guestSelectId);list.className='ssb-select-list';list.setAttribute('role','listbox');list.setAttribute('aria-label',button.getAttribute('aria-label'));button.setAttribute('aria-controls',list.id);
 chevron.setAttribute('viewBox','0 0 24 24');chevron.setAttribute('aria-hidden','true');path.setAttribute('d','m6 9 6 6 6-6');chevron.append(path);button.append(value,chevron);select.after(wrap);wrap.append(button);select.hidden=true;select.classList.add('ssb-native-guests');
 let active=0,typed='',typedAt=0;
 const options=()=>[...select.options].filter(o=>!o.disabled&&!o.hidden);
 function sync(){value.textContent=select.selectedOptions[0]?.textContent||'';button.disabled=select.disabled;}
 function paint(){const rows=[...list.children];rows.forEach((row,i)=>{row.setAttribute('aria-selected',String(i===active));row.dataset.selected=String(row.dataset.value===select.value)});const row=rows[active];if(row){button.setAttribute('aria-activedescendant',row.id);if(row.offsetTop<list.scrollTop)list.scrollTop=row.offsetTop;else if(row.offsetTop+row.offsetHeight>list.scrollTop+list.clientHeight)list.scrollTop=row.offsetTop+row.offsetHeight-list.clientHeight;}}
 function position(){
  if(openGuestSelect!==control)return;
  if(!button.isConnected||!button.getClientRects().length){close(false);return;}
  const r=field.getBoundingClientRect(),v=window.visualViewport,leftEdge=v?.offsetLeft||0,topEdge=v?.offsetTop||0,w=v?.width||innerWidth,h=v?.height||innerHeight,gap=6,pad=12;
  if(r.bottom<=topEdge||r.top>=topEdge+h){close(false);return;}
  for(let parent=field.parentElement;parent&&parent!==document.body;parent=parent.parentElement){if(/auto|scroll|hidden|clip/.test(getComputedStyle(parent).overflowY)){const clip=parent.getBoundingClientRect();if(r.bottom<=clip.top||r.top>=clip.bottom){close(false);return;}}}
  const width=Math.min(Math.max(r.width,160),w-pad*2),below=topEdge+h-r.bottom-gap-pad,above=r.top-topEdge-gap-pad,desired=Math.min(280,options().length*44+12),up=below<desired&&above>below,height=Math.max(44,Math.min(desired,up?above:below));
  list.style.width=width+'px';list.style.maxHeight=height+'px';list.style.left=Math.max(leftEdge+pad,Math.min(r.left,leftEdge+w-width-pad))+'px';list.style.top=(up?Math.max(topEdge+pad,r.top-gap-height):Math.max(topEdge+pad,r.bottom+gap))+'px';
 }
 function close(commit=false){
  if(openGuestSelect!==control)return;
  const chosen=options()[active],changed=commit&&chosen&&select.value!==chosen.value;
  openGuestSelect=null;button.setAttribute('aria-expanded','false');button.removeAttribute('aria-activedescendant');list.remove();typed='';
  if(changed){select.value=chosen.value;sync();select.dispatchEvent(new Event('input',{bubbles:true}));select.dispatchEvent(new Event('change',{bubbles:true}));}else sync();
 }
 function open(){
  sync();if(button.disabled||!options().length)return;
  openGuestSelect?.close(false);openGuestSelect=control;typed='';active=Math.max(0,options().findIndex(o=>o.value===select.value));list.replaceChildren();
  options().forEach((o,i)=>{const row=document.createElement('div');row.id=list.id+'-'+i;row.setAttribute('role','option');row.className='ssb-select-option';row.dataset.value=o.value;row.textContent=o.textContent;row.addEventListener('click',()=>{active=i;close(true);button.focus({preventScroll:true})});list.append(row)});
  list.style.fontFamily=getComputedStyle(button).fontFamily;(button.closest('dialog[open]')||document.body).append(list);button.setAttribute('aria-expanded','true');position();paint();
 }
 const control={button,list,close,position,sync};
 // Retain combobox focus while choosing an option, including inside native dialogs.
 list.addEventListener('mousedown',event=>event.preventDefault());
 button.addEventListener('click',()=>openGuestSelect===control?close(false):open());
 button.addEventListener('keydown',event=>{
  if(event.ctrlKey||event.metaKey)return;const key=event.key,isOpen=openGuestSelect===control;
  if(key==='Escape'&&isOpen){event.preventDefault();event.stopPropagation();close(false);return;}
  if(key==='Tab'){if(isOpen)close(true);return;}
  if(key==='Enter'||key===' '){event.preventDefault();isOpen?close(true):open();return;}
  if(['ArrowDown','ArrowUp','Home','End','PageDown','PageUp'].includes(key)){
   event.preventDefault();if(!isOpen)open();if(openGuestSelect!==control)return;
   if(key==='ArrowUp'&&event.altKey){close(true);return;}
   const last=options().length-1;
   if(key==='Home')active=0;else if(key==='End')active=last;else if(isOpen)active=Math.max(0,Math.min(last,active+({ArrowDown:1,ArrowUp:-1,PageDown:10,PageUp:-10}[key])));paint();return;
  }
  if(key.length===1&&!event.altKey){event.preventDefault();if(!isOpen)open();if(openGuestSelect!==control)return;const now=Date.now(),letter=key.toLowerCase();typed=now-typedAt>700?'':typed;typedAt=now;typed+=letter;const repeated=[...typed].every(c=>c===letter),needle=repeated?letter:typed,rows=options();for(let i=1;i<=rows.length;i++){const next=(active+i)%rows.length;if(rows[next].textContent.trim().toLowerCase().startsWith(needle)){active=next;break}}paint();}
 });
 select.addEventListener('change',sync);select.form?.addEventListener('reset',()=>queueMicrotask(sync));sync();return control;
}
document.addEventListener('pointerdown',event=>{const c=openGuestSelect;if(c&&!c.button.contains(event.target)&&!c.list.contains(event.target))c.close(true);});
document.addEventListener('focusin',event=>{const c=openGuestSelect;if(c&&!c.button.contains(event.target)&&!c.list.contains(event.target))c.close(true);});
document.addEventListener('scroll',()=>openGuestSelect?.position(),true);window.addEventListener('resize',()=>openGuestSelect?.position());
window.visualViewport?.addEventListener('resize',()=>openGuestSelect?.position());window.visualViewport?.addEventListener('scroll',()=>openGuestSelect?.position());
let liveDialog=null;
function openBooking(config,property,initial=queryState(),onSearch=null,trigger=document.activeElement,options={}){
 if(liveDialog?.open)return;
 const d=document.createElement('dialog');d.className='ssb-dialog';d.setAttribute('aria-labelledby','ssb-dialog-title');
 const p=property;let state={...initial,guests:Math.max(1,Math.min(p?.capacity||5,Number.isInteger(initial.guests)?initial.guests:2))},month=(state.in>=today?state.in:today).slice(0,7),picking=options.picking==='out'&&state.in?'out':state.in&&!state.out?'out':'in',days={},loading=false,quote=null,calendarSeq=0,quoteSeq=0;
 let calendarController,quoteController;
 if(!valid(state)){state.in='';state.out=''}
 d.innerHTML=`<header><div><p class="ssb-kicker">${p?'Live availability':'Find your stay'}</p><h2 id="ssb-dialog-title">${esc(p?.name||'Choose your dates')}</h2></div><button type="button" data-close aria-label="Close availability">×</button></header><div class="ssb-dialog-layout"><div class="ssb-calendar"><div class="ssb-month-nav"><button data-month="-1" aria-label="Previous month">←</button><p data-instruction></p><button data-month="1" aria-label="Next month">→</button></div><p role="status" data-calendar-status></p><div class="ssb-months"></div><button class="ssb-text" data-retry hidden>Retry availability</button><p class="ssb-note">${p?'Unavailable nights are crossed out.':'Search all suites together after choosing your dates.'}</p></div><aside><div class="ssb-dates"><button data-pick="in"><small>Arrival</small><span data-in></span></button><button data-pick="out"><small>Departure</small><span data-out></span></button></div><label>Guests<select data-guests aria-label="Number of guests">${Array.from({length:p?.capacity||5},(_,i)=>`<option value="${i+1}">${i+1} ${i?'guests':'guest'}</option>`).join('')}</select></label><p role="status" data-quote-status></p><div data-quote></div><button data-continue disabled>${p?'Continue to checkout':'Find available suites'} ${arrowUpRight}</button><p class="ssb-note">No payment or reservation is made at this step.</p></aside></div>`;
 document.body.append(d);liveDialog=d;const $=s=>d.querySelector(s);$('[data-guests]').value=state.guests;const guests=guestSelect($('[data-guests]'));
 const nightOpen=s=>!p||days[s]?.available;
 const rangeOpen=(start,end)=>{for(let day=start;day<end;day=add(day,1))if(!nightOpen(day))return false;return true;};
 function draw(){
  const [year,m]=month.split('-').map(Number);let html='';
  for(let offset=0;offset<2;offset++){
   const first=new Date(Date.UTC(year,m-1+offset,1)),y=first.getUTCFullYear(),n=first.getUTCMonth(),name=new Intl.DateTimeFormat('en-US',{month:'long',year:'numeric',timeZone:'UTC'}).format(first);
   let buttons='<span></span>'.repeat(first.getUTCDay());
   for(let i=1;i<=new Date(Date.UTC(y,n+1,0)).getUTCDate();i++){
    const day=date(y,n,i),row=days[day];const blocked=p&&!row?.available;
    const departure=picking==='out'&&state.in&&day>state.in&&rangeOpen(state.in,day)&&(!p||row&&!row.closed_departure);
    const disabled=loading||day<today||day>horizon||(p&&(blocked||row?.closed_arrival)&&!departure);
    buttons+=`<button type="button" data-day="${day}" class="${day===state.in||day===state.out?'ssb-selected':state.in&&state.out&&day>state.in&&day<state.out?'ssb-range':''}${blocked?' ssb-blocked':''}" aria-label="${esc(day)}${blocked?', unavailable night':''}" aria-pressed="${day===state.in||day===state.out}" ${disabled?'disabled':''}>${i}</button>`;
   }
   html+=`<section><h3>${esc(name)}</h3><div class="ssb-weekdays">${['S','M','T','W','T','F','S'].map(x=>`<span>${x}</span>`).join('')}</div><div class="ssb-days">${buttons}</div></section>`;
  }
  $('.ssb-months').innerHTML=html;$('[data-in]').textContent=label(state.in);$('[data-out]').textContent=label(state.out);$('[data-instruction]').textContent=picking==='in'?'Choose arrival':'Choose departure';
  $('[data-month="-1"]').disabled=month<=today.slice(0,7);$('[data-month="1"]').disabled=month>=horizon.slice(0,7);
  $('[data-continue]').disabled=p?!quote:!valid(state);
  options.onUpdate?.({...state},quote);
 }
 async function loadCalendar(){if(!p){draw();return;}const seq=++calendarSeq;calendarController?.abort();calendarController=new AbortController();loading=true;quote=null;$('[data-continue]').disabled=true;$('[data-calendar-status]').textContent='Checking Hostaway availability…';$('[data-retry]').hidden=true;draw();
  const [y,m]=month.split('-').map(Number);let end=date(y,m+1,0);if(end>horizon)end=horizon;
  try{const result=await api(config,'calendar',{property:p.slug,start:month+'-01',end},calendarController.signal);if(seq!==calendarSeq)return;days=Object.fromEntries(result.days.map(x=>[x.date,x]));$('[data-calendar-status]').textContent='';loading=false;draw();await loadQuote();}
  catch(e){if(e.name==='AbortError')return;days={};loading=false;$('[data-calendar-status]').textContent=e.message;$('[data-retry]').hidden=false;draw();}
 }
 async function loadQuote(){quote=null;options.onUpdate?.({...state},null);const seq=++quoteSeq;quoteController?.abort();$('[data-quote]').innerHTML='';$('[data-continue]').disabled=true;if(!p){draw();return;}
  if(!valid(state)){$('[data-quote-status]').textContent='Choose arrival and departure to see your stay total.';return;}
  quoteController=new AbortController();$('[data-quote-status]').textContent='Checking your dates and full stay total…';
  try{const result=await api(config,'quote',{property:p.slug,...request(state)},quoteController.signal);if(seq!==quoteSeq||!d.open)return;quote=result;$('[data-quote]').innerHTML=quoteHTML(result);$('[data-quote-status]').textContent='';draw();}catch(e){if(e.name!=='AbortError'&&seq===quoteSeq)$('[data-quote-status]').textContent=e.message;}
 }
 d.addEventListener('click',e=>{
  if(e.target.closest('[data-close]'))d.close();
  const nav=e.target.closest('[data-month]');if(nav&&!nav.disabled){const [y,m]=month.split('-').map(Number);month=date(y,m-1+Number(nav.dataset.month),1).slice(0,7);loadCalendar();}
  const pick=e.target.closest('[data-pick]');if(pick){picking=pick.dataset.pick==='out'&&state.in?'out':'in';draw();}
  const day=e.target.closest('[data-day]');if(day&&!day.disabled){const val=day.dataset.day;if(picking==='in'||!state.in||val<=state.in){if(p&&!nightOpen(val))return;state.in=val;state.out='';picking='out'}else state.out=val;draw();loadQuote();d.querySelector(`[data-day="${val}"]`)?.focus();}
  if(e.target.closest('[data-retry]'))loadCalendar();
  if(e.target===d){const r=d.getBoundingClientRect();if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom)d.close();}
 });
 $('[data-guests]').addEventListener('change',e=>{state.guests=Number(e.target.value);loadQuote()});
 $('[data-continue]').addEventListener('click',()=>{if(p){if(!quote)return;const url=new URL(config.checkout,location.href);Object.entries({property:p.slug,...request(state)}).forEach(([k,v])=>url.searchParams.set(k,v));location.href=url.href}else if(valid(state)){onSearch?.({...state});d.close()}});
 d.addEventListener('keydown',e=>{if(e.key!=='Tab')return;const controls=[...d.querySelectorAll('button:not(:disabled),select,a[href]')].filter(x=>x.getClientRects().length),first=controls[0],last=controls.at(-1);if(e.shiftKey&&document.activeElement===first){e.preventDefault();last.focus()}else if(!e.shiftKey&&document.activeElement===last){e.preventDefault();first.focus()}});
 d.addEventListener('close',()=>{guests.close(false);calendarController?.abort();quoteController?.abort();++calendarSeq;++quoteSeq;d.remove();liveDialog=null;document.body.classList.remove('ssb-modal-open');trigger?.focus({preventScroll:true})});
 document.body.classList.add('ssb-modal-open');d.showModal();loadCalendar();
}
function init(root){if(root.dataset.ssbBound)return;root.dataset.ssbBound='1';let config;try{config=JSON.parse(root.dataset.ssbConfig)}catch{return;}if(config.type==='guest-checkout')return;let state=queryState();
 if(config.type==='related'){
  function render(selected){const others=config.properties.filter(p=>p.slug!==config.property).slice(0,3).map(p=>({...p,url:carryDates(p.url,selected)}));
  root.classList.add('ssb-related');root.innerHTML=`<header class="ssb-related-heading"><h2>Explore other properties</h2><a href="${esc(carryDates(config.suites||'/our-silo-suites/',selected))}">View all properties →</a></header><div class="ssb-grid">${others.map(card).join('')}</div>`;root._ssbState={...selected};}render(state);document.addEventListener('ssb:dates',event=>render(event.detail));return;
 }
 if(config.type==='properties'){root.classList.add('ssb-related','ssb-property-collection');root.innerHTML=`<div class="ssb-grid">${config.properties.map(card).join('')}</div>`;return;}
 if(config.type==='booking'){
  const p=config.properties.find(p=>p.slug===config.property);if(!p){root.innerHTML='<p>Choose a connected property.</p>';return;}
  state.guests=Math.max(1,Math.min(p.capacity||5,Number.isInteger(state.guests)?state.guests:2));let quote=null,seq=0,controller;
  const calendarIcon='<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 2v6m10-6v6M3 11h18"/></svg>';
  root.innerHTML=`<div class="ssb-property-panel"><h3>Book your stay</h3><p>Choose your dates and number of guests.</p><form class="ssb-property-form"><button type="button" data-panel-date="in"><small>Check in</small><span data-panel-in></span>${calendarIcon}</button><button type="button" data-panel-date="out"><small>Check out</small><span data-panel-out></span>${calendarIcon}</button><label><small>Guests</small><select data-panel-guests aria-label="Number of guests">${Array.from({length:p.capacity||5},(_,i)=>`<option value="${i+1}">${i+1} ${i?'guests':'guest'}</option>`).join('')}</select><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="7" r="3"/><path d="M3 21v-3a6 6 0 0 1 12 0v3m1-17a3 3 0 0 1 0 6m2 4a5 5 0 0 1 3 4v3"/></svg></label><button type="submit" data-panel-continue ${p.connected?'':'disabled'}>Check availability →</button></form><p role="status" data-panel-status></p><div data-panel-quote></div><p class="ssb-note">Dates and prices are checked with Hostaway. No payment or reservation is made at this step.</p></div>`;
  const $=selector=>root.querySelector(selector),guests=guestSelect($('[data-panel-guests]'));
  function update(selected=state,result=null){state={...selected};quote=result;root._ssbState={...state};$('[data-panel-continue]').disabled=!p.connected;$('[data-panel-in]').textContent=state.in?label(state.in):'Select date';$('[data-panel-out]').textContent=state.out?label(state.out):'Select date';$('[data-panel-guests]').value=state.guests;guests.sync();$('[data-panel-quote]').innerHTML=quote?quoteHTML(quote):'';$('[data-panel-continue]').textContent=quote?'Review stay →':'Check availability →';document.dispatchEvent(new CustomEvent('ssb:dates',{detail:{...state}}));}
  function pick(trigger,which){++seq;controller?.abort();$('[data-panel-status]').textContent='';openBooking(config,p,state,null,trigger,{picking:which,onUpdate:update});}
  async function check(){const id=++seq;controller?.abort();controller=new AbortController();quote=null;$('[data-panel-quote]').innerHTML='';$('[data-panel-status]').textContent='Checking availability and your full stay total…';$('[data-panel-continue]').disabled=true;
   try{const result=await api(config,'quote',{property:p.slug,...request(state)},controller.signal);if(id!==seq)return false;update(state,result);$('[data-panel-status]').textContent='';return true;}catch(e){if(e.name!=='AbortError'&&id===seq)$('[data-panel-status]').textContent=e.message;return false;}finally{if(id===seq)$('[data-panel-continue]').disabled=!p.connected;}}
  root.querySelectorAll('[data-panel-date]').forEach(button=>{button.disabled=!p.connected;button.onclick=()=>pick(button,button.dataset.panelDate)});
  $('[data-panel-guests]').onchange=()=>{state.guests=Number($('[data-panel-guests]').value);update();if(valid(state)&&p.connected)check();};
  $('form').onsubmit=async event=>{event.preventDefault();if(!p.connected)return;if(!valid(state)){pick($('[data-panel-continue]'),'in');return;}if(!await check())return;const target=new URL(config.checkout,location.href);Object.entries({property:p.slug,...request(state)}).forEach(([k,v])=>target.searchParams.set(k,v));location.href=target.href;};
  update();if(!p.connected)$('[data-panel-status]').textContent=p.reason||'This property is not connected.';else if(valid(state))check();return;
 }
 if(config.type==='checkout'){
  const slug=new URLSearchParams(location.search).get('property');root.innerHTML='<div class="ssb-checkout"><h2>Review your stay</h2><div role="status" data-review-status>Checking availability and price…</div><div data-review></div><p>Online payment and reservations are not enabled yet. No dates have been held.</p><button disabled>Payment unavailable</button><button class="ssb-text" data-recheck>Recheck dates and total</button></div>';
  async function review(){root.querySelector('[data-review-status]').textContent='Checking availability and price…';root.querySelector('[data-review]').innerHTML='';try{const q=await api(config,'quote',{property:slug,...request(state)});root.querySelector('[data-review-status]').textContent=`${q.property_name} · ${label(q.check_in)} – ${label(q.check_out)} · ${q.guests} guests`;root.querySelector('[data-review]').innerHTML=quoteHTML(q)}catch(e){root.querySelector('[data-review-status]').textContent=e.message;}}
  root.querySelector('[data-recheck]').onclick=review;review();return;
 }
 root.innerHTML=`<form class="ssb-search"><button type="button" data-search-date="in">Arrival<br><span data-search-in></span></button><button type="button" data-search-date="out">Departure<br><span data-search-out></span></button><label>Guests<select name="guests">${Array.from({length:5},(_,i)=>`<option value="${i+1}">${i+1}</option>`).join('')}</select></label><button type="submit">Find a stay <svg class="ssb-search-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4.5 4.5"/></svg></button></form><p role="status" data-results-status></p><div class="ssb-grid" data-results></div>`;
 const form=root.querySelector('form'),guests=guestSelect(form.elements.guests);
 let placeholder=null;
 if(config.type!=='search-form'){
  placeholder=document.createElement('div');placeholder.className='ssb-search-placeholder';placeholder.dataset.searchPlaceholder='';
  placeholder.innerHTML='<svg viewBox="0 0 48 48" aria-hidden="true" focusable="false"><circle cx="21" cy="21" r="13"/><path d="m31 31 10 10"/></svg><h3>Search to see available properties</h3><p>Choose your dates and number of guests to get started.</p>';form.after(placeholder);
 }
 function labels(){root._ssbState={...state};root.querySelector('[data-search-in]').textContent=label(state.in);root.querySelector('[data-search-out]').textContent=label(state.out);form.elements.guests.value=state.guests;guests.sync()}labels();let searchSeq=0;
 async function search(){if(!valid(state)){openBooking(config,null,state,selected=>{state=selected;labels();search()});return;}if(config.type==='search-form'){location.href=carryDates(config.suites,state);return;}if(placeholder)placeholder.hidden=true;const seq=++searchSeq;const status=root.querySelector('[data-results-status]'),results=root.querySelector('[data-results]');status.textContent='Finding available suites…';results.innerHTML='';try{const found=await api(config,'availability',request(state));if(seq!==searchSeq)return;const props=config.properties.filter(p=>found.properties[p.slug]?.available);results.innerHTML=props.map(card).join('');status.textContent=props.length?`${props.length} available stays`:'No stays match these dates and guests. Try another search.';
  for(const p of props){try{const q=await api(config,'quote',{property:p.slug,...request(state)});if(seq!==searchSeq)return;const target=root.querySelector(`[data-ssb-card-quote="${p.slug}"]`);target.innerHTML=`<strong>${esc(money(q.total,q.currency))} total</strong><p class="ssb-note">${q.nights} nights · fees and taxes included</p>`}catch(e){if(seq===searchSeq)root.querySelector(`[data-ssb-card-quote="${p.slug}"]`).textContent='Total could not be confirmed. Check availability to retry.';}}
 }catch(e){if(seq===searchSeq)status.textContent=e.message;}}
 form.elements.guests.addEventListener('change',()=>{state.guests=Number(form.elements.guests.value);labels()});
 form.addEventListener('submit',e=>{e.preventDefault();state.guests=Number(form.elements.guests.value);search()});form.querySelectorAll('[data-search-date]').forEach(b=>b.onclick=()=>openBooking(config,null,state,selected=>{state=selected;labels()}));
 root._ssbSearch=selected=>{state=selected;labels();search()};if(valid(state)&&config.type!=='search-form')search();
}
function activeSearch(){const f=document.querySelector('form[data-ss-design-search]');if(!f)return queryState();const values=new FormData(f);return {in:String(values.get('check_in')||''),out:String(values.get('check_out')||''),guests:Number(values.get('guests')||2)}}
function start(){
 document.querySelectorAll('.ssc-collection-link a').forEach(a=>a.href=global.suites||a.href);
 document.querySelectorAll('.ss-quick-all-silos,[data-quick-book="all-silos"]').forEach(el=>{const card=el.closest('.ss-card,.suite-card');if(card)card.remove();else el.remove()});
 document.querySelectorAll('.ss-design a[href*="/entire-silo-suites/"]').forEach(a=>{const row=a.closest('.e-con');if(row&&!row.classList.contains('ss-card'))row.remove()});
 document.querySelectorAll('.ssb-group-contact,.group-inquiry').forEach(el=>el.remove());
 document.querySelectorAll('.sp-property a').forEach(a=>{if(/^Open (?:the area )?map/i.test(a.textContent.trim()))(a.closest('.elementor-widget-button')||a).remove()});
 const path=location.pathname,match=path.match(/silo-suite-([1-4])\/?$/),slug=match?'silo-'+match[1]:/the-dairy-suite\/?$/.test(path)?'dairy':null;
 if(slug&&global.properties){
  document.querySelectorAll('.sp-property').forEach(page=>{if(page.querySelector('[data-ssb-reviews]'))return;const root=document.createElement('section');root.className='ssb-app';root.id='sp-reviews';root.dataset.ssbReviews='';root.dataset.property=slug;root.dataset.api=global.api+'reviews';const location=page.querySelector('#sp-location');if(location)location.before(root);else page.append(root);window.SiloSuitesReviews?.mount(root)});document.querySelectorAll('.sp-preview-form').forEach(form=>{const root=document.createElement('div');root.className='ssb-app';root.dataset.ssbConfig=JSON.stringify({...global,type:'booking',property:slug});form.replaceWith(root)});document.querySelectorAll('.sp-booking .elementor-widget-text-editor').forEach(el=>{if(el.textContent.includes('Design preview'))el.textContent='Live calendar and pricing. Continue to checkout to review your stay.'});}
 if(slug&&global.properties&&!document.querySelector('[data-ssb-related]')){const page=document.querySelector('.sp-property');if(page){const related=document.createElement('section');related.className='ssb-app';related.dataset.ssbRelated='';related.dataset.ssbConfig=JSON.stringify({...global,type:'related',property:slug});page.after(related)}}
 document.querySelectorAll('[data-ssb-config]').forEach(init);
 document.querySelectorAll('[data-ssb-reviews]').forEach(root=>window.SiloSuitesReviews?.mount(root));
 // Elementor design uploads retain native content; enhance only their booking actions.
 document.addEventListener('click',e=>{const button=e.target.closest('[data-ssb-book],[data-quick-book], [class*="ss-quick-"] a');if(!button)return;let slug=button.dataset.ssbBook||button.dataset.quickBook;const match=button.closest('[class*="ss-quick-"]')?.className.match(/ss-quick-(silo-[1-4]|dairy|all-silos)/);slug=slug||match?.[1];const scope=button.closest('[data-ssb-config]'),config=scope?JSON.parse(scope.dataset.ssbConfig):global;const p=config.properties?.find(p=>p.slug===slug);if(!p)return;e.preventDefault();e.stopImmediatePropagation();openBooking(config,p,scope?scope._ssbState||queryState():activeSearch(),null,button)},true);
 document.addEventListener('submit',e=>{const form=e.target.closest('form[data-ss-design-search]');if(!form)return;const data=new FormData(form),state={in:String(data.get('check_in')||''),out:String(data.get('check_out')||''),guests:Number(data.get('guests')||2)};if(!valid(state))return;e.preventDefault();e.stopImmediatePropagation();let target=form.parentElement.querySelector('[data-ssb-config]');if(!target){target=document.createElement('div');target.className='ssb-app';target.dataset.ssbConfig=JSON.stringify({...global,type:'search'});form.after(target);init(target)}target._ssbSearch(state);},true);
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();
