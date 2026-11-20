/**
 * Trackers, as the tracking page sees them: checking and extracting IDs, and what each row says
 * about consent and where it's output. Matches TrackerType.php.
 *
 * A type is what TrackerType::toClient() gives: { name, label, group, groupLabel, placeholder,
 * where, helpUrl, pattern, extract, category, signal }.
 */

/**
 * Whether the ID looks like one of the type's.
 *
 * @param {string} id
 * @param {{ pattern: string }} type
 * @returns {boolean}
 */
export function isValidId(id, type) {
  return new RegExp(`^(?:${type.pattern})$`).test(id);
}

/**
 * The ID in what an editor pasted: the text itself when it's an ID, the ID found in a pasted
 * snippet, or null.
 *
 * @param {string} pasted
 * @param {{ pattern: string, extract: string[] }} type
 * @returns {string|null}
 */
export function extractId(pasted, type) {
  const text = String(pasted).trim();
  if (isValidId(text, type)) return text;

  for (const pattern of type.extract ?? []) {
    const match = new RegExp(pattern).exec(text);
    if (match && match[1] && isValidId(match[1], type)) return match[1];
  }

  return null;
}

/**
 * What an editor's input becomes: the ID to keep, and a note when it came from a snippet, or an
 * error.
 *
 * @param {string} pasted
 * @param {{ label: string, pattern: string, extract: string[], placeholder: string }} type
 * @returns {{ id: string, note: string } | { error: string }}
 */
export function readId(pasted, type) {
  const text = String(pasted).trim();
  if (text === '') return { error: `Enter the ${type.label} ID.` };

  const id = extractId(text, type);
  if (id === null) {
    return { error: `That doesn’t look like a ${type.label} ID${type.placeholder ? `, such as ${type.placeholder}` : ''}.` };
  }

  return { id, note: id === text ? '' : `Kept ${id} from the snippet you pasted.` };
}

/**
 * The types grouped for a picker, in group order.
 *
 * @param {Array<{ group: string, groupLabel: string }>} types
 * @returns {Array<{ group: string, label: string, types: object[] }>}
 */
export function grouped(types) {
  const groups = [];

  for (const type of types) {
    let group = groups.find(item => item.group === type.group);
    if (!group) {
      group = { group: type.group, label: type.groupLabel, types: [] };
      groups.push(group);
    }
    group.types.push(type);
  }

  return groups;
}

/**
 * What a tracker waits for before it loads.
 *
 * @param {{ category: string|null, signal: boolean }} type
 * @param {{ consentEnabled: boolean, useParallelogramJs: boolean }} flags
 * @returns {string}
 */
export function consentNote(type, flags) {
  if (!type.category) return 'Doesn’t need consent';
  if (!flags.consentEnabled) return 'Loads for every visitor while consent is off';

  const kind = type.category === 'analytics' ? 'analytics' : 'advertising';
  if (type.signal && !flags.useParallelogramJs) return `Starts without cookies until ${kind} consent`;

  return `Waits for ${kind} consent`;
}

/**
 * Where the tracker is output.
 *
 * @param {{ live: boolean, liveEnvironment: string, environment: string }} flags
 * @returns {string}
 */
export function statusNote(flags) {
  return flags.live
    ? 'Live on this site'
    : `Live on ${flags.liveEnvironment || 'production'} only; not output here (${flags.environment || 'this environment'})`;
}
