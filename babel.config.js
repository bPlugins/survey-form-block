// The default @wordpress/scripts babel setup, plus the two i18n steps bpl-tools
// asks for (bpl-tools/i18n/readme.md):
// - bpl-tools' strings get this plugin's text domain, so its translations apply
//   to them (bpl-tools calls __() with no domain);
// - makepot extracts every string from source while the scripts build, into
//   languages/survey-form-block-js.pot, which scripts/i18n.mjs merges.
// Build cold (npm run clean:cache) or makepot sees only the files babel
// actually transpiles.
module.exports = {
	presets: ['@wordpress/babel-preset-default'],
	plugins: [
		['../bpl-tools/i18n/babel-plugin-text-domain', { domain: 'survey-form-block' }],
		['@wordpress/babel-plugin-makepot', { output: 'languages/survey-form-block-js.pot' }]
	]
};
