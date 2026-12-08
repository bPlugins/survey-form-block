import { __ } from '@wordpress/i18n';
import { PanelBody, TextControl, __experimentalUnitControl as UnitControl } from '@wordpress/components';

import { getOptions, BUTTON_WIDTHS, ALIGNMENTS } from '../../../utils/design';
import { OptionGrid, PremiumNote, ProSlot } from './Shared';
import { BtnGroup } from '../../../../../bpl-tools/Components';

const ButtonPreview = ({ type }) => (
	<span className={`svbBtnPreview svbBp-${type}`}>Aa</span>
);

const ButtonPanel = ({ design, setSection }) => {
	const { button } = design;

	return (
		<PanelBody className="bPlPanelBody svbDesignPanel" title={__('Submit Button', 'survey-form-block')} initialOpen={false}>
			<TextControl
				label={__('Button Label', 'survey-form-block')}
				value={button.label || ''}
				placeholder={__('Submit', 'survey-form-block')}
				onChange={val => setSection('button', { label: val })}
			/>

			<OptionGrid
				label={__('Style', 'survey-form-block')}
				options={getOptions('buttonVariants').map(v => ({ ...v, preview: <ButtonPreview type={v.value} /> }))}
				value={button.variant}
				onChange={val => setSection('button', { variant: val })}
				columns="three"
			/>

			<ProSlot name="buttonStyle" design={design} setSection={setSection} />

			<BtnGroup
				className="mt15"
				label={__('Width', 'survey-form-block')}
				value={button.width || 'full'}
				options={BUTTON_WIDTHS}
				onChange={val => setSection('button', { width: val || 'full' })}
			/>

			{'auto' === button.width && (
				<BtnGroup
					className="mt10"
					label={__('Align', 'survey-form-block')}
					value={button.align || 'left'}
					options={ALIGNMENTS}
					onChange={val => setSection('button', { align: val || 'left' })}
				/>
			)}

			<UnitControl
				className="mt15"
				label={__('Corner Radius', 'survey-form-block')}
				value={button.radius || ''}
				onChange={val => setSection('button', { radius: val })}
				placeholder={__('Inherit', 'survey-form-block')}
				units={[{ value: 'px', label: 'px' }, { value: 'em', label: 'em' }, { value: '%', label: '%' }]}
			/>

			<OptionGrid
				label={__('Hover Effect', 'survey-form-block')}
				options={getOptions('buttonHovers')}
				value={button.hoverEffect || 'none'}
				onChange={val => setSection('button', { hoverEffect: val })}
				columns="three"
			/>

			<ProSlot name="buttonHover" design={design} setSection={setSection} />

			<PremiumNote>
				{__('Gradient, Soft and Minimal buttons, Scale, Glow and Slide Fill hover effects, hover colours and the transition speed are available in the Premium version.', 'survey-form-block')}
			</PremiumNote>
		</PanelBody>
	);
};

export default ButtonPanel;
