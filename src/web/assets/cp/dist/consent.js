/**
 * Consent, as the tracking page sees it: which categories the trackers need, which of Google's
 * consent types those cover, and the presets. Matches ConsentPresets.php.
 */

export const CATEGORY_TYPES = {
  analytics: ['analytics_storage'],
  marketing: ['ad_storage', 'ad_user_data', 'ad_personalization'],
};

export const DEFAULT_STATES = {
  ad_storage: 'denied',
  ad_user_data: 'denied',
  ad_personalization: 'denied',
  analytics_storage: 'denied',
  functionality_storage: 'granted',
  personalization_storage: 'denied',
  security_storage: 'granted',
};

const PRESETS = {
  ask: [],
  analytics: ['analytics_storage'],
  all: ['analytics_storage', 'ad_storage', 'ad_user_data', 'ad_personalization', 'personalization_storage'],
};

/**
 * The consent categories the trackers need, in order.
 *
 * @param {Array<{ type: string }>} rows
 * @param {Record<string, { category: string|null }>} typesByName
 * @returns {string[]}
 */
export function neededCategories(rows, typesByName) {
  const needed = new Set(rows.map(row => typesByName[row.type]?.category).filter(Boolean));
  return Object.keys(CATEGORY_TYPES).filter(category => needed.has(category));
}

/**
 * The consent types the categories cover, in Google's order.
 *
 * @param {string[]} categories
 * @returns {string[]}
 */
export function typesFor(categories) {
  const needed = new Set(categories.flatMap(category => CATEGORY_TYPES[category] ?? []));
  return Object.keys(DEFAULT_STATES).filter(type => needed.has(type));
}

/**
 * Every type's state under a preset; anything unknown is the defaults.
 *
 * @param {string} preset
 * @returns {Record<string, string>}
 */
export function statesFor(preset) {
  const states = { ...DEFAULT_STATES };
  for (const type of PRESETS[preset] ?? []) states[type] = 'granted';
  return states;
}

/**
 * The preset the states match, or "custom".
 *
 * @param {Record<string, string>} states
 * @returns {string}
 */
export function presetFor(states) {
  const given = { ...DEFAULT_STATES, ...states };

  for (const preset of Object.keys(PRESETS)) {
    const expected = statesFor(preset);
    if (Object.keys(expected).every(type => expected[type] === given[type])) return preset;
  }

  return 'custom';
}
