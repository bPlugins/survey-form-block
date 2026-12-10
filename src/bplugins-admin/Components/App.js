import { HashRouter as Router, Routes, Route, Navigate } from 'react-router-dom';
import { __ } from '@wordpress/i18n';

import Welcome from './Welcome';
import Demos from '../../../../bpl-tools/Admin/Demos';
// The Base versions take the plan data from this plugin (productInfo) and
// make no request, so these screens contact no other site.
import PricingBase from '../../../../bpl-tools/Admin/Pricing/Base';
import FeatureCompareBase from '../../../../bpl-tools/Admin/FeatureCompare/Base';
import Settings from '../../../../bpl-tools/Admin/Settings';
import GoogleFontsSetting from './GoogleFontsSetting';

import Layout from './Layout';
import { demoInfo, pricingInfo, productInfo, settingsInfo, welcomeInfo, proRoutes } from '../utils/data';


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
						<Route path="pricing" element={<PricingBase pricingInfo={pricingInfo(props)} options={{}} product={productInfo()} {...props} />} />
					)}

					{!isPremium && (
						<Route path="feature-comparison" element={
							<FeatureCompareBase
								plans={['free', 'pro']}
								product={productInfo()}
								{...props}
								hero={{ description: __('See what the Pro version adds to Survey Form Block.', 'survey-form-block') }}
								ctaBanner={{ title: __('Want the Pro features?', 'survey-form-block') }}
							/>
						} />
					)}

					{extraRoutes.map(({ path, element }) => <Route key={path} path={path} element={element} />)}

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
