import assert from 'node:assert/strict';
import { describe, it } from 'node:test';

import { detectNetwork, mismatchNotes, prefilledNetwork } from '../../src/web/assets/cp/dist/profiles.js';

const hosts = {
  facebook: ['facebook.com', 'fb.com'],
  instagram: ['instagram.com'],
  x: ['x.com', 'twitter.com'],
};
const labels = { facebook: 'Facebook', instagram: 'Instagram', x: 'X', other: 'Other' };

describe('detectNetwork', () => {
  it('recognises a network from its host, ignoring www, m and mobile', () => {
    assert.deepEqual(
      [
        detectNetwork('https://www.instagram.com/grazia', hosts),
        detectNetwork(' https://m.facebook.com/grazia ', hosts),
        detectNetwork('https://mobile.twitter.com/grazia', hosts),
        detectNetwork('https://FB.com/grazia', hosts),
      ],
      ['instagram', 'facebook', 'x', 'facebook'],
    );
  });

  it('calls an unknown host or an address that is not a URL "other"', () => {
    assert.deepEqual([detectNetwork('https://houzz.com/pro/x', hosts), detectNetwork('instagram.com/x', hosts), detectNetwork('', hosts)], [
      'other',
      'other',
      'other',
    ]);
  });
});

describe('prefilledNetwork', () => {
  it('fills an empty network from the address', () => {
    assert.equal(prefilledNetwork('', '', 'https://instagram.com/x', hosts), 'instagram');
  });

  it('follows the address while the network is still the one detected from it', () => {
    assert.equal(prefilledNetwork('instagram', 'https://instagram.com/x', 'https://x.com/x', hosts), 'x');
  });

  it('keeps a network the editor chose', () => {
    assert.equal(prefilledNetwork('facebook', 'https://instagram.com/x', 'https://x.com/x', hosts), 'facebook');
  });

  it('keeps the chosen network while the address is not recognised yet', () => {
    assert.equal(prefilledNetwork('instagram', 'https://instagram.com/x', 'https://inst', hosts), 'instagram');
  });

  it('leaves an empty network as other for an unknown address', () => {
    assert.equal(prefilledNetwork('', '', 'https://houzz.com/x', hosts), 'other');
  });

  it('treats an other row with an unrecognised previous address as following the address', () => {
    assert.equal(prefilledNetwork('other', 'https://houzz.com', 'https://instagram.com/x', hosts), 'instagram');
  });
});

describe('mismatchNotes', () => {
  it('notes rows whose address is on another network, or on none', () => {
    assert.deepEqual(
      mismatchNotes(
        [
          { type: 'facebook', url: 'https://instagram.com/x' },
          { type: 'x', url: 'https://houzz.com/x' },
          { type: 'instagram', url: 'https://instagram.com/x' },
        ],
        hosts,
        labels,
      ),
      ['The Facebook profile’s address looks like Instagram’s.', 'The X profile’s address isn’t on X.'],
    );
  });

  it('skips other rows and rows without an address or network', () => {
    assert.deepEqual(
      mismatchNotes(
        [
          { type: 'other', url: 'https://instagram.com/x' },
          { type: '', url: 'https://instagram.com/x' },
          { type: 'facebook', url: '' },
        ],
        hosts,
        labels,
      ),
      [],
    );
  });

  it('falls back to the network names when there are no labels', () => {
    assert.deepEqual(mismatchNotes([{ type: 'pinterest', url: 'https://instagram.com/x' }], hosts, {}), [
      'The pinterest profile’s address looks like instagram’s.',
    ]);
  });
});
