import { router, useForm } from '@inertiajs/react';
import { BookOpen, KeyRound, Plus, Trash2 } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { CodeBlock, CopyButton } from '@/components/copy-button';
import { Confirm } from '@/components/confirm';
import { DateTime } from '@/components/date-time';
import { Field } from '@/components/field';
import { SettingsPage } from '@/components/settings-nav';
import { ToneBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Empty, EmptyDescription, EmptyHeader, EmptyMedia, EmptyTitle } from '@/components/ui/empty';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { msg, t } from '@/lib/i18n';

interface Token {
    id: number;
    name: string;
    abilities: string[];
    site: string | null;
    last_used_at: string | null;
    expires_at: string | null;
    created_at: string | null;
}

interface Props {
    tokens: Token[];
    abilities: string[];
    newToken: string | null;
    baseUrl: string;
    specUrl: string;
    mcpUrl: string | null;
}

const ABILITIES: Record<string, [string, string]> = {
    'stats:read': [msg('Read statistics'), msg('Sites, summary, breakdowns, events, real time and goals.')],
    'sites:write': [msg('Manage sites and goals'), msg('Add, change and delete sites (administrators) and goals.')],
    'exports:write': [msg('Excel exports'), msg('Ask for exports and download them.')],
    'users:read': [msg('Read users'), msg('List the users and their sites.')],
    'users:write': [msg('Manage users'), msg('Create, change and delete users.')],
};

const NEVER = 'never';

export default function ApiTokens({ tokens, abilities, newToken, baseUrl, specUrl, mcpUrl }: Props) {
    const [creating, setCreating] = useState(false);
    const [revoking, setRevoking] = useState<Token | null>(null);
    const [shown, setShown] = useState<string | null>(newToken);
    const form = useForm<{ name: string; abilities: string[]; expires_in_days: string }>({ name: '', abilities: ['stats:read'], expires_in_days: '90' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({ ...data, expires_in_days: data.expires_in_days === NEVER ? null : Number(data.expires_in_days) }));
        form.post('/settings/api-tokens', {
            preserveScroll: true,
            onSuccess: (page) => {
                setCreating(false);
                form.reset();
                setShown((page.props as unknown as Props).newToken);
            },
        });
    };

    const toggle = (ability: string, checked: boolean) =>
        form.setData('abilities', checked ? [...new Set([...form.data.abilities, ability])] : form.data.abilities.filter((current) => current !== ability));

    const example = `curl -H "Authorization: Bearer ${shown ?? '<token>'}" \\\n     "${baseUrl}/sites"`;

    return (
        <SettingsPage title={t('API tokens')}
            description={t('Tokens for scripts and other systems to read your statistics through the REST API.')}
            actions={
                <Button onClick={() => setCreating(true)}>
                    <Plus className="size-4" />
                    {t('New token')}
                </Button>
            }
        >

            {shown && (
                <Card className="border-success/40 bg-success/5">
                    <CardHeader>
                        <CardTitle>{t('Copy your new token now')}</CardTitle>
                        <CardDescription>{t('It is shown only this once. Keep it like a password: whoever has it can do what it allows.')}</CardDescription>
                    </CardHeader>
                    <CardContent className="flex items-center gap-2">
                        <code className="min-w-0 flex-1 truncate rounded-md border bg-background px-3 py-2 font-mono text-xs">{shown}</code>
                        <CopyButton text={shown} />
                    </CardContent>
                </Card>
            )}

            <Card className="gap-0 py-0">
                <CardHeader className="border-b py-4">
                    <CardTitle>{t('Your tokens')}</CardTitle>
                </CardHeader>
                {tokens.length === 0 ? (
                    <CardContent className="py-6">
                        <Empty>
                            <EmptyHeader>
                                <EmptyMedia variant="icon">
                                    <KeyRound />
                                </EmptyMedia>
                                <EmptyTitle>{t('No token yet')}</EmptyTitle>
                                <EmptyDescription>{t('A token never does more than you can do in IndieStats, and only what you allow it.')}</EmptyDescription>
                            </EmptyHeader>
                        </Empty>
                    </CardContent>
                ) : (
                    <ul className="divide-y">
                        {tokens.map((token) => {
                            const expired = token.expires_at !== null && new Date(token.expires_at) < new Date();

                            return (
                                <li key={token.id} className="flex flex-wrap items-center gap-3 px-6 py-4">
                                    <KeyRound className="size-4 text-muted-foreground" />
                                    <div className="min-w-0 flex-1">
                                        <div className="flex flex-wrap items-center gap-2 font-medium">
                                            {token.name}
                                            {expired && <ToneBadge tone="danger">{t('expired')}</ToneBadge>}
                                        </div>
                                        <div className="mt-1 flex flex-wrap gap-1">
                                            {token.abilities.map((ability) => (
                                                <span key={ability} className="rounded bg-muted px-1.5 py-0.5 font-mono text-[11px]">
                                                    {ability}
                                                </span>
                                            ))}
                                            {token.site && <span className="rounded bg-muted px-1.5 py-0.5 text-[11px]">{t('only :site', { site: token.site })}</span>}
                                        </div>
                                        <div className="mt-1 text-xs text-muted-foreground">
                                            {t('Created')} <DateTime value={token.created_at} relative /> · {t('last used')} {token.last_used_at ? <DateTime value={token.last_used_at} relative /> : t('never')} ·{' '}
                                            {token.expires_at ? (
                                                <>
                                                    {t('expires')} <DateTime value={token.expires_at} relative />
                                                </>
                                            ) : (
                                                t('does not expire')
                                            )}
                                        </div>
                                    </div>
                                    <Button variant="ghost" size="icon-sm" onClick={() => setRevoking(token)} aria-label={t('Revoke :name', { name: token.name })}>
                                        <Trash2 className="text-muted-foreground" />
                                    </Button>
                                </li>
                            );
                        })}
                    </ul>
                )}
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>{t('Using the API')}</CardTitle>
                    <CardDescription>{t('Send the token in the Authorization header. Every route, with its parameters and answers, is described in OpenAPI.')}</CardDescription>
                    <CardAction>
                        <Button variant="outline" size="sm" asChild>
                            <a href={specUrl} target="_blank" rel="noopener noreferrer">
                                <BookOpen className="size-4" />
                                openapi.json
                            </a>
                        </Button>
                    </CardAction>
                </CardHeader>
                <CardContent className="grid gap-3">
                    <CodeBlock code={example} />
                    <p className="text-xs text-muted-foreground">
                        {t('Statistics take range=7d (or from and to) and filters such as filter[source]=google. Days follow your time zone.')}
                    </p>
                    {mcpUrl && (
                        <p className="text-xs text-muted-foreground">
                            {t('AI clients read the same statistics through the MCP server, with the same tokens:')} <code className="font-mono">{mcpUrl}</code>. {t('Each site has an address and a token of its own, on its page.')}
                        </p>
                    )}
                </CardContent>
            </Card>

            <Dialog open={creating} onOpenChange={setCreating}>
                <DialogContent>
                    <form onSubmit={submit} className="grid gap-5">
                        <DialogHeader>
                            <DialogTitle>{t('New token')}</DialogTitle>
                            <DialogDescription>{t('Name it after what will use it, and allow only what that needs.')}</DialogDescription>
                        </DialogHeader>
                        <Field label={t('Name')} htmlFor="token-name" error={form.errors.name}>
                            <Input id="token-name" value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} placeholder={t('Weekly report script')} autoFocus required />
                        </Field>
                        <fieldset className="grid gap-3">
                            <legend className="mb-2 text-sm font-medium">{t('Permissions')}</legend>
                            {abilities.map((ability) => (
                                <div key={ability} className="flex items-start gap-3">
                                    <Checkbox id={`ability-${ability}`} checked={form.data.abilities.includes(ability)} onCheckedChange={(checked) => toggle(ability, checked === true)} className="mt-0.5" />
                                    <Label htmlFor={`ability-${ability}`} className="grid gap-0.5 font-normal">
                                        <span className="font-medium">
                                            {t(ABILITIES[ability]?.[0] ?? ability)} <code className="ml-1 font-mono text-[11px] text-muted-foreground">{ability}</code>
                                        </span>
                                        <span className="text-xs text-muted-foreground">{t(ABILITIES[ability]?.[1] ?? '')}</span>
                                    </Label>
                                </div>
                            ))}
                            {form.errors.abilities && <p className="text-xs font-medium text-destructive">{form.errors.abilities}</p>}
                        </fieldset>
                        <Field label={t('Expires')} htmlFor="token-expiry" error={form.errors.expires_in_days}>
                            <Select value={form.data.expires_in_days} onValueChange={(value) => form.setData('expires_in_days', value)}>
                                <SelectTrigger id="token-expiry" className="w-full">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="30">{t('In 30 days')}</SelectItem>
                                    <SelectItem value="90">{t('In 90 days')}</SelectItem>
                                    <SelectItem value="365">{t('In a year')}</SelectItem>
                                    <SelectItem value={NEVER}>{t('Never')}</SelectItem>
                                </SelectContent>
                            </Select>
                        </Field>
                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setCreating(false)}>
                                {t('Cancel')}
                            </Button>
                            <Button type="submit" disabled={form.processing || form.data.abilities.length === 0}>
                                {form.processing && <Spinner />}
                                {t('Create token')}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Confirm
                open={revoking !== null}
                onOpenChange={(open) => !open && setRevoking(null)}
                title={t('Revoke :name?', { name: revoking?.name ?? '' })}
                description={t('Whatever uses it stops working at once.')}
                confirmLabel={t('Revoke')}
                destructive
                onConfirm={() => revoking && router.delete(`/settings/api-tokens/${revoking.id}`, { preserveScroll: true, onFinish: () => setRevoking(null) })}
            />
        </SettingsPage>
    );
}
