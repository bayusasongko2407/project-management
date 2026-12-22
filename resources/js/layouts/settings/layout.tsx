import { Link, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import type { PropsWithChildren } from 'react';
import { api } from '@/api/engineering';
import type { Me } from '@/api/engineering';
import WorkShell from '@/components/engineering/core/work-shell';
import { Button } from '@/components/ui/button';
import { ErrorNotice, LoadingNotice } from '@/components/ui/feedback';
import { Separator } from '@/components/ui/separator';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn, toUrl } from '@/lib/utils';
import { edit as editAppearance } from '@/routes/appearance';
import { edit } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { NavItem } from '@/types';

const sidebarNavItems: NavItem[] = [
    {
        title: 'Profil',
        href: edit(),
        icon: null,
    },
    {
        title: 'Keamanan',
        href: editSecurity(),
        icon: null,
    },
    {
        title: 'Tampilan',
        href: editAppearance(),
        icon: null,
    },
];

export default function SettingsLayout({ children }: PropsWithChildren) {
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const { url } = usePage();
    const [retry, setRetry] = useState(0);
    const key = `${url}:${retry}`;
    const [identity, setIdentity] = useState<
        { key: string; me: Me } | { key: string; error: string }
    >();
    const current = identity?.key === key ? identity : undefined;

    useEffect(() => {
        let live = true;
        api<Me>('me')
            .then(({ data }) => {
                if (live) setIdentity({ key, me: data });
            })
            .catch((cause: unknown) => {
                if (live)
                    setIdentity({
                        key,
                        error:
                            cause instanceof Error
                                ? cause.message
                                : 'Informasi akses gagal dimuat.',
                    });
            });
        return () => {
            live = false;
        };
    }, [key]);

    return (
        <WorkShell
            module="settings"
            title="Pengaturan akun"
            me={current && 'me' in current ? current.me : undefined}
        >
            {!current && <LoadingNotice>Memuat akses akun…</LoadingNotice>}
            {current && 'error' in current && (
                <div className="flex flex-wrap items-center gap-3">
                    <ErrorNotice>{current.error}</ErrorNotice>
                    <Button
                        variant="outline"
                        onClick={() => setRetry((value) => value + 1)}
                    >
                        Coba lagi
                    </Button>
                </div>
            )}
            <div className="flex flex-col lg:flex-row lg:gap-10">
                <aside className="w-full lg:w-52 lg:shrink-0">
                    <nav
                        className="flex gap-1 overflow-x-auto rounded-lg border bg-muted/30 p-1 lg:flex-col"
                        aria-label="Pengaturan akun"
                    >
                        {sidebarNavItems.map((item, index) => (
                            <Button
                                key={`${toUrl(item.href)}-${index}`}
                                size="sm"
                                variant="ghost"
                                asChild
                                className={cn(
                                    'shrink-0 justify-start lg:w-full',
                                    {
                                        'bg-background shadow-xs':
                                            isCurrentOrParentUrl(item.href),
                                    },
                                )}
                            >
                                <Link
                                    href={item.href}
                                    aria-current={
                                        isCurrentOrParentUrl(item.href)
                                            ? 'page'
                                            : undefined
                                    }
                                >
                                    {item.icon && (
                                        <item.icon className="h-4 w-4" />
                                    )}
                                    {item.title}
                                </Link>
                            </Button>
                        ))}
                    </nav>
                </aside>

                <Separator className="my-6 lg:hidden" />

                <div className="min-w-0 flex-1 md:max-w-2xl">
                    <section className="max-w-xl space-y-8 rounded-lg border bg-card p-5 text-card-foreground sm:p-6">
                        {children}
                    </section>
                </div>
            </div>
        </WorkShell>
    );
}
