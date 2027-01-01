const { chromium }=require("@playwright/test");
const assert=require("node:assert/strict");
const origin="http://127.0.0.1:3138";
(async()=>{
 const browser=await chromium.launch({channel:"chrome",headless:true});
 try {
  const links=new Set();
  for(const width of [375,768,1440]){
    const page=await browser.newPage({viewport:{width,height:960},serviceWorkers:"block"});
    await page.route("**/*",r=>[origin,"http://127.0.0.1:3139"].includes(new URL(r.request().url()).origin)?r.continue():r.abort());
    const errors=[];
    page.on("pageerror",e=>errors.push(e.message));
    for(const path of ["/","/about","/services","/products"]){
      const res=await page.goto(origin+path,{waitUntil:"load",timeout:90000});
      await page.getByRole("heading",{level:1}).first().waitFor({state:"visible",timeout:60000});
      await page.evaluate(()=>document.fonts.ready);
      assert.equal(res.status(),200,path);
      assert.ok(await page.title(),path);
      assert.ok(await page.getByRole("heading",{level:1}).count(),path);
      assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),path+" "+width);
      assert.equal(await page.locator("img:not([alt])").count(),0);
      assert.equal(await page.locator("script[src*=googletagmanager]").count(),0);
      for(const href of await page.locator("a[href]").evaluateAll(nodes=>nodes.map(n=>n.href))){
        const u=new URL(href);
        if(u.origin===origin) links.add(u.pathname);
      }
      console.log(width,path);
    }
    assert.deepEqual(errors,[]);
    await page.close();
  }
  const broken=[];
  for(const path of links){
    const response=await fetch(origin+path,{method:"HEAD",redirect:"manual"});
    if(response.status>=400) broken.push([path,response.status]);
  }
  console.log(links.size,"unique internal links");
  assert.deepEqual(broken,[]);
 } finally {await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
