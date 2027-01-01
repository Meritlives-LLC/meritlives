import { featuredServices, otherServices } from "../lib/service-catalogue";
import { productCatalogue } from "../lib/product-catalogue";
import type { MetadataRoute } from "next";
import { entries, validSlug } from "../lib/sitemap";
import { origin } from "../components/Seo";

export const dynamic = "force-dynamic";

export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  if (!origin?.startsWith("https://")) return [];
  const paths = ["", "/about", "/about/story", "/about/team", "/products", "/services",
    "/news", "/blog", "/watch", "/contact", "/terms", "/privacy", "/cookies",
    ...productCatalogue.map(p=>"/products/"+p.slug), ...[...featuredServices,...otherServices].map(s=>s.href)];
  const pages: MetadataRoute.Sitemap = paths.map(path=>({url:origin+path}));
  const seen = new Set(pages.map(p=>p.url));
  for (const section of ["news","blog","products","services"]) {
    for (const item of await entries(section)) {
      if (!validSlug(item.slug)) continue;
      if (section==="services" && [...featuredServices,...otherServices].some(s=>s.slug===item.slug)) continue;
      const url = origin+"/"+section+"/"+item.slug;
      if (seen.has(url)) continue;
      seen.add(url);
      const date = Date.parse(item.updated_at || item.published_at || "");
      pages.push({url,...(Number.isFinite(date)?{lastModified:new Date(date)}:{})});
    }
  }
  return pages;
}
