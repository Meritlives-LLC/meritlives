import { cache } from "react";
import defaults from "../../content/corporate.json";

export type Corporate = Omit<typeof defaults, "google" | "bing" | "social"> & {
  google: string | null; bing: string | null; social: typeof defaults.links;
};

export const corporate = cache(async (): Promise<Corporate> => {
  const api = process.env.NEXT_PUBLIC_API_URL;
  if (!api) return defaults;
  try {
    const response = await fetch(api + "/corporate", { cache: "no-store", signal: AbortSignal.timeout(2500) });
    if (!response.ok) return defaults;
    const data = (await response.json()).data;
    if (!data?.brand || !["links","social","navigation","divisions"].every(k =>
      Array.isArray(data[k]) && data[k].every((item: { href: string }) =>
        (k === "social" ? /^https:\/\/[a-z0-9.-]+\//i : /^\/(?![\/\\])/).test(item.href)))) return defaults;
    return { ...defaults, ...data };
  } catch { return defaults; }
});
