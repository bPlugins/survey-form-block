<?php
/**
 * Stored notification destinations (includes/NotifyDestinations.php).
 *
 * Three things matter here: a credential never travels back to the browser, a
 * saved secret survives an edit that does not resend it, and dropping to the
 * free plan stops extra destinations sending without throwing their settings
 * away.
 */

require_once dirname(__DIR__, 2) . '/includes/NotifyDestinations.php';

$reset = function () {
    // Clear only this feature's option; other test files seed values into the
    // same in-memory store and should not be disturbed.
    unset($GLOBALS['svb_options'][BPSVB_Notify_Destinations::KEY]);
};

$slackUrl = 'https://hooks.slack.com/services/T04ABC/B01DEF/9sdfYt7sdfG2';
$otherUrl = 'https://hooks.slack.com/services/T04ABC/B01DEF/zzzzzzzzzzzz';

/* ---------- saving ---------- */

$reset();
$saved = BPSVB_Notify_Destinations::save([
    'channel' => 'slack',
    'label' => 'Team leads',
    'mode' => 'each',
    'config' => ['url' => $slackUrl],
]);

svb_assert_same('a valid destination saves', is_array($saved), true);
svb_assert_same('it gets an id', 0 === strpos($saved['id'], 'dst_'), true);
svb_assert_same('the credential is stored', $saved['config']['url'], $slackUrl);
svb_assert_same('answers are excluded unless asked for', $saved['include_answers'], false);
svb_assert_same('it is now listed', count(BPSVB_Notify_Destinations::all()), 1);

$reset();
$bad = BPSVB_Notify_Destinations::save(['channel' => 'slack', 'config' => ['url' => 'https://evil.test/x']]);
svb_assert_same('a destination pointing somewhere else is refused',
    $bad instanceof WP_Error ? $bad->get_error_code() : 'saved', 'svb_url_host');
svb_assert_same('nothing is stored when validation fails', count(BPSVB_Notify_Destinations::all()), 0);

$reset();
$bad = BPSVB_Notify_Destinations::save(['channel' => 'carrier-pigeon', 'config' => []]);
svb_assert_same('an unknown service is refused',
    $bad instanceof WP_Error ? $bad->get_error_code() : 'saved', 'svb_dest_channel');

$reset();
$bad = BPSVB_Notify_Destinations::save(['channel' => 'slack', 'mode' => 'hourly', 'config' => ['url' => $slackUrl]]);
svb_assert_same('an unknown mode is refused',
    $bad instanceof WP_Error ? $bad->get_error_code() : 'saved', 'svb_dest_mode');

$reset();
$unnamed = BPSVB_Notify_Destinations::save(['channel' => 'slack', 'config' => ['url' => $slackUrl]]);
svb_assert_same('an unnamed destination falls back to the service name', $unnamed['label'], 'Slack');

/* ---------- editing without resending the secret ---------- */

$reset();
$first = BPSVB_Notify_Destinations::save(['channel' => 'slack', 'label' => 'A', 'config' => ['url' => $slackUrl]]);
$edited = BPSVB_Notify_Destinations::save([
    'id' => $first['id'],
    'channel' => 'slack',
    'label' => 'Renamed',
    'mode' => 'off',
    'config' => ['url' => ''],
]);

svb_assert_same('an edit keeps the same id', $edited['id'], $first['id']);
svb_assert_same('a blank secret leaves the stored one intact', $edited['config']['url'], $slackUrl);
svb_assert_same('other fields do change', $edited['label'], 'Renamed');
svb_assert_same('editing does not add a second row', count(BPSVB_Notify_Destinations::all()), 1);

$replaced = BPSVB_Notify_Destinations::save([
    'id' => $first['id'],
    'channel' => 'slack',
    'config' => ['url' => $otherUrl],
]);
svb_assert_same('sending a new secret does replace it', $replaced['config']['url'], $otherUrl);

$missing = BPSVB_Notify_Destinations::save(['id' => 'dst_nope', 'channel' => 'slack', 'config' => ['url' => $slackUrl]]);
svb_assert_same('editing something that is gone is refused',
    $missing instanceof WP_Error ? $missing->get_error_code() : 'saved', 'svb_dest_missing');

/* ---------- nothing secret reaches the browser ---------- */

$reset();
BPSVB_Notify_Destinations::save(['channel' => 'slack', 'label' => 'A', 'config' => ['url' => $slackUrl]]);
BPSVB_Notify_Destinations::save([
    'channel' => 'telegram',
    'label' => 'Phone',
    'config' => ['token' => '123456789:AAFakeTokenForTestsOnly_0123', 'chat_id' => '-100987'],
]);

$view = BPSVB_Notify_Destinations::forAdmin();
$json = wp_json_encode($view);

svb_assert_same('both destinations are described', count($view), 2);
svb_assert_same('the slack secret is absent from the admin view',
    false !== strpos($json, '9sdfYt7sdfG2'), false);
svb_assert_same('the telegram bot token is absent from the admin view',
    false !== strpos($json, 'AAFakeTokenForTestsOnly_0123'), false);
svb_assert_same('no config key leaks at all',
    false !== strpos($json, '"config"'), false);
svb_assert_same('the slack host is still recognisable',
    false !== strpos($view[0]['target'], 'hooks.slack.com'), true);
svb_assert_same('the telegram chat is still recognisable',
    false !== strpos($view[1]['target'], '-100987'), true);

/* ---------- there is no cap: every destination switched on sends ---------- */

svb_assert_same('no limit method is left to cap destinations', method_exists('BPSVB_Notify_Destinations', 'limit'), false);
svb_assert_same('both destinations are active', count(BPSVB_Notify_Destinations::active()), 2);
svb_assert_same('both are stored', count(BPSVB_Notify_Destinations::all()), 2);

$view = BPSVB_Notify_Destinations::forAdmin();
svb_assert_same('the admin view marks the first active', $view[0]['active'], true);
svb_assert_same('the admin view marks the second active too', $view[1]['active'], true);

/* only a destination switched off stops sending */
$reset();
$off = BPSVB_Notify_Destinations::save(['channel' => 'slack', 'mode' => 'off', 'config' => ['url' => $slackUrl]]);
$on = BPSVB_Notify_Destinations::save(['channel' => 'slack', 'mode' => 'each', 'config' => ['url' => $otherUrl]]);
$active = BPSVB_Notify_Destinations::active();
svb_assert_same('a switched-off destination does not send', count($active), 1);
svb_assert_same('the one that sends is the one switched on', $active[0]['id'], $on['id']);
svb_assert_same('the admin view marks the switched-off one inactive', BPSVB_Notify_Destinations::forAdmin()[0]['active'], false);

/* ---------- per-survey routing ---------- */

$routed = ['surveys' => ['svb-form-a'], 'channel' => 'slack'];
svb_assert_same('a destination limited to one survey skips the others',
    BPSVB_Notify_Destinations::covers($routed, 'svb-form-b'), false);
svb_assert_same('and covers the survey it was limited to',
    BPSVB_Notify_Destinations::covers($routed, 'svb-form-a'), true);
svb_assert_same('an empty survey list always covers everything',
    BPSVB_Notify_Destinations::covers(['surveys' => []], 'svb-form-b'), true);

/* ---------- removal ---------- */

$reset();
$one = BPSVB_Notify_Destinations::save(['channel' => 'slack', 'config' => ['url' => $slackUrl]]);
svb_assert_same('a destination can be removed', BPSVB_Notify_Destinations::remove($one['id']), true);
svb_assert_same('removing it leaves nothing behind', count(BPSVB_Notify_Destinations::all()), 0);
svb_assert_same('removing something absent reports nothing happened',
    BPSVB_Notify_Destinations::remove('dst_nope'), false);

/* ---------- corrupt storage does not take the screen down ---------- */

$GLOBALS['svb_options'][BPSVB_Notify_Destinations::KEY] = 'not an array';
svb_assert_same('a corrupt option reads as empty', BPSVB_Notify_Destinations::all(), []);

$GLOBALS['svb_options'][BPSVB_Notify_Destinations::KEY] = [
    ['id' => 'dst_x', 'channel' => 'teams', 'label' => 'Gone', 'mode' => 'each', 'config' => [], 'created' => 1],
];
svb_assert_same('a destination for an unregistered service is ignored',
    BPSVB_Notify_Destinations::all(), []);

$reset();

/* ---------- routing by RSVP answer ---------- */

require_once dirname(__DIR__, 2) . '/includes/Rsvp.php';

$reset();
$routed = BPSVB_Notify_Destinations::save([
    'channel' => 'slack',
    'config' => ['url' => $slackUrl],
    'rsvpStatuses' => ['going', 'waitlist', 'nonsense', 'going'],
]);

svb_assert_same('routing: unknown answers are dropped and duplicates collapsed', $routed['rsvp_statuses'], ['going', 'waitlist']);

// Every save before this feature existed sent no narrowing at all. Treating
// "absent" as "clear" would have silently widened a destination each time it
// was edited - which is how the survey narrowing beside it had been behaving.
$again = BPSVB_Notify_Destinations::save(['id' => $routed['id'], 'channel' => 'slack', 'config' => ['url' => $slackUrl]]);
svb_assert_same('routing: a save that does not mention it leaves the narrowing alone', $again['rsvp_statuses'], ['going', 'waitlist']);

$cleared = BPSVB_Notify_Destinations::save(['id' => $routed['id'], 'channel' => 'slack', 'config' => ['url' => $slackUrl], 'rsvpStatuses' => []]);
svb_assert_same('routing: an empty list sent on purpose does clear it', $cleared['rsvp_statuses'], []);

$all = BPSVB_Notify_Destinations::save([
    'id' => $routed['id'],
    'channel' => 'slack',
    'config' => ['url' => $slackUrl],
    'rsvpStatuses' => ['going', 'not_going', 'maybe', 'waitlist'],
]);
svb_assert_same('routing: every answer ticked is stored as no narrowing at all', $all['rsvp_statuses'], []);

svb_assert_same('routing: the admin screen is told about it, without credentials', BPSVB_Notify_Destinations::forAdmin()[0]['rsvpStatuses'], []);
svb_assert_same('routing: and the credential still never leaves the server', isset(BPSVB_Notify_Destinations::forAdmin()[0]['config']), false);

$reset();
