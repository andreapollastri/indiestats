import { useForm, usePage } from '@inertiajs/react';
import { LogIn } from 'lucide-react';
import type { FormEvent } from 'react';
import { AuthCard } from '@/components/auth-card';
import { Field } from '@/components/field';
import { PasswordInput } from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';

export default function ConfirmPassword({ provider }: { provider: { slug: string; name: string } | null }) {
    const { errors } = usePage().props;
    const form = useForm({ password: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post('/user/confirm-password', { onFinish: () => form.reset() });
    };

    return (
        <AuthCard
            title={t('Confirm it is you')}
            description={provider ? t('This is a protected area. Confirm with :name or with your password to continue.', { name: provider.name }) : t('This is a protected area. Confirm your password to continue.')}
        >
            {errors.sso && (
                <p className="rounded-md bg-destructive/10 px-3 py-2 text-center text-sm font-medium text-destructive" role="alert">
                    {errors.sso}
                </p>
            )}
            {provider && (
                <>
                    <Button className="w-full" asChild>
                        <a href={`/auth/sso/${provider.slug}`}>
                            <LogIn className="size-4" />
                            {t('Continue with :name', { name: provider.name })}
                        </a>
                    </Button>
                    <div className="flex items-center gap-3 text-xs text-muted-foreground uppercase">
                        <span className="h-px flex-1 bg-border" />
                        {t('or')}
                        <span className="h-px flex-1 bg-border" />
                    </div>
                </>
            )}
            <form onSubmit={submit} className="grid gap-4">
                <Field label={t('Password')} htmlFor="password" error={form.errors.password}>
                    <PasswordInput id="password" autoComplete="current-password" autoFocus={!provider} required value={form.data.password} onChange={(event) => form.setData('password', event.target.value)} />
                </Field>
                <Button type="submit" variant={provider ? 'outline' : 'default'} className="w-full" disabled={form.processing}>
                    {form.processing && <Spinner />}
                    {t('Confirm')}
                </Button>
            </form>
        </AuthCard>
    );
}
