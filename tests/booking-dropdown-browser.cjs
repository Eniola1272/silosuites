// Isolated browser fixtures only: no WordPress, provider, payment or reservation writes.
const {chromium,webkit}=require(process.env.SILO_PLAYWRIGHT_MODULE||'playwright');
const assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path');
const root=path.resolve(__dirname,'..'),asset=n=>fs.readFileSync(path.join(root,'wordpress/plugins/silosuites-booking/assets',n),'utf8');
const props=[{slug:'silo-1',name:'Silo Suite 1',capacity:4,bedrooms:1,beds:2,connected:true,url:'/silo-suite-1/'}];
const config=type=>({type,property:'silo-1',api:'http://ssb-dropdown.test/api/',checkout:'/checkout/',suites:'/suites/',properties:props});
const widget=type=>`<div class="ssb-app" id="${type}" data-ssb-config='${JSON.stringify(config(type))}'></div>`;
const pageHTML=`<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>
body{margin:0;padding:24px;background:white;font:16px Arial,sans-serif}main{max-width:1100px;margin:auto}#property-shell{width:365px;max-width:100%;height:480px;overflow:auto;border:1px solid #ddd;margin:30px 0}.ssb-property-panel{min-height:510px}
/* Reproduce a theme's later generic native-select border. */
select{border:3px solid #46563e!important}dialog.drawer{width:min(440px,100%);max-height:90dvh;overflow:auto;padding:16px;border:0;margin:auto}dialog.drawer::backdrop{background:#0008}button#outside{margin-top:24px}
</style><style>${asset('booking.css')}</style></head><body><main><h1>Booking dropdown review</h1>${widget('search')}<div id="property-shell">${widget('booking')}</div><button id="outside">Outside control</button><button id="drawer-open">Open phone booking</button><dialog class="drawer" aria-label="Booking form"><button id="drawer-close">Close booking form</button><div id="drawer-slot"></div></dialog></main><script>window.SiloSuitesBooking=${JSON.stringify(config('booking'))};</script><script>${asset('booking.js')}</script><script>
const shell=document.querySelector('#property-shell'),panel=document.querySelector('#booking'),drawer=document.querySelector('.drawer');document.querySelector('#drawer-open').onclick=()=>{document.querySelector('#drawer-slot').append(panel);drawer.showModal()};document.querySelector('#drawer-close').onclick=()=>drawer.close();drawer.addEventListener('close',()=>shell.append(panel));
</script></body></html>`;
const parts=new Intl.DateTimeFormat('en-CA',{timeZone:'America/Denver',year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(new Date()),part=t=>parts.find(p=>p.type===t).value,today=`${part('year')}-${part('month')}-${part('day')}`;
const add=n=>{const d=new Date(today+'T12:00:00Z');d.setUTCDate(d.getUTCDate()+n);return d.toISOString().slice(0,10)};
async function run(engine,name,options){
 const browser=await engine.launch(options),context=await browser.newContext({viewport:{width:1440,height:1000}}),page=await context.newPage(),errors=[],quotes=[];
 page.on('pageerror',e=>errors.push(e.message));
 await page.route('**/*',route=>{
  const u=new URL(route.request().url());if(u.origin!=='http://ssb-dropdown.test')return route.abort();
  if(u.pathname==='/api/calendar'){const start=u.searchParams.get('start'),end=u.searchParams.get('end'),days=[];for(let d=start;d<=end;){days.push({date:d,available:true});const x=new Date(d+'T12:00:00Z');x.setUTCDate(x.getUTCDate()+1);d=x.toISOString().slice(0,10)}return route.fulfill({json:{days}});}
  if(u.pathname==='/api/quote'){quotes.push(Object.fromEntries(u.searchParams));return route.fulfill({json:{currency:'USD',total:123,nights:2,components:[{included:true,deleted:false,title:'Fixture stay',total:123}]}});}
  if(u.pathname==='/api/availability')return route.fulfill({json:{properties:{'silo-1':{available:true}}}});
  return route.fulfill({contentType:'text/html',body:pageHTML});
 });
 try{
  await page.goto('http://ssb-dropdown.test/');const property=page.locator('#booking'),combo=property.getByRole('combobox',{name:'Number of guests'}),search=page.locator('#search').getByRole('combobox');
  assert.equal(await combo.innerText(),'2 guests');assert.equal(await property.locator('select').isVisible(),false);
  await combo.click();let list=page.getByRole('listbox',{name:'Number of guests'});assert.equal(await list.getByRole('option').count(),4);assert.equal(await list.evaluate(el=>getComputedStyle(el).backgroundColor),'rgb(129, 173, 123)');assert.equal(await list.getByRole('option').first().evaluate(el=>getComputedStyle(el).color),'rgb(255, 255, 255)');
  // The sticky/overflow ancestor cannot clip this menu, and this is not a submit.
  assert.equal(await list.evaluate(el=>el.parentElement.tagName),'BODY');await list.getByRole('option',{name:'4 guests',exact:true}).click();assert.equal(await property.locator('select').inputValue(),'4');assert.equal(await combo.innerText(),'4 guests');assert.equal(await property.evaluate(el=>new FormData(el.querySelector('form')).get('guests')),null);assert.equal(quotes.length,0);
  await combo.focus();await page.keyboard.press('ArrowDown');await page.keyboard.press('Home');await page.keyboard.press('ArrowDown');await page.keyboard.press('Escape');assert.equal(await property.locator('select').inputValue(),'4');assert.equal(await combo.getAttribute('aria-expanded'),'false');
  await page.keyboard.press('Enter');await page.keyboard.press('Home');await page.keyboard.press('ArrowDown');await page.keyboard.press('Enter');assert.equal(await property.locator('select').inputValue(),'2');assert.equal(await combo.innerText(),'2 guests');assert.equal(await combo.evaluate(el=>el===document.activeElement),true);
  await page.keyboard.press('Enter');await page.keyboard.press('3');await page.keyboard.press('Tab');assert.equal(await property.locator('select').inputValue(),'3');assert.equal(await combo.getAttribute('aria-expanded'),'false');
  await combo.click();await page.locator('#outside').click();assert.equal(await list.count(),0);assert.equal(await property.locator('select').inputValue(),'3');
  // Search native name/value survives, and its dialog can update the same field.
  await search.click();await page.getByRole('option',{name:'5',exact:true}).click();assert.equal(await page.locator('#search form').evaluate(el=>new FormData(el).get('guests')),'5');
  await page.locator('#search [data-search-date=in]').click();let calendar=page.locator('.ssb-dialog');assert.equal(await calendar.getByRole('combobox').innerText(),'5 guests');await calendar.getByRole('combobox').click();assert.equal(await page.getByRole('listbox').evaluate(el=>el.parentElement.className),'ssb-dialog');await page.keyboard.press('Escape');assert.equal(await calendar.isVisible(),true);await page.keyboard.press('Escape');await calendar.waitFor({state:'detached'});assert.equal(await calendar.count(),0);
  // Live quote callbacks must use the selected capacity and update the panel once.
  await page.goto(`http://ssb-dropdown.test/?check_in=${add(20)}&check_out=${add(22)}&guests=2`);await property.locator('.ssb-quote').waitFor();const before=quotes.length;await combo.click();await page.getByRole('option',{name:'4 guests',exact:true}).click();await page.waitForFunction(()=>document.querySelector('#booking')._ssbState.guests===4);await property.locator('.ssb-quote').waitFor();assert.equal(quotes.length,before+1);assert.equal(quotes.at(-1).guests,'4');
  await property.locator('[data-panel-date=in]').click();calendar=page.locator('.ssb-dialog');await calendar.locator('[data-day]:not(:disabled)').first().waitFor();await calendar.getByRole('combobox').click();await page.getByRole('option',{name:'1 guest',exact:true}).click();await page.waitForFunction(()=>document.querySelector('#booking')._ssbState.guests===1);await page.keyboard.press('Escape');await calendar.waitFor({state:'detached'});assert.equal(await combo.innerText(),'1 guest');
  // White closed field, one outer focus ring, and olive/white list at small widths.
  fs.mkdirSync(path.join(root,'test-results'),{recursive:true});
  for(const width of [1440,768,390,320]){
   await page.setViewportSize({width,height:900});await combo.scrollIntoViewIfNeeded();await combo.click();
   const bounds=await list.boundingBox();assert(bounds.x>=0&&bounds.x+bounds.width<=width+1);assert(bounds.y>=0&&bounds.y+bounds.height<=901);assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
   assert.equal(await combo.evaluate(el=>getComputedStyle(el).borderTopWidth),'0px');assert.equal(await property.locator('.ssb-guest-field').evaluate(el=>getComputedStyle(el).backgroundColor),'rgb(255, 255, 255)');
   if(width===1440||width===390)await page.screenshot({path:path.join(root,`test-results/booking-dropdown-${name}-${width}.png`)});await page.keyboard.press('Escape');
  }
  // In a modal phone drawer the menu stays inside that top-layer dialog.
  await page.locator('#drawer-open').click();await combo.click();assert.equal(await list.evaluate(el=>el.parentElement.className),'drawer');await page.getByRole('option',{name:'3 guests',exact:true}).click();assert.equal(await combo.innerText(),'3 guests');assert(await page.getByRole('dialog',{name:'Booking form'}).isVisible());await combo.click();await page.keyboard.press('Escape');assert(await page.getByRole('dialog',{name:'Booking form'}).isVisible());await page.keyboard.press('Escape');await page.getByRole('dialog',{name:'Booking form'}).waitFor({state:'hidden'});assert.equal(await list.count(),0);assert.equal(await property.locator('select').inputValue(),'3');
  const touch=await browser.newContext({viewport:{width:390,height:844},hasTouch:true,isMobile:name==='chromium'}),phone=await touch.newPage();await phone.route('**/*',r=>r.abort());await phone.setContent(pageHTML);const phoneCombo=phone.locator('#booking').getByRole('combobox');await phoneCombo.tap();await phone.getByRole('option',{name:'3 guests',exact:true}).tap();assert.equal(await phone.locator('#booking select').inputValue(),'3');await phone.locator('#drawer-open').tap();await phoneCombo.tap();await phone.getByRole('option',{name:'4 guests',exact:true}).tap();assert.equal(await phone.locator('#booking select').inputValue(),'4');await touch.close();
  assert.deepEqual(errors,[]);console.log(`PASS ${name}: themed menus, native values/FormData, keyboard/typeahead/Escape/Tab, one quote per change, capacity, calendar/panel continuity, overflow clipping and modal drawer, 1440/768/390/320px. All provider calls simulated.`);
 }finally{await browser.close();}
}
(async()=>{
 await run(chromium,'chromium',{headless:true,executablePath:process.env.SILO_CHROME_EXECUTABLE});
 if(process.env.SILO_TEST_WEBKIT==='1')await run(webkit,'webkit',{headless:true});
})().catch(e=>{console.error(e);process.exitCode=1});
