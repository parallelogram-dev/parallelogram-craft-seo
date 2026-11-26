/**
 * The profile editor's model, without the page: fallback lists to and from the chains project
 * config stores (`seoTitle → previewImage[1] → default`), schema properties to and from rows
 * (`{ "offers.price": ["price"] }`), and which fields suit which list.
 */

export const DEFAULT = 'default';

const ASSET = /^asset:([0-9a-f-]{36})$/i;

/** The step for one chosen image, e.g. a fixed share image for a whole section. */
export const assetStep = uid => `asset:${uid}`;

const STEP = /^([A-Za-z_][A-Za-z0-9_]*(?:\.[A-Za-z_][A-Za-z0-9_]*)*)(?:\[(\d+)\])?$/;

/**
 * Splits chain text the way the plugin does: arrows (→ or ->) or commas.
 *
 * @returns {string[]}
 */
export function splitChain(text) {
  return String(text ?? '')
    .split(/→|->|,/u)
    .map(step => step.trim())
    .filter(Boolean);
}

/**
 * A chain's steps as list items, and whether it ends at the site default.
 *
 * @param {string[]} steps
 * A chosen image (`asset:{uid}`) becomes an item with its `asset` UID.
 *
 * @returns {{ items: Array<{ handle: string, index: number, raw?: string, asset?: string }>, useDefault: boolean }}
 */
export function chainToList(steps) {
  const items = [];
  let useDefault = false;

  for (const step of steps) {
    if (step === DEFAULT) {
      useDefault = true;
      continue;
    }

    const asset = step.match(ASSET);
    if (asset) {
      items.push({ handle: step, index: 0, raw: step, asset: asset[1] });
      continue;
    }

    const match = step.match(STEP);
    items.push(match ? { handle: match[1], index: Number(match[2] ?? 0) } : { handle: step, index: 0, raw: step });
  }

  return { items, useDefault };
}

/**
 * List items back into a chain: the site default goes last when it's used.
 *
 * @returns {string[]}
 */
export function listToChain(items, useDefault) {
  const steps = items.map(item => item.raw ?? (item.index > 0 ? `${item.handle}[${item.index}]` : item.handle));
  return useDefault ? [...steps, DEFAULT] : steps;
}

/** A chain as the text the raw (Advanced) field shows. */
export const chainText = steps => steps.join(' → ');

const TEXTUAL = ['text', 'number', 'date'];

/**
 * Fields that can fill a list: text (numbers and dates too) for titles and descriptions, assets for
 * images, anything for schema properties.
 *
 * @param {Array<{ handle: string, name: string, kind: string }>} fields
 * @param {'title'|'description'|'image'|'schema'} slot
 */
export function fieldsFor(fields, slot) {
  if (slot === 'schema') return fields;
  return fields.filter(field => (slot === 'image' ? field.kind === 'asset' : TEXTUAL.includes(field.kind)));
}

/** "First", "Second"… for which image of an assets field to use. */
export const ordinal = index => ['First', 'Second', 'Third', 'Fourth', 'Fifth'][index] ?? `No. ${index + 1}`;

const isFixed = step => /^".*"$/.test(step);

/**
 * Schema properties as nested rows: `offers.price` becomes an `offers` row holding a `price` row.
 * Each leaf takes its value from a field or a fixed value; any later steps are kept as `rest`.
 *
 * @param {Record<string, string[]>} properties
 */
export function propertiesToRows(properties) {
  const rows = [];

  for (const [path, steps] of Object.entries(properties ?? {})) {
    let level = rows;
    const parts = path.split('.');

    parts.forEach((part, i) => {
      let row = level.find(each => each.property === part);
      if (!row) {
        row = { property: part, from: 'field', value: '', rest: [], children: [] };
        level.push(row);
      }

      if (i === parts.length - 1) {
        const [first = '', ...rest] = steps;
        row.from = isFixed(first) ? 'fixed' : 'field';
        row.value = isFixed(first) ? first.slice(1, -1) : first;
        row.rest = rest;
      }

      level = row.children;
    });
  }

  return rows;
}

/**
 * Rows back into schema properties. Rows without a value and without filled-in children are left out.
 *
 * @returns {Record<string, string[]>}
 */
export function rowsToProperties(rows, prefix = '') {
  const properties = {};

  for (const row of rows) {
    const path = prefix ? `${prefix}.${row.property}` : row.property;
    if (!row.property) continue;

    if (row.children?.length) Object.assign(properties, rowsToProperties(row.children, path));

    const value = String(row.value ?? '').trim();
    if (value !== '') {
      properties[path] = [row.from === 'fixed' ? `"${value.replaceAll('"', '')}"` : value, ...(row.rest ?? [])];
    }
  }

  return properties;
}

/** Properties as the raw (Advanced) text: one `path: chain` per line. */
export function propertiesText(properties) {
  return Object.entries(properties)
    .map(([path, steps]) => `${path}: ${chainText(steps)}`)
    .join('\n');
}

/** Raw (Advanced) text back into properties. */
export function parsePropertiesText(text) {
  const properties = {};

  for (const line of String(text ?? '').split('\n')) {
    const colon = line.indexOf(':');
    if (colon < 0) continue;

    const path = line.slice(0, colon).trim();
    const steps = splitChain(line.slice(colon + 1));
    if (path && steps.length) properties[path] = steps;
  }

  return properties;
}
