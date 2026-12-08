import { __ } from '@wordpress/i18n';
import { PanelBody, ToggleControl, __experimentalUnitControl as UnitControl } from '@wordpress/components';

import { getOptions } from '../../../utils/design';
import { OptionGrid, PremiumNote, ProSlot } from './Shared';

const InputPreview = ({ type }) => (
	<span className={`svbInputPreview svbIp-${type}`}><i /></span>
);

const InputStylePanel = ({ design, setDesign, setSection }) => {
	const { input } = design;
	const options = getOptions('inputStyles').map(o => ({ ...o, preview: <InputPreview type={o.value} /> }));

	return (
		<PanelBody className="bPlPanelBody svbDesignPanel" title={__('Input Style', 'survey-form-block')} initialOpen={false}>
			<OptionGrid
				label={__('Field Appearance', 'survey-form-block')}
				options={options}
				value={design.inputStyle}
				onChange={val => setDesign({ inputStyle: val })}
				columns="three"
			/>

			<UnitControl
				className="mt15"
				label={__('Corner Radius', 'survey-form-block')}
				value={input.radius || ''}
				onChange={val => setSection('input', { radius: val })}
				placeholder={__('Inherit', 'survey-form-block')}
				units={[{ value: 'px', label: 'px' }, { value: 'em', label: 'em' }, { value: '%', label: '%' }]}
			/>

			<ToggleControl
				className="mt10"
				label={__('Visible Focus Ring', 'survey-form-block')}
				help={__('Keeps keyboard navigation obvious. Recommended.', 'survey-form-block')}
				checked={false !== input.focusRing}
				onChange={val => setSection('input', { focusRing: val })}
			/>

			<ProSlot name="inputStyle" design={design} setSection={setSection} />

			<PremiumNote>
				{__('Filled, Underline, Rounded and Floating Label fields, and field background, focus and placeholder colours, are available in the Premium version.', 'survey-form-block')}
			</PremiumNote>
		</PanelBody>
	);
};

export default InputStylePanel;
