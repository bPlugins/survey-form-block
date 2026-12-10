import { useState } from 'react';
import { __ } from '@wordpress/i18n';

import Table from './Table';
import Notifications from './Notifications';
import Channels from './Channels';
import DeliveryWarning from './DeliveryWarning';

/**
 * The Survey Responses screen, split into two tabs.
 *
 * Responses are per-survey data; notification settings are global and apply to
 * every survey on the site. Stacking them made the screen open on two panels of
 * settings before the data the page is named after, and left the survey picker
 * sitting under controls it had nothing to do with.
 *
 * Both tabs stay mounted and are hidden rather than unmounted, so switching
 * back does not throw away the responses already fetched, the search being
 * typed, or the page being read.
 */
const TABS = [
	{ id: 'responses', label: __('Responses', 'survey-form-block') },
	{ id: 'notifications', label: __('Notifications', 'survey-form-block') }
];

const Screen = () => {
	const [tab, setTab] = useState('responses');

	// A delivery failure is worth seeing whichever tab is open, so the warning
	// sits above them rather than inside the one that explains it.
	const hasTrouble = !!window.bpsvbData?.channels?.trouble;

	return <>
		<DeliveryWarning />

		<div className="svbAdmin svbTabs">
			<nav className="svbTabBar" role="tablist" aria-label={__('Survey responses', 'survey-form-block')}>
				{TABS.map(item => <button
					key={item.id}
					type="button"
					role="tab"
					id={`svbTab_${item.id}`}
					aria-selected={tab === item.id}
					aria-controls={`svbPanel_${item.id}`}
					className={tab === item.id ? 'isActive' : ''}
					onClick={() => setTab(item.id)}
				>
					{item.label}
					{'notifications' === item.id && hasTrouble && <span className="svbTabDot" aria-label={__('Something is failing', 'survey-form-block')} />}
				</button>)}
			</nav>
		</div>

		<div id="svbPanel_responses" role="tabpanel" aria-labelledby="svbTab_responses" hidden={'responses' !== tab}>
			<Table />
		</div>

		<div id="svbPanel_notifications" role="tabpanel" aria-labelledby="svbTab_notifications" hidden={'notifications' !== tab}>
			<Notifications />
			<Channels />
		</div>
	</>;
};

export default Screen;
