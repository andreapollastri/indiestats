import { describe, expect, it } from 'vitest';
import { FILTER_BY_KEY, FILTERS, periodQuery, toSearch } from './analytics';

describe('periodQuery', () => {
    it('keeps the dates only for a custom period', () => {
        expect(periodQuery({ range: '30d', from: '2026-01-01', to: '2026-01-31' })).toEqual({ range: '30d' });
        expect(periodQuery({ range: 'custom', from: '2026-01-01', to: '2026-01-31' })).toEqual({ range: 'custom', from: '2026-01-01', to: '2026-01-31' });
    });

    it('adds the filters and the extras that have a value', () => {
        expect(periodQuery({ range: '7d' }, { filter_source: 'google', filter_device: '' }, { tab: 'geo', page: undefined })).toEqual({
            range: '7d',
            filter_source: 'google',
            tab: 'geo',
        });
    });

    it('becomes a query string', () => {
        expect(toSearch(periodQuery({ range: '7d' }, { filter_page_title: 'Home & shop' }))).toBe('range=7d&filter_page_title=Home+%26+shop');
    });
});

describe('the filters', () => {
    it('are the 21 the server reads', () => {
        expect(FILTERS).toHaveLength(21);
        expect(new Set(FILTERS.map((filter) => filter.param)).size).toBe(21);
        expect(FILTER_BY_KEY.search.param).toBe('filter_q');
    });
});
