import { __, sprintf } from '@wordpress/i18n';

import '../../../../bpl-tools/Admin/Welcome/style.scss';
import Overview from '../../../../bpl-tools/Admin/Welcome/Overview';
import GettingStarted from '../../../../bpl-tools/Admin/Welcome/GettingStarted';
import Changelog from '../../../../bpl-tools/Admin/Welcome/Changelog';
import Info from '../../../../bpl-tools/Admin/Welcome/Info';

import { ProBanner } from '../../utils/premiumAdmin';

/**
 * The Welcome screen: bpl-tools' Welcome page, put together from its parts
 * (each imported from its own module), with this plugin's own Pro panel.
 * Same props as bpl-tools/Admin/Welcome.
 */
const Welcome = (props) => {
	const { isPremium, gettingStarted, pages, changelogsLimit, changelogsReadMoreLabel, name, proFeatures, media } = props;
	const hasTabs = gettingStarted?.tabs?.length > 0;

	return <div className='bPlDashboardWelcome'>
		<div className={`heroRow ${hasTabs ? '' : 'singleCol'}`}>
			<Overview {...props} />

			{hasTabs && <GettingStarted {...gettingStarted} pages={pages} />}
		</div>

		<div className='contentRow'>
			<Changelog {...props} limit={changelogsLimit} loadMoreLabel={changelogsReadMoreLabel} />

			{!isPremium ?
				<ProBanner
					title={sprintf(
						/* translators: %s: the plugin name. */
						__('Get more with %s Pro', 'survey-form-block'),
						name
					)}
					buttonLabel={__('View Pricing Plan', 'survey-form-block')}
					imageAlt={sprintf(
						/* translators: %s: the plugin name. */
						__('%s Pro features', 'survey-form-block'),
						name
					)}
					proFeatures={proFeatures}
					media={media}
				/> :
				<Info {...props} />}
		</div>

		{!isPremium && <Info {...props} />}
	</div>;
};

export default Welcome;
