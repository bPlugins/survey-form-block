import { __ } from '@wordpress/i18n';
import { applyFilters } from '@wordpress/hooks';

import { gutenbergTabIcon } from './icon';
// Generated from readme.txt by scripts/sync-changelog.mjs on every build, so
// the dashboard's release notes cannot drift from the readme the way they did
// before 1.2.0. Edit readme.txt, never changelog.js.
import { changelogs } from './changelog';

const slug = 'survey-form-block';

/**
 * Freemius identifiers for this product.
 * plan_id 57870 is the "Pro" plan of product 35195.
 */
const FREEMIUS = {
	product_id: 35195,
	plan_id: 57870,
	public_key: 'pk_660660b3d70119a9c86194b0854c1'
};

export const dashboardInfo = (info) => {
	const { version, proActive = false, adminUrl, imagesUrl = '', deleteDataOnUninstall = false, uninstallNonce = '' } = info;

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
		displayOurPlugins: true,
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
		uninstallNonce,

		startButton: {
			label: 'Create a Survey',
			url: 'post-new.php?post_type=survey-form-block'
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
 *   { icon, title, description, category, type: 'iframe', url }
 */
export const demoInfo = {
	demos: [
		{
			icon: '',
			title: 'Customer Satisfaction & NPS',
			description: 'Measure CSAT and NPS scores with interactive 5-star ratings, NPS 0-10 scale, and multi-select tags.',
			category: 'Feedback & Evaluation',
			type: 'iframe',
			url: 'https://bblockswp.com/demo/bpsvb-customer-satisfaction-nps/',
		},
		{
			icon: '',
			title: 'Product Feedback & Roadmap',
			description: 'Collect feature requests and roadmap feedback with 1-10 opinion scale, range slider, and beta tester opt-in.',
			category: 'Product Management',
			type: 'iframe',
			url: 'https://bblockswp.com/demo/bpsvb-product-feedback-feature-request/',
		},
		{
			icon: '',
			title: 'Event & Conference Registration',
			description: 'Multi-section registration with attendee details, attendance format, session tracks, and arrival date.',
			category: 'Events & Community',
			type: 'iframe',
			url: 'https://bblockswp.com/demo/bpsvb-tech-conference-event-registration/',
		},
		{
			icon: '',
			title: 'Job Application & Candidate Screening',
			description: 'Engineering job application with portfolio URLs, years experience, technical proficiency scale, and work authorization.',
			category: 'Hiring & Recruiting',
			type: 'iframe',
			url: 'https://bblockswp.com/demo/bpsvb-job-application-candidate-screening/',
		},
		{
			icon: '',
			title: 'Website Usability & Bug Tracker',
			description: 'Bug reporting tool with page URL capture, issue category, urgency selector, and reproduction steps.',
			category: 'QA & Support',
			type: 'iframe',
			url: 'https://bblockswp.com/demo/bpsvb-website-usability-bug-report-form/',
		},
		{
			icon: '',
			title: 'Employee Onboarding & Pulse Check',
			description: '30-day new hire pulse check evaluating tooling access, team mentorship, and role clarity.',
			category: 'Internal Culture',
			type: 'iframe',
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
	ajaxAction: 'svb_save_uninstall_option',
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
	const routes = applyFilters('svb.dashboard.routes', [], props);

	return Array.isArray(routes) ? routes.filter(route => route?.path && route?.element) : [];
};

export const pricingInfo = ({ media } = {}) => ({
	logo: media?.logo,
	pluginId: FREEMIUS.product_id,
	planId: FREEMIUS.plan_id,
	licenses: [1, 3, null],
	button: {
		label: 'Buy Now ➜'
	},
	featured: {
		selected: 3,
		text: 'Best Value'
	}
});

export const welcomeInfo = (adminUrl) => ({
	keywords: ['Themes & Presets', 'Layouts', 'Input Styles', 'Motion & Progress'],
	keywordsLabel: 'Design',
	gettingStarted: {
		tabs: [
			{
				key: 'gutenberg',
				label: 'Gutenberg',
				icon: gutenbergTabIcon,
				steps: [
					{
						num: 1,
						title: 'Add the block',
						body: 'Open any page or post, click <strong>+</strong> and search for <strong>Survey Form Block</strong>. The inserter also offers ready-styled variations such as <strong>Modern Minimal</strong> and <strong>Soft Card</strong>.',
						link: { url: `${adminUrl}post-new.php?post_type=page`, label: 'Open Editor' }
					},
					{
						num: 2,
						title: 'Build your questions',
						body: 'Use the <strong>General</strong> tab to add fields — text, email, rating, NPS, opinion scale, slider, dropdown and more — and to reorder them.'
					},
					{
						num: 3,
						title: 'Pick a look',
						body: 'Open the <strong>Design</strong> tab and choose a theme. Layout, input style, buttons, motion and the progress indicator all live there.'
					},
					{
						num: 4,
						title: 'Publish & collect',
						body: 'Publish the page. Responses appear under <strong>Survey Forms → Survey List</strong>.',
						link: { url: `${adminUrl}admin.php?page=survey-form-block`, label: 'View Responses' }
					}
				]
			},
			{
				key: 'shortcode',
				label: 'Shortcode',
				icon: 'shortcode',
				steps: [
					{
						num: 1,
						title: 'Add the shortcode',
						body: 'Open any page or post, click <strong>+</strong> and search for <strong>Shortcode</strong>. Paste <code>[survey_form_block]</code> into the block.'
					},
					{
						num: 2,
						title: 'Build your questions',
						body: 'Use the <strong>General</strong> tab to add fields — text, email, rating, NPS, opinion scale, slider, dropdown and more — and to reorder them.'
					},
					{
						num: 3,
						title: 'Pick a look',
						body: 'Open the <strong>Design</strong> tab and choose a theme. Layout, input style, buttons, motion and the progress indicator all live there.'
					},
					{
						num: 4,
						title: 'Publish & collect',
						body: 'Publish the page. Responses appear under <strong>Survey Forms → Survey List</strong>.',
						link: { url: `${adminUrl}admin.php?page=survey-form-block`, label: 'View Responses' }
					},
					{
						num: 5,
						title: 'Optional: Add a survey title',
						body: 'If you want to give the survey a title, add a <strong>Heading</strong> block above the shortcode.'
					}
				]
			}
		]
	},
	changelogs,
	changelogsLimit: 6,
	changelogsReadMoreLabel: 'View More',
	proFeatures: [
		'7 premium themes: Glassmorphism, Bold Gradient, Midnight Dark, Elegant, Neumorphic, Sunset Warm, Ocean Cool',
		'Floating, Split and Full-Width survey layouts',
		'Question card designer — background or gradient, border, radius, shadow, padding and hover states',
		'Filled, Underline, Rounded and Floating Label input styles',
		'Focus colour, field background and placeholder colour controls',
		'Gradient, Soft and Minimal button styles with scale, glow and slide-fill hovers, hover colours and transition speed',
		'Slide, scale and reveal entrance animations, with their duration and stagger',
		'Gradient, Segmented, Circular and Step-Dot progress indicators, and progress colours and thickness',
		'Survey backdrop: gradient, image, readability overlay and glass blur',
		'Banner and full-replace success states with pop, scale and slide animations',
		'An icon on each question, from thirty',
		'Dashed, dotted and gradient section dividers'
	]
});



