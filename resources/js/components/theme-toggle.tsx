import { Moon, Sun } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useAppearance } from '@/hooks/use-appearance';
import { t } from '@/lib/i18n';

export function ThemeToggle() {
    const { appearance, updateAppearance } = useAppearance();
    const dark = appearance === 'dark' || (appearance === 'system' && typeof window !== 'undefined' && window.matchMedia('(prefers-color-scheme: dark)').matches);

    return (
        <Button variant="ghost" size="icon" className="size-8" onClick={() => updateAppearance(dark ? 'light' : 'dark')} aria-label={dark ? t('Light theme') : t('Dark theme')}>
            {dark ? <Sun className="size-4" /> : <Moon className="size-4" />}
        </Button>
    );
}
