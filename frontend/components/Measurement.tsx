"use client";
import Script from "next/script";
import { useEffect, useState } from "react";
import { isProductionAnalyticsHost, selectAnalyticsTag } from "../lib/analytics-policy";

export default function Measurement() {
  const [allowed, setAllowed] = useState(false);
  useEffect(() => {
    if (!isProductionAnalyticsHost(window.location.hostname)) return;
    try { setAllowed(localStorage.getItem("ml-analytics")==="yes"); } catch {}
    const consent = () => setAllowed(true);
    window.addEventListener("meritlives:analytics-granted", consent);
    return () => window.removeEventListener("meritlives:analytics-granted", consent);
  }, []);
  if (!allowed) return null;
  const container = process.env.NEXT_PUBLIC_GTM_ID || "";
  const measurement = process.env.NEXT_PUBLIC_GA4_ID || "";
  if (!isProductionAnalyticsHost(window.location.hostname)) return null;
  const tag = selectAnalyticsTag(container, measurement);
  if (tag?.kind === "gtm") return <>
    <Script id="gtm-start">{'window.dataLayer=window.dataLayer||[];window.dataLayer.push({"gtm.start":Date.now(),event:"gtm.js"});'}</Script>
    <Script src={"https://www.googletagmanager.com/gtm.js?id="+tag.id} />
  </>;
  if (tag?.kind === "ga4") return <>
    <Script src={"https://www.googletagmanager.com/gtag/js?id="+tag.id} />
    <Script id="ga-init">{'window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag("js",new Date());gtag("config","'+tag.id+'");'}</Script>
  </>;
  return null;
}
