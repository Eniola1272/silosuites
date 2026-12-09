(function(){
 function start(){
  if(document.body.classList.contains('elementor-editor-active')||window.elementorFrontend?.isEditMode())return;
  document.querySelectorAll('.shc-home-cards .shc-diagonal-icon .elementor-button-content-wrapper').forEach(wrap=>{
   if(wrap.querySelector('.shc-arrow-up-right'))return;
   const svg=document.createElementNS('http://www.w3.org/2000/svg','svg'),path=document.createElementNS('http://www.w3.org/2000/svg','path');
   svg.setAttribute('class','shc-arrow-up-right');svg.setAttribute('viewBox','0 0 24 24');svg.setAttribute('aria-hidden','true');svg.setAttribute('focusable','false');path.setAttribute('d','M6 18 18 6M6 6h12v12');svg.append(path);wrap.append(svg);wrap.classList.add('shc-has-svg');
  });
  const properties=window.SiloSuitesBooking?.properties;
  if(!Array.isArray(properties))return;
  document.querySelectorAll('.shc-home-cards .shc-card').forEach(card=>{
   const slug=card.className.match(/\bshc-card-(silo-[1-4]|dairy)\b/)?.[1],property=properties.find(p=>p.slug===slug);
   if(!property)return;
   const original=slug==='dairy'?'/the-dairy-suite/':'/silo-suite-'+slug.at(-1)+'/';
   card.querySelectorAll('.shc-photo a,.shc-view a').forEach(link=>{
    try{
     const current=new URL(link.href,location.href),target=new URL(property.url,location.href);
     // Respect client-edited destinations. Only route the template's default links.
     if(current.pathname!==original||!['silosuites.com','www.silosuites.com',location.hostname].includes(current.hostname)||!['http:','https:'].includes(target.protocol)||target.username||target.password)return;
     link.href=target.href;
    }catch{}
   });
  });
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();
