import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { dashboard, login } from '@/routes';

export default function Welcome() {
    const { auth } = usePage().props;
    return (
        <>
            <Head title="Engiboard" />
            <main className="grid min-h-svh bg-muted/35 text-foreground lg:grid-cols-2">
                <section className="flex flex-col justify-between bg-foreground p-8 text-background sm:p-14">
                    <Link
                        href="/"
                        className="text-2xl font-semibold tracking-tight"
                    >
                        Engiboard
                    </Link>
                    <div className="my-16 max-w-lg">
                        <h1 className="text-4xl leading-tight font-semibold tracking-tight sm:text-5xl">
                            Proyek Engineering,
                            <br />
                            dari permintaan hingga serah terima.
                        </h1>
                        <p className="mt-6 text-lg leading-relaxed text-background/75">
                            Ruang kerja bersama untuk merencanakan pekerjaan,
                            memantau material, dan meninjau hasil proyek.
                        </p>
                    </div>
                    <p className="text-sm text-background/60">
                        Lingkungan pengujian · Data trial
                    </p>
                </section>
                <section className="flex items-center justify-center p-8 sm:p-14">
                    <div className="w-full max-w-md space-y-7">
                        <div>
                            <h2 className="text-3xl font-semibold tracking-tight">
                                Selamat datang
                            </h2>
                            <p className="mt-3 leading-relaxed text-muted-foreground">
                                Masuk untuk membuka pekerjaan dan modul sesuai
                                peran Anda.
                            </p>
                        </div>
                        <Link
                            href={auth.user ? dashboard() : login()}
                            className="flex min-h-11 items-center justify-between rounded-lg bg-primary px-5 py-4 font-medium text-primary-foreground transition-colors hover:bg-primary/90 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ring"
                        >
                            {auth.user
                                ? 'Buka ruang kerja'
                                : 'Masuk ke Engiboard'}
                            <ArrowRight className="size-4" aria-hidden="true" />
                        </Link>
                        <p className="text-sm leading-relaxed text-muted-foreground">
                            Akses diberikan oleh Administrator perusahaan.
                            Gunakan akun terpisah untuk setiap pengguna.
                        </p>
                    </div>
                </section>
            </main>
        </>
    );
}
