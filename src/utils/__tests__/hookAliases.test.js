import { addFilter, applyFilters, removeAllFilters } from '@wordpress/hooks';

import { aliasHooks } from '../hookAliases';

describe('aliasHooks', () => {
	afterEach(() => {
		removeAllFilters('bpsvb.test.early');
		removeAllFilters('bpsvb.test.late');
		removeAllFilters('svb.test.early');
		removeAllFilters('svb.test.late');
	});

	it('copies callbacks added before and after it runs, once, even when installed twice', () => {
		addFilter('svb.test.early', 'third-party/early', value => value + 1);

		aliasHooks('svb.', 'bpsvb.');
		aliasHooks('svb.', 'bpsvb.');

		addFilter('svb.test.late', 'third-party/late', value => value + 10, 5);

		expect(applyFilters('bpsvb.test.early', 0)).toBe(1);
		expect(applyFilters('bpsvb.test.late', 0)).toBe(10);
	});

	it('leaves hooks outside the old prefix alone', () => {
		aliasHooks('svb.', 'bpsvb.');
		addFilter('other.test', 'third-party/other', value => value + 1);

		expect(applyFilters('bpsvb.test', 0)).toBe(0);
		removeAllFilters('other.test');
	});
});
