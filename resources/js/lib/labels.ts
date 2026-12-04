import { msg, t } from '@/lib/i18n';

const SOURCES: Record<string, string> = {
    google: 'Google',
    bing: 'Bing',
    duckduckgo: 'DuckDuckGo',
    yahoo: 'Yahoo',
    facebook: 'Facebook',
    instagram: 'Instagram',
    linkedin: 'LinkedIn',
    twitter: 'X (Twitter)',
    reddit: 'Reddit',
    youtube: 'YouTube',
    baidu: 'Baidu',
    yandex: 'Yandex',
    ecosia: 'Ecosia',
    brave: 'Brave Search',
    startpage: 'Startpage',
    pinterest: 'Pinterest',
    tiktok: 'TikTok',
};

const DEVICES: Record<string, string> = {
    desktop: msg('Desktop'),
    mobile: msg('Mobile'),
    tablet: msg('Tablet'),
};

/** A traffic source as people call it: "Google", "Direct / none", or the referring host. */
export function sourceLabel(source: unknown): string {
    const value = String(source ?? '');
    if (value === '' || value === 'direct') {
        return t('Direct / none');
    }
    if (value === 'other') {
        return t('Other');
    }

    return SOURCES[value] ?? value;
}

export function deviceLabel(device: unknown): string {
    const value = String(device ?? '');

    return DEVICES[value] ? t(DEVICES[value]) : value;
}

/** A language tag (it-IT) in the viewer's language: "Italian (Italy)". */
export function languageLabel(tag: unknown, locale: string): string {
    const value = String(tag ?? '');
    try {
        const name = new Intl.DisplayNames([locale], { type: 'language' }).of(value);

        return name && name !== value ? `${name} · ${value}` : value;
    } catch {
        return value;
    }
}
