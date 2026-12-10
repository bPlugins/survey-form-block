<?php
/**
 * Every place a version number appears must agree with the plugin header.
 *
 * 1.3.0 shipped with BPSVB_PLUGIN_VERSION and src/block.json still reading
 * 1.2.0, because both were hand-maintained copies of the header. That is not
 * cosmetic: the constant is the `$ver` argument on every script and style, so
 * every asset went out as ?ver=1.2.0 - the same URL a 1.2.0 user's browser had
 * already cached. They got the new PHP with the old JavaScript.
 *
 * scripts/sync-version.mjs copies the header into the others on every build.
 * This asserts the copy actually happened, so a build that skipped it cannot
 * reach a release.
 */

$root = dirname(__DIR__, 2);

$main = file_get_contents($root . '/survey-form-block.php');

preg_match('/^[ \t]*\*[ \t]*Version:[ \t]*([0-9]+(?:\.[0-9]+)*)/m', $main, $header);
$version = $header[1] ?? '';

svb_assert_same('the plugin header declares a version', '' !== $version, true);

// A plain string since 1.4.2 (it used to switch to time() on localhost).
preg_match("/define\(\s*'BPSVB_PLUGIN_VERSION',\s*'([0-9.]+)'\s*\)/", $main, $constant);
svb_assert_same(
    'BPSVB_PLUGIN_VERSION matches the header, so assets get a fresh ?ver on upgrade',
    $constant[1] ?? '(not found)',
    $version
);

$block = json_decode((string) file_get_contents($root . '/src/block.json'), true);
svb_assert_same('src/block.json matches the header', $block['version'] ?? '(not found)', $version);

$package = json_decode((string) file_get_contents($root . '/package.json'), true);
svb_assert_same('package.json matches the header', $package['version'] ?? '(not found)', $version);

// readme.txt is deliberately allowed to lag: Stable tag names the released
// version, which is not the one in development. It must never run ahead.
preg_match('/^Stable tag:\s*([0-9]+(?:\.[0-9]+)*)/m', (string) file_get_contents($root . '/readme.txt'), $stable);
svb_assert_same(
    'readme.txt Stable tag is not ahead of the header',
    version_compare($stable[1] ?? '0', $version, '<=') ,
    true
);

// Whatever the header says must have a changelog entry, or the release goes
// out with no note of what changed.
$readme = (string) file_get_contents($root . '/readme.txt');
svb_assert_same(
    'the header version has a changelog entry',
    (bool) preg_match('/^=\s*' . preg_quote($version, '/') . '\b/m', $readme),
    true
);

// No finished release may be stranded between the two.
//
// 1.3.3 was bumped everywhere that matters - header, package.json,
// block.json - and shipped nowhere, because Stable tag stayed at 1.3.2 and
// that is the only line wordpress.org reads. The check above passed the whole
// time: a tag two releases behind is not "ahead of the header". So every free
// install went on running 1.3.2 and writing a stray debug line to its log on
// every admin page load.
//
// One step of lag is ordinary and stays allowed: while 1.4.0 is being built
// the tag rightly still names 1.3.3. Two means a version was finished,
// written up in the changelog, and never pointed at.
preg_match_all('/^=\s*([0-9]+(?:\.[0-9]+)*)\s/m', $readme, $entries);
$releases = $entries[1];
$atHeader = array_search($version, $releases, true);
$atStable = array_search($stable[1] ?? '', $releases, true);

svb_assert_same('the Stable tag names a version the changelog knows', false !== $atStable, true);

svb_assert_same(
    'no released version is stranded between the Stable tag and the header',
    false !== $atHeader && false !== $atStable ? $atStable - $atHeader <= 1 : false,
    true
);
