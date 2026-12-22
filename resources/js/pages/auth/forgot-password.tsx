// Components
import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import Turnstile from '@/components/turnstile';
import { LoaderCircle } from 'lucide-react';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { login } from '@/routes';
import { email } from '@/routes/password';

export default function ForgotPassword({
    status,
    turnstileSiteKey = null,
}: {
    status?: string;
    turnstileSiteKey?: string | null;
}) {
    const [token, setToken] = useState('');
    const [challenge, setChallenge] = useState(0);
    return (
        <>
            <Head title="Lupa kata sandi" />

            {status && (
                <div
                    role="status"
                    className="status-pill status-good mx-auto mb-4"
                >
                    {status}
                </div>
            )}

            <div className="space-y-6">
                <Form
                    {...email.form()}
                    onFinish={() => {
                        setToken('');
                        setChallenge((value) => value + 1);
                    }}
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="email">Alamat email</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    autoComplete="email"
                                    autoFocus
                                    placeholder="email@example.com"
                                />

                                <InputError message={errors.email} />
                            </div>

                            {turnstileSiteKey !== null && (
                                <div className="mt-4 grid gap-2">
                                    <Turnstile
                                        key={challenge}
                                        siteKey={turnstileSiteKey}
                                        action="password_reset"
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
                            <div className="my-6 flex items-center justify-start">
                                <Button
                                    className="w-full"
                                    disabled={
                                        processing ||
                                        (turnstileSiteKey !== null && !token)
                                    }
                                    data-test="email-password-reset-link-button"
                                >
                                    {processing && (
                                        <LoaderCircle className="h-4 w-4 animate-spin" />
                                    )}
                                    Kirim tautan reset kata sandi
                                </Button>
                            </div>
                        </>
                    )}
                </Form>

                <div className="space-x-1 text-center text-sm text-muted-foreground">
                    <span>Atau, kembali ke</span>
                    <TextLink href={login()}>halaman masuk</TextLink>
                </div>
            </div>
        </>
    );
}

ForgotPassword.layout = {
    title: 'Lupa kata sandi',
    description:
        'Masukkan email untuk menerima tautan pengaturan ulang kata sandi.',
};
