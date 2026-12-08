<?php
/**
 * Runs when Survey Form Block is deleted from the Plugins screen.
 *
 * Removes any chat notification credentials (webhook URLs, bot tokens) in
 * every case. Surveys, responses, the plugin's database tables and its settings
 * are removed only if "Delete data on uninstall" was switched on under
 * Survey Forms -> Demo & Help -> Settings; otherwise they are kept.
 *
 * @package Survey_Form_Block
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// The main plugin file is not loaded during uninstall.
if ( ! defined( 'BPSVB_PATH' ) ) {
	define( 'BPSVB_PATH', plugin_dir_path( __FILE__ ) );
}

if ( ! defined( 'BPSVB_CPT_SLUG' ) ) {
	define( 'BPSVB_CPT_SLUG', 'survey-form-block' );
}

require_once BPSVB_PATH . 'includes/Uninstall.php';

BPSVB_Uninstall::run();
