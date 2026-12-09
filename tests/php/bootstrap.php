<?php
/**
 * Minimal harness for the plugin's pure PHP helpers.
 *
 * No WordPress, no database: just enough stubs for the classes under test to
 * load, and a tiny assertion helper. Run with `php tests/php/run.php`.
 */

define('ABSPATH', __DIR__ . '/');

$GLOBALS['svb_test_failures'] = 0;
$GLOBALS['svb_test_count'] = 0;
$GLOBALS['svb_test_hooks'] = [];

function add_action($hook, $callback, $priority = 10, $args = 1) { $GLOBALS['svb_test_hooks'][$hook][] = $callback; }
function add_filter($hook, $callback, $priority = 10, $args = 1) { $GLOBALS['svb_test_hooks'][$hook][] = $callback; }
function __($text, $domain = 'default') { return $text; }
function esc_html__($text, $domain = 'default') { return $text; }
function wp_json_encode($data) { return json_encode($data); }
function wp_strip_all_tags($text) { return trim(strip_tags($text)); }
function sanitize_title($title) { return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(strip_tags($title))), '-'); }
function sanitize_text_field($text) { return trim(strip_tags((string) $text)); }
function sanitize_key($key) { return preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $key)); }
function sanitize_email($email) { return filter_var(trim((string) $email), FILTER_SANITIZE_EMAIL); }
function is_email($email) { return (bool) filter_var($email, FILTER_VALIDATE_EMAIL); }
function esc_html($text) { return htmlspecialchars((string) $text, ENT_QUOTES); }
function esc_url($url) { return filter_var((string) $url, FILTER_SANITIZE_URL); }
function _n($single, $plural, $number, $domain = 'default') { return 1 === (int) $number ? $single : $plural; }
/**
 * Really runs registered filters.
 *
 * It used to hand the value straight back, which quietly made every filtered
 * branch in the plugin untestable - including the premium gates, which are
 * filterable precisely so they can be exercised without a licence.
 */
function apply_filters($hook, $value)
{
    $extra = array_slice(func_get_args(), 2);

    foreach (isset($GLOBALS['svb_test_hooks'][$hook]) ? $GLOBALS['svb_test_hooks'][$hook] : [] as $callback) {
        $value = call_user_func_array($callback, array_merge([$value], $extra));
    }

    return $value;
}

/** Runs a deprecated filter like WordPress does: callbacks see the arguments unpacked. */
function apply_filters_deprecated($hook, $args, $version, $replacement = '', $message = '')
{
    return apply_filters($hook, ...array_values((array) $args));
}

if (!function_exists('do_action')) {
    function do_action($hook)
    {
        $args = array_slice(func_get_args(), 1);

        foreach (isset($GLOBALS['svb_test_hooks'][$hook]) ? $GLOBALS['svb_test_hooks'][$hook] : [] as $callback) {
            call_user_func_array($callback, $args);
        }
    }
}

/** Runs a deprecated action like WordPress does. */
function do_action_deprecated($hook, $args, $version, $replacement = '', $message = '')
{
    do_action($hook, ...array_values((array) $args));
}

/**
 * Drops every filter on one hook, so one test cannot leak into the next.
 *
 * @param string $hook
 * @return void
 */
function svb_test_drop_filters($hook) { unset($GLOBALS['svb_test_hooks'][$hook]); }

/**
 * Stand-in for includes/Pro.php, which needs WordPress loaded.
 *
 * The free code only asks whether Survey Form Block Pro is active, to hide
 * upgrade links. A test can switch the answer.
 */
if (!class_exists('BPSVB_Pro')) {
    class BPSVB_Pro
    {
        /** @var bool */
        public static $premium = false;

        public static function active() { return (bool) self::$premium; }

    }
}

/*
 * In-memory options, so storage-backed helpers can be exercised without a
 * database. Shares $GLOBALS['svb_options'] with the individual test files that
 * seed values into it, so there is one store rather than two competing ones.
 */
$GLOBALS['svb_options'] = [];
function get_option($name, $default = false) { return array_key_exists($name, $GLOBALS['svb_options']) ? $GLOBALS['svb_options'][$name] : $default; }
function update_option($name, $value, $autoload = null) { $GLOBALS['svb_options'][$name] = $value; return true; }
function delete_option($name) { unset($GLOBALS['svb_options'][$name]); return true; }
function wp_parse_url($url, $component = -1) { return parse_url($url, $component); }
function is_wp_error($thing) { return $thing instanceof WP_Error; }

/** Stand-in for WP_Error, with just the surface the notification code uses. */
class WP_Error
{
    private $code;
    private $message;
    private $data;

    public function __construct($code = '', $message = '', $data = null)
    {
        $this->code = $code;
        $this->message = $message;
        $this->data = $data;
    }

    public function get_error_code() { return $this->code; }
    public function get_error_message() { return $this->message; }
    public function get_error_data() { return $this->data; }
}

/**
 * @param string $name
 * @param mixed  $actual
 * @param mixed  $expected
 */
function svb_assert_same($name, $actual, $expected)
{
    $GLOBALS['svb_test_count']++;

    if ($actual === $expected) {
        echo "PASS  {$name}\n";
        return;
    }

    $GLOBALS['svb_test_failures']++;
    echo "FAIL  {$name}\n      expected: " . var_export($expected, true) . "\n      actual:   " . var_export($actual, true) . "\n";
}
