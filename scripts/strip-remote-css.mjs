/* eslint-disable no-console -- a build script reports what it did. */
/**
 * Removes remote resources from the compiled stylesheets.
 *
 * The admin styles pulled Roboto from fonts.googleapis.com, which means every
 * admin page load reached out to a third party and carried the visitor's IP
 * address there. WordPress.org asks plugins not to load remote resources, and
 * a webfont is the usual way that happens by accident.
 *
 * It arrives from two places - this plugin's own admin.scss and bpl-tools'
 * Admin/style.scss - and the second is shared with several sibling products,
 * so removing it at the source would mean changing a library this plugin does
 * not own. Stripping it from the build instead fixes it here without reaching
 * into shared code, and keeps working if another import appears later.
 *
 * Nothing is lost visually beyond the typeface: `$font` already declares
 * `'Roboto', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif`, so
 * the stack simply resolves one step further along - to the same font the
 * WordPress admin itself uses.
 *
 * The script then asserts that no remote reference survives, so this cannot
 * quietly regress.
 */

import { readFileSync, writeFileSync, readdirSync, statSync } from 'fs';
import { dirname, join, resolve } from 'path';
import { fileURLToPath } from 'url';

const ROOT = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const BUILD = resolve(ROOT, 'build');

/** `@import url(https://...)` and the bare `@import "https://..."` form. */
const REMOTE_IMPORT = /@import\s+(?:url\(\s*)?["']?https?:\/\/[^"')]+["']?\s*\)?\s*;?/gi;

/** Anything still pointing off-site once the imports are gone. */
const REMAINING = /(?:@import[^;]*|url\(\s*["']?)https?:\/\//i;

const cssFiles = (dir, acc = []) => {
	let entries;

	try {
		entries = readdirSync(dir);
	} catch {
		return acc;
	}

	for (const name of entries) {
		const abs = join(dir, name);

		if (statSync(abs).isDirectory()) {
			cssFiles(abs, acc);
			continue;
		}

		if (name.endsWith('.css')) {
			acc.push(abs);
		}
	}

	return acc;
};

const files = cssFiles(BUILD);

if (!files.length) {
	console.log('remote css: no stylesheets built yet, nothing to do');
	process.exit(0);
}

let stripped = 0;
const touched = [];
const offenders = [];

for (const file of files) {
	const before = readFileSync(file, 'utf8');
	const after = before.replace(REMOTE_IMPORT, '');

	if (after !== before) {
		writeFileSync(file, after);
		stripped += (before.match(REMOTE_IMPORT) || []).length;
		touched.push(file.slice(BUILD.length + 1).split('\\').join('/'));
	}

	const match = after.match(REMAINING);

	if (match) {
		offenders.push(`${file.slice(BUILD.length + 1)}: ${match[0]}`);
	}
}

if (offenders.length) {
	throw new Error(
		'a stylesheet still reaches off-site after stripping imports:\n  ' +
		offenders.join('\n  ') +
		'\nWordPress.org asks plugins not to load remote resources. Bundle it instead.'
	);
}

console.log(
	stripped
		? `remote css: stripped ${stripped} remote import(s) from ${touched.join(', ')}`
		: `remote css: clean (${files.length} stylesheets checked)`
);
