<?php
/**
 * Plugin Name: Survey Form Block
 * Description: Create custom survey forms easily with the Survey Form Block plugin.
 * Version: 1.4.1
 * Author: bPlugins
 * Author URI: http://bplugins.com
 * Plugin URI: https://wordpress.org/plugins/survey-form-block/
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * License: GPLv3 or later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: survey-form-block
 * Domain Path: /languages
 */

// ABS PATH
if (!defined('ABSPATH')) {exit;}

// Survey Form Block Pro includes everything this plugin does. When both are
// active, whichever one WordPress loads second leaves the work to the first.
if ( ! defined( 'BPSVB_PLUGIN_VERSION' ) ) {
    // Constant
    define( 'BPSVB_PLUGIN_VERSION', isset( $_SERVER['HTTP_HOST'] ) && 'localhost' === $_SERVER['HTTP_HOST'] ? time() : '1.4.1' );
    define( 'BPSVB_PLUGIN_FILE', __FILE__ );
    define( 'BPSVB_DIR', plugin_dir_url( __FILE__ ) );
    define( 'BPSVB_PATH', plugin_dir_path( __FILE__ ) );
    /**
     * assets/ holds the wordpress.org listing images (icon, banner,
     * screenshots). Those are committed to the .org SVN assets directory and
     * served from ps.w.org - they are NOT part of the distributed plugin, as
     * `wp-scripts plugin-zip` only globs admin/, build/, includes/, languages/
     * and public/. Nothing at runtime may load a file from here, or it will
     * 404 on every real install. Kept defined because it predates that rule
     * and may be referenced by site-level code.
     */
    define( 'BPSVB_ASSETS_DIR', plugin_dir_url( __FILE__ ) . 'assets/' );
    // Admin menu slugs. The Surveys post type is the plugin's top-level menu,
    // and everything else hangs off it.
    define( 'BPSVB_CPT_SLUG', 'survey-form-block' );
    define( 'BPSVB_MENU_SLUG', 'survey-form-block' );
    define( 'BPSVB_DASHBOARD_SLUG', 'survey-form-block-dashboard' );
    define( 'BPSVB_MENU_PARENT', 'edit.php?post_type=' . BPSVB_CPT_SLUG );


    require_once BPSVB_PATH . 'includes/PostType.php';
    require_once BPSVB_PATH . 'includes/Pro.php';


    // Survey Block
    class BPSVB_Survey_Form_Block
    {
        public function __construct()
        {
            add_action( 'enqueue_block_assets', [$this, 'enqueueBlockAssets'] );
            add_action( 'init', [$this, 'onInit'] );
            add_action( 'admin_notices', [$this, 'missingBuildNotice'] );
            add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), [$this, 'pluginActionLinks'] );
        }

        public function enqueueBlockAssets()
        {

            wp_localize_script('svb-survey-block-view-script', 'bpsvbData', [
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('bpsvb_ajax'),
            ]);

            wp_localize_script('svb-survey-block-editor-script', 'bpsvbData', [
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('bpsvb_ajax'),
            ]);
        }

        public function onInit() {
            // Without build/ - a copy of the source that was never built, such
            // as GitHub's "Source code" download - there is no block to
            // register: WordPress would take the missing folder's path for a
            // block name and log a notice on every request.
            // missingBuildNotice() says what to do instead.
            if ( ! file_exists( BPSVB_PATH . 'build/block.json' ) ) {
                return;
            }

            register_block_type( __DIR__ . '/build' );

            // Core registers the block.json scripts' translations without a
            // path, which only resolves against WP_LANG_DIR; point them at the
            // JSON files the plugin ships.
            wp_set_script_translations( 'svb-survey-block-editor-script', 'survey-form-block', BPSVB_PATH . 'languages' );
            wp_set_script_translations( 'svb-survey-block-view-script', 'survey-form-block', BPSVB_PATH . 'languages' );

            // A font chosen in a survey's Typography settings loads from Google
            // Fonts only once an administrator has turned that on (Demo & Help
            // > Settings). Until then the scripts never add the Google Fonts
            // link and nothing is requested from Google.
            if ( BPSVB_Options::googleFonts() ) {
                wp_add_inline_script( 'svb-survey-block-editor-script', 'window.bpsvbGoogleFonts = true;', 'before' );
                wp_add_inline_script( 'svb-survey-block-view-script', 'window.bpsvbGoogleFonts = true;', 'before' );
            } elseif ( current_user_can( 'manage_options' ) ) {
                // The editor's "Google Fonts are off" note links to the setting,
                // for the people who can change it.
                wp_add_inline_script(
                    'svb-survey-block-editor-script',
                    sprintf( 'window.bpsvbGoogleFontsUrl = %s;', wp_json_encode( admin_url( 'admin.php?page=' . BPSVB_DASHBOARD_SLUG . '#/settings' ) ) ),
                    'before'
                );
            }
        }

        /**
         * Says so when the compiled files are missing, on the Plugins screen
         * and the plugin's own screens, to people who can install plugins.
         *
         * @return void
         */
        public function missingBuildNotice() {
            if ( file_exists( BPSVB_PATH . 'build/block.json' ) || ! current_user_can( 'install_plugins' ) ) {
                return;
            }

            $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

            if ( ! $screen || ( 'plugins' !== $screen->base && BPSVB_CPT_SLUG !== $screen->post_type && false === strpos( (string) $screen->id, BPSVB_DASHBOARD_SLUG ) ) ) {
                return;
            }

            printf(
                '<div class="notice notice-error"><p>%s</p></div>',
                esc_html__( 'Survey Form Block is missing its compiled files (the build folder), so the survey block and its screens cannot load. Install the plugin from its release zip, or run npm install and npm run build in its folder.', 'survey-form-block' )
            );
        }

        /**
         * Adds Help & Demos / Go Pro links to the plugins list row.
         *
         * @param array $links Existing action links.
         * @return array
         */
        public function pluginActionLinks( $links ) {
            $links['svb-help-and-demos'] = sprintf(
                '<a href="%s">%s</a>',
                esc_url( admin_url( 'admin.php?page=' . BPSVB_DASHBOARD_SLUG . '#/welcome' ) ),
                esc_html__( 'Help & Demos', 'survey-form-block' )
            );

            if ( ! BPSVB_Pro::active() ) {
                $links['svb-go-pro'] = sprintf(
                    '<a href="%s" target="_blank" rel="noopener noreferrer" style="color:#FF7A00;font-weight:bold">%s</a>',
                    esc_url( BPSVB_Pro::pricingUrl() ),
                    esc_html__( 'Go Pro', 'survey-form-block' )
                );
            }

            return $links;
        }
    }
    new BPSVB_Survey_Form_Block();

    // Schema hooks only; the table classes load when there is work to do.
    require_once BPSVB_PATH . 'includes/Init.php';
    BPSVB_Init::boot( __FILE__ );

    // Front end too: the Surveys post type has to exist on every request for
    // [survey-form-block id="..."] to resolve, and the shortcode itself runs
    // wherever it is used.
    require_once BPSVB_PATH . 'includes/Shortcode.php';
    require_once BPSVB_PATH . 'includes/Patterns.php';

    // Every request: the block editor saves through the REST API, which is
    // neither an admin nor an AJAX request.
    require_once BPSVB_PATH . 'includes/SchemaIndex.php';

    // Pure rules, no hooks: shared by the results summary, the CSV and the
    // premium capacity check, so they cannot drift apart.
    require_once BPSVB_PATH . 'includes/Rsvp.php';

    // Every request: the "Load Google Fonts" setting decides, on the front end
    // too, whether a survey's chosen font may load from Google.
    require_once BPSVB_PATH . 'includes/Options.php';


    // Everything below is admin- or AJAX-only. admin-ajax.php sets WP_ADMIN, so
    // is_admin() covers the public form endpoint too.
    if ( is_admin() || wp_doing_ajax() ) {
        require_once BPSVB_PATH . 'includes/AdminMenu.php';
        require_once BPSVB_PATH . 'includes/SVBAjax.php';
        require_once BPSVB_PATH . 'includes/Export.php';
        require_once BPSVB_PATH . 'includes/Notifications.php';
        require_once BPSVB_PATH . 'includes/NotifyDispatch.php';
        require_once BPSVB_PATH . 'includes/NotifyAjax.php';
        require_once BPSVB_PATH . 'includes/Reports.php';
        require_once BPSVB_PATH . 'includes/ReviewAsk.php';
    }


}
