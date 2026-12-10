<?php
/**
 * Uninstall cleanup: what is removed when the plugin is deleted, following the
 * "Delete data on uninstall" setting. The WordPress.org plugin runs it from its
 * uninstall.php.
 */

if (!defined('ABSPATH')) {exit;}

if (!class_exists('BPSVB_Uninstall')) {
    class BPSVB_Uninstall
    {
        /**
         * The tables this plugin creates, without the site prefix.
         *
         * @var array
         */
        const TABLES = ['svb_data', 'svb_columns', 'svb_notify_log'];

        /**
         * Removes everything the plugin stored, if the site owner asked for it.
         *
         * Off unless explicitly switched on: responses are the site owner's
         * data, and removing a plugin should not quietly destroy them.
         *
         * @return bool Whether anything was deleted.
         */
        public static function run()
        {
            // Credentials are not the site owner's data in the way responses
            // are - they are keys to someone else's chat room, and leaving them
            // in the database of a site that no longer runs this plugin serves
            // nobody. They go whether or not data deletion was switched on.
            self::forgetCredentials();

            if (!self::shouldRun()) {
                return false;
            }

            self::deleteSurveys();
            self::dropTables();
            self::deleteOptions();

            return true;
        }

        /**
         * @return bool
         */
        private static function shouldRun()
        {
            if (!class_exists('BPSVB_Options')) {
                $options = BPSVB_PATH . 'includes/Options.php';

                if (!file_exists($options)) {
                    return false;
                }

                require_once $options;
            }

            return BPSVB_Options::shouldDeleteData();
        }

        /**
         * Every saved survey, with its revisions and meta.
         *
         * Every status explicitly, because 'any' quietly skips trash.
         *
         * @return void
         */
        private static function deleteSurveys()
        {
            $ids = get_posts([
                'post_type'      => BPSVB_CPT_SLUG,
                'posts_per_page' => -1,
                'fields'         => 'ids',
                'post_status'    => array_keys(get_post_stati()),
            ]);

            foreach ($ids as $id) {
                wp_delete_post($id, true); // Force delete (bypass trash).
            }
        }

        /**
         * @return void
         */
        private static function dropTables()
        {
            global $wpdb;

            foreach (self::TABLES as $table) {
                // Built from the site's own prefix, never from user input.
                $wpdb->query('DROP TABLE IF EXISTS `' . $wpdb->prefix . $table . '`'); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery

                // The per-table schema version goes with its table. Left behind,
                // it told a later reinstall the table was already current.
                delete_option($table . '_database_version');
            }
        }

        /**
         * Removes stored webhook URLs and bot tokens, and stops the retry
         * sweep. Always runs, even when responses are being kept.
         *
         * @return void
         */
        private static function forgetCredentials()
        {
            delete_option('bpsvb_notify_destinations');

            if (class_exists('BPSVB_Notify_Dispatch')) {
                BPSVB_Notify_Dispatch::unschedule();
            } else {
                // The retry sweep, under its name since 1.4.1 and before.
                wp_clear_scheduled_hook('bpsvb_notify_flush');
                wp_clear_scheduled_hook('svb_notify_flush');
            }
        }

        /**
         * @return void
         */
        private static function deleteOptions()
        {
            delete_option(BPSVB_Options::KEY);
            delete_option('bpsvb_db_version'); // Schema version, so a reinstall rebuilds.
            delete_option('svb_data_generation'); // The responses cache counter.

            // This hour's email and chat counts, under their names since 1.4.1 and before.
            foreach (['bpsvb_notify_hour', 'bpsvb_notify_chat_hour', 'svb_notify_hour', 'svb_notify_chat_hour'] as $transient) {
                delete_transient($transient);
            }

            delete_metadata('user', 0, 'bpsvb_demo_notice_dismissed', '', true);
            delete_metadata('user', 0, 'bpsvb_review_ask_dismissed', '', true);
        }
    }
}
