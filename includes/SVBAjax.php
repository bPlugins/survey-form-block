<?php
/**
 * AJAX endpoints.
 *
 * The first three keep their names and response shapes because the bundled
 * scripts on already-published pages call them:
 *
 *   bpsvb_data_add            public   stores one survey submission
 *   bpsvb_get_all_data        admin    reads submissions for the list screen
 *   bpsvb_add_update_columns  editor   records the field-id -> label map for a form
 *   bpsvb_delete_responses    admin    removes stored responses
 *   bpsvb_update_response     admin    rewrites the answers of one response
 */

if (!defined('ABSPATH')) {exit;}

require_once __DIR__ . '/SurveyDataModel.php';
require_once __DIR__ . '/SurveyColumnModel.php';

if(!class_exists('BPSVB_Ajax')) {
    class BPSVB_Ajax
    {
        /**
         * Capability required to write a form's column map.
         *
         * `bpsvb_add_update_columns` is fired from the block editor while saving a
         * post, so it lines up with the capability that lets someone edit posts
         * in the first place.
         */
        const EDIT_CAP = 'edit_posts';

        /**
         * Largest stored response, in bytes.
         *
         * `data` is a TEXT column, so it holds 65,535 bytes and nothing on the
         * way in measures the payload. On a MySQL that is not in strict mode an
         * over-long response is truncated mid-JSON, decodePayload() then
         * swallows the broken JSON into an empty array, and the response reads
         * as blank on every screen with no error raised at any layer. Refusing
         * it outright leaves the visitor's answers on screen and tells them why.
         */
        const MAX_PAYLOAD = 60000;

        public function __construct()
        {
            add_action('wp_ajax_bpsvb_data_add', [$this, 'bpsvb_data_add']);
            add_action('wp_ajax_nopriv_bpsvb_data_add', [$this, 'bpsvb_data_add']);

            // The endpoint's name before 1.4.1. A page cached with the older
            // script still posts to it, and its visitors' answers must not be lost.
            add_action('wp_ajax_svb_data_add', [$this, 'bpsvb_data_add']);
            add_action('wp_ajax_nopriv_svb_data_add', [$this, 'bpsvb_data_add']);

            add_action('wp_ajax_bpsvb_get_all_data', [$this, 'get_all_data']);

            add_action('wp_ajax_bpsvb_add_update_columns', [$this, 'bpsvb_add_update_columns']);

            add_action('wp_ajax_bpsvb_delete_responses', [$this, 'bpsvb_delete_responses']);
            add_action('wp_ajax_bpsvb_update_response', [$this, 'bpsvb_update_response']);
        }

        /**
         * Guards the screens that read and write stored responses.
         *
         * Unlike the public submit endpoint, these are privileged: a stale nonce
         * here means a stale admin page, which is worth rejecting.
         *
         * @return void
         */
        private static function requireManager()
        {
            $nonce = isset($_REQUEST['nonce']) ? sanitize_text_field(wp_unslash($_REQUEST['nonce'])) : '';

            if (!wp_verify_nonce($nonce, 'bpsvb_ajax')) {
                wp_send_json_error(__('Your session has expired. Please reload the page.', 'survey-form-block'), 403);
            }

            if (!current_user_can('manage_options')) {
                wp_send_json_error(__('You do not have permission to manage responses.', 'survey-form-block'), 403);
            }
        }

        // phpcs:disable WordPress.Security.NonceVerification.Missing -- both handlers below call requireManager() first, which verifies the nonce and a manage_options check.

        /**
         * Permanently deletes one or more responses.
         *
         * @return void
         */
        public function bpsvb_delete_responses()
        {
            self::requireManager();

            $raw = isset($_POST['ids']) ? wp_unslash($_POST['ids']) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cast to integers below.
            $ids = is_array($raw) ? $raw : explode(',', (string) $raw);

            $model = new BPSVB_Survey_Data_Model();
            $deleted = $model->deleteByIds($ids);

            if (!$deleted) {
                wp_send_json_error(__('Nothing was deleted.', 'survey-form-block'));
            }

            wp_send_json_success(['deleted' => $deleted]);
        }

        /**
         * Rewrites the answers of one stored response.
         *
         * @return void
         */
        public function bpsvb_update_response()
        {
            self::requireManager();

            $id = isset($_POST['id']) ? absint(wp_unslash($_POST['id'])) : 0;

            if (!$id) {
                wp_send_json_error(__('Response not found.', 'survey-form-block'));
            }

            $answers = isset($_POST['answers'])
                ? json_decode(self::sanitize_submission(wp_unslash($_POST['answers'])), true) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_submission() cleans every value.
                : null;

            if (!is_array($answers)) {
                wp_send_json_error(__('Nothing to save.', 'survey-form-block'));
            }

            $model = new BPSVB_Survey_Data_Model();

            if (!$model->updateAnswers($id, $answers)) {
                wp_send_json_error(__('The response could not be saved.', 'survey-form-block'));
            }

            wp_send_json_success(['id' => $id, 'answers' => $model->getById($id)['data']]);
        }

        // phpcs:enable WordPress.Security.NonceVerification.Missing

        /**
         * Stores one submission. Public by design - this is the form endpoint.
         *
         * @return void
         */
        public function bpsvb_data_add()
        {
            // Deliberately not gated on the nonce.
            //
            // This endpoint is public, so a nonce cannot protect it: every
            // logged-out visitor is issued the *same* token, and there is no
            // privileged action to forge - anyone can post the form directly.
            // What the nonce did do was expire after 24 hours, so on any site
            // with page caching the cached HTML eventually carried a dead token
            // and real responses were rejected.
            //
            // It is still verified when present (a valid one marks a request as
            // coming from a freshly rendered page); abuse is handled by the rate
            // limit below, which keeps working no matter how the page is cached.
            // The survey's own nonce. A page cached before 1.4.2 still carries
            // the shared bpsvb_ajax one, which is accepted for one more release.
            $nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
            $isFresh = '' !== $nonce && (false !== wp_verify_nonce($nonce, 'bpsvb_submit') || false !== wp_verify_nonce($nonce, 'bpsvb_ajax'));

            // Was `!isset(...) && ... == ''`, which short-circuited on a form_id
            // that was present but empty, letting unattributable rows through.
            // The column holds 50 characters; a block never makes a longer id.
            $form_id = isset($_POST['form_id']) ? sanitize_text_field(wp_unslash($_POST['form_id'])) : '';

            if ('' === $form_id || strlen($form_id) > 50) {
                wp_send_json_error('form_id not found');
            }

            if (!self::withinRateLimit($isFresh)) {
                wp_send_json_error(
                    __('Too many submissions from this address. Please wait a moment and try again.', 'survey-form-block'),
                    429
                );
            }

            $payload = isset($_POST['data']) ? self::sanitize_submission(wp_unslash($_POST['data'])) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_submission() cleans every value.

            if (strlen($payload) > self::MAX_PAYLOAD) {
                wp_send_json_error(
                    __('That response is too long to save. Please shorten your longest answers and try again.', 'survey-form-block'),
                    413
                );
            }

            $answers = json_decode($payload, true);
            $answers = is_array($answers) ? $answers : [];

            /**
             * Filters a submission before it is stored.
             *
             * Returning a WP_Error refuses it and shows the error's message to
             * the visitor. Returning a changed array replaces the answers -
             * which is how the premium capacity check moves a late booking onto
             * the waiting list instead of throwing it away. This is the only
             * point at which a decision of that kind can be trusted, because
             * the public endpoint is the only thing a visitor cannot edit.
             *
             * @param array  $answers Sanitised answers keyed by field id.
             * @param string $form_id Survey id.
             */
            $filtered = apply_filters('bpsvb_pre_submission', $answers, $form_id);

            if (is_wp_error($filtered)) {
                wp_send_json_error($filtered->get_error_message(), 409);
            }

            if (is_array($filtered) && $filtered !== $answers) {
                // Re-sanitised, not trusted: a filter is ordinary PHP and may
                // have put anything in here.
                $payload = (string) wp_json_encode(self::sanitize_value($filtered));

                if (strlen($payload) > self::MAX_PAYLOAD) {
                    wp_send_json_error(
                        __('That response is too long to save. Please shorten your longest answers and try again.', 'survey-form-block'),
                        413
                    );
                }
            }

            // The survey's name and owner come from the post that holds it, not
            // from the request. A survey the site does not know (never saved
            // since 1.2.0, or an id nobody created) keeps the submitted name for
            // the Survey List, but sends no notifications (see isKnown()).
            $known = BPSVB_Schema_Index::isKnown($form_id);
            $title = $known ? BPSVB_Schema_Index::details($form_id)['title'] : '';

            if ('' === $title) {
                $title = isset($_POST['form_name']) ? mb_substr(sanitize_text_field(wp_unslash($_POST['form_name'])), 0, 200) : '';
            }

            $data = [
                'data' => $payload,
                'form_id' => $form_id,
                'form_creator_id' => $known ? BPSVB_Schema_Index::owner($form_id) : 0,
                'form_name' => $title,
                // Only a freshly rendered page proves the visitor meant to answer
                // as themselves; a cross-site post must not be filed under the
                // logged-in user it rides on.
                'user_id' => $isFresh ? get_current_user_id() : 0,
            ];

            $model = new BPSVB_Survey_Data_Model();
            $insert_id = $model->addData($data);

            if (!$insert_id) {
                wp_send_json_error('something went wrong!');
            }

            $answers = json_decode($data['data'], true);

            /**
             * Fires after a survey response is stored.
             *
             * Response emails hang off this (includes/Notifications.php), and
             * integrations can too.
             *
             * @param int    $insert_id Stored row id.
             * @param string $form_id   Survey id.
             * @param array  $answers   Sanitised answers keyed by field id.
             * @param string $form_name Survey title.
             */
            do_action('bpsvb_after_submission', $insert_id, $form_id, is_array($answers) ? $answers : [], $data['form_name']);

            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the name announced in 1.3.0, kept (deprecated) so code written for it keeps working.
            do_action_deprecated('svb_after_submission', [$insert_id, $form_id, is_array($answers) ? $answers : [], $data['form_name']], '1.4.1', 'bpsvb_after_submission');

            /**
             * Replaces the survey's own thank-you wording for this response.
             *
             * Needed because the server can decide something the visitor did
             * not: a booking that arrives after an event fills up is stored on
             * the waiting list, and telling them "Submitted successfully" would
             * be true and useless.
             *
             * @param string $notice  '' to use the survey's success message.
             * @param array  $answers Answers as stored.
             * @param string $form_id Survey id.
             */
            $notice = (string) apply_filters('bpsvb_submission_notice', '', is_array($answers) ? $answers : [], $form_id);

            wp_send_json_success(['id' => $insert_id, 'notice' => $notice]);
        }

        /**
         * Feeds the submissions list screen.
         *
         * @return void
         */
        public function get_all_data()
        {
            $nonce = isset($_GET['nonce']) ? sanitize_text_field(wp_unslash($_GET['nonce'])) : '';

            if (!wp_verify_nonce($nonce, 'bpsvb_ajax')) {
                wp_send_json_error('validation failed');
            }

            if (!current_user_can('manage_options')) {
                wp_send_json_error('insufficient permissions');
            }

            $model = new BPSVB_Survey_Data_Model();
            $columnsModel = new BPSVB_Survey_Column_Model();

            // Bounded so a site with a long submission history cannot exhaust
            // memory rendering this screen. `total` lets the UI say so.
            $limit = isset($_GET['limit']) ? absint(wp_unslash($_GET['limit'])) : BPSVB_Survey_Data_Model::DEFAULT_LIMIT;

            wp_send_json_success([
                'data' => $model->getAllData($limit),
                'columns' => $columnsModel->getAll(),
                'total' => $model->countAll(),
                'limit' => $limit,
            ]);
        }

        /**
         * Records the field-id -> label map so the list screen can build columns.
         *
         * @return void
         */
        public function bpsvb_add_update_columns()
        {
            $nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';

            // The editor's own nonce, not the one the public form carries.
            if (!wp_verify_nonce($nonce, 'bpsvb_columns')) {
                wp_send_json_error('validation failed');
            }

            // This writes the column map for an arbitrary form_id. Without a
            // capability check any logged-in user - a subscriber on a membership
            // site, say - could overwrite the map of any form on the site.
            if (!current_user_can(self::EDIT_CAP)) {
                wp_send_json_error('insufficient permissions');
            }

            $form_id = isset($_POST['form_id']) ? sanitize_text_field(wp_unslash($_POST['form_id'])) : '';

            if ('' === $form_id) {
                wp_send_json_error('form_id not found');
            }

            if (!self::canEditSurvey($form_id)) {
                wp_send_json_error('insufficient permissions');
            }

            $columns = isset($_POST['columns']) ? self::sanitize_submission(wp_unslash($_POST['columns'])) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_submission() cleans every value.

            $model = new BPSVB_Survey_Column_Model();

            $insert_id = $model->addColumns([
                'columns' => $columns,
                'form_id' => $form_id,
                'form_name' => isset($_POST['form_name']) ? sanitize_text_field(wp_unslash($_POST['form_name'])) : '',
            ]);

            wp_send_json_success($insert_id);
        }

        /**
         * Whether the current user may change a survey's column labels.
         *
         * edit_posts alone let a Contributor rewrite anyone's survey. Once the
         * post that owns a survey is known (see BPSVB_Schema_Index), only
         * someone who can edit that post may; before that, or when the post is
         * gone, edit_posts still decides.
         *
         * @param string $form_id
         * @return bool
         */
        public static function canEditSurvey($form_id)
        {
            if (!current_user_can(self::EDIT_CAP)) {
                return false;
            }

            global $wpdb;

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom table, prepared.
            $owner = (int) $wpdb->get_var($wpdb->prepare('SELECT post_id FROM %i WHERE form_id = %s LIMIT 1', $wpdb->prefix . 'svb_columns', $form_id));

            return !($owner && get_post($owner) && !current_user_can('edit_post', $owner));
        }

        /**
         * Throttles submissions per client address.
         *
         * This is the control that actually protects the public endpoint. Unlike
         * a nonce it does not live in the HTML, so page caching cannot stale it,
         * and it limits flooding rather than merely proving a page was rendered
         * recently.
         *
         * The window slides: a client that keeps hammering stays blocked until it
         * stops for the full window.
         *
         * @param bool $isFresh Whether the request carried a valid nonce.
         * @return bool True when the submission may proceed.
         */
        private static function withinRateLimit($isFresh = false)
        {
            /**
             * Submissions allowed per window, per address.
             *
             * Requests from a freshly rendered page get a higher allowance, since
             * they are the ones that could not have been replayed from a cache.
             * Return 0 to switch throttling off entirely.
             *
             * @param int  $max
             * @param bool $isFresh
             */
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the name announced in 1.3.0, kept (deprecated) so code written for it keeps working.
            $max = apply_filters_deprecated('svb_submission_rate_limit', [$isFresh ? 20 : 10, $isFresh], '1.4.1', 'bpsvb_submission_rate_limit');
            $max = (int) apply_filters('bpsvb_submission_rate_limit', $max, $isFresh);

            /**
             * Length of the throttling window in seconds.
             *
             * @param int $window
             */
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the name announced in 1.3.0, kept (deprecated) so code written for it keeps working.
            $window = apply_filters_deprecated('svb_submission_rate_window', [MINUTE_IN_SECONDS], '1.4.1', 'bpsvb_submission_rate_window');
            $window = (int) apply_filters('bpsvb_submission_rate_window', $window);

            if ($max <= 0 || $window <= 0) {
                return true;
            }

            $ip = self::clientIp();

            if ('' === $ip) {
                // No address to key on; throttling would be meaningless.
                return true;
            }

            $key = 'bpsvb_rl_' . md5($ip);
            $hits = (int) get_transient($key);

            if ($hits >= $max) {
                return false;
            }

            set_transient($key, $hits + 1, $window);

            return true;
        }

        /**
         * Resolves the client address.
         *
         * Forwarded headers are ignored on purpose - they are trivially spoofed,
         * which would let a single client sidestep the rate limit by varying one
         * header. Sites behind a reverse proxy can supply the real address via
         * the `bpsvb_client_ip` filter, where they know which header to trust.
         *
         * @return string Validated IP, or an empty string.
         */
        private static function clientIp()
        {
            $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';

            /**
             * Client address used for rate limiting.
             *
             * @param string $ip
             */
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the name announced in 1.3.0, kept (deprecated) so code written for it keeps working.
            $ip = apply_filters_deprecated('svb_client_ip', [$ip], '1.4.1', 'bpsvb_client_ip');
            $ip = (string) apply_filters('bpsvb_client_ip', $ip);

            return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '';
        }

        /**
         * Cleans a JSON payload of answers without flattening them.
         *
         * The payload used to be pushed through sanitize_text_field() as a single
         * blob, which collapses newlines and strips "<" - quietly mangling every
         * multi-line Paragraph answer - and then through stripslashes(), which
         * broke the JSON outright for any answer containing a quote. Decode once,
         * clean each value on its own terms, re-encode.
         *
         * @param string $raw Raw (unslashed) JSON string.
         * @return string JSON safe to store.
         */
        private static function sanitize_submission($raw)
        {
            if (!is_string($raw) || '' === $raw) {
                return '';
            }

            $decoded = json_decode($raw, true);

            if (JSON_ERROR_NONE !== json_last_error() || !is_array($decoded)) {
                // Not the shape we expect; keep it as one cleaned string rather
                // than dropping the submission on the floor.
                return sanitize_textarea_field($raw);
            }

            return (string) wp_json_encode(self::sanitize_value($decoded));
        }

        /**
         * Recursively sanitises one decoded answer.
         *
         * @param mixed $value Decoded value.
         * @return mixed Sanitised value of the same shape.
         */
        private static function sanitize_value($value)
        {
            if (is_array($value)) {
                $clean = [];

                foreach ($value as $key => $item) {
                    $clean[sanitize_text_field((string) $key)] = self::sanitize_value($item);
                }

                return $clean;
            }

            if (is_bool($value) || is_int($value) || is_float($value) || null === $value) {
                return $value;
            }

            // Preserves line breaks, unlike sanitize_text_field().
            return sanitize_textarea_field((string) $value);
        }
    }

    new BPSVB_Ajax();
}
