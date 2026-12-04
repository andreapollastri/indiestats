import { router } from '@inertiajs/react';
import { Info, RefreshCw, TriangleAlert } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Confirm } from '@/components/confirm';
import { DateTime } from '@/components/date-time';
import { Page } from '@/components/page';
import { ToneBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import { request } from '@/lib/http';
import { t } from '@/lib/i18n';

interface Props {
    enabled: boolean;
    managed: boolean;
    layout: string | null;
    schedulerRunning: boolean;
    version: string;
    installed: string;
    installedUrl: string | null;
    available: string | null;
    newest: string | null;
    newestUrl: string | null;
    waiting: string | null;
    checkedAt: string | null;
    channel: string;
    automatic: boolean;
    time: string;
    busy: boolean;
    running: boolean;
    last: { status: string | null; message: string | null; finishedAt: string | null; automatic: boolean; log: string[] };
}

function Notice({ tone, children }: { tone: 'info' | 'warning'; children: React.ReactNode }) {
    const Icon = tone === 'warning' ? TriangleAlert : Info;

    return (
        <div className={tone === 'warning' ? 'flex gap-3 rounded-lg border border-warning/40 bg-warning/10 p-4 text-sm' : 'flex gap-3 rounded-lg border bg-muted/40 p-4 text-sm'}>
            <Icon className={tone === 'warning' ? 'mt-0.5 size-4 shrink-0 text-warning' : 'mt-0.5 size-4 shrink-0 text-muted-foreground'} />
            <p>{children}</p>
        </div>
    );
}

export default function Updates(props: Props) {
    const [confirm, setConfirm] = useState<'update' | 'force' | null>(null);
    const [message, setMessage] = useState<string | null>(null);
    const [logOpen, setLogOpen] = useState(props.last.status === 'failed');

    // While an update is under way, follow it; reload the page once it is over.
    useEffect(() => {
        if (!props.busy) {
            return;
        }
        const timer = setInterval(() => {
            request<{ busy: boolean; running: boolean; message: string | null }>('/updates/status')
                .then((status) => {
                    setMessage(status.running ? status.message : null);
                    if (!status.busy) {
                        router.reload();
                    }
                })
                .catch(() => undefined);
        }, 3000);

        return () => clearInterval(timer);
    }, [props.busy]);

    const post = (url: string, data: Record<string, string | boolean> = {}, method: 'post' | 'put' = 'post') => router[method](url, data, { preserveScroll: true });
    const lastTone = props.last.status === 'failed' ? 'danger' : props.last.status === 'ok' || props.last.status === 'up-to-date' ? 'success' : 'neutral';
    const lastLabel = props.last.status === 'ok' ? t('updated') : props.last.status === 'up-to-date' ? t('up to date') : props.last.status === 'failed' ? t('failed') : (props.last.status ?? '');

    return (
        <Page
            title={t('Updates')}
            description={t('The release IndieStats runs, the builds it follows and its nightly update.')}
            actions={
                <>
                    <Button variant="outline" disabled={!props.managed} onClick={() => post('/updates/check')}>
                        <RefreshCw className="size-4" />
                        {t('Check now')}
                    </Button>
                    <Button variant="outline" disabled={!props.managed || props.busy} onClick={() => setConfirm('force')}>
                        {t('Force update')}
                    </Button>
                    {props.available && (
                        <Button disabled={!props.managed || props.busy} onClick={() => setConfirm('update')}>
                            {t('Update to :build', { build: props.available })}
                        </Button>
                    )}
                </>
            }
        >
            {props.busy && (
                <div className="flex items-center gap-3 rounded-lg border bg-muted/40 p-4 text-sm">
                    <Spinner />
                    {props.running ? (message ?? t('The update is running…')) : t('The update starts within a minute…')}
                </div>
            )}
            {!props.managed && (
                <Notice tone="info">
                    {props.enabled
                        ? t('IndieStats updates itself when it is a git checkout, or a release of a deploy (releases/, current, shared/, as Cipi and Deployer make them). This installation is neither: update it the way it was installed.')
                        : t('Updates are off on this installation (a local environment, or APP_UPDATES=false): update it with git.')}
                </Notice>
            )}
            {props.managed && !props.schedulerRunning && (
                <Notice tone="warning">{t('The scheduler has not run in the last few minutes. Updates asked for here, and the nightly one, start from it: check the cron entry that runs "php artisan schedule:run" every minute.')}</Notice>
            )}

            <div className="grid gap-4 lg:grid-cols-3">
                <Card>
                    <CardHeader>
                        <CardDescription>{t('Installed')}</CardDescription>
                        <CardTitle className="text-2xl">{props.version}</CardTitle>
                    </CardHeader>
                    <CardContent className="text-sm">
                        <span className="text-muted-foreground">{t('Build')} </span>
                        {props.installedUrl ? (
                            <a href={props.installedUrl} target="_blank" rel="noopener noreferrer" className="font-mono underline underline-offset-4">
                                {props.installed}
                            </a>
                        ) : (
                            <span className="font-mono">{props.installed || '—'}</span>
                        )}
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader>
                        <CardDescription>{props.channel === 'beta' ? t('Newest on main') : t('Newest release')}</CardDescription>
                        <CardTitle className="text-2xl">
                            {props.newest && props.newestUrl ? (
                                <a href={props.newestUrl} target="_blank" rel="noopener noreferrer" className="hover:underline">
                                    {props.newest}
                                </a>
                            ) : (
                                '—'
                            )}
                        </CardTitle>
                        {(props.available !== null || (props.checkedAt !== null && props.waiting === null)) && (
                            <CardAction>
                                <ToneBadge tone={props.available ? 'warning' : 'success'}>{props.available ? t('update available') : t('up to date')}</ToneBadge>
                            </CardAction>
                        )}
                    </CardHeader>
                    <CardContent className="grid gap-1 text-sm text-muted-foreground">
                        <span>
                            {props.checkedAt ? (
                                <>
                                    {t('Checked')} <DateTime value={props.checkedAt} relative />
                                </>
                            ) : (
                                t('Not checked yet')
                            )}
                        </span>
                        {props.waiting && <span>{props.waiting}</span>}
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader>
                        <CardDescription>{t('Automatic updates')}</CardDescription>
                        <CardTitle className="text-2xl">{props.automatic ? t('Every night at :time', { time: props.time }) : t('Off')}</CardTitle>
                        <CardAction>
                            <Button variant="outline" size="sm" disabled={!props.managed} onClick={() => post('/updates/automatic', { auto: !props.automatic }, 'put')}>
                                {props.automatic ? t('Turn off') : t('Turn on')}
                            </Button>
                        </CardAction>
                    </CardHeader>
                    <CardContent className="text-sm text-muted-foreground">{t('The nightly run installs the newest build of the channel when there is one.')}</CardContent>
                </Card>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle>{t('Channel')}</CardTitle>
                    <CardDescription>
                        {props.channel === 'beta'
                            ? t('Beta tester mode: IndieStats follows the main branch and installs every new commit on it, before it becomes a release.')
                            : t('Stable: IndieStats installs the release tags (MAJOR.MINOR.PATCH) and nothing in between.')}
                    </CardDescription>
                    <CardAction className="flex gap-2">
                        <Button variant={props.channel === 'stable' ? 'default' : 'outline'} size="sm" disabled={!props.managed || props.channel === 'stable'} onClick={() => post('/updates/channel', { channel: 'stable' }, 'put')}>
                            {t('Stable releases')}
                        </Button>
                        <Button variant={props.channel === 'beta' ? 'default' : 'outline'} size="sm" disabled={!props.managed || props.channel === 'beta'} onClick={() => post('/updates/channel', { channel: 'beta' }, 'put')}>
                            {t('Beta (main branch)')}
                        </Button>
                    </CardAction>
                </CardHeader>
                <CardContent className="text-sm text-muted-foreground">
                    {t('Neither channel goes backwards: back on stable after beta, IndieStats keeps its main build until a release contains it.')}
                </CardContent>
            </Card>

            {props.last.status && props.last.status !== 'running' && (
                <Card>
                    <CardHeader>
                        <CardTitle className="flex flex-wrap items-center gap-2">
                            {t('Last update')}
                            <ToneBadge tone={lastTone}>{lastLabel}</ToneBadge>
                            {props.last.automatic && <ToneBadge>{t('nightly')}</ToneBadge>}
                        </CardTitle>
                        <CardDescription>{props.last.finishedAt && <DateTime value={props.last.finishedAt} />}</CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-3 text-sm">
                        {props.last.message && <p>{props.last.message}</p>}
                        {props.last.log.length > 0 && (
                            <div className="grid gap-2">
                                <button type="button" className="w-fit text-sm text-muted-foreground underline underline-offset-4" onClick={() => setLogOpen((value) => !value)}>
                                    {logOpen ? t('Hide log') : t('Show log')}
                                </button>
                                {logOpen && <pre className="max-h-96 overflow-auto rounded-md bg-neutral-950 p-3 text-xs leading-relaxed text-neutral-100">{props.last.log.join('\n')}</pre>}
                            </div>
                        )}
                        {props.last.status === 'failed' && (
                            <p className="text-muted-foreground">{t('The previous build and its database are back in place. The full log is in storage/app/updates/update.log.')}</p>
                        )}
                    </CardContent>
                </Card>
            )}

            <Confirm
                open={confirm !== null}
                onOpenChange={(open) => !open && setConfirm(null)}
                title={confirm === 'force' ? t('Force update') : t('Update to :build', { build: props.available })}
                description={
                    confirm === 'force'
                        ? t('Force an update now? IndieStats installs the newest build of its channel even when it is the one already installed, with the same database backup and the same checks.')
                        : t('Update IndieStats to :build now? It backs up the database, installs and migrates the new build, and puts everything back if a step fails.', { build: props.available })
                }
                confirmLabel={confirm === 'force' ? t('Force update') : t('Update')}
                onConfirm={() => {
                    post('/updates', { force: confirm === 'force' });
                    setConfirm(null);
                }}
            />
        </Page>
    );
}
