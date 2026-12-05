import { router, useForm } from '@inertiajs/react';
import { usePasskeyVerify } from '@laravel/passkeys/react';
import { KeyRound, Mail, Smartphone } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { AuthCard } from '@/components/auth-card';
import { Field } from '@/components/field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { InputOTP, InputOTPGroup, InputOTPSlot } from '@/components/ui/input-otp';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';

interface Props {
    /** The account has an authenticator app: its code (or a recovery code) is the default way. */
    authenticatorApp?: boolean;
    /** The account has passkeys or security keys: one of them can be the second factor. */
    passkeys?: boolean;
    /** The account receives codes by email. */
    emailCodes?: boolean;
}

type Method = 'app' | 'recovery' | 'passkey';

export default function TwoFactorChallenge({ authenticatorApp = true, passkeys = false, emailCodes = false }: Props) {
    const [method, setMethod] = useState<Method>(authenticatorApp ? 'app' : 'passkey');
    const form = useForm({ code: '', recovery_code: '' });
    const passkey = usePasskeyVerify({
        routes: { options: '/two-factor-challenge/passkey/options', submit: '/two-factor-challenge/passkey' },
        onSuccess: (response) => router.visit((response as { redirect?: string }).redirect ?? '/'),
    });

    const submit = (event?: FormEvent) => {
        event?.preventDefault();
        form.transform((data) => (method === 'recovery' ? { recovery_code: data.recovery_code } : { code: data.code }));
        form.post('/two-factor-challenge', { onError: () => form.reset() });
    };

    const switchTo = (next: Method) => {
        setMethod(next);
        form.clearErrors();
    };

    const description = {
        app: t('Enter the 6-digit code from your authenticator app.'),
        recovery: t('Enter one of your recovery codes.'),
        passkey: t('Use a passkey or a security key of this account.'),
    }[method];

    const linkClass = 'inline-flex items-center justify-center gap-1.5 text-center text-sm text-muted-foreground underline-offset-4 hover:underline';

    return (
        <AuthCard title={t('Second factor')} description={description}>
            {method === 'passkey' ? (
                <div className="grid gap-4">
                    <Button type="button" className="w-full" onClick={passkey.verify} disabled={passkey.isLoading || !passkey.isSupported} autoFocus>
                        {passkey.isLoading ? <Spinner /> : <KeyRound className="size-4" />}
                        {t('Use a passkey')}
                    </Button>
                    {!passkey.isSupported && <p className="text-center text-xs text-muted-foreground">{t('This browser cannot use passkeys.')}</p>}
                    {passkey.error && <p className="text-center text-xs font-medium text-destructive">{passkey.error}</p>}
                </div>
            ) : (
                <form onSubmit={submit} className="grid gap-4">
                    {method === 'recovery' ? (
                        <Field label={t('Recovery code')} htmlFor="recovery_code" error={form.errors.recovery_code}>
                            <Input id="recovery_code" autoComplete="one-time-code" autoFocus required value={form.data.recovery_code} onChange={(event) => form.setData('recovery_code', event.target.value)} />
                        </Field>
                    ) : (
                        <Field error={form.errors.code} className="justify-items-center">
                            <InputOTP
                                maxLength={6}
                                autoFocus
                                value={form.data.code}
                                onChange={(value) => form.setData('code', value)}
                                onComplete={() => setTimeout(() => submit(), 0)}
                                aria-label={t('Authentication code')}
                            >
                                <InputOTPGroup>
                                    {[0, 1, 2, 3, 4, 5].map((index) => (
                                        <InputOTPSlot key={index} index={index} />
                                    ))}
                                </InputOTPGroup>
                            </InputOTP>
                        </Field>
                    )}
                    <Button type="submit" className="w-full" disabled={form.processing}>
                        {form.processing && <Spinner />}
                        {t('Continue')}
                    </Button>
                </form>
            )}

            <div className="mt-4 grid gap-2">
                {authenticatorApp && method !== 'app' && (
                    <button type="button" className={linkClass} onClick={() => switchTo('app')}>
                        <Smartphone className="size-3.5" />
                        {t('Use an authentication code')}
                    </button>
                )}
                {passkeys && method !== 'passkey' && (
                    <button type="button" className={linkClass} onClick={() => switchTo('passkey')}>
                        <KeyRound className="size-3.5" />
                        {t('Use a passkey or a security key')}
                    </button>
                )}
                {authenticatorApp && method !== 'recovery' && (
                    <button type="button" className={linkClass} onClick={() => switchTo('recovery')}>
                        {t('Use a recovery code')}
                    </button>
                )}
                {emailCodes && (
                    <button type="button" className={linkClass} onClick={() => router.post('/email-code/resend')}>
                        <Mail className="size-3.5" />
                        {t('Send me a code by email instead')}
                    </button>
                )}
            </div>
        </AuthCard>
    );
}
