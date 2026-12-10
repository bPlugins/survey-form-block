<?php
/**
 * Server-side survey schema.
 *
 * A survey's questions live only in its block attributes, inside the post
 * that holds it, so until now the server never knew a question's type or
 * options. That is what results summaries, NPS math and answer validation
 * need. This records, per survey id, the question list and the post that owns
 * the survey, in the column-map table (`field_schema`, `post_id`).
 *
 * Written whenever a post containing survey blocks is saved - through the
 * editor's REST save, the classic editor, a WXR import or wp_insert_post() -
 * and, for surveys saved before this existed, built on demand by ensure().
 */

if (!defined('ABSPATH')) {exit;}

require_once __DIR__ . '/SurveyDataModel.php';

if (!class_exists('BPSVB_Schema_Index')) {
    class BPSVB_Schema_Index
    {
        const BLOCK = 'svb/survey-block';

        public function __construct()
        {
            add_action('save_post', [$this, 'onSave'], 20, 2);
        }

        /**
         * @param int     $post_id
         * @param WP_Post $post
         * @return void
         */
        public function onSave($post_id, $post)
        {
            if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id) || !$post instanceof WP_Post) {
                return;
            }

            if (false === strpos((string) $post->post_content, '<!-- wp:' . self::BLOCK)) {
                return;
            }

            self::indexPost($post);
        }

        /**
         * Records every survey in a post.
         *
         * @param WP_Post $post
         * @return int Surveys recorded.
         */
        public static function indexPost($post)
        {
            // The columns this writes arrive with schema 3 / table version 4.
            if (class_exists('BPSVB_Init')) {
                BPSVB_Init::maybeUpgrade();
            }

            $surveys = self::surveysInBlocks(parse_blocks((string) $post->post_content));

            foreach ($surveys as $survey) {
                self::store($survey, (int) $post->ID);
            }

            return count($surveys);
        }

        /**
         * Finds the survey blocks in a parsed block tree, nested ones included.
         *
         * @param array $blocks Output of parse_blocks().
         * @return array[] Each: form_id, form_name, fields (see fieldSchema()).
         */
        public static function surveysInBlocks($blocks)
        {
            $found = [];

            foreach ((array) $blocks as $block) {
                if (self::BLOCK === ($block['blockName'] ?? null)) {
                    $attrs = (array) ($block['attrs'] ?? []);
                    $form = (array) ($attrs['form'] ?? []);
                    $form_id = isset($form['id']) ? sanitize_text_field((string) $form['id']) : '';

                    if ('' !== $form_id && isset($attrs['fields']) && is_array($attrs['fields'])) {
                        $found[] = [
                            'form_id' => $form_id,
                            'form_name' => self::plain($form['title'] ?? ''),
                            'fields' => self::fieldSchema($attrs['fields']),
                        ];
                    }
                }

                if (!empty($block['innerBlocks'])) {
                    $found = array_merge($found, self::surveysInBlocks($block['innerBlocks']));
                }
            }

            return $found;
        }

        /**
         * Reduces the block's field attributes to what the server needs.
         *
         * Section dividers, untyped and disabled fields collect no answers and
         * are left out.
         *
         * @param array $fields Block `fields` attribute.
         * @return array[] id, type, label, required, and per type: options,
         *                 max (stars / scale end), min, on / off labels.
         */
        public static function fieldSchema($fields)
        {
            $schema = [];

            foreach ((array) $fields as $field) {
                $field = (array) $field;
                $type = isset($field['type']) ? sanitize_key((string) $field['type']) : '';
                $id = isset($field['id']) ? sanitize_text_field((string) $field['id']) : '';

                if ('' === $id || '' === $type || 'section' === $type || !empty($field['isDisable'])) {
                    continue;
                }

                $item = [
                    'id' => $id,
                    'type' => $type,
                    'label' => self::plain($field['label'] ?? ''),
                    'required' => !empty($field['isRequired']),
                ];

                if (in_array($type, ['radio', 'select', 'checkbox'], true)) {
                    $item['options'] = [];

                    foreach ((array) ($field['options'] ?? []) as $option) {
                        $option = (array) $option;
                        $value = isset($option['value']) ? (string) $option['value'] : '';

                        if ('' !== $value) {
                            $item['options'][] = ['value' => $value, 'label' => self::plain($option['label'] ?? $value)];
                        }
                    }
                }

                if ('star_rating' === $type) {
                    $stars = (int) ($field['maxStars'] ?? 5);
                    $item['max'] = $stars > 0 ? $stars : 5;
                }

                if ('range_slider' === $type) {
                    $item['min'] = isset($field['min']) && is_numeric($field['min']) ? (float) $field['min'] : 0.0;
                    $item['max'] = isset($field['max']) && is_numeric($field['max']) ? (float) $field['max'] : 100.0;
                }

                if ('toggle' === $type) {
                    $item['on'] = self::plain($field['onLabel'] ?? '') ?: 'Yes';
                    $item['off'] = self::plain($field['offLabel'] ?? '') ?: 'No';
                }

                // RSVP stores a fixed slug, never the author's wording, so the
                // tally survives a renamed answer or a translated site. The
                // labels ride along only so the summary can print them.
                if ('rsvp' === $type) {
                    $item['options'] = [
                        ['value' => 'going', 'label' => self::plain($field['goingLabel'] ?? '') ?: __('Going', 'survey-form-block')],
                        ['value' => 'not_going', 'label' => self::plain($field['notGoingLabel'] ?? '') ?: __('Not going', 'survey-form-block')],
                    ];

                    if (false !== ($field['showMaybe'] ?? true)) {
                        $item['options'][] = ['value' => 'maybe', 'label' => self::plain($field['maybeLabel'] ?? '') ?: __('Maybe', 'survey-form-block')];
                    }

                    // The guest count lives under its own key, `<id>_g`, and is
                    // summarised inside the RSVP card rather than as a second
                    // question of its own.
                    $item['guests'] = false !== ($field['askGuests'] ?? true);
                    $item['maxGuests'] = max(0, (int) ($field['maxGuests'] ?? 10));

                    // Capacity settings, recorded as the block saved them. This
                    // plugin does not act on them; Survey Form Block Pro reads
                    // them through the bpsvb_rsvp_capacity filter.
                    $item['capacity'] = max(0, (int) ($field['capacity'] ?? 0));
                    $item['capacityFull'] = 'close' === ($field['capacityFull'] ?? 'waitlist') ? 'close' : 'waitlist';
                    $item['waitlistLabel'] = self::plain($field['waitlistLabel'] ?? '');
                    $item['waitlistMsg'] = self::plain($field['waitlistMsg'] ?? '');
                    $item['fullMsg'] = self::plain($field['fullMsg'] ?? '');
                }

                $schema[] = $item;
            }

            return $schema;
        }

        /**
         * Saves one survey's schema.
         *
         * The first post to save a survey id owns it; a later post saving the
         * same id (an older duplicate) updates the schema but not the owner.
         * The label map is filled only when empty - the editor keeps it.
         *
         * @param array $survey  form_id, form_name, fields.
         * @param int   $post_id Post holding the survey.
         * @return void
         */
        private static function store($survey, $post_id)
        {
            global $wpdb;

            $table = $wpdb->prefix . 'svb_columns';
            $schema = (string) wp_json_encode($survey['fields']);
            $labels = (string) wp_json_encode(array_column($survey['fields'], 'label', 'id'));
            $now = current_time('mysql');

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom table, prepared.
            $row = $wpdb->get_row($wpdb->prepare('SELECT id, post_id, columns FROM %i WHERE form_id = %s LIMIT 1', $table, $survey['form_id']), ARRAY_A);

            if (!$row) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom table.
                $wpdb->insert($table, [
                    'form_id' => $survey['form_id'],
                    'form_name' => $survey['form_name'],
                    'columns' => $labels,
                    'created_at' => $now,
                    'post_id' => $post_id,
                    'field_schema' => $schema,
                    'updated_at' => $now,
                ]);

                return;
            }

            $update = ['field_schema' => $schema, 'updated_at' => $now];

            if (empty($row['post_id'])) {
                $update['post_id'] = $post_id;
            }

            if ('' !== $survey['form_name']) {
                $update['form_name'] = $survey['form_name'];
            }

            if (!BPSVB_Survey_Data_Model::decodePayload((string) $row['columns'])) {
                $update['columns'] = $labels;
            }

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom table.
            $wpdb->update($table, $update, ['id' => (int) $row['id']]);
        }

        /**
         * The stored schema of a survey, building it first when the survey was
         * last saved before the schema existed.
         *
         * @param string $form_id
         * @return array[]|null The question list, or null when no post holds it.
         */
        public static function ensure($form_id)
        {
            // get() reads a column that arrives with the upgrade, and nothing
            // guarantees admin_init has run first (WP-CLI, cron, other callers).
            if (class_exists('BPSVB_Init')) {
                BPSVB_Init::maybeUpgrade();
            }

            $schema = self::get($form_id);

            if (null !== $schema) {
                return $schema;
            }

            global $wpdb;

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one-off lookup, prepared.
            $ids = $wpdb->get_col($wpdb->prepare(
                "SELECT ID FROM {$wpdb->posts} WHERE post_content LIKE %s AND post_content LIKE %s AND post_status NOT IN ('trash', 'auto-draft', 'inherit') ORDER BY ID ASC LIMIT 20",
                '%' . $wpdb->esc_like('<!-- wp:' . self::BLOCK) . '%',
                '%' . $wpdb->esc_like('"id":"' . $form_id . '"') . '%'
            ));

            foreach ((array) $ids as $id) {
                $post = get_post((int) $id);

                if ($post) {
                    self::indexPost($post);
                }
            }

            return self::get($form_id);
        }

        /**
         * @param string $form_id
         * @return array[]|null Stored question list, or null when none.
         */
        public static function get($form_id)
        {
            global $wpdb;

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom table, prepared.
            $raw = $wpdb->get_var($wpdb->prepare('SELECT field_schema FROM %i WHERE form_id = %s LIMIT 1', $wpdb->prefix . 'svb_columns', $form_id));

            if (null === $raw || '' === $raw) {
                return null;
            }

            $schema = json_decode((string) $raw, true);

            return is_array($schema) ? $schema : null;
        }

        /**
         * @param mixed $text Rich text.
         * @return string Plain text.
         */
        private static function plain($text)
        {
            return trim(html_entity_decode(wp_strip_all_tags((string) $text), ENT_QUOTES, 'UTF-8'));
        }

        /**
         * Whether a survey with this id exists on the site: a post holding it
         * has been saved and indexed.
         *
         * A response to an id nobody created is still stored, but nothing is
         * sent on its behalf - the id, like everything else in the request,
         * came from a public form.
         *
         * @param string $form_id
         * @return bool
         */
        public static function isKnown($form_id)
        {
            return '' !== (string) $form_id && 0 !== self::postId($form_id);
        }

        /**
         * The author of the post that holds a survey, or 0 when none does.
         *
         * @param string $form_id
         * @return int
         */
        public static function owner($form_id)
        {
            $post = get_post(self::postId($form_id));

            return $post instanceof WP_Post ? (int) $post->post_author : 0;
        }

        /**
         * The id of the post that holds a survey, or 0.
         *
         * @param string $form_id
         * @return int
         */
        private static function postId($form_id)
        {
            static $cache = [];

            $form_id = (string) $form_id;

            if ('' === $form_id) {
                return 0;
            }

            if (!array_key_exists($form_id, $cache)) {
                global $wpdb;

                // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom table, prepared, cached for the request.
                $cache[$form_id] = (int) $wpdb->get_var($wpdb->prepare(
                    'SELECT post_id FROM %i WHERE form_id = %s LIMIT 1',
                    $wpdb->prefix . 'svb_columns',
                    $form_id
                ));
            }

            return $cache[$form_id];
        }

        /**
         * The survey's own title and description, read from the saved block.
         *
         * Notifications need these, and they deliberately are not taken from
         * the submission: everything in that request came from a public form
         * and could say anything. The block in the post is what the site owner
         * actually wrote, so it is read back from there instead.
         *
         * Falls back to an empty result for a survey whose holding post is not
         * indexed yet; such a survey sends no notifications (isKnown()).
         *
         * @param string $form_id
         * @return array{title: string, description: string}
         */
        public static function details($form_id)
        {
            global $wpdb;

            $empty = ['title' => '', 'description' => ''];

            if ('' === (string) $form_id) {
                return $empty;
            }

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom table, prepared.
            $post_id = (int) $wpdb->get_var($wpdb->prepare(
                'SELECT post_id FROM %i WHERE form_id = %s LIMIT 1',
                $wpdb->prefix . 'svb_columns',
                $form_id
            ));

            if (!$post_id) {
                return $empty;
            }

            $post = get_post($post_id);

            if (!$post instanceof WP_Post) {
                return $empty;
            }

            return self::findForm(parse_blocks((string) $post->post_content), (string) $form_id) ?: $empty;
        }

        /**
         * Walks a block tree for one survey's form attributes.
         *
         * @param array  $blocks
         * @param string $form_id
         * @return array|null
         */
        private static function findForm($blocks, $form_id)
        {
            foreach ((array) $blocks as $block) {
                if (self::BLOCK === ($block['blockName'] ?? null)) {
                    $form = (array) (($block['attrs'] ?? [])['form'] ?? []);

                    if (isset($form['id']) && (string) $form['id'] === $form_id) {
                        return [
                            'title' => self::plain($form['title'] ?? ''),
                            'description' => self::plain($form['description'] ?? ''),
                        ];
                    }
                }

                if (!empty($block['innerBlocks'])) {
                    $found = self::findForm($block['innerBlocks'], $form_id);

                    if ($found) {
                        return $found;
                    }
                }
            }

            return null;
        }
    }

    new BPSVB_Schema_Index();
}
