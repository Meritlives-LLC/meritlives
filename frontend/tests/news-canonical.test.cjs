require('./forms-register.cjs');
const { test } = require('node:test');
const assert = require('node:assert/strict');

test('news article metadata emits the configured absolute canonical URL', async () => {
  const savedSite = process.env.NEXT_PUBLIC_SITE_URL;
  const savedApi = process.env.NEXT_PUBLIC_API_URL;
  const savedFetch = global.fetch;
  process.env.NEXT_PUBLIC_SITE_URL = 'https://meritlives.com';
  process.env.NEXT_PUBLIC_API_URL = 'https://api.meritlives.com/api/v1';
  global.fetch = async (url) => {
    assert.equal(String(url), 'https://api.meritlives.com/api/v1/news/acceptance-canonical-story');
    return Response.json({ data: {
      slug: 'acceptance-canonical-story',
      title: 'Acceptance canonical story',
      excerpt: 'A canonical metadata fixture.',
      published_at: '2026-12-30T00:00:00Z',
      updated_at: '2026-12-30T00:00:00Z',
    } });
  };

  try {
    const { generateMetadata } = require('../app/news/[slug]/page.tsx');
    const metadata = await generateMetadata({ params: Promise.resolve({ slug: 'acceptance-canonical-story' }) });
    assert.equal(metadata.alternates.canonical, 'https://meritlives.com/news/acceptance-canonical-story');
    assert.equal(metadata.openGraph.url, metadata.alternates.canonical);
  } finally {
    if (savedSite === undefined) delete process.env.NEXT_PUBLIC_SITE_URL;
    else process.env.NEXT_PUBLIC_SITE_URL = savedSite;
    if (savedApi === undefined) delete process.env.NEXT_PUBLIC_API_URL;
    else process.env.NEXT_PUBLIC_API_URL = savedApi;
    global.fetch = savedFetch;
  }
});
