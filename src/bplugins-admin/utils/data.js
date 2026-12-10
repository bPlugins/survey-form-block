import { __ } from '@wordpress/i18n';
import { applyFilters } from '@wordpress/hooks';

import { gutenbergTabIcon } from './icon';
// Generated from readme.txt by scripts/sync-changelog.mjs on every build, so
// the dashboard's release notes cannot drift from the readme the way they did
// before 1.2.0. Edit readme.txt, never changelog.js.
import { changelogs } from './changelog';

const slug = 'survey-form-block';

/**
 * A Getting Started step's text, as the HTML the shared component prints.
 *
 * bpl-tools' GettingStarted puts `body` in as HTML. The translated text is
 * escaped first and only <strong> and <code> are put back, so a translation
 * cannot add markup of its own.
 *
 * @param {string} text Translated text.
 * @return {string} HTML.
 */
const stepHtml = text => String(text)
	.replace(/&/g, '&amp;')
	.replace(/</g, '&lt;')
	.replace(/>/g, '&gt;')
	.replace(/"/g, '&quot;')
	.replace(/&lt;(\/?)(strong|code)&gt;/g, '<$1$2>');

/**
 * Freemius identifiers for this product.
 * plan_id 57870 is the "Pro" plan of product 35195.
 */
const FREEMIUS = {
	product_id: 35195,
	plan_id: 57870
};

export const dashboardInfo = (info) => {
	const { version, proActive = false, adminUrl, imagesUrl = '', deleteDataOnUninstall = false, uninstallNonce = '', googleFonts = false, googleFontsNonce = '', googleFontsAlwaysOn = false } = info;

	// The shared bPlugins components call this isPremium. Here it only means
	// "Survey Form Block Pro is installed", which hides the upgrade tabs.
	const isPremium = Boolean(proActive);
	const proSuffix = isPremium ? ' Pro' : '';

	return {
		// Anything Survey Form Block Pro adds for its own screens (see the
		// bpsvb_dashboard_info filter) passes straight through.
		...info,
		name: `Survey Form Block${proSuffix}`,
		displayName: `Survey Form Block${proSuffix} — Beautiful Gutenberg Surveys & Forms`,
		description:
			'Build surveys, feedback forms and lead-capture forms directly in the block editor, then art-direct them with themes, layouts, input styles, motion and progress indicators — no CSS required.',
		slug,
		version,
		isPremium,
		adminUrl,
		// No "Our Plugins" screen: bpl-tools' version installs and activates
		// plugins from the dashboard, which a WordPress.org plugin may not do.
		displayOurPlugins: false,
		// Every image ships with the plugin (admin/images/), so opening this
		// screen contacts no other site.
		media: {
			logo: `${imagesUrl}icon-128x128.png`,
			// thumbnail is drawn at 3:2 because the Overview card crops it with
			// object-fit: cover, and the 772x250 .org banner lost both edges to
			// that. proThumbnail is drawn at the size the ProAds figure actually
			// displays it, on that figure's own #DFDCFF ground, because it is
			// contained rather than covered and would otherwise letterbox.
			thumbnail: `${imagesUrl}dashboard-banner.jpg`,
			proThumbnail: `${imagesUrl}dashboard-pro.jpg`
		},
		// Only links that actually resolve today. The product landing and docs
		// pages are not published yet, so they are deliberately absent rather
		// than shipped as dead links (both are optional in the components).
		pages: {
			org: `https://wordpress.org/plugins/${slug}/`
		},
		freemius: FREEMIUS,
		deleteDataOnUninstall,
		googleFonts,
		googleFontsNonce,
		googleFontsAlwaysOn,
		uninstallNonce,

		startButton: {
			label: __('Create a Survey', 'survey-form-block'),
			// admin_url() from PHP: right wherever WordPress and its admin live.
			url: `${adminUrl}post-new.php?post_type=survey-form-block`
		}
	};
};

/**
 * Live demos shown on the Demos tab.
 *
 * Hosted on bblockswp.com, not seeded into the site the plugin is installed
 * on, so every url here is absolute. Layout hides the nav item while this
 * array is empty.
 *
 * No allInOneLabel/allInOneLink: the shared Demos component documents them as
 * optional and never reads them, and offcanvas-block leaves them commented
 * out for the same reason.
 *
 * Shape, matching the sibling offcanvas-block plugin:
 *   { icon, title, description, category, url }  (each opens in a new tab)
 */
export const demoInfo = {
	demos: [
		{
			icon: '',
			title: __('Customer Satisfaction & NPS', 'survey-form-block'),
			description: __('Measure CSAT and NPS scores with interactive 5-star ratings, NPS 0-10 scale, and multi-select tags.', 'survey-form-block'),
			category: __('Feedback & Evaluation', 'survey-form-block'),
			url: 'https://bblockswp.com/demo/bpsvb-customer-satisfaction-nps/',
		},
		{
			icon: '',
			title: __('Product Feedback & Roadmap', 'survey-form-block'),
			description: __('Collect feature requests and roadmap feedback with 1-10 opinion scale, range slider, and beta tester opt-in.', 'survey-form-block'),
			category: __('Product Management', 'survey-form-block'),
			url: 'https://bblockswp.com/demo/bpsvb-product-feedback-feature-request/',
		},
		{
			icon: '',
			title: __('Event & Conference Registration', 'survey-form-block'),
			description: __('Multi-section registration with attendee details, attendance format, session tracks, and arrival date.', 'survey-form-block'),
			category: __('Events & Community', 'survey-form-block'),
			url: 'https://bblockswp.com/demo/bpsvb-tech-conference-event-registration/',
		},
		{
			icon: '',
			title: __('Job Application & Candidate Screening', 'survey-form-block'),
			description: __('Engineering job application with portfolio URLs, years experience, technical proficiency scale, and work authorization.', 'survey-form-block'),
			category: __('Hiring & Recruiting', 'survey-form-block'),
			url: 'https://bblockswp.com/demo/bpsvb-job-application-candidate-screening/',
		},
		{
			icon: '',
			title: __('Website Usability & Bug Tracker', 'survey-form-block'),
			description: __('Bug reporting tool with page URL capture, issue category, urgency selector, and reproduction steps.', 'survey-form-block'),
			category: __('QA & Support', 'survey-form-block'),
			url: 'https://bblockswp.com/demo/bpsvb-website-usability-bug-report-form/',
		},
		{
			icon: '',
			title: __('Employee Onboarding & Pulse Check', 'survey-form-block'),
			description: __('30-day new hire pulse check evaluating tooling access, team mentorship, and role clarity.', 'survey-form-block'),
			category: __('Internal Culture', 'survey-form-block'),
			url: 'https://bblockswp.com/demo/bpsvb-employee-onboarding-30-day-check-in/',
		},
	],
};
/**
 * The Settings tab: what "delete my data on uninstall" would actually remove.
 *
 * ajaxAction must match BPSVB_Options::AJAX_ACTION, and the nonce it checks is
 * passed through as uninstallNonce.
 */
export const settingsInfo = {
	ajaxAction: 'bpsvb_save_uninstall_option',
	cleanupItems: [
		__('Every saved survey (Survey Forms → Surveys)', 'survey-form-block'),
		__('Every response collected by those surveys', 'survey-form-block'),
		__('The plugin\'s own database tables and settings', 'survey-form-block')
	]
};

/**
 * Screens Survey Form Block Pro adds to this dashboard, as
 * [{ path, name, element }]. Empty unless Pro is installed.
 *
 * @param {Object} props Dashboard props.
 * @return {Object[]} Routes.
 */
export const proRoutes = (props) => {
	const routes = applyFilters('bpsvb.dashboard.routes', [], props);

	return Array.isArray(routes) ? routes.filter(route => route?.path && route?.element) : [];
};

export const pricingInfo = () => ({
	pluginId: FREEMIUS.product_id,
	planId: FREEMIUS.plan_id,
	licenses: [1, 3, null],
	button: {
		label: __('Buy Now ➜', 'survey-form-block')
	},
	featured: {
		selected: 3,
		text: __('Best Value', 'survey-form-block')
	}
});

export const welcomeInfo = (adminUrl) => ({
	keywords: [__('Themes & Presets', 'survey-form-block'), __('Layouts', 'survey-form-block'), __('Input Styles', 'survey-form-block'), __('Motion & Progress', 'survey-form-block')],
	keywordsLabel: __('Design', 'survey-form-block'),
	gettingStarted: {
		tabs: [
			{
				key: 'gutenberg',
				label: __('Gutenberg', 'survey-form-block'),
				icon: gutenbergTabIcon,
				steps: [
					{
						num: 1,
						title: __('Add the block', 'survey-form-block'),
						body: stepHtml(__('Open any page or post, click <strong>+</strong> and search for <strong>Survey Form Block</strong>. The inserter also offers ready-styled variations such as <strong>Modern Minimal</strong> and <strong>Soft Card</strong>.', 'survey-form-block')),
						link: { url: `${adminUrl}post-new.php?post_type=page`, label: __('Open Editor', 'survey-form-block') }
					},
					{
						num: 2,
						title: __('Build your questions', 'survey-form-block'),
						body: stepHtml(__('Use the <strong>General</strong> tab to add fields — text, email, rating, NPS, opinion scale, slider, dropdown and more — and to reorder them.', 'survey-form-block'))
					},
					{
						num: 3,
						title: __('Pick a look', 'survey-form-block'),
						body: stepHtml(__('Open the <strong>Design</strong> tab and choose a theme. Layout, input style, buttons, motion and the progress indicator all live there.', 'survey-form-block'))
					},
					{
						num: 4,
						title: __('Publish & collect', 'survey-form-block'),
						body: stepHtml(__('Publish the page. Responses appear under <strong>Survey Forms → Survey List</strong>.', 'survey-form-block')),
						link: { url: `${adminUrl}admin.php?page=survey-form-block`, label: __('View Responses', 'survey-form-block') }
					}
				]
			},
			{
				key: 'shortcode',
				label: __('Shortcode', 'survey-form-block'),
				icon: 'shortcode',
				steps: [
					{
						num: 1,
						title: __('Create the survey', 'survey-form-block'),
						body: stepHtml(__('Go to <strong>Survey Forms → Add New Survey</strong>. The new entry already holds a survey: add your questions on the <strong>General</strong> tab, pick a look on the <strong>Design</strong> tab, then publish it.', 'survey-form-block')),
						link: { url: `${adminUrl}post-new.php?post_type=survey-form-block`, label: __('Add New Survey', 'survey-form-block') }
					},
					{
						num: 2,
						title: __('Copy its shortcode', 'survey-form-block'),
						body: stepHtml(__('On <strong>Survey Forms → Surveys</strong>, click the shortcode in the <strong>ShortCode</strong> column to copy it, for example <code>[survey-form-block id="123"]</code>.', 'survey-form-block'))
					},
					{
						num: 3,
						title: __('Paste it anywhere', 'survey-form-block'),
						body: stepHtml(__('Open any page or post, add a <strong>Shortcode</strong> block and paste it. Every copy shows the same survey and collects into the same responses.', 'survey-form-block'))
					},
					{
						num: 4,
						title: __('Publish & collect', 'survey-form-block'),
						body: stepHtml(__('Publish the page. Responses appear under <strong>Survey Forms → Survey List</strong>.', 'survey-form-block')),
						link: { url: `${adminUrl}admin.php?page=survey-form-block`, label: __('View Responses', 'survey-form-block') }
					},
					{
						num: 5,
						title: __('Optional: Add a survey title', 'survey-form-block'),
						body: stepHtml(__('If you want to give the survey a title, add a <strong>Heading</strong> block above the shortcode.', 'survey-form-block'))
					}
				]
			}
		]
	},
	changelogs,
	changelogsLimit: 6,
	changelogsReadMoreLabel: __('View More', 'survey-form-block'),
	proFeatures: [
		__('7 premium themes: Glassmorphism, Bold Gradient, Midnight Dark, Elegant, Neumorphic, Sunset Warm, Ocean Cool', 'survey-form-block'),
		__('Floating, Split and Full-Width survey layouts', 'survey-form-block'),
		__('Question card designer — background or gradient, border, radius, shadow, padding and hover states', 'survey-form-block'),
		__('Filled, Underline, Rounded and Floating Label input styles', 'survey-form-block'),
		__('Focus colour, field background and placeholder colour controls', 'survey-form-block'),
		__('Gradient, Soft and Minimal button styles with scale, glow and slide-fill hovers, hover colours and transition speed', 'survey-form-block'),
		__('Slide, scale and reveal entrance animations, with their duration and stagger', 'survey-form-block'),
		__('Gradient, Segmented, Circular and Step-Dot progress indicators, and progress colours and thickness', 'survey-form-block'),
		__('Survey backdrop: gradient, image, readability overlay and glass blur', 'survey-form-block'),
		__('Banner and full-replace success states with pop, scale and slide animations', 'survey-form-block'),
		__('An icon on each question, from thirty', 'survey-form-block'),
		__('Dashed, dotted and gradient section dividers', 'survey-form-block')
	]
});




/**
 * The plans, for the Pricing and Feature Comparison screens.
 *
 * A copy of https://api.bplugins.com/wp-json/bpl/v1/products/35195 with only
 * what those screens read, so they make no request: bpl-tools' PricingBase
 * and FeatureCompareBase take it as `product`. The feature lists are this
 * plugin's own wording. Update the prices here when they change; the checkout
 * always shows the real price.
 *
 * @return {Object} { id, plans: [{ id, name, title, description, pricing?, features }] }
 */
export const productInfo = () => {
	const free = [
		__('Surveys built in the block editor', 'survey-form-block'),
		__('Net Promoter Score and CSAT worked out for you', 'survey-form-block'),
		__('Rating, scale, slider, choice, text, date and RSVP questions', 'survey-form-block'),
		__('Six ready-made surveys', 'survey-form-block'),
		__('A summary card for every question', 'survey-form-block'),
		__('Search, edit and delete responses', 'survey-form-block'),
		__('CSV export', 'survey-form-block'),
		__('Response emails', 'survey-form-block'),
		__('Slack, Discord and Telegram notifications', 'survey-form-block'),
		__('Four themes: Classic, Modern Minimal, Soft Card and Clean Professional', 'survey-form-block'),
		__('Three layouts: Classic, Card and Minimal', 'survey-form-block'),
		__('Classic and Outlined input styles', 'survey-form-block'),
		__('Classic, Filled and Outline buttons', 'survey-form-block'),
		__('A progress bar and a fade-in for questions', 'survey-form-block'),
		__('Your own thank-you message', 'survey-form-block'),
		__('Spacing and width for each device', 'survey-form-block'),
		__('A shortcode to reuse a survey anywhere', 'survey-form-block'),
		__('Works on cached pages', 'survey-form-block'),
		__('Answers stay in your own database', 'survey-form-block'),
	];

	const pro = [
		__('RSVP capacity and a waiting list', 'survey-form-block'),
		__('An attendee list with a CSV', 'survey-form-block'),
		__('Chat notifications chosen by answer', 'survey-form-block'),
		__('Seven more themes', 'survey-form-block'),
		__('Floating, Split and Full-Width layouts', 'survey-form-block'),
		__('A question card designer', 'survey-form-block'),
		__('Filled, Underline, Rounded and Floating Label inputs', 'survey-form-block'),
		__('Gradient, Soft and Minimal buttons with hover effects', 'survey-form-block'),
		__('Slide, scale and reveal animations', 'survey-form-block'),
		__('Gradient, Segmented, Circular and Step-Dot progress indicators', 'survey-form-block'),
		__('A survey backdrop with an overlay and blur', 'survey-form-block'),
		__('Banner and full-replace success states', 'survey-form-block'),
		__('An icon on each question', 'survey-form-block'),
		__('Dashed, dotted and gradient section dividers', 'survey-form-block'),
	];

	const features = titles => titles.map(title => ({ title }));

	return {
		id: String(FREEMIUS.product_id),
		plans: [
			{ id: '57869', name: 'free', title: __('Free', 'survey-form-block'), description: null, features: features(free) },
			{
				id: String(FREEMIUS.plan_id),
				name: 'pro',
				title: __('Pro', 'survey-form-block'),
				description: null,
				pricing: [
					{ licenses: 1, annual: 23.88, lifetime: 79.99 },
					{ licenses: 3, annual: 39.99, lifetime: 119.99 },
					{ licenses: null, annual: 129.99, lifetime: 389.99 }
				],
				features: features([...free, ...pro])
			}
		]
	};
};
