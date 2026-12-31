require('./forms-register.cjs');
const { test } = require('node:test');
const assert = require('node:assert/strict');

process.env.NEXT_PUBLIC_API_URL = 'https://api.meritlives.com/api/v1';
const { shouldSkipImageOptimization } = require('../lib/image-optimization.ts');

test('optimizes same-origin public API storage images and local images only', () => {
  assert.equal(shouldSkipImageOptimization('/security/team-assessment.jpg'), false);
  assert.equal(shouldSkipImageOptimization('https://api.meritlives.com/storage/news/story.jpg'), false);
  assert.equal(shouldSkipImageOptimization('https://images.example.test/story.jpg'), true);
  assert.equal(shouldSkipImageOptimization('https://api.meritlives.com/admin/private.jpg'), true);
  assert.equal(shouldSkipImageOptimization('https://api.meritlives.com/storage/story.jpg?signature=fixture'), true);
  assert.equal(shouldSkipImageOptimization('//api.meritlives.com/storage/story.jpg'), true);
  assert.equal(shouldSkipImageOptimization('invalid-url'), true);
});
