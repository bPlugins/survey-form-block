import { safeStyleAttributes, isSafeCssValue, cssColor, cssLength, cssNumber, cssOneOf, cssEasing } from '../cssSafe';

describe('safeStyleAttributes', () => {
	const attributes = {
		form: {
			title: 'Your "views"; please',
			titleColor: '#000;}body{display:none',
			titleAlign: 'left',
			bgColor: 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)'
		},
		input: { color: 'red;background:url(https://tracker.example/x.png)', padding: { top: '8px' } },
		design: { button: { radius: '4px}' }, card: { bg: '/* x */' } },
		fields: [{ column: 2, labelPosition: 'row' }]
	};
	const safe = safeStyleAttributes(attributes);

	it('clears values that could leave their declaration', () => {
		expect(safe.form.titleColor).toBe('');
		expect(safe.input.color).toBe('');
		expect(safe.design.button.radius).toBe('');
		expect(safe.design.card.bg).toBe('');
	});

	it('keeps ordinary style values and numbers', () => {
		expect(safe.form.titleAlign).toBe('left');
		expect(safe.form.bgColor).toBe('linear-gradient(135deg, #667eea 0%, #764ba2 100%)');
		expect(safe.input.padding.top).toBe('8px');
		expect(safe.fields[0]).toEqual({ column: 2, labelPosition: 'row' });
	});

	it('returns a copy and leaves the original attributes alone', () => {
		expect(attributes.form.titleColor).toBe('#000;}body{display:none');
		expect(attributes.form.title).toBe('Your "views"; please');
	});

	it('handles missing attributes', () => {
		expect(safeStyleAttributes(undefined)).toEqual({});
		expect(safeStyleAttributes(null)).toEqual({});
	});
});

describe('value checks', () => {
	it('isSafeCssValue rejects break-outs and over-long strings', () => {
		expect(isSafeCssValue('12px')).toBe(true);
		expect(isSafeCssValue('a</style>')).toBe(false);
		expect(isSafeCssValue('expression(alert(1))')).toBe(false);
		expect(isSafeCssValue('x'.repeat(301))).toBe(false);
	});

	it('cssColor accepts colours only', () => {
		expect(cssColor('#abc')).toBe('#abc');
		expect(cssColor('rgba(0, 0, 0, .5)')).toBe('rgba(0, 0, 0, .5)');
		expect(cssColor('var(--svb-accent)')).toBe('var(--svb-accent)');
		expect(cssColor('red;x:y')).toBe('');
	});

	it('cssLength, cssNumber, cssOneOf and cssEasing keep to their forms', () => {
		expect(cssLength('1.5rem')).toBe('1.5rem');
		expect(cssLength('12px}', 'auto')).toBe('auto');
		expect(cssNumber('x', 1, 1, 12)).toBe(1);
		expect(cssNumber(40, 1, 1, 12)).toBe(12);
		expect(cssOneOf('evil', ['row', 'column'], 'column')).toBe('column');
		expect(cssEasing('ease;}')).toBe('ease');
	});
});
