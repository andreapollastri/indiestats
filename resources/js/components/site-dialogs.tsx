import { router, useForm } from '@inertiajs/react';
import { KeyRound, Trash2 } from 'lucide-react';
import { useEffect, useState, type FormEvent } from 'react';
import { CodeBlock, CopyButton } from '@/components/copy-button';
import { Confirm } from '@/components/confirm';
import { Field } from '@/components/field';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Textarea } from '@/components/ui/textarea';
import { t } from '@/lib/i18n';

export interface SiteFormValue {
    key: string;
    name: string;
    allowed_domains: string;
}

/**
 * Adding a site, or changing its name and the domains allowed to send data. Administrators only.
 */
export function SiteFormDialog({ open, onOpenChange, site }: { open: boolean; onOpenChange: (open: boolean) => void; site?: SiteFormValue | null }) {
    const editing = Boolean(site);
    const form = useForm({ name: site?.name ?? '', allowed_domains: site?.allowed_domains ?? '' });
    const [confirmDelete, setConfirmDelete] = useState(false);

    useEffect(() => {
        if (open) {
            form.setData({ name: site?.name ?? '', allowed_domains: site?.allowed_domains ?? '' });
            form.clearErrors();
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, site?.key]);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: () => onOpenChange(false) };
        if (site) {
            form.put(`/sites/${site.key}`, options);
        } else {
            form.post('/sites', options);
        }
    };

    return (
        <>
            <Dialog open={open} onOpenChange={onOpenChange}>
                <DialogContent className="sm:max-w-lg">
                    <form onSubmit={submit} className="grid gap-5">
                        <DialogHeader>
                            <DialogTitle>{editing ? t('Site settings') : t('Add a site')}</DialogTitle>
                            <DialogDescription>
                                {editing ? t('The name shown in IndieStats and the domains allowed to send data.') : t('Give it a name and list the domains allowed to send data. You get the tracking code next.')}
                            </DialogDescription>
                        </DialogHeader>
                        <Field label={t('Name')} htmlFor="site-name" error={form.errors.name}>
                            <Input id="site-name" value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} placeholder={t('My blog')} autoFocus required />
                        </Field>
                        <Field
                            label={t('Allowed domains')}
                            htmlFor="site-domains"
                            error={form.errors.allowed_domains}
                            hint={t('Separated by commas. Subdomains are accepted too: example.com also lets blog.example.com in.')}
                        >
                            <Textarea
                                id="site-domains"
                                rows={2}
                                value={form.data.allowed_domains}
                                onChange={(event) => form.setData('allowed_domains', event.target.value)}
                                placeholder="example.com, www.example.com"
                                className="font-mono text-sm"
                                required
                            />
                        </Field>
                        <DialogFooter className="gap-2 sm:justify-between">
                            {editing ? (
                                <Button type="button" variant="ghost" className="text-destructive hover:text-destructive" onClick={() => setConfirmDelete(true)}>
                                    <Trash2 className="size-4" />
                                    {t('Delete site')}
                                </Button>
                            ) : (
                                <span />
                            )}
                            <div className="flex gap-2">
                                <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>
                                    {t('Cancel')}
                                </Button>
                                <Button type="submit" disabled={form.processing}>
                                    {form.processing && <Spinner />}
                                    {editing ? t('Save') : t('Add site')}
                                </Button>
                            </div>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
            {site && (
                <Confirm
                    open={confirmDelete}
                    onOpenChange={setConfirmDelete}
                    title={t('Delete “:name”?', { name: site.name })}
                    description={t('Its pageviews, events, goals and exports are deleted with it. This cannot be undone.')}
                    confirmLabel={t('Delete site')}
                    destructive
                    onConfirm={() => {
                        router.delete(`/sites/${site.key}`, { onSuccess: () => onOpenChange(false) });
                    }}
                />
            )}
        </>
    );
}

/**
 * The code to paste on the site, and how to send custom events.
 */
export function SnippetBody({ snippet }: { snippet: string }) {
    const events = "<script>\n    // After the snippet: count a signup, or a purchase with its details.\n    indiestats.track('signup');\n    indiestats.track('purchase', { plan: 'pro', price: 29.99 });\n</script>";

    return (
        <Tabs defaultValue="snippet" className="gap-3">
            <TabsList>
                <TabsTrigger value="snippet">{t('Snippet')}</TabsTrigger>
                <TabsTrigger value="events">{t('Custom events')}</TabsTrigger>
            </TabsList>
            <TabsContent value="snippet" className="grid gap-3">
                <p className="text-sm text-muted-foreground">{t('Paste it before </body> on every page, or once in the shared layout. IndieStats sets no cookies.')}</p>
                <CodeBlock code={snippet} label={t('Copy snippet')} />
            </TabsContent>
            <TabsContent value="events" className="grid gap-3">
                <p className="text-sm text-muted-foreground">{t('Events accept up to 20 properties. Follow one as a goal on the Events tab.')}</p>
                <CodeBlock code={events} />
            </TabsContent>
        </Tabs>
    );
}

export function SnippetDialog({ open, onOpenChange, site }: { open: boolean; onOpenChange: (open: boolean) => void; site: { name: string; embed_code: string } }) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>{t('Tracking code for :name', { name: site.name })}</DialogTitle>
                    <DialogDescription>{t('A small async script, with a pixel for browsers without JavaScript.')}</DialogDescription>
                </DialogHeader>
                <SnippetBody snippet={site.embed_code} />
                <DialogFooter>
                    <Button variant="outline" onClick={() => onOpenChange(false)}>
                        {t('Close')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

/**
 * The MCP server bound to a site: its address, a token that opens this site only, and how to add
 * both to an AI client.
 */
export function McpDialog({ open, onOpenChange, site, mcp }: { open: boolean; onOpenChange: (open: boolean) => void; site: { key: string; name: string }; mcp: { endpoint: string; new_token: string | null } }) {
    const [creating, setCreating] = useState(false);
    const token = mcp.new_token ?? '<token>';

    const createToken = () =>
        router.post(
            '/settings/api-tokens',
            { name: `MCP · ${site.name}`, abilities: ['stats:read'], site: site.key, expires_in_days: null },
            { preserveScroll: true, preserveState: true, onStart: () => setCreating(true), onFinish: () => setCreating(false) },
        );

    const claude = `claude mcp add --transport http indiestats ${mcp.endpoint} \\\n  --header "Authorization: Bearer ${token}"`;
    const cursor = JSON.stringify({ mcpServers: { indiestats: { url: mcp.endpoint, headers: { Authorization: `Bearer ${token}` } } } }, null, 2);
    const vscode = JSON.stringify({ servers: { indiestats: { type: 'http', url: mcp.endpoint, headers: { Authorization: `Bearer ${token}` } } } }, null, 2);

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>{t('MCP server for :name', { name: site.name })}</DialogTitle>
                    <DialogDescription>{t('Your AI client reads the statistics of this site and sets up its tracking in the repository of the website, with a token that opens this site only.')}</DialogDescription>
                </DialogHeader>
                <div className="grid gap-4">
                    {mcp.new_token ? (
                        <div className="grid gap-2 rounded-lg border border-success/40 bg-success/5 p-4">
                            <p className="text-sm font-medium">{t('Copy your new token now')}</p>
                            <p className="text-xs text-muted-foreground">{t('It is shown only this once. Keep it like a password: whoever has it can do what it allows.')}</p>
                            <div className="flex items-center gap-2">
                                <code className="min-w-0 flex-1 truncate rounded-md border bg-background px-3 py-2 font-mono text-xs">{mcp.new_token}</code>
                                <CopyButton text={mcp.new_token} />
                            </div>
                        </div>
                    ) : (
                        <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-4">
                            <p className="min-w-0 flex-1 text-sm text-muted-foreground">{t('A token for this site reads its statistics and nothing else: no other site, and nothing about single visitors.')}</p>
                            <Button type="button" onClick={createToken} disabled={creating}>
                                {creating ? <Spinner /> : <KeyRound className="size-4" />}
                                {t('Create a token for this site')}
                            </Button>
                        </div>
                    )}
                    <Tabs defaultValue="claude" className="gap-3">
                        <TabsList>
                            <TabsTrigger value="claude">Claude Code</TabsTrigger>
                            <TabsTrigger value="cursor">Cursor</TabsTrigger>
                            <TabsTrigger value="vscode">VS Code</TabsTrigger>
                        </TabsList>
                        <TabsContent value="claude">
                            <CodeBlock code={claude} />
                        </TabsContent>
                        <TabsContent value="cursor">
                            <CodeBlock code={cursor} />
                        </TabsContent>
                        <TabsContent value="vscode">
                            <CodeBlock code={vscode} />
                        </TabsContent>
                    </Tabs>
                    <p className="text-xs text-muted-foreground">{t('Add it from the repository of the website, and keep the token out of the repository. Then ask in plain words: how the site did this week, which pages are read the most, or to track a signup.')}</p>
                </div>
                <DialogFooter>
                    <Button variant="outline" onClick={() => onOpenChange(false)}>
                        {t('Close')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
