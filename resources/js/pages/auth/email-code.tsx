import { Link, router, useForm } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { AuthCard } from '@/components/auth-card';
import { Field } from '@/components/field';
import { Button } from '@/components/ui/button';
import { InputOTP, InputOTPGroup, InputOTPSlot } from '@/components/ui/input-otp';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';

interface Props {
    email: string;
    minutes: number;
    status?: string;
    pending: boolean;
}

/** The code sent by email after the password, for whoever uses it as second factor. */
export default function EmailCode({ email, minutes, status, pending }: Props) {
    const form = useForm({ code: '' });
    const [sending, setSending] = useState(false);

    const submit = (event?: FormEvent) => {
        event?.preventDefault();
        form.post('/email-code', { onError: () => form.reset() });
    };

    const resend = () => {
        form.clearErrors();
        router.post('/email-code/resend', {}, { onStart: () => setSending(true), onFinish: () => setSending(false), onError: (errors) => form.setError('code', errors.code) });
    };

    return (
        <AuthCard
            title={t('Check your email')}
            description={pending ? t('We sent a 6-digit code to :email. It works for :minutes minutes.', { email, minutes }) : t('The code we sent to :email has expired. Ask for a new one.', { email })}
            footer={
                <Link href="/login" className="underline-offset-4 hover:underline">
                    {t('Back to sign in')}
                </Link>
            }
        >
            <form onSubmit={submit} className="grid gap-4">
                {status && <p className="rounded-md bg-success/10 px-3 py-2 text-center text-sm text-success">{status}</p>}
                <Field error={form.errors.code} className="justify-items-center">
                    <InputOTP
                        maxLength={6}
                        autoFocus
                        value={form.data.code}
                        onChange={(value) => form.setData('code', value)}
                        onComplete={() => setTimeout(() => submit(), 0)}
                        aria-label={t('Code from the email')}
                    >
                        <InputOTPGroup>
                            {[0, 1, 2, 3, 4, 5].map((index) => (
                                <InputOTPSlot key={index} index={index} />
                            ))}
                        </InputOTPGroup>
                    </InputOTP>
                </Field>
                <Button type="submit" className="w-full" disabled={form.processing || form.data.code.length !== 6}>
                    {form.processing && <Spinner />}
                    {t('Continue')}
                </Button>
                <button type="button" className="text-center text-sm text-muted-foreground underline-offset-4 hover:underline disabled:opacity-60" disabled={sending} onClick={resend}>
                    {t('Send a new code')}
                </button>
            </form>
        </AuthCard>
    );
}
