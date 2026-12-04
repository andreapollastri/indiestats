import { Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Check } from 'lucide-react';
import { useMemo, useState, type FormEvent } from 'react';
import { Field } from '@/components/field';
import { Page } from '@/components/page';
import { PasswordInput } from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { roleName } from '@/lib/roles';
import { cn } from '@/lib/utils';

interface Props {
    user: { id: number; name: string; email: string; role: string | null; site_ids: number[] } | null;
    sites: Array<{ id: number; name: string }>;
    roles: string[];
    passwordRules: string;
}

export default function UserForm({ user, sites, roles, passwordRules }: Props) {
    const form = useForm({
        name: user?.name ?? '',
        email: user?.email ?? '',
        password: '',
        password_confirmation: '',
        role: user?.role ?? 'base',
        site_ids: user?.site_ids ?? ([] as number[]),
    });
    const [filter, setFilter] = useState('');
    const errors = form.errors as Record<string, string | undefined>;
    const shown = useMemo(() => sites.filter((site) => site.name.toLowerCase().includes(filter.trim().toLowerCase())), [sites, filter]);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        if (user) {
            form.put(`/users/${user.id}`);
        } else {
            form.post('/users');
        }
    };

    const toggle = (id: number, checked: boolean) => form.setData('site_ids', checked ? [...new Set([...form.data.site_ids, id])] : form.data.site_ids.filter((current) => current !== id));

    return (
        <Page
            title={user ? t('Edit :name', { name: user.name }) : t('Add user')}
            description={user ? user.email : t('They sign in with this email and password, or through single sign-on.')}
            width="narrow"
            actions={
                <Button variant="ghost" asChild>
                    <Link href="/users">
                        <ArrowLeft className="size-4" />
                        {t('Users')}
                    </Link>
                </Button>
            }
        >
            <form onSubmit={submit} className="grid gap-6">
                <Card>
                    <CardHeader>
                        <CardTitle>{t('Profile')}</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-5">
                        <div className="grid gap-5 sm:grid-cols-2">
                            <Field label={t('Name')} htmlFor="name" error={errors.name}>
                                <Input id="name" required value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} autoFocus={!user} />
                            </Field>
                            <Field label={t('Email')} htmlFor="email" error={errors.email}>
                                <Input id="email" type="email" required value={form.data.email} onChange={(event) => form.setData('email', event.target.value)} />
                            </Field>
                        </div>
                        <div className="grid gap-5 sm:grid-cols-2">
                            <Field label={user ? t('New password') : t('Password')} htmlFor="password" error={errors.password} hint={user ? t('Leave empty to keep the current one.') : undefined}>
                                <PasswordInput id="password" autoComplete="new-password" passwordrules={passwordRules} required={!user} value={form.data.password} onChange={(event) => form.setData('password', event.target.value)} />
                            </Field>
                            <Field label={t('Confirm password')} htmlFor="password_confirmation">
                                <PasswordInput id="password_confirmation" autoComplete="new-password" required={!user || form.data.password !== ''} value={form.data.password_confirmation} onChange={(event) => form.setData('password_confirmation', event.target.value)} />
                            </Field>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>{t('Role')}</CardTitle>
                        <CardDescription>{t('What they can see and do.')}</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <RadioGroup value={form.data.role} onValueChange={(value) => form.setData('role', value)} className="grid gap-3 sm:grid-cols-2">
                            {roles.map((role) => (
                                <Label
                                    key={role}
                                    htmlFor={`role-${role}`}
                                    className={cn('flex cursor-pointer items-start gap-3 rounded-lg border p-4 font-normal hover:bg-accent/50', form.data.role === role && 'border-foreground/30 bg-accent/50')}
                                >
                                    <RadioGroupItem id={`role-${role}`} value={role} className="mt-0.5" />
                                    <span className="grid gap-1">
                                        <span className="font-medium">{roleName(role)}</span>
                                        <span className="text-xs text-muted-foreground">
                                            {role === 'admin' ? t('Every site, users, geolocation, single sign-on and updates.') : t('Only the sites assigned below, read and goals.')}
                                        </span>
                                    </span>
                                </Label>
                            ))}
                        </RadioGroup>
                        {errors.role && <p className="mt-2 text-xs font-medium text-destructive">{errors.role}</p>}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>{t('Sites')}</CardTitle>
                        <CardDescription>{form.data.role === 'admin' ? t('Administrators see every site.') : t(':count of :total sites assigned.', { count: form.data.site_ids.length, total: sites.length })}</CardDescription>
                    </CardHeader>
                    {form.data.role !== 'admin' && (
                        <CardContent className="grid gap-3" id="pa-user-sites-assign">
                            {sites.length > 8 && <Input value={filter} onChange={(event) => setFilter(event.target.value)} placeholder={t('Find a site…')} />}
                            <div className="grid max-h-80 gap-1 overflow-y-auto rounded-lg border p-2 sm:grid-cols-2">
                                {shown.map((site) => (
                                    <Label key={site.id} htmlFor={`site-${site.id}`} className="flex cursor-pointer items-center gap-2.5 rounded-md px-2 py-1.5 font-normal hover:bg-accent">
                                        <Checkbox id={`site-${site.id}`} checked={form.data.site_ids.includes(site.id)} onCheckedChange={(checked) => toggle(site.id, checked === true)} />
                                        {site.name}
                                    </Label>
                                ))}
                                {sites.length === 0 && <p className="p-2 text-sm text-muted-foreground">{t('No site yet.')}</p>}
                            </div>
                            {errors.site_ids && <p className="text-xs font-medium text-destructive">{errors.site_ids}</p>}
                        </CardContent>
                    )}
                    <CardFooter className="justify-end gap-2 border-t">
                        <Button variant="outline" asChild>
                            <Link href="/users">{t('Cancel')}</Link>
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing ? <Spinner /> : <Check className="size-4" />}
                            {user ? t('Save') : t('Add user')}
                        </Button>
                    </CardFooter>
                </Card>
            </form>
        </Page>
    );
}
