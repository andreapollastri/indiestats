import { Link, router, useForm, usePage } from '@inertiajs/react';
import { usePasskeyVerify } from '@laravel/passkeys/react';
import { KeyRound, LogIn } from 'lucide-react';
import type { FormEvent } from 'react';
import { AuthCard } from '@/components/auth-card';
import { Field } from '@/components/field';
import { PasswordInput } from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';

interface Props {
    status?: string;
    canResetPassword: boolean;
    providers: Array<{ slug: string; name: string; preset: string }>;
    ssoOnly: boolean;
    passwordSignIn: boolean;
}

function Divider() {
    return (
        <div className="flex items-center gap-3 text-xs text-muted-foreground uppercase">
            <span className="h-px flex-1 bg-border" />
            {t('or')}
            <span className="h-px flex-1 bg-border" />
        </div>
    );
}

export default function Login({ status, canResetPassword, providers, ssoOnly, passwordSignIn }: Props) {
    const { errors } = usePage().props;
    const form = useForm({ email: '', password: '', remember: false });
    const passkey = usePasskeyVerify({
        remember: () => form.data.remember,
        onSuccess: (response) => router.visit((response as { redirect?: string }).redirect ?? '/dashboard'),
    });

    // A passkey is a local way in: hidden, like the password, when only single sign-on is allowed.
    const withPasskey = passwordSignIn && passkey.isSupported;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post('/login', { onFinish: () => form.reset('password') });
    };

    return (
        <AuthCard
            title={t('Sign in')}
            description={passwordSignIn ? t('Enter your email and password to continue.') : t('Use the account of your organisation to continue.')}
            footer={
                ssoOnly &&
                (passwordSignIn ? (
                    <Link href="/login" className="underline-offset-4 hover:underline">
                        {t('Back to single sign-on')}
                    </Link>
                ) : (
                    <Link href="/login?local=1" className="underline-offset-4 hover:underline">
                        {t('Administrator? Sign in with a password')}
                    </Link>
                ))
            }
        >
            {status && <p className="rounded-md bg-success/10 px-3 py-2 text-center text-sm text-success">{status}</p>}
            {errors.sso && (
                <p className="rounded-md bg-destructive/10 px-3 py-2 text-center text-sm font-medium text-destructive" role="alert">
                    {errors.sso}
                </p>
            )}

            {(providers.length > 0 || withPasskey) && (
                <div className="grid gap-2">
                    {providers.map((provider) => (
                        // A plain link: the browser leaves IndieStats for the provider.
                        <Button key={provider.slug} variant={passwordSignIn ? 'outline' : 'default'} className="w-full" asChild>
                            <a href={`/auth/sso/${provider.slug}`}>
                                <LogIn className="size-4" />
                                {t('Continue with :name', { name: provider.name })}
                            </a>
                        </Button>
                    ))}
                    {withPasskey && (
                        <>
                            <Button type="button" variant="outline" className="w-full" onClick={() => void passkey.verify()} disabled={passkey.isLoading}>
                                {passkey.isLoading ? <Spinner /> : <KeyRound className="size-4" />}
                                {t('Sign in with a passkey')}
                            </Button>
                            {passkey.error && (
                                <p className="text-center text-xs font-medium text-destructive" role="alert">
                                    {passkey.error}
                                </p>
                            )}
                        </>
                    )}
                </div>
            )}

            {passwordSignIn && (
                <>
                    {(providers.length > 0 || withPasskey) && <Divider />}
                    <form onSubmit={submit} className="grid gap-4">
                        <Field label={t('Email')} htmlFor="email" error={form.errors.email}>
                            <Input
                                id="email"
                                type="email"
                                autoComplete="username webauthn"
                                autoFocus
                                required
                                value={form.data.email}
                                onChange={(event) => form.setData('email', event.target.value)}
                            />
                        </Field>
                        <Field
                            label={
                                <span className="flex w-full items-center justify-between gap-3">
                                    {t('Password')}
                                    {canResetPassword && (
                                        <Link href="/forgot-password" className="text-xs font-normal text-muted-foreground underline-offset-4 hover:underline" tabIndex={-1}>
                                            {t('Forgot your password?')}
                                        </Link>
                                    )}
                                </span>
                            }
                            htmlFor="password"
                            error={form.errors.password}
                        >
                            <PasswordInput id="password" autoComplete="current-password" required value={form.data.password} onChange={(event) => form.setData('password', event.target.value)} />
                        </Field>
                        <div className="flex items-center gap-2">
                            <Checkbox id="remember" checked={form.data.remember} onCheckedChange={(checked) => form.setData('remember', checked === true)} />
                            <Label htmlFor="remember" className="font-normal">
                                {t('Remember me')}
                            </Label>
                        </div>
                        <Button type="submit" className="w-full" disabled={form.processing}>
                            {form.processing && <Spinner />}
                            {t('Sign in')}
                        </Button>
                    </form>
                </>
            )}
        </AuthCard>
    );
}
