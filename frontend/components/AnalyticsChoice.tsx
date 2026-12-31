"use client";
import { useEffect, useState } from "react";
import { isProductionAnalyticsHost, selectAnalyticsTag } from "../lib/analytics-policy";

export default function AnalyticsChoice() {
  const [allowed,setAllowed] = useState(false);
  const [productionHost,setProductionHost] = useState(false);
  useEffect(()=>{
    if (!isProductionAnalyticsHost(window.location.hostname)) return;
    setProductionHost(true);
    try { setAllowed(localStorage.getItem("ml-analytics")==="yes"); } catch {}
  },[]);
  const tag = selectAnalyticsTag(process.env.NEXT_PUBLIC_GTM_ID || "", process.env.NEXT_PUBLIC_GA4_ID || "");
  if (!productionHost || !tag) return null;
  function toggle(){
    try { localStorage.setItem("ml-analytics",allowed?"no":"yes"); } catch {}
    if (allowed) return location.reload();
    window.dispatchEvent(new Event("meritlives:analytics-granted"));
    setAllowed(true);
  }
  return <div className="p-4 text-center text-sm">
    Optional Google Analytics helps us understand how visitors use this website.{" "}
    <button type="button" className="underline" onClick={toggle}>{allowed?"Turn off analytics":"Allow analytics"}</button>
  </div>;
}
