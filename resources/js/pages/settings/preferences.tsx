import { useForm } from '@inertiajs/react';
import { Monitor, Moon, Sun } from 'lucide-react';
import type { FormEvent } from 'react';
import { Field } from '@/components/field';
import { SettingsPage } from '@/components/settings-nav';
import { TimezoneSelect } from '@/components/timezone-select';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { useAppearance, type Appearance } from '@/hooks/use-appearance';
import { browserZone } from '@/lib/dates';
import { msg, t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

interface Props {
    locales: Record<string, string>;
    timezones: string[];
    locale: string;
    timezone: string;
}

const THEMES: Array<[Appearance, string, typeof Sun]> = [
    ['light', msg('Light'), Sun],
    ['dark', msg('Dark'), Moon],
    ['system', msg('System'), Monitor],
];

export default function Preferences({ locales, timezones, locale, timezone }: Props) {
    const form = useForm({ locale, timezone });
    const { appearance, updateAppearance } = useAppearance();
    const detected = browserZone();

    const submit = (event: FormEvent) => {
        event.preventDefault();
        // The language changes the whole interface: a full reload picks up the new translations.
        form.put('/settings/preferences', { preserveScroll: true, onSuccess: () => form.data.locale !== locale && window.location.reload() });
    };

    return (
        <SettingsPage title={t('Preferences')} description={t('Your language, your time zone and how IndieStats looks.')}>
            <form onSubmit={submit}>
                <Card>
                    <CardHeader>
                        <CardTitle>{t('Language and time zone')}</CardTitle>
                        <CardDescription>{t('Days start at midnight in your time zone: ranges, charts and exports follow it.')}</CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-5 sm:grid-cols-2">
                        <Field label={t('Language')} htmlFor="locale" error={form.errors.locale}>
                            <Select value={form.data.locale} onValueChange={(value) => form.setData('locale', value)}>
                                <SelectTrigger id="locale" className="w-full">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {Object.entries(locales).map(([code, name]) => (
                                        <SelectItem key={code} value={code}>
                                            {name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </Field>
                        <Field
                            label={t('Time zone')}
                            htmlFor="timezone"
                            error={form.errors.timezone}
                            hint={
                                detected !== form.data.timezone ? (
                                    <button type="button" className="underline underline-offset-4" onClick={() => form.setData('timezone', detected)}>
                                        {t('Use the one of this browser: :zone', { zone: detected.replaceAll('_', ' ') })}
                                    </button>
                                ) : undefined
                            }
                        >
                            <TimezoneSelect id="timezone" value={form.data.timezone} onChange={(value) => form.setData('timezone', value)} zones={timezones} />
                        </Field>
                    </CardContent>
                    <CardFooter className="justify-end border-t">
                        <Button type="submit" disabled={form.processing || !form.isDirty}>
                            {form.processing && <Spinner />}
                            {t('Save')}
                        </Button>
                    </CardFooter>
                </Card>
            </form>

            <Card>
                <CardHeader>
                    <CardTitle>{t('Theme')}</CardTitle>
                    <CardDescription>{t('Kept in this browser.')}</CardDescription>
                </CardHeader>
                <CardContent className="grid grid-cols-3 gap-3">
                    {THEMES.map(([value, label, Icon]) => (
                        <button
                            key={value}
                            type="button"
                            onClick={() => updateAppearance(value)}
                            aria-pressed={appearance === value}
                            className={cn('flex flex-col items-center gap-2 rounded-lg border p-4 text-sm hover:bg-accent', appearance === value && 'border-foreground/30 bg-accent font-medium')}
                        >
                            <Icon className="size-5" />
                            {t(label)}
                        </button>
                    ))}
                </CardContent>
            </Card>
        </SettingsPage>
    );
}
