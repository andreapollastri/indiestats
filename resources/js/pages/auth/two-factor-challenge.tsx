import { router, useForm } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { AuthCard } from '@/components/auth-card';
import { Field } from '@/components/field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { InputOTP, InputOTPGroup, InputOTPSlot } from '@/components/ui/input-otp';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';

export default function TwoFactorChallenge({ emailCodes = false }: { emailCodes?: boolean }) {
    const [recovery, setRecovery] = useState(false);
    const form = useForm({ code: '', recovery_code: '' });

    const submit = (event?: FormEvent) => {
        event?.preventDefault();
        form.transform((data) => (recovery ? { recovery_code: data.recovery_code } : { code: data.code }));
        form.post('/two-factor-challenge', { onError: () => form.reset() });
    };

    return (
        <AuthCard title={t('Second factor')} description={recovery ? t('Enter one of your recovery codes.') : t('Enter the 6-digit code from your authenticator app.')}>
            <form onSubmit={submit} className="grid gap-4">
                {recovery ? (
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
                <button
                    type="button"
                    className="text-center text-sm text-muted-foreground underline-offset-4 hover:underline"
                    onClick={() => {
                        setRecovery((value) => !value);
                        form.clearErrors();
                    }}
                >
                    {recovery ? t('Use an authentication code') : t('Use a recovery code')}
                </button>
                {emailCodes && (
                    <button type="button" className="text-center text-sm text-muted-foreground underline-offset-4 hover:underline" onClick={() => router.post('/email-code/resend')}>
                        {t('Send me a code by email instead')}
                    </button>
                )}
            </form>
        </AuthCard>
    );
}
