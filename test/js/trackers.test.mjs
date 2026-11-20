import assert from 'node:assert/strict';
import { describe, it } from 'node:test';

import { consentNote, extractId, grouped, isValidId, readId, statusNote } from '../../src/web/assets/cp/dist/trackers.js';

const ga4 = {
  name: 'ga4',
  label: 'Google Analytics 4',
  group: 'analytics',
  groupLabel: 'Analytics',
  placeholder: 'G-XXXXXXXXXX',
  pattern: 'G-[A-Z0-9]{4,20}',
  extract: ['\\b(G-[A-Z0-9]{4,20})\\b'],
  category: 'analytics',
  signal: false,
};
const meta = {
  name: 'meta-pixel',
  label: 'Meta Pixel',
  group: 'advertising',
  groupLabel: 'Advertising',
  placeholder: '',
  pattern: '\\d{10,20}',
  extract: ["fbq\\(\\s*['\"]init['\"]\\s*,\\s*['\"](\\d{10,20})['\"]"],
  category: 'marketing',
  signal: true,
};
const gtm = { name: 'gtm', label: 'Google Tag Manager', group: 'analytics', groupLabel: 'Analytics', pattern: 'GTM-[A-Z0-9]{4,12}', category: null, signal: false };

describe('isValidId', () => {
  it('matches the whole ID only', () => {
    assert.deepEqual([isValidId('G-ABC1234', ga4), isValidId('xG-ABC1234', ga4), isValidId('G-AB', ga4)], [true, false, false]);
  });
});

describe('extractId', () => {
  it('keeps an ID as it is', () => {
    assert.equal(extractId('  G-ABC1234 ', ga4), 'G-ABC1234');
  });

  it('finds the ID in a pasted snippet', () => {
    assert.equal(extractId("<script>fbq('init', '123456789012345');</script>", meta), '123456789012345');
  });

  it('gives null when nothing in the text is an ID', () => {
    assert.deepEqual([extractId('fbq("init", "12")', meta), extractId('hello', ga4), extractId('G-AB1234', gtm)], [null, null, null]);
  });
});

describe('readId', () => {
  it('asks for an ID when nothing was entered', () => {
    assert.deepEqual(readId('  ', ga4), { error: 'Enter the Google Analytics 4 ID.' });
  });

  it('says what an ID looks like when the input is not one', () => {
    assert.deepEqual(
      [readId('UA-1234', ga4), readId('abc', meta)],
      [{ error: 'That doesn’t look like a Google Analytics 4 ID, such as G-XXXXXXXXXX.' }, { error: 'That doesn’t look like a Meta Pixel ID.' }],
    );
  });

  it('notes when the ID came from a snippet', () => {
    assert.deepEqual(
      [readId('G-ABC1234', ga4), readId("fbq('init','123456789012345')", meta)],
      [
        { id: 'G-ABC1234', note: '' },
        { id: '123456789012345', note: 'Kept 123456789012345 from the snippet you pasted.' },
      ],
    );
  });
});

describe('grouped', () => {
  it('groups types in the order their groups first appear', () => {
    assert.deepEqual(grouped([ga4, meta, gtm]), [
      { group: 'analytics', label: 'Analytics', types: [ga4, gtm] },
      { group: 'advertising', label: 'Advertising', types: [meta] },
    ]);
  });
});

describe('consentNote', () => {
  const on = { consentEnabled: true, useParallelogramJs: true };

  it('says when a tracker never needs consent', () => {
    assert.equal(consentNote(gtm, on), 'Doesn’t need consent');
  });

  it('says a tracker loads for everyone while consent is off', () => {
    assert.equal(consentNote(ga4, { ...on, consentEnabled: false }), 'Loads for every visitor while consent is off');
  });

  it('names the consent a tracker waits for', () => {
    assert.deepEqual([consentNote(ga4, on), consentNote(meta, on)], ['Waits for analytics consent', 'Waits for advertising consent']);
  });

  it('says a signalled tracker starts without cookies when ParallelogramJS is off', () => {
    assert.equal(consentNote(meta, { ...on, useParallelogramJs: false }), 'Starts without cookies until advertising consent');
  });
});

describe('statusNote', () => {
  it('says a tracker is live on the live site', () => {
    assert.equal(statusNote({ live: true, liveEnvironment: 'production', environment: 'production' }), 'Live on this site');
  });

  it('names the live environment and this one elsewhere', () => {
    assert.deepEqual(
      [
        statusNote({ live: false, liveEnvironment: 'production', environment: 'dev' }),
        statusNote({ live: false, liveEnvironment: '', environment: '' }),
      ],
      ['Live on production only; not output here (dev)', 'Live on production only; not output here (this environment)'],
    );
  });
});
