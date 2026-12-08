/* eslint-disable no-console -- a build script reports what it did. */
/**
 * readme.txt is the single source of truth for the changelog.
 *
 * The admin dashboard used to carry its own hand-written copy in
 * src/bplugins-admin/utils/data.js, which drifted: readme.txt documented 1.2.0
 * in full while the dashboard still ended at 1.1.1, and the two descriptions of
 * 1.0.2 disagreed about what had been fixed.
 *
 * This script parses the `== Changelog ==` section of readme.txt and writes
 * src/bplugins-admin/utils/changelog.js, which data.js imports. It runs from
 * `npm start`, `npm run build` and `npm run bundle`, so the dashboard cannot
 * fall behind the readme again.
 *
 * The output shape is what bpl-tools' Changelog component expects:
 *   { version, type, list: ['<strong>Fixed:</strong> ...'] }
 * `type` becomes a CSS class on the entry, and the component turns a leading
 * <strong> label into a coloured badge.
 */

import { readFileSync, writeFileSync, mkdirSync } from 'fs';
import { dirname, resolve } from 'path';
import { fileURLToPath } from 'url';

const ROOT = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const SOURCE = resolve(ROOT, 'readme.txt');
const TARGET = resolve(ROOT, 'src/bplugins-admin/utils/changelog.js');

/**
 * Labels that become a badge. Anything else is left as plain text rather than
 * guessed at, so an ordinary sentence that happens to contain a colon is not
 * mistaken for a label. A label may carry a qualifier, as in "Security (Pro)".
 */
const LABELS = [
	'new', 'added', 'add',
	'fixed', 'fix',
	'improved', 'improvement', 'improve',
	'changed', 'change',
	'security',
	'removed', 'remove',
	'updated', 'update',
	'deprecated',
	'performance',
	'accessibility'
];

/** Labels that are corrective rather than additive; an entry made only of these is a "fix" release. */
const CORRECTIVE = new Set(['fixed', 'fix', 'security', 'removed', 'remove', 'deprecated']);

const MONTHS = {
	jan: 'January', feb: 'February', mar: 'March', apr: 'April',
	may: 'May', jun: 'June', jul: 'July', aug: 'August',
	sep: 'September', sept: 'September', oct: 'October',
	nov: 'November', dec: 'December'
};

/**
 * Pull the `== Changelog ==` body out of readme.txt, stopping at the next
 * top-level section (`== Upgrade Notice ==`).
 */
const extractSection = (readme) => {
	const lines = readme.split(/\r?\n/);
	const start = lines.findIndex(line => /^==\s*Changelog\s*==\s*$/i.test(line));

	if (start === -1) {
		throw new Error('readme.txt has no "== Changelog ==" section');
	}

	const rest = lines.slice(start + 1);
	const end = rest.findIndex(line => /^==\s*[^=]+\s*==\s*$/.test(line));

	return end === -1 ? rest : rest.slice(0, end);
};

/**
 * "1.0.0 -  13 Jan, 2025" -> "1.0.0 – 13 January 2025".
 *
 * The readme is written by hand, so spacing, the comma before the year and
 * abbreviated month names all vary between entries; the dashboard shows one
 * consistent form.
 */
const normaliseVersion = (raw) => {
	const heading = raw.trim().replace(/\s+/g, ' ');
	const split = heading.match(/^(\S+)\s*[-–—]\s*(.+)$/);

	if (!split) {
		return heading;
	}

	const [, number, rawDate] = split;
	const date = rawDate
		.replace(/,\s*(\d{4})$/, ' $1')
		.replace(/\b([A-Za-z]{3,4})\b\.?/g, (match, word) => MONTHS[word.toLowerCase()] || match)
		.replace(/\s+/g, ' ')
		.trim();

	return `${number} – ${date}`;
};

/** Escape the few characters that would otherwise be read as markup, leaving existing entities alone. */
const escapeHTML = (text) => text
	.replace(/&(?!#?[a-zA-Z0-9]+;)/g, '&amp;')
	.replace(/</g, '&lt;')
	.replace(/>/g, '&gt;');

/**
 * Turn one readme bullet into one dashboard list item.
 *
 * Readme bullets end in a semicolon and mark code with backticks, both of which
 * are readme conventions rather than anything the dashboard should show.
 */
const toListItem = (raw) => {
	let text = raw.trim().replace(/[;\s]+$/, '');

	if (!text) {
		return null;
	}

	const label = text.match(new RegExp(`^(${LABELS.join('|')})(\\s*\\([^)]+\\))?\\s*:\\s*`, 'i'));
	let kind = null;

	if (label) {
		kind = label[1].toLowerCase();
		text = text.slice(label[0].length);
	}

	let html = escapeHTML(text).replace(/`([^`]+)`/g, '<code>$1</code>');

	if (!/[.!?]$/.test(html)) {
		html += '.';
	}

	if (label) {
		const shown = label[1].replace(/^./, c => c.toUpperCase()) + (label[2] ? ' ' + label[2].trim() : '');
		html = `<strong>${shown}:</strong> ${html}`;
	}

	return { html, kind };
};

const parse = (lines) => {
	const entries = [];
	let current = null;

	for (const line of lines) {
		const heading = line.match(/^=\s*([^=].*?)\s*=\s*$/);

		if (heading) {
			current = { version: normaliseVersion(heading[1]), type: 'update', list: [], kinds: [] };
			entries.push(current);
			continue;
		}

		if (!current) {
			continue;
		}

		const bullet = line.match(/^\s*[*-]\s+(.*)$/);

		if (bullet) {
			const item = toListItem(bullet[1]);

			if (item) {
				current.list.push(item.html);
				current.kinds.push(item.kind);
			}
			continue;
		}

		// A wrapped bullet: fold it back into the item above.
		if (line.trim() && current.list.length) {
			const last = current.list.length - 1;
			current.list[last] = current.list[last].replace(/\.$/, '') + ' ' + escapeHTML(line.trim().replace(/[;\s]+$/, '')) + '.';
		}
	}

	return entries
		.filter(entry => entry.list.length)
		.map(({ version, list, kinds }) => ({
			version,
			type: kinds.every(kind => kind && CORRECTIVE.has(kind)) ? 'fix' : 'update',
			list
		}));
};

const render = (entries) => `/**
 * GENERATED FILE - do not edit.
 *
 * Written by scripts/sync-changelog.mjs from the "== Changelog ==" section of
 * readme.txt, which is the single source of truth. Edit readme.txt and run
 * \`npm run sync:changelog\` (or any build) to refresh this file.
 */

export const changelogs = ${JSON.stringify(entries, null, '\t').replace(/\n/g, '\n')};

export default changelogs;
`;

const section = extractSection(readFileSync(SOURCE, 'utf8'));
const entries = parse(section);

if (!entries.length) {
	throw new Error('No changelog entries parsed from readme.txt - refusing to write an empty changelog');
}

/**
 * Every bullet in the section must survive into exactly one list item. Without
 * this, a readme the parser does not understand would quietly ship a short
 * changelog instead of failing the build.
 */
const bullets = section.filter(line => /^\s*[*-]\s+\S/.test(line)).length;
const items = entries.reduce((total, entry) => total + entry.list.length, 0);

if (bullets !== items) {
	throw new Error(`readme.txt has ${bullets} changelog bullets but ${items} were parsed - refusing to write a changelog that drops entries`);
}

const output = render(entries);
let existing = null;

try {
	existing = readFileSync(TARGET, 'utf8');
} catch {
	existing = null;
}

if (existing === output) {
	console.log(`changelog: up to date (${entries.length} releases, ${entries[0].version})`);
} else {
	mkdirSync(dirname(TARGET), { recursive: true });
	writeFileSync(TARGET, output);
	console.log(`changelog: synced ${entries.length} releases from readme.txt (latest ${entries[0].version})`);
}
