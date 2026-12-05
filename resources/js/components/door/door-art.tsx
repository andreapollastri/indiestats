import { t } from '@/lib/i18n';
import art from './door-art.svg?raw';

/**
 * The other half of the door, from 1024px: an abstract composition in IndieStats' colours, its motto and what it is.
 */
export function DoorArt() {
    return (
        <aside className="door-art" aria-hidden="true">
            <div className="door-figure" dangerouslySetInnerHTML={{ __html: art }} />
            <div className="door-copy">
                <p className="door-eyebrow">{t('Privacy-friendly analytics')}</p>
                <h2 className="door-motto">
                    {t('Visits,')} <span>{t('not visitors.')}</span>
                </h2>
                <p className="door-caption">{t('Pages, sources and goals — no cookies, no profiles, on your own server.')}</p>
            </div>
        </aside>
    );
}
