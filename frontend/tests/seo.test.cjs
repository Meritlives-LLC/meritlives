const {test}=require("node:test");
const assert=require("node:assert/strict");
process.env.NEXT_PUBLIC_SITE_URL="https://example.org";
process.env.NEXT_PUBLIC_API_URL="http://localhost/api";
const sitemap=require("../app/sitemap").default;
const {GET}=require("../app/news-sitemap.xml/route");

test("published pagination, URL deduplication and news age window",async()=>{
  const row={slug:"hello",title:"A & <B>",published_at:new Date().toISOString()};
  global.fetch=async url=>{
    if(url.endsWith("/corporate")) return Response.json({});
    assert.match(url,/per_page=50/);
    return Response.json({data:url.endsWith("page=2")?[{...row,slug:"second"}]:
      [row,row,{...row,status:"draft",slug:"draft"},{...row,is_public_approved:false,slug:"private"},{...row,published_at:null,slug:"undated"},{...row,slug:"../bad"},{...row,slug:"old",published_at:"2020-01-01"},{...row,slug:"future",published_at:"2100-01-01"}],meta:{last_page:2}});
  };
  const paths=(await sitemap()).map(i=>i.url);
  assert.equal(paths.length,new Set(paths).size);
  assert.ok(paths.includes("https://example.org/blog/second"));
  assert.ok(paths.includes("https://example.org/products/skillhub"));
  assert.ok(!paths.some(p=>/\/(admin|draft|private|future)(\/|$)|\/(blog|news)\/undated$/.test(p)));
  const xml=await (await GET()).text();
  assert.equal(xml.match(/<url>/g).length,2);
  assert.match(xml,/A &amp; &lt;B&gt;/);
  assert.doesNotMatch(xml,/old|bad|future/);
});
