import { __ } from '@wordpress/i18n';
import { PanelBody, Notice } from '@wordpress/components';

import { getOptions } from '../../../utils/design';
import { OptionGrid, PremiumNote, ProSlot } from './Shared';

const EffectsPanel = ({ design, setSection }) => {
	const { animation } = design;

	return (
		<PanelBody className="bPlPanelBody svbDesignPanel" title={__('Effects & Motion', 'survey-form-block')} initialOpen={false}>
			<OptionGrid
				label={__('Question Entrance', 'survey-form-block')}
				options={getOptions('animations')}
				value={animation.type}
				onChange={val => setSection('animation', { type: val })}
				columns="three"
			/>

			{'none' !== animation.type && <ProSlot name="animationTiming" design={design} setSection={setSection} />}

			<Notice status="info" isDismissible={false} className="svbInlineNotice">
				{__('Animations are automatically disabled for visitors who prefer reduced motion.', 'survey-form-block')}
			</Notice>

			<PremiumNote>
				{__('Slide Up, Slide Left, Scale In and Reveal entrances, and their duration and stagger, are available in the Premium version.', 'survey-form-block')}
			</PremiumNote>
		</PanelBody>
	);
};

export default EffectsPanel;
