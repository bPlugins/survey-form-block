<?php
/**
 * The responses generation counter (includes/SurveyDataModel.php).
 *
 * The Summary holds a computed summary in a transient for a few minutes, keyed
 * partly on this number. It used to be keyed on MAX(id) instead, which does not
 * move when a response is deleted or rewritten in place - so deleting a
 * response left it in the numbers, and editing one on the Responses tab left
 * the old answer in them, with the two screens openly disagreeing until the
 * transient expired.
 *
 * What has to hold is simply that every write moves the number, since the key
 * is a hash and a key that does not change is a summary that does not change.
 */

require_once dirname(__DIR__, 2) . '/includes/SurveyDataModel.php';

$GLOBALS['svb_options'] = [];

svb_assert_same('generation: starts at zero on a site that has never stored one', BPSVB_Survey_Data_Model::generation(), 0);

BPSVB_Survey_Data_Model::touch();
svb_assert_same('generation: a write moves it', BPSVB_Survey_Data_Model::generation(), 1);

BPSVB_Survey_Data_Model::touch();
BPSVB_Survey_Data_Model::touch();
svb_assert_same('generation: and keeps moving, so two writes are two keys', BPSVB_Survey_Data_Model::generation(), 3);

// A cache key built from it has to change with it; that is the whole job.
$key = function () {
    return md5('form1|' . BPSVB_Survey_Data_Model::generation() . '|[]');
};

$before = $key();
svb_assert_same('generation: the same state gives the same key', $key(), $before);

BPSVB_Survey_Data_Model::touch();
svb_assert_same('generation: a delete or an edit gives a different one', $key() !== $before, true);

// Whatever was in the option, it is read as an integer: a string from an older
// row or a hand-edited value must not make the key stop changing.
$GLOBALS['svb_options'][BPSVB_Survey_Data_Model::GENERATION] = '7';
svb_assert_same('generation: a stored string still counts as a number', BPSVB_Survey_Data_Model::generation(), 7);

BPSVB_Survey_Data_Model::touch();
svb_assert_same('generation: and still increments from there', BPSVB_Survey_Data_Model::generation(), 8);

$GLOBALS['svb_options'] = [];
