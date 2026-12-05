import { router, useForm } from '@inertiajs/react';
import { Copy, Fingerprint, MoreHorizontal, Plus, Trash2 } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { toast } from 'sonner';
import { Confirm } from '@/components/confirm';
import { Field } from '@/components/field';
import { SettingsPage } from '@/components/settings-nav';
import { PasswordInput } from '@/components/password-input';
import { ToneBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Empty, EmptyDescription, EmptyHeader, EmptyMedia, EmptyTitle } from '@/components/ui/empty';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Sheet, SheetContent, SheetDescription, SheetFooter, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { Switch } from '@/components/ui/switch';
import { plural, t } from '@/lib/i18n';
import { roleName } from '@/lib/roles';

interface RoleRule {
    value: string;
    role: string;
}

interface Provider {
    id: number | null;
    slug: string;
    name: string;
    preset: string;
    issuer: string;
    client_id: string;
    has_secret: boolean;
    scopes: string;
    email_claim: string;
    enabled: boolean;
    trust_email: boolean;
    create_users: boolean;
    allowed_domains: string;
    default_role: string | null;
    role_claim: string | null;
    role_map: RoleRule[];
    sync_roles: boolean;
    requires_second_factor: boolean;
    logout_at_provider: boolean;
    callback_url: string;
    from_environment: boolean;
    people: number;
}

interface Preset {
    id: string;
    name: string;
    issuer: string;
    scopes: string;
    email_claim: string;
    trust_email: boolean;
    role_claim: string | null;
}

interface Props {
    providers: Provider[];
    presets: Preset[];
    roles: string[];
    ssoOnly: boolean;
    callbackPattern: string;
}

const NO_ROLE = 'none';

function copy(text: string): void {
    void navigator.clipboard?.writeText(text).then(() => toast.success(t('Copied')));
}

function Toggle({ id, label, description, checked, onChange, disabled }: { id: string; label: string; description: string; checked: boolean; onChange: (checked: boolean) => void; disabled?: boolean }) {
    return (
        <div className="flex items-start justify-between gap-6">
            <div className="space-y-1">
                <label htmlFor={id} className="text-sm font-medium">
                    {label}
                </label>
                <p className="text-sm text-muted-foreground">{description}</p>
            </div>
            <Switch id={id} checked={checked} onCheckedChange={onChange} disabled={disabled} />
        </div>
    );
}

function ProviderSheet({ provider, presets, roles, onClose }: { provider: Provider | null; presets: Preset[]; roles: string[]; onClose: () => void }) {
    const form = useForm({
        name: provider?.name ?? '',
        preset: provider?.preset ?? 'custom',
        issuer: provider?.issuer ?? '',
        client_id: provider?.client_id ?? '',
        client_secret: '',
        scopes: provider?.scopes ?? 'openid profile email',
        email_claim: provider?.email_claim ?? 'email',
        enabled: provider?.enabled ?? true,
        trust_email: provider?.trust_email ?? false,
        create_users: provider?.create_users ?? false,
        allowed_domains: provider?.allowed_domains ?? '',
        default_role: provider?.default_role ?? '',
        role_claim: provider?.role_claim ?? '',
        role_map: provider?.role_map ?? ([] as RoleRule[]),
        sync_roles: provider?.sync_roles ?? false,
        requires_second_factor: provider?.requires_second_factor ?? false,
        logout_at_provider: provider?.logout_at_provider ?? false,
    });
    const errors = form.errors as Record<string, string | undefined>;

    const choosePreset = (id: string) => {
        const preset = presets.find((candidate) => candidate.id === id);
        if (!preset) {
            return;
        }
        form.setData((data) => ({
            ...data,
            preset: preset.id,
            name: data.name === '' || presets.some((candidate) => candidate.name === data.name) ? (preset.id === 'custom' ? '' : preset.name) : data.name,
            issuer: provider ? data.issuer : preset.issuer,
            scopes: preset.scopes,
            email_claim: preset.email_claim,
            role_claim: data.role_claim === '' ? (preset.role_claim ?? '') : data.role_claim,
        }));
    };

    const setRule = (index: number, rule: Partial<RoleRule>) =>
        form.setData(
            'role_map',
            form.data.role_map.map((current, position) => (position === index ? { ...current, ...rule } : current)),
        );

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: onClose };
        if (provider?.id) {
            form.put(`/settings/sso/${provider.id}`, options);
        } else {
            form.post('/settings/sso', options);
        }
    };

    const issuerHint = presets.find((preset) => preset.id === form.data.preset)?.issuer;

    return (
        <Sheet open onOpenChange={(open) => !open && onClose()}>
            <SheetContent className="w-full overflow-y-auto sm:max-w-xl">
                <form onSubmit={submit} className="flex min-h-full flex-col">
                    <SheetHeader>
                        <SheetTitle>{provider ? t('Edit provider') : t('Add a provider')}</SheetTitle>
                        <SheetDescription>{t('Any provider that speaks OpenID Connect works. A preset only fills in the usual values.')}</SheetDescription>
                    </SheetHeader>

                    <div className="grid flex-1 content-start gap-8 px-4 pb-6">
                        <section className="grid gap-5">
                            <div className="grid items-start gap-5 sm:grid-cols-2">
                                <Field label={t('Provider')} htmlFor="sso-preset" error={errors.preset}>
                                    <Select value={form.data.preset} onValueChange={choosePreset}>
                                        <SelectTrigger id="sso-preset" className="w-full">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {presets.map((preset) => (
                                                <SelectItem key={preset.id} value={preset.id}>
                                                    {preset.id === 'custom' ? t('Other (OpenID Connect)') : preset.name}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </Field>
                                <Field label={t('Name')} htmlFor="sso-name" error={errors.name} hint={t('Shown on the sign-in button.')}>
                                    <Input id="sso-name" required maxLength={120} value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} />
                                </Field>
                            </div>
                            <Field
                                label={t('Issuer address')}
                                htmlFor="sso-issuer"
                                error={errors.issuer}
                                hint={issuerHint ? t('Usually :pattern. The configuration is read from /.well-known/openid-configuration under it.', { pattern: issuerHint }) : t('The configuration is read from /.well-known/openid-configuration under it.')}
                            >
                                <Input id="sso-issuer" type="url" required maxLength={255} placeholder="https://" value={form.data.issuer} onChange={(event) => form.setData('issuer', event.target.value)} />
                            </Field>
                            <div className="grid items-start gap-5 sm:grid-cols-2">
                                <Field label={t('Client ID')} htmlFor="sso-client-id" error={errors.client_id}>
                                    <Input id="sso-client-id" required maxLength={255} autoComplete="off" value={form.data.client_id} onChange={(event) => form.setData('client_id', event.target.value)} />
                                </Field>
                                <Field label={t('Client secret')} htmlFor="sso-client-secret" error={errors.client_secret} hint={provider?.has_secret ? t('Leave empty to keep the saved one.') : t('Leave empty for a public client (PKCE only).')}>
                                    <PasswordInput id="sso-client-secret" autoComplete="new-password" value={form.data.client_secret} onChange={(event) => form.setData('client_secret', event.target.value)} />
                                </Field>
                            </div>
                            <div className="grid items-start gap-5 sm:grid-cols-2">
                                <Field label={t('Scopes')} htmlFor="sso-scopes" error={errors.scopes}>
                                    <Input id="sso-scopes" required maxLength={255} value={form.data.scopes} onChange={(event) => form.setData('scopes', event.target.value)} />
                                </Field>
                                <Field label={t('Email claim')} htmlFor="sso-email-claim" error={errors.email_claim}>
                                    <Input id="sso-email-claim" required maxLength={64} value={form.data.email_claim} onChange={(event) => form.setData('email_claim', event.target.value)} />
                                </Field>
                            </div>
                        </section>

                        <section className="grid gap-5">
                            <h3 className="text-sm font-semibold">{t('Who gets in')}</h3>
                            <Toggle
                                id="sso-trust-email"
                                label={t('Trust the email address without verification')}
                                description={t('An account is found by its email only when the provider says the address is verified. Turn this on for providers that never say so, if you control who is in them.')}
                                checked={form.data.trust_email}
                                onChange={(checked) => form.setData('trust_email', checked)}
                            />
                            <Toggle
                                id="sso-create-users"
                                label={t('Create accounts at first sign-in')}
                                description={t('Otherwise only people who already have an account can sign in. New base users see no site until an administrator assigns them some.')}
                                checked={form.data.create_users}
                                onChange={(checked) => form.setData('create_users', checked)}
                            />
                            <div className="grid items-start gap-5 sm:grid-cols-2">
                                <Field label={t('Role of new accounts')} htmlFor="sso-default-role" error={errors.default_role}>
                                    <Select value={form.data.default_role && form.data.default_role !== 'base' ? form.data.default_role : NO_ROLE} onValueChange={(value) => form.setData('default_role', value === NO_ROLE ? '' : value)}>
                                        <SelectTrigger id="sso-default-role" className="w-full">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value={NO_ROLE}>{roleName('base')}</SelectItem>
                                            <SelectItem value="admin">{roleName('admin')}</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </Field>
                                <Field label={t('Allowed email domains')} htmlFor="sso-domains" error={errors.allowed_domains} hint={t('Separated by commas. Empty means any domain.')}>
                                    <Input id="sso-domains" maxLength={1000} placeholder="example.com" value={form.data.allowed_domains} onChange={(event) => form.setData('allowed_domains', event.target.value)} />
                                </Field>
                            </div>

                            <Field label={t('Claim that carries groups or roles')} htmlFor="sso-role-claim" error={errors.role_claim} hint={t('Optional. Its values can choose the role, with the rules below: the first that matches wins.')}>
                                <Input id="sso-role-claim" maxLength={120} placeholder="groups" value={form.data.role_claim} onChange={(event) => form.setData('role_claim', event.target.value)} />
                            </Field>
                            {form.data.role_claim !== '' && (
                                <div className="grid gap-3">
                                    {form.data.role_map.map((rule, index) => (
                                        <div key={index} className="grid grid-cols-[1fr_1fr_auto] items-start gap-2">
                                            <Field error={errors[`role_map.${index}.value`]}>
                                                <Input aria-label={t('Value')} placeholder={t('Value')} required maxLength={255} value={rule.value} onChange={(event) => setRule(index, { value: event.target.value })} />
                                            </Field>
                                            <Field error={errors[`role_map.${index}.role`]}>
                                                <Select value={rule.role} onValueChange={(value) => setRule(index, { role: value })}>
                                                    <SelectTrigger className="w-full" aria-label={t('Role')}>
                                                        <SelectValue />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        {roles.map((role) => (
                                                            <SelectItem key={role} value={role}>
                                                                {roleName(role)}
                                                            </SelectItem>
                                                        ))}
                                                    </SelectContent>
                                                </Select>
                                            </Field>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                aria-label={t('Remove')}
                                                onClick={() =>
                                                    form.setData(
                                                        'role_map',
                                                        form.data.role_map.filter((_, position) => position !== index),
                                                    )
                                                }
                                            >
                                                <Trash2 className="size-4" />
                                            </Button>
                                        </div>
                                    ))}
                                    <Button type="button" variant="outline" size="sm" className="w-fit" onClick={() => form.setData('role_map', [...form.data.role_map, { value: '', role: 'base' }])}>
                                        <Plus className="size-4" />
                                        {t('Add a rule')}
                                    </Button>
                                    <Toggle
                                        id="sso-sync-roles"
                                        label={t('Follow the provider at every sign-in')}
                                        description={t('The role changes when the groups change. Otherwise the rules apply only when the account is created. The last administrator is never demoted.')}
                                        checked={form.data.sync_roles}
                                        onChange={(checked) => form.setData('sync_roles', checked)}
                                    />
                                </div>
                            )}
                        </section>

                        <section className="grid gap-5">
                            <h3 className="text-sm font-semibold">{t('Session')}</h3>
                            <Toggle
                                id="sso-second-factor"
                                label={t('Still ask for our second factor')}
                                description={t('By default the provider answers for the second factor. Turn this on to also ask for the authenticator app set up here.')}
                                checked={form.data.requires_second_factor}
                                onChange={(checked) => form.setData('requires_second_factor', checked)}
                            />
                            <Toggle
                                id="sso-logout"
                                label={t('Sign out at the provider too')}
                                description={t('Signing out here also ends the session at the provider, when it supports it.')}
                                checked={form.data.logout_at_provider}
                                onChange={(checked) => form.setData('logout_at_provider', checked)}
                            />
                            <Toggle
                                id="sso-enabled"
                                label={t('Enabled')}
                                description={t('Show this provider on the sign-in page.')}
                                checked={form.data.enabled}
                                onChange={(checked) => form.setData('enabled', checked)}
                            />
                        </section>
                    </div>

                    <SheetFooter className="sticky bottom-0 flex-row justify-end border-t bg-background">
                        <Button type="button" variant="outline" onClick={onClose}>
                            {t('Cancel')}
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {t('Save')}
                        </Button>
                    </SheetFooter>
                </form>
            </SheetContent>
        </Sheet>
    );
}

export default function SingleSignOn({ providers, presets, roles, ssoOnly, callbackPattern }: Props) {
    const [editing, setEditing] = useState<Provider | null | undefined>(undefined);
    const [deleting, setDeleting] = useState<Provider | null>(null);
    const usable = providers.some((provider) => provider.enabled);

    return (
        <SettingsPage
            title={t('Single sign-on')}
            description={t('Let people sign in with the account of your organisation, through any OpenID Connect provider.')}
            actions={
                <Button onClick={() => setEditing(null)}>
                    <Plus className="size-4" />
                    {t('Add a provider')}
                </Button>
            }
        >
            {providers.length === 0 && (
                <Card>
                    <CardContent>
                        <Empty>
                            <EmptyHeader>
                                <EmptyMedia variant="icon">
                                    <Fingerprint />
                                </EmptyMedia>
                                <EmptyTitle>{t('No provider yet')}</EmptyTitle>
                                <EmptyDescription>
                                    {t('Microsoft Entra ID, Google, Okta, Keycloak, Authentik, Pocket ID, Zitadel, Checkin, or any other OpenID Connect provider. Register this callback address there:')}
                                    <code className="mt-2 block font-mono text-xs break-all">{callbackPattern}</code>
                                </EmptyDescription>
                            </EmptyHeader>
                        </Empty>
                    </CardContent>
                </Card>
            )}

            {providers.map((provider) => (
                <Card key={provider.slug}>
                    <CardHeader>
                        <CardTitle className="flex flex-wrap items-center gap-2">
                            {provider.name}
                            {provider.enabled ? <ToneBadge tone="success">{t('enabled')}</ToneBadge> : <ToneBadge tone="neutral">{t('disabled')}</ToneBadge>}
                            {provider.from_environment && <ToneBadge tone="info">{t('set in the environment')}</ToneBadge>}
                        </CardTitle>
                        <CardDescription className="break-all">{provider.issuer}</CardDescription>
                        <CardAction>
                            <DropdownMenu>
                                <DropdownMenuTrigger asChild>
                                    <Button variant="ghost" size="icon" className="size-8" aria-label={t('Actions')}>
                                        <MoreHorizontal className="size-4" />
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="end">
                                    <DropdownMenuItem onClick={() => router.post(`/settings/sso/${provider.slug}/test`, {}, { preserveScroll: true })}>{t('Test the connection')}</DropdownMenuItem>
                                    {!provider.from_environment && (
                                        <>
                                            <DropdownMenuItem onClick={() => setEditing(provider)}>{t('Edit')}</DropdownMenuItem>
                                            <DropdownMenuSeparator />
                                            <DropdownMenuItem variant="destructive" onClick={() => setDeleting(provider)}>
                                                {t('Remove')}
                                            </DropdownMenuItem>
                                        </>
                                    )}
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </CardAction>
                    </CardHeader>
                    <CardContent className="grid gap-4 text-sm">
                        <div className="grid gap-1.5">
                            <span className="text-xs font-medium text-muted-foreground">{t('Callback address to register at the provider')}</span>
                            <div className="flex items-center gap-2">
                                <code className="min-w-0 flex-1 truncate rounded-md border bg-muted/40 px-3 py-2 font-mono text-xs">{provider.callback_url}</code>
                                <Button type="button" variant="outline" size="icon" className="size-8 shrink-0" aria-label={t('Copy')} onClick={() => copy(provider.callback_url)}>
                                    <Copy className="size-4" />
                                </Button>
                            </div>
                        </div>
                        <p className="text-muted-foreground">
                            {provider.create_users ? t('Creates accounts at first sign-in.') : t('Only for people who already have an account.')}{' '}
                            {provider.allowed_domains !== '' && <>{t('Domains: :domains.', { domains: provider.allowed_domains })} </>}
                            {plural(provider.people, 'One person has signed in with it.', ':count people have signed in with it.')}
                        </p>
                    </CardContent>
                </Card>
            ))}

            <Card>
                <CardHeader>
                    <CardTitle>{t('Single sign-on only')}</CardTitle>
                    <CardDescription>{t('Passwords keep working for administrators alone, as the way back in when the provider is unavailable.')}</CardDescription>
                    <CardAction>
                        <Switch
                            aria-label={t('Single sign-on only')}
                            checked={ssoOnly && usable}
                            disabled={!usable}
                            onCheckedChange={(checked) => router.put('/settings/sso/only', { enabled: checked }, { preserveScroll: true })}
                        />
                    </CardAction>
                </CardHeader>
            </Card>

            {editing !== undefined && <ProviderSheet key={editing?.slug ?? 'new'} provider={editing} presets={presets} roles={roles} onClose={() => setEditing(undefined)} />}
            <Confirm
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                title={t('Remove :name?', { name: deleting?.name })}
                description={t('People can no longer sign in with it. Their accounts stay, and they can still sign in with a password after resetting it.')}
                confirmLabel={t('Remove')}
                destructive
                onConfirm={() => deleting?.id && router.delete(`/settings/sso/${deleting.id}`, { preserveScroll: true, onFinish: () => setDeleting(null) })}
            />
        </SettingsPage>
    );
}
