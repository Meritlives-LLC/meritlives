import type { Metadata } from "next";

export const origin = process.env.NEXT_PUBLIC_SITE_URL ? new URL(process.env.NEXT_PUBLIC_SITE_URL).origin : undefined;

function previewImage(image?: string | null) {
  if (!origin || !image) return;
  try {
    const url = new URL(image, origin);
    if (url.protocol==="https:") return url.href;
  } catch { return; }
}

export function metadataFor(path: string, title: string, description?: string | null, image?: string | null): Metadata {
  const preview = previewImage(image);
  const url = origin && origin + path;
  return {
    title: { absolute: title }, description,
    alternates: url ? { canonical: url } : undefined,
    openGraph: { title, description: description || undefined, url, type: path.startsWith("/blog/") ? "article" : "website",
      ...(preview ? { images: [preview] } : {}) },
  };
}

export function Schema({ value }: { value: object }) {
  return <script type="application/ld+json" dangerouslySetInnerHTML={{
    __html: JSON.stringify({ "@context": "https://schema.org", ...value }).replace(/</g, "\\u003c")
  }} />;
}

export function Crumbs({ section, slug, title }: { section: string; slug: string; title: string }) {
  if (!origin) return null;
  return <Schema value={{ "@type": "BreadcrumbList", itemListElement:
    [["Home","/"], [section[0].toUpperCase()+section.slice(1), "/"+section], [title, "/"+section+"/"+encodeURIComponent(slug)]]
      .map(([name,path],i) => ({ "@type":"ListItem",position:i+1,name,item:origin+path })) }} />;
}
