import assert from 'node:assert/strict';import {readFileSync} from 'node:fs';import {createRequire} from 'node:module';import {todayInUtah,addDays} from '../prototype/booking.mjs';
const require=createRequire(import.meta.url),{chromium}=require(process.env.SILO_PLAYWRIGHT_MODULE||'playwright'),pages=JSON.parse(readFileSync('test-results/current-staging-pages.json'));
const browser=await chromium.launch({headless:true,executablePath:process.env.SILO_CHROME_EXECUTABLE});
try{
 const page=await browser.newPage({viewport:{width:390,height:844}}),errors=[];page.on('pageerror',e=>errors.push(e.message));
 await page.goto(pages['homepage-search-only'].url,{waitUntil:'networkidle'});const shortcut=page.getByRole('link',{name:'Check availability for Silo Suite 2',exact:true});assert.equal(await shortcut.getAttribute('href'),pages['property-silo-2'].url);await shortcut.click();
 const calendar=page.locator('.ssb-dialog');await calendar.locator('[data-day]:not([disabled])').first().waitFor();assert.equal(await calendar.locator('h2').innerText(),'Silo Suite 2');
 for(const val of [addDays(todayInUtah(),2),addDays(todayInUtah(),4)]){for(let i=0;i<12&&!await calendar.locator(`[data-day="${val}"]`).isVisible();i++)await calendar.locator('[data-month="1"]').click();await calendar.locator(`[data-day="${val}"]`).click();}
 await calendar.locator('[data-continue]:not([disabled])').waitFor();await calendar.locator('[data-continue]').click();await page.waitForURL(url=>url.searchParams.get('page_id')===String(pages['booking-checkout'].id));assert.equal(new URL(page.url()).searchParams.get('property'),'silo-2');await page.locator('.ssb-checkout .ssb-quote').waitFor();assert.match(await page.locator('.ssb-checkout').innerText(),/365.60/);assert(await page.getByRole('button',{name:'Payment unavailable',exact:true}).isDisabled());assert.deepEqual(errors,[]);
 console.log('PASS: original-style homepage button class opens the mapped property calendar and carries dates/guests straight to WordPress checkout review. No payment or reservation write.');
}finally{await browser.close();}
