import { useCallback, useEffect, useState } from 'react';

export type Appearance = 'light' | 'dark' | 'system';

const KEY = 'appearance';

function read(): Appearance {
    try {
        const saved = localStorage.getItem(KEY);

        return saved === 'light' || saved === 'dark' ? saved : 'system';
    } catch {
        return 'system';
    }
}

function apply(appearance: Appearance): void {
    const dark = appearance === 'dark' || (appearance === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
    document.documentElement.classList.toggle('dark', dark);
    document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
}

export function initializeTheme(): void {
    apply(read());
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => apply(read()));
}

export function useAppearance() {
    const [appearance, setAppearance] = useState<Appearance>(read);

    useEffect(() => {
        const sync = () => setAppearance(read());
        window.addEventListener('appearance-change', sync);

        return () => window.removeEventListener('appearance-change', sync);
    }, []);

    const update = useCallback((next: Appearance) => {
        try {
            localStorage.setItem(KEY, next);
        } catch {
            // Private mode: the choice lasts for this page only.
        }
        apply(next);
        setAppearance(next);
        window.dispatchEvent(new Event('appearance-change'));
    }, []);

    return { appearance, updateAppearance: update } as const;
}
