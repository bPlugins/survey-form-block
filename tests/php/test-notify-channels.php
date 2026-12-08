<?php
/**
 * Per-service message building (includes/NotifyChannels.php).
 *
 * The payloads carry text a stranger typed into a public form, so these tests
 * care about two things above all: that the services' hard limits are respected
 * (an over-long payload is rejected outright, losing the whole notification),
 * and that nothing in an answer can act as a mention once it arrives.
 */

require_once dirname(__DIR__, 2) . '/includes/NotifyChannels.php';

$context = function ($answers = [], $first = false, $description = '') {
    return [
        'survey' => 'Job Application',
        'description' => $description,
        'form_id' => 'svb-form-job-app',
        'response_id' => 42,
        'submitted' => '5 November 2026 14:02',
        'url' => 'https://example.test/wp-admin/edit.php?post_type=survey-form-block',
        'site' => 'Example Site',
        'is_first' => $first,
        'answers' => $answers,
    ];
};

$answer = function ($label, $value) {
    return ['label' => $label, 'value' => $value];
};

$slack = new BPSVB_Notify_Slack();
$discord = new BPSVB_Notify_Discord();
$telegram = new BPSVB_Notify_Telegram();

/* ---------- the registry ---------- */

svb_assert_same('all three channels are registered',
    array_keys(BPSVB_Notify_Channels::all()), ['slack', 'discord', 'telegram']);
svb_assert_same('a channel can be fetched by id',
    BPSVB_Notify_Channels::get('discord') instanceof BPSVB_Notify_Discord, true);
svb_assert_same('an unknown channel id returns null',
    BPSVB_Notify_Channels::get('carrier-pigeon'), null);

/* ---------- Slack ---------- */

$body = $slack->body(['url' => 'https://hooks.slack.com/services/a/b/c'], $context([$answer('Name', 'asad suzan')]));

svb_assert_same('slack: a plain-text fallback is always present',
    is_string($body['text']) && '' !== $body['text'], true);
svb_assert_same('slack: the header is plain_text, so a survey name cannot format',
    $body['blocks'][0]['text']['type'], 'plain_text');
svb_assert_same('slack: the answer appears as a field',
    false !== strpos($body['blocks'][1]['fields'][0]['text'], 'asad suzan'), true);

$many = [];
for ($i = 0; $i < 14; $i++) { $many[] = $answer('Q' . $i, 'A' . $i); }
$body = $slack->body(['url' => 'https://hooks.slack.com/services/a/b/c'], $context($many));
svb_assert_same('slack: a section carries at most ten fields',
    count($body['blocks'][1]['fields']), 10);
svb_assert_same('slack: the rest are counted rather than dropped silently',
    false !== strpos(wp_json_encode($body), 'and 4 more answers'), true);

$body = $slack->body(['url' => 'https://hooks.slack.com/services/a/b/c'], $context([$answer('Comment', '<!channel> look at this')]));
svb_assert_same('slack: a channel-wide mention in an answer is neutralised',
    false !== strpos(wp_json_encode($body), '<!channel>'), false);

/* ---------- Discord ---------- */

$body = $discord->body(['url' => 'https://discord.com/api/webhooks/1/x'], $context([$answer('Name', 'asad')]));

svb_assert_same('discord: mentions are disabled on the request itself',
    $body['allowed_mentions'], ['parse' => []]);
svb_assert_same('discord: the answer becomes an embed field',
    $body['embeds'][0]['fields'][0]['value'], 'asad');
svb_assert_same('discord: an empty answer gets a placeholder, which the API requires',
    $discord->body([], $context([$answer('Skipped', '')]))['embeds'][0]['fields'][0]['value'], '—');

$body = $discord->body([], $context([$answer('Comment', '@everyone free money')]));
svb_assert_same('discord: @everyone inside an answer is defused in the text too',
    false !== strpos(wp_json_encode($body), '@everyone'), false);

$long = $discord->body([], $context([$answer('Essay', str_repeat('x', 4000))]));
svb_assert_same('discord: a long answer is clipped to the field limit',
    mb_strlen($long['embeds'][0]['fields'][0]['value']) <= BPSVB_Notify_Safe::LIMITS['discord']['field'], true);

$many = [];
for ($i = 0; $i < 40; $i++) { $many[] = $answer('Q' . $i, 'A' . $i); }
svb_assert_same('discord: never more than 25 embed fields',
    count($discord->body([], $context($many))['embeds'][0]['fields']) <= 25, true);

/* ---------- Telegram ---------- */

svb_assert_same('telegram: a good token and chat id validate',
    true === $telegram->validate(['token' => '123456789:AAFakeTokenForTestsOnly_0123', 'chat_id' => '-100123']), true);
svb_assert_same('telegram: a malformed token is refused',
    $telegram->validate(['token' => 'nope', 'chat_id' => '1'])->get_error_code(), 'svb_tg_token');
svb_assert_same('telegram: a non-numeric chat id is refused',
    $telegram->validate(['token' => '123456789:AAFakeTokenForTestsOnly_0123', 'chat_id' => '@mychannel'])->get_error_code(), 'svb_tg_chat');
svb_assert_same('telegram: the endpoint is built on the api host',
    $telegram->endpoint(['token' => '123:abc']), 'https://api.telegram.org/bot123:abc/sendMessage');
svb_assert_same('telegram: the token is the secret, not a url',
    $telegram->secretKeys(), ['token']);

$body = $telegram->body(['token' => '123:abc', 'chat_id' => '-100123'], $context([$answer('Name', 'asad')]));
svb_assert_same('telegram: the message is sent as HTML',
    $body['parse_mode'], 'HTML');
svb_assert_same('telegram: the chat id is carried as a string',
    $body['chat_id'], '-100123');
svb_assert_same('telegram: the message stays inside the length limit',
    mb_strlen($body['text']) <= BPSVB_Notify_Safe::LIMITS['telegram']['message'], true);

$body = $telegram->body(['token' => '1:a', 'chat_id' => '1'], $context([$answer('Bio', '<b>bold</b>')]));
svb_assert_same('telegram: markup in an answer is escaped, not rendered',
    false !== strpos($body['text'], '&lt;b&gt;bold&lt;/b&gt;'), true);

$huge = [];
for ($i = 0; $i < 200; $i++) { $huge[] = $answer('Question ' . $i, str_repeat('y', 200)); }
svb_assert_same('telegram: a huge response is still a legal message',
    mb_strlen($telegram->body(['token' => '1:a', 'chat_id' => '1'], $context($huge))['text']) <= BPSVB_Notify_Safe::LIMITS['telegram']['message'], true);

/* ---------- reading the reply ---------- */

svb_assert_same('a 2xx is success by default',
    $slack->interpret(200, 'ok')['ok'], true);
svb_assert_same('discord 204 with no body is success',
    $discord->interpret(204, '')['ok'], true);
svb_assert_same('discord reports why it refused',
    $discord->interpret(404, '{"message":"Unknown Webhook","code":10015}')['error'], 'Unknown Webhook');
svb_assert_same('discord passes on how long to wait',
    $discord->interpret(429, '{"retry_after":4.5}')['retry_after'], 5);
svb_assert_same('telegram ok:false is a failure even on a 200',
    $telegram->interpret(200, '{"ok":false,"description":"chat not found"}')['ok'], false);
svb_assert_same('telegram reports why it refused',
    $telegram->interpret(400, '{"ok":false,"description":"chat not found"}')['error'], 'chat not found');
svb_assert_same('a slack failure keeps its body as the reason',
    $slack->interpret(404, 'no_service')['error'], 'no_service');

/* ---------- survey title and description in the message ---------- */

$withDesc = $context([$answer('Name', 'asad')], false, 'Tell us how the event went.');

$body = $discord->body([], $withDesc);
svb_assert_same('discord: the heading says "New submission" and names the survey',
    $body['embeds'][0]['title'], 'New submission: Job Application');
svb_assert_same('discord: the survey description is the embed description',
    $body['embeds'][0]['description'], 'Tell us how the event went.');
svb_assert_same('discord: site and time move into the footer',
    $body['embeds'][0]['footer']['text'], 'Example Site · 5 November 2026 14:02');

$noDesc = $discord->body([], $context([$answer('Name', 'asad')]));
svb_assert_same('discord: with no description the time stands in, so the embed is never bare',
    $noDesc['embeds'][0]['description'], '5 November 2026 14:02');

$body = $slack->body([], $withDesc);
svb_assert_same('slack: the header says "New submission"',
    $body['blocks'][0]['text']['text'], 'New submission: Job Application');
svb_assert_same('slack: the description gets its own section',
    $body['blocks'][1]['text']['text'], 'Tell us how the event went.');
svb_assert_same('slack: with no description that section is not added',
    $slack->body([], $context([$answer('Name', 'asad')]))['blocks'][1]['type'], 'section');

$body = $telegram->body(['token' => '1:a', 'chat_id' => '1'], $withDesc);
svb_assert_same('telegram: the heading says "New submission"',
    false !== strpos($body['text'], '<b>New submission: Job Application</b>'), true);
svb_assert_same('telegram: the description follows the heading',
    false !== strpos($body['text'], 'Tell us how the event went.'), true);

/* a description is still untrusted text as far as formatting goes */
$evil = $discord->body([], $context([], false, '@everyone look'));
svb_assert_same('a description cannot smuggle a broadcast mention either',
    false !== strpos(wp_json_encode($evil), '@everyone'), false);

/* the first-response flag no longer changes the wording */
svb_assert_same('the wording is the same for a first response',
    $discord->body([], $context([], true))['embeds'][0]['title'],
    $discord->body([], $context([], false))['embeds'][0]['title']);
