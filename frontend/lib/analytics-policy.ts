export type AnalyticsTag = { kind: 'gtm' | 'ga4'; id: string };

export function isProductionAnalyticsHost(hostname: string): boolean {
  return hostname.toLowerCase() === 'meritlives.com';
}

export function selectAnalyticsTag(containerId: string, measurementId: string): AnalyticsTag | null {
  if (/^GTM-[A-Z0-9]+$/.test(containerId)) return { kind: 'gtm', id: containerId };
  if (/^G-[A-Z0-9]+$/.test(measurementId)) return { kind: 'ga4', id: measurementId };
  return null;
}
