(() => {
  const toggle=document.querySelector('#ssb-checkout-reveal');
  if(toggle)toggle.addEventListener('change',()=>document.querySelectorAll('[data-ssb-setup-secret]').forEach(input=>{input.type=toggle.checked?'text':'password';}));
})();
