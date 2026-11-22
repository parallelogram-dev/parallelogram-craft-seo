/**
 * The schema.org vocabulary the profile editor browses: compacting schema.org's JSON-LD release
 * (at build time), and reading the compact form (in the browser): a type's ancestors and family,
 * the properties that apply to it, and what kind of thing a property holds.
 *
 * Compact form: { version, types: { Name: { label, parents, comment } },
 *                 properties: { name: { label, domains, ranges, comment } } }
 */

const DATA_TYPES = new Set(['Text', 'URL', 'Number', 'Integer', 'Float', 'Boolean', 'Date', 'DateTime', 'Time', 'DataType', 'XPathType', 'CssSelectorType', 'PronounceableText']);

/** Families the type picker groups by, most specific first. */
export const FAMILIES = [
  ['WebPage', 'Web pages'],
  ['LocalBusiness', 'Local businesses'],
  ['Organization', 'Organisations'],
  ['Article', 'Articles'],
  ['CreativeWork', 'Creative works'],
  ['Product', 'Products'],
  ['Event', 'Events'],
  ['Place', 'Places'],
  ['Person', 'People'],
  ['Intangible', 'Intangibles'],
  ['Action', 'Actions'],
];

const name = id => String(id ?? '').replace(/^schema:/, '');
const list = value => (Array.isArray(value) ? value : value == null ? [] : [value]);
const ids = value => list(value).map(item => name(item?.['@id'])).filter(Boolean);
const text = value => (typeof value === 'object' && value !== null ? String(value['@value'] ?? '') : String(value ?? ''));

/**
 * A comment as one short plain sentence: links and markup removed, cut at the first full stop (not
 * one ending an abbreviation such as "e.g.") or 160 characters.
 *
 * @param {unknown} comment
 * @returns {string}
 */
export function shortComment(comment) {
  const plain = text(comment)
    .replace(/<[^>]*>/g, '')
    .replace(/\[\[([^\]]+)\]\]/g, '$1')
    .replace(/\[([^\]]+)\]\([^)]*\)/g, '$1')
    .replace(/\\n/g, ' ')
    .replace(/\s+/g, ' ')
    .trim();
  const sentence = plain.match(/^.+?(?<!\b(?:e\.g|i\.e|etc|vs|cf|incl|approx|Mr|Mrs|Ms|Dr|St|No))[.!?](?=\s|$)/)?.[0] ?? plain;
  return sentence.length > 160 ? `${sentence.slice(0, 157).trimEnd()}…` : sentence;
}

const current = node =>
  !node['schema:supersededBy'] && !list(node['schema:isPartOf']).some(part => /pending|attic/.test(String(part?.['@id'] ?? '')));

/**
 * @param {Array<Record<string, unknown>>} graph schema.org's `@graph`
 * @param {string} version
 */
export function compactVocabulary(graph, version) {
  const types = {};
  const properties = {};

  for (const node of graph) {
    const id = name(node['@id']);
    const kinds = list(node['@type']);
    if (!String(node['@id'] ?? '').startsWith('schema:') || !current(node)) continue;

    if (kinds.includes('rdfs:Class')) {
      types[id] = { label: text(node['rdfs:label']) || id, parents: ids(node['rdfs:subClassOf']), comment: shortComment(node['rdfs:comment']) };
    } else if (kinds.includes('rdf:Property')) {
      properties[id] = {
        label: text(node['rdfs:label']) || id,
        domains: ids(node['schema:domainIncludes']),
        ranges: ids(node['schema:rangeIncludes']),
        comment: shortComment(node['rdfs:comment']),
      };
    }
  }

  return { version, types: sortKeys(types), properties: sortKeys(properties) };
}

const sortKeys = object => Object.fromEntries(Object.keys(object).sort().map(key => [key, object[key]]));

/**
 * The type and every type it descends from, nearest first.
 *
 * @returns {string[]}
 */
export function ancestors(vocabulary, type) {
  const seen = [];
  const queue = [type];

  while (queue.length) {
    const next = queue.shift();
    if (!next || seen.includes(next)) continue;
    seen.push(next);
    queue.push(...(vocabulary.types[next]?.parents ?? []));
  }

  return seen;
}

/**
 * The picker group a type belongs to, e.g. "Local businesses" for Architect.
 */
export function family(vocabulary, type) {
  const lineage = ancestors(vocabulary, type);
  return FAMILIES.find(([root]) => lineage.includes(root))?.[1] ?? 'Other';
}

/**
 * Whether a type is a plain value (Text, URL, Number…) rather than a thing with properties.
 */
export const isDataType = (vocabulary, type) => ancestors(vocabulary, type).some(each => DATA_TYPES.has(each));

/**
 * The properties that apply to a type (its own and its ancestors'), sorted by label.
 *
 * @returns {Array<{ name: string, label: string, comment: string, ranges: string[] }>}
 */
export function propertiesFor(vocabulary, type) {
  const lineage = new Set(ancestors(vocabulary, type));

  return Object.entries(vocabulary.properties)
    .filter(([, property]) => property.domains.some(domain => lineage.has(domain)))
    .map(([key, property]) => ({ name: key, label: property.label, comment: property.comment, ranges: property.ranges }))
    .sort((a, b) => a.label.localeCompare(b.label));
}

/** Object types worth filling in field by field, preferred when a property allows several. */
export const PREFERRED_OBJECTS = [
  'Offer', 'AggregateOffer', 'PostalAddress', 'GeoCoordinates', 'AggregateRating', 'Rating', 'Brand',
  'Organization', 'Person', 'Place', 'ImageObject', 'QuantitativeValue', 'OpeningHoursSpecification',
  'ContactPoint', 'MonetaryAmount', 'PriceSpecification',
];

/**
 * The type a property's value should be when it's an object of its own (offers → Offer,
 * address → PostalAddress), or null when it holds a plain value. A property that also accepts
 * plain text only counts as an object when it allows one of the preferred object types.
 *
 * @returns {string|null}
 */
export function objectType(vocabulary, property) {
  const ranges = vocabulary.properties[property]?.ranges ?? [];
  const objects = ranges.filter(range => vocabulary.types[range] && !isDataType(vocabulary, range));
  const preferred = PREFERRED_OBJECTS.find(type => objects.includes(type));

  if (preferred) return preferred;
  return objects.length && objects.length === ranges.length ? objects[0] : null;
}
