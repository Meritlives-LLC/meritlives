const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const dom = new JSDOM('<!doctype html><html><body></body></html>', { url: 'http://localhost/' });
for (const name of ['window', 'document', 'navigator', 'HTMLElement', 'Node', 'MutationObserver']) {
  Object.defineProperty(globalThis, name, { value: name === 'window' ? dom.window : dom.window[name], configurable: true });
}
globalThis.IS_REACT_ACT_ENVIRONMENT = true;
globalThis.fetch = async () => ({ ok: true, json: async () => ({ data: { news: [{ id: 1, slug: 'example', title: 'Example story' }], blog: [] } }) });
const React = require('react');
const { render, screen, fireEvent, waitFor, cleanup } = require('@testing-library/react');
const EditorialSearch = require('../components/EditorialSearch.tsx').default;

test('search exposes its results and keyboard selection as a combobox', async () => {
  try {
    render(React.createElement(EditorialSearch));
    fireEvent.click(screen.getByRole('button', { name: 'Search stories' }));
    const input = screen.getByRole('combobox', { name: 'Search news and stories' });
    assert.equal(input.getAttribute('aria-expanded'), 'false');
    fireEvent.change(input, { target: { value: 'example' } });
    const option = await screen.findByRole('option', { name: /Example story/ }, { timeout: 5000 });
    const list = screen.getByRole('listbox', { name: 'Search results' });
    assert.equal(input.getAttribute('aria-controls'), list.id);
    assert.equal(input.getAttribute('aria-expanded'), 'true');
    fireEvent.keyDown(input, { key: 'ArrowDown' });
    assert.equal(input.getAttribute('aria-activedescendant'), option.id);
    assert.equal(option.getAttribute('aria-selected'), 'true');
    fireEvent.change(input, { target: { value: '' } });
    await waitFor(() => assert.equal(input.getAttribute('aria-expanded'), 'false'));
    assert.equal(input.hasAttribute('aria-activedescendant'), false);
  } finally { cleanup(); }
});
