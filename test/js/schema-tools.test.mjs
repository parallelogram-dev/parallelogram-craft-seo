import { describe, it } from 'node:test';
import assert from 'node:assert/strict';
import { AUTOMATIC, googleFor, missingRequired, plainProperty } from '../../src/web/assets/cp/dist/google-properties.js';
import { ancestors, compactVocabulary, family, isDataType, objectType, propertiesFor, shortComment } from '../../src/web/assets/cp/dist/schema-vocabulary.js';
import { recommendedPaths, rowsWithPaths } from '../../src/web/assets/cp/dist/property-rows.js';

const graph = [
  { '@id': 'schema:Thing', '@type': 'rdfs:Class', 'rdfs:label': 'Thing', 'rdfs:comment': 'The most generic type of item.' },
  { '@id': 'schema:Product', '@type': 'rdfs:Class', 'rdfs:label': 'Product', 'rdfs:subClassOf': { '@id': 'schema:Thing' }, 'rdfs:comment': 'Any offered product. See [[Offer]] for <b>more</b>.' },
  { '@id': 'schema:Offer', '@type': 'rdfs:Class', 'rdfs:label': 'Offer', 'rdfs:subClassOf': { '@id': 'schema:Thing' }, 'rdfs:comment': 'An offer.' },
  { '@id': 'schema:Text', '@type': ['rdfs:Class', 'schema:DataType'], 'rdfs:label': 'Text', 'rdfs:comment': 'Text.' },
  { '@id': 'schema:Old', '@type': 'rdfs:Class', 'rdfs:label': 'Old', 'schema:supersededBy': { '@id': 'schema:Thing' } },
  { '@id': 'schema:Pending', '@type': 'rdfs:Class', 'rdfs:label': 'Pending', 'schema:isPartOf': { '@id': 'https://pending.schema.org' } },
  { '@id': 'schema:offers', '@type': 'rdf:Property', 'rdfs:label': 'offers', 'schema:domainIncludes': { '@id': 'schema:Product' }, 'schema:rangeIncludes': [{ '@id': 'schema:Offer' }, { '@id': 'schema:Text' }], 'rdfs:comment': 'An offer.' },
  { '@id': 'schema:sku', '@type': 'rdf:Property', 'rdfs:label': 'sku', 'schema:domainIncludes': [{ '@id': 'schema:Product' }, { '@id': 'schema:Offer' }], 'schema:rangeIncludes': { '@id': 'schema:Text' }, 'rdfs:comment': 'The SKU.' },
  { '@id': 'schema:name', '@type': 'rdf:Property', 'rdfs:label': 'name', 'schema:domainIncludes': { '@id': 'schema:Thing' }, 'schema:rangeIncludes': { '@id': 'schema:Text' }, 'rdfs:comment': 'The name.' },
  { '@id': 'rdfs:label', '@type': 'rdf:Property' },
];
const vocabulary = compactVocabulary(graph, '30.1');

describe('schema.org vocabulary', () => {
  it('keeps current types and properties, sorted, and drops superseded and pending ones', () => {
    assert.deepEqual(Object.keys(vocabulary.types), ['Offer', 'Product', 'Text', 'Thing']);
    assert.deepEqual(Object.keys(vocabulary.properties), ['name', 'offers', 'sku']);
    assert.equal(vocabulary.version, '30.1');
  });

  it('shortens comments to one plain sentence', () => {
    assert.equal(vocabulary.types.Product.comment, 'Any offered product.');
    assert.equal(shortComment({ '@value': 'See [[Offer]] and [docs](https://x)\\nnow' }), 'See Offer and docs now');
    assert.equal(shortComment('x'.repeat(200)).length, 158);
  });

  it('does not cut a sentence at an abbreviation', () => {
    assert.equal(
      shortComment('A single product (e.g. a laptop with a serial number). More text.'),
      'A single product (e.g. a laptop with a serial number).',
    );
    assert.equal(shortComment('Shows hours, i.e. when it is open. Then more.'), 'Shows hours, i.e. when it is open.');
  });

  it('finds ancestors, families and the properties that apply', () => {
    assert.deepEqual(ancestors(vocabulary, 'Product'), ['Product', 'Thing']);
    assert.equal(family(vocabulary, 'Product'), 'Products');
    assert.equal(family(vocabulary, 'Thing'), 'Other');
    assert.deepEqual(propertiesFor(vocabulary, 'Product').map(p => p.name), ['name', 'offers', 'sku']);
    assert.deepEqual(propertiesFor(vocabulary, 'Offer').map(p => p.name), ['name', 'sku']);
  });

  it('tells plain values from things with their own details', () => {
    assert.equal(isDataType(vocabulary, 'Text'), true);
    assert.equal(isDataType(vocabulary, 'Offer'), false);
    assert.equal(objectType(vocabulary, 'offers'), 'Offer');
    assert.equal(objectType(vocabulary, 'sku'), null);
    assert.equal(objectType(vocabulary, 'missing'), null);
  });
});

describe('Google’s properties', () => {
  it('uses the nearest ancestor Google has advice for', () => {
    assert.equal(googleFor(['ProfessionalService', 'LocalBusiness', 'Organization'])?.type, 'LocalBusiness');
    assert.equal(googleFor(['Widget', 'Thing']), null);
  });

  it('lists required properties not mapped yet, counting nested ones and automatic ones', () => {
    const event = googleFor(['Event']);
    assert.deepEqual(missingRequired(event, ['location.name']), ['start date']);
    const product = googleFor(['Product']);
    assert.deepEqual(missingRequired(product, []), ['price and availability or average rating or a review']);
    assert.deepEqual(missingRequired(product, ['offers.price']), []);
    assert.deepEqual(missingRequired(null, []), []);
  });

  it('names properties in plain words', () => {
    assert.equal(plainProperty('aggregateRating'), 'average rating');
    assert.equal(plainProperty('openingHours'), 'opening hours');
    assert.equal(plainProperty('offers.priceCurrency'), 'price currency');
  });

  it('adds Google’s recommended properties as empty rows, nested and without duplicates', () => {
    const paths = recommendedPaths(googleFor(['Product']), AUTOMATIC);
    assert.deepEqual(paths, ['offers', 'brand', 'sku', 'offers.price', 'offers.priceCurrency', 'offers.availability', 'aggregateRating']);
    assert.deepEqual(recommendedPaths(null, AUTOMATIC), []);

    const existing = [{ property: 'sku', from: 'field', value: 'code', rest: [], children: [] }];
    const rows = rowsWithPaths(existing, ['sku', 'offers.price', 'offers.priceCurrency']);
    assert.deepEqual(rows.map(row => row.property), ['sku', 'offers']);
    assert.equal(rows[0].value, 'code');
    assert.deepEqual(rows[1].children.map(row => row.property), ['price', 'priceCurrency']);
    assert.equal(existing.length, 1);
  });
});
