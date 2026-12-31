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
