/**
 * Survey Form Block Pro detection.
 *
 * Survey Form Block Pro is a separate download. When it is installed and
 * active it loads its own script, which reports itself
 * through the `svb.pro.active` filter and supplies the Pro designs through
 * the other `svb.*` filters. This plugin holds no licence check: the answer
 * here only decides whether the block settings advertise Pro, and which saved
 * Pro-only choices fall back to their free equivalent when Pro is not there
 * to draw them.
 */

import { applyFilters } from '@wordpress/hooks';

/* global svbPricingUrl */

export const hasPro = () => Boolean(applyFilters('svb.pro.active', false));

export const PRICING_URL = 'https://bplugins.com/products/survey-form-block';

export const getPricingUrl = () => {
	try {
		if ('undefined' !== typeof svbPricingUrl && svbPricingUrl) {
			return svbPricingUrl;
		}
	} catch (e) {
		// Fall through to the public product page.
	}

	return window?.svbPricingUrl || PRICING_URL;
};

export const PRO_FEATURES = [
	'7 extra premium themes (Glass, Dark, Gradient…)',
	'Floating, Split & Full-Width layouts',
	'Question card designer with hover states',
	'Filled, Underline, Rounded & Floating inputs',
	'Gradient / Soft / Minimal button system',
	'Slide, scale and reveal entrance animations'
];
