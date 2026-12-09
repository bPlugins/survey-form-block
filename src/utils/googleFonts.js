import { setGoogleFonts } from '../../../bpl-tools/utils/googleFonts';

/**
 * Google Fonts follow the administrator's "Load Google Fonts" setting (Demo &
 * Help > Settings), which is off by default. The PHP prints
 * window.bpsvbGoogleFonts = true before the editor and view scripts only while
 * it is on (Survey Form Block Pro: always), and, while it is off, the
 * setting's address for administrators, which the Typography note links to.
 *
 * Every script bundles its own copy of bpl-tools, so each script that builds
 * survey CSS calls this; src/Style.js does, for the editor and the front end.
 */
export const applyGoogleFonts = () => setGoogleFonts({
	enabled: true === window.bpsvbGoogleFonts,
	settingsUrl: 'string' === typeof window.bpsvbGoogleFontsUrl ? window.bpsvbGoogleFontsUrl : ''
});
