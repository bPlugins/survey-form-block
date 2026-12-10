<?php
/**
 * Deciding what to send, and getting it there.
 *
 * Delivery deliberately does not happen while the visitor is waiting. A
 * submission queues its notifications and returns; the queue is worked once the
 * response has been flushed to the browser, and again on a scheduled sweep that
 * picks up anything that needs retrying. A webhook that has gone slow or
 * unreachable therefore cannot make the survey itself look broken, which is the
 * failure mode that matters most here - the form is the product.
 */

if (!defined('ABSPATH')) {exit;}

require_once __DIR__ . '/NotifySafe.php';
require_once __DIR__ . '/NotifyChannels.php';
require_once __DIR__ . '/NotifyDestinations.php';
require_once __DIR__ . '/NotifyLog.php';
require_once __DIR__ . '/Export.php';

if (!class_exists('BPSVB_Notify_Dispatch')) {
    class BPSVB_Notify_Dispatch
    {
        const CRON_HOOK = 'bpsvb_notify_flush';

        /** The retry sweep's hook before 1.4.1, cleared when the new one is scheduled. */
        const LEGACY_CRON_HOOK = 'svb_notify_flush';

        /** Counts chat notifications sent in the current hour. */
        const HOUR_KEY = 'bpsvb_notify_chat_hour';

        /** Whether this request queued anything worth flushing on shutdown. */
        private static $pending = false;

        public function __construct()
        {
            add_action('bpsvb_after_submission', [$this, 'onSubmission'], 20, 4);
            add_action(self::CRON_HOOK, [__CLASS__, 'sweep']);
            add_action('shutdown', [__CLASS__, 'flushPending'], 99);
        }

        /**
         * Makes sure the retry sweep is scheduled.
         *
         * @return void
         */
        public static function schedule()
        {
            if (!wp_next_scheduled(self::CRON_HOOK)) {
                wp_clear_scheduled_hook(self::LEGACY_CRON_HOOK);
                wp_schedule_event(time() + 300, 'hourly', self::CRON_HOOK);
            }
        }

        /**
         * @return void
         */
        public static function unschedule()
        {
            wp_clear_scheduled_hook(self::LEGACY_CRON_HOOK);

            $timestamp = wp_next_scheduled(self::CRON_HOOK);

            if ($timestamp) {
                wp_unschedule_event($timestamp, self::CRON_HOOK);
            }
        }

        /**
         * Queues a notification for every destination that wants this response.
         *
         * @param int    $response_id
         * @param string $form_id
         * @param array  $answers
         * @param string $form_name
         * @return void
         */
        public function onSubmission($response_id, $form_id, $answers, $form_name)
        {
            $destinations = BPSVB_Notify_Destinations::active();

            // Nothing goes out for a survey the site does not hold: the id came
            // from a public form, and anyone can make one up.
            if (!$destinations || !BPSVB_Schema_Index::isKnown($form_id)) {
                return;
            }

            $isFirst = 1 === self::countResponses($form_id);
            $sentThisHour = (int) get_transient(self::HOUR_KEY);

            /**
             * Most chat notifications sent per hour across all destinations.
             *
             * A public form means a flood is always possible; without a ceiling
             * the site would hammer the service until it was rate limited or
             * the webhook revoked.
             *
             * @param int $cap
             */
            $cap = (int) apply_filters('bpsvb_notify_chat_hourly_cap', 60);

            $queued = 0;

            foreach ($destinations as $destination) {
                if (!self::wants($destination, $form_id, $isFirst)) {
                    continue;
                }

                /**
                 * Last word on whether one destination receives this response.
                 *
                 * wants() decides from the destination and the survey alone;
                 * this also sees the answers, which is what lets the premium
                 * build route by RSVP status - the "who is coming" channel and
                 * the "who dropped out" channel are rarely the same people.
                 *
                 * @param bool   $send
                 * @param array  $destination
                 * @param array  $answers
                 * @param string $form_id
                 */
                if (!apply_filters('bpsvb_notify_destination_wants', true, $destination, $answers, $form_id)) {
                    continue;
                }

                if ($cap > 0 && $sentThisHour + $queued >= $cap) {
                    break;
                }

                $channel = BPSVB_Notify_Channels::get($destination['channel']);

                if (!$channel) {
                    continue;
                }

                $context = self::context($destination, $response_id, $form_id, $answers, $form_name, $isFirst);

                if (BPSVB_Notify_Log::queue($destination, $channel->body($destination['config'], $context), $context)) {
                    $queued++;
                }
            }

            if ($queued) {
                set_transient(self::HOUR_KEY, $sentThisHour + $queued, HOUR_IN_SECONDS);
                self::$pending = true;
            }
        }

        /**
         * @param array  $destination
         * @param string $form_id
         * @param bool   $isFirst
         * @return bool
         */
        public static function wants($destination, $form_id, $isFirst)
        {
            if ('off' === $destination['mode']) {
                return false;
            }

            if (!BPSVB_Notify_Destinations::covers($destination, $form_id)) {
                return false;
            }

            return 'each' === $destination['mode'] || $isFirst;
        }

        /**
         * Everything a channel needs to word its message.
         *
         * Answers are included only where the destination was explicitly told
         * to carry them. The default is a summary with a link, because a survey
         * holds whatever the site owner chose to ask - job applications, health
         * answers, free-text opinions - and a chat room is frequently more
         * public than the person configuring it assumes.
         *
         * @return array
         */
        public static function context($destination, $response_id, $form_id, $answers, $form_name, $isFirst)
        {
            // The survey's own wording, read back from the saved block. The
            // name that arrives with a submission is whatever the request said
            // it was, so where the block can be found it wins.
            $details = class_exists('BPSVB_Schema_Index')
                ? BPSVB_Schema_Index::details($form_id)
                : ['title' => '', 'description' => ''];

            $survey = '' !== $details['title'] ? $details['title'] : (string) $form_name;

            return [
                'survey' => '' !== $survey ? $survey : $form_id,
                'description' => $details['description'],
                'form_id' => $form_id,
                'response_id' => (int) $response_id,
                'submitted' => wp_date(get_option('date_format') . ' ' . get_option('time_format')),
                'url' => admin_url('edit.php?post_type=' . BPSVB_CPT_SLUG . '&page=' . BPSVB_MENU_SLUG),
                'site' => wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES),
                'is_first' => (bool) $isFirst,
                'answers' => empty($destination['include_answers']) ? [] : self::answers($form_id, $answers),
            ];
        }

        /**
         * Pairs each stored answer with the question it belongs to.
         *
         * @param string $form_id
         * @param array  $answers
         * @return array[] label/value pairs in survey order.
         */
        public static function answers($form_id, $answers)
        {
            // The submit endpoint stores the survey's own identifiers alongside
            // the answers; they are not questions and must not be reported as
            // though a visitor typed them.
            $answers = array_diff_key((array) $answers, array_flip(['id', 'creator_id', 'title']));
            $labels = self::labels($form_id);
            $pairs = [];

            foreach (array_unique(array_merge(array_keys($labels), array_keys($answers))) as $key) {
                if (!array_key_exists($key, $answers)) {
                    continue;
                }

                $value = BPSVB_Notify_Safe::readable($answers[$key]);

                if ('' === $value) {
                    continue;
                }

                $pairs[] = [
                    'label' => isset($labels[$key]) ? $labels[$key] : $key,
                    'value' => $value,
                ];
            }

            return $pairs;
        }

        /**
         * Posts one job and records what happened.
         *
         * @param array $row Job row from the delivery log.
         * @return string Resulting status.
         */
        public static function deliver($row)
        {
            $destination = BPSVB_Notify_Destinations::get($row['destination_id']);
            $channel = BPSVB_Notify_Channels::get($row['channel']);

            if (!$destination || !$channel) {
                // The destination was removed while the job waited.
                return BPSVB_Notify_Log::settle(
                    array_merge($row, ['attempts' => count(BPSVB_Notify_Log::BACKOFF)]),
                    ['ok' => false, 'error' => __('The destination no longer exists.', 'survey-form-block')],
                    0
                );
            }

            $body = json_decode((string) $row['payload'], true);

            if (!is_array($body)) {
                return BPSVB_Notify_Log::settle(
                    array_merge($row, ['attempts' => count(BPSVB_Notify_Log::BACKOFF)]),
                    ['ok' => false, 'error' => __('The queued message could not be read.', 'survey-form-block')],
                    0
                );
            }

            list($code, $raw, $error) = self::post($channel, $destination['config'], $body);

            $verdict = '' !== $error
                ? ['ok' => false, 'error' => $error, 'retry_after' => 0]
                : $channel->interpret($code, $raw);

            return BPSVB_Notify_Log::settle($row, $verdict, $code);
        }

        /**
         * The HTTP call itself.
         *
         * @return array{0:int,1:string,2:string} status, body, transport error.
         */
        public static function post($channel, $config, $body)
        {
            $endpoint = $channel->endpoint($config);

            // The endpoint is rebuilt from stored configuration on every send,
            // so a destination saved before a host rule tightened cannot keep
            // using it.
            $allowed = BPSVB_Notify_Safe::checkUrl($endpoint, $channel->id());

            if (is_wp_error($allowed)) {
                return [0, '', $allowed->get_error_message()];
            }

            $response = wp_safe_remote_post($endpoint, [
                'timeout' => 8,
                // Never follow a redirect: it is the one way a permitted host
                // could hand the request on to somewhere that is not permitted.
                'redirection' => 0,
                'headers' => ['Content-Type' => 'application/json; charset=utf-8'],
                'body' => wp_json_encode($body),
            ]);

            if (is_wp_error($response)) {
                return [0, '', $response->get_error_message()];
            }

            return [
                (int) wp_remote_retrieve_response_code($response),
                (string) wp_remote_retrieve_body($response),
                '',
            ];
        }

        /**
         * Sends a one-off message so the user can see the connection work.
         *
         * @param array $destination
         * @return array{ok: bool, error: string}
         */
        public static function test($destination)
        {
            $channel = BPSVB_Notify_Channels::get($destination['channel']);

            if (!$channel) {
                return ['ok' => false, 'error' => __('Unknown service.', 'survey-form-block')];
            }

            $context = [
                'survey' => __('Test message', 'survey-form-block'),
                'description' => __('This is what a submission will look like.', 'survey-form-block'),
                'form_id' => '',
                'response_id' => 0,
                'submitted' => wp_date(get_option('date_format') . ' ' . get_option('time_format')),
                'url' => admin_url('edit.php?post_type=' . BPSVB_CPT_SLUG . '&page=' . BPSVB_MENU_SLUG),
                'site' => wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES),
                'is_first' => false,
                'answers' => [[
                    'label' => __('Status', 'survey-form-block'),
                    'value' => __('If you can read this, responses will arrive here.', 'survey-form-block'),
                ]],
            ];

            list($code, $raw, $error) = self::post($channel, $destination['config'], $channel->body($destination['config'], $context));

            $verdict = '' !== $error
                ? ['ok' => false, 'error' => $error]
                : $channel->interpret($code, $raw);

            BPSVB_Notify_Log::record(
                $destination['id'],
                $destination['channel'],
                BPSVB_Notify_Destinations::describe($destination),
                !empty($verdict['ok']),
                isset($verdict['error']) ? $verdict['error'] : '',
                []
            );

            return ['ok' => !empty($verdict['ok']), 'error' => isset($verdict['error']) ? $verdict['error'] : ''];
        }

        /**
         * Works the queue once the visitor's response has gone out.
         *
         * @return void
         */
        public static function flushPending()
        {
            if (!self::$pending) {
                return;
            }

            self::$pending = false;

            // Close the connection first where the server allows it, so the
            // visitor is never waiting on a chat service.
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            }

            self::work(3);
        }

        /**
         * The scheduled sweep: retries, and anything the shutdown pass missed.
         *
         * @return void
         */
        public static function sweep()
        {
            self::work(20);
            BPSVB_Notify_Log::prune();
        }

        /**
         * @param int $limit How many jobs to attempt.
         * @return int How many were attempted.
         */
        public static function work($limit)
        {
            $done = 0;

            foreach (BPSVB_Notify_Log::due($limit) as $row) {
                self::deliver($row);
                $done++;
            }

            return $done;
        }

        /**
         * @param string $form_id
         * @return int
         */
        private static function countResponses($form_id)
        {
            global $wpdb;

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom table, prepared.
            return (int) $wpdb->get_var($wpdb->prepare(
                'SELECT COUNT(*) FROM %i WHERE form_id = %s',
                $wpdb->prefix . 'svb_data',
                $form_id
            ));
        }

        /**
         * @param string $form_id
         * @return array Field id => question label.
         */
        private static function labels($form_id)
        {
            global $wpdb;

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom table, prepared.
            $map = $wpdb->get_var($wpdb->prepare(
                'SELECT columns FROM %i WHERE form_id = %s LIMIT 1',
                $wpdb->prefix . 'svb_columns',
                $form_id
            ));

            return BPSVB_Export::columns(BPSVB_Survey_Data_Model::decodePayload((string) $map));
        }
    }

    new BPSVB_Notify_Dispatch();
}
