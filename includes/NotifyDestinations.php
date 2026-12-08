<?php
/**
 * Where responses are sent, and the rules for keeping those settings safe.
 *
 * A destination is one chat room: which service, the credential for it, when it
 * should hear from us, and whether the message may carry what the visitor
 * actually wrote. Credentials never leave this class intact - the admin screen
 * is given a masked summary, and the only way to change a secret is to send a
 * new one.
 *
 * There is no cap on how many destinations a site may have, and every one that
 * is switched on is sent to.
 */

if (!defined('ABSPATH')) {exit;}

require_once __DIR__ . '/NotifySafe.php';
require_once __DIR__ . '/NotifyChannels.php';

if (!class_exists('BPSVB_Notify_Destinations')) {
    class BPSVB_Notify_Destinations
    {
        const KEY = 'bpsvb_notify_destinations';

        /** When a destination should fire. Mirrors the email settings. */
        const MODES = ['first', 'each', 'off'];

        /**
         * Every stored destination, credentials included.
         *
         * Internal use only - never hand the result to the browser.
         *
         * @return array[]
         */
        public static function all()
        {
            $stored = get_option(self::KEY, []);

            if (!is_array($stored)) {
                return [];
            }

            // Drop anything whose channel is no longer registered, so a
            // deactivated premium build cannot leave a destination that nothing
            // knows how to send to.
            return array_values(array_filter($stored, function ($destination) {
                return is_array($destination)
                    && !empty($destination['id'])
                    && null !== BPSVB_Notify_Channels::get(isset($destination['channel']) ? $destination['channel'] : '');
            }));
        }

        /**
         * Every destination that is switched on, in the order they were added.
         *
         * @return array[]
         */
        public static function active()
        {
            return array_values(array_filter(self::all(), function ($destination) {
                return 'off' !== $destination['mode'];
            }));
        }

        /**
         * @param string $id
         * @return array|null
         */
        public static function get($id)
        {
            foreach (self::all() as $destination) {
                if ($destination['id'] === $id) {
                    return $destination;
                }
            }

            return null;
        }

        /**
         * The safe view: everything the admin screen needs, no credentials.
         *
         * @return array[]
         */
        public static function forAdmin()
        {
            return array_map(function ($destination) {
                $channel = BPSVB_Notify_Channels::get($destination['channel']);

                return [
                    'id' => $destination['id'],
                    'channel' => $destination['channel'],
                    'channelLabel' => $channel ? $channel->label() : $destination['channel'],
                    'label' => $destination['label'],
                    'mode' => $destination['mode'],
                    'includeAnswers' => (bool) $destination['include_answers'],
                    'surveys' => isset($destination['surveys']) ? (array) $destination['surveys'] : [],
                    'rsvpStatuses' => isset($destination['rsvp_statuses']) ? (array) $destination['rsvp_statuses'] : [],
                    'target' => self::describe($destination),
                    'active' => 'off' !== $destination['mode'],
                    'created' => (int) $destination['created'],
                ];
            }, self::all());
        }

        /**
         * A one-line, credential-free description of where a destination points.
         *
         * @param array $destination
         * @return string
         */
        public static function describe($destination)
        {
            if ('telegram' === $destination['channel']) {
                // The chat id is not a secret; the bot token is, and it is not
                // shown. Enough to tell two chats apart.
                return sprintf(
                    /* translators: %s: Telegram chat id. */
                    __('chat %s', 'survey-form-block'),
                    isset($destination['config']['chat_id']) ? $destination['config']['chat_id'] : '?'
                );
            }

            return BPSVB_Notify_Safe::mask(isset($destination['config']['url']) ? $destination['config']['url'] : '');
        }

        /**
         * Validates and stores one destination.
         *
         * A blank secret on an existing destination means "leave it alone",
         * which is what lets the admin screen show a mask instead of the real
         * credential and still save the other settings.
         *
         * @param array $input id, channel, label, mode, include_answers, config.
         * @return array|WP_Error The stored destination.
         */
        public static function save($input)
        {
            $channelId = isset($input['channel']) ? sanitize_key($input['channel']) : '';
            $channel = BPSVB_Notify_Channels::get($channelId);

            if (!$channel) {
                return new WP_Error('svb_dest_channel', __('Choose a service to send to.', 'survey-form-block'));
            }

            $id = isset($input['id']) ? sanitize_text_field($input['id']) : '';
            $existing = '' !== $id ? self::get($id) : null;

            if ('' !== $id && !$existing) {
                return new WP_Error('svb_dest_missing', __('That destination no longer exists.', 'survey-form-block'));
            }

            $mode = isset($input['mode']) ? sanitize_key($input['mode']) : 'first';

            if (!in_array($mode, self::MODES, true)) {
                return new WP_Error('svb_dest_mode', __('Choose when this destination should be notified.', 'survey-form-block'));
            }

            // Carry forward any secret the form did not resend.
            $config = isset($input['config']) && is_array($input['config']) ? $input['config'] : [];
            $config = array_map(function ($value) {
                return is_scalar($value) ? trim((string) $value) : '';
            }, $config);

            if ($existing) {
                foreach ($channel->secretKeys() as $secret) {
                    if (empty($config[$secret])) {
                        $config[$secret] = isset($existing['config'][$secret]) ? $existing['config'][$secret] : '';
                    }
                }
            }

            $valid = $channel->validate($config);

            if (is_wp_error($valid)) {
                return $valid;
            }

            $destination = [
                'id' => $existing ? $existing['id'] : self::newId(),
                'channel' => $channelId,
                'label' => BPSVB_Notify_Safe::clip(
                    sanitize_text_field(isset($input['label']) ? $input['label'] : ''),
                    60
                ),
                'config' => $config,
                'mode' => $mode,
                'include_answers' => !empty($input['include_answers']),
                // Absent means "leave as it was", not "clear". Saving from a
                // form that does not carry a narrowing - which was every save
                // until the RSVP routing form existed - must not silently widen
                // a destination that had been narrowed through the API.
                'surveys' => array_key_exists('surveys', $input)
                    ? self::cleanSurveys($input['surveys'])
                    : (isset($existing['surveys']) ? (array) $existing['surveys'] : []),
                'rsvp_statuses' => array_key_exists('rsvpStatuses', $input)
                    ? self::cleanStatuses($input['rsvpStatuses'])
                    : (isset($existing['rsvp_statuses']) ? (array) $existing['rsvp_statuses'] : []),
                'created' => $existing ? (int) $existing['created'] : time(),
            ];

            if ('' === $destination['label']) {
                $destination['label'] = $channel->label();
            }

            $all = self::all();
            $replaced = false;

            foreach ($all as $index => $current) {
                if ($current['id'] === $destination['id']) {
                    $all[$index] = $destination;
                    $replaced = true;
                    break;
                }
            }

            if (!$replaced) {
                $all[] = $destination;
            }

            update_option(self::KEY, array_values($all), false);

            return $destination;
        }

        /**
         * @param string $id
         * @return bool
         */
        public static function remove($id)
        {
            $all = self::all();

            $kept = array_values(array_filter($all, function ($destination) use ($id) {
                return $destination['id'] !== $id;
            }));

            if (count($kept) === count($all)) {
                return false;
            }

            update_option(self::KEY, $kept, false);

            return true;
        }

        /**
         * The surveys a destination is limited to. Empty means every survey.
         *
         * @param mixed $surveys
         * @return string[]
         */
        private static function cleanSurveys($surveys)
        {
            if (!is_array($surveys)) {
                return [];
            }

            return array_values(array_unique(array_filter(array_map(function ($survey) {
                return sanitize_text_field((string) $survey);
            }, $surveys), 'strlen')));
        }

        /**
         * Does this destination want to hear about this survey?
         *
         * @param array  $destination
         * @param string $form_id
         * @return bool
         */
        public static function covers($destination, $form_id)
        {
            $surveys = isset($destination['surveys']) ? (array) $destination['surveys'] : [];

            // An empty list means every survey.
            if (!$surveys) {
                return true;
            }

            return in_array($form_id, $surveys, true);
        }

        /**
         * Narrows a destination to particular RSVP answers.
         *
         * Only stored here. Sending by RSVP answer is part of Survey Form Block
         * Pro, a separate download, which reads this list through the
         * svb_notify_destination_wants filter.
         *
         * @param mixed $input
         * @return string[] Known values only, deduplicated.
         */
        private static function cleanStatuses($input)
        {
            $known = class_exists('BPSVB_Rsvp')
                ? array_merge(BPSVB_Rsvp::CHOOSABLE, [BPSVB_Rsvp::WAITLIST])
                : ['going', 'not_going', 'maybe', 'waitlist'];

            $picked = array_values(array_unique(array_filter(
                array_map('sanitize_key', (array) $input),
                function ($status) use ($known) {
                    return in_array($status, $known, true);
                }
            )));

            // Every answer ticked means the same thing as none ticked, and
            // saying it the short way keeps a destination from quietly going
            // silent if a later release adds a status this list predates.
            return count($picked) === count($known) ? [] : $picked;
        }

        /**
         * @return string
         */
        private static function newId()
        {
            return 'dst_' . substr(md5(uniqid('', true)), 0, 12);
        }
    }
}
