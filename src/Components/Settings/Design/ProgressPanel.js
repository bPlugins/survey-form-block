/**
 * Completion progress indicator.
 *
 * Presentation only - it visualises how many questions already hold an answer.
 * No pagination or multi-step logic is introduced.
 */

import { __ } from '@wordpress/i18n';
import { PanelBody, ToggleControl } from '@wordpress/components';

import { getOptions, PROGRESS_POSITIONS } from '../../../utils/design';
import { OptionGrid, PremiumNote, ProSlot } from './Shared';
import { BtnGroup } from '../../../../../bpl-tools/Components';

const ProgressPreview = ({ type }) => (
	<span className={`svbProgPreview svbPp-${type}`}><i /><i /><i /></span>
);

const ProgressPanel = ({ design, setSection }) => {
	const { progress } = design;

	return (
		<PanelBody className="bPlPanelBody svbDesignPanel" title={__('Progress Indicator', 'survey-form-block')} initialOpen={false}>
			<ToggleControl
				label={__('Show completion progress', 'survey-form-block')}
				help={__('Reflects how many questions have been answered.', 'survey-form-block')}
				checked={Boolean(progress.enable)}
				onChange={val => setSection('progress', { enable: val })}
			/>

			{progress.enable && <>
				<OptionGrid
					label={__('Style', 'survey-form-block')}
					options={getOptions('progressStyles').map(p => ({ ...p, preview: <ProgressPreview type={p.value} /> }))}
					value={progress.style}
					onChange={val => setSection('progress', { style: val })}
					columns="three"
				/>

				<BtnGroup
					className="mt15"
					label={__('Position', 'survey-form-block')}
					value={progress.position || 'top'}
					options={PROGRESS_POSITIONS}
					onChange={val => setSection('progress', { position: val || 'top' })}
				/>

				<ToggleControl
					className="mt10"
					label={__('Show counter', 'survey-form-block')}
					checked={false !== progress.showLabel}
					onChange={val => setSection('progress', { showLabel: val })}
				/>

				<ProSlot name="progressColours" design={design} setSection={setSection} />
			</>}

			<PremiumNote>
				{__('Gradient, Segmented, Circular and Step Dots progress styles, and the progress colours and thickness, are available in the Premium version.', 'survey-form-block')}
			</PremiumNote>
		</PanelBody>
	);
};

export default ProgressPanel;
