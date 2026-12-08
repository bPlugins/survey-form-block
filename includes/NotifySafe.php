<?php
/**
 * Safety helpers for outbound notifications.
 *
 * Everything a notification carries comes from a public, unauthenticated form,
 * and it is about to be posted to a chat room that may hold thousands of
 * people. Two things therefore have to be true before any payload is built:
 *
 * 1. The destination really is the service it claims to be. Restricting each
 *    channel to its own hosts means an admin - or a hijacked admin session -
 *    cannot turn the site into a request proxy for internal addresses.
 *
 * 2. Nothing a visitor typed can act as markup or as a mention. "@everyone" in
 *    a survey answer must arrive as plain text, not as a notification to every
 *    member of the server.
 *
 * These are static helpers with no state so the test suite can exercise them
 * directly; see tests/php/test-notify-safe.php.
 */

if (!defined('ABSPATH')) {exit;}

if (!class_exists('BPSVB_Notify_Safe')) {
    class BPSVB_Notify_Safe
    {
        /**
         * Hosts each channel is allowed to talk to.
         *
         * An exact-match allowlist, not a pattern: "discord.com.evil.test" must
         * not pass, and neither must an IP address. Because every supported
         * channel posts to a known vendor endpoint, this removes server-side
         * request forgery from the free build entirely - there is no user-
         * supplied host to abuse. The generic webhook channel in the premium
         * build cannot use this list and does its own, much more careful,
         * address checking.
         */
        const HOSTS = [
            'slack' => ['hooks.slack.com'],
            'discord' => ['discord.com', 'discordapp.com'],
            'telegram' => ['api.telegram.org'],
        ];

        /**
         * Hard limits imposed by each service. A payload over the limit is
         * rejected outright by the API, which would lose the whole notification
         * rather than just the long answer, so text is cut to fit instead.
         */
        const LIMITS = [
            'slack' => ['block' => 2900, 'total' => 39000],
            'discord' => ['field' => 1000, 'description' => 4000, 'total' => 5800, 'fields' => 25],
            'telegram' => ['message' => 4000],
        ];

        /**
         * Is this URL a legitimate endpoint for the given channel?
         *
         * @param string $url     Candidate endpoint.
         * @param string $channel Channel id; a key of self::HOSTS.
         * @return true|WP_Error
         */
        public static function checkUrl($url, $channel)
        {
            $url = trim((string) $url);

            if ('' === $url) {
                return new WP_Error('svb_url_empty', __('Enter the webhook URL.', 'survey-form-block'));
            }

            $parts = wp_parse_url($url);

            if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
                return new WP_Error('svb_url_malformed', __('That does not look like a web address.', 'survey-form-block'));
            }

            // Plain HTTP would put the webhook secret - which is the whole of
            // the credential - on the wire in clear text.
            if ('https' !== strtolower($parts['scheme'])) {
                return new WP_Error('svb_url_insecure', __('The address must start with https://.', 'survey-form-block'));
            }

            // A host with credentials or a port is never valid for these
            // services and is a classic way to smuggle a different target past
            // a careless check.
            if (isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
                return new WP_Error('svb_url_unexpected', __('Remove anything after the host name except the path.', 'survey-form-block'));
            }

            $allowed = isset(self::HOSTS[$channel]) ? self::HOSTS[$channel] : [];
            $host = strtolower($parts['host']);

            if (!in_array($host, $allowed, true)) {
                return new WP_Error(
                    'svb_url_host',
                    sprintf(
                        /* translators: 1: the host that was entered, 2: the host that was expected. */
                        __('That address points at %1$s. It should be %2$s.', 'survey-form-block'),
                        $host,
                        implode(__(' or ', 'survey-form-block'), $allowed)
                    )
                );
            }

            return true;
        }

        /**
         * Removes anything in visitor-supplied text that a chat service would
         * treat as a broadcast mention.
         *
         * Discord is also sent allowed_mentions:{parse:[]}, which is the real
         * fix; this is the second layer, so a future payload change cannot
         * quietly re-enable mass pings. A zero-width space after the "@" keeps
         * the text readable while making it inert.
         *
         * @param string $text    Untrusted text.
         * @param string $channel Channel id.
         * @return string
         */
        public static function defuse($text, $channel)
        {
            $text = (string) $text;

            // Control characters would break JSON framing or hide content.
            $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text);

            if ('slack' === $channel) {
                // Slack's own escaping rules. Once < and > are entities, its
                // special sequences - <!channel>, <!here>, <@U123> - are just
                // words, so this one step covers both markup and mentions.
                return str_replace(['&', '<', '>'], ['&amp;', '&lt;', '&gt;'], $text);
            }

            if ('discord' === $channel) {
                // Break the three broadcast forms, and defang role and user
                // mentions so they render as text rather than resolving.
                $text = preg_replace('/@(everyone|here)\b/iu', "@\xE2\x80\x8B$1", $text);
                $text = preg_replace('/<@([!&]?\d+)>/u', "<@\xE2\x80\x8B$1>", $text);

                return $text;
            }

            if ('telegram' === $channel) {
                // Sent with parse_mode=HTML. Telegram decodes only &lt; &gt;
                // and &amp;, so esc_html() is the wrong tool here - its &quot;
                // and &#039; would arrive as literal text in the message.
                return str_replace(['&', '<', '>'], ['&amp;', '&lt;', '&gt;'], $text);
            }

            return $text;
        }

        /**
         * Cuts text to a limit without splitting a multi-byte character.
         *
         * @param string $text
         * @param int    $limit
         * @return string
         */
        public static function clip($text, $limit)
        {
            $text = (string) $text;
            $limit = max(1, (int) $limit);

            if (mb_strlen($text) <= $limit) {
                return $text;
            }

            return rtrim(mb_substr($text, 0, $limit - 1)) . "\xE2\x80\xA6";
        }

        /**
         * Flattens one stored answer into a single line of readable text.
         *
         * @param mixed $value
         * @return string
         */
        public static function readable($value)
        {
            if (is_array($value)) {
                $value = implode(', ', array_map('strval', array_filter($value, 'is_scalar')));
            } elseif (is_bool($value)) {
                $value = $value ? __('Yes', 'survey-form-block') : __('No', 'survey-form-block');
            }

            if (null === $value || '' === $value) {
                return '';
            }

            return trim(preg_replace('/\s+/u', ' ', (string) $value));
        }

        /**
         * Hides the secret half of an endpoint so it can be shown in the admin
         * and written to the delivery log without disclosing the credential.
         *
         * For every supported channel the URL *is* the password, so only the
         * host and enough of the path to recognise the destination survive.
         *
         * @param string $url
         * @return string
         */
        public static function mask($url)
        {
            $parts = wp_parse_url((string) $url);

            if (!is_array($parts) || empty($parts['host'])) {
                return '';
            }

            $path = isset($parts['path']) ? trim($parts['path'], '/') : '';
            $segments = '' === $path ? [] : explode('/', $path);
            $shown = [];

            foreach ($segments as $index => $segment) {
                // Keep short, non-secret leading segments ("services", "api"),
                // and the first few characters of the first long one so the
                // user can tell two destinations apart.
                if ($index < 1 || mb_strlen($segment) <= 8) {
                    $shown[] = $segment;
                    continue;
                }

                $shown[] = mb_substr($segment, 0, 4) . '…';
                break;
            }

            return $parts['host'] . '/' . implode('/', $shown) . (count($segments) > count($shown) ? '/•••' : '');
        }
    }
}
