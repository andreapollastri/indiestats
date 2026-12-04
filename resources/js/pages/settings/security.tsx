import { router, useForm } from '@inertiajs/react';
import { usePasskeyRegister } from '@laravel/passkeys/react';
import { KeyRound, Mail, ShieldCheck, ShieldOff, Trash2 } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { toast } from 'sonner';
import { Confirm } from '@/components/confirm';
import { CopyButton } from '@/components/copy-button';
import { DateTime } from '@/components/date-time';
import { Field } from '@/components/field';
import { PasswordInput } from '@/components/password-input';
import { SettingsPage } from '@/components/settings-nav';
import { ToneBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardAction, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { InputOTP, InputOTPGroup, InputOTPSlot } from '@/components/ui/input-otp';
import { Spinner } from '@/components/ui/spinner';
import { request } from '@/lib/http';
import { plural, t } from '@/lib/i18n';

interface Props {
    twoFactor: { available: boolean; enabled: boolean; pending: boolean };
    emailCodes: { enabled: boolean; pending: boolean; email: string };
    passkeys: Array<{ id: number; name: string; last_used_at: string | null; created_at: string | null }> | null;
    provider: string | null;
    passwordRules: string;
}

/** The six boxes of a one-time code. */
function CodeInput({ value, onChange, label, onComplete }: { value: string; onChange: (value: string) => void; label: string; onComplete?: () => void }) {
    return (
        <InputOTP maxLength={6} autoFocus value={value} onChange={onChange} onComplete={onComplete} aria-label={label}>
            <InputOTPGroup>
                {[0, 1, 2, 3, 4, 5].map((index) => (
                    <InputOTPSlot key={index} index={index} />
                ))}
            </InputOTPGroup>
        </InputOTP>
    );
}

/** A 423 means the password confirmation expired: loading the page again asks for it. */
function handle(error: unknown): void {
    if ((error as { status?: number }).status === 423) {
        router.reload();

        return;
    }
    toast.error((error as Error).message || t('Something went wrong. Try again.'));
}

function RecoveryCodes({ codes }: { codes: string[] }) {
    return (
        <div className="grid gap-3">
            <p className="text-sm text-muted-foreground">{t('Keep these codes somewhere safe. Each one signs you in once if you lose your device.')}</p>
            <div className="grid grid-cols-2 gap-x-6 gap-y-1 rounded-md border bg-muted/40 p-4 font-mono text-sm">
                {codes.map((code) => (
                    <span key={code}>{code}</span>
                ))}
            </div>
            <div>
                <CopyButton text={codes.join('\n')} label={t('Copy the codes')} />
            </div>
        </div>
    );
}

function TwoFactorCard({ twoFactor }: { twoFactor: Props['twoFactor'] }) {
    const [setup, setSetup] = useState<{ svg: string; secret: string } | null>(null);
    const [code, setCode] = useState('');
    const [error, setError] = useState<string | null>(null);
    const [codes, setCodes] = useState<string[] | null>(null);
    const [busy, setBusy] = useState(false);
    const [disabling, setDisabling] = useState(false);

    const start = async () => {
        setBusy(true);
        try {
            if (!twoFactor.pending) {
                await request('/user/two-factor-authentication', { method: 'POST' });
            }
            const [qr, key] = await Promise.all([request<{ svg: string }>('/user/two-factor-qr-code'), request<{ secretKey: string }>('/user/two-factor-secret-key')]);
            setSetup({ svg: qr.svg, secret: key.secretKey });
        } catch (failure) {
            handle(failure);
        } finally {
            setBusy(false);
        }
    };

    const confirm = async (event?: FormEvent) => {
        event?.preventDefault();
        setBusy(true);
        setError(null);
        try {
            await request('/user/confirmed-two-factor-authentication', { method: 'POST', body: { code } });
            setCodes(await request<string[]>('/user/two-factor-recovery-codes'));
            setSetup(null);
            setCode('');
            router.reload();
        } catch (failure) {
            if ((failure as { status?: number }).status === 422) {
                setError(t('The code is not valid. Try again with a new one.'));
                setCode('');
            } else {
                handle(failure);
            }
        } finally {
            setBusy(false);
        }
    };

    const cancel = () => {
        setSetup(null);
        setCode('');
        router.post('/settings/security/two-factor/cancel-setup', {}, { preserveScroll: true });
    };

    const showCodes = async (regenerate: boolean) => {
        try {
            if (regenerate) {
                await request('/user/two-factor-recovery-codes', { method: 'POST' });
            }
            setCodes(await request<string[]>('/user/two-factor-recovery-codes'));
        } catch (failure) {
            handle(failure);
        }
    };

    const disable = async () => {
        try {
            await request('/user/two-factor-authentication', { method: 'DELETE' });
            setCodes(null);
            router.reload();
        } catch (failure) {
            handle(failure);
        }
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    {t('Authenticator app')}
                    <ToneBadge tone={twoFactor.enabled ? 'success' : twoFactor.pending ? 'warning' : 'neutral'}>{twoFactor.enabled ? t('on') : twoFactor.pending ? t('to confirm') : t('off')}</ToneBadge>
                </CardTitle>
                <CardDescription>{t('A 6-digit code from an app such as 1Password, Google Authenticator or Authy, asked for after your password.')}</CardDescription>
                <CardAction>
                    {twoFactor.enabled ? (
                        <Button variant="outline" size="sm" className="text-destructive" onClick={() => setDisabling(true)}>
                            <ShieldOff className="size-4" />
                            {t('Turn off')}
                        </Button>
                    ) : (
                        <Button size="sm" onClick={start} disabled={busy}>
                            {busy ? <Spinner /> : <ShieldCheck className="size-4" />}
                            {twoFactor.pending ? t('Finish the setup') : t('Set up')}
                        </Button>
                    )}
                </CardAction>
            </CardHeader>
            {(twoFactor.enabled || codes) && (
                <CardContent className="grid gap-4">
                    {codes ? (
                        <RecoveryCodes codes={codes} />
                    ) : (
                        <div className="flex flex-wrap gap-2">
                            <Button variant="outline" size="sm" onClick={() => void showCodes(false)}>
                                {t('Show recovery codes')}
                            </Button>
                            <Button variant="outline" size="sm" onClick={() => void showCodes(true)}>
                                {t('Generate new recovery codes')}
                            </Button>
                        </div>
                    )}
                </CardContent>
            )}

            <Dialog open={setup !== null} onOpenChange={(open) => !open && setSetup(null)}>
                <DialogContent>
                    <form onSubmit={confirm} className="grid gap-5">
                        <DialogHeader>
                            <DialogTitle>{t('Set up your authenticator app')}</DialogTitle>
                            <DialogDescription>{t('Scan the code with your app, then enter the 6 digits it shows.')}</DialogDescription>
                        </DialogHeader>
                        {setup && (
                            <>
                                <div className="mx-auto rounded-lg border bg-white p-3" dangerouslySetInnerHTML={{ __html: setup.svg }} />
                                <Field label={t('Or enter this key by hand')} htmlFor="setup-key">
                                    <Input id="setup-key" readOnly value={setup.secret} className="font-mono text-xs" onFocus={(event) => event.target.select()} />
                                </Field>
                            </>
                        )}
                        <Field error={error ?? undefined} className="justify-items-center">
                            <CodeInput value={code} onChange={setCode} label={t('Authentication code')} />
                        </Field>
                        <DialogFooter className="gap-2 sm:justify-between">
                            <Button type="button" variant="ghost" onClick={cancel}>
                                {t('Cancel the setup')}
                            </Button>
                            <div className="flex gap-2">
                                <Button type="button" variant="outline" onClick={() => setSetup(null)}>
                                    {t('Later')}
                                </Button>
                                <Button type="submit" disabled={busy || code.length !== 6}>
                                    {busy && <Spinner />}
                                    {t('Confirm')}
                                </Button>
                            </div>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Confirm
                open={disabling}
                onOpenChange={setDisabling}
                title={t('Turn off the authenticator app?')}
                description={t('Your account will be protected by your password only, unless you have a passkey or codes by email.')}
                confirmLabel={t('Turn off')}
                destructive
                onConfirm={() => void disable()}
            />
        </Card>
    );
}

/** Passkeys: fingerprint, face or security key, in place of the password and the code. */
function PasskeysCard({ passkeys }: { passkeys: NonNullable<Props['passkeys']> }) {
    const [adding, setAdding] = useState(false);
    const [name, setName] = useState('');
    const [removing, setRemoving] = useState<NonNullable<Props['passkeys']>[number] | null>(null);
    const passkey = usePasskeyRegister({
        onSuccess: () => {
            setAdding(false);
            setName('');
            toast.success(t('Passkey added.'));
            router.reload();
        },
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        if (name.trim() !== '') {
            void passkey.register(name.trim());
        }
    };

    const remove = async () => {
        if (!removing) {
            return;
        }
        try {
            await request(`/user/passkeys/${removing.id}`, { method: 'DELETE' });
            toast.success(t('Passkey removed.'));
            router.reload();
        } catch (failure) {
            handle(failure);
        } finally {
            setRemoving(null);
        }
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    {t('Passkeys')}
                    <ToneBadge tone={passkeys.length > 0 ? 'success' : 'neutral'}>{passkeys.length > 0 ? plural(passkeys.length, ':count passkey', ':count passkeys') : t('off')}</ToneBadge>
                </CardTitle>
                <CardDescription>{t('Sign in with your fingerprint, your face or a security key, without the password and the code. A passkey cannot be phished.')}</CardDescription>
                <CardAction>
                    <Button size="sm" variant={passkeys.length > 0 ? 'outline' : 'default'} onClick={() => setAdding(true)} disabled={!passkey.isSupported}>
                        <KeyRound className="size-4" />
                        {t('Add a passkey')}
                    </Button>
                </CardAction>
            </CardHeader>
            {(!passkey.isSupported || passkeys.length > 0) && (
                <CardContent className="grid gap-2">
                    {!passkey.isSupported && <p className="text-sm text-muted-foreground">{t('This browser does not support passkeys.')}</p>}
                    {passkeys.map((item) => (
                        <div key={item.id} className="flex min-w-0 items-center justify-between gap-4 rounded-md border px-3 py-2.5">
                            <div className="min-w-0">
                                <p className="truncate text-sm font-medium">{item.name}</p>
                                <p className="text-xs text-muted-foreground">
                                    {t('added')} <DateTime value={item.created_at} relative /> ·{' '}
                                    {item.last_used_at ? (
                                        <>
                                            {t('last used')} <DateTime value={item.last_used_at} relative />
                                        </>
                                    ) : (
                                        t('never used')
                                    )}
                                </p>
                            </div>
                            <Button variant="ghost" size="icon" className="size-8 text-destructive" aria-label={t('Remove :name', { name: item.name })} onClick={() => setRemoving(item)}>
                                <Trash2 className="size-4" />
                            </Button>
                        </div>
                    ))}
                </CardContent>
            )}

            <Dialog open={adding} onOpenChange={setAdding}>
                <DialogContent>
                    <form onSubmit={submit} className="grid gap-5">
                        <DialogHeader>
                            <DialogTitle>{t('Add a passkey')}</DialogTitle>
                            <DialogDescription>{t('Give it a name you will recognise, then follow your browser.')}</DialogDescription>
                        </DialogHeader>
                        <Field label={t('Name')} htmlFor="passkey-name" error={passkey.error ?? undefined} hint={t('For example “MacBook” or “YubiKey”.')}>
                            <Input id="passkey-name" autoFocus required maxLength={255} value={name} onChange={(event) => setName(event.target.value)} />
                        </Field>
                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setAdding(false)}>
                                {t('Cancel')}
                            </Button>
                            <Button type="submit" disabled={passkey.isLoading || name.trim() === ''}>
                                {passkey.isLoading && <Spinner />}
                                {t('Continue')}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Confirm
                open={removing !== null}
                onOpenChange={(open) => !open && setRemoving(null)}
                title={t('Remove this passkey?')}
                description={t('“:name” will no longer sign you in.', { name: removing?.name })}
                confirmLabel={t('Remove')}
                destructive
                onConfirm={() => void remove()}
            />
        </Card>
    );
}

/** Codes by email: switched on once a code sent to the mailbox has come back. */
function EmailCodesCard({ emailCodes, appEnabled }: { emailCodes: Props['emailCodes']; appEnabled: boolean }) {
    const [asking, setAsking] = useState(false);
    const [disabling, setDisabling] = useState(false);
    const [sending, setSending] = useState(false);
    const form = useForm({ code: '' });

    const send = () => {
        form.clearErrors();
        router.post(
            '/settings/security/email-codes',
            {},
            {
                preserveScroll: true,
                onStart: () => setSending(true),
                onFinish: () => setSending(false),
                onSuccess: (page) => setAsking((page.props as unknown as Props).emailCodes.pending),
            },
        );
    };

    const confirm = (event?: FormEvent) => {
        event?.preventDefault();
        form.put('/settings/security/email-codes', { preserveScroll: true, onSuccess: () => setAsking(false), onFinish: () => form.reset() });
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    {t('Codes by email')}
                    <ToneBadge tone={emailCodes.enabled ? 'success' : 'neutral'}>{emailCodes.enabled ? t('on') : t('off')}</ToneBadge>
                </CardTitle>
                <CardDescription>
                    {t('A 6-digit code sent to :email, asked for after your password.', { email: emailCodes.email })}{' '}
                    {appEnabled && emailCodes.enabled ? t('Your authenticator app is asked first; the email is there when the app is not at hand.') : t('Simpler than an app, and as safe as your mailbox.')}
                </CardDescription>
                <CardAction>
                    {emailCodes.enabled ? (
                        <Button variant="outline" size="sm" className="text-destructive" onClick={() => setDisabling(true)}>
                            <ShieldOff className="size-4" />
                            {t('Turn off')}
                        </Button>
                    ) : (
                        <Button size="sm" variant="outline" onClick={send} disabled={sending}>
                            {sending ? <Spinner /> : <Mail className="size-4" />}
                            {t('Turn on')}
                        </Button>
                    )}
                </CardAction>
            </CardHeader>

            <Dialog open={asking} onOpenChange={setAsking}>
                <DialogContent>
                    <form onSubmit={confirm} className="grid gap-5">
                        <DialogHeader>
                            <DialogTitle>{t('Enter the code we sent you')}</DialogTitle>
                            <DialogDescription>{t('We sent a 6-digit code to :email: it proves your mailbox receives them.', { email: emailCodes.email })}</DialogDescription>
                        </DialogHeader>
                        <Field error={form.errors.code} className="justify-items-center">
                            <CodeInput value={form.data.code} onChange={(value) => form.setData('code', value)} label={t('Code from the email')} />
                        </Field>
                        <DialogFooter className="gap-2 sm:justify-between">
                            <Button type="button" variant="ghost" onClick={send} disabled={sending}>
                                {t('Send a new code')}
                            </Button>
                            <Button type="submit" disabled={form.processing || form.data.code.length !== 6}>
                                {form.processing && <Spinner />}
                                {t('Confirm')}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Confirm
                open={disabling}
                onOpenChange={setDisabling}
                title={t('Turn off codes by email?')}
                description={t('You will no longer be asked for a code from your mailbox after your password.')}
                confirmLabel={t('Turn off')}
                destructive
                onConfirm={() => router.delete('/settings/security/email-codes', { preserveScroll: true, onFinish: () => setDisabling(false) })}
            />
        </Card>
    );
}

function PasswordCard({ passwordRules, provider }: { passwordRules: string; provider: string | null }) {
    const form = useForm({ current_password: '', password: '', password_confirmation: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put('/settings/password', { preserveScroll: true, onSuccess: () => form.reset(), onError: () => form.reset('password', 'password_confirmation') });
    };

    return (
        <form onSubmit={submit}>
            <Card>
                <CardHeader>
                    <CardTitle>{t('Password')}</CardTitle>
                    <CardDescription>
                        {provider ? t('You signed in with :name. A password lets you in when the provider is not available.', { name: provider }) : t('Use a long password that you do not use anywhere else.')}
                    </CardDescription>
                </CardHeader>
                <CardContent className="grid gap-5">
                    <Field label={t('Current password')} htmlFor="current_password" error={form.errors.current_password}>
                        <PasswordInput id="current_password" autoComplete="current-password" required value={form.data.current_password} onChange={(event) => form.setData('current_password', event.target.value)} />
                    </Field>
                    <div className="grid gap-5 sm:grid-cols-2">
                        <Field label={t('New password')} htmlFor="new_password" error={form.errors.password}>
                            <PasswordInput id="new_password" autoComplete="new-password" passwordrules={passwordRules} required value={form.data.password} onChange={(event) => form.setData('password', event.target.value)} />
                        </Field>
                        <Field label={t('Confirm password')} htmlFor="password_confirmation" error={form.errors.password_confirmation}>
                            <PasswordInput id="password_confirmation" autoComplete="new-password" required value={form.data.password_confirmation} onChange={(event) => form.setData('password_confirmation', event.target.value)} />
                        </Field>
                    </div>
                </CardContent>
                <CardFooter className="justify-end border-t">
                    <Button type="submit" disabled={form.processing}>
                        {form.processing && <Spinner />}
                        {t('Change password')}
                    </Button>
                </CardFooter>
            </Card>
        </form>
    );
}

export default function Security({ twoFactor, emailCodes, passkeys, provider, passwordRules }: Props) {
    const protectedBySecondFactor = twoFactor.enabled || emailCodes.enabled || (passkeys?.length ?? 0) > 0;

    return (
        <SettingsPage title={t('Security')} description={t('Your password, and the second factor that keeps your account safe if the password leaks.')}>
            {!protectedBySecondFactor && (
                <div className="flex gap-3 rounded-lg border border-warning/40 bg-warning/10 p-4 text-sm">
                    <ShieldCheck className="mt-0.5 size-4 shrink-0 text-warning" />
                    <p>{t('Only your password protects this account. Add a second factor: an authenticator app, a passkey or codes by email.')}</p>
                </div>
            )}
            {twoFactor.available && <TwoFactorCard twoFactor={twoFactor} />}
            {passkeys !== null && <PasskeysCard passkeys={passkeys} />}
            <EmailCodesCard emailCodes={emailCodes} appEnabled={twoFactor.enabled} />
            <PasswordCard passwordRules={passwordRules} provider={provider} />
        </SettingsPage>
    );
}
