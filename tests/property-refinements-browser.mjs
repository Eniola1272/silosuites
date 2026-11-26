import assert from 'node:assert/strict';
import {createRequire} from 'node:module';
import {todayInUtah,addDays} from '../prototype/booking.mjs';
const require=createRequire(import.meta.url),{chromium}=require(process.env.SILO_PLAYWRIGHT_MODULE||'playwright');
const base=process.env.SILO_NETLIFY_QA_URL||'http://127.0.0.1:4174';
const browser=await chromium.launch({headless:true,executablePath:process.env.SILO_CHROME_EXECUTABLE});
try {
 const page=await browser.newPage({viewport:{width:1440,height:1000}}),errors=[];page.on('pageerror',e=>errors.push(e.message));
 await page.goto(base+'/suite.html?id=silo-2',{waitUntil:'networkidle'});
 assert.equal(await page.locator('#amenities .stay-amenities li').count(),10);
 assert.equal(await page.locator('#amenities .stay-amenities li>.property-icon').count(),10);
 assert(!/✓/.test(await page.locator('#amenities').innerText()));
 assert.equal(await page.locator('.sleep-grid figure').count(),2);
 assert.equal(await page.locator('.sleep-photo-label').count(),2);
 assert.equal(await page.locator('.sleep-grid figcaption p').count(),4);
 assert.match(await page.locator('.sleep-arrangements').innerText(),/1 King, 1 Queen, 1 Twin bed/);
 await page.locator('#amenities').screenshot({path:'test-results/refined-amenities-desktop.png'});
 await page.locator('#sleep').screenshot({path:'test-results/refined-sleep-desktop.png'});
 await page.getByRole('button',{name:/See all amenities/}).click();assert.equal(await page.locator('#amenities-dialog li').count(),14);assert.equal(await page.locator('#amenities-dialog li>.property-icon').count(),14);await page.keyboard.press('Escape');
 await page.locator('#about-stay').scrollIntoViewIfNeeded();await page.waitForTimeout(200);
 assert.equal(await page.locator('#booking-panel').evaluate(el=>getComputedStyle(el).position),'sticky');
 const panel=await page.locator('#booking-panel').boundingBox();assert(panel.x>800&&panel.y>=0&&panel.y+panel.height<=1000);
 await page.locator('#booking-panel').screenshot({path:'test-results/refined-booking-desktop.png'});
 for(const field of await page.locator('#booking-panel .search-date').all())assert(await field.evaluate(el=>{const range=document.createRange();range.selectNodeContents(el.querySelector('[data-date-label]'));return range.getBoundingClientRect().right+3<=el.querySelector('svg').getBoundingClientRect().left}),'date text clears its calendar icon');
 for(const width of [390,320]) {
  await page.setViewportSize({width,height:844});await page.goto(base+'/suite.html?id=silo-2',{waitUntil:'networkidle'});
  await page.locator('#sleep').scrollIntoViewIfNeeded();
  assert.equal(await page.locator('.sleep-grid').evaluate(el=>getComputedStyle(el).gridTemplateColumns.split(' ').length),1);
  await page.locator('[data-mobile-booking-open]').waitFor({state:'visible'});await page.locator('[data-mobile-booking-open]').click();
  const drawer=page.locator('#mobile-booking-dialog');assert(await drawer.isVisible());assert.equal(await page.locator('[data-property-search]').count(),1);
  assert.equal(await drawer.locator('#booking-panel').count(),1);await drawer.locator('[data-guests]').selectOption('3');
  await drawer.locator('[data-date-open="in"]').click();const calendar=page.locator('#date-dialog');
  for(const day of [addDays(todayInUtah(),2),addDays(todayInUtah(),5)]) {for(let i=0;i<12&&!await calendar.locator(`[data-day="${day}"]`).isVisible();i++)await calendar.locator('[data-month="1"]').click();await calendar.locator(`[data-day="${day}"]`).click();}
  await page.locator('#apply-dates').click();assert(await drawer.isVisible());assert.equal(await drawer.locator('[data-guests]').inputValue(),'3');
  if(width===390)await drawer.screenshot({path:'test-results/refined-booking-mobile.png'});
  await drawer.getByRole('button',{name:'Close booking form',exact:true}).click();await drawer.waitFor({state:'hidden'});
  await page.locator('.stay-layout>#booking-panel').waitFor({state:'attached'});assert.equal(await page.locator('.stay-layout>#booking-panel').count(),1);assert.equal(await page.locator('#booking-panel [data-guests]').inputValue(),'3');
  assert(await page.locator('[data-mobile-booking-open]').evaluate(el=>document.activeElement===el));
  await page.locator('[data-mobile-booking-open]').click();await drawer.locator('[type=submit]').click();assert(await page.locator('#review-dialog').isVisible());await page.keyboard.press('Escape');assert(await drawer.isVisible());await page.keyboard.press('Escape');await drawer.waitFor({state:'hidden'});
  await page.getByRole('button',{name:'View all photos',exact:true}).click();const gallery=page.locator('#lightbox-dialog');
  assert.equal(Math.round((await gallery.boundingBox()).width),width);assert.equal(Math.round((await gallery.boundingBox()).height),844);
  assert.equal(await gallery.locator('[data-gallery-thumb]').count(),7);assert.equal(await gallery.locator('#gallery-counter').innerText(),'1 of 7');
  await gallery.getByRole('button',{name:'Next photograph',exact:true}).click();assert.equal(await gallery.locator('#gallery-counter').innerText(),'2 of 7');
  await gallery.getByRole('button',{name:'Show photograph 6',exact:true}).click();assert.equal(await gallery.locator('#gallery-counter').innerText(),'6 of 7');
  assert.match(await gallery.locator('#lightbox-image').getAttribute('src'),/The-Silo-Suites-13.jpg/);
  await page.keyboard.press('ArrowRight');assert.equal(await gallery.locator('#gallery-counter').innerText(),'7 of 7');
  await gallery.locator('#lightbox-image').evaluate(el=>{const start=new Touch({identifier:1,target:el,clientX:240,clientY:250}),end=new Touch({identifier:1,target:el,clientX:100,clientY:255});el.dispatchEvent(new TouchEvent('touchstart',{touches:[start]}));el.dispatchEvent(new TouchEvent('touchend',{changedTouches:[end]}))});assert.equal(await gallery.locator('#gallery-counter').innerText(),'1 of 7');
  if(width===390)await page.screenshot({path:'test-results/refined-gallery-mobile.png'});
  assert(await gallery.evaluate(el=>el.scrollWidth<=el.clientWidth));await page.keyboard.press('Escape');await gallery.waitFor({state:'hidden'});
  assert(await page.getByRole('button',{name:'View all photos',exact:true}).evaluate(el=>document.activeElement===el));
  assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
 }
 // Resizing closes the phone drawer and returns the one shared form to its desktop column.
 await page.locator('#sleep').scrollIntoViewIfNeeded();await page.locator('[data-mobile-booking-open]').click();await page.setViewportSize({width:1440,height:1000});await page.locator('#mobile-booking-dialog').waitFor({state:'hidden'});await page.locator('.stay-layout>#booking-panel').waitFor({state:'attached'});assert.equal(await page.locator('.stay-layout>#booking-panel').count(),1);
 assert.deepEqual(errors,[]);console.log('PASS: ten icon amenities/full fourteen-item popup; sourced sleeping cards; desktop sticky booking; 390/320px drawer/date/guest/review continuity and focus; full-screen gallery thumbnails/arrows/swipe; resize restoration; no overflow or runtime errors.');
} finally {await browser.close();}
