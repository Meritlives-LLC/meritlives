require('./forms-register.cjs');
const { test } = require('node:test');
const assert = require('node:assert/strict');
const Module = require('node:module');
const React = require('react');
const { JSDOM } = require('jsdom');

const load = Module._load;
Module._load = function (name, parent, main) {
  if (name === 'next/script') return { __esModule: true, default: props => {
    const { jsx, children, ...attributes } = props;
    return React.createElement('script', attributes, children);
  } };
  return load.call(this, name, parent, main);
};
process.env.NEXT_PUBLIC_GA4_ID = 'G-M2NR7803XF';
delete process.env.NEXT_PUBLIC_GTM_ID;
const Measurement = require('../components/Measurement.tsx').default;
const AnalyticsChoice = require('../components/AnalyticsChoice.tsx').default;
Module._load = load;

async function mountAt(url, consent = null) {
  const dom = new JSDOM('<!doctype html><html><body><div id="root"></div></body></html>', { url });
  global.window = dom.window;
  global.document = dom.window.document;
  global.Event = dom.window.Event;
  global.localStorage = dom.window.localStorage;
  global.location = dom.window.location;
  global.IS_REACT_ACT_ENVIRONMENT = true;
  Object.defineProperty(global, 'navigator', { configurable: true, value: dom.window.navigator });
  if (consent) dom.window.localStorage.setItem('ml-analytics', consent);
  const { createRoot } = require('react-dom/client');
  const root = createRoot(dom.window.document.getElementById('root'));
  await React.act(async () => root.render(React.createElement(React.Fragment, null,
    React.createElement(Measurement), React.createElement(AnalyticsChoice))));
  return { dom, root };
}

async function cleanup({ dom, root }) {
  await React.act(async () => root.unmount());
  dom.window.close();
  delete global.window;
  delete global.document;
  delete global.Event;
  delete global.localStorage;
  delete global.location;
  delete global.IS_REACT_ACT_ENVIRONMENT;
  delete global.navigator;
}

test('local development never displays analytics consent or loads a production tag', async () => {
  const mounted = await mountAt('http://127.0.0.1:3188', 'yes');
  try {
    assert.equal(mounted.dom.window.document.querySelector('button'), null);
    assert.equal(mounted.dom.window.document.querySelectorAll('script[src*="googletagmanager"]').length, 0);
  } finally { await cleanup(mounted); }
});

test('production consent loads exactly one GA4 tag after opt-in', async () => {
  const mounted = await mountAt('https://meritlives.com');
  try {
    const document = mounted.dom.window.document;
    const allow = document.querySelector('button');
    assert.ok(allow);
    assert.match(allow.textContent, /Allow analytics/);
    assert.equal(document.querySelectorAll('script[src*="googletagmanager"]').length, 0);
    await React.act(async () => allow.click());
    assert.equal(mounted.dom.window.localStorage.getItem('ml-analytics'), 'yes');
    assert.match(document.querySelector('button').textContent, /Turn off analytics/);
    assert.equal(document.querySelectorAll('script[src*="googletagmanager.com/gtag/js"]').length, 1);
    assert.equal(document.querySelectorAll('script[src*="googletagmanager.com/gtm.js"]').length, 0);
    assert.match(document.querySelector('script[src*="gtag/js"]').src, /id=G-M2NR7803XF$/);
  } finally { await cleanup(mounted); }
});
