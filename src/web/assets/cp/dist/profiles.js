/**
 * Social profiles, as the site values page sees them: which network an address is on, and which
 * rows have an address on a different network than the one chosen. Matches SocialNetwork.php.
 */

/**
 * The network an address is on, or "other".
 *
 * @param {string} url
 * @param {Record<string, string[]>} hosts Hosts by network, without www.
 * @returns {string}
 */
export function detectNetwork(url, hosts) {
  let host = '';

  try {
    host = new URL(String(url).trim()).hostname.toLowerCase().replace(/^(www|m|mobile)\./, '');
  } catch {
    return 'other';
  }

  for (const [network, list] of Object.entries(hosts)) {
    if (list.includes(host)) return network;
  }

  return 'other';
}

/**
 * The network a row should have once its address is typed: the detected one when the row has no
 * network yet (or still has the one detected from its previous address), otherwise the row's own.
 *
 * @param {string} current The row's network, or "".
 * @param {string} previousUrl The address before this change.
 * @param {string} url The address now.
 * @param {Record<string, string[]>} hosts
 * @returns {string}
 */
export function prefilledNetwork(current, previousUrl, url, hosts) {
  const detected = detectNetwork(url, hosts);

  if (current === '' || current === detectNetwork(previousUrl, hosts)) {
    return detected === 'other' && current !== '' ? current : detected;
  }

  return current;
}

/**
 * A note for each row whose address is on a different network than the one chosen.
 *
 * @param {Array<{ type: string, url: string }>} rows
 * @param {Record<string, string[]>} hosts
 * @param {Record<string, string>} labels Network labels by network.
 * @returns {string[]}
 */
export function mismatchNotes(rows, hosts, labels) {
  const notes = [];

  for (const row of rows) {
    if (!row.url || !row.type || row.type === 'other') continue;

    const detected = detectNetwork(row.url, hosts);
    if (detected === row.type) continue;

    const label = labels[row.type] ?? row.type;
    notes.push(
      detected === 'other'
        ? `The ${label} profile’s address isn’t on ${label}.`
        : `The ${label} profile’s address looks like ${labels[detected] ?? detected}’s.`,
    );
  }

  return notes;
}
