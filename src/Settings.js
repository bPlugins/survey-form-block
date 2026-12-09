import { useState } from 'react';
import { __ } from '@wordpress/i18n';
import { InspectorControls } from '@wordpress/block-editor';
import { PanelBody, TabPanel, SelectControl, __experimentalBoxControl as BoxControl, TextControl, PanelRow, TextareaControl, RangeControl, ToggleControl } from '@wordpress/components';

import { produce } from 'immer';

// Settings Components
import { ColorControl, ColorsControl, Label, SortableControl, Typography } from '../../bpl-tools/Components';
import { BorderControl } from '../../bpl-tools/Components/Deprecated';
import { ProCard } from './utils/premiumUI';

import { tabController } from '../../bpl-tools/utils/functions';
import { fieldTypeOpt, generalStyleTabs, titleAlignOpt } from './utils/options';
import { getDesign } from './utils/design';

import Text from './Components/Settings/Fields/Text';
import TextArea from './Components/Settings/Fields/TextArea';
import MultipleInput from './Components/Settings/Fields/MultipleInput';
import Date from './Components/Settings/Fields/Date';

// Design tab panels
import ThemePanel from './Components/Settings/Design/ThemePanel';
import LayoutPanel from './Components/Settings/Design/LayoutPanel';
import InputStylePanel from './Components/Settings/Design/InputStylePanel';
import ButtonPanel from './Components/Settings/Design/ButtonPanel';
import EffectsPanel from './Components/Settings/Design/EffectsPanel';
import ProgressPanel from './Components/Settings/Design/ProgressPanel';
import SuccessPanel from './Components/Settings/Design/SuccessPanel';
import DetailsPanel from './Components/Settings/Design/DetailsPanel';
import { PremiumNote, PremiumOnlyPanel, ProSlot } from './Components/Settings/Design/Shared';

import { emUnit, pxUnit } from '../../bpl-tools/utils/options';

/**
 * The scale fields store plain numbers, but a cleared input hands back an empty
 * string and an older survey may not carry the key at all.
 */
const toNumber = (value, fallback) => {
	const n = Number(value);

	return Number.isFinite(n) ? n : fallback;
};

const numberOr = (value, fallback) => (
	undefined === value || null === value || '' === value ? fallback : toNumber(value, fallback)
);

const Settings = ({ updateObject, attributes, setAttributes, activeIndex, addField, updateFields, formData, setFormData, hasPro = false }) => {
	const { form, fields, labelS, input, radioCheckLabelTypo, radioCheckLabelColor, button } = attributes;
	const { bgColor, padding, border, title, description, descriptionTypo, descriptionColor, descriptionMargin, descriptionAlign, titleTypo, titleColor, titleMargin, titleAlign, successMsg, successMsgColor } = form;

	const [device, setDevice] = useState('desktop');

	const design = getDesign(attributes.design);

	/** Patch top-level design keys. */
	const setDesign = patch => setAttributes({ design: { ...design, ...patch } });

	/** Patch a nested design section without dropping its siblings. */
	const setSection = (section, patch) => setAttributes({
		design: { ...design, [section]: { ...design[section], ...patch } }
	});

	const designProps = { design, setDesign, setSection };

	// Child Field Add
	const addChildField = (index) => {
		const addFieldOption = produce(fields, draft => {
			draft[index].options.splice(fields[activeIndex].options.length, 0, { value: `Test-${fields[activeIndex].options.length + 1}` });
		});
		setAttributes({ fields: addFieldOption });
	};

	//Duplicate Child Field
	const onDuplicateChildField = (index, childIndex) => {
		const newShowField = produce(fields, draft => {
			draft[index].options.splice(childIndex + 1, 0, { ...draft[index].options[childIndex] });
		});
		setAttributes({ fields: newShowField });
	};

	//Remove Child Field
	const onRemoveChildField = (index, childIndex) => {
		const removeChildField = produce(fields, draft => {
			draft[index].options.splice(childIndex, 1);
		});
		setAttributes({ fields: removeChildField });
	};

	// single Item get in Item
	const { type, column, options, label } = fields[activeIndex] || {};
	const myFields = fields[activeIndex] || {};

	const fieldProps = {
		index: activeIndex,
		...myFields,
		updateFields
	};

	return <>
		<InspectorControls>
			<TabPanel className='bPlTabPanel svTabPanel' activeClass='activeTab' tabs={generalStyleTabs} onSelect={tabController}>{tab => <>
				{'general' === tab.name && <>
					<PanelBody className='bPlPanelBody svPanelBody fieldItem' title={__('Form', 'survey-form-block')} initialOpen={false}>
						<TextControl label={__('Title', 'survey-form-block')} value={title} onChange={(val) => updateObject('form', 'title', val)} />

						<TextareaControl label={__('Description', 'survey-form-block')} value={description} onChange={(val) => updateObject('form', 'description', val)} />

						<TextControl label={__('Success message', 'survey-form-block')} value={successMsg} onChange={(val) => updateObject('form', 'successMsg', val)} />

					</PanelBody>

					<PanelBody className='bPlPanelBody svPanelBody fieldItem' title={__('Fields', 'survey-form-block')} initialOpen={true}>

						{(() => {
							switch (type) {
								case 'text':
								case 'email':
								case 'number':
								case 'phone':
								case 'url':
								case 'star_rating':
								case 'opinion_scale':
								case 'nps':
								case 'range_slider':
								case 'toggle':
								case 'rsvp':
								case 'section':
									return <Text {...fieldProps} />;
								case 'paragraph':
									return <TextArea {...fieldProps} />;
								case 'checkbox':
								case 'radio':
								case 'select':
									return <MultipleInput column={column} options={options} addChildField={addChildField} onDuplicateChildField={onDuplicateChildField} onRemoveChildField={onRemoveChildField} {...fieldProps} />;
								case 'date':
									return <Date {...fieldProps} />;
								default:
									return <Text {...fieldProps} />;
							}
						})()}

						<p className='svbControlHelp'>
							{__('Marking a question required flags it in the form. Change how that flag looks - asterisk, badge or hidden - and its wording under Design → Labels & Dividers.', 'survey-form-block')}
						</p>

						{'star_rating' === type && <div className='svbFieldScale'>
							<RangeControl
								label={__('Number of stars', 'survey-form-block')}
								value={Number(myFields.maxStars) || 5}
								min={3}
								max={10}
								onChange={(val) => updateFields(activeIndex, 'maxStars', Number(val) || 5)}
							/>
						</div>}

						{'range_slider' === type && <div className='svbFieldScale'>
							<div className='svbScaleRow'>
								<TextControl
									type='number'
									label={__('Minimum', 'survey-form-block')}
									value={numberOr(myFields.min, 0)}
									onChange={(val) => updateFields(activeIndex, 'min', toNumber(val, 0))}
								/>

								<TextControl
									type='number'
									label={__('Maximum', 'survey-form-block')}
									value={numberOr(myFields.max, 100)}
									onChange={(val) => updateFields(activeIndex, 'max', toNumber(val, 100))}
								/>

								<TextControl
									type='number'
									min={1}
									label={__('Step', 'survey-form-block')}
									value={numberOr(myFields.step, 1)}
									onChange={(val) => updateFields(activeIndex, 'step', Math.max(1, toNumber(val, 1)))}
								/>
							</div>

							<RangeControl
								label={__('Starting value', 'survey-form-block')}
								value={numberOr(myFields.value, Math.round((numberOr(myFields.min, 0) + numberOr(myFields.max, 100)) / 2))}
								min={numberOr(myFields.min, 0)}
								max={numberOr(myFields.max, 100)}
								step={Math.max(1, numberOr(myFields.step, 1))}
								onChange={(val) => updateFields(activeIndex, 'value', Number(val))}
							/>
						</div>}

						{'number' === type && <div className='svbFieldScale'>
							<div className='svbScaleRow'>
								<TextControl
									type='number'
									label={__('Minimum', 'survey-form-block')}
									value={myFields.min ?? ''}
									onChange={(val) => updateFields(activeIndex, 'min', '' === val ? '' : Number(val))}
								/>

								<TextControl
									type='number'
									label={__('Maximum', 'survey-form-block')}
									value={myFields.max ?? ''}
									onChange={(val) => updateFields(activeIndex, 'max', '' === val ? '' : Number(val))}
								/>

								<TextControl
									type='number'
									label={__('Step', 'survey-form-block')}
									value={myFields.step ?? ''}
									onChange={(val) => updateFields(activeIndex, 'step', '' === val ? '' : Number(val))}
								/>
							</div>

							<p className='svbScaleHelp'>{__('Leave blank for no limit.', 'survey-form-block')}</p>
						</div>}

						{'toggle' === type && <div className='svbToggleLabels'>
							<TextControl
								label={__('Label when on', 'survey-form-block')}
								value={myFields.onLabel ?? 'Yes'}
								placeholder='Yes'
								help={__('Stored with the response, so it reads as words rather than true/false.', 'survey-form-block')}
								onChange={(val) => updateFields(activeIndex, 'onLabel', val)}
							/>

							<TextControl
								label={__('Label when off', 'survey-form-block')}
								value={myFields.offLabel ?? 'No'}
								placeholder='No'
								onChange={(val) => updateFields(activeIndex, 'offLabel', val)}
							/>
						</div>}

						{'rsvp' === type && <div className='svbRsvpSettings'>
							<ToggleControl
								label={__('Offer a "Maybe" answer', 'survey-form-block')}
								checked={false !== myFields.showMaybe}
								onChange={(val) => updateFields(activeIndex, 'showMaybe', val)}
							/>

							<div className='svbScaleRow'>
								<TextControl
									label={__('"Going" label', 'survey-form-block')}
									value={myFields.goingLabel ?? ''}
									placeholder={__('Going', 'survey-form-block')}
									onChange={(val) => updateFields(activeIndex, 'goingLabel', val)}
								/>

								<TextControl
									label={__('"Not going" label', 'survey-form-block')}
									value={myFields.notGoingLabel ?? ''}
									placeholder={__('Not going', 'survey-form-block')}
									onChange={(val) => updateFields(activeIndex, 'notGoingLabel', val)}
								/>

								{false !== myFields.showMaybe && <TextControl
									label={__('"Maybe" label', 'survey-form-block')}
									value={myFields.maybeLabel ?? ''}
									placeholder={__('Maybe', 'survey-form-block')}
									onChange={(val) => updateFields(activeIndex, 'maybeLabel', val)}
								/>}
							</div>

							<p className='svbControlHelp'>
								{__('Renaming an answer changes only what visitors read. Every response stores the same three values either way, so a rename or a translation never splits the tally or orphans past answers.', 'survey-form-block')}
							</p>

							<ToggleControl
								label={__('Ask how many guests are coming', 'survey-form-block')}
								checked={false !== myFields.askGuests}
								help={__('Appears only once someone picks Going, and is stored as its own column so it can be totalled.', 'survey-form-block')}
								onChange={(val) => updateFields(activeIndex, 'askGuests', val)}
							/>

							{false !== myFields.askGuests && <>
								<TextControl
									label={__('Guest question', 'survey-form-block')}
									value={myFields.guestLabel ?? ''}
									placeholder={__('How many extra guests?', 'survey-form-block')}
									onChange={(val) => updateFields(activeIndex, 'guestLabel', val)}
								/>

								<RangeControl
									label={__('Most guests one person can bring', 'survey-form-block')}
									value={Number(myFields.maxGuests ?? 10)}
									min={1}
									max={20}
									onChange={(val) => updateFields(activeIndex, 'maxGuests', Number(val) || 1)}
								/>
							</>}

							<ProSlot name="rsvpCapacity" field={myFields} index={activeIndex} updateFields={updateFields} />

							<PremiumNote>
								{__('Capacity limits, a waiting list and the attendee list are available in the Premium version.', 'survey-form-block')}
							</PremiumNote>
						</div>}

						{myFields.type && <SelectControl label={__('Select Field Type', 'survey-form-block')} options={[{ label: 'Select', value: '' }, ...fieldTypeOpt]} value={myFields.type} onChange={(val) => {
							updateFields(activeIndex, 'type', val);
							setFormData({ ...formData, [label]: val === 'checkbox' ? [] : '' });
						}} />}

						{myFields.type && <ProSlot name="questionIcon" field={myFields} index={activeIndex} updateFields={updateFields} />}

						{myFields.type && <PremiumNote>
							{__('An icon on each question, from thirty to choose from, is available in the Premium version.', 'survey-form-block')}
						</PremiumNote>}

						<button type='button' onClick={addField} className='addField'>{__('Add New Field', 'survey-form-block')}</button>
					</PanelBody>

					<PanelBody className='bPlPanelBody svPanelBody fieldItem' title={__('Sortable', 'survey-form-block')} initialOpen={false}>

						<SortableControl label={__('', 'survey-form-block')} value={fields} property='label' onChange={val => setAttributes({ fields: val })} />
					</PanelBody>
				</>}

				{'design' === tab.name && <>
					<ThemePanel attributes={attributes} setAttributes={setAttributes} {...designProps} />
					<LayoutPanel {...designProps} device={device} setDevice={setDevice} />
					<PremiumOnlyPanel
						slot="questionCard"
						title={__('Question Card', 'survey-form-block')}
						description={__('Design the container of every question - background or gradient, border, padding, shadow and a hover effect - in the Premium version.', 'survey-form-block')}
						{...designProps}
					/>
					<InputStylePanel {...designProps} />
					<ButtonPanel {...designProps} />
					<ProgressPanel {...designProps} />
					<EffectsPanel {...designProps} />
					<PremiumOnlyPanel
						slot="backdrop"
						title={__('Survey Backdrop', 'survey-form-block')}
						description={__('Frame the survey with a colour, gradient or photo backdrop, a readability overlay and a frosted-glass blur in the Premium version.', 'survey-form-block')}
						{...designProps}
					/>
					<SuccessPanel {...designProps} form={form} updateObject={updateObject} />
					<DetailsPanel {...designProps} />

					<PanelBody className='bPlPanelBody'>
						<ProCard
							pro={{
								badge: __('Recommended', 'survey-form-block'),
								title: __('Survey Form Block Pro', 'survey-form-block'),
								description: __('More designs and settings are available in the Pro version.', 'survey-form-block'),
								button: __('See Pro plans', 'survey-form-block'),
							}}
							support={{
								title: __('Need help?', 'survey-form-block'),
								description: __('If something is not working, contact us and we will help.', 'survey-form-block'),
								button: __('Get Support', 'survey-form-block'),
							}}
						/>
					</PanelBody>
				</>}

				{'style' === tab.name && <>
					<PanelBody className='bPlPanelBody' title={__('Form', 'survey-form-block')} initialOpen={false}>
						<ColorControl label={__('Background Color', 'survey-form-block')} className="mb10" value={bgColor} onChange={val => updateObject('form', 'bgColor', val)} />

						<BoxControl label={__('Padding', 'survey-form-block')} values={padding} onChange={val => updateObject('form', 'padding', val)} resetValues={{ top: '8px', right: '12px', bottom: '8px', left: '12px' }} units={[pxUnit(3), emUnit(2)]} />

						<BorderControl className='' label={__('Border', 'survey-form-block')} value={border}
							onChange={(val) => updateObject('form', 'border', val)} />

						<ColorControl label={__('Success message color', 'survey-form-block')} className="mb10" value={successMsgColor} onChange={val => updateObject('form', 'successMsgColor', val)} />
					</PanelBody>

					<PanelBody className='bPlPanelBody' title={__('Title', 'survey-form-block')} initialOpen={false}>
						<Typography className='mt10' label={__('Typography', 'survey-form-block')} value={titleTypo} onChange={val => updateObject('form', 'titleTypo', val)} produce={produce} />

						<ColorControl className="mb10" label={__('Color', 'survey-form-block')} value={titleColor} onChange={val => updateObject('form', 'titleColor', val)} />

						<BoxControl label={__('Margin', 'survey-form-block')} values={titleMargin} onChange={val => updateObject('form', 'titleMargin', val)} resetValues={{ top: '20px', right: '0px', bottom: '20px', left: '0px' }} units={[pxUnit(3), emUnit(2)]} />

						<PanelRow>
							<Label> {__('Align', 'survey-form-block')}</Label>
							<SelectControl className='' value={titleAlign} options={titleAlignOpt} onChange={(val) => updateObject('form', 'titleAlign', val)} />
						</PanelRow>
					</PanelBody>

					<PanelBody className='bPlPanelBody' title={__('Description', 'survey-form-block')} initialOpen={false}>
						<Typography className='mt10' label={__('Typography', 'survey-form-block')} value={descriptionTypo} onChange={val => updateObject('form', 'descriptionTypo', val)} produce={produce} />

						<ColorControl className="mb10" label={__('Color', 'survey-form-block')} value={descriptionColor} onChange={val => updateObject('form', 'descriptionColor', val)} />

						<BoxControl label={__('Margin', 'survey-form-block')} values={descriptionMargin} onChange={val => updateObject('form', 'descriptionMargin', val)} resetValues={{ top: '20px', right: '0px', bottom: '20px', left: '0px' }} units={[pxUnit(3), emUnit(2)]} />

						<PanelRow>
							<Label> {__('Align', 'survey-form-block')}</Label>
							<SelectControl className='' value={descriptionAlign} options={titleAlignOpt} onChange={(val) => updateObject('form', 'descriptionAlign', val)} />
						</PanelRow>
					</PanelBody>

					<PanelBody className='bPlPanelBody' title={__('Label', 'survey-form-block')} initialOpen={false}>
						<Typography className='mt10' label={__('Typography', 'survey-form-block')} value={labelS?.typo} onChange={val => updateObject('labelS', 'typo', val)} produce={produce} />

						<ColorControl label={__('Color', 'survey-form-block')} value={labelS?.color} onChange={val => updateObject('labelS', 'color', val)} />
					</PanelBody>

					<PanelBody className='bPlPanelBody' title={__('Input', 'survey-form-block')} initialOpen={false}>
						<Typography className='mt10' label={__('Typography', 'survey-form-block')} value={input?.typo} onChange={val => updateObject('input', 'typo', val)} produce={produce} />

						<ColorControl className="mb10" label={__('Color', 'survey-form-block')} value={input?.color} onChange={val => updateObject('input', 'color', val)} />

						<BoxControl label={__('Padding', 'survey-form-block')} values={input?.padding} onChange={val => updateObject('input', 'padding', val)} resetValues={{ top: '8px', right: '12px', bottom: '8px', left: '12px' }} units={[pxUnit(3), emUnit(2)]} />

						<BorderControl className='' label={__('Border', 'survey-form-block')} value={input?.border} onChange={(val) => updateObject('input', 'border', val)} />
					</PanelBody>

					<PanelBody className='bPlPanelBody' title={__('Radio and checkbox label', 'survey-form-block')} initialOpen={false}>
						<Typography className='mt10' label={__('Typography', 'survey-form-block')} value={radioCheckLabelTypo} onChange={val => setAttributes({ radioCheckLabelTypo: val })} produce={produce} />

						<ColorControl label={__('Color', 'survey-form-block')} value={radioCheckLabelColor} onChange={val => setAttributes({ radioCheckLabelColor: val })} />
					</PanelBody>

					<PanelBody className='bPlPanelBody' title={__('Button', 'survey-form-block')} initialOpen={false}>
						<Typography className='mt10' label={__('Typography', 'survey-form-block')} value={button?.typo} onChange={val => updateObject('button', 'typo', val)} produce={produce} />

						<ColorsControl className='mb10' label={__(' Colors', 'survey-form-block')} value={button?.colors} onChange={val => updateObject('button', 'colors', val)} />

						<BoxControl label={__('Padding', 'survey-form-block')} values={button?.padding} onChange={val => updateObject('button', 'padding', val)} resetValues={{ top: '11px', right: 0, bottom: '11px', left: 0 }} units={[pxUnit(3), emUnit(2)]} />
					</PanelBody>
				</>}
			</>}</TabPanel>
		</InspectorControls>

	</>;
};

export default Settings;
