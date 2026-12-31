// Explicit post-deployment check. Never contact production in the unit suite.
import { get } from "node:http";
const staging = process.argv.includes("--staging");
function localRequest(url) {
  const { host, pathname, search } = new URL(url);
  return new Promise((resolve, reject) => {
    get("http://127.0.0.1:3138" + pathname + search, {
      headers: { host }, signal: AbortSignal.timeout(20000),
    }, res => {
      const chunks = [];
      res.on("data", chunk => chunks.push(chunk));
      res.on("error", reject);
      res.on("end", () => resolve(new Response(Buffer.concat(chunks), {
        status: res.statusCode, headers: res.headers,
      })));
    }).on("error", reject);
  });
}

const origin = "https://meritlives.com";
function check(ok, label) {
  console.log(ok ? "PASS" : "FAIL", label);
  if (!ok) process.exitCode = 1;
}

async function inspect(url, verify) {
  try {
    const response = staging ? await localRequest(url) : await fetch(url, { redirect: "manual", signal: AbortSignal.timeout(20000) });
    await verify(response);
  } catch (error) {
    check(false, url + " " + (error.cause?.code ?? error.message));
  }
}

for (const suffix of ["/", "/news?source=check"]) await inspect("https://www.meritlives.com" + suffix, async response => {
  check([301, 308].includes(response.status) && new URL(response.headers.get("location")).href === origin + suffix,
    "www" + suffix + " permanently redirects to apex (HTTP " + response.status + ")");
  await response.body?.cancel();
});

await inspect(origin + "/", async response => {
  const links = (await response.text()).match(/<link\b[^>]*>/gi) ?? [];
  const canonical = links.filter(link => /\brel=["']canonical["']/i.test(link));
  check(response.status === 200 && canonical.length === 1 &&
    /\bhref=["']https:\/\/meritlives\.com\/?["']/.test(canonical[0]), "single apex homepage canonical");
});

const maps = ["/sitemap.xml", "/news-sitemap.xml"];
await inspect(origin + "/robots.txt", async response => {
  const lines = (await response.text()).split(/\r?\n/).filter(line => /^sitemap:/i.test(line))
    .map(line => line.slice(8).trim());
  check(response.status === 200 && maps.every(path => lines.includes(origin + path)) &&
    lines.every(url => url.startsWith(origin + "/")), "robots advertises both apex sitemaps");
});

for (const path of maps) {
  await inspect(origin + path, async response => {
    const xml = await response.text();
    const urls = Array.from(xml.matchAll(/<loc>(.*?)<\/loc>/gs), match => match[1].trim());
    check(response.status === 200 && /<urlset\b/.test(xml) && xml.includes("</urlset>") &&
      (path === "/news-sitemap.xml" || urls.length > 0) &&
      urls.every(url => url === origin || url.startsWith(origin + "/")),
      path + " uses apex URLs (HTTP " + response.status + ", " + urls.length + " locations)");
  });
}
