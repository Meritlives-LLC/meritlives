// Run only with the repository's disposable about-app and editorial-app fixtures.
const { chromium } = require('@playwright/test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const api='http://127.0.0.1:3187', site='http://127.0.0.1:3188';
const axe = require.resolve('axe-core/axe.min.js');
async function check(page,path,width) {
  await page.setViewportSize({width,height:980});
  const res=await page.goto((path.startsWith('/admin')?api:site)+path,{waitUntil:'load'});
  assert.equal(res.status(),200,path);
  await page.locator('h1').first().waitFor();
  await page.evaluate(()=>document.fonts.ready);
  await page.keyboard.press('Tab');
  const keyboard=await page.evaluate(()=>[document.activeElement.tagName,document.activeElement.matches(':focus-visible')]);
  const overflow=await page.evaluate(()=>document.documentElement.scrollWidth-innerWidth);
  await page.addScriptTag({path:axe});
  const issues=await page.evaluate(async()=> (await axe.run(document,{runOnly:{type:'tag',values:['wcag2a','wcag2aa','wcag21a','wcag21aa']}})).violations.map(v=>[v.id,v.nodes.length,v.nodes.map(n=>n.target.join(' ')).slice(0,8),v.nodes[0].failureSummary?.slice(0,130)]));
  console.log(JSON.stringify({path,width,overflow,keyboard,issues}));
  assert.equal(overflow,0);
}
async function login(page,admin) {
  await page.goto(api+'/admin/login'); console.log('login page',page.url());
  const source=fs.readFileSync('../backend/tests/browser/'+(admin?'about':'editorial')+'-app.php','utf8');
  const fixture=source.match(admin?/Disposable-About-Only-[^']+/:/Disposable-Editor-Only-[^']+/);
  await page.locator('input[type=email]').fill((admin?'about-admin':'editor')+'@example.test');
  await page.locator('[id="data.password"]').fill(fixture[0]);
  await page.getByRole('button',{name:'Sign in',exact:true}).click();
  await page.waitForURL(url=>!url.pathname.includes('login')); console.log('signed in',page.url());
}
(async()=>{
 const browser=await chromium.launch({channel:'chrome',headless:true});
 try{
  const page=await browser.newPage({serviceWorkers:'block',reducedMotion:'reduce'});
  await page.route('**/*',r=>[api,site].includes(new URL(r.request().url()).origin)?r.continue():r.abort());
  page.setDefaultTimeout(90000);
  if(process.argv.includes('--public')){
    for(const w of [375,768,1440])for(const path of ['/','/about','/products','/services','/contact'])await check(page,path,w);
    return;
  }
  await login(page,true);
  if(process.argv.includes('--dashboard')){
    for(const w of [375,768,1440])await check(page,'/admin/seo-manager',w);
    return;
  }
  for(const path of ['/admin/corporate','/admin/seo-manager','/admin/about-page','/admin/products','/admin/services']){
    for(const w of [375,768,1440])await check(page,path,w);
  }
  await page.goto(api+'/admin/seo-manager');
  await page.getByRole('button',{name:'Collect report'}).click();
  await page.getByText('sample query',{exact:true}).first().waitFor();
  await page.goto(api+'/admin/corporate');
  const field=page.locator('[id="data.headline"]');
  const original=await field.inputValue();
  await field.fill('');
  await page.getByRole('button',{name:'Save draft'}).click();
  await page.locator('.fi-fo-field-wrp-error-message').first().waitFor();
  console.log('Validation message shown');
  for(const [name,text] of Object.entries({brand:'Fixture Brand',footer:'Fixture footer text',google:'fixture_google',bing:'fixture_bing',seo_title:'CMS fixture title',seo_description:'CMS fixture description'})){
    await page.locator('[id="data.'+name+'"]').fill(text);
  }
  await page.locator('input[id^="data.navigation."][id$=".label"]').first().fill('Fixture navigation');
  const value='Preview '+Date.now();
  await field.fill(value);
  await page.getByRole('button',{name:'Save draft'}).click();
  await page.getByText('Draft saved',{exact:true}).first().waitFor();
  const read=async()=> (await (await fetch(api+'/api/v1/corporate')).json()).data;
  assert.notEqual((await read()).headline,value);
  await page.getByRole('button',{name:'Preview',exact:true}).click();
  await page.getByText(value,{exact:true}).first().waitFor();
  page.on('dialog',d=>d.accept());
  await page.getByRole('button',{name:'Publish',exact:true}).click();
  await page.getByText('Website published',{exact:true}).first().waitFor();
  const published=await read();
  assert.equal(published.headline,value);
  assert.equal(published.navigation[0].label,'Fixture navigation');
  assert.equal(published.footer,'Fixture footer text');
  assert.equal(published.google,'fixture_google');
  assert.equal(published.bing,'fixture_bing');
  console.log('Confirmed draft isolation and publication',original.length);
  await page.goto(api+'/admin/about-page');
  await page.locator('[id="data.hero_title"]').fill('Private About validation');
  await page.getByRole('button',{name:'Save draft',exact:true}).first().click();
  await page.getByText('Draft saved. The public page is unchanged.',{exact:true}).waitFor();
  await page.getByRole('button',{name:'Preview changes',exact:true}).click();
  await page.getByRole('region',{name:'Unpublished About page preview'}).waitFor();
  assert.notEqual((await (await fetch(api+'/api/v1/pages/about')).json()).data.hero_title,'Private About validation');
  console.log('About preview and draft isolation passed');
  await page.context().clearCookies();
  await login(page,false);
  for(const path of ['corporate','seo-manager','about-page']){
    const res=await page.goto(api+'/admin/'+path);
    assert.equal(res.status(),403,path);
    assert.ok(!(await page.content()).includes(value));
  }
  console.log('Confirmed restricted access');
 }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
