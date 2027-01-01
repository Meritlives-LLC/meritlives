type Entry = { status?:string; is_public_approved?: boolean; slug?:string; title?:string; updated_at?:string; published_at?:string };
export function validSlug(slug?:string): slug is string {
  return !!slug && /^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(slug);
}

export async function entries(section:string, recent=false) {
  const api = process.env.NEXT_PUBLIC_API_URL;
  const items: Entry[] = [];
  if (!api) return items;
  for (let page=1; page<=500; page++) {
    const res = await fetch(api+"/"+section+"?per_page=50&page="+page,{
      headers:{Accept:"application/json"}, next:{revalidate:recent?300:3600},signal:AbortSignal.timeout(8000)
    });
    if (!res.ok) throw new Error("Sitemap source unavailable");
    const result = await res.json();
    const rows: Entry[] = result.data;
    const editorial = section === "news" || section === "blog";
    items.push(...rows.filter(row =>
      (row.status === undefined || row.status === "published") &&
      row.is_public_approved !== false &&
      (row.published_at ? Date.parse(row.published_at)<=Date.now() : !editorial)
    ));
    if (!rows.length || page >= (result.meta?.last_page ?? result.last_page ?? 1)) break;
    if (recent && rows.every(row=>Date.parse(row.published_at || "") < Date.now()-172800000)) break;
  }
  return items;
}
