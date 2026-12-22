import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import Turnstile from '@/components/turnstile';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

import { store } from '@/routes/login';
import { request } from '@/routes/password';
/* @chisel-passkeys */
import PasskeyVerify from '@/components/passkey-verify';
/* @end-chisel-passkeys */

type Props = {
    status?: string;
    canResetPassword: boolean;
    turnstileSiteKey?: string | null;
};

export default function Login({
    status,
    canResetPassword,
    turnstileSiteKey = null,
}: Props) {
    const [token, setToken] = useState('');
    const [challenge, setChallenge] = useState(0);
    return (
        <>
            <Head title="Masuk" />

            {/* @chisel-passkeys */}
            <PasskeyVerify />
            {/* @end-chisel-passkeys */}

            <Form
                {...store.form()}
                resetOnSuccess={['password']}
                onFinish={() => {
                    setToken('');
                    setChallenge((value) => value + 1);
                }}
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-6">
                            <div className="grid gap-2">
                                <Label htmlFor="email">Alamat email</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    required
                                    autoFocus
                                    autoComplete="email"
                                    placeholder="email@example.com"
                                />
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid gap-2">
                                <div className="flex items-center">
                                    <Label htmlFor="password">Kata sandi</Label>
                                    {canResetPassword && (
                                        <TextLink
                                            href={request()}
                                            className="ml-auto text-sm"
                                        >
                                            Lupa kata sandi?
                                        </TextLink>
                                    )}
                                </div>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    required
                                    autoComplete="current-password"
                                    placeholder="Kata sandi"
                                />
                                <InputError message={errors.password} />
                            </div>

                            <div className="flex items-center space-x-3">
                                <Checkbox id="remember" name="remember" />
                                <Label htmlFor="remember">
                                    Ingat perangkat ini
                                </Label>
                            </div>

                            {turnstileSiteKey !== null && (
                                <div className="grid gap-2">
                                    <Turnstile
                                        key={challenge}
                                        siteKey={turnstileSiteKey}
                                        action="login"
                                        token={token}
                                        onToken={setToken}
                                    />
                                    <InputError
                                        message={
                                            errors['cf-turnstile-response']
                                        }
                                    />
                                </div>
                            )}
                            <Button
                                type="submit"
                                className="w-full"
                                disabled={
                                    processing ||
                                    (turnstileSiteKey !== null && !token)
                                }
                                data-test="login-button"
                            >
                                {processing && <Spinner />}
                                Masuk
                            </Button>
                        </div>
                    </>
                )}
            </Form>

            {status && (
                <div
                    role="status"
                    className="status-pill status-good mx-auto mb-4"
                >
                    {status}
                </div>
            )}
        </>
    );
}

Login.layout = {
    title: 'Masuk ke Engiboard',
    description: 'Gunakan akun yang diberikan Administrator.',
};
