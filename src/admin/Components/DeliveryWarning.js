import { __, sprintf } from '@wordpress/i18n';

/**
 * Says so when a notification could not be delivered.
 *
 * This exists because of a real failure that took days to diagnose: the
 * responses screen promised "an email goes to you@example.com" on a site whose
 * host could not send mail at all. wp_mail() returned false, the plugin
 * discarded it, and nothing anywhere said a word. Broken mail is an ordinary
 * state on shared hosting, so the silence was going to reach customers.
 *
 * The warning sits directly above the panel that makes the promise, names what
 * failed and why, and says what to do about it.
 */
const DeliveryWarning = () => {
	const trouble = window.bpsvbData?.channels?.trouble;

	if (!trouble) {
		return null;
	}

	const isEmail = 'email' === trouble.channel;

	return <div className="svbAdmin svbDeliveryWarning">
		<div className="svbPanel" role="alert">
			<h2>{isEmail
				? __('The last response email could not be sent', 'survey-form-block')
				: __('The last notification could not be delivered', 'survey-form-block')}</h2>

			<p>{sprintf(
				/* translators: 1: where the message was headed, 2: date and time. */
				__('Headed for %1$s at %2$s.', 'survey-form-block'),
				trouble.target || __('its destination', 'survey-form-block'),
				trouble.created_at
			)}</p>

			{trouble.error && <p className="svbDeliveryReason"><code>{trouble.error}</code></p>}

			<p className="svbNotifyHint">{isEmail
				? __('Many hosts cannot send email without help. A free SMTP service and an SMTP plugin will fix it — or send responses to Slack, Discord or Telegram instead, which needs no mail server at all.', 'survey-form-block')
				: __('Check that the webhook still exists in the service and has not been revoked, then send a test message.', 'survey-form-block')}</p>
		</div>
	</div>;
};

export default DeliveryWarning;
