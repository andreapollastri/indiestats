import { router, useForm } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { useEffect, useState, type FormEvent } from 'react';
import { CodeBlock } from '@/components/copy-button';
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
                <p className="text-sm text-muted-foreground">{t('Paste it before </body> on every page, or once in the shared layout. No cookie banner is needed: IndieStats sets no cookies.')}</p>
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
