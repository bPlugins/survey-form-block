<?php
/**
 * Thin dbDelta wrapper used by the table definitions.
 */

if (!defined('ABSPATH')) {exit;}

if(!class_exists('BPSVB_Table')) {
    class BPSVB_Table
    {
        /**
         * Creates or upgrades a table, remembering the schema version it applied.
         *
         * dbDelta is idempotent: it adds missing columns and indexes and leaves
         * existing data alone, so bumping $version is a safe migration.
         *
         * @param string $name    Table name without the site prefix.
         * @param string $columns Column and key definitions.
         * @param mixed  $version Schema version; a change triggers the upgrade.
         * @param array  $opts    Reserved: 'table_options' appended to the DDL.
         * @return void
         */
        public function create($name, $columns, $version = 1, $opts = [])
        {
            global $wpdb;

            $full_table_name = $wpdb->prefix . $name;
            $current_version = self::version($name);

            // Loose compare: the stored option is a string, the declared version
            // may be an int or a float.
            //
            // The recorded version alone is not proof the table is there: a
            // database restored without it, or a version option that outlived
            // its table, would otherwise skip creation for good. So the table
            // has to exist as well before anything is skipped.
            if ($version == $current_version && self::exists($full_table_name)) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- mixed types by design.
                return;
            }

            $opts = wp_parse_args($opts, ['table_options' => '']);

            $table_options = trim($wpdb->get_charset_collate() . ' ' . $opts['table_options']);

            require_once ABSPATH . 'wp-admin/includes/upgrade.php';

            // dbDelta parses the DDL itself and cannot take a prepared statement;
            // every interpolated part is plugin-controlled, not user input.
            dbDelta("CREATE TABLE $full_table_name (
$columns
) $table_options;");

            // Only remember the version once the table is really there, so a
            // failed CREATE is retried on the next admin page load instead of
            // being recorded as done.
            if (self::exists($full_table_name)) {
                update_option(self::versionKey($name), $version, false);
            }
        }

        /**
         * Whether a table exists in the site's database.
         *
         * @param string $full_table_name Table name including the site prefix.
         * @return bool
         */
        public static function exists($full_table_name)
        {
            global $wpdb;

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- schema check, nothing to cache.
            return $full_table_name === $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($full_table_name)));
        }

        /**
         * Drops the table and forgets its schema version.
         *
         * @param string $name Table name without the site prefix.
         * @return void
         */
        public function drop($name)
        {
            global $wpdb;

            // %s quotes the value as a string literal, which made this a syntax
            // error and silently left the table behind. Identifiers need %i.
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL -- custom table, prepared below.
            $wpdb->query($wpdb->prepare("DROP TABLE IF EXISTS %i", $wpdb->prefix . $name));

            delete_option(self::versionKey($name));
            delete_option("{$name}_database_version");
        }

        /**
         * The option that records a table's schema version.
         *
         * Before 1.4.2 it was "<table>_database_version" without the plugin's
         * prefix; that one is still read when the new one is missing, and
         * removed with it.
         *
         * @param string $name Table name without the site prefix.
         * @return string
         */
        public static function versionKey($name)
        {
            return "bpsvb_{$name}_db_version";
        }

        /**
         * A table's recorded schema version, from the new option or the old one.
         *
         * @param string $name Table name without the site prefix.
         * @return mixed
         */
        public static function version($name)
        {
            $version = get_option(self::versionKey($name), null);

            return null === $version ? get_option("{$name}_database_version", 0) : $version;
        }
    }
}
