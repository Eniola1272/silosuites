// Reuse the same form in the phone drawer; dates, guests and handlers stay intact.
export function initMobilePropertyBooking(openDialog,closeDialog) {
  const panel=document.getElementById('booking-panel'),dialog=document.getElementById('mobile-booking-dialog');
  const bar=document.querySelector('.mobile-booking'),slot=dialog.querySelector('[data-mobile-booking-slot]');
  const anchor=document.createElement('div');anchor.hidden=true;anchor.setAttribute('aria-hidden','true');anchor.style.gridRow='1';panel.before(anchor);
  let scrollPosition=0;
  const phone=matchMedia('(max-width:800px)');
  function update() {
    const rect=panel.getBoundingClientRect();
    bar.hidden=!phone.matches||dialog.open||(rect.bottom>100&&rect.top<innerHeight-100);
  }
  bar.querySelector('[data-mobile-booking-open]').addEventListener('click',event=>{
    if(!phone.matches)return;
    scrollPosition=scrollY;anchor.style.height=panel.offsetHeight+'px';anchor.hidden=false;
    slot.append(panel);openDialog(dialog,event.currentTarget);update();
  });
  dialog.addEventListener('close',()=>{anchor.after(panel);anchor.hidden=true;if(phone.matches)scrollTo({top:scrollPosition,behavior:'instant'});update();if(phone.matches&&!bar.hidden)bar.querySelector('button').focus({preventScroll:true})});
  phone.addEventListener('change',()=>{if(!phone.matches&&dialog.open)closeDialog(dialog);update()});
  new IntersectionObserver(update,{threshold:[0,.2,.8,1]}).observe(panel);
  addEventListener('scroll',update,{passive:true});addEventListener('resize',update);update();
}
