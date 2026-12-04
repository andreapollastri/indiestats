import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { AuthCard } from '@/components/auth-card';
import { Field } from '@/components/field';
import { PasswordInput } from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';

export default function ResetPassword({ email, token, passwordRules }: { email: string; token: string; passwordRules: string }) {
    const form = useForm({ token, email: email ?? '', password: '', password_confirmation: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post('/reset-password', { onFinish: () => form.reset('password', 'password_confirmation') });
    };

    return (
        <AuthCard title={t('Choose a new password')}>
            <form onSubmit={submit} className="grid gap-4">
                <Field label={t('Email')} htmlFor="email" error={form.errors.email}>
                    <Input id="email" type="email" autoComplete="username" value={form.data.email} readOnly />
                </Field>
                <Field label={t('New password')} htmlFor="password" error={form.errors.password}>
                    <PasswordInput id="password" autoComplete="new-password" passwordrules={passwordRules} autoFocus required value={form.data.password} onChange={(event) => form.setData('password', event.target.value)} />
                </Field>
                <Field label={t('Confirm password')} htmlFor="password_confirmation" error={form.errors.password_confirmation}>
                    <PasswordInput id="password_confirmation" autoComplete="new-password" required value={form.data.password_confirmation} onChange={(event) => form.setData('password_confirmation', event.target.value)} />
                </Field>
                <Button type="submit" className="w-full" disabled={form.processing}>
                    {form.processing && <Spinner />}
                    {t('Save password')}
                </Button>
            </form>
        </AuthCard>
    );
}
