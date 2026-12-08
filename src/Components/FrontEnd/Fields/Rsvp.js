import { useEffect, useState } from 'react';
import { __ } from '@wordpress/i18n';

import LabelArea from '../MainEle/LabelArea';

/**
 * RSVP: an attendance answer, plus how many people are coming with them.
 *
 * Two flat keys are written, never one object: the status under the field's own
 * id, and the guest count under that id with `_g` appended. Four formatters
 * downstream - the CSV cell, the response email, the chat message and the
 * Responses table - receive an answer with no schema context and can only
 * guess from its shape, so a `{status, guests}` object would reach them as
 * "going, 2", and the Responses table would print `[object Object]` and then
 * search and sort on it. Two scalars stay readable, sortable and summable
 * everywhere without a single change to those formatters.
 *
 * `onChange` therefore takes a patch of keys rather than one value; `Form.js`
 * merges it into `formData`.
 *
 * Field ids are four characters (`generateUniqueId(4)`), so a six-character
 * `<id>_g` cannot collide with a real field.
 */

/** Stored values. Fixed by the plugin so a tally survives a label rename. */
export const RSVP_STATUSES = ['going', 'not_going', 'maybe'];

/**
 * The mark on the chosen answer.
 *
 * Not decoration. Without it the only thing separating "the answer I picked"
 * from "the answer my pointer happens to be over" is a colour, which rules out
 * anybody who cannot tell those two colours apart.
 */
const Tick = () => (
	<svg className="svbRsvpTick" viewBox="0 0 20 20" fill="none" aria-hidden="true" focusable="false">
		<path d="M4 10.5 8 14.5 16 6" stroke="currentColor" strokeWidth="2.6" strokeLinecap="round" strokeLinejoin="round" />
	</svg>
);

const Rsvp = ({
	cId,
	fieldEls,
	buttonArea,
	index,
	icon,
	requiredMark,
	requiredText,
	isRequired,
	id,
	value,
	guests,
	help,
	onChange,
	goingLabel,
	notGoingLabel,
	maybeLabel,
	showMaybe = true,
	askGuests = true,
	guestLabel,
	maxGuests = 10
}) => {
	const ceiling = Math.max(0, Math.floor(Number(maxGuests) || 0));

	const choices = [
		{ value: 'going', label: goingLabel || __('Going', 'survey-form-block') },
		{ value: 'not_going', label: notGoingLabel || __('Not going', 'survey-form-block') }
	];

	if (showMaybe) {
		choices.push({ value: 'maybe', label: maybeLabel || __('Maybe', 'survey-form-block') });
	}

	const clamp = (next) => Math.max(0, Math.min(ceiling, Math.floor(Number(next) || 0)));
	const guestCount = clamp(guests);
	const guestFieldId = `svbGuests-${cId || 'svb'}-${id}`;
	const groupLabelId = `svbRsvpLabel-${cId || 'svb'}-${id}`;

	// What is in the box while it is being typed in, which is not always a
	// number: clearing it to type 12 goes through "", and clamping that to 0 on
	// every keystroke meant the field fought back. The answer itself is still
	// the clamped number - this is only what is on screen until focus leaves.
	const [draft, setDraft] = useState(String(guestCount));

	useEffect(() => setDraft(String(guestCount)), [guestCount]);

	const setStatus = (next) => {
		// Clicking the chosen answer again clears it, the way the star rating
		// clears. Without this there is no way back to "not answered".
		const status = next === value ? '' : next;

		// Guests belong to "going". Carrying them across is how a head count
		// quietly gains people who said they were not coming - the server
		// filters to Going-only as well, but the visitor should never see a
		// guest count attached to an answer that does not take guests.
		onChange({ [id]: status, [`${id}_g`]: 'going' === status ? guestCount : '' });
	};

	const setGuests = (next) => onChange({ [`${id}_g`]: clamp(next) });

	const showStepper = askGuests && ceiling > 0 && 'going' === value;

	return (
		<div className={`fieldMainArea labelPosition-${index}`}>
			<LabelArea isRequired={isRequired} labelEl={fieldEls.label} help={help} buttonArea={buttonArea} index={index} icon={icon} requiredMark={requiredMark} requiredText={requiredText} labelId={groupLabelId} />

			<div className="fieldArea svbRsvpArea">
				{/* Named after the question. An unnamed group leaves a screen
					reader announcing three buttons with nothing to say what is
					being answered. */}
				<div
					className={`svbRsvpChoices svbRsvpOf${choices.length}`}
					role="group"
					aria-labelledby={groupLabelId}
				>
					{choices.map((choice) => {
						const isSelected = value === choice.value;

						return (
							<button
								key={choice.value}
								type="button"
								className={`svbRsvpBtn is-${choice.value} ${isSelected ? 'active' : ''}`}
								aria-pressed={isSelected}
								onClick={() => setStatus(choice.value)}
							>
								<Tick />
								<span>{choice.label}</span>
							</button>
						);
					})}
				</div>

				{showStepper && (
					<div className="svbRsvpGuests">
						<span className="svbRsvpGuestLabel" id={guestFieldId}>
							{guestLabel || __('How many extra guests?', 'survey-form-block')}
						</span>

						<div className="svbRsvpStepper">
							<button
								type="button"
								className="svbRsvpStep"
								onClick={() => setGuests(guestCount - 1)}
								disabled={0 >= guestCount}
								aria-label={__('One fewer guest', 'survey-form-block')}
							>
								&minus;
							</button>

							<input
								type="number"
								className="svbRsvpGuestInput"
								inputMode="numeric"
								min="0"
								max={ceiling}
								step="1"
								value={draft}
								aria-labelledby={guestFieldId}
								onChange={(e) => {
									setDraft(e.target.value);

									// Commit only what is already a number, so
									// typing keeps working while the box is
									// momentarily empty or mid-digit.
									if ('' !== e.target.value.trim()) {
										setGuests(e.target.value);
									}
								}}
								onBlur={() => {
									setGuests(draft);
									setDraft(String(clamp(draft)));
								}}
							/>

							<button
								type="button"
								className="svbRsvpStep"
								onClick={() => setGuests(guestCount + 1)}
								disabled={guestCount >= ceiling}
								aria-label={__('One more guest', 'survey-form-block')}
							>
								+
							</button>
						</div>
					</div>
				)}
			</div>
		</div>
	);
};

export default Rsvp;
