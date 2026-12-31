/** Keep public CMS images on the application's own storage path eligible for
 * Next's responsive image optimizer. Third-party and signed URLs stay direct. */
export function shouldSkipImageOptimization(source: string): boolean {
  if (source.startsWith("/") && !source.startsWith("//")) return false;

  try {
    const apiOrigin = new URL(process.env.NEXT_PUBLIC_API_URL || "").origin;
    const image = new URL(source);
    return image.origin !== apiOrigin || !image.pathname.startsWith("/storage/") || image.search !== "";
  } catch {
    return true;
  }
}
