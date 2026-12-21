// Actual checkout renderer with the PHP-tested synthetic quote; no provider/payment network.
const {chromium}=require(process.env.SILO_PLAYWRIGHT_MODULE||'playwright');
const fs=require('node:fs'),assert=require('node:assert/strict');
const result=JSON.parse(fs.readFileSync('test-results/checkout-fee-labels.json','utf8'));
const asset=n=>fs.readFileSync('wordpress/plugins/silosuites-booking/assets/'+n,'utf8');
const config={type:'guest-checkout',api:'http://ssb-fee-labels.test/api/'};
const html=`<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>body{margin:0;font:16px Arial,sans-serif}</style><style>${asset('booking.css')}${asset('guest-checkout.css')}</style><div class="ssb-app" data-ssb-config='${JSON.stringify(config)}'></div><script>${asset('guest-checkout.js')}</script>`;
(async()=>{const browser=await chromium.launch({headless:true,executablePath:process.env.SILO_CHROME_EXECUTABLE});try{
 const page=await browser.newPage({viewport:{width:1440,height:1000}}),errors=[];let requests=0;
 page.on('pageerror',e=>errors.push(e.message));
 await page.route('**/*',route=>{
  const url=new URL(route.request().url());if(url.origin!=='http://ssb-fee-labels.test')return route.abort();
  if(url.pathname==='/')return route.fulfill({contentType:'text/html',body:html});
  if(url.pathname==='/api/checkout/boot')return route.fulfill({json:{mode:'test',granted:true,csrf:'synthetic',fixture:{property:'silo-2',property_name:'Silo Suite 2',check_in:'2027-01-14',check_out:'2027-01-16'}}});
  if(url.pathname==='/api/checkout/status')return route.fulfill({json:{mode:'test',state:'empty'}});
  if(url.pathname==='/api/checkout/quote'){
   requests++;const body=route.request().postDataJSON(),ids=body.extras.map(e=>e.id),quote=structuredClone(result.quote);quote.components=quote.components.filter((_,i)=>result.component_fee_ids[i]===null||ids.includes(result.component_fee_ids[i]));quote.total=quote.components.reduce((s,c)=>s+c.total,0);
   return route.fulfill({json:{mode:'test',quote,fees:result.fees}});
  }
  throw new Error('Non-quote operation attempted');
 });
 await page.goto('http://ssb-fee-labels.test/',{waitUntil:'networkidle'});await page.locator('[data-update-extras]').waitFor();
 for(const fee of result.fees){await page.locator(`[data-extra="${fee.id}"]`).check();if(fee.title==='Hot Springs Day pass')await page.locator(`[data-extra-quantity="${fee.id}"]`).fill('10');}
 await page.locator('[data-update-extras]').click();const summary=page.locator('.ssb-co-summary');await summary.getByText('Mini Photography Session',{exact:true}).waitFor();
 for(const title of ['Hot Springs Day pass','Mini Photography Session','Silo Suite Black Coffee Mug','Silo Suites Canvas Tote Bag'])assert(await summary.getByText(title,{exact:true}).isVisible());assert(!/Other fees/.test(await summary.innerText()));assert.match(await summary.innerText(),/1,237\.80/);
 for(const width of [1440,390,320]){await page.setViewportSize({width,height:1000});assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));const amounts=await summary.locator('.ssb-quote>div>span:last-child').evaluateAll(nodes=>nodes.map(n=>n.getBoundingClientRect()));assert(amounts.every(r=>r.right<=width&&r.left>=0));await page.screenshot({path:`test-results/checkout-fee-labels-${width}.png`,fullPage:true});}
 await page.locator('[data-extra="179"]').uncheck();await page.locator('[data-update-extras]').click();await summary.getByText('Silo Suite Black Coffee Mug',{exact:true}).waitFor({state:'detached'});assert(await summary.getByText('Silo Suites Canvas Tote Bag',{exact:true}).isVisible());assert(requests===3);assert.deepEqual(errors,[]);
 console.log('PASS: actual checkout JS displays all four named extras, preserves the verified total, removes deselected extras and fits desktop/390/320px with no provider/payment requests.');
}finally{await browser.close()}})().catch(e=>{console.error(e.stack);process.exitCode=1});
