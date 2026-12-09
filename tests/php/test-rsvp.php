<?php
/**
 * RSVP rules (includes/Rsvp.php).
 *
 * The counting is covered against the results summary in test-reports.php.
 * The free plugin has no seat limits: capacity() is "no limit" unless Survey
 * Form Block Pro supplies a number through the bpsvb_rsvp_capacity filter, which
 * the tests below stand in for.
 */

require_once dirname(__DIR__, 2) . '/includes/Rsvp.php';

$question = [
    'id' => 'r',
    'type' => 'rsvp',
    'label' => 'Coming?',
    'guests' => true,
    'maxGuests' => 5,
    'capacity' => 50,
    'capacityFull' => 'waitlist',
    'options' => [
        ['value' => 'going', 'label' => 'Going'],
        ['value' => 'not_going', 'label' => 'Not going'],
        ['value' => 'maybe', 'label' => 'Maybe'],
    ],
];

/* ---------- capacity comes only from the filter ---------- */

svb_assert_same('capacity: this plugin sets no limit, however many seats were saved', BPSVB_Rsvp::capacity($question), PHP_INT_MAX);

// What Survey Form Block Pro does.
add_filter('bpsvb_rsvp_capacity', function ($capacity, $q) {
    return !empty($q['capacity']) ? (int) $q['capacity'] : $capacity;
}, 10, 2);
svb_assert_same('capacity: a number supplied through the filter is honoured', BPSVB_Rsvp::capacity($question), 50);
svb_assert_same('capacity: zero seats means no limit, not an event nobody can join', BPSVB_Rsvp::capacity(['id' => 'r', 'capacity' => 0]), PHP_INT_MAX);
svb_assert_same('capacity: a question that never set one is unlimited', BPSVB_Rsvp::capacity(['id' => 'r']), PHP_INT_MAX);
svb_test_drop_filters('bpsvb_rsvp_capacity');

add_filter('bpsvb_rsvp_capacity', function ($capacity, $q) {
    return 7;
}, 10, 2);
svb_assert_same('capacity: the filter has the last word', BPSVB_Rsvp::capacity($question), 7);
svb_test_drop_filters('bpsvb_rsvp_capacity');

svb_assert_same('when full: the default is a waiting list', BPSVB_Rsvp::whenFull(['id' => 'r']), 'waitlist');
svb_assert_same('when full: closing bookings is honoured', BPSVB_Rsvp::whenFull(['id' => 'r', 'capacityFull' => 'close']), 'close');
svb_assert_same('when full: anything unrecognised falls back to the waiting list', BPSVB_Rsvp::whenFull(['id' => 'r', 'capacityFull' => 'nonsense']), 'waitlist');

/* ---------- reading one response ---------- */

svb_assert_same('read: status and guests come back as a pair', BPSVB_Rsvp::read(['r' => 'going', 'r_g' => 3], $question), ['status' => 'going', 'guests' => 3]);
svb_assert_same('read: guests are clamped to the ceiling', BPSVB_Rsvp::read(['r' => 'going', 'r_g' => 99], $question)['guests'], 5);
svb_assert_same('read: a negative guest count is zero', BPSVB_Rsvp::read(['r' => 'going', 'r_g' => -3], $question)['guests'], 0);
svb_assert_same('read: a non-numeric guest count is zero, not a fatal', BPSVB_Rsvp::read(['r' => 'going', 'r_g' => 'three'], $question)['guests'], 0);
svb_assert_same('read: a cleared answer is not an answer', BPSVB_Rsvp::read(['r' => '', 'r_g' => 4], $question), ['status' => '', 'guests' => 0]);
svb_assert_same('read: a missing answer is not an answer', BPSVB_Rsvp::read([], $question), ['status' => '', 'guests' => 0]);
svb_assert_same('read: an array where a status should be is ignored', BPSVB_Rsvp::read(['r' => ['going']], $question)['status'], '');

svb_assert_same('max guests: the default is ten', BPSVB_Rsvp::maxGuests(['id' => 'r']), 10);

add_filter('bpsvb_rsvp_max_guests', function ($ceiling, $q) {
    return 2;
});
svb_assert_same('max guests: the filter is applied before the clamp', BPSVB_Rsvp::read(['r' => 'going', 'r_g' => 9], $question)['guests'], 2);
svb_test_drop_filters('bpsvb_rsvp_max_guests');

/* ---------- finding the questions ---------- */

$schema = [
    ['id' => 'name', 'type' => 'text', 'label' => 'Full name'],
    ['id' => 'mail', 'type' => 'email', 'label' => 'Email'],
    ['id' => 'mail2', 'type' => 'email', 'label' => 'Second email'],
    $question,
];

svb_assert_same('fields: only the RSVP questions', array_column(BPSVB_Rsvp::fields($schema), 'id'), ['r']);
svb_assert_same('fields: a survey without one', BPSVB_Rsvp::fields([['id' => 'q', 'type' => 'text']]), []);
svb_assert_same('identity: the first email question wins', BPSVB_Rsvp::identityField($schema), 'mail');
svb_assert_same('identity: none means no dedupe', BPSVB_Rsvp::identityField([['id' => 'q', 'type' => 'text']]), '');
svb_assert_same('identity: an email question with no id is skipped', BPSVB_Rsvp::identityField([['id' => '', 'type' => 'email'], ['id' => 'ok', 'type' => 'email']]), 'ok');

/* ---------- carrying extra answers through the dedupe ---------- */

$rows = [];

foreach ([
    ['name' => 'Ann Older', 'mail' => 'ann@example.com', 'r' => 'going', 'r_g' => 2],
    ['name' => 'Bob', 'mail' => 'bob@example.com', 'r' => 'not_going'],
    ['name' => 'Ann Newer', 'mail' => 'ANN@example.com', 'r' => 'going', 'r_g' => 1],
] as $i => $answers) {
    $rows[] = ['created_at' => sprintf('2026-11-%02d 09:00:00', $i + 1), 'answers' => $answers];
}

$tally = BPSVB_Rsvp::tally($question, $rows, $schema, ['name']);

svb_assert_same('tally: two people from three responses', [$tally['people'], $tally['answered']], [2, 3]);
svb_assert_same('tally: the head count follows the newest reply', $tally['attendees'], 2);
svb_assert_same('tally: a carried answer comes from the row that won, not the first one', array_column($tally['roster'], 'carry')[0]['name'], 'Ann Newer');
svb_assert_same('tally: carrying nothing leaves an empty bag rather than a missing key', array_column(BPSVB_Rsvp::tally($question, $rows, $schema)['roster'], 'carry')[0], []);
svb_assert_same('tally: a carried field the response never had reads empty', array_column(BPSVB_Rsvp::tally($question, $rows, $schema, ['nope'])['roster'], 'carry')[0], ['nope' => '']);

/* ---------- the waiting list ---------- */

$waitRows = [];

foreach ([
    ['mail' => 'a@example.com', 'r' => 'going', 'r_g' => 1],
    ['mail' => 'b@example.com', 'r' => 'waitlist', 'r_g' => 4],
    ['mail' => 'c@example.com', 'r' => 'waitlist'],
] as $i => $answers) {
    $waitRows[] = ['created_at' => sprintf('2026-11-%02d 09:00:00', $i + 1), 'answers' => $answers];
}

$waiting = BPSVB_Rsvp::tally($question, $waitRows, $schema);

svb_assert_same('waiting list: counted as people, like any other answer', $waiting['waitlisted'], 2);
svb_assert_same('waiting list: but it takes no seats', $waiting['attendees'], 2);
svb_assert_same('waiting list: and its guests are not in the head count either', $waiting['guests'], 1);

BPSVB_Pro::$premium = false;

/* ---------- the order a list of people is read in ---------- */

// Regression: the roster built this order by merging CHOOSABLE with the
// waiting list, which repeated `going`. array_flip() keeps the LAST key for a
// repeated value, so the people who were coming sorted below the people still
// waiting for a place - on the one screen whose whole job is "who is coming".
svb_assert_same('order: who is coming comes first', BPSVB_Rsvp::rank('going'), 0);
svb_assert_same('order: then whoever is next in line', BPSVB_Rsvp::rank('waitlist'), 1);
svb_assert_same('order: a maybe outranks a no', BPSVB_Rsvp::rank('maybe') < BPSVB_Rsvp::rank('not_going'), true);
svb_assert_same('order: anything unrecognised sorts last', BPSVB_Rsvp::rank('mystery'), 4);

$shuffled = ['not_going', 'waitlist', 'mystery', 'maybe', 'going'];
usort($shuffled, function ($a, $b) { return BPSVB_Rsvp::rank($a) - BPSVB_Rsvp::rank($b); });
svb_assert_same('order: sorting a mixed list', $shuffled, ['going', 'waitlist', 'maybe', 'not_going', 'mystery']);
