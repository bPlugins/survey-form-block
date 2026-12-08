import { useState } from 'react';
import { __, _n, sprintf } from '@wordpress/i18n';

/**
 * The attendee list: one line per person, Going first.
 *
 * Deliberately not the Responses tab. That one lists every row, which is right
 * - a response is a record, and hiding the duplicates would be hiding data.
 * This answers the other question an organiser has, "who is actually coming",
 * which is one line per person with their newest answer and their guests. The
 * two disagree on purpose, so showing either in place of the other would be
 * wrong whichever way round it was done.
 *
 * It is loaded on demand rather than with the summary: it re-reads every
 * response to work out the roster, and most people opening the Summary want
 * the numbers, not the list.
 */

const number = new Intl.NumberFormat(undefined, { maximumFractionDigits: 0 });

const Roster = ({ formId }) => {
	const [state, setState] = useState({ status: 'idle', data: null, message: '' });

	const load = () => {
		setState({ status: 'loading', data: null, message: '' });

		const params = new URLSearchParams({
			action: 'svb_rsvp_roster',
			nonce: window.svbData?.nonce || '',
			form_id: formId
		});

		fetch(`${window.svbData?.ajaxUrl}?${params}`, { credentials: 'same-origin' })
			.then(res => res.json())
			.then(res => {
				if (!res?.success) {
					setState({ status: 'error', data: null, message: 'string' === typeof res?.data ? res.data : '' });
					return;
				}

				setState({ status: 'ready', data: res.data, message: '' });
			})
			.catch(() => setState({ status: 'error', data: null, message: '' }));
	};

	if ('idle' === state.status) {
		return <p className="svbCardNote">
			<button type="button" className="svbLinkButton" onClick={load}>
				{__('See who is coming', 'survey-form-block')}
			</button>
		</p>;
	}

	if ('loading' === state.status) {
		return <p className="svbCardNote">{__('Working out the attendee list…', 'survey-form-block')}</p>;
	}

	if ('error' === state.status) {
		return <p className="svbCardNote isError" role="alert">
			{state.message || __('Could not load the attendee list.', 'survey-form-block')}
		</p>;
	}

	const { people, nameLabel, responses, deduped } = state.data;

	const csvUrl = `${window.svbData?.exportUrl}?${new URLSearchParams({
		action: 'svb_rsvp_roster_csv',
		form_id: formId,
		_wpnonce: window.svbData?.nonce || ''
	})}`;

	return <div className="svbRoster">
		<div className="svbRosterHead">
			<strong>
				{sprintf(
					/* translators: %s: number of people. */
					_n('%s person replied', '%s people replied', people.length, 'survey-form-block'),
					number.format(people.length)
				)}
				{deduped && people.length !== responses && ` · ${sprintf(
					/* translators: %s: how many responses were received, already formatted. */
					_n('%s response', '%s responses', responses, 'survey-form-block'),
					number.format(responses)
				)}`}
			</strong>

			<a className="svbLinkButton" href={csvUrl}>{__('Download as CSV', 'survey-form-block')}</a>
		</div>

		<table className="svbRosterTable">
			<thead>
				<tr>
					<th scope="col">{__('Answer', 'survey-form-block')}</th>
					{'' !== nameLabel && <th scope="col">{nameLabel}</th>}
					<th scope="col">{__('Email', 'survey-form-block')}</th>
					<th scope="col" className="isNum">{__('Guests', 'survey-form-block')}</th>
					<th scope="col" className="isNum">{__('Seats', 'survey-form-block')}</th>
					<th scope="col">{__('Answered', 'survey-form-block')}</th>
				</tr>
			</thead>
			<tbody>
				{people.map((person, i) => <tr key={i} className={`is-${person.status}`}>
					<td><span className={`svbRosterPill is-${person.status}`}>{person.label}</span></td>
					{'' !== nameLabel && <td>{person.name}</td>}
					<td>{person.email || <span className="svbMuted">{__('Not given', 'survey-form-block')}</span>}</td>
					<td className="isNum">{number.format(person.guests)}</td>
					<td className="isNum">{number.format(person.seats)}</td>
					<td>{(person.at || '').slice(0, 10)}</td>
				</tr>)}
			</tbody>
		</table>

		{!deduped && <p className="svbCardNote">
			{__('This survey has no Email question, so every response is listed as its own person. Add one and repeat replies will merge.', 'survey-form-block')}
		</p>}
	</div>;
};

export default Roster;
