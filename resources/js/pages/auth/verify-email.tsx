import { Form, Head } from '@inertiajs/react';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

type Props = {
    status?: string;
    verificationEmailLogged?: boolean;
};

export default function VerifyEmail({
    status,
    verificationEmailLogged = false,
}: Props) {
    return (
        <>
            <Head title="Verifikasi email" />

            {verificationEmailLogged && (
                <p className="mb-6 rounded-lg border bg-muted p-4 text-sm leading-relaxed text-muted-foreground">
                    Email pada lingkungan trial ini tidak dikirim ke kotak
                    masuk. Hubungi pengelola trial untuk mendapatkan tautan
                    verifikasi akun Anda.
                </p>
            )}

            {status === 'verification-link-sent' && (
                <div
                    role="status"
                    className="status-pill status-good mx-auto mb-4"
                >
                    {verificationEmailLogged
                        ? 'Tautan verifikasi baru telah dicatat pada lingkungan trial.'
                        : 'Tautan verifikasi baru telah dikirim ke alamat email Anda. Periksa kotak masuk dan folder spam.'}
                </div>
            )}

            <Form {...send.form()} className="space-y-6 text-center">
                {({ processing }) => (
                    <>
                        <Button
                            type="submit"
                            disabled={processing}
                            variant="secondary"
                        >
                            {processing && <Spinner />}
                            Kirim ulang tautan verifikasi
                        </Button>

                        <TextLink
                            href={logout()}
                            method="post"
                            as="button"
                            className="mx-auto block text-sm"
                        >
                            Keluar
                        </TextLink>
                    </>
                )}
            </Form>
        </>
    );
}

VerifyEmail.layout = {
    title: 'Verifikasi email',
    description:
        'Verifikasi alamat email Anda untuk membuka ruang kerja Engiboard.',
};
