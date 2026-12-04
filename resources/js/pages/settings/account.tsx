import { router, useForm, usePage } from '@inertiajs/react';
import { Fingerprint, Trash2 } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { Confirm } from '@/components/confirm';
import { DateTime } from '@/components/date-time';
import { Field } from '@/components/field';
import { SettingsPage } from '@/components/settings-nav';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { roleName } from '@/lib/roles';

interface Identity {
    id: number;
    provider: string;
    email: string | null;
    last_login_at: string | null;
}

export default function Account({ identities }: { identities: Identity[] }) {
    const { auth } = usePage().props;
    const user = auth.user!;
    const form = useForm({ name: user.name, email: user.email });
    const [removing, setRemoving] = useState<Identity | null>(null);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put('/settings/account', { preserveScroll: true });
    };

    return (
        <SettingsPage title={t('Account')} description={t('Who you are in IndieStats, and the accounts you sign in with.')}>
            <form onSubmit={submit}>
                <Card>
                    <CardHeader>
                        <CardTitle>{t('Profile')}</CardTitle>
                        <CardDescription>{t('Your role: :role.', { role: roleName(user.role) })}</CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-5 sm:grid-cols-2">
                        <Field label={t('Name')} htmlFor="name" error={form.errors.name}>
                            <Input id="name" autoComplete="name" required value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} />
                        </Field>
                        <Field label={t('Email')} htmlFor="email" error={form.errors.email}>
                            <Input id="email" type="email" autoComplete="email" required value={form.data.email} onChange={(event) => form.setData('email', event.target.value)} />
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
                    <CardTitle>{t('Single sign-on')}</CardTitle>
                    <CardDescription>{t('The accounts at your organisation’s providers you have signed in with.')}</CardDescription>
                </CardHeader>
                <CardContent>
                    {identities.length === 0 ? (
                        <p className="text-sm text-muted-foreground">{t('You have not signed in through a provider yet.')}</p>
                    ) : (
                        <ul className="divide-y rounded-lg border">
                            {identities.map((identity) => (
                                <li key={identity.id} className="flex items-center gap-3 px-4 py-3 text-sm">
                                    <Fingerprint className="size-4 text-muted-foreground" />
                                    <div className="min-w-0 flex-1">
                                        <div className="font-medium">{identity.provider}</div>
                                        <div className="truncate text-xs text-muted-foreground">
                                            {identity.email ?? '—'} · {t('last sign-in')} <DateTime value={identity.last_login_at} relative />
                                        </div>
                                    </div>
                                    <Button variant="ghost" size="icon-sm" onClick={() => setRemoving(identity)} aria-label={t('Remove')}>
                                        <Trash2 className="text-muted-foreground" />
                                    </Button>
                                </li>
                            ))}
                        </ul>
                    )}
                </CardContent>
            </Card>

            <Confirm
                open={removing !== null}
                onOpenChange={(open) => !open && setRemoving(null)}
                title={t('Remove the sign-in with :name?', { name: removing?.provider ?? '' })}
                description={t('The next sign-in through it finds your account by email again.')}
                confirmLabel={t('Remove')}
                onConfirm={() => removing && router.delete(`/settings/account/sign-ins/${removing.id}`, { preserveScroll: true, onFinish: () => setRemoving(null) })}
            />
        </SettingsPage>
    );
}
