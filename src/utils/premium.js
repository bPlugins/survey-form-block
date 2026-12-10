/**
 * Survey Form Block Pro detection.
 *
 * Survey Form Block Pro is a separate download. When it is installed and
 * active it loads its own scripts, which report themselves through the
 * `bpsvb.pro.active` filter and add the Pro choices and controls through the
 * other `bpsvb.*` filters. This plugin holds no licence check and draws no Pro
 * control: the answer here only decides whether the block settings carry the
 * one-line "available in the Premium version" notes.
 *
 * The same file, with its own namespace, is in every bPlugins block that has a
 * Pro version. See ./premiumUI.js for the parts of the block settings it drives.
 */

import { applyFilters } from '@wordpress/hooks';

/** Prefix of this plugin's filters: `bpsvb.pro.active`, `bpsvb.editor.<slot>`, ... */
export const NS = 'bpsvb';

export const hasPro = () => Boolean(applyFilters(`${NS}.pro.active`, false));

export const PRICING_URL = 'https://bplugins.com/products/survey-form-block';

/**
 * Where the Pro plans are: the dashboard's Pricing tab, printed by PHP as
 * bpsvbPricingUrl (svbPricingUrl before 1.4.2), or the public product page.
 *
 * @return {string} URL.
 */
export const getPricingUrl = () => window?.bpsvbPricingUrl || window?.svbPricingUrl || PRICING_URL;
