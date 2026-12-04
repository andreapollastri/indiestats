import { Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { AuthCard } from '@/components/auth-card';
import { Field } from '@/components/field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';

export default function ForgotPassword({ status }: { status?: string }) {
    const form = useForm({ email: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post('/forgot-password');
    };

    return (
        <AuthCard
            title={t('Reset your password')}
            description={t('Enter your email and we will send you a link to choose a new password.')}
            footer={
                <Link href="/login" className="underline-offset-4 hover:underline">
                    {t('Back to sign in')}
                </Link>
            }
        >
            {status && <p className="rounded-md bg-success/10 px-3 py-2 text-center text-sm text-success">{status}</p>}
            <form onSubmit={submit} className="grid gap-4">
                <Field label={t('Email')} htmlFor="email" error={form.errors.email}>
                    <Input id="email" type="email" autoComplete="username" autoFocus required value={form.data.email} onChange={(event) => form.setData('email', event.target.value)} />
                </Field>
                <Button type="submit" className="w-full" disabled={form.processing}>
                    {form.processing && <Spinner />}
                    {t('Send the link')}
                </Button>
            </form>
        </AuthCard>
    );
}
