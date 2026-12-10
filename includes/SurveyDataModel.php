<?php
/**
 * Submissions table gateway.
 */

if (!defined('ABSPATH')) {exit;}

if(!class_exists('BPSVB_Survey_Data_Model')) {
    class BPSVB_Survey_Data_Model
    {
        /**
         * Rows returned by getAllData() when no explicit limit is given.
         *
         * The list screen loads every row into the browser, so this is the point
         * at which "show me the submissions" stops being a safe request.
         */
        const DEFAULT_LIMIT = 2000;

        /** Hard ceiling, so a crafted ?limit= cannot ask for the whole table. */
        const MAX_LIMIT = 10000;

        // The responses table. "svb" is short, but every response collected so
        // far is stored in it, so the name is kept.
        private $table_name = 'svb_data';

        /**
         * Option holding the responses generation counter.
         *
         * Autoloaded, one row, one integer: anything that reads a cached view of
         * the responses can version its key on it for the price of no query at
         * all. Named after the responses table it counts, and kept with it.
         */
        const GENERATION = 'bpsvb_data_generation';

        /** The counter's name before 1.4.2, read until the new one exists. */
        const LEGACY_GENERATION = 'svb_data_generation';

        public function __construct()
        {
            global $wpdb;
            $this->table_name = $wpdb->prefix . $this->table_name;
        }

        /**
         * How many times the responses table has changed.
         *
         * Deliberately not per survey. Anything that busts one survey's entry is
         * a write, and a write is also the moment that survey's cache was going
         * to miss anyway - so splitting the counter would buy precision only in
         * the case where it changes nothing, at the cost of an option that grows
         * with the number of surveys on the site.
         *
         * @return int
         */
        public static function generation()
        {
            $generation = get_option(self::GENERATION, null);

            return (int) (null === $generation ? get_option(self::LEGACY_GENERATION, 0) : $generation);
        }

        /**
         * Records that the responses have changed.
         *
         * Called from every path that writes to the table. A cached summary is
         * keyed on the value this returns, so a deleted or edited response drops
         * out of the numbers at once instead of lingering for the life of the
         * transient.
         *
         * @return void
         */
        public static function touch()
        {
            // No autoload flag on the way in: update_option() keeps whatever the
            // row already had, and the first write registers it autoloaded.
            update_option(self::GENERATION, self::generation() + 1, true);
        }

        /**
         * @param array $data Row to insert.
         * @return int Insert id, or 0 on failure.
         */
        public function addData($data)
        {
            global $wpdb;

            $data['created_at'] = wp_date('Y-m-d H:i:s', current_time('U'));

            // The public submit endpoint passes it, 0 unless the page was fresh.
            if (!array_key_exists('user_id', $data)) {
                $data['user_id'] = get_current_user_id();
            }

            $wpdb->insert($this->table_name, $data); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom table.

            self::touch();

            return (int) $wpdb->insert_id;
        }

        /**
         * @param array $data  Columns to set.
         * @param array $where Match clause.
         * @return int|false Rows affected, or false on error.
         */
        public function updateData($data, $where)
        {
            global $wpdb;

            $updated = $wpdb->update($this->table_name, $data, $where); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom table.

            self::touch();

            return $updated;
        }

        /**
         * Newest submissions first, capped.
         *
         * @param int $limit Maximum rows.
         * @return array
         */
        public function getAllData($limit = self::DEFAULT_LIMIT)
        {
            global $wpdb;

            $limit = min(max((int) $limit, 1), self::MAX_LIMIT);

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL -- custom table, prepared below.
            $data = $wpdb->get_results(
                $wpdb->prepare("SELECT * FROM %i ORDER BY id DESC LIMIT %d", $this->table_name, $limit),
                'ARRAY_A'
            );

            if (!is_array($data)) {
                return [];
            }

            foreach ($data as $index => $item) {
                $data[$index]['data'] = self::decodePayload($item['data']);
            }

            return $data;
        }

        /**
         * @return int Total stored submissions.
         */
        public function countAll()
        {
            global $wpdb;

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL -- custom table, prepared below.
            return (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM %i", $this->table_name));
        }

        /**
         * @param string $form_id Form identifier.
         * @return array|null One row, or null.
         */
        public function getDataByFormId($form_id)
        {
            global $wpdb;

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL -- custom table, prepared below.
            return $wpdb->get_row(
                $wpdb->prepare("SELECT * FROM %i WHERE form_id = %s LIMIT 1", $this->table_name, $form_id),
                'ARRAY_A'
            );
        }

        /**
         * Permanently removes responses by id.
         *
         * @param array $ids Row ids.
         * @return int Rows deleted.
         */
        public function deleteByIds($ids)
        {
            global $wpdb;

            $ids = array_values(array_unique(array_filter(array_map('absint', (array) $ids))));

            if (!$ids) {
                return 0;
            }

            // The placeholder list is built from a counted array of integers, not
            // from anything the request supplied.
            $placeholders = implode(',', array_fill(0, count($ids), '%d'));

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL -- custom table, prepared below.
            $deleted = (int) $wpdb->query(
                $wpdb->prepare(
                    "DELETE FROM %i WHERE id IN ({$placeholders})", // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $placeholders is only "%d", once per id.
                    array_merge([$this->table_name], $ids)
                )
            );

            self::touch();

            return $deleted;
        }

        /**
         * Replaces the stored answers of one response.
         *
         * Only the answer payload is writable; the form it belongs to and when it
         * arrived are facts about the submission and stay as recorded.
         *
         * @param int   $id      Row id.
         * @param array $answers Answers keyed by field id.
         * @return bool Whether the row was updated.
         */
        public function updateAnswers($id, $answers)
        {
            global $wpdb;

            $id = absint($id);

            if (!$id) {
                return false;
            }

            $existing = $this->getById($id);

            if (!$existing) {
                return false;
            }

            // Keep the bookkeeping keys the submission carried (form id, title,
            // creator) so the row still identifies itself after an edit.
            $current = self::decodePayload($existing['data']);
            $merged = array_merge($current, (array) $answers);

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom table.
            $updated = $wpdb->update(
                $this->table_name,
                ['data' => (string) wp_json_encode($merged)],
                ['id' => $id],
                ['%s'],
                ['%d']
            );

            self::touch();

            return false !== $updated;
        }

        /**
         * @param int $id Row id.
         * @return array|null
         */
        public function getById($id)
        {
            global $wpdb;

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL -- custom table, prepared below.
            return $wpdb->get_row(
                $wpdb->prepare("SELECT * FROM %i WHERE id = %d", $this->table_name, absint($id)),
                'ARRAY_A'
            );
        }

        /**
         * Calls $callback for every response of a survey, oldest first, reading
         * in batches so a long-running survey never loads into memory at once.
         *
         * @param string   $form_id  Survey id.
         * @param callable $callback Receives one row (id, data, created_at).
         * @param int      $batch    Rows per query.
         * @return void
         */
        public static function forEachResponse($form_id, $callback, $batch = 500)
        {
            global $wpdb;

            $table = $wpdb->prefix . 'svb_data';
            $after = 0;

            do {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom table, prepared.
                $rows = $wpdb->get_results($wpdb->prepare('SELECT id, data, created_at FROM %i WHERE form_id = %s AND id > %d ORDER BY id ASC LIMIT %d', $table, $form_id, $after, $batch), ARRAY_A);

                foreach ((array) $rows as $row) {
                    $callback($row);
                    $after = (int) $row['id'];
                }
            } while (is_array($rows) && count($rows) === $batch);
        }

        /**
         * Decodes a stored JSON payload.
         *
         * Two write formats exist in the wild. Rows written before this release went
         * through an extra stripslashes() on the way in; rows written since are
         * stored as plain JSON. Try the plain read first, then the legacy one,
         * so a single site can hold both without losing either.
         *
         * @param string $raw Stored column value.
         * @return array Decoded payload, or an empty array.
         */
        public static function decodePayload($raw)
        {
            if (!is_string($raw) || '' === $raw) {
                return [];
            }

            $decoded = json_decode($raw, true);

            if (JSON_ERROR_NONE === json_last_error() && is_array($decoded)) {
                return $decoded;
            }

            $decoded = json_decode(stripslashes($raw), true);

            return (JSON_ERROR_NONE === json_last_error() && is_array($decoded)) ? $decoded : [];
        }
    }
}
