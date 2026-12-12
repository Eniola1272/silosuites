// Fresh local WordPress/Elementor integration. All provider traffic is synthetic.
const {chromium}=require(process.env.SILO_PLAYWRIGHT_MODULE||'playwright');
const fs=require('node:fs'),assert=require('node:assert/strict');
const pages=JSON.parse(fs.readFileSync('test-results/current-staging-pages.json'));
const copy=JSON.parse(fs.readFileSync('shared/client-property-editorial.json'));
const counts={'silo-1':28,'silo-2':26,'silo-3':28,'silo-4':16,dairy:8};
(async()=>{const browser=await chromium.launch({headless:true,executablePath:process.env.SILO_CHROME_EXECUTABLE});try{
 const page=await browser.newPage({viewport:{width:1440,height:1000}}),errors=[];
 page.on('pageerror',e=>errors.push(e.message));await page.route('**/*',r=>new URL(r.request().url()).origin==='http://127.0.0.1:4190'?r.continue():r.abort());
 for(const [slug,count] of Object.entries(counts)){
  await page.goto(pages['property-'+slug].url,{waitUntil:'networkidle'});await page.locator('.ssb-property-form').waitFor();
  assert.equal(await page.locator('.ssc-gallery-image img').count(),5);assert.equal(await page.locator('.ssc-gallery-extras').isVisible(),false);
  assert.equal(await page.locator('.ssc-amenity-columns .elementor-icon-list-item').count(),10);assert.equal(await page.locator('.ssc-amenity-columns svg').count(),10);
  assert.equal(await page.locator('.ssb-related .ssb-card').count(),3);
  assert.match(await page.locator('#ssc-overview').innerText(),/Historical Church|historic Church/);
  if(copy[slug])assert((await page.locator('#ssc-overview').innerText()).includes(copy[slug].description));
  await page.getByRole('link',{name:'Read more',exact:true}).click();const about=page.getByRole('dialog',{name:'The space',exact:true});assert(await about.isVisible());
  if(copy[slug])for(const line of copy[slug].space)assert((await about.innerText()).includes(line));await page.keyboard.press('Escape');
  await page.getByRole('link',{name:'See all amenities',exact:true}).click();const amenity=page.getByRole('dialog',{name:slug==='silo-2'?'Amenities saved in Elementor':'What this place offers',exact:true});assert(await amenity.isVisible());
  if(copy[slug])for(const [group,items] of Object.entries(copy[slug].amenities)){assert((await amenity.innerText()).includes(group));for(const item of items)assert((await amenity.innerText()).replace(/ – /g,' - ').includes(item),slug+': missing '+item);}
  if(slug==='silo-2'){assert.equal(await amenity.locator('h2').evaluate(e=>getComputedStyle(e).color),'rgb(18, 52, 86)');}
  await page.keyboard.press('Escape');await page.getByRole('link',{name:'See all house rules',exact:true}).click();const rules=page.getByRole('dialog',{name:'House rules',exact:true});assert(await rules.isVisible());assert.match(await rules.innerText(),/Check-in: 3 pm/);if(slug==='dairy')assert(!(await rules.innerText()).includes('Children: allowed'));await page.keyboard.press('Escape');
  await page.getByRole('link',{name:'Cancellation policy',exact:true}).click();const terms=page.getByRole('dialog',{name:'Cancellation policy',exact:true});assert.match(await terms.innerText(),/100% refund up to 14 days/);assert.match(await terms.innerText(),/50% refund up to 7 days/);await page.keyboard.press('Escape');
  await page.getByRole('link',{name:'View all photos',exact:true}).click();const gallery=page.getByRole('dialog',{name:'Property photographs',exact:true});assert.equal(await gallery.locator('.ssc-gallery-thumbnails button').count(),count);
  await gallery.locator('.ssc-gallery-thumbnails button').last().click();assert.equal(await gallery.locator('.ssc-gallery-count').innerText(),`${count} of ${count}`);await gallery.locator('.ssc-gallery-stage>img').evaluate(img=>img.decode());assert(await gallery.locator('.ssc-gallery-stage>img').evaluate(img=>img.naturalWidth>0));await page.keyboard.press('ArrowRight');assert.equal(await gallery.locator('.ssc-gallery-count').innerText(),`1 of ${count}`);await page.keyboard.press('Escape');
  if(slug==='dairy'){assert.match(await page.locator('.ssc-property-notice').first().innerText(),/currently under construction/);assert.equal(await page.locator('.ssb-property-form select option').count(),2);}
  await page.setViewportSize({width:390,height:844});assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
  await page.getByRole('link',{name:'View all photos',exact:true}).click();assert(Math.abs((await gallery.boundingBox()).width-390)<1);await page.keyboard.press('Escape');
  await page.locator('#ssc-know').scrollIntoViewIfNeeded();await page.locator('.ssc-mobile-bar button').click();const drawer=page.getByRole('dialog',{name:'Booking form',exact:true});assert(await drawer.isVisible());assert.equal(await drawer.locator('.ssb-property-form').count(),1);assert.equal(await page.locator('.ssb-property-form').count(),1);await page.keyboard.press('Escape');
  await page.screenshot({path:`test-results/content-${slug}-mobile.png`,fullPage:true});await page.setViewportSize({width:1440,height:1000});
 }
 // Native legacy homepage form: route once, preserve state; no duplicated in-place widget.
 await page.goto(pages['homepage-native-search'].url,{waitUntil:'networkidle'});assert.equal(await page.locator('form').count(),1);
 const parts=new Intl.DateTimeFormat('en-CA',{timeZone:'America/Denver',year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(new Date()),part=t=>parts.find(p=>p.type===t).value,today=`${part('year')}-${part('month')}-${part('day')}`;
 const add=n=>{const d=new Date(today+'T12:00:00Z');d.setUTCDate(d.getUTCDate()+n);return d.toISOString().slice(0,10)};
 await page.locator('form').evaluate((f,s)=>{f.elements.check_in.value=s.in;f.elements.check_out.value=s.out;f.elements.guests.value='3'}, {in:add(2),out:add(4)});
 await page.locator('form [type=submit]').click();await page.waitForURL(u=>u.searchParams.get('page_id')===String(pages['booking-search'].id));assert.equal(new URL(page.url()).searchParams.get('guests'),'3');assert.equal(new URL(page.url()).searchParams.get('check_in'),add(2));assert.equal(await page.locator('.ssb-search').count(),1);await page.locator('[data-results] .ssb-card').first().waitFor();assert.equal(await page.locator('[data-results] .ssb-card').count(),4);
 // Elementor editing: native popup headings and additional photos remain in the canvas.
 await page.goto('http://127.0.0.1:4190/wp-login.php');await page.locator('#user_login').fill('templateqa');await page.locator('#user_pass').fill(fs.readFileSync('/private/tmp/ss-dec12-qa/admin-password','utf8').trim());await page.locator('#wp-submit').click();await page.waitForURL(/wp-admin/);
 await page.goto(`http://127.0.0.1:4190/wp-admin/post.php?post=${pages['property-silo-3'].id}&action=elementor`,{waitUntil:'domcontentloaded'});
 const frame=page.frameLocator('#elementor-preview-iframe');await frame.locator('#ssc-popup-rules h2').waitFor({timeout:60000});await page.locator('#elementor-loading').waitFor({state:'hidden',timeout:60000});assert(await frame.locator('.ssc-gallery-extras').isVisible());assert.equal(await frame.locator('.ssc-dialog').count(),0);
 await frame.locator('#ssc-popup-rules h2').click();const title=page.locator('textarea[data-setting="title"]');await title.waitFor();assert.equal(await title.inputValue(),'House rules');await title.fill('Editable house rules');await title.dispatchEvent('input');await frame.locator('#ssc-popup-rules h2').filter({hasText:'Editable house rules'}).waitFor();await title.fill('House rules');await title.dispatchEvent('input');
 assert.deepEqual(errors,[]);console.log('PASS: all five actual Elementor property pages, descriptions/space/rules/cancellation/amenity dialogs, 106 usable gallery photos, ten outline previews each, edited popup style, phone full-screen galleries and single-form drawers, native editor controls, native homepage→results routing with one search and preserved guests/dates. No real provider writes.');
}finally{await browser.close()}})().catch(e=>{console.error(e.stack);process.exitCode=1});
