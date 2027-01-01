import { corporate } from "../lib/corporate";
import { Schema, origin } from "../components/Seo";
import Measurement from "../components/Measurement";
import type { Metadata } from "next";
import localFont from "next/font/local";
import "./globals.css";
import SiteHeader from "../components/SiteHeader";
import SiteFooter from "../components/SiteFooter";

const inter = localFont({ src: "./fonts/inter-latin.woff2", weight: "100 900", variable: "--font-inter", display: "swap" });
const spaceGrotesk = localFont({ src: "./fonts/space-grotesk-latin.woff2", weight: "300 700", variable: "--font-grotesk", display: "swap" });

export async function generateMetadata(): Promise<Metadata> {
  const site = await corporate();
  return {
  verification: { google: site.google || undefined, other: site.bing ? { "msvalidate.01":site.bing } : {} },
  title: { default: site.brand, template: "%s | " + site.brand },
  description: site.seo_description,
  ...(process.env.NEXT_PUBLIC_SITE_URL ? { metadataBase: new URL(process.env.NEXT_PUBLIC_SITE_URL) } : {}),
};

}
export default async function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) {
  const site = await corporate();
  return (
    <html lang="en">
      <body className={`${inter.variable} ${spaceGrotesk.variable}`}>
        <SiteHeader additions={site.navigation} />
        <Schema value={{ "@type":"Organization", name:site.brand, url:origin, slogan:site.tagline, sameAs:site.social.map(x=>x.href) }} />
        <Measurement />
        <div className="ml-public-content">{children}</div>
        <SiteFooter site={site} />
      </body>
    </html>
  );
}
