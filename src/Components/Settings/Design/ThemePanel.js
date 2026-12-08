/**
 * One-click theme presets.
 *
 * Picking a theme writes its palette into the *existing* style attributes
 * (`form`, `input`, `button`, `labelS`, `radioCheckLabelColor`) so every colour
 * stays adjustable in the Style tab afterwards. Content - titles, descriptions,
 * fields, help text, the success message, typography families and sizes - is
 * never touched.
 */

import { __ } from '@wordpress/i18n';
import { PanelBody, Notice } from '@wordpress/components';

import { getThemes, applyTheme } from '../../../utils/design';
import { PremiumNote } from './Shared';

const ThemeSwatch = ({ swatch }) => (
	<span className="svbThemeSwatch" style={{ background: swatch.bg, borderColor: swatch.border }}>
		<span className="svbThemeSwatchLine" style={{ background: swatch.text }} />
		<span className="svbThemeSwatchLine short" style={{ background: swatch.text, opacity: .45 }} />
		<span className="svbThemeSwatchBtn" style={{ background: swatch.accent }} />
	</span>
);

const ThemePanel = ({ attributes, setAttributes, design }) => (
	<PanelBody className="bPlPanelBody svbDesignPanel" title={__('Theme Presets', 'survey-form-block')} initialOpen={true}>
		<div className="svbThemeGrid">
			{getThemes().map(theme => {
				const active = design.theme === theme.name;

				return (
					<button
						key={theme.name}
						type="button"
						className={`svbThemeCard ${active ? 'isActive' : ''}`}
						onClick={() => setAttributes(applyTheme(theme.name, attributes))}
						title={theme.description}
						aria-pressed={active}
					>
						<ThemeSwatch swatch={theme.swatch} />
						<span className="svbThemeName">{theme.label}</span>
					</button>
				);
			})}
		</div>

		<Notice status="info" isDismissible={false} className="svbInlineNotice">
			{__('Applying a theme updates colours, borders and button styles. Your questions, wording and typography stay exactly as they are.', 'survey-form-block')}
		</Notice>

		<PremiumNote>
			{__('Seven more themes - Glassmorphism, Bold Gradient, Midnight Dark, Elegant, Neumorphic, Sunset Warm and Ocean Cool - are available in the Premium version.', 'survey-form-block')}
		</PremiumNote>
	</PanelBody>
);

export default ThemePanel;
