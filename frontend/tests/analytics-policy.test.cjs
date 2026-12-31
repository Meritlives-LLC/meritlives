require('./forms-register.cjs');
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { isProductionAnalyticsHost, selectAnalyticsTag } = require('../lib/analytics-policy.ts');

test('production analytics are restricted to the canonical production host', () => {
  assert.equal(isProductionAnalyticsHost('meritlives.com'), true);
  assert.equal(isProductionAnalyticsHost('MERITLIVES.COM'), true);
  assert.equal(isProductionAnalyticsHost('www.meritlives.com'), false);
  assert.equal(isProductionAnalyticsHost('localhost'), false);
  assert.equal(isProductionAnalyticsHost('staging.meritlives.com'), false);
});

test('GA4 and GTM are mutually exclusive and malformed IDs emit no tag', () => {
  assert.deepEqual(selectAnalyticsTag('', 'G-M2NR7803XF'), { kind: 'ga4', id: 'G-M2NR7803XF' });
  assert.deepEqual(selectAnalyticsTag('GTM-ABC123', 'G-M2NR7803XF'), { kind: 'gtm', id: 'GTM-ABC123' });
  assert.equal(selectAnalyticsTag('', ''), null);
  assert.equal(selectAnalyticsTag('invalid', 'invalid'), null);
});

test('production defaults agree with the permanent www redirect and analytics host', async () => {
  const { readFileSync } = require('node:fs');
  const { parseEnv } = require('node:util');
  const env = parseEnv(readFileSync(require('node:path').join(__dirname, '../.env.production'), 'utf8'));
  const origin = env.NEXT_PUBLIC_SITE_URL;
  assert.equal(origin, 'https://meritlives.com');
  assert.ok(isProductionAnalyticsHost(new URL(origin).hostname));
  const config = (await import('../next.config.mjs')).default;
  const rules = await config.redirects();
  assert.ok(rules.some(rule => rule.permanent && rule.source === '/:path*' &&
    rule.destination === origin + '/:path*' &&
    rule.has?.some(match => match.type === 'host' && match.value === 'www.meritlives.com')));
});
