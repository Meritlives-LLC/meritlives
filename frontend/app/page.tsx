import { corporate } from "../lib/corporate";
import { metadataFor } from "../components/Seo";
import Link from "next/link";
import { BigNews, FeaturedStories, MeritlivesWatch } from "../components/HomeSections";
import FeaturedStoriesHero from "../components/FeaturedStoriesHero";
import { combineFeaturedStories } from "../lib/featured-stories";
import { getBlogPosts, getNews } from "../lib/queries";
import EditorialSearch from "../components/EditorialSearch";
import type { BlogPost, NewsItem } from "../types/api";

async function safelyLoad<T>(load: () => Promise<T>): Promise<{ data: T | null; unavailable: boolean }> {
  try {
    return { data: await load(), unavailable: false };
  } catch {
    return { data: null, unavailable: true };
  }
}

// Editorial content is fetched at request time so a local API is not required
// during `next build` and an API outage is visible in the rendered page.
export const dynamic = "force-dynamic";
export const fetchCache = "force-no-store";

export async function generateMetadata() {
  const site = await corporate();
  return metadataFor("/", site.seo_title, site.seo_description);
}

export default async function HomePage() {
  const site = await corporate();
  const [newsResult, featuredNewsResult, blogResult] = await Promise.all([
    safelyLoad(() => getNews("?per_page=7", { cache: "no-store" })),
    safelyLoad(() => getNews("?featured=1&per_page=1", { cache: "no-store" })),
    safelyLoad(() => getBlogPosts("?featured=1&per_page=5", { cache: "no-store" })),
  ]);
  const newsData: NewsItem[] = newsResult.data?.data ?? [];
  const bigNews = featuredNewsResult.data?.data[0] ?? newsData[0] ?? null;
  const gridStories = bigNews ? newsData.filter((story) => story.id !== bigNews.id) : newsData;
  const featuredBlogPosts: BlogPost[] = blogResult.data?.data ?? [];
  const featuredStories = combineFeaturedStories(newsData, featuredBlogPosts);
  const DivisionHeading = featuredStories.length ? "h2" : "h1";
  const editorialUnavailable = newsResult.unavailable || blogResult.unavailable;
  const editorialStatus = editorialUnavailable
    ? "Some stories could not be loaded. Please try again later."
    : featuredStories.length === 0
      ? "No featured stories are available right now."
      : null;

  return (
    <>
      <FeaturedStoriesHero stories={featuredStories} />
      {editorialStatus && (
        <p role="status" className="bg-white px-5 py-3 text-center text-sm text-[#5D6472]">
          {editorialStatus}
        </p>
      )}
      <EditorialSearch />
      <BigNews story={bigNews} />
      <FeaturedStories stories={gridStories} />
      <MeritlivesWatch />
      <section id="divisions" aria-labelledby="division-title" className="ml-container scroll-mt-24 break-words py-16 text-[#111827]">
        <p className="text-xs font-bold uppercase tracking-widest text-[#b9151b]">{site.tagline}</p>
        <DivisionHeading id="division-title" className="mt-4 max-w-3xl text-3xl font-bold sm:text-5xl">{site.headline}</DivisionHeading>
        <p className="mt-5 max-w-3xl leading-7 text-[#596273]">{site.intro}</p>
        <div className="mt-10 grid gap-8 md:grid-cols-3">
          {site.divisions.map((d,i) => <Link key={i} href={d.href} className="border-t-2 border-[#b9151b] pt-4 hover:underline">
            <h3 className="text-xl font-bold">{d.label} <span aria-hidden="true">&rarr;</span></h3>
            <p className="mt-2 leading-7 text-[#596273]">{d.description}</p>
          </Link>)}
        </div>
      </section>
    </>
  );
}
