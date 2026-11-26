import { propertyIcon } from './property-icons.mjs';

export function initPropertyGallery(suite,photos,openDialog,closeDialog) {
  const dialog=document.getElementById('lightbox-dialog');
  dialog.innerHTML=`<header class="dialog-header"><div class="gallery-heading"><h2 id="lightbox-title"></h2><span id="gallery-counter" role="status" aria-live="polite"></span></div><button type="button" class="close-button" aria-label="Close gallery">×</button></header><div class="gallery-stage"><img id="lightbox-image" alt=""><div class="lightbox-nav"><button type="button" data-gallery-step="-1" aria-label="Previous photograph">${propertyIcon('chevron')}</button><button type="button" data-gallery-step="1" aria-label="Next photograph">${propertyIcon('chevron')}</button></div></div><div class="gallery-thumbnails" aria-label="Choose a photograph"></div>`;
  dialog.querySelector('h2').textContent=suite.name;
  const image=dialog.querySelector('#lightbox-image'),thumbs=dialog.querySelector('.gallery-thumbnails');
  let index=0,touchStart=null;
  const buttons=photos.map((file,i)=>{
    const button=document.createElement('button');button.type='button';button.dataset.galleryThumb=i;button.setAttribute('aria-label',`Show photograph ${i+1}`);
    const thumb=new Image();thumb.src='assets/'+file;thumb.alt='';thumb.width=100;thumb.height=72;button.append(thumb);thumbs.append(button);
    button.addEventListener('click',()=>show(i));return button;
  });
  function show(next) {
    index=(next+photos.length)%photos.length;
    image.src='assets/'+photos[index];image.alt=`${suite.name}, photograph ${index+1}`;
    dialog.querySelector('#gallery-counter').textContent=`${index+1} of ${photos.length}`;
    buttons.forEach((button,i)=>button.setAttribute('aria-pressed',String(i===index)));
    const selected=buttons[index];thumbs.scrollTo({left:Math.max(0,selected.offsetLeft-thumbs.offsetLeft-(thumbs.clientWidth-selected.offsetWidth)/2),behavior:'instant'});
  }
  document.querySelectorAll('[data-gallery]').forEach(button=>button.addEventListener('click',()=>{show(Number(button.dataset.gallery));openDialog(dialog,button)}));
  dialog.querySelector('.close-button').addEventListener('click',()=>closeDialog(dialog));
  dialog.querySelectorAll('[data-gallery-step]').forEach(button=>button.addEventListener('click',()=>show(index+Number(button.dataset.galleryStep))));
  dialog.addEventListener('keydown',event=>{if(['ArrowLeft','ArrowRight'].includes(event.key)){event.preventDefault();show(index+(event.key==='ArrowRight'?1:-1))}});
  image.addEventListener('touchstart',event=>{const t=event.touches[0];touchStart={x:t.clientX,y:t.clientY}},{passive:true});
  image.addEventListener('touchend',event=>{if(!touchStart)return;const t=event.changedTouches[0],dx=t.clientX-touchStart.x,dy=t.clientY-touchStart.y;if(Math.abs(dx)>50&&Math.abs(dx)>Math.abs(dy)*1.5)show(index+(dx<0?1:-1));touchStart=null},{passive:true});
}
