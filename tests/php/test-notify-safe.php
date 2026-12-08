<?php
/**
 * Outbound-notification safety helpers (includes/NotifySafe.php).
 *
 * These guard two things that a public survey form makes reachable by anyone:
 * where the site is willing to send a request, and what a visitor's answer is
 * allowed to do once it arrives in a chat room.
 */

require_once dirname(__DIR__, 2) . '/includes/NotifySafe.php';

$ok = function ($url, $channel) {
    return true === BPSVB_Notify_Safe::checkUrl($url, $channel);
};
$code = function ($url, $channel) {
    $result = BPSVB_Notify_Safe::checkUrl($url, $channel);
    return $result instanceof WP_Error ? $result->get_error_code() : 'allowed';
};

/* ---------- the host allowlist ---------- */

svb_assert_same('slack: the real webhook host is allowed',
    $ok('https://hooks.slack.com/services/T0/B0/abcdef', 'slack'), true);
svb_assert_same('discord: the real webhook host is allowed',
    $ok('https://discord.com/api/webhooks/123/abcdef', 'discord'), true);
svb_assert_same('telegram: the real api host is allowed',
    $ok('https://api.telegram.org/bot123:ABC/sendMessage', 'telegram'), true);

svb_assert_same('a lookalike suffix is refused',
    $code('https://discord.com.evil.test/api/webhooks/1/x', 'discord'), 'svb_url_host');
svb_assert_same('a raw IP address is refused',
    $code('https://169.254.169.254/latest/meta-data/', 'discord'), 'svb_url_host');
svb_assert_same('localhost is refused',
    $code('https://127.0.0.1/hook', 'slack'), 'svb_url_host');
svb_assert_same('the right host on the wrong channel is refused',
    $code('https://hooks.slack.com/services/T0/B0/x', 'discord'), 'svb_url_host');
svb_assert_same('plain http is refused',
    $code('http://hooks.slack.com/services/T0/B0/x', 'slack'), 'svb_url_insecure');
svb_assert_same('embedded credentials are refused',
    $code('https://user:pw@hooks.slack.com/services/T0/B0/x', 'slack'), 'svb_url_unexpected');
svb_assert_same('an explicit port is refused',
    $code('https://hooks.slack.com:8080/services/T0/B0/x', 'slack'), 'svb_url_unexpected');
svb_assert_same('an empty url is refused',
    $code('   ', 'slack'), 'svb_url_empty');
svb_assert_same('nonsense is refused',
    $code('not a url', 'slack'), 'svb_url_malformed');
svb_assert_same('an unknown channel allows nothing',
    $code('https://hooks.slack.com/services/T0/B0/x', 'teams'), 'svb_url_host');

/* ---------- mention injection through a public form ---------- */

$everyone = BPSVB_Notify_Safe::defuse('@everyone please look', 'discord');
svb_assert_same('discord: @everyone no longer reads as a broadcast',
    false !== strpos($everyone, "@\xE2\x80\x8Beveryone"), true);
svb_assert_same('discord: the literal @everyone is gone',
    false !== strpos($everyone, '@everyone'), false);
svb_assert_same('discord: @here is defused',
    false !== strpos(BPSVB_Notify_Safe::defuse('hi @here', 'discord'), '@here'), false);
svb_assert_same('discord: a role mention no longer resolves',
    false !== strpos(BPSVB_Notify_Safe::defuse('<@&12345>', 'discord'), '<@&12345>'), false);
svb_assert_same('discord: an ordinary email address is left alone',
    BPSVB_Notify_Safe::defuse('me@example.com', 'discord'), 'me@example.com');

svb_assert_same('slack: <!channel> is escaped into plain text',
    BPSVB_Notify_Safe::defuse('<!channel> hi', 'slack'), '&lt;!channel&gt; hi');
svb_assert_same('slack: a user mention is escaped',
    BPSVB_Notify_Safe::defuse('<@U024BE7LH>', 'slack'), '&lt;@U024BE7LH&gt;');
svb_assert_same('slack: ampersands are escaped first, not twice',
    BPSVB_Notify_Safe::defuse('Tom & Jerry <b>', 'slack'), 'Tom &amp; Jerry &lt;b&gt;');

svb_assert_same('telegram: markup is escaped for HTML parse mode',
    BPSVB_Notify_Safe::defuse('<b>bold</b> & more', 'telegram'), '&lt;b&gt;bold&lt;/b&gt; &amp; more');
svb_assert_same('telegram: quotes are left alone, since it cannot decode them',
    BPSVB_Notify_Safe::defuse('say "hi"', 'telegram'), 'say "hi"');

svb_assert_same('control characters are stripped',
    BPSVB_Notify_Safe::defuse("a\x00b\x07c", 'telegram'), 'abc');

/* ---------- clipping ---------- */

svb_assert_same('short text is untouched',
    BPSVB_Notify_Safe::clip('hello', 50), 'hello');
svb_assert_same('long text is cut to the limit',
    mb_strlen(BPSVB_Notify_Safe::clip(str_repeat('a', 200), 20)), 20);
svb_assert_same('a clipped string ends with an ellipsis',
    mb_substr(BPSVB_Notify_Safe::clip(str_repeat('a', 200), 20), -1), "\xE2\x80\xA6");
svb_assert_same('multi-byte characters are not split',
    BPSVB_Notify_Safe::clip('héllo wörld', 6), "héllo\xE2\x80\xA6");

/* ---------- answers to readable text ---------- */

svb_assert_same('an array answer becomes a list',
    BPSVB_Notify_Safe::readable(['a', 'b']), 'a, b');
svb_assert_same('a boolean answer becomes a word',
    BPSVB_Notify_Safe::readable(true), 'Yes');
svb_assert_same('an empty answer becomes an empty string',
    BPSVB_Notify_Safe::readable(''), '');
svb_assert_same('line breaks are collapsed',
    BPSVB_Notify_Safe::readable("one\n\ntwo"), 'one two');

/* ---------- masking the credential ---------- */

$masked = BPSVB_Notify_Safe::mask('https://hooks.slack.com/services/T04ABC/B01DEF/9sdfYt7sdfG2');
svb_assert_same('the host survives masking',
    false !== strpos($masked, 'hooks.slack.com'), true);
svb_assert_same('the secret segment does not survive masking',
    false !== strpos($masked, '9sdfYt7sdfG2'), false);
svb_assert_same('a malformed url masks to an empty string',
    BPSVB_Notify_Safe::mask('nonsense'), '');
