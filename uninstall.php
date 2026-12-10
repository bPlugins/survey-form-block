<?php
/**
 * Runs when Survey Form Block is deleted from the Plugins screen.
 *
 * Removes any chat notification credentials (webhook URLs, bot tokens), and the
 * data earlier versions' opt-in screen stored, in every case. Surveys, responses, the plugin's database tables and its settings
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

// Survey Form Block Pro, if it is installed in any folder, uses the same
// surveys, responses, tables and chat destinations: they stay while it is there.
if ( ! BPSVB_Uninstall::otherCopyInstalled( dirname( plugin_basename( __FILE__ ) ) ) ) {
	BPSVB_Uninstall::run();
}

// Left by the opt-in screen of earlier versions (Freemius Lite), whatever the
// setting above. fs_lite_accounts is shared by every bPlugins plugin that used
// it, so only this plugin's entries go.
delete_option( 'survey-form-block-redirect' );

$bpsvb_uninstall_accounts = get_option( 'fs_lite_accounts' );

if ( is_array( $bpsvb_uninstall_accounts ) ) {
	foreach ( $bpsvb_uninstall_accounts as $bpsvb_uninstall_type => $bpsvb_uninstall_entries ) {
		if ( is_array( $bpsvb_uninstall_entries ) ) {
			unset( $bpsvb_uninstall_entries['survey-form-block'] );
		}

		if ( empty( $bpsvb_uninstall_entries ) ) {
			unset( $bpsvb_uninstall_accounts[ $bpsvb_uninstall_type ] );
		} else {
			$bpsvb_uninstall_accounts[ $bpsvb_uninstall_type ] = $bpsvb_uninstall_entries;
		}
	}

	if ( empty( $bpsvb_uninstall_accounts ) ) {
		delete_option( 'fs_lite_accounts' );
	} else {
		update_option( 'fs_lite_accounts', $bpsvb_uninstall_accounts );
	}
}
