/**
 * The RSVP summary card.
 *
 * This is the one card on the screen whose numbers deliberately do not tie back
 * to the row count on the Responses tab, so the caption that explains why is
 * part of the feature rather than decoration - and the shares have to run over
 * people, not responses, or they read as nonsense (three bars totalling 62
 * drawn as percentages of 71).
 */

import { TextDecoder, TextEncoder } from 'node:util';

// jsdom here ships without these two, and react-dom/server reaches for them as
// it loads. `import` is hoisted, so the module is pulled in with require()
// below - after the globals exist.
global.TextEncoder = global.TextEncoder || TextEncoder;
global.TextDecoder = global.TextDecoder || TextDecoder;

const { renderToStaticMarkup } = require('react-dom/server');
const { RsvpBody } = require('../Summary');

/** @param {Object} over Fields to override on a healthy card. */
const card = (over = {}) => ({
	id: 'rsvp',
	label: 'Are you coming?',
	type: 'rsvp',
	kind: 'rsvp',
	answered: 71,
	people: 62,
	going: 47,
	guests: 65,
	attendees: 112,
	asksGuests: true,
	deduped: true,
	options: [
		{ label: 'Going', count: 47 },
		{ label: 'Not going', count: 6 },
		{ label: 'Maybe', count: 9 }
	],
	...over
});

const html = (over) => renderToStaticMarkup(<RsvpBody q={card(over)} />);

describe('RsvpBody', () => {
	test('leads with the head count, and shows what it is made of', () => {
		const out = html();

		expect(out).toContain('112');
		expect(out).toContain('Expected attendees');
		expect(out).toContain('47');
		expect(out).toContain('Guests they bring');
	});

	test('shares are worked out over people, not responses', () => {
		// 47 of 62 people is 76%. Over 71 responses it would read 66%, which is
		// the number nothing else on the screen agrees with.
		expect(html()).toContain('76%');
		expect(html()).not.toContain('66%');
	});

	test('says that repeat RSVPs were merged, and how many', () => {
		const out = html();

		expect(out).toContain('62 people');
		expect(out).toContain('71 responses');
		expect(out).toContain('newest RSVP from each email address');
	});

	test('stays quiet when nothing was merged', () => {
		// 62 of 62: there is no discrepancy to explain, so explaining it is noise.
		expect(html({ answered: 62 })).not.toContain('newest RSVP from each email address');
	});

	test('without an email question it says the count is per response', () => {
		const out = html({ deduped: false });

		expect(out).toContain('Add an Email question');
		expect(out).not.toContain('newest RSVP from each email address');
	});

	test('hides the head count when the question does not ask for guests', () => {
		const out = html({ asksGuests: false, guests: 0, attendees: 47 });

		expect(out).not.toContain('Expected attendees');
		expect(out).toContain('Going');
	});

	test('renders with no responses at all rather than dividing by zero', () => {
		const out = html({
			answered: 0, people: 0, going: 0, guests: 0, attendees: 0,
			options: [{ label: 'Going', count: 0 }, { label: 'Not going', count: 0 }, { label: 'Maybe', count: 0 }]
		});

		expect(out).toContain('0%');
		expect(out).not.toContain('NaN');
	});

	// The bars carry the same four colours as the pills on the attendee list
	// directly beneath them. Keyed on the stored value, because the label is
	// whatever the author last called it.
	test('colours each bar by the stored answer, not its label', () => {
		const out = html({
			options: [
				{ value: 'going', label: 'Count me in', count: 47 },
				{ value: 'waitlist', label: 'Standby', count: 4 },
				{ value: 'not_going', label: 'Sorry, no', count: 6 }
			]
		});

		expect(out).toContain('svbBarFill is-going');
		expect(out).toContain('svbBarFill is-waitlist');
		expect(out).toContain('svbBarFill is-not_going');

		// Renaming the answers changed nothing about the colours.
		expect(out).toContain('Count me in');
	});

	test('an option with no stored value still draws a bar', () => {
		// Summaries cached before the value was carried, and any card that is
		// not RSVP, have labels only. A missing tone must not leave `is-
		// undefined` in the class list.
		const out = html({ options: [{ label: 'Going', count: 47 }] });

		expect(out).toContain('svbBarFill');
		expect(out).not.toContain('undefined');
	});

	// "0 / 112 seats left" is the one number here that changes what the
	// organiser does next, and the class marking it had no rule behind it for
	// its whole first release.
	test('marks a full event on the seats-left figure', () => {
		expect(html({ capacity: 112, seatsLeft: 0 })).toContain('isFull');
		expect(html({ capacity: 112, seatsLeft: 9 })).not.toContain('isFull');
	});
});
