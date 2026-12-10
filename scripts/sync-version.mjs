/* eslint-disable no-console -- a build script reports what it did. */
/**
 * The plugin header is the only place a version number is written by hand.
 *
 * It used to be written in four: the header, the BPSVB_PLUGIN_VERSION
 * constant, src/block.json and package.json. In 1.3.0 two of them were missed,
 * and the consequences were not cosmetic. The constant is the `$ver` argument
 * on every script and style, so every asset still went out as
 *
 *     build/admin-script.js?ver=1.2.0
 *
 * which is byte-identical to the URL a 1.2.0 user's browser had already
 * cached. They received the new PHP with the old JavaScript: no Notifications
 * tab, no delivery warning, until a hard refresh. The Demo & Help dashboard
 * also reads the constant, so it announced itself as v1.2.0.
 *
 * This copies the header version into the other three on every build. Edit the
 * header; everything else follows.
 */

import { readFileSync, writeFileSync } from 'fs';
import { dirname, resolve } from 'path';
import { fileURLToPath } from 'url';

const ROOT = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const MAIN = resolve(ROOT, 'survey-form-block.php');

const php = readFileSync(MAIN, 'utf8');
const header = php.match(/^[ \t]*\*[ \t]*Version:[ \t]*([0-9]+(?:\.[0-9]+)*)/m);

if (!header) {
	throw new Error('survey-form-block.php: no "Version:" line in the plugin header');
}

const version = header[1];
const changed = [];

/* ---- the constant, which is also the asset cache-buster ---- */
// A plain string since 1.4.2 (before, it switched to time() on localhost).
const CONSTANT = /(define\(\s*'BPSVB_PLUGIN_VERSION',\s*')([0-9]+(?:\.[0-9]+)*)('\s*\)\s*;)/;

if (!CONSTANT.test(php)) {
	throw new Error('survey-form-block.php: BPSVB_PLUGIN_VERSION was not where it was expected');
}

const phpOut = php.replace(CONSTANT, (whole, before, found, after) => {
	if (found !== version) {
		changed.push(`BPSVB_PLUGIN_VERSION ${found} -> ${version}`);
	}
	return before + version + after;
});

if (phpOut !== php) {
	writeFileSync(MAIN, phpOut);
}

/* ---- block.json and package.json ---- */
for (const rel of ['src/block.json', 'package.json']) {
	const path = resolve(ROOT, rel);
	const text = readFileSync(path, 'utf8');
	const found = text.match(/"version":\s*"([^"]+)"/);

	if (!found) {
		throw new Error(`${rel}: no "version" field`);
	}

	if (found[1] === version) {
		continue;
	}

	// Replace only the first occurrence, which is the package's own version;
	// a dependency could carry the same shape further down.
	writeFileSync(path, text.replace(/"version":\s*"[^"]+"/, `"version": "${version}"`));
	changed.push(`${rel} ${found[1]} -> ${version}`);
}

/* ---- readme.txt Stable tag is a release decision, so only report on it ---- */
const readme = readFileSync(resolve(ROOT, 'readme.txt'), 'utf8');
const stable = readme.match(/^Stable tag:\s*(\S+)/m);

console.log(
	changed.length
		? `version: header is ${version}; synced ${changed.join(', ')}`
		: `version: ${version} everywhere, nothing to change`
);

if (stable && stable[1] !== version) {
	console.log(`version: NOTE readme.txt Stable tag is ${stable[1]}, header is ${version} - intentional only while unreleased`);
}
