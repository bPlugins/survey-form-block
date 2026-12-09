<?php
/**
 * Reading and writing the delivery log.
 *
 * Every outbound notification - chat or email - passes through here, so the
 * admin can always answer "did that actually arrive?". Nothing a visitor wrote
 * is stored: only where a message was headed, what the service said, and when
 * to try again.
 */

if (!defined('ABSPATH')) {exit;}

require_once __DIR__ . '/NotifySafe.php';

if (!class_exists('BPSVB_Notify_Log')) {
    class BPSVB_Notify_Log
    {
        /** Backoff between attempts, in seconds. One entry per retry. */
        const BACKOFF = [60, 300, 1800];

        /** Rows older than this are pruned. */
        const KEEP_DAYS = 30;

        /**
         * @return string Fully prefixed table name.
         */
        public static function table()
        {
            global $wpdb;

            return $wpdb->prefix . 'svb_notify_log';
        }

        /**
         * Adds a job waiting to be sent.
         *
         * @param array  $destination Stored destination.
         * @param array  $body        Request body for the channel.
         * @param array  $context     Message context, for the response id.
         * @return int Row id, or 0 on failure.
         */
        public static function queue($destination, $body, $context)
        {
            global $wpdb;

            $inserted = $wpdb->insert(self::table(), [ // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom table.
                'destination_id' => $destination['id'],
                'channel' => $destination['channel'],
                'response_id' => isset($context['response_id']) ? (int) $context['response_id'] : null,
                'form_id' => isset($context['form_id']) ? $context['form_id'] : '',
                'status' => 'queued',
                'target' => BPSVB_Notify_Safe::clip(BPSVB_Notify_Destinations::describe($destination), 180),
                'next_try' => time(),
                'payload' => wp_json_encode($body),
            ]);

            return $inserted ? (int) $wpdb->insert_id : 0;
        }

        /**
         * Records a delivery that was attempted immediately, without queueing.
         *
         * Response emails use this: wp_mail() is synchronous and there is
         * nothing to retry, but the outcome still belongs in the same log so
         * one screen can report on every channel.
         *
         * @param string $destination_id What the admin screen looks results up
         *                               by. A chat destination's own id, or the
         *                               channel name for email, which has none.
         * @param string $channel
         * @param string $target  Where it was headed; no credentials.
         * @param bool   $ok
         * @param string $error
         * @param array  $context
         * @return void
         */
        public static function record($destination_id, $channel, $target, $ok, $error, $context = [])
        {
            global $wpdb;

            $wpdb->insert(self::table(), [ // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom table.
                'destination_id' => $destination_id,
                'channel' => $channel,
                'response_id' => isset($context['response_id']) ? (int) $context['response_id'] : null,
                'form_id' => isset($context['form_id']) ? $context['form_id'] : '',
                'status' => $ok ? 'sent' : 'failed',
                'attempts' => 1,
                'error' => BPSVB_Notify_Safe::clip((string) $error, 240),
                'target' => BPSVB_Notify_Safe::clip((string) $target, 180),
            ]);
        }

        /**
         * Jobs that are ready to be attempted.
         *
         * @param int $limit
         * @return array[]
         */
        public static function due($limit = 5)
        {
            global $wpdb;

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom table, prepared.
            $rows = $wpdb->get_results($wpdb->prepare(
                'SELECT * FROM %i WHERE status IN (%s, %s) AND next_try <= %d ORDER BY id ASC LIMIT %d',
                self::table(),
                'queued',
                'retry',
                time(),
                max(1, (int) $limit)
            ), ARRAY_A);

            return is_array($rows) ? $rows : [];
        }

        /**
         * Writes the outcome of one attempt.
         *
         * @param array $row      The job as read from the table.
         * @param array $verdict  ok, error, retry_after.
         * @param int   $code     HTTP status.
         * @return string The new status.
         */
        public static function settle($row, $verdict, $code)
        {
            global $wpdb;

            $attempts = (int) $row['attempts'] + 1;

            if (!empty($verdict['ok'])) {
                $wpdb->update(self::table(), [ // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom table.
                    'status' => 'sent',
                    'http_code' => $code,
                    'attempts' => $attempts,
                    'error' => '',
                    'payload' => null,
                ], ['id' => (int) $row['id']]);

                return 'sent';
            }

            $index = $attempts - 1;
            $exhausted = $index >= count(self::BACKOFF);
            $delay = $exhausted ? 0 : self::BACKOFF[$index];

            // A service that told us how long to wait knows better than we do.
            if (!empty($verdict['retry_after'])) {
                $delay = max($delay, (int) $verdict['retry_after']);
            }

            $status = $exhausted ? 'failed' : 'retry';

            $wpdb->update(self::table(), [ // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom table.
                'status' => $status,
                'http_code' => $code,
                'attempts' => $attempts,
                'error' => BPSVB_Notify_Safe::clip(isset($verdict['error']) ? $verdict['error'] : '', 240),
                'next_try' => $exhausted ? 0 : time() + $delay,
                // A job with no attempts left has no use for its payload, and
                // the payload is the one field that can hold answer text.
                'payload' => $exhausted ? null : $row['payload'],
            ], ['id' => (int) $row['id']]);

            return $status;
        }

        /**
         * The most recent attempt per destination, for the admin screen.
         *
         * @return array<string, array> Keyed by destination id.
         */
        public static function latest()
        {
            global $wpdb;

            $table = self::table();

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom table; it changes on every send, so it is not cached.
            $rows = $wpdb->get_results(
                $wpdb->prepare(
                    'SELECT l.destination_id, l.status, l.http_code, l.error, l.attempts, l.created_at
                     FROM %i l
                     INNER JOIN (
                         SELECT destination_id, MAX(id) AS newest
                         FROM %i
                         GROUP BY destination_id
                     ) newest ON newest.newest = l.id',
                    $table,
                    $table
                ),
                ARRAY_A
            );

            $byDestination = [];

            foreach ((array) $rows as $row) {
                $byDestination[$row['destination_id']] = [
                    'status' => $row['status'],
                    'code' => (int) $row['http_code'],
                    'error' => $row['error'],
                    'attempts' => (int) $row['attempts'],
                    'at' => $row['created_at'],
                ];
            }

            return $byDestination;
        }

        /**
         * Whether anything is currently failing, and the newest reason.
         *
         * Drives the warning on the responses screen, so a site whose mail or
         * webhooks have stopped working says so instead of staying quiet.
         *
         * @return array|null
         */
        public static function trouble()
        {
            global $wpdb;

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom table, prepared.
            $row = $wpdb->get_row($wpdb->prepare(
                'SELECT channel, target, error, created_at FROM %i WHERE status = %s ORDER BY id DESC LIMIT 1',
                self::table(),
                'failed'
            ), ARRAY_A);

            return $row ?: null;
        }

        /**
         * Forgets old rows, and any job still queued long after it mattered.
         *
         * @return void
         */
        public static function prune()
        {
            global $wpdb;

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom table, prepared.
            $wpdb->query($wpdb->prepare(
                'DELETE FROM %i WHERE created_at < %s',
                self::table(),
                gmdate('Y-m-d H:i:s', time() - (self::KEEP_DAYS * DAY_IN_SECONDS))
            ));
        }
    }
}
