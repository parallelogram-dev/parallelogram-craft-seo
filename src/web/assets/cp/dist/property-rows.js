/**
 * Adding Google's recommended properties to a profile's schema rows: which property paths to add
 * (required ones, one of each "one of" group and the recommended ones, minus those the plugin
 * fills in itself), and the rows with those paths added, nested where a path has dots
 * (`offers.price` adds a `price` row inside the `offers` row). Rows already there are kept.
 */

/**
 * @param {{ required: string[], recommended: string[], oneOf: string[][] }|null} advice
 * @param {string[]} automatic Paths the plugin fills in, e.g. name and image.
 * @returns {string[]}
 */
export function recommendedPaths(advice, automatic) {
  if (!advice) return [];

  const paths = [...advice.required, ...advice.oneOf.map(group => group[0]), ...advice.recommended];
  return [...new Set(paths)].filter(path => !automatic.includes(path));
}

/**
 * @typedef {{ property: string, from: string, value: string, rest: string[], children: Row[] }} Row
 */

const blank = property => ({ property, from: 'field', value: '', rest: [], children: [] });

/**
 * The rows with each path added, as empty rows to fill in, unless it's already there.
 *
 * @param {Row[]} rows
 * @param {string[]} paths
 * @returns {Row[]}
 */
export function rowsWithPaths(rows, paths) {
  const next = structuredClone(rows);

  for (const path of paths) {
    let level = next;

    for (const part of path.split('.')) {
      let row = level.find(each => each.property === part);
      if (!row) {
        row = blank(part);
        level.push(row);
      }
      row.children = row.children ?? [];
      level = row.children;
    }
  }

  return next;
}
