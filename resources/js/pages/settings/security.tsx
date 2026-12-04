import { router, useForm } from '@inertiajs/react';
import { ShieldCheck, ShieldOff } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { toast } from 'sonner';
import { Confirm } from '@/components/confirm';
import { CopyButton } from '@/components/copy-button';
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
import { t } from '@/lib/i18n';

interface Props {
    twoFactor: { available: boolean; enabled: boolean; pending: boolean };
    provider: string | null;
    passwordRules: string;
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
                    {t('Two-factor authentication')}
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
                            <InputOTP maxLength={6} value={code} onChange={setCode} aria-label={t('Authentication code')}>
                                <InputOTPGroup>
                                    {[0, 1, 2, 3, 4, 5].map((index) => (
                                        <InputOTPSlot key={index} index={index} />
                                    ))}
                                </InputOTPGroup>
                            </InputOTP>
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
                title={t('Turn off two-factor authentication?')}
                description={t('Your account will be protected by your password only.')}
                confirmLabel={t('Turn off')}
                destructive
                onConfirm={() => void disable()}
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

export default function Security({ twoFactor, provider, passwordRules }: Props) {
    return (
        <SettingsPage title={t('Security')} description={t('Your password and the second step after it.')}>
            {twoFactor.available && <TwoFactorCard twoFactor={twoFactor} />}
            <PasswordCard passwordRules={passwordRules} provider={provider} />
        </SettingsPage>
    );
}
