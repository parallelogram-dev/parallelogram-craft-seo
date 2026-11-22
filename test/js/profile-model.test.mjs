import { describe, it } from 'node:test';
import assert from 'node:assert/strict';
import {
  chainText,
  chainToList,
  fieldsFor,
  listToChain,
  ordinal,
  parsePropertiesText,
  propertiesText,
  propertiesToRows,
  rowsToProperties,
  splitChain,
} from '../../src/web/assets/cp/dist/profile-model.js';

describe('fallback lists', () => {
  it('splits chain text the way the plugin does', () => {
    assert.deepEqual(splitChain('seoTitle → title, summary -> default'), ['seoTitle', 'title', 'summary', 'default']);
    assert.deepEqual(splitChain(''), []);
    assert.deepEqual(splitChain(null), []);
  });

  it('turns a chain into list items, with the site default as a flag', () => {
    assert.deepEqual(chainToList(['previewImage', 'gallery[1]', 'default']), {
      items: [
        { handle: 'previewImage', index: 0 },
        { handle: 'gallery', index: 1 },
      ],
      useDefault: true,
    });
  });

  it('keeps steps it cannot read as they are', () => {
    assert.deepEqual(chainToList(['"Fixed"']), { items: [{ handle: '"Fixed"', index: 0, raw: '"Fixed"' }], useDefault: false });
  });

  it('turns list items back into the same chain', () => {
    const steps = ['previewImage', 'gallery[1]', 'section.name', 'default'];
    const { items, useDefault } = chainToList(steps);
    assert.deepEqual(listToChain(items, useDefault), steps);
    assert.equal(chainText(steps), 'previewImage → gallery[1] → section.name → default');
  });

  it('puts the site default last, and leaves it out when unused', () => {
    assert.deepEqual(listToChain([{ handle: 'hero', index: 0 }], true), ['hero', 'default']);
    assert.deepEqual(listToChain([{ handle: 'hero', index: 2 }], false), ['hero[2]']);
  });

  it('offers text for titles and descriptions, images for the image, and anything for schema', () => {
    const fields = [
      { handle: 'title', name: 'Title', kind: 'text' },
      { handle: 'year', name: 'Year', kind: 'number' },
      { handle: 'when', name: 'When', kind: 'date' },
      { handle: 'hero', name: 'Hero', kind: 'asset' },
      { handle: 'related', name: 'Related', kind: 'relation' },
    ];
    assert.deepEqual(fieldsFor(fields, 'title').map(f => f.handle), ['title', 'year', 'when']);
    assert.deepEqual(fieldsFor(fields, 'image').map(f => f.handle), ['hero']);
    assert.equal(fieldsFor(fields, 'schema').length, 5);
  });

  it('names which image to use', () => {
    assert.deepEqual([0, 1, 4, 5].map(ordinal), ['First', 'Second', 'Fifth', 'No. 6']);
  });
});

describe('schema properties', () => {
  const properties = {
    'offers.price': ['price', 'rrp'],
    'offers.priceCurrency': ['"AUD"'],
    brand: ['brandName'],
  };

  it('nests dotted paths as rows, with fixed values marked', () => {
    assert.deepEqual(propertiesToRows(properties), [
      {
        property: 'offers',
        from: 'field',
        value: '',
        rest: [],
        children: [
          { property: 'price', from: 'field', value: 'price', rest: ['rrp'], children: [] },
          { property: 'priceCurrency', from: 'fixed', value: 'AUD', rest: [], children: [] },
        ],
      },
      { property: 'brand', from: 'field', value: 'brandName', rest: [], children: [] },
    ]);
  });

  it('turns rows back into the same properties', () => {
    assert.deepEqual(rowsToProperties(propertiesToRows(properties)), properties);
  });

  it('leaves out rows without a property or a value', () => {
    assert.deepEqual(
      rowsToProperties([
        { property: '', from: 'field', value: 'x', rest: [], children: [] },
        { property: 'sku', from: 'field', value: '  ', rest: [], children: [] },
        { property: 'gtin', from: 'fixed', value: 'a"b', rest: [], children: [] },
      ]),
      { gtin: ['"ab"'] },
    );
  });

  it('reads and writes the Advanced text', () => {
    const text = propertiesText(properties);
    assert.equal(text, 'offers.price: price → rrp\noffers.priceCurrency: "AUD"\nbrand: brandName');
    assert.deepEqual(parsePropertiesText(`${text}\nno colon here\nempty:`), properties);
  });
});
