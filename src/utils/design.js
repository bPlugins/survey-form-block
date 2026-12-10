/**
 * Survey Form Block - Design System
 *
 * Central definition of every visual preset used by the block: themes, layouts,
 * input styles, button variants, animations, progress indicators and success
 * states. Everything here is data only, so the editor UI, the editor preview and
 * the frontend renderer all stay in sync from a single source of truth.
 *
 * Backward compatibility: the `classic` value of every option reproduces the
 * pre-1.1 rendering exactly, and `defaultDesign` is built entirely out of those
 * classic values. Blocks saved before this release simply inherit it.
 */

import { __ } from '@wordpress/i18n';
import { applyFilters } from '@wordpress/hooks';

export const DEFAULT_GRADIENT = 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)';

/* -------------------------------------------------------------------------- */
/* Themes                                                                      */
/* -------------------------------------------------------------------------- */

/**
 * Each theme carries two payloads:
 *
 * - `vars`   CSS custom properties scoped to the block instance. They drive the
 *            structural styling (shadows, radii, focus rings, decorations) that
 *            has no dedicated control of its own.
 * - `apply`  Concrete values written into the *existing* block attributes when
 *            the theme is picked, so every colour stays editable afterwards in
 *            the panels users already know.
 */
export const THEMES = [
	{
		name: 'classic',
		label: __('Classic', 'survey-form-block'),
		swatch: { bg: '#f9f9f9', accent: '#4527a4', text: '#111111', border: '#000000' },
		description: __('The original Survey Form Block look.', 'survey-form-block'),
		vars: {},
		apply: {
			form: {
				bgColor: '#F9F9F991',
				padding: { top: '8px', right: '12px', bottom: '8px', left: '12px' },
				border: { width: '0px', style: 'solid', color: '#0575e6', side: 'all', radius: '5px' },
				titleColor: '#000',
				descriptionColor: '#000',
				successMsgColor: 'green'
			},
			labelS: { color: '#000' },
			input: {
				color: '#000',
				padding: { top: '8px', right: '12px', bottom: '8px', left: '12px' },
				border: { width: '0px', style: 'solid', color: '#0575e6', side: 'all', radius: '3px' }
			},
			radioCheckLabelColor: '#000',
			button: { colors: { color: '#fff', bg: '#4527a4' }, padding: { top: '11px', right: '0px', bottom: '11px', left: '0px' } },
			design: {
				layout: 'classic',
				inputStyle: 'classic',
				button: { variant: 'classic', radius: '', hoverEffect: 'none' },
				card: { enable: false },
				background: { enable: false }
			}
		}
	},
	{
		name: 'modern-minimal',
		label: __('Modern Minimal', 'survey-form-block'),
		swatch: { bg: '#ffffff', accent: '#2563eb', text: '#0f172a', border: '#e2e8f0' },
		description: __('Airy white surface, quiet borders, confident blue accent.', 'survey-form-block'),
		vars: {
			'--svb-accent': '#2563eb',
			'--svb-accent-alt': '#3b82f6',
			'--svb-accent-soft': 'rgba(37, 99, 235, 0.10)',
			'--svb-heading': '#0f172a',
			'--svb-muted': '#64748b',
			'--svb-divider': '#e2e8f0',
			'--svb-input-bg': '#ffffff',
			'--svb-input-focus': '#2563eb',
			'--svb-input-focus-ring': 'rgba(37, 99, 235, 0.18)',
			'--svb-placeholder': '#94a3b8',
			'--svb-card-bg': '#ffffff',
			'--svb-card-border-color': '#e2e8f0',
			'--svb-card-radius': '10px',
			'--svb-card-shadow': 'none',
			'--svb-card-hover-shadow': '0 6px 18px rgba(15, 23, 42, 0.06)',
			'--svb-form-shadow': 'none',
			'--svb-btn-shadow': 'none',
			'--svb-progress-track': '#e2e8f0'
		},
		apply: {
			form: {
				bgColor: '#ffffff',
				padding: { top: '28px', right: '28px', bottom: '28px', left: '28px' },
				border: { width: '1px', style: 'solid', color: '#e2e8f0', side: 'all', radius: '12px' },
				titleColor: '#0f172a',
				descriptionColor: '#64748b',
				successMsgColor: '#16a34a'
			},
			labelS: { color: '#0f172a' },
			input: {
				color: '#0f172a',
				padding: { top: '11px', right: '14px', bottom: '11px', left: '14px' },
				border: { width: '1px', style: 'solid', color: '#e2e8f0', side: 'all', radius: '8px' }
			},
			radioCheckLabelColor: '#334155',
			button: { colors: { color: '#ffffff', bg: '#2563eb' }, padding: { top: '13px', right: '26px', bottom: '13px', left: '26px' } },
			design: {
				layout: 'minimal',
				inputStyle: 'outlined',
				button: { variant: 'filled', radius: '8px', hoverEffect: 'none' },
				card: { enable: false },
				background: { enable: false }
			}
		}
	},
	{
		name: 'soft-card',
		label: __('Soft Card', 'survey-form-block'),
		swatch: { bg: '#f8fafc', accent: '#6366f1', text: '#1e293b', border: '#e9ecf5' },
		description: __('Every question sits on its own softly elevated card.', 'survey-form-block'),
		vars: {
			'--svb-accent': '#6366f1',
			'--svb-accent-alt': '#818cf8',
			'--svb-accent-soft': 'rgba(99, 102, 241, 0.10)',
			'--svb-heading': '#1e293b',
			'--svb-muted': '#64748b',
			'--svb-divider': '#e9ecf5',
			'--svb-input-bg': '#ffffff',
			'--svb-input-focus': '#6366f1',
			'--svb-input-focus-ring': 'rgba(99, 102, 241, 0.18)',
			'--svb-placeholder': '#a3aec2',
			'--svb-card-bg': '#ffffff',
			'--svb-card-border-color': '#eef1f8',
			'--svb-card-radius': '14px',
			'--svb-card-shadow': '0 2px 10px rgba(30, 41, 59, 0.06)',
			'--svb-card-hover-shadow': '0 10px 26px rgba(30, 41, 59, 0.10)',
			'--svb-form-shadow': '0 1px 2px rgba(30, 41, 59, 0.04)',
			'--svb-btn-shadow': '0 6px 16px rgba(99, 102, 241, 0.26)',
			'--svb-progress-track': '#e6e9f4'
		},
		apply: {
			form: {
				bgColor: '#f8fafc',
				padding: { top: '26px', right: '24px', bottom: '26px', left: '24px' },
				border: { width: '0px', style: 'solid', color: '#e9ecf5', side: 'all', radius: '18px' },
				titleColor: '#1e293b',
				descriptionColor: '#64748b',
				successMsgColor: '#0f9d58'
			},
			labelS: { color: '#1e293b' },
			input: {
				color: '#1e293b',
				padding: { top: '11px', right: '14px', bottom: '11px', left: '14px' },
				border: { width: '1px', style: 'solid', color: '#e4e8f2', side: 'all', radius: '10px' }
			},
			radioCheckLabelColor: '#475569',
			button: { colors: { color: '#ffffff', bg: '#6366f1' }, padding: { top: '14px', right: '28px', bottom: '14px', left: '28px' } },
			design: {
				layout: 'card',
				inputStyle: 'outlined',
				button: { variant: 'filled', radius: '10px', hoverEffect: 'lift' },
				card: { enable: true },
				background: { enable: false }
			}
		}
	},
	{
		name: 'clean-professional',
		label: __('Clean Professional', 'survey-form-block'),
		swatch: { bg: '#ffffff', accent: '#0f766e', text: '#111827', border: '#d8dee9' },
		description: __('Crisp business styling with a calm teal accent.', 'survey-form-block'),
		vars: {
			'--svb-accent': '#0f766e',
			'--svb-accent-alt': '#14b8a6',
			'--svb-accent-soft': 'rgba(15, 118, 110, 0.10)',
			'--svb-heading': '#111827',
			'--svb-muted': '#6b7280',
			'--svb-divider': '#e5e7eb',
			'--svb-input-bg': '#ffffff',
			'--svb-input-focus': '#0f766e',
			'--svb-input-focus-ring': 'rgba(15, 118, 110, 0.16)',
			'--svb-placeholder': '#9ca3af',
			'--svb-card-bg': '#ffffff',
			'--svb-card-border-color': '#e5e7eb',
			'--svb-card-radius': '6px',
			'--svb-card-shadow': 'none',
			'--svb-card-hover-shadow': 'none',
			'--svb-form-shadow': 'none',
			'--svb-btn-shadow': 'none',
			'--svb-progress-track': '#e5e7eb'
		},
		apply: {
			form: {
				bgColor: '#ffffff',
				padding: { top: '30px', right: '30px', bottom: '30px', left: '30px' },
				border: { width: '1px', style: 'solid', color: '#d8dee9', side: 'all', radius: '6px' },
				titleColor: '#111827',
				descriptionColor: '#6b7280',
				successMsgColor: '#0f766e'
			},
			labelS: { color: '#111827' },
			input: {
				color: '#111827',
				padding: { top: '10px', right: '13px', bottom: '10px', left: '13px' },
				border: { width: '1px', style: 'solid', color: '#cbd5e1', side: 'all', radius: '5px' }
			},
			radioCheckLabelColor: '#374151',
			button: { colors: { color: '#ffffff', bg: '#0f766e' }, padding: { top: '12px', right: '26px', bottom: '12px', left: '26px' } },
			design: {
				layout: 'classic',
				inputStyle: 'outlined',
				button: { variant: 'filled', radius: '5px', hoverEffect: 'none' },
				card: { enable: false },
				background: { enable: false }
			}
		}
	},

];

/**
 * Every theme this install can draw: the four above, plus any that Survey Form
 * Block Pro (a separate download) adds through the `bpsvb.design.themes` filter.
 *
 * @return {Array} Theme definitions.
 */
export const getThemes = () => applyFilters('bpsvb.design.themes', THEMES);

/* -------------------------------------------------------------------------- */
/* Option lists                                                                */
/* -------------------------------------------------------------------------- */

/**
 * The choices this plugin draws for each design setting.
 *
 * Read them through getOptions(): Survey Form Block Pro, a separate download,
 * adds its own choices - and the CSS that draws them - through the
 * `bpsvb.design.options` filter.
 */
const OPTIONS = {
	layouts: [
		{ value: 'classic', label: __('Classic', 'survey-form-block'), hint: __('Original stacked questions.', 'survey-form-block') },
		{ value: 'card', label: __('Card', 'survey-form-block'), hint: __('Each question in its own card.', 'survey-form-block') },
		{ value: 'minimal', label: __('Minimal', 'survey-form-block'), hint: __('Roomy spacing, hairline separators.', 'survey-form-block') }
	],

	inputStyles: [
		{ value: 'classic', label: __('Classic', 'survey-form-block') },
		{ value: 'outlined', label: __('Outlined', 'survey-form-block') }
	],

	buttonVariants: [
		{ value: 'classic', label: __('Classic', 'survey-form-block') },
		{ value: 'filled', label: __('Filled', 'survey-form-block') },
		{ value: 'outline', label: __('Outline', 'survey-form-block') }
	],

	buttonHovers: [
		{ value: 'none', label: __('None', 'survey-form-block') },
		{ value: 'lift', label: __('Lift', 'survey-form-block') }
	],

	animations: [
		{ value: 'none', label: __('None', 'survey-form-block') },
		{ value: 'fade', label: __('Fade In', 'survey-form-block') }
	],

	progressStyles: [
		{ value: 'linear', label: __('Linear', 'survey-form-block') }
	],

	successStyles: [
		{ value: 'inline', label: __('Inline', 'survey-form-block') },
		{ value: 'card', label: __('Card', 'survey-form-block') }
	],

	successAnimations: [
		{ value: 'none', label: __('None', 'survey-form-block') },
		{ value: 'fade', label: __('Fade', 'survey-form-block') }
	],

	dividerStyles: [
		{ value: 'solid', label: __('Solid', 'survey-form-block') },
		{ value: 'none', label: __('None', 'survey-form-block') }
	]
};

/**
 * The choices available for one design setting on this install.
 *
 * @param {string} key One of the OPTIONS keys, e.g. 'layouts'.
 * @return {Array} `{ value, label, hint? }` entries.
 */
export const getOptions = key => {
	const base = OPTIONS[key] || [];
	const list = applyFilters('bpsvb.design.options', base, key);

	return Array.isArray(list) ? list : base;
};

/**
 * A stored value if this install can draw it, otherwise the fallback.
 *
 * Plain validation: a survey can carry a value nothing here knows - saved by a
 * newer version, or by an add-on that is no longer active - and the renderer
 * should draw the closest thing it has rather than an unstyled form.
 *
 * @param {string} key      One of the OPTIONS keys.
 * @param {string} value    Stored value.
 * @param {string} fallback Value to use instead.
 * @return {string} A value this install draws.
 */
export const knownOption = (key, value, fallback) => (
	getOptions(key).some(option => option.value === value) ? value : fallback
);

export const BUTTON_WIDTHS = [
	{ value: 'full', label: __('Full', 'survey-form-block') },
	{ value: 'auto', label: __('Auto', 'survey-form-block') }
];

export const ALIGNMENTS = [
	{ value: 'left', label: __('Left', 'survey-form-block') },
	{ value: 'center', label: __('Center', 'survey-form-block') },
	{ value: 'right', label: __('Right', 'survey-form-block') }
];

export const PROGRESS_POSITIONS = [
	{ value: 'top', label: __('Top', 'survey-form-block') },
	{ value: 'bottom', label: __('Bottom', 'survey-form-block') }
];

export const REQUIRED_MARKS = [
	{ value: 'asterisk', label: __('Asterisk', 'survey-form-block') },
	{ value: 'badge', label: __('“Required” badge', 'survey-form-block') },
	{ value: 'none', label: __('Hidden', 'survey-form-block') }
];

/* -------------------------------------------------------------------------- */
/* Defaults & helpers                                                          */
/* -------------------------------------------------------------------------- */

/**
 * The design defaults deliberately mirror the pre-existing rendering so that a
 * survey created before this release is pixel-identical after upgrading.
 */
export const defaultDesign = {
	theme: 'classic',
	layout: 'classic',
	inputStyle: 'classic',
	maxWidth: '',
	gap: { desktop: '', tablet: '', mobile: '' },
	stackBreakpoint: 768,

	card: {
		enable: false,
		bgType: 'solid',
		bg: '',
		gradient: DEFAULT_GRADIENT,
		border: { width: '', style: 'solid', color: '', side: 'all', radius: '' },
		shadow: [],
		padding: { top: '', right: '', bottom: '', left: '' },
		hoverEffect: 'none'
	},

	input: {
		bg: '',
		radius: '',
		focusColor: '',
		focusRing: true,
		placeholderColor: '',
		accentColor: ''
	},

	button: {
		variant: 'classic',
		label: '',
		width: 'full',
		align: 'left',
		radius: '',
		gradient: DEFAULT_GRADIENT,
		hoverEffect: 'none',
		hoverColors: { color: '', bg: '' },
		transition: 250
	},

	background: {
		enable: false,
		type: 'solid',
		color: '',
		gradient: DEFAULT_GRADIENT,
		image: {},
		position: 'center center',
		size: 'cover',
		repeat: 'no-repeat',
		attachment: 'scroll',
		overlayColor: '',
		blur: 0
	},

	animation: { type: 'none', duration: 500, stagger: 60 },

	progress: {
		enable: false,
		style: 'linear',
		position: 'top',
		height: '6px',
		color: '',
		trackColor: '',
		gradient: DEFAULT_GRADIENT,
		showLabel: true
	},

	success: {
		style: 'inline',
		icon: 'check',
		animation: 'fade',
		title: '',
		iconColor: '',
		bg: '',
		duration: 2000
	},

	label: { requiredMark: 'asterisk', requiredText: 'Required', requiredColor: '', helpColor: '' },

	divider: { style: 'solid', color: '', thickness: '2px', headingColor: '', descriptionColor: '' }
};

/**
 * Merges a stored design object over the defaults, one level deep for the nested
 * sections. Older saved blocks may be missing whole sections (or individual keys
 * added by a later release), so every consumer goes through this.
 *
 * @param {Object} design Stored design attribute (may be partial or undefined).
 * @return {Object} A complete design object.
 */
export const getDesign = (design = {}) => {
	const merged = { ...defaultDesign, ...(design || {}) };

	Object.keys(defaultDesign).forEach(key => {
		const def = defaultDesign[key];

		if (def && 'object' === typeof def && !Array.isArray(def)) {
			merged[key] = { ...def, ...(design?.[key] || {}) };
		}
	});

	return merged;
};

/**
 * Builds the attribute payload for a one-click theme change. Only styling
 * attributes are touched - field data, typography, titles, help text and the
 * success message wording are all carried over untouched.
 *
 * @param {string} themeName Theme identifier.
 * @param {Object} attributes Current block attributes.
 * @return {Object} Partial attributes ready for `setAttributes`.
 */
export const applyTheme = (themeName, attributes) => {
	const theme = getThemes().find(t => t.name === themeName);

	// A theme without a payload has nothing to apply.
	if (!theme?.apply) {
		return {};
	}

	const { form = {}, labelS = {}, input = {}, button = {}, radioCheckLabelColor, design = {} } = theme.apply || {};
	const currentDesign = getDesign(attributes.design);

	const nextDesign = { ...currentDesign, ...design, theme: themeName };

	// Keep the nested design sections merged rather than replaced.
	Object.keys(design).forEach(key => {
		if (design[key] && 'object' === typeof design[key] && !Array.isArray(design[key])) {
			nextDesign[key] = { ...currentDesign[key], ...design[key] };
		}
	});

	return {
		form: { ...attributes.form, ...form },
		labelS: { ...attributes.labelS, ...labelS },
		input: { ...attributes.input, ...input },
		button: { ...attributes.button, ...button },
		radioCheckLabelColor: radioCheckLabelColor ?? attributes.radioCheckLabelColor,
		design: nextDesign
	};
};
