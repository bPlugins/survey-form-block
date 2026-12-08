import { Outlet, Link, useLocation } from 'react-router-dom';

import Header from '../../../../bpl-tools/Admin/Header';
import { demoInfo } from '../utils/data';

const navigation = [
	{ name: 'Welcome', href: '/welcome' },
	{ name: 'Demos', href: '/demos' },
	{ name: 'Pricing', href: '/pricing' },
	{ name: 'Feature Comparison', href: '/feature-comparison' }
];

const Layout = (props) => {
	const { isPremium, extraRoutes = [] } = props;
	const location = useLocation();

	// Screens added by Survey Form Block Pro go before Settings, which stays last.
	const items = [
		...navigation,
		...extraRoutes.map(({ path, name }) => ({ name, href: `/${path}` })),
		{ name: 'Settings', href: '/settings' }
	];

	return (
		<div className="bPlDashboard">
			<Header {...props}>
				<nav className="bPlDashboardNav">
					{items
						// Nothing to show until demos are published; the route
						// stays reachable so a direct link still works.
						?.filter(item => item.href !== '/demos' || demoInfo.demos.length > 0)
						// Upgrade paths are noise once Pro is installed.
						?.filter(item => !isPremium || !['/purchase', '/pricing', '/feature-comparison'].includes(item.href))
						?.map((item, index) => (
							<Link
								key={index}
								to={item.href}
								className={`navLink ${location.pathname === item.href ? 'active' : ''}`}
							>
								{item.name}
							</Link>
						))}
				</nav>
			</Header>

			<main className="bPlDashboardMain">
				<Outlet />
			</main>
		</div>
	);
};

export default Layout;
