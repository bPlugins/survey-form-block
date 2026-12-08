/**
 * Shared building blocks for the Design inspector tab.
 *
 * Every control here does what it says: the pickers list only the choices this
 * install can draw. Where Survey Form Block Pro (a separate download) offers
 * more, the panel says so in one line of text - the same note the other
 * bPlugins blocks use - and Pro, when it is installed, adds its own choices and
 * controls through filters instead.
 */

import { PanelRow } from '@wordpress/components';

import { Label } from '../../../../../bpl-tools/Components';
import { PremiumOnlyPanel as BasePremiumOnlyPanel } from '../../../utils/premiumUI';

/**
 * A visual picker over a list of choices.
 *
 * @param {Object}   props
 * @param {string}   props.label    Control label.
 * @param {Array}    props.options  `{ value, label, hint?, preview? }`.
 * @param {string}   props.value    Selected value.
 * @param {Function} props.onChange Called with the new value.
 * @param {string}   props.columns  Grid density: 'two' | 'three'.
 * @param {string}   props.help     Optional help text under the grid.
 */
export const OptionGrid = ({ label, options, value, onChange, columns = 'two', help }) => (
	<div className="svbOptionGridWrap">
		{label && <Label className="mb5">{label}</Label>}

		<div className={`svbOptionGrid svbCols-${columns}`}>
			{options.map(option => {
				const active = value === option.value;

				return (
					<button
						key={option.value}
						type="button"
						className={`svbOption ${active ? 'isActive' : ''}`}
						title={option.hint || option.label}
						aria-pressed={active}
						onClick={() => onChange(option.value)}
					>
						{option.preview && <span className="svbOptionPreview">{option.preview}</span>}
						<span className="svbOptionLabel">{option.label}</span>
					</button>
				);
			})}
		</div>

		{help && <p className="svbControlHelp">{help}</p>}
	</div>
);

/*
 * The premium notes, Pro slots and Pro-only panels are the shared ones in
 * src/utils/premiumUI.js. Design panels carry the extra svbDesignPanel class.
 */
export { PremiumNote, ProSlot } from '../../../utils/premiumUI';

export const PremiumOnlyPanel = props => <BasePremiumOnlyPanel className="bPlPanelBody svbDesignPanel" {...props} />;

/** A labelled row used by the simple select-style controls. */
export const Row = ({ label, children, className = '' }) => (
	<PanelRow className={`svbSettingRow ${className}`}>
		<Label>{label}</Label>
		{children}
	</PanelRow>
);
