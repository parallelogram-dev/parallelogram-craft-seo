/**
 * Builds the compact schema.org vocabulary the profile editor browses (types with their parents,
 * properties with the types they apply to and expect) from schema.org's published JSON-LD release.
 *
 *   curl -L -o schemaorg.jsonld https://schema.org/version/latest/schemaorg-current-https.jsonld
 *   node scripts/build-schemaorg.mjs schemaorg.jsonld 30.1
 *
 * Writes src/web/assets/cp/dist/schemaorg.json, which is committed so installs need no network.
 * Pending and retired terms are left out. Schema.org's vocabulary is CC BY-SA 3.0 (see
 * THIRD-PARTY-NOTICES.md).
 */
import { readFileSync, writeFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { compactVocabulary } from '../src/web/assets/cp/dist/schema-vocabulary.js';

const [source, version] = process.argv.slice(2);

if (!source || !version) {
  console.error('Usage: node scripts/build-schemaorg.mjs <schemaorg-current-https.jsonld> <version>');
  process.exit(1);
}

const graph = JSON.parse(readFileSync(source, 'utf8'))['@graph'];
const out = resolve(dirname(fileURLToPath(import.meta.url)), '../src/web/assets/cp/dist/schemaorg.json');
const vocabulary = compactVocabulary(graph, version);

writeFileSync(out, JSON.stringify(vocabulary));
console.log(`Wrote ${Object.keys(vocabulary.types).length} types and ${Object.keys(vocabulary.properties).length} properties to ${out}`);
