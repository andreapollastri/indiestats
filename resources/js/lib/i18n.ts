/**
 * Translations come from the same JSON files PHP uses (`lang/{locale}.json` for the framework,
 * `lang/extensions/{locale}.json` for IndieStats): the key is the English text.
 */
type Dictionary = Record<string, string>;

const core = import.meta.glob<{ default: Dictionary }>('../../../lang/*.json');
const app = import.meta.glob<{ default: Dictionary }>('../../../lang/extensions/*.json');

let dictionary: Dictionary = {};
let current = 'en';

export async function loadLocale(locale: string): Promise<void> {
    const load = async (loaders: typeof core, path: string): Promise<Dictionary> => {
        const loader = loaders[path];

        return loader ? (await loader()).default : {};
    };

    const [framework, own] = await Promise.all([load(core, `../../../lang/${locale}.json`), load(app, `../../../lang/extensions/${locale}.json`)]);
    dictionary = { ...framework, ...own };
    current = locale;
}

export function locale(): string {
    return current;
}

export function t(key: string, replace: Record<string, string | number | null | undefined> = {}): string {
    let text = dictionary[key] ?? key;

    // Longest names first, as Laravel does: `:to` must not eat the start of `:total`.
    for (const [name, value] of Object.entries(replace).sort(([a], [b]) => b.length - a.length)) {
        text = text.replaceAll(`:${name}`, String(value ?? ''));
    }

    return text;
}

/**
 * Marks a text that is translated later, where it is used (`t(label)`), so that the check for
 * missing translations finds it.
 */
export const msg = (key: string): string => key;

/**
 * One text or the other depending on a count: `plural(n, ':count site', ':count sites')`. Both are
 * keys of their own, so every language can phrase both.
 */
export function plural(count: number, one: string, other: string, replace: Record<string, string | number | null | undefined> = {}): string {
    return t(count === 1 ? one : other, { count: new Intl.NumberFormat(current).format(count), ...replace });
}
