<?php
/**
 * Results summary (includes/Reports.php): NPS, CSAT and per-type counts.
 */

require_once dirname(__DIR__, 2) . '/includes/Reports.php';

/**
 * @param array[] $answers One answers array per response, oldest first.
 * @return array[] Rows as the AJAX handler builds them.
 */
function svb_test_rows($answers)
{
    $rows = [];

    foreach ($answers as $i => $set) {
        $rows[] = ['created_at' => sprintf('2026-10-%02d 09:00:00', $i + 1), 'answers' => $set];
    }

    return $rows;
}

/**
 * @param array $summary
 * @param string $id
 * @return array The summary of one question.
 */
function svb_test_question($summary, $id)
{
    foreach ($summary['questions'] as $question) {
        if ($question['id'] === $id) {
            return $question;
        }
    }

    return [];
}

$schema = [
    ['id' => 'nps', 'type' => 'nps', 'label' => 'How likely?', 'required' => true],
    ['id' => 'stars', 'type' => 'star_rating', 'label' => 'Rate us', 'required' => false, 'max' => 5],
    ['id' => 'scale', 'type' => 'opinion_scale', 'label' => 'Ease', 'required' => false],
    ['id' => 'budget', 'type' => 'range_slider', 'label' => 'Budget', 'required' => false, 'min' => 0, 'max' => 100],
    ['id' => 'plan', 'type' => 'radio', 'label' => 'Plan', 'required' => false, 'options' => [
        ['value' => 'free', 'label' => 'Free'],
        ['value' => 'pro', 'label' => 'Pro'],
        ['value' => 'agency', 'label' => 'Agency'],
    ]],
    ['id' => 'uses', 'type' => 'checkbox', 'label' => 'Uses', 'required' => false, 'options' => [
        ['value' => 'nps', 'label' => 'NPS'],
        ['value' => 'csat', 'label' => 'CSAT'],
    ]],
    ['id' => 'sub', 'type' => 'toggle', 'label' => 'Subscribe?', 'required' => false, 'on' => 'Yes', 'off' => 'No'],
    ['id' => 'why', 'type' => 'paragraph', 'label' => 'Why?', 'required' => false],
    ['id' => 'mail', 'type' => 'email', 'label' => '', 'required' => false],
];

$rows = svb_test_rows([
    ['nps' => 10, 'stars' => 5, 'scale' => 8, 'budget' => 10, 'plan' => 'free', 'uses' => ['nps', 'csat'], 'sub' => true, 'why' => 'one', 'mail' => 'a@example.com'],
    ['nps' => 9, 'stars' => 4, 'scale' => 6, 'budget' => '20.5', 'plan' => 'pro', 'uses' => ['nps'], 'sub' => false, 'why' => 'two'],
    ['nps' => 8, 'stars' => 3, 'scale' => '', 'budget' => 'abc', 'plan' => 'free', 'uses' => [], 'sub' => 'Yes', 'why' => 'three'],
    ['nps' => 7, 'stars' => 0, 'plan' => 'retired-option', 'sub' => 'No', 'why' => ''],
    ['nps' => 6, 'stars' => '2', 'why' => 'five'],
    ['nps' => 0, 'why' => 'six'],
    ['nps' => '10', 'why' => 'seven'],
    ['nps' => '', 'why' => 'eight'],
    ['nps' => null],
]);

$summary = BPSVB_Reports::summarize($schema, $rows);

svb_assert_same('summary: total responses', $summary['total'], 9);
svb_assert_same('summary: first and last submission', [$summary['first'], $summary['last']], ['2026-10-01 09:00:00', '2026-10-09 09:00:00']);
svb_assert_same('summary: built from a schema', $summary['hasSchema'], true);
svb_assert_same('summary: one entry per question, in survey order', array_column($summary['questions'], 'id'), ['nps', 'stars', 'scale', 'budget', 'plan', 'uses', 'sub', 'why', 'mail']);

// NPS: 10, 9, '10' promote; 8, 7 pass; 6, 0 detract. '' and null are unanswered.
$nps = svb_test_question($summary, 'nps');
svb_assert_same('nps: a score of 0 counts as an answer', $nps['answered'], 7);
svb_assert_same('nps: promoters / passives / detractors', [$nps['promoters'], $nps['passives'], $nps['detractors']], [3, 2, 2]);
svb_assert_same('nps: score is %promoters - %detractors, rounded', $nps['score'], 14);
svb_assert_same('nps: distribution covers 0-10', array_column($nps['distribution'], 'value'), range(0, 10));
svb_assert_same('nps: distribution counts', array_column($nps['distribution'], 'count'), [1, 0, 0, 0, 0, 0, 1, 1, 1, 1, 2]);

$allDetractors = BPSVB_Reports::summarize([$schema[0]], svb_test_rows([['nps' => 0], ['nps' => 3]]));
svb_assert_same('nps: all detractors is -100', svb_test_question($allDetractors, 'nps')['score'], -100);

$noAnswers = BPSVB_Reports::summarize([$schema[0]], []);
svb_assert_same('nps: no answers gives no score, not 0', svb_test_question($noAnswers, 'nps')['score'], null);
svb_assert_same('summary: no responses has no dates', [$noAnswers['total'], $noAnswers['first'], $noAnswers['last']], [0, null, null]);

// Stars: 0 means the visitor cleared the rating.
$stars = svb_test_question($summary, 'stars');
svb_assert_same('stars: a cleared rating (0) is not an answer', $stars['answered'], 4);
svb_assert_same('stars: average', $stars['average'], 3.5);
svb_assert_same('stars: CSAT is the share of 4 and 5', $stars['csat'], 50);
svb_assert_same('stars: distribution 1-5', array_column($stars['distribution'], 'count'), [0, 1, 1, 1, 1]);

$seven = BPSVB_Reports::summarize([['id' => 's', 'type' => 'star_rating', 'label' => 'S', 'max' => 7]], svb_test_rows([['s' => 7], ['s' => 6], ['s' => 5]]));
svb_assert_same('stars: CSAT on a 7-star scale uses 6 and 7', svb_test_question($seven, 's')['csat'], 67);

$scale = svb_test_question($summary, 'scale');
svb_assert_same('opinion scale: average of answered points', [$scale['answered'], $scale['average']], [2, 7.0]);
svb_assert_same('opinion scale: distribution covers 1-10', array_column($scale['distribution'], 'value'), range(1, 10));

$budget = svb_test_question($summary, 'budget');
svb_assert_same('range: non-numeric answers are ignored', $budget['answered'], 2);
svb_assert_same('range: average, lowest, highest', [$budget['average'], $budget['min'], $budget['max']], [15.3, 10.0, 20.5]);

$plan = svb_test_question($summary, 'plan');
// Every counted option carries its stored value as well as its label. The
// label is what a person reads and can be renamed or translated at any time;
// the value is what the RSVP card keys its colours off, so it has to survive
// both.
svb_assert_same('choice: option order kept, unanswered options listed, retired answers appended', $plan['options'], [
    ['value' => 'free', 'label' => 'Free', 'count' => 2],
    ['value' => 'pro', 'label' => 'Pro', 'count' => 1],
    ['value' => 'agency', 'label' => 'Agency', 'count' => 0],
    ['value' => 'retired-option', 'label' => 'retired-option', 'count' => 1],
]);

$uses = svb_test_question($summary, 'uses');
svb_assert_same('checkbox: an empty selection is not an answer', $uses['answered'], 2);
svb_assert_same('checkbox: each pick counted', $uses['options'], [['value' => 'nps', 'label' => 'NPS', 'count' => 2], ['value' => 'csat', 'label' => 'CSAT', 'count' => 1]]);

$sub = svb_test_question($summary, 'sub');
svb_assert_same('toggle: pre-1.1 true/false answers count as the on/off labels', $sub['options'], [['value' => 'Yes', 'label' => 'Yes', 'count' => 2], ['value' => 'No', 'label' => 'No', 'count' => 2]]);

$why = svb_test_question($summary, 'why');
svb_assert_same('text: answered count skips blanks', $why['answered'], 7);
svb_assert_same('text: five newest answers, newest first', $why['latest'], ['eight', 'seven', 'six', 'five', 'three']);

// An email question used to fall through to the count-only branch, so the
// Summary drew a card headed "1 of 1 answered" with nothing underneath it.
// It reads as free text, and now summarises like free text. tel, url and date
// share the same branch.
$mail = svb_test_question($summary, 'mail');
svb_assert_same('an email question summarises as text, not a bare count', $mail['kind'], 'text');
svb_assert_same('and shows the answers it counted', $mail['latest'], ['a@example.com']);
svb_assert_same('its answered count is still right', $mail['answered'], 1);
svb_assert_same('a question without a label falls back to its id', $mail['label'], 'mail');

// A Phone question summarises as text too. Reports.php listed 'tel' while the
// editor emits 'phone' (src/utils/options.js), so Phone fell through to the
// count-only branch and drew a card with an empty body - the exact bug the
// email/url/date fix was meant to close, missed because the token was wrong.
$phoneSchema = [['id' => 'cell', 'type' => 'phone', 'label' => 'Mobile', 'required' => false]];
$phoneRows = svb_test_rows([['cell' => '0123456789'], ['cell' => '0987654321'], []]);
$phone = svb_test_question(BPSVB_Reports::summarize($phoneSchema, $phoneRows), 'cell');

svb_assert_same('a phone question summarises as text, not a bare count', $phone['kind'], 'text');
svb_assert_same('and lists the numbers it counted, newest first', $phone['latest'], ['0987654321', '0123456789']);
svb_assert_same('its answered count skips the blank row', $phone['answered'], 2);

// No post holds the survey any more: fall back to the column map and the answers.
$orphan = BPSVB_Reports::summarize(null, svb_test_rows([
    ['id' => 'svb-x', 'title' => 'Old', 'creator_id' => 1, 'q1' => 'a', 'q9' => 'b'],
]), ['q1' => 'First &amp; <b>only</b>']);

svb_assert_same('no schema: flagged', $orphan['hasSchema'], false);
svb_assert_same('no schema: column map keys, then answer keys, without bookkeeping', array_column($orphan['questions'], 'id'), ['q1', 'q9']);
svb_assert_same('no schema: labels from the column map as plain text', array_column($orphan['questions'], 'label'), ['First & only', 'q9']);
svb_assert_same('no schema: questions are count-only', array_column($orphan['questions'], 'kind'), ['count', 'count']);

// RSVP counts people, not responses, so it is the one question whose numbers
// deliberately do not tie back to the row count on the Responses tab.
$rsvpQuestion = [
    'id' => 'rsvp',
    'type' => 'rsvp',
    'label' => 'Are you coming?',
    'required' => true,
    'options' => [
        ['value' => 'going', 'label' => 'Going'],
        ['value' => 'not_going', 'label' => 'Not going'],
        ['value' => 'maybe', 'label' => 'Maybe'],
    ],
    'guests' => true,
    'maxGuests' => 10,
];

$rsvpSchema = [
    ['id' => 'mail', 'type' => 'email', 'label' => 'Email', 'required' => true],
    $rsvpQuestion,
];

// Oldest first, the order forEachResponse() pages in.
$rsvpAnswers = [
    ['mail' => 'a@example.com', 'rsvp' => 'going', 'rsvp_g' => 2],
    ['mail' => 'b@example.com', 'rsvp' => 'not_going', 'rsvp_g' => 0],
    ['mail' => 'c@example.com', 'rsvp' => 'maybe', 'rsvp_g' => 0],
    // Changed their mind: supersedes the first row, and takes its 2 guests with it.
    ['mail' => 'a@example.com', 'rsvp' => 'not_going', 'rsvp_g' => 0],
    ['mail' => 'd@example.com', 'rsvp' => 'going', 'rsvp_g' => 3],
    // Same person, shouting and with a stray space: 3 guests become 1.
    ['mail' => '  D@Example.COM ', 'rsvp' => 'going', 'rsvp_g' => 1],
    // No address given. Two such rows are two people, never one.
    ['rsvp' => 'going', 'rsvp_g' => 4],
    ['rsvp' => 'going', 'rsvp_g' => 5],
    // Nothing validates a submission on the way in: 99 is clamped to 10.
    ['mail' => 'e@example.com', 'rsvp' => 'going', 'rsvp_g' => 99],
    // Not an address, so it cannot stand in for a person either.
    ['mail' => 'not-an-address', 'rsvp' => 'going', 'rsvp_g' => 1],
    // Cleared the answer: not an RSVP at all.
    ['mail' => 'f@example.com', 'rsvp' => '', 'rsvp_g' => 7],
];

$rsvp = svb_test_question(BPSVB_Reports::summarize($rsvpSchema, svb_test_rows($rsvpAnswers)), 'rsvp');

svb_assert_same('rsvp: has its own card', $rsvp['kind'], 'rsvp');
svb_assert_same('rsvp: answered still counts responses, like every other card', $rsvp['answered'], 10);
svb_assert_same('rsvp: one entry per person, blank and invalid addresses never merged', $rsvp['people'], 8);
svb_assert_same('rsvp: the newest answer from each address is the one counted', $rsvp['options'], [
    ['value' => 'going', 'label' => 'Going', 'count' => 5],
    ['value' => 'maybe', 'label' => 'Maybe', 'count' => 1],
    ['value' => 'not_going', 'label' => 'Not going', 'count' => 2],
]);
svb_assert_same('rsvp: people who said going', $rsvp['going'], 5);
svb_assert_same('rsvp: guests counted only for the newest going answers', $rsvp['guests'], 21);
svb_assert_same('rsvp: head count is going plus their guests', $rsvp['attendees'], 26);
svb_assert_same('rsvp: dedupe is reported, so the card can say so', [$rsvp['deduped'], $rsvp['asksGuests']], [true, true]);

// Superseded guests are the easy one to get wrong: a@example.com brought 2 in
// their first RSVP and then said they were not coming. A sum taken over the raw
// values - which is what numbers() would give - would still count those 2.
svb_assert_same(
    'rsvp: guests from a superseded row are not counted',
    $rsvp['guests'],
    1 + 4 + 5 + 10 + 1
);

// Without an email question there is nobody to merge, so every response stands.
$noIdentity = svb_test_question(BPSVB_Reports::summarize([$rsvpQuestion], svb_test_rows($rsvpAnswers)), 'rsvp');

svb_assert_same('rsvp: with no email question every response is its own person', $noIdentity['people'], 10);
svb_assert_same('rsvp: and nothing is merged away', $noIdentity['going'], 7);
svb_assert_same('rsvp: guests then cover every going row', $noIdentity['guests'], 2 + 3 + 1 + 4 + 5 + 10 + 1);
svb_assert_same('rsvp: the card is told it could not dedupe', $noIdentity['deduped'], false);

// The ceiling comes from the question, so lowering it lowers the head count.
$capped = svb_test_question(
    BPSVB_Reports::summarize([['id' => 'r', 'type' => 'rsvp', 'label' => 'Coming?', 'maxGuests' => 2, 'guests' => true, 'options' => [['value' => 'going', 'label' => 'Going']]]], svb_test_rows([
        ['r' => 'going', 'r_g' => 9],
        ['r' => 'going', 'r_g' => -4],
        ['r' => 'going', 'r_g' => 'two'],
    ])),
    'r'
);

svb_assert_same('rsvp: guest counts are clamped to the question ceiling, and never negative', $capped['guests'], 2);
svb_assert_same('rsvp: a non-numeric guest count is zero, not a fatal', $capped['attendees'], 5);

// An answer the question no longer offers is kept and listed, the way a retired
// radio option is - a survey that drops "Maybe" must not lose the maybes.
$retired = svb_test_question(
    BPSVB_Reports::summarize([['id' => 'r', 'type' => 'rsvp', 'label' => 'Coming?', 'options' => [
        ['value' => 'going', 'label' => 'Going'],
        ['value' => 'not_going', 'label' => 'Not going'],
    ]]], svb_test_rows([['r' => 'going'], ['r' => 'maybe']])),
    'r'
);

svb_assert_same('rsvp: an answer the question no longer offers is still counted', $retired['options'], [
    ['value' => 'going', 'label' => 'Going', 'count' => 1],
    ['value' => 'maybe', 'label' => 'maybe', 'count' => 1],
    ['value' => 'not_going', 'label' => 'Not going', 'count' => 0],
]);

svb_assert_same('rsvp: a question that does not ask for guests says so', $retired['asksGuests'], false);

$noRsvps = svb_test_question(BPSVB_Reports::summarize([$rsvpQuestion], []), 'rsvp');
svb_assert_same('rsvp: no responses is zeroes, not a division by zero', [$noRsvps['people'], $noRsvps['attendees'], $noRsvps['options'][0]['count']], [0, 0, 0]);

// Capacity comes from Survey Form Block Pro, through bpsvb_rsvp_capacity; the
// filter below stands in for it. The card reports seats only while a limit is
// actually supplied, and the waiting list earns a bar only once it is
// reachable - otherwise every RSVP card would carry an empty row for a state
// the survey has no way of producing.
add_filter('bpsvb_rsvp_capacity', function ($capacity, $q) {
    return !empty($q['capacity']) ? (int) $q['capacity'] : $capacity;
}, 10, 2);

$cappedQuestion = [
    'id' => 'r', 'type' => 'rsvp', 'label' => 'Coming?', 'guests' => true, 'maxGuests' => 5,
    'capacity' => 4, 'capacityFull' => 'waitlist',
    'options' => [['value' => 'going', 'label' => 'Going'], ['value' => 'not_going', 'label' => 'Not going']],
];

$cappedCard = svb_test_question(BPSVB_Reports::summarize([$cappedQuestion], svb_test_rows([
    ['r' => 'going', 'r_g' => 2],
    ['r' => 'waitlist', 'r_g' => 1],
])), 'r');

svb_assert_same('rsvp: seats left is the capacity minus the head count', [$cappedCard['capacity'], $cappedCard['seatsLeft']], [4, 1]);
// The bars read in the order an organiser works down - who is coming, who is
// next in line, who might, who is not - which is also the order of the attendee
// list sitting directly beneath them. Following the question's own option order
// instead put the refusals second and the waiting list last, so one card showed
// the same four answers two ways.
svb_assert_same('rsvp: the waiting list gets a bar once a capacity exists', array_column($cappedCard['options'], 'label'), ['Going', 'Waiting list', 'Not going']);
svb_assert_same('rsvp: the bars carry the stored value, not just the label', array_column($cappedCard['options'], 'value'), ['going', 'waitlist', 'not_going']);
svb_assert_same('rsvp: people waiting are counted but take no seats', [$cappedCard['options'][1]['count'], $cappedCard['attendees']], [1, 3]);

$renamed = svb_test_question(BPSVB_Reports::summarize([$cappedQuestion + ['waitlistLabel' => 'Standby']], svb_test_rows([['r' => 'waitlist']])), 'r');
svb_assert_same('rsvp: the waiting list can be renamed', array_column($renamed['options'], 'label')[1], 'Standby');
svb_assert_same('rsvp: renaming it does not change the value the card colours by', array_column($renamed['options'], 'value')[1], 'waitlist');

svb_test_drop_filters('bpsvb_rsvp_capacity');

$uncapped = svb_test_question(BPSVB_Reports::summarize([$cappedQuestion], svb_test_rows([['r' => 'going', 'r_g' => 2]])), 'r');
svb_assert_same('rsvp: without Pro there is no capacity to report', [$uncapped['capacity'], $uncapped['seatsLeft']], [null, null]);
svb_assert_same('rsvp: and no empty waiting-list bar is drawn', array_column($uncapped['options'], 'label'), ['Going', 'Not going']);

// Somebody waitlisted before the licence lapsed must stay visible, or the
// organiser loses sight of people who are still waiting for a place.
$stranded = svb_test_question(BPSVB_Reports::summarize([$cappedQuestion], svb_test_rows([['r' => 'waitlist']])), 'r');
svb_assert_same('rsvp: people already waiting are still shown without Pro', array_column($stranded['options'], 'label'), ['Going', 'Waiting list', 'Not going']);
