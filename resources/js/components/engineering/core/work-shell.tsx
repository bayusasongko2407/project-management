import { Link, usePage } from '@inertiajs/react';
import {
    Bell,
    History,
    Wallet,
    ChevronDown,
    ClipboardList,
    ListChecks,
    FolderKanban,
    LayoutDashboard,
    LogOut,
    Settings2,
    PanelLeftClose,
    PanelLeftOpen,
    Users,
    Workflow,
    BarChart3,
} from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import type { Me } from '@/api/engineering';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { logout } from '@/routes';
import { roles } from './ui';
import { CurrencySymbolsContext } from './currency-format';
import {
    canManageConfiguration,
    ConfigurationSubmenu,
} from './configuration-navigation';

export default function WorkShell({
    module,
    title,
    me,
    children,
}: {
    module: string;
    title: string;
    me?: Me;
    children: ReactNode;
}) {
    const { url } = usePage();
    const [collapsed, setCollapsed] = useState(false);
    const can = (permission: string) =>
        me?.permissions.includes(permission) ?? false;
    const client = me?.roles.includes('client');
    const monitor = me?.business_monitor;
    const descriptions: Record<string, string> = {
        overview: 'Pantau pekerjaan dan tugas yang dapat Anda akses.',
        ope: 'Kelola permintaan, keputusan, dan perkembangan pekerjaan Engineering.',
        project: 'Pantau project, perencanaan, dan dokumen pekerjaan.',
        budget: 'Kelola plafon tahunan dan alokasi resmi Project.',
        reports:
            'Tinjau posisi biaya, umur SPP, dan laporan yang tersedia dalam cakupan akses Anda.',
        audit: 'Telusuri riwayat perubahan dan keputusan sesuai akses Anda.',
        notices: 'Tinjau pemberitahuan dan tindak lanjut pekerjaan Anda.',
        accounts: 'Kelola akun dan akses pengguna.',
        configuration: 'Kelola pengaturan dan data master Engineering.',
        settings: 'Kelola profil, keamanan, dan tampilan akun Anda.',
    };
    const links = [
        {
            key: 'overview',
            label: 'Ringkasan',
            icon: LayoutDashboard,
            visible: true,
        },
        {
            key: 'ope',
            label: 'OPE',
            icon: ClipboardList,
            visible:
                !!monitor || can('ope.view_own') || can('ope.view_assigned'),
        },
        {
            key: 'project',
            label: 'Project',
            icon: FolderKanban,
            visible: !client && !!(monitor || can('projects.view')),
        },
        {
            key: 'spp',
            label: 'SPP',
            icon: ClipboardList,
            visible: !client && !!(monitor || can('spp.view')),
        },
        ...[
            ['rab', 'RAB Kebutuhan', 'rab.view'],
            ['po', 'PO', 'po.view'],
            ['receipts', 'Penerimaan', 'po.view'],
            ['assets', 'Aset', 'assets.view'],
        ].map(([key, label, permission]) => ({
            key,
            label,
            icon: ClipboardList,
            visible:
                !client &&
                !!(
                    monitor ||
                    can(permission) ||
                    (key === 'receipts' && can('receipts.record'))
                ),
        })),
        {
            key: 'budget',
            label: 'Budget',
            icon: Wallet,
            visible:
                !client &&
                !!(monitor || (can('projects.view') && can('budget.view'))),
        },
        {
            key: 'reports',
            label: 'Laporan',
            icon: BarChart3,
            visible: !client && !!(monitor || can('reports.view')),
        },
        {
            key: 'approvals',
            label: 'Persetujuan Saya',
            icon: ListChecks,
            visible: client
                ? can('ope.view_own')
                : !!(
                      monitor ||
                      can('ope.view_assigned') ||
                      can('projects.view')
                  ),
        },
        { key: 'notices', label: 'Notifikasi', icon: Bell, visible: true },
        {
            key: 'audit',
            label: 'Jejak audit',
            icon: History,
            visible:
                !client &&
                (!!monitor ||
                    can('audit.business.view') ||
                    (me?.roles.includes('administrator') &&
                        can('audit.system.view'))),
        },
        {
            key: 'accounts',
            label: 'Pengguna',
            icon: Users,
            visible:
                !client &&
                me?.roles.includes('administrator') &&
                can('users.manage'),
        },
        {
            key: 'configuration',
            label: 'Konfigurasi',
            icon: Settings2,
            visible: canManageConfiguration(me),
        },
    ];

    const groups = [
        {
            name: 'Operasional',
            keys: [
                'ope',
                'project',
                'rab',
                'spp',
                'po',
                'receipts',
                'assets',
                'budget',
            ],
        },
        {
            name: 'Pemantauan',
            keys: ['overview', 'approvals', 'notices', 'reports', 'audit'],
        },
        { name: 'Administrasi', keys: ['accounts', 'configuration'] },
    ];

    return (
        <div className="min-h-dvh bg-muted/45 text-foreground">
            <a
                href="#work-content"
                className="sr-only fixed top-3 left-3 z-50 rounded-lg bg-background px-4 py-3 focus:not-sr-only"
            >
                Langsung ke konten
            </a>
            <header className="relative z-10 border-b border-border bg-background text-foreground">
                <div className="mx-auto flex h-16 max-w-[120rem] items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                    <Link
                        href="/work"
                        className="flex items-center gap-3 rounded-md focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ring"
                    >
                        <span className="grid size-9 place-items-center rounded-lg bg-primary text-primary-foreground">
                            <Workflow className="size-5" aria-hidden="true" />
                        </span>
                        <span className="leading-tight">
                            <span className="block text-base font-semibold tracking-tight">
                                Engiboard
                            </span>
                            <span className="hidden text-xs text-muted-foreground sm:block">
                                Engineering workspace
                            </span>
                        </span>
                    </Link>
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <Button
                                variant="ghost"
                                className="max-w-[55%] gap-2 px-2"
                            >
                                <span
                                    className="grid size-7 shrink-0 place-items-center rounded-full bg-muted text-xs text-muted-foreground"
                                    aria-hidden="true"
                                >
                                    {me?.name.trim().charAt(0).toUpperCase() ||
                                        'A'}
                                </span>
                                <span className="truncate">
                                    {me?.name || 'Akun'}
                                </span>
                                <ChevronDown
                                    className="size-4 shrink-0"
                                    aria-hidden="true"
                                />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" className="w-60">
                            {me && (
                                <>
                                    <DropdownMenuLabel className="font-normal text-muted-foreground">
                                        {me.roles
                                            .map((role) => roles[role] ?? role)
                                            .join(', ')}
                                    </DropdownMenuLabel>
                                    <DropdownMenuSeparator />
                                </>
                            )}
                            <DropdownMenuItem asChild>
                                <Link href="/settings/profile">
                                    Profil dan keamanan
                                </Link>
                            </DropdownMenuItem>
                            <DropdownMenuItem asChild>
                                <Link
                                    href={logout()}
                                    method="post"
                                    as="button"
                                    className="w-full"
                                >
                                    <LogOut aria-hidden="true" /> Keluar
                                </Link>
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </header>
            <div
                className={`mx-auto grid max-w-[120rem] lg:min-h-[calc(100dvh-4rem)] ${collapsed ? 'lg:grid-cols-[4.25rem_minmax(0,1fr)]' : 'lg:grid-cols-[13rem_minmax(0,1fr)]'}`}
            >
                <aside className="min-w-0 border-b bg-sidebar text-sidebar-foreground lg:border-r lg:border-b-0">
                    <div className="hidden px-2 pt-3 lg:flex lg:justify-end">
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            aria-controls="work-navigation"
                            aria-expanded={!collapsed}
                            aria-label={
                                collapsed
                                    ? 'Lebarkan sidebar'
                                    : 'Ciutkan sidebar'
                            }
                            title={
                                collapsed
                                    ? 'Lebarkan sidebar'
                                    : 'Ciutkan sidebar'
                            }
                            onClick={() => setCollapsed((value) => !value)}
                        >
                            {collapsed ? (
                                <PanelLeftOpen aria-hidden="true" />
                            ) : (
                                <PanelLeftClose aria-hidden="true" />
                            )}
                        </Button>
                    </div>
                    <nav
                        id="work-navigation"
                        aria-label="Navigasi utama"
                        className="flex gap-1.5 overflow-x-auto px-3 py-3 lg:sticky lg:top-0 lg:flex-col lg:gap-3 lg:overflow-visible lg:px-2"
                    >
                        {groups.map((group) => {
                            const entries = group.keys.flatMap((key) =>
                                links.filter(
                                    (link) => link.key === key && link.visible,
                                ),
                            );
                            if (!entries.length) return null;
                            return (
                                <div
                                    key={group.name}
                                    className="contents lg:block"
                                >
                                    {!collapsed && (
                                        <p className="hidden px-3 pb-1 text-xs font-medium text-sidebar-foreground/70 lg:block">
                                            {group.name}
                                        </p>
                                    )}
                                    {entries.map(
                                        ({ key, label, icon: Icon }) => (
                                            <div
                                                key={key}
                                                className="contents lg:block"
                                            >
                                                <Link
                                                    href={
                                                        key === 'overview'
                                                            ? '/work'
                                                            : `/work/${key}`
                                                    }
                                                    aria-current={
                                                        module === key
                                                            ? 'page'
                                                            : undefined
                                                    }
                                                    title={
                                                        collapsed
                                                            ? label
                                                            : undefined
                                                    }
                                                    className={`flex min-h-10 shrink-0 items-center gap-2 rounded-md px-3 text-sm font-medium text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sidebar-ring aria-[current=page]:bg-sidebar-primary aria-[current=page]:text-sidebar-primary-foreground lg:w-full ${collapsed ? 'lg:justify-center lg:px-2' : ''}`}
                                                >
                                                    <Icon
                                                        className="size-4 shrink-0"
                                                        aria-hidden="true"
                                                    />
                                                    <span
                                                        className={
                                                            collapsed
                                                                ? 'lg:sr-only'
                                                                : undefined
                                                        }
                                                    >
                                                        {label}
                                                    </span>
                                                </Link>
                                                {key === 'configuration' &&
                                                    module ===
                                                        'configuration' &&
                                                    !collapsed && (
                                                        <ConfigurationSubmenu
                                                            me={me}
                                                            url={url}
                                                        />
                                                    )}
                                            </div>
                                        ),
                                    )}
                                </div>
                            );
                        })}
                    </nav>
                    {module === 'configuration' && (
                        <ConfigurationSubmenu me={me} url={url} mobile />
                    )}
                </aside>
                <div className="min-w-0 px-4 py-5 sm:px-6 lg:py-5">
                    <main
                        id="work-content"
                        tabIndex={-1}
                        className="workspace-content w-full space-y-4 focus:outline-none"
                    >
                        <header className="border-b border-border pb-5">
                            <p className="mb-1 text-xs font-semibold tracking-wide text-primary uppercase">
                                Ruang kerja Engineering
                            </p>
                            <h1 className="text-2xl font-semibold tracking-tight sm:text-3xl">
                                {title}
                            </h1>
                            {descriptions[module] && (
                                <p className="mt-2 max-w-3xl text-sm leading-relaxed text-muted-foreground">
                                    {descriptions[module]}
                                </p>
                            )}
                        </header>
                        {collapsed && module === 'configuration' && (
                            <ConfigurationSubmenu
                                me={me}
                                url={url}
                                layout="desktop-inline"
                            />
                        )}
                        <CurrencySymbolsContext.Provider
                            value={{
                                symbols: me?.currency_symbols ?? { IDR: 'Rp' },
                                formats: me?.currency_formats ?? {},
                                quantityFormat: me?.quantity_format,
                            }}
                        >
                            {children}
                        </CurrencySymbolsContext.Provider>
                    </main>
                    {me && (
                        <footer className="mt-10 border-t pt-4 text-xs text-muted-foreground">
                            Versi aplikasi{' '}
                            {me.application_version ?? 'tidak tersedia'} ·
                            Asia/Jakarta
                        </footer>
                    )}
                </div>
            </div>
        </div>
    );
}
