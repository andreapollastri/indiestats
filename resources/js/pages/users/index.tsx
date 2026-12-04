import { Link, router } from '@inertiajs/react';
import { Fingerprint, KeyRound, Mail, MoreHorizontal, Pencil, Plus, Search, ShieldCheck, ShieldOff, Trash2, Users } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { initials } from '@/components/app-sidebar';
import { Confirm } from '@/components/confirm';
import { DateTime } from '@/components/date-time';
import { Page } from '@/components/page';
import { ToneBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import { plural, t } from '@/lib/i18n';
import { roleName } from '@/lib/roles';
import type { Paginated } from '@/types';

interface UserRow {
    id: number;
    name: string;
    email: string;
    role: string | null;
    locale: string;
    two_factor_enabled: boolean;
    email_codes: boolean;
    passkeys: number;
    sites_count: number | null;
    sso: string[];
    last_login_at: string | null;
    is_self: boolean;
}

function hasSecondFactor(user: UserRow): boolean {
    return user.two_factor_enabled || user.email_codes || user.passkeys > 0;
}

/** The second factors of a user, as small icons next to the name. */
function SecondFactors({ user }: { user: UserRow }) {
    const methods = [
        user.two_factor_enabled && { key: 'app', icon: ShieldCheck, label: t('Authenticator app') },
        user.passkeys > 0 && { key: 'passkeys', icon: KeyRound, label: plural(user.passkeys, ':count passkey', ':count passkeys') },
        user.email_codes && { key: 'email', icon: Mail, label: t('Codes by email') },
    ].filter((method) => method !== false);

    return methods.map(({ key, icon: Icon, label }) => (
        <Tooltip key={key}>
            <TooltipTrigger asChild>
                <Icon className="size-3.5 text-success" aria-label={label} />
            </TooltipTrigger>
            <TooltipContent>{label}</TooltipContent>
        </Tooltip>
    ));
}

export default function UsersIndex({ users, search }: { users: Paginated<UserRow>; search: string }) {
    const [typed, setTyped] = useState(search);
    const [deleting, setDeleting] = useState<UserRow | null>(null);
    const [resetting, setResetting] = useState<UserRow | null>(null);
    const first = useRef(true);

    useEffect(() => {
        if (first.current) {
            first.current = false;

            return;
        }
        const timer = setTimeout(() => router.get('/users', typed ? { search: typed } : {}, { preserveState: true, preserveScroll: true, replace: true }), 300);

        return () => clearTimeout(timer);
    }, [typed]);

    return (
        <Page
            title={t('Users')}
            description={t('Administrators see and manage everything; base users see the sites assigned to them.')}
            actions={
                <Button asChild>
                    <Link href="/users/create">
                        <Plus className="size-4" />
                        {t('Add user')}
                    </Link>
                </Button>
            }
        >
            <Card className="gap-0 py-0">
                <div className="flex items-center gap-2 border-b p-3">
                    <div className="relative w-full max-w-xs">
                        <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input value={typed} onChange={(event) => setTyped(event.target.value)} placeholder={t('Search by name or email…')} className="pl-8" aria-label={t('Search by name or email…')} />
                    </div>
                    <span className="ml-auto text-xs text-muted-foreground">{plural(users.total, ':count user', ':count users')}</span>
                </div>
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead className="pl-4">{t('User')}</TableHead>
                            <TableHead>{t('Role')}</TableHead>
                            <TableHead className="hidden md:table-cell">{t('Sites')}</TableHead>
                            <TableHead className="hidden lg:table-cell">{t('Last login')}</TableHead>
                            <TableHead className="w-12" />
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {users.data.map((user) => (
                            <TableRow key={user.id}>
                                <TableCell className="pl-4">
                                    <div className="flex items-center gap-3">
                                        <div className="flex size-8 shrink-0 items-center justify-center rounded-full bg-muted text-xs font-semibold">{initials(user.name)}</div>
                                        <div className="min-w-0">
                                            <div className="flex items-center gap-1.5 font-medium">
                                                {user.name}
                                                {user.is_self && <span className="text-xs font-normal text-muted-foreground">({t('you')})</span>}
                                                <SecondFactors user={user} />
                                                {user.sso.length > 0 && (
                                                    <Tooltip>
                                                        <TooltipTrigger asChild>
                                                            <Fingerprint className="size-3.5 text-muted-foreground" aria-label={t('Signs in with single sign-on')} />
                                                        </TooltipTrigger>
                                                        <TooltipContent>{t('Signs in with single sign-on')}</TooltipContent>
                                                    </Tooltip>
                                                )}
                                            </div>
                                            <div className="truncate text-xs text-muted-foreground">{user.email}</div>
                                        </div>
                                    </div>
                                </TableCell>
                                <TableCell>
                                    <ToneBadge tone={user.role === 'admin' ? 'brand' : 'neutral'}>{roleName(user.role)}</ToneBadge>
                                </TableCell>
                                <TableCell className="hidden text-sm text-muted-foreground md:table-cell">{user.sites_count === null ? t('All sites') : plural(user.sites_count, ':count site', ':count sites')}</TableCell>
                                <TableCell className="hidden text-sm lg:table-cell">
                                    <DateTime value={user.last_login_at} />
                                </TableCell>
                                <TableCell className="pr-4 text-right">
                                    <DropdownMenu>
                                        <DropdownMenuTrigger asChild>
                                            <Button variant="ghost" size="icon-sm" aria-label={t('Actions for :name', { name: user.name })}>
                                                <MoreHorizontal />
                                            </Button>
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent align="end">
                                            <DropdownMenuItem asChild>
                                                <Link href={`/users/${user.id}/edit`}>
                                                    <Pencil />
                                                    {t('Edit')}
                                                </Link>
                                            </DropdownMenuItem>
                                            {!user.is_self && hasSecondFactor(user) && (
                                                <DropdownMenuItem onClick={() => setResetting(user)}>
                                                    <ShieldOff />
                                                    {t('Remove the second factor')}
                                                </DropdownMenuItem>
                                            )}
                                            {!user.is_self && (
                                                <>
                                                    <DropdownMenuSeparator />
                                                    <DropdownMenuItem variant="destructive" onClick={() => setDeleting(user)}>
                                                        <Trash2 />
                                                        {t('Delete')}
                                                    </DropdownMenuItem>
                                                </>
                                            )}
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                </TableCell>
                            </TableRow>
                        ))}
                        {users.data.length === 0 && (
                            <TableRow>
                                <TableCell colSpan={5} className="py-10 text-center text-muted-foreground">
                                    <Users className="mx-auto mb-2 size-5" />
                                    {t('No user matches the search.')}
                                </TableCell>
                            </TableRow>
                        )}
                    </TableBody>
                </Table>
                {users.last_page > 1 && (
                    <div className="flex items-center justify-between gap-2 border-t px-4 py-2 text-xs text-muted-foreground">
                        <span>
                            {users.from}–{users.to} / {users.total}
                        </span>
                        <div className="flex gap-1">
                            {users.links.map((link, index) =>
                                link.url ? (
                                    <Button key={index} variant={link.active ? 'secondary' : 'ghost'} size="xs" asChild>
                                        <Link href={link.url} preserveScroll dangerouslySetInnerHTML={{ __html: link.label }} />
                                    </Button>
                                ) : null,
                            )}
                        </div>
                    </div>
                )}
            </Card>

            <Confirm
                open={resetting !== null}
                onOpenChange={(open) => !open && setResetting(null)}
                title={t('Remove the second factor of :name?', { name: resetting?.name ?? '' })}
                description={t('For somebody who lost the phone or the mailbox: the authenticator app, its recovery codes, codes by email and passkeys are removed, and the password alone signs them in until they add a second factor again.')}
                confirmLabel={t('Remove')}
                destructive
                onConfirm={() => resetting && router.post(`/users/${resetting.id}/second-factor/reset`, {}, { preserveScroll: true, onFinish: () => setResetting(null) })}
            />

            <Confirm
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                title={t('Delete :name?', { name: deleting?.name ?? '' })}
                description={t('They can no longer sign in, and their API tokens stop working. Someone who created sites cannot be deleted.')}
                confirmLabel={t('Delete')}
                destructive
                onConfirm={() => deleting && router.delete(`/users/${deleting.id}`, { preserveScroll: true, onFinish: () => setDeleting(null) })}
            />
        </Page>
    );
}
