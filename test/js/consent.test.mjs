import assert from 'node:assert/strict';
import { describe, it } from 'node:test';

import { DEFAULT_STATES, neededCategories, presetFor, statesFor, typesFor } from '../../src/web/assets/cp/dist/consent.js';

const types = { ga4: { category: 'analytics' }, meta: { category: 'marketing' }, gtm: { category: null } };

describe('neededCategories', () => {
  it('lists the categories the trackers need, once each and in order', () => {
    assert.deepEqual(neededCategories([{ type: 'meta' }, { type: 'ga4' }, { type: 'meta' }], types), ['analytics', 'marketing']);
  });

  it('ignores trackers without a category and unknown types', () => {
    assert.deepEqual(neededCategories([{ type: 'gtm' }, { type: 'gone' }], types), []);
  });
});

describe('typesFor', () => {
  it('gives the consent types the categories cover, in Google’s order', () => {
    assert.deepEqual(typesFor(['marketing', 'analytics', 'unknown']), ['ad_storage', 'ad_user_data', 'ad_personalization', 'analytics_storage']);
  });
});

describe('statesFor', () => {
  it('grants the preset’s types over the defaults', () => {
    assert.deepEqual(statesFor('analytics'), { ...DEFAULT_STATES, analytics_storage: 'granted' });
  });

  it('gives the defaults for an unknown preset', () => {
    assert.deepEqual(statesFor('custom'), DEFAULT_STATES);
  });
});

describe('presetFor', () => {
  it('recognises each preset', () => {
    assert.deepEqual(['ask', 'analytics', 'all'].map(preset => presetFor(statesFor(preset))), ['ask', 'analytics', 'all']);
  });

  it('fills missing types from the defaults', () => {
    assert.equal(presetFor({ analytics_storage: 'granted' }), 'analytics');
  });

  it('calls anything else custom', () => {
    assert.equal(presetFor({ ad_storage: 'granted' }), 'custom');
  });
});
