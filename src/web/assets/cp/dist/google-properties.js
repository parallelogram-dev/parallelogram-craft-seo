/**
 * The properties Google asks for to show rich results, for the types the plugin supports well.
 * Hand-maintained from Google Search Central's structured data docs (each entry cites its page);
 * `oneOf` lists properties of which at least one is required. Name, description, image and URL are
 * filled in by the plugin itself, so they never count as missing.
 */

const DOCS = 'https://developers.google.com/search/docs/appearance/structured-data/';

export const AUTOMATIC = ['name', 'description', 'image', 'url'];

export const GOOGLE_PROPERTIES = {
  Product: {
    docs: `${DOCS}product-snippet`,
    required: ['name'],
    oneOf: [['offers', 'aggregateRating', 'review']],
    recommended: ['image', 'description', 'brand', 'sku', 'offers.price', 'offers.priceCurrency', 'offers.availability', 'aggregateRating'],
  },
  Article: {
    docs: `${DOCS}article`,
    required: [],
    oneOf: [],
    recommended: ['headline', 'image', 'datePublished', 'dateModified', 'author'],
  },
  Event: {
    docs: `${DOCS}event`,
    required: ['name', 'startDate', 'location'],
    oneOf: [],
    recommended: ['description', 'endDate', 'eventStatus', 'eventAttendanceMode', 'image', 'offers', 'organizer', 'performer'],
  },
  LocalBusiness: {
    docs: `${DOCS}local-business`,
    required: ['name', 'address'],
    oneOf: [],
    recommended: ['address.streetAddress', 'address.addressLocality', 'address.postalCode', 'address.addressCountry', 'telephone', 'url', 'geo', 'openingHoursSpecification', 'priceRange', 'image'],
  },
  Organization: {
    docs: `${DOCS}organization`,
    required: [],
    oneOf: [],
    recommended: ['name', 'url', 'logo', 'sameAs', 'address', 'telephone', 'email', 'description'],
  },
  Place: {
    docs: null,
    required: [],
    oneOf: [],
    recommended: ['name', 'address', 'geo'],
  },
};

/**
 * Google's list for a type: its own, or its nearest ancestor's (BlogPosting → Article,
 * ProfessionalService → LocalBusiness). Null when Google has none.
 *
 * @param {string[]} lineage The type and its ancestors, nearest first.
 */
export function googleFor(lineage) {
  const match = lineage.find(type => GOOGLE_PROPERTIES[type]);
  return match ? { type: match, ...GOOGLE_PROPERTIES[match] } : null;
}

/**
 * Required properties not mapped yet, as readable notes. A path counts as mapped when it, or any
 * property inside it, is mapped (`address` is mapped by `address.streetAddress`).
 *
 * @param {ReturnType<typeof googleFor>} google
 * @param {string[]} mapped Property paths with a value.
 * @returns {string[]}
 */
export function missingRequired(google, mapped) {
  if (!google) return [];

  const has = path => AUTOMATIC.includes(path) || mapped.some(each => each === path || each.startsWith(`${path}.`));
  const missing = google.required.filter(path => !has(path)).map(plainProperty);

  for (const group of google.oneOf) {
    if (!group.some(has)) missing.push(group.map(plainProperty).join(' or '));
  }

  return missing;
}

/* Plain names for the properties Google asks for most, where the schema.org name alone says little */
const PLAIN = {
  offers: 'price and availability',
  aggregateRating: 'average rating',
  review: 'a review',
  datePublished: 'publish date',
  dateModified: 'last updated date',
  startDate: 'start date',
  endDate: 'end date',
  priceRange: 'price range',
  telephone: 'phone number',
  sameAs: 'profiles elsewhere',
};

/**
 * A schema.org property name in plain words: aggregateRating becomes "average rating", and any
 * other camelCase name is split into lower-case words ("openingHours" → "opening hours"). A dotted
 * path keeps only its last part.
 *
 * @param {string} name
 * @returns {string}
 */
export function plainProperty(name) {
  const last = String(name).split('.').pop() ?? '';
  return PLAIN[last] ?? last.replace(/([a-z0-9])([A-Z])/g, '$1 $2').toLowerCase();
}
