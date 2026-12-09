<?php
/**
 * The chat services a response can be sent to.
 *
 * Each channel knows three things and nothing else: whether a configuration is
 * usable, what URL to post to, and what shape the service wants its message in.
 * Deciding *whether* to send, retrying, and recording the outcome all belong to
 * the dispatcher, so adding a service never touches delivery logic.
 *
 * Register another one with the `bpsvb_notification_channels` filter; the premium
 * build uses it to add a generic webhook.
 */

if (!defined('ABSPATH')) {exit;}

require_once __DIR__ . '/NotifySafe.php';

if (!class_exists('BPSVB_Notify_Channel')) {
    /**
     * What every channel has to be able to do.
     */
    abstract class BPSVB_Notify_Channel
    {
        /** @return string Stable id, stored with each destination. */
        abstract public function id();

        /** @return string Name shown in the admin. */
        abstract public function label();

        /**
         * @param array $config Destination configuration.
         * @return true|WP_Error
         */
        abstract public function validate($config);

        /**
         * @param array $config
         * @return string The URL to post to.
         */
        abstract public function endpoint($config);

        /**
         * @param array $config
         * @param array $context Message context; see BPSVB_Notify_Dispatch::context().
         * @return array JSON-encodable request body.
         */
        abstract public function body($config, $context);

        /**
         * Which configuration keys hold a secret. Those are never sent back to
         * the browser and never written to the delivery log in full.
         *
         * @return string[]
         */
        public function secretKeys()
        {
            return ['url'];
        }

        /**
         * Turns an HTTP reply into a verdict.
         *
         * Each service reports failure differently - Discord answers 204 with
         * no body on success, Telegram answers 200 with ok:false on some
         * failures - so "2xx means delivered" is not good enough.
         *
         * @param int    $code HTTP status.
         * @param string $raw  Response body.
         * @return array{ok: bool, error: string, retry_after: int}
         */
        public function interpret($code, $raw)
        {
            $ok = $code >= 200 && $code < 300;

            return [
                'ok' => $ok,
                'error' => $ok ? '' : BPSVB_Notify_Safe::clip(trim((string) $raw), 180),
                'retry_after' => 429 === $code ? 60 : 0,
            ];
        }

        /**
         * Shared heading text, so the three services word it the same way.
         *
         * @param array $context
         * @return string
         */
        protected function heading($context)
        {
            return sprintf(
                /* translators: %s: survey name. */
                __('New submission: %s', 'survey-form-block'),
                $context['survey']
            );
        }

        /**
         * The survey's own description, if it has one.
         *
         * Read from the saved block rather than from the submission, so it is
         * what the site owner wrote and not something a visitor supplied.
         *
         * @param array $context
         * @return string
         */
        protected function description($context)
        {
            return isset($context['description']) ? (string) $context['description'] : '';
        }

        /**
         * Site and time, shown together wherever a service has a place for it.
         *
         * @param array $context
         * @return string
         */
        protected function footer($context)
        {
            return $context['site'] . ' · ' . $context['submitted'];
        }
    }
}

if (!class_exists('BPSVB_Notify_Slack')) {
    class BPSVB_Notify_Slack extends BPSVB_Notify_Channel
    {
        public function id()
        {
            return 'slack';
        }

        public function label()
        {
            return __('Slack', 'survey-form-block');
        }

        public function validate($config)
        {
            return BPSVB_Notify_Safe::checkUrl(isset($config['url']) ? $config['url'] : '', 'slack');
        }

        public function endpoint($config)
        {
            return (string) $config['url'];
        }

        public function body($config, $context)
        {
            $limit = BPSVB_Notify_Safe::LIMITS['slack']['block'];
            $clean = function ($text) use ($limit) {
                return BPSVB_Notify_Safe::defuse(BPSVB_Notify_Safe::clip($text, $limit), 'slack');
            };

            $blocks = [
                [
                    'type' => 'header',
                    // plain_text, so nothing in the survey name can format.
                    'text' => ['type' => 'plain_text', 'text' => BPSVB_Notify_Safe::clip($this->heading($context), 140)],
                ],
            ];

            $description = $this->description($context);

            if ('' !== $description) {
                $blocks[] = [
                    'type' => 'section',
                    'text' => ['type' => 'mrkdwn', 'text' => $clean($description)],
                ];
            }

            // A section carries at most ten fields; anything past that is
            // summarised rather than silently dropped.
            $fields = [];

            foreach ($context['answers'] as $answer) {
                if (count($fields) >= 10) {
                    break;
                }

                $fields[] = [
                    'type' => 'mrkdwn',
                    'text' => '*' . $clean($answer['label']) . "*\n" . $clean($answer['value']),
                ];
            }

            if ($fields) {
                $blocks[] = ['type' => 'section', 'fields' => $fields];
            }

            $hidden = count($context['answers']) - count($fields);

            if ($hidden > 0) {
                $blocks[] = [
                    'type' => 'context',
                    'elements' => [[
                        'type' => 'mrkdwn',
                        'text' => sprintf(
                            /* translators: %d: number of answers not shown. */
                            _n('and %d more answer', 'and %d more answers', $hidden, 'survey-form-block'),
                            $hidden
                        ),
                    ]],
                ];
            }

            $blocks[] = [
                'type' => 'context',
                'elements' => [['type' => 'mrkdwn', 'text' => $clean($this->footer($context))]],
            ];

            $blocks[] = [
                'type' => 'actions',
                'elements' => [[
                    'type' => 'button',
                    'text' => ['type' => 'plain_text', 'text' => __('View responses', 'survey-form-block')],
                    'url' => $context['url'],
                ]],
            ];

            return [
                // Shown in the notification and by clients that cannot render
                // blocks, so it has to stand on its own.
                'text' => $clean($this->heading($context)),
                'blocks' => $blocks,
            ];
        }
    }
}

if (!class_exists('BPSVB_Notify_Discord')) {
    class BPSVB_Notify_Discord extends BPSVB_Notify_Channel
    {
        public function id()
        {
            return 'discord';
        }

        public function label()
        {
            return __('Discord', 'survey-form-block');
        }

        public function validate($config)
        {
            return BPSVB_Notify_Safe::checkUrl(isset($config['url']) ? $config['url'] : '', 'discord');
        }

        public function endpoint($config)
        {
            return (string) $config['url'];
        }

        public function body($config, $context)
        {
            $limits = BPSVB_Notify_Safe::LIMITS['discord'];
            $clean = function ($text, $limit) {
                return BPSVB_Notify_Safe::defuse(BPSVB_Notify_Safe::clip($text, $limit), 'discord');
            };

            $fields = [];

            foreach ($context['answers'] as $answer) {
                if (count($fields) >= $limits['fields'] - 1) {
                    break;
                }

                $value = $clean($answer['value'], $limits['field']);

                $fields[] = [
                    'name' => $clean($answer['label'], 240),
                    // An empty value makes Discord reject the whole embed.
                    'value' => '' === $value ? '—' : $value,
                    'inline' => mb_strlen($value) <= 40,
                ];
            }

            $hidden = count($context['answers']) - count($fields);

            if ($hidden > 0) {
                $fields[] = [
                    'name' => '…',
                    'value' => sprintf(
                        /* translators: %d: number of answers not shown. */
                        _n('and %d more answer', 'and %d more answers', $hidden, 'survey-form-block'),
                        $hidden
                    ),
                    'inline' => false,
                ];
            }

            $embed = [
                'title' => $clean($this->heading($context), 240),
                'url' => $context['url'],
                'color' => hexdec('4527a4'),
                'timestamp' => gmdate('c'),
                'footer' => ['text' => $clean($this->footer($context), 2000)],
            ];

            $description = $this->description($context);

            // The survey's own description where it has one. Without it the
            // embed would be a bare title when answers are switched off, so the
            // submission time stands in.
            $embed['description'] = $clean(
                '' !== $description ? $description : $context['submitted'],
                $limits['description']
            );

            if ($fields) {
                $embed['fields'] = $fields;
            }

            return [
                'embeds' => [$embed],
                // The real defence against a visitor typing "@everyone" into a
                // survey field: Discord is told to resolve no mentions at all,
                // whatever the text turns out to contain.
                'allowed_mentions' => ['parse' => []],
            ];
        }

        public function interpret($code, $raw)
        {
            $verdict = parent::interpret($code, $raw);
            $decoded = json_decode((string) $raw, true);

            if (is_array($decoded)) {
                if (isset($decoded['message']) && !$verdict['ok']) {
                    $verdict['error'] = BPSVB_Notify_Safe::clip((string) $decoded['message'], 180);
                }

                if (isset($decoded['retry_after'])) {
                    $verdict['retry_after'] = (int) ceil((float) $decoded['retry_after']);
                }
            }

            return $verdict;
        }
    }
}

if (!class_exists('BPSVB_Notify_Telegram')) {
    class BPSVB_Notify_Telegram extends BPSVB_Notify_Channel
    {
        public function id()
        {
            return 'telegram';
        }

        public function label()
        {
            return __('Telegram', 'survey-form-block');
        }

        public function secretKeys()
        {
            return ['token'];
        }

        public function validate($config)
        {
            $token = isset($config['token']) ? trim((string) $config['token']) : '';
            $chat = isset($config['chat_id']) ? trim((string) $config['chat_id']) : '';

            // BotFather issues "<digits>:<base64-ish>"; checking the shape here
            // turns a typo into a clear message instead of a 404 from Telegram.
            if (!preg_match('/^\d{5,}:[A-Za-z0-9_-]{20,}$/', $token)) {
                return new WP_Error('svb_tg_token', __('That bot token does not look right. Copy it from BotFather.', 'survey-form-block'));
            }

            if (!preg_match('/^-?\d+$/', $chat)) {
                return new WP_Error('svb_tg_chat', __('The chat ID is a number. Use Detect to find it.', 'survey-form-block'));
            }

            return BPSVB_Notify_Safe::checkUrl($this->endpoint($config), 'telegram');
        }

        public function endpoint($config)
        {
            return 'https://api.telegram.org/bot' . trim((string) $config['token']) . '/sendMessage';
        }

        public function body($config, $context)
        {
            $clean = function ($text, $limit = 400) {
                return BPSVB_Notify_Safe::defuse(BPSVB_Notify_Safe::clip($text, $limit), 'telegram');
            };

            $lines = ['<b>' . $clean($this->heading($context), 200) . '</b>'];

            $description = $this->description($context);

            if ('' !== $description) {
                $lines[] = $clean($description, 600);
            }

            $lines[] = '';

            foreach ($context['answers'] as $answer) {
                $lines[] = '<b>' . $clean($answer['label'], 120) . ':</b> ' . $clean($answer['value'], 600);
            }

            if ($context['answers']) {
                $lines[] = '';
            }

            $lines[] = $clean($this->footer($context), 200);
            $lines[] = '<a href="' . esc_url($context['url']) . '">' . __('View responses', 'survey-form-block') . '</a>';

            return [
                'chat_id' => (string) $config['chat_id'],
                'text' => BPSVB_Notify_Safe::clip(implode("\n", $lines), BPSVB_Notify_Safe::LIMITS['telegram']['message']),
                'parse_mode' => 'HTML',
                'disable_web_page_preview' => true,
            ];
        }

        public function interpret($code, $raw)
        {
            $verdict = parent::interpret($code, $raw);
            $decoded = json_decode((string) $raw, true);

            if (!is_array($decoded)) {
                return $verdict;
            }

            // Telegram is explicit about success, so trust `ok` over the status.
            if (array_key_exists('ok', $decoded)) {
                $verdict['ok'] = (bool) $decoded['ok'];
            }

            if (!$verdict['ok'] && isset($decoded['description'])) {
                $verdict['error'] = BPSVB_Notify_Safe::clip((string) $decoded['description'], 180);
            }

            if (isset($decoded['parameters']['retry_after'])) {
                $verdict['retry_after'] = (int) $decoded['parameters']['retry_after'];
            }

            return $verdict;
        }
    }
}

if (!class_exists('BPSVB_Notify_Channels')) {
    class BPSVB_Notify_Channels
    {
        /** @var BPSVB_Notify_Channel[]|null */
        private static $channels = null;

        /**
         * @return BPSVB_Notify_Channel[] Keyed by channel id.
         */
        public static function all()
        {
            if (null !== self::$channels) {
                return self::$channels;
            }

            $channels = [];

            foreach ([new BPSVB_Notify_Slack(), new BPSVB_Notify_Discord(), new BPSVB_Notify_Telegram()] as $channel) {
                $channels[$channel->id()] = $channel;
            }

            /**
             * Registers additional notification channels.
             *
             * @param BPSVB_Notify_Channel[] $channels Keyed by channel id.
             */
            $channels = apply_filters('bpsvb_notification_channels', $channels);

            self::$channels = array_filter($channels, function ($channel) {
                return $channel instanceof BPSVB_Notify_Channel;
            });

            return self::$channels;
        }

        /**
         * @param string $id
         * @return BPSVB_Notify_Channel|null
         */
        public static function get($id)
        {
            $channels = self::all();

            return isset($channels[$id]) ? $channels[$id] : null;
        }

        /** Test seam; the filter result is cached for the request otherwise. */
        public static function reset()
        {
            self::$channels = null;
        }
    }
}
