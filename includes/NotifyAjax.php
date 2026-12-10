<?php
/**
 * Admin endpoints for managing notification destinations.
 *
 * Every one of these can make the server send an outbound request, so they are
 * all gated the same way: a nonce, manage_options, and a ceiling on how often
 * one user may trigger a send. Without that last one the "send test" button is
 * a request cannon that happens to live behind a login.
 */

if (!defined('ABSPATH')) {exit;}

require_once __DIR__ . '/NotifyDestinations.php';
require_once __DIR__ . '/NotifyDispatch.php';
require_once __DIR__ . '/NotifyLog.php';

if (!class_exists('BPSVB_Notify_Ajax')) {
    class BPSVB_Notify_Ajax
    {
        const ACTION = 'bpsvb_notify_manage';

        /** Outbound calls one user may trigger in OUTBOUND_WINDOW seconds. */
        const OUTBOUND_LIMIT = 20;

        const OUTBOUND_WINDOW = 300;

        public function __construct()
        {
            add_action('wp_ajax_bpsvb_notify_save', [$this, 'save']);
            add_action('wp_ajax_bpsvb_notify_remove', [$this, 'remove']);
            add_action('wp_ajax_bpsvb_notify_test', [$this, 'test']);
            add_action('wp_ajax_bpsvb_notify_detect_chat', [$this, 'detectChat']);
        }

        /**
         * Nonce and capability, for every endpoint here.
         *
         * @return void
         */
        private function gate()
        {
            check_ajax_referer(self::ACTION, 'nonce');

            if (!current_user_can('manage_options')) {
                wp_send_json_error(__('Permission denied.', 'survey-form-block'), 403);
            }
        }

        /**
         * Caps how often one user can make the site call out.
         *
         * @return void
         */
        private function gateOutbound()
        {
            $key = 'bpsvb_notify_out_' . get_current_user_id();
            $used = (int) get_transient($key);

            if ($used >= self::OUTBOUND_LIMIT) {
                wp_send_json_error(__('Too many test messages. Wait a few minutes and try again.', 'survey-form-block'), 429);
            }

            set_transient($key, $used + 1, self::OUTBOUND_WINDOW);
        }

        /**
         * Everything the admin screen needs after a change.
         *
         * @return array
         */
        private function state()
        {
            return [
                'destinations' => BPSVB_Notify_Destinations::forAdmin(),
                'status' => BPSVB_Notify_Log::latest(),
            ];
        }

        // phpcs:disable WordPress.Security.NonceVerification.Missing -- every handler below calls gate() first, which runs check_ajax_referer() and a manage_options check.

        /**
         * Creates or updates one destination.
         *
         * @return void
         */
        public function save()
        {
            $this->gate();

            $config = isset($_POST['config']) ? wp_unslash($_POST['config']) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value is sanitised below.

            if (!is_array($config)) {
                $config = [];
            }

            $config = array_map(function ($value) {
                return is_scalar($value) ? sanitize_text_field((string) $value) : '';
            }, $config);

            $input = [
                'id' => isset($_POST['id']) ? sanitize_text_field(wp_unslash($_POST['id'])) : '',
                'channel' => isset($_POST['channel']) ? sanitize_key(wp_unslash($_POST['channel'])) : '',
                'label' => isset($_POST['label']) ? sanitize_text_field(wp_unslash($_POST['label'])) : '',
                'mode' => isset($_POST['mode']) ? sanitize_key(wp_unslash($_POST['mode'])) : 'first',
                'include_answers' => isset($_POST['include_answers']) && 'true' === sanitize_text_field(wp_unslash($_POST['include_answers'])),
                'config' => $config,
            ];

            /**
             * The destination settings read from this request, before they are
             * validated and stored. Lets an add-on read the settings of the
             * destination fields it adds; the nonce and capability are already
             * checked by the time this runs.
             *
             * @param array $input
             */
            $input = apply_filters('bpsvb_notify_save_input', $input);

            $saved = BPSVB_Notify_Destinations::save($input);

            if (is_wp_error($saved)) {
                wp_send_json_error($saved->get_error_message());
            }

            BPSVB_Notify_Dispatch::schedule();

            wp_send_json_success(array_merge($this->state(), ['savedId' => $saved['id']]));
        }

        /**
         * @return void
         */
        public function remove()
        {
            $this->gate();

            $id = isset($_POST['id']) ? sanitize_text_field(wp_unslash($_POST['id'])) : '';

            if (!BPSVB_Notify_Destinations::remove($id)) {
                wp_send_json_error(__('That destination no longer exists.', 'survey-form-block'));
            }

            wp_send_json_success($this->state());
        }

        /**
         * Sends a real message, so the connection is proved before anyone
         * relies on it.
         *
         * @return void
         */
        public function test()
        {
            $this->gate();
            $this->gateOutbound();

            $destination = BPSVB_Notify_Destinations::get(
                isset($_POST['id']) ? sanitize_text_field(wp_unslash($_POST['id'])) : ''
            );

            if (!$destination) {
                wp_send_json_error(__('Save the destination first, then send a test.', 'survey-form-block'));
            }

            $result = BPSVB_Notify_Dispatch::test($destination);

            if (empty($result['ok'])) {
                wp_send_json_error(array_merge($this->state(), [
                    'message' => '' !== $result['error']
                        ? $result['error']
                        : __('The service refused the message.', 'survey-form-block'),
                ]));
            }

            wp_send_json_success(array_merge($this->state(), [
                'message' => __('Test message sent. Check the channel.', 'survey-form-block'),
            ]));
        }

        /**
         * Finds the chat ids a Telegram bot can currently see.
         *
         * Looking this up by hand means calling the Bot API and reading JSON,
         * which is the single worst step in setting any of these up. The user
         * messages their bot instead and presses a button.
         *
         * @return void
         */
        public function detectChat()
        {
            $this->gate();
            $this->gateOutbound();

            $token = isset($_POST['token']) ? trim(sanitize_text_field(wp_unslash($_POST['token']))) : '';

            // An existing destination may hold the token; the form does not
            // resend a saved secret.
            if ('' === $token) {
                $existing = BPSVB_Notify_Destinations::get(
                    isset($_POST['id']) ? sanitize_text_field(wp_unslash($_POST['id'])) : ''
                );

                if ($existing && 'telegram' === $existing['channel']) {
                    $token = isset($existing['config']['token']) ? $existing['config']['token'] : '';
                }
            }

            if (!preg_match('/^\d{5,}:[A-Za-z0-9_-]{20,}$/', $token)) {
                wp_send_json_error(__('Paste the bot token from BotFather first.', 'survey-form-block'));
            }

            $url = 'https://api.telegram.org/bot' . $token . '/getUpdates';
            $allowed = BPSVB_Notify_Safe::checkUrl($url, 'telegram');

            if (is_wp_error($allowed)) {
                wp_send_json_error($allowed->get_error_message());
            }

            $response = wp_safe_remote_get($url, ['timeout' => 8, 'redirection' => 0]);

            if (is_wp_error($response)) {
                wp_send_json_error($response->get_error_message());
            }

            $decoded = json_decode((string) wp_remote_retrieve_body($response), true);

            if (!is_array($decoded) || empty($decoded['ok'])) {
                wp_send_json_error(
                    isset($decoded['description'])
                        ? sanitize_text_field($decoded['description'])
                        : __('Telegram did not accept that token.', 'survey-form-block')
                );
            }

            $chats = [];

            foreach ((array) $decoded['result'] as $update) {
                foreach (['message', 'channel_post', 'my_chat_member'] as $key) {
                    if (empty($update[$key]['chat']['id'])) {
                        continue;
                    }

                    $chat = $update[$key]['chat'];
                    $name = '';

                    foreach (['title', 'username', 'first_name'] as $field) {
                        if (!empty($chat[$field])) {
                            $name = sanitize_text_field($chat[$field]);
                            break;
                        }
                    }

                    $chats[(string) $chat['id']] = [
                        'id' => (string) $chat['id'],
                        'name' => '' !== $name ? $name : (string) $chat['id'],
                        'type' => isset($chat['type']) ? sanitize_key($chat['type']) : '',
                    ];
                }
            }

            if (!$chats) {
                wp_send_json_error(__('No chats found yet. Add the bot to your group, send it a message, then try again.', 'survey-form-block'));
            }

            wp_send_json_success(['chats' => array_values($chats)]);
        }

        // phpcs:enable WordPress.Security.NonceVerification.Missing
    }

    new BPSVB_Notify_Ajax();
}
