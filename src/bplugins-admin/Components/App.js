import { HashRouter as Router, Routes, Route, Navigate } from 'react-router-dom';
import { __ } from '@wordpress/i18n';

import Welcome from '../../../../bpl-tools/Admin/Welcome';
import Demos from '../../../../bpl-tools/Admin/Demos';
import Pricing from '../../../../bpl-tools/Admin/Pricing';
import FeatureCompare from '../../../../bpl-tools/Admin/FeatureCompare';
import OurPlugins from '../../../../bpl-tools/Admin/OurPlugins';
import Settings from '../../../../bpl-tools/Admin/Settings';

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

					<Route path="demos" element={
						<RemoteConsent
							id="demos"
							title={__('Live demos', 'survey-form-block')}
							host="bblockswp.com"
							purpose={__('The demos are real surveys on a demo site run by bPlugins, shown here in a frame.', 'survey-form-block')}
							privacy={BPLUGINS_PRIVACY}
						>
							<Demos demoInfo={demoInfo} {...props} />
						</RemoteConsent>
					} />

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
								<FeatureCompare plans={['free', 'pro']} {...props} />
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

					<Route path="settings" element={<Settings {...props} {...settingsInfo} />} />

					<Route path="*" element={<Navigate to="/welcome" replace />} />
				</Route>
			</Routes>
		</Router>
	);
};

export default App;
