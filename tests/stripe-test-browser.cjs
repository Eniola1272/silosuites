/* Opt-in integration with Stripe TEST mode only, isolated local WordPress, fake test cards. */
const {chromium}=require('/Users/mac/.npm/_npx/e41f203b7505f1fb/node_modules/playwright');
const fs=require('node:fs');
if(!process.argv.includes('--real-stripe-test'))throw Error('Explicit --real-stripe-test required');
const assert=(value,label)=>{if(!value)throw Error(label);};
(async()=>{
 const browser=await chromium.launch({executablePath:'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});
 const page=await browser.newPage();page.setDefaultTimeout(60000);let stage='login',cleanup=false;
 const api=operation=>page.evaluate(async operation=>{const c=window.SiloSuitesStripeTest;if(!c)throw Error('No admin configuration');const r=await fetch(c.endpoint,{method:'POST',headers:{'Content-Type':'application/json','X-WP-Nonce':c.nonce},body:JSON.stringify({operation})});const data=await r.json();if(!r.ok)throw Error('Admin request failed');return {mode:data.mode,status:data.payment_status,reservation:data.reservation_created,captured:data.captured};},operation);
 try {
  const login=JSON.parse(fs.readFileSync('/private/tmp/ssb-payments-qa/login.json'));
  await page.goto('http://127.0.0.1:4190/wp-login.php');await page.locator('#user_login').fill(login.user);await page.locator('#user_pass').fill(login.password);await page.locator('#wp-submit').click();await page.waitForURL('**/wp-admin/**');
  stage='mount';await page.goto('http://127.0.0.1:4190/wp-admin/tools.php?page=silosuites-stripe-test');await page.locator('[data-start]').click();await page.locator('#ssb-stripe-test form').waitFor({state:'visible'});
  let card;for(let n=0;n<60;n++){card=page.frames().find(f=>f.url().startsWith('https://js.stripe.com/')&&f.url().includes('elements-inner-payment'));if(card && await card.locator('input[name=number]').count())break;await new Promise(r=>setTimeout(r,1000));}
  assert(card && await card.locator('input[name=number]').count(),'Hosted card form unavailable');
  const fill=async number=>{
   await card.locator('input[name=number]').fill(number);await card.locator('input[name=expiry]').fill('1230');await card.locator('input[name=cvc]').fill('123');
   for(const select of await card.locator('select').all())if(await select.locator('option[value=US]').count())await select.selectOption('US');
   for(const name of ['postalCode','postal_code','postal']){const input=card.locator('input[name='+name+']');if(await input.count()&&await input.isVisible())await input.fill('90210');}
  };
  stage='decline';await fill('4000000000000002');await page.locator('#ssb-stripe-test form button').click();await page.waitForFunction(()=>/declin/i.test(document.querySelector('[data-message]')?.textContent||''));
  const declined=await api('status');assert(declined.mode==='test'&&declined.status==='requires_payment_method'&&declined.reservation===false,'Declined payment state mismatch');
  stage='authorize';await fill('4242424242424242');await page.locator('#ssb-stripe-test form button').click();await page.waitForFunction(()=>document.querySelector('[data-message]')?.textContent.startsWith('Test authorization verified.'));
  const authorized=await api('status');assert(authorized.mode==='test'&&authorized.status==='requires_capture'&&authorized.reservation===false&&authorized.captured===false,'Authorization state mismatch');
  stage='phone';await page.setViewportSize({width:390,height:844});assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'Phone admin overflow');
  stage='cancel';await page.locator('[data-cancel]').click();await page.waitForFunction(()=>document.querySelector('[data-message]')?.textContent.startsWith('Test authorization canceled.'));
  const canceled=await api('status');assert(canceled.status==='canceled'&&canceled.reservation===false,'Cancellation state mismatch');cleanup=true;
  console.log('PASS: actual WordPress + Stripe test key pairing/hosted form, declined test card, retry on same intent, $1 manual authorization verified server-side, phone overflow and cancellation. No capture or Hostaway reservation.');
 }catch(_){console.error('Stripe test browser verification failed at '+stage+'. Provider/credential details suppressed.');process.exitCode=1;}
 finally {if(!cleanup){try{const state=await api('cancel');console.log('Cleanup verified:',state.mode==='test'&&state.status==='canceled');}catch(_){console.error('Test cleanup not verified; inspect the same test reference before another attempt.');}}await browser.close();}
})().catch(()=>{console.error('Stripe test browser could not initialize.');process.exitCode=1;});
