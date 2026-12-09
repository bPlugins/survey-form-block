import { getBoxValue } from '../../bpl-tools/utils/functions';
import { getBorderCSS, getColorsCSS, getTypoCSS } from '../../bpl-tools/utils/getCSS';
import { getDesignCSS, TEXT_INPUTS } from './utils/designCSS';
import { withAttributeDefaults } from './utils/attributes';
import { applyGoogleFonts } from './utils/googleFonts';

// Before any survey CSS is built, in the editor and on the front end.
applyGoogleFonts();

const Style = ({ attributes: rawAttributes, id }) => {
	// A block saved before a style sub-key existed would otherwise hand undefined
	// to getBoxValue()/getBorderCSS() and throw, blanking the whole survey.
	const attributes = withAttributeDefaults(rawAttributes);
	const { fields, labelS, input, radioCheckLabelTypo, radioCheckLabelColor, button, form } = attributes;
	const { bgColor, padding, border, titleTypo, titleColor, titleAlign, titleMargin, descriptionTypo, descriptionColor, descriptionAlign, descriptionMargin, successMsgColor } = form;

	const mainWrapper = `#${id}`;
	const fieldArea = `${mainWrapper} .svbMainArea .fieldItem .fieldArea`;

	/**
	 * The form's own surface and heading colours predate the design system, and
	 * they are printed here with enough specificity to beat it - so a theme
	 * described as "deep slate dark mode" still rendered on the stock near-white
	 * panel with black headings.
	 *
	 * A theme may now supply the surface through custom properties, but only
	 * where the survey still carries the stock colour: anyone who picked their
	 * own background or heading colour keeps it, and a free theme defines none of
	 * these properties, so it falls through to exactly what it printed before.
	 *
	 * The defaults mirror block.json's `form` attribute.
	 */
	const STOCK = { bgColor: '#F9F9F991', titleColor: '#000', descriptionColor: '#000', btnBg: '#4527a4', btnColor: '#fff' };
	const themed = (value, stock, prop) => (value === stock ? `var(${prop}, ${value})` : value);

	// The submit button is the same story, with one extra wrinkle: its colours
	// arrive as a pair through getColorsCSS(), so the theme has to override them
	// afterwards rather than replace them inline. Only the stock pair gives way,
	// and only the Classic button variant needs it - the Pro stylesheet already
	// paints the Soft and Minimal variants from the accent.
	const stockButton = STOCK.btnBg === button?.colors?.bg && STOCK.btnColor === button?.colors?.color;
	const buttonTheme = stockButton
		? `background:var(--svb-accent, ${STOCK.btnBg});color:var(--svb-accent-contrast, ${STOCK.btnColor});`
		: '';

	// Historically only text/email/textarea/select were styled, which left the
	// number, phone, url and date fields with raw browser chrome. One list now
	// drives every text-like control.
	const inputSelectors = TEXT_INPUTS.map(sel => `${fieldArea} ${sel}`).join(', ');

	return <style dangerouslySetInnerHTML={{
		__html: `

		${getTypoCSS('', descriptionTypo)?.googleFontLink}
		${getTypoCSS('', titleTypo)?.googleFontLink}
		${getTypoCSS('', button?.Typo)?.googleFontLink}
		${getTypoCSS('', radioCheckLabelTypo)?.googleFontLink}
		${getTypoCSS('', input?.typo)?.googleFontLink}
		${getTypoCSS('', labelS?.typo)?.googleFontLink}

		${getTypoCSS(`${mainWrapper} .svbMainArea .descriptionArea .description`, descriptionTypo)?.styles}
		${getTypoCSS(`${mainWrapper} .svbMainArea .titleArea .title`, titleTypo)?.styles}
		${getTypoCSS(`${mainWrapper} .subBtn`, button?.typo)?.styles}
		${getTypoCSS(`${fieldArea} .field label`, radioCheckLabelTypo)?.styles}
		${getTypoCSS(inputSelectors, input?.typo)?.styles}
		${getTypoCSS(`${mainWrapper} .svbMainArea .fieldItem .labelArea .labelHelp label`, labelS?.typo)?.styles}

		${mainWrapper} form {
			padding:${getBoxValue(padding)};
			background-color:${themed(bgColor, STOCK.bgColor, '--svb-form-bg')};
			color:var(--svb-text, inherit);
			${getBorderCSS(border)};
		}

		${mainWrapper} .svbMainArea .titleArea .title {
			color:${themed(titleColor, STOCK.titleColor, '--svb-heading')};
			text-align:${titleAlign};
			margin:${getBoxValue(titleMargin)};
		}

		${mainWrapper} .svbMainArea .descriptionArea .description {
			color:${themed(descriptionColor, STOCK.descriptionColor, '--svb-muted')};
			text-align:${descriptionAlign};
			margin:${getBoxValue(descriptionMargin)};
		}

		${mainWrapper} .subBtn {
			${getColorsCSS(button.colors)};
			${buttonTheme}
			padding:${getBoxValue(button?.padding)};
		}

		${fieldArea} .field label {
			color:${radioCheckLabelColor};
		}

		${inputSelectors} {
			color:${input?.color};
			padding:${getBoxValue(input?.padding)};
			${getBorderCSS(input?.border)};
		}

		${mainWrapper} .svbMainArea .fieldItem .labelArea .labelHelp label {
			color:${labelS?.color};
		}

		${mainWrapper} .successArea .message {
			color:${successMsgColor};
		}

		${fields.map(({ column, labelPosition }, index) => {
			return `

			${mainWrapper} .labelPosition-${index} {
				flex-direction:${labelPosition};
			}

			${mainWrapper} .fieldArea-${index} {
				grid-template-columns: repeat(${column}, 1fr);
			}

			`;
		}).join(' ')}

		${getDesignCSS(attributes, id)}

	`}} />;
};

export default Style;
