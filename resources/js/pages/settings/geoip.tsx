import { router, useForm } from '@inertiajs/react';
import { Download, Earth, Network } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { DateTime } from '@/components/date-time';
import { Field } from '@/components/field';
import { PasswordInput } from '@/components/password-input';
import { SettingsPage } from '@/components/settings-nav';
import { ToneBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardAction, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';

interface Props {
    geoip: { license_configured: boolean; license_from_environment: boolean; database_exists: boolean; database_updated_at: string | null };
    asn: { database_exists: boolean; database_updated_at: string | null };
}

function Status({ present, updatedAt }: { present: boolean; updatedAt: string | null }) {
    return present ? (
        <span className="flex flex-wrap items-center gap-2 text-sm">
            <ToneBadge tone="success">{t('installed')}</ToneBadge>
            {updatedAt && (
                <span className="text-muted-foreground">
                    {t('updated')} <DateTime value={updatedAt} relative />
                </span>
            )}
        </span>
    ) : (
        <ToneBadge tone="warning">{t('not installed')}</ToneBadge>
    );
}

export default function GeoIp({ geoip, asn }: Props) {
    const form = useForm({ geoip_maxmind_license_key: '' });
    const [busy, setBusy] = useState<'geoip' | 'asn' | null>(null);

    const save = (event: FormEvent) => {
        event.preventDefault();
        form.put('/settings/geoip', { preserveScroll: true, onSuccess: () => form.reset() });
    };

    const download = (which: 'geoip' | 'asn') =>
        router.post(which === 'geoip' ? '/settings/geoip/download' : '/settings/geoip/asn/download', {}, { preserveScroll: true, onStart: () => setBusy(which), onFinish: () => setBusy(null) });

    return (
        <SettingsPage title={t('Geolocation')} description={t('The databases that turn an IP address into a country and a network. Without them everything else keeps working.')}>
            <Card>
                <CardHeader>
                    <CardTitle className="flex items-center gap-2">
                        <Earth className="size-4 text-muted-foreground" />
                        {t('Countries')} · MaxMind GeoLite2
                    </CardTitle>
                    <CardDescription>
                        {t('Free, with a license key from a MaxMind account. Refreshed every Monday by the scheduler.')}{' '}
                        <a href="https://www.maxmind.com/en/geolite2/signup" target="_blank" rel="noopener noreferrer" className="underline underline-offset-4">
                            {t('Create an account')}
                        </a>
                    </CardDescription>
                    <CardAction>
                        <Status present={geoip.database_exists} updatedAt={geoip.database_updated_at} />
                    </CardAction>
                </CardHeader>
                <form onSubmit={save}>
                    <CardContent className="grid gap-4">
                        {geoip.license_from_environment ? (
                            <p className="text-sm text-muted-foreground">{t('The license key comes from GEOIP_MAXMIND_LICENSE_KEY in the environment.')}</p>
                        ) : (
                            <Field
                                label={t('License key')}
                                htmlFor="license"
                                error={form.errors.geoip_maxmind_license_key}
                                hint={geoip.license_configured ? t('A key is saved (hidden). Type a new one to replace it.') : t('Saved encrypted.')}
                            >
                                <PasswordInput
                                    id="license"
                                    autoComplete="off"
                                    value={form.data.geoip_maxmind_license_key}
                                    onChange={(event) => form.setData('geoip_maxmind_license_key', event.target.value)}
                                    placeholder={geoip.license_configured ? '••••••••••••' : ''}
                                />
                            </Field>
                        )}
                    </CardContent>
                    <CardFooter className="mt-4 flex-wrap justify-end gap-2 border-t">
                        {geoip.license_configured && !geoip.license_from_environment && (
                            <Button type="button" variant="ghost" className="text-destructive" onClick={() => router.put('/settings/geoip', { clear_geoip_license_key: 1 }, { preserveScroll: true })}>
                                {t('Remove the key')}
                            </Button>
                        )}
                        {!geoip.license_from_environment && (
                            <Button type="submit" variant="outline" disabled={form.processing || form.data.geoip_maxmind_license_key === ''}>
                                {t('Save the key')}
                            </Button>
                        )}
                        <Button type="button" onClick={() => download('geoip')} disabled={busy !== null || !(geoip.license_configured || geoip.license_from_environment)}>
                            {busy === 'geoip' ? <Spinner /> : <Download className="size-4" />}
                            {geoip.database_exists ? t('Update now') : t('Download')}
                        </Button>
                    </CardFooter>
                </form>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle className="flex items-center gap-2">
                        <Network className="size-4 text-muted-foreground" />
                        {t('Networks')} · DB-IP ASN Lite
                    </CardTitle>
                    <CardDescription>{t('Free, no key needed (Creative Commons Attribution). Refreshed on the 3rd of every month.')}</CardDescription>
                    <CardAction>
                        <Status present={asn.database_exists} updatedAt={asn.database_updated_at} />
                    </CardAction>
                </CardHeader>
                <CardFooter className="justify-end border-t">
                    <Button onClick={() => download('asn')} disabled={busy !== null}>
                        {busy === 'asn' ? <Spinner /> : <Download className="size-4" />}
                        {asn.database_exists ? t('Update now') : t('Download')}
                    </Button>
                </CardFooter>
            </Card>

            <p className="text-sm text-muted-foreground">
                {t('Visits recorded before a database was installed can be filled in with')} <code className="font-mono text-xs">php artisan analytics:enrich-geodata</code>.
            </p>
        </SettingsPage>
    );
}
