import { corporate } from "../../lib/corporate";
import { origin } from "../../components/Seo";
import { entries, validSlug } from "../../lib/sitemap";

export const dynamic = "force-dynamic";
const escapeXml = (s: string) => s.replaceAll("&","&amp;").replaceAll("<","&lt;").replaceAll(">","&gt;");

export async function GET() {
  if (!origin?.startsWith("https://")) return new Response(null,{status:503});
  const site = await corporate();
  const now = Date.now();
  const urls = new Map<string,string>();
  for (const article of await entries("news", true)) {
    const date = Date.parse(article.published_at || "");
    if (!validSlug(article.slug) || !article.title || !(date <= now && date > now-172800000)) continue;
    urls.set(article.slug,`<url><loc>${origin}/news/${article.slug}</loc><news:news>
<news:publication><news:name>${escapeXml(site.brand)}</news:name><news:language>en</news:language></news:publication>
<news:publication_date>${new Date(date).toISOString()}</news:publication_date>
<news:title>${escapeXml(article.title)}</news:title></news:news></url>`);
    if (urls.size === 1000) break;
  }
  return new Response(`<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">${[...urls.values()].join("")}</urlset>`,
    {headers:{"Content-Type":"application/xml; charset=utf-8","Cache-Control":"public, max-age=300"}});
}
