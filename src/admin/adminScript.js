// First: hooks under the old names reach the new ones (utils/legacyHooks.js).
import '../utils/legacyHooks';
import { createRoot } from 'react-dom/client';

import './admin.scss';
import Screen from './Components/Screen';

document.addEventListener('DOMContentLoaded', () => {
	const ele = document.querySelector('#svbAdminContainer');

	if (!ele) {
		return;
	}

	createRoot(ele).render(<Screen />);
});
