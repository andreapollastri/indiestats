import { beforeEach, describe, expect, it } from 'vitest';
import { change, formatCompact, formatDuration, formatNumber, formatPercent } from './format';
import { loadLocale } from './i18n';

describe('numbers', () => {
    beforeEach(async () => {
        await loadLocale('en');
    });

    it('groups the digits of four-digit numbers in every language', async () => {
        expect(formatNumber(2701)).toBe('2,701');

        await loadLocale('it');
        expect(formatNumber(2701)).toBe('2.701');

        await loadLocale('es');
        expect(formatNumber(2701)).toBe('2.701');
    });

    it('shows a dash for a missing value', () => {
        expect(formatNumber(null)).toBe('—');
        expect(formatPercent(undefined)).toBe('—');
        expect(formatDuration(null)).toBe('—');
    });

    it('shortens only large numbers', () => {
        expect(formatCompact(9999)).toBe('9,999');
        expect(formatCompact(12500)).toBe('12.5K');
    });

    it('writes a percentage of 100', () => {
        expect(formatPercent(2.36)).toBe('2.4%');
    });
});

describe('formatDuration', () => {
    beforeEach(async () => {
        await loadLocale('en');
    });

    it('uses seconds, minutes and hours as they fit', () => {
        expect(formatDuration(45)).toBe('45s');
        expect(formatDuration(91)).toBe('1m 31s');
        expect(formatDuration(120)).toBe('2m');
        expect(formatDuration(7500)).toBe('2h 5m');
    });
});

describe('change', () => {
    it('is the change in percent from the period before', () => {
        expect(change(150, 100)).toBe(50);
        expect(change(75, 100)).toBe(-25);
    });

    it('is null when there is nothing to compare with', () => {
        expect(change(10, 0)).toBeNull();
        expect(change(10, null)).toBeNull();
        expect(change(undefined, 10)).toBeNull();
    });
});
