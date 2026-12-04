import { beforeEach, describe, expect, it } from 'vitest';
import { loadLocale, locale, msg, plural, t } from './i18n';

describe('t', () => {
    beforeEach(async () => {
        await loadLocale('en');
    });

    it('returns the key when there is no translation', () => {
        expect(t('A text nobody translated')).toBe('A text nobody translated');
    });

    it('replaces the longest placeholders first', () => {
        expect(t(':from–:to of :total', { from: 1, to: 10, total: 42 })).toBe('1–10 of 42');
    });

    it('leaves nothing behind for a missing value', () => {
        expect(t('Search :name…', { name: null })).toBe('Search …');
    });

    it('marks a text without translating it', () => {
        expect(msg('Pages')).toBe('Pages');
    });
});

describe('the catalogs', () => {
    it('translate the interface into Italian', async () => {
        await loadLocale('it');

        expect(locale()).toBe('it');
        expect(t('Add site')).toBe('Aggiungi sito');
        expect(t('Remove filter :name', { name: 'Paese' })).toBe('Rimuovi filtro Paese');
    });

    it('fall back to the English text for an unknown language', async () => {
        await loadLocale('xx');

        expect(t('Add site')).toBe('Add site');
    });
});

describe('plural', () => {
    it('picks the text for one or for many, with the count in the language', async () => {
        await loadLocale('en');

        expect(plural(1, ':count site', ':count sites')).toBe('1 site');
        expect(plural(1200, ':count site', ':count sites')).toBe('1,200 sites');
    });
});
