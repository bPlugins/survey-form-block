import { useState } from 'react';
import { __, _n, sprintf } from '@wordpress/i18n';

/**
 * Chat destinations: where a response goes besides email.
 *
 * Built around one rule learned the hard way - never promise delivery without
 * proving it. Each destination shows what actually happened on its last
 * attempt, and a test send is always one click away.
 *
 * Credentials are write-only here. The server returns a masked description of
 * where a destination points, never the webhook URL or bot token, and an empty
 * secret field on save means "keep the one you have".
 */

const MODES = [
	{ value: 'first', label: __('First response only', 'survey-form-block'), hint: __('One message the first time a survey is answered.', 'survey-form-block') },
	{ value: 'each', label: __('Every response', 'survey-form-block'), hint: __('A message each time, up to 60 an hour.', 'survey-form-block') },
	{ value: 'off', label: __('Paused', 'survey-form-block'), hint: __('Keep the settings, send nothing.', 'survey-form-block') }
];

/**
 * Per-service identity and setup wording.
 *
 * The tile is the service's own colour with a neutral glyph rather than its
 * logo: the name sits right beside it, so nothing is gained by reproducing a
 * trademark, and one shape across all three keeps the list even.
 */
const SERVICES = {
	slack: {
		colour: '#4A154B',
		blurb: __('Post into a workspace channel.', 'survey-form-block'),
		steps: [
			__('In Slack, create an app for your workspace (or reuse one).', 'survey-form-block'),
			__('Turn on Incoming Webhooks and add one to the channel you want.', 'survey-form-block'),
			__('Copy the webhook URL it gives you and paste it below.', 'survey-form-block')
		],
		fields: [{ key: 'url', label: __('Webhook URL', 'survey-form-block'), placeholder: 'https://hooks.slack.com/services/…', secret: true }]
	},
	discord: {
		colour: '#5865F2',
		blurb: __('Post into a server channel.', 'survey-form-block'),
		steps: [
			__('Open Server Settings → Integrations → Webhooks.', 'survey-form-block'),
			__('Create a webhook and choose the channel it should post to.', 'survey-form-block'),
			__('Copy the webhook URL and paste it below.', 'survey-form-block')
		],
		fields: [{ key: 'url', label: __('Webhook URL', 'survey-form-block'), placeholder: 'https://discord.com/api/webhooks/…', secret: true }]
	},
	telegram: {
		colour: '#26A5E4',
		blurb: __('Message yourself or a group.', 'survey-form-block'),
		steps: [
			__('Message @BotFather on Telegram and send /newbot.', 'survey-form-block'),
			__('Paste the token it gives you below.', 'survey-form-block'),
			__('Add the bot to your group (or message it directly), send /start, then press Detect.', 'survey-form-block')
		],
		fields: [
			{ key: 'token', label: __('Bot token', 'survey-form-block'), placeholder: '123456789:AA…', secret: true },
			{ key: 'chat_id', label: __('Chat', 'survey-form-block'), placeholder: '-1001234567890', secret: false }
		]
	}
};

const Tile = ({ channel, size = 32 }) => <span
	className="svbServiceTile"
	style={{ background: SERVICES[channel]?.colour || '#5E5872', width: size, height: size }}
	aria-hidden="true"
>
	<svg viewBox="0 0 24 24" width={size * 0.55} height={size * 0.55} fill="none" stroke="#fff" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
		<path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 9.9 9.9 0 0 1-4-.8L3 21l1.9-4.6A8.4 8.4 0 0 1 12 3a8.4 8.4 0 0 1 9 8.5z" />
	</svg>
</span>;

/**
 * The values an RSVP response can hold.
 *
 * Generic wording on purpose: a destination is global, but each survey names
 * its own answers, so "Yes, count me in" on one event and "I'll be there" on
 * another are both this list's `going`.
 */
const RSVP_STATUSES = [
	{ value: 'going', label: __('Going', 'survey-form-block') },
	{ value: 'not_going', label: __('Not going', 'survey-form-block') },
	{ value: 'maybe', label: __('Maybe', 'survey-form-block') },
	{ value: 'waitlist', label: __('Waiting list', 'survey-form-block') }
];

const post = (action, data, nonce) => {
	const body = new FormData();
	body.append('action', action);
	body.append('nonce', nonce);

	Object.keys(data).forEach(key => {
		const value = data[key];

		if (null !== value && 'object' === typeof value) {
			Object.keys(value).forEach(inner => body.append(`${key}[${inner}]`, value[inner]));
			return;
		}

		body.append(key, value);
	});

	return fetch(window.svbData.ajaxUrl, { method: 'POST', credentials: 'same-origin', body }).then(r => r.json());
};

/** The one-line verdict shown under a destination. */
const Status = ({ state }) => {
	if (!state) {
		return <span className="svbChip svbChipIdle">{__('Not tested yet', 'survey-form-block')}</span>;
	}

	if ('sent' === state.status) {
		return <span className="svbChip svbChipOk">{sprintf(
			/* translators: %s: date and time of the last successful delivery. */
			__('Delivered %s', 'survey-form-block'),
			state.at
		)}</span>;
	}

	if ('retry' === state.status) {
		return <span className="svbChip svbChipWarn">{__('Retrying…', 'survey-form-block')}</span>;
	}

	return <span className="svbChip svbChipBad">{sprintf(
		/* translators: 1: date and time, 2: reason given by the service. */
		__('Failed %1$s — %2$s', 'survey-form-block'),
		state.at,
		state.error || __('no reason given', 'survey-form-block')
	)}</span>;
};

const Channels = () => {
	const boot = window.svbData?.channels;

	const [destinations, setDestinations] = useState(boot?.destinations || []);
	const [status, setStatus] = useState(boot?.status || {});
	const [editing, setEditing] = useState(null);
	const [busy, setBusy] = useState(false);
	const [notice, setNotice] = useState(null);
	const [chats, setChats] = useState(null);
	const [confirming, setConfirming] = useState(null);

	if (!boot || !boot.available?.length) {
		return null;
	}

	const nonce = boot.nonce;
	// Routing by RSVP answer is part of Survey Form Block Pro, which says so here.
	const hasRsvpRouting = !!boot.proFeatures?.rsvpRouting;
	const sending = destinations.filter(d => 'off' !== d.mode).length;

	const absorb = (data) => {
		setDestinations(data.destinations || []);
		setStatus(data.status || {});
	};

	const start = (channel) => {
		setEditing({ id: '', channel, label: '', mode: 'first', includeAnswers: false, rsvpStatuses: [], config: {} });
		setChats(null);
		setNotice(null);
		setConfirming(null);
	};

	const save = (e) => {
		e.preventDefault();
		setBusy(true);
		setNotice(null);

		post('svb_notify_save', {
			id: editing.id,
			channel: editing.channel,
			label: editing.label,
			mode: editing.mode,
			include_answers: editing.includeAnswers ? 'true' : 'false',
			// One field, not an array: an empty array appends nothing to a
			// FormData, and the server would read that as "unchanged" rather
			// than "cleared".
			rsvpStatuses: (editing.rsvpStatuses || []).join(','),
			config: editing.config
		}, nonce).then(res => {
			if (!res?.success) {
				setNotice({ type: 'error', text: res?.data || __('That could not be saved.', 'survey-form-block') });
				return;
			}

			absorb(res.data);
			setEditing(null);
			setChats(null);
			setNotice({ type: 'ok', text: __('Saved. Send a test to make sure it works.', 'survey-form-block') });
		}).catch(() => setNotice({ type: 'error', text: __('Could not reach the server.', 'survey-form-block') }))
			.finally(() => setBusy(false));
	};

	const test = (id) => {
		setBusy(true);
		setNotice(null);

		post('svb_notify_test', { id }, nonce).then(res => {
			const payload = res?.data || {};
			if (payload.destinations) { absorb(payload); }
			setNotice({
				type: res?.success ? 'ok' : 'error',
				text: payload.message || (res?.success
					? __('Test message sent.', 'survey-form-block')
					: __('The test message did not get through.', 'survey-form-block'))
			});
		}).catch(() => setNotice({ type: 'error', text: __('Could not reach the server.', 'survey-form-block') }))
			.finally(() => setBusy(false));
	};

	const remove = (id) => {
		setBusy(true);
		setConfirming(null);

		post('svb_notify_remove', { id }, nonce).then(res => {
			if (res?.success) { absorb(res.data); }
			setNotice(res?.success
				? { type: 'ok', text: __('Destination removed.', 'survey-form-block') }
				: { type: 'error', text: res?.data || __('That could not be removed.', 'survey-form-block') });
		}).finally(() => setBusy(false));
	};

	const detect = () => {
		setBusy(true);
		setNotice(null);

		post('svb_notify_detect_chat', { id: editing.id, token: editing.config.token || '' }, nonce).then(res => {
			if (!res?.success) {
				setNotice({ type: 'error', text: res?.data || __('No chats found.', 'survey-form-block') });
				return;
			}

			setChats(res.data.chats);
		}).catch(() => setNotice({ type: 'error', text: __('Could not reach the server.', 'survey-form-block') }))
			.finally(() => setBusy(false));
	};

	const service = editing ? SERVICES[editing.channel] : null;
	const channelName = (id) => boot.available.find(c => c.id === id)?.label || id;

	return <div className="svbAdmin svbChannels">
		<div className="svbPanel">

			<header className="svbChannelsHead">
				<div>
					<h2>{__('Send responses to a chat', 'survey-form-block')}</h2>
					<p>{__('A message arrives the moment someone answers. No mail server involved, so this works on hosts where email does not.', 'survey-form-block')}</p>
				</div>
				{!!destinations.length && <span className="svbCount">{sprintf(
					/* translators: %s: number of destinations that are switched on. */
					_n('%s sending', '%s sending', sending, 'survey-form-block'),
					sending
				)}</span>}
			</header>

			{!destinations.length && !editing && <div className="svbChannelsEmpty">
				<p>{__('Nothing set up yet. Pick a service to get started — it takes about a minute.', 'survey-form-block')}</p>
			</div>}

			{!editing && <div className="svbServiceCards">
				{boot.available.map(channel => <button
					key={channel.id}
					type="button"
					className="svbServiceCard"
					disabled={busy}
					onClick={() => start(channel.id)}
				>
					<Tile channel={channel.id} size={36} />
					<span className="svbServiceName">{channel.label}</span>
					<span className="svbServiceBlurb">{SERVICES[channel.id]?.blurb}</span>
					<span className="svbServiceAdd">{__('Connect', 'survey-form-block')}</span>
				</button>)}
			</div>}

			{!!destinations.length && <ul className="svbDestList">
				{destinations.map(destination => {
					const mode = MODES.find(m => m.value === destination.mode);

					return <li key={destination.id} className={destination.active ? '' : 'isDormant'} style={{ '--svbService': SERVICES[destination.channel]?.colour }}>
						<Tile channel={destination.channel} />

						<div className="svbDestMain">
							<div className="svbDestTitle">
								<strong>{destination.label}</strong>
								<span className="svbDestService">{channelName(destination.channel)}</span>
							</div>

							<div className="svbDestTarget">{destination.target}</div>

							<div className="svbDestMeta">
								<Status state={status[destination.id]} />
								<span className="svbDot">·</span>
								<span>{mode ? mode.label : destination.mode}</span>
								<span className="svbDot">·</span>
								<span>{destination.includeAnswers
									? __('Answers included', 'survey-form-block')
									: __('Answers hidden', 'survey-form-block')}</span>
							</div>

						</div>

						<div className="svbDestActions">
							{confirming === destination.id
								? <>
									<span className="svbConfirmText">{__('Remove it?', 'survey-form-block')}</span>
									<button type="button" className="svbRefresh svbDanger" disabled={busy} onClick={() => remove(destination.id)}>
										{__('Yes, remove', 'survey-form-block')}
									</button>
									<button type="button" className="svbRefresh" disabled={busy} onClick={() => setConfirming(null)}>
										{__('Keep', 'survey-form-block')}
									</button>
								</>
								: <>
									<button type="button" className="svbRefresh svbPrimary" disabled={busy} onClick={() => test(destination.id)}>
										{__('Send test', 'survey-form-block')}
									</button>
									<button type="button" className="svbRefresh" disabled={busy} onClick={() => {
										setEditing({ ...destination, config: {} });
										setChats(null);
										setNotice(null);
										setConfirming(null);
									}}>{__('Edit', 'survey-form-block')}</button>
									<button type="button" className="svbRefresh svbDanger" disabled={busy} onClick={() => setConfirming(destination.id)}>
										{__('Remove', 'survey-form-block')}
									</button>
								</>}
						</div>
					</li>;
				})}
			</ul>}

			{editing && <form className="svbChannelForm" onSubmit={save} style={{ '--svbService': service?.colour }}>
				<header className="svbFormHead">
					<Tile channel={editing.channel} size={36} />
					<div>
						<h3>{editing.id
							? sprintf(
								/* translators: %s: service name. */
								__('Edit %s destination', 'survey-form-block'),
								channelName(editing.channel)
							)
							: sprintf(
								/* translators: %s: service name. */
								__('Connect %s', 'survey-form-block'),
								channelName(editing.channel)
							)}</h3>
						<p>{service.blurb}</p>
					</div>
				</header>

				<section className="svbFormSection">
					<h4>{__('1. Get the connection details', 'survey-form-block')}</h4>
					<ol className="svbGuide">
						{service.steps.map((step, index) => <li key={index}>{step}</li>)}
					</ol>
				</section>

				<section className="svbFormSection">
					<h4>{__('2. Paste them here', 'survey-form-block')}</h4>

					<div className="svbFieldRow">
						{service.fields.map(field => <div className="svbField" key={field.key}>
							<label htmlFor={`svbCh_${field.key}`}>{field.label}</label>
							<input
								id={`svbCh_${field.key}`}
								type="text"
								autoComplete="off"
								spellCheck="false"
								value={editing.config[field.key] || ''}
								placeholder={editing.id && field.secret ? __('Saved — type a new one to replace it', 'survey-form-block') : field.placeholder}
								onChange={e => setEditing({ ...editing, config: { ...editing.config, [field.key]: e.target.value } })}
							/>
							{field.secret && <span className="svbNotifyHint">{__('Stored on your site and never shown again.', 'survey-form-block')}</span>}
						</div>)}

						<div className="svbField">
							<label htmlFor="svbChLabel">{__('Name this destination', 'survey-form-block')}</label>
							<input
								id="svbChLabel"
								type="text"
								value={editing.label}
								placeholder={__('Team leads', 'survey-form-block')}
								onChange={e => setEditing({ ...editing, label: e.target.value })}
							/>
							<span className="svbNotifyHint">{__('Only you see this.', 'survey-form-block')}</span>
						</div>
					</div>

					{'telegram' === editing.channel && <div className="svbDetect">
						<button type="button" className="svbRefresh" disabled={busy} onClick={detect}>
							{busy ? __('Looking…', 'survey-form-block') : __('Detect my chat', 'survey-form-block')}
						</button>
						<span className="svbNotifyHint">{__('Send your bot a message first, then press this.', 'survey-form-block')}</span>

						{chats && <ul className="svbChatList">
							{chats.map(chat => <li key={chat.id}>
								<button
									type="button"
									className={`svbChatPick ${editing.config.chat_id === chat.id ? 'isPicked' : ''}`}
									onClick={() => setEditing({ ...editing, config: { ...editing.config, chat_id: chat.id } })}
								>
									<strong>{chat.name}</strong>
									<code>{chat.id}</code>
								</button>
							</li>)}
						</ul>}
					</div>}
				</section>

				<section className="svbFormSection">
					<h4>{__('3. Decide what gets sent', 'survey-form-block')}</h4>

					<div className="svbModeGrid">
						{MODES.map(option => <label key={option.value} className={`svbModeCard ${editing.mode === option.value ? 'isPicked' : ''}`}>
							<input
								type="radio"
								name="svbChMode"
								value={option.value}
								checked={editing.mode === option.value}
								onChange={() => setEditing({ ...editing, mode: option.value })}
							/>
							<span className="svbModeLabel">{option.label}</span>
							<span className="svbModeHint">{option.hint}</span>
						</label>)}
					</div>

					<label className="svbAnswerToggle">
						<input
							type="checkbox"
							checked={editing.includeAnswers}
							onChange={e => setEditing({ ...editing, includeAnswers: e.target.checked })}
						/>
						<span>
							<strong>{__('Include the answers in the message', 'survey-form-block')}</strong>
							<span className="svbNotifyHint">
								{__('Off by default. A survey can hold personal information and a chat channel is often read by more people than you expect. Left off, the message names the survey and links to the response.', 'survey-form-block')}
							</span>
						</span>
					</label>

					{/* Routing by RSVP answer is drawn only where Survey Form
						Block Pro provides it. Without Pro this is a one-line
						note, not a set of switched-off controls. */}
					{!hasRsvpRouting && <p className="svbNotifyHint svbRsvpRoutingNote">
						{__('Sending a destination only certain RSVP answers is part of Survey Form Block Pro.', 'survey-form-block')}
						{window.svbData?.pricingUrl ? <> <a href={window.svbData.pricingUrl}>{__('See Pro', 'survey-form-block')}</a></> : null}
					</p>}

					{hasRsvpRouting && <div className="svbRsvpRouting">
						<span className="svbRsvpRoutingTitle">
							{__('Only for these RSVP answers', 'survey-form-block')}
						</span>
						<span className="svbNotifyHint">
							{__('Leave them all unticked to hear about every response. Catering wants the people coming; the organiser wants the cancellations. A survey without an RSVP question is unaffected either way.', 'survey-form-block')}
						</span>

						<div className="svbRsvpRoutingRow">
							{RSVP_STATUSES.map(option => {
								const picked = (editing.rsvpStatuses || []).includes(option.value);

								return <label key={option.value} className={`svbRsvpChoice ${picked ? 'isPicked' : ''}`}>
									<input
										type="checkbox"
										checked={picked}
										onChange={e => setEditing({
											...editing,
											rsvpStatuses: e.target.checked
												? [...(editing.rsvpStatuses || []), option.value]
												: (editing.rsvpStatuses || []).filter(value => value !== option.value)
										})}
									/>
									<span>{option.label}</span>
								</label>;
							})}
						</div>
					</div>}
				</section>

				<footer className="svbChannelButtons">
					<button type="submit" className="svbRefresh svbPrimary" disabled={busy}>
						{busy ? __('Saving…', 'survey-form-block') : __('Save destination', 'survey-form-block')}
					</button>
					<button type="button" className="svbRefresh" disabled={busy} onClick={() => { setEditing(null); setChats(null); }}>
						{__('Cancel', 'survey-form-block')}
					</button>
				</footer>
			</form>}

			{notice && <div className={`svbNotice ${'error' === notice.type ? 'isError' : 'isOk'}`} role="status">{notice.text}</div>}
		</div>
	</div>;
};

export default Channels;
