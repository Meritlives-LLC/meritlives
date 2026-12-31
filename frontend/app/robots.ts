import { corporate } from "../lib/corporate";
import type { MetadataRoute } from "next";

export const dynamic = "force-dynamic";
export default async function robots(): Promise<MetadataRoute.Robots> {
  const site = await corporate();
  const base = process.env.NEXT_PUBLIC_SITE_URL;
  return {
    rules: { userAgent: "*", allow: "/", disallow: site.exclude_search ? ["/search"] : [] },
    ...(base ? { sitemap: [`${new URL(base).origin}/sitemap.xml`, new URL(base).origin + "/news-sitemap.xml"] } : {}),
  };
}
