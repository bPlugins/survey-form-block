<?php
/**
 * Delivery log table definition.
 *
 * One row per attempt to notify one destination about one response. This is
 * what lets the admin screen say "the last message to #leads failed at 14:02,
 * Unknown Webhook" instead of promising delivery and going quiet - which is
 * exactly how the response-email feature managed to look broken when the real
 * problem was a host that could not send mail at all.
 *
 * Deliberately small: a status, an HTTP code, a short reason, and a masked
 * target. No answer content, so enabling notifications does not copy personal
 * data into a second table.
 */

if (!defined('ABSPATH')) {exit;}

if (!class_exists('BPSVB_Notify_Log_Table')) {
    class BPSVB_Notify_Log_Table
    {
        /** @var BPSVB_Table */
        protected $table;

        protected $version = 1.0;

        protected $name = 'svb_notify_log';

        public function __construct(BPSVB_Table $table)
        {
            $this->table = $table;
        }

        public function getName()
        {
            return $this->name;
        }

        /**
         * Creates or upgrades the delivery log.
         *
         * @return void
         */
        public function install()
        {
            return $this->table->create($this->name, "
                id bigint(20) unsigned NOT NULL auto_increment,
                destination_id VARCHAR(32) NOT NULL,
                channel VARCHAR(32) NOT NULL,
                response_id bigint(20) unsigned NULL,
                form_id VARCHAR(50) NOT NULL DEFAULT '',
                status VARCHAR(16) NOT NULL DEFAULT 'queued',
                http_code SMALLINT(5) unsigned NOT NULL DEFAULT 0,
                attempts TINYINT(3) unsigned NOT NULL DEFAULT 0,
                error VARCHAR(255) NOT NULL DEFAULT '',
                target VARCHAR(190) NOT NULL DEFAULT '',
                next_try INT(11) unsigned NOT NULL DEFAULT 0,
                payload MEDIUMTEXT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),
                PRIMARY KEY  (id),
                KEY destination_id (destination_id),
                KEY status_next (status, next_try)
                ", $this->version);
        }

        /**
         * @return void
         */
        public function uninstall()
        {
            $this->table->drop($this->getName());
        }
    }
}
