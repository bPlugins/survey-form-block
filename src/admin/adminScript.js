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
