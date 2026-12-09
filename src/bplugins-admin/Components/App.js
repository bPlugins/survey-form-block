import { HashRouter as Router, Routes, Route, Navigate } from 'react-router-dom';
import { __ } from '@wordpress/i18n';

import Welcome from './Welcome';
import Demos from '../../../../bpl-tools/Admin/Demos';
import Pricing from '../../../../bpl-tools/Admin/Pricing';
import FeatureCompare from '../../../../bpl-tools/Admin/FeatureCompare';
import OurPlugins from '../../../../bpl-tools/Admin/OurPlugins';
import Settings from '../../../../bpl-tools/Admin/Settings';
import GoogleFontsSetting from './GoogleFontsSetting';

import Layout from './Layout';
import RemoteConsent from './RemoteConsent';
import { demoInfo, pricingInfo, settingsInfo, welcomeInfo, proRoutes } from '../utils/data';

const BPLUGINS_PRIVACY = 'https://bplugins.com/privacy-policy/';

const App = (props) => {
	const { isPremium, adminUrl } = props;

	// Screens added by Survey Form Block Pro, if it is installed. None otherwise.
	const extraRoutes = proRoutes(props);

	return (
		<Router>
			<Routes>
				<Route path="/" element={<Layout {...props} extraRoutes={extraRoutes} />}>
					<Route index element={<Welcome {...props} {...welcomeInfo(adminUrl)} />} />

					<Route path="welcome" element={<Welcome {...props} {...welcomeInfo(adminUrl)} />} />

					{/* Links only: each demo opens on bblockswp.com in a new tab, so this screen loads nothing remote. */}
					<Route path="demos" element={<Demos demoInfo={demoInfo} {...props} />} />

					{!isPremium && (
						<Route path="pricing" element={
							<RemoteConsent
								id="bplugins-api"
								title={__('Pricing', 'survey-form-block')}
								host="api.bplugins.com"
								purpose={__('Current Pro prices and plans are fetched from bPlugins.', 'survey-form-block')}
								privacy={BPLUGINS_PRIVACY}
							>
								<Pricing pricingInfo={pricingInfo(props)} options={{}} {...props} />
							</RemoteConsent>
						} />
					)}

					{!isPremium && (
						<Route path="feature-comparison" element={
							<RemoteConsent
								id="bplugins-api"
								title={__('Feature comparison', 'survey-form-block')}
								host="api.bplugins.com"
								purpose={__('The list of what is in each plan is fetched from bPlugins.', 'survey-form-block')}
								privacy={BPLUGINS_PRIVACY}
							>
								<FeatureCompare
									plans={['free', 'pro']}
									{...props}
									hero={{ description: __('See what the Pro version adds to Survey Form Block.', 'survey-form-block') }}
									ctaBanner={{ title: __('Want the Pro features?', 'survey-form-block') }}
								/>
							</RemoteConsent>
						} />
					)}

					{extraRoutes.map(({ path, element }) => <Route key={path} path={path} element={element} />)}

					<Route path="our-plugins" element={
						<RemoteConsent
							id="wordpress-org-api"
							title={__('Our plugins', 'survey-form-block')}
							host="api.wordpress.org"
							purpose={__('The list of other bPlugins plugins, with their icons, is fetched from the WordPress.org plugin directory.', 'survey-form-block')}
							privacy="https://wordpress.org/about/privacy/"
						>
							<OurPlugins {...props} />
						</RemoteConsent>
					} />

					<Route path="settings" element={<Settings {...props} {...settingsInfo}>
						{!props.googleFontsAlwaysOn && <GoogleFontsSetting {...props} />}
					</Settings>} />

					<Route path="*" element={<Navigate to="/welcome" replace />} />
				</Route>
			</Routes>
		</Router>
	);
};

export default App;
