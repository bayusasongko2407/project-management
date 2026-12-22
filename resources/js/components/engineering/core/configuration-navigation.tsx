import { Link } from '@inertiajs/react';
import type { Me } from '@/api/engineering';

export function canManageConfiguration(me?: Me) {
    return Boolean(
        me?.roles.includes('administrator') &&
        !me.roles.includes('client') &&
        me.permissions.includes('settings.manage'),
    );
}

export function configurationSections(me?: Me) {
    if (!canManageConfiguration(me)) return [];
    return [
        { key: 'overview', label: 'Ringkasan', visible: true },
        { key: 'ope', label: 'Jenis OPE', visible: true },
        { key: 'organization', label: 'Organisasi', visible: true },
        { key: 'material-units', label: 'Master Satuan', visible: true },
        { key: 'currencies', label: 'Mata Uang', visible: true },
        {
            key: 'master-transfer',
            label: 'Impor dan Ekspor Master',
            visible: true,
        },
        {
            key: 'numbering',
            label: 'Penomoran',
            visible: true,
        },
        {
            key: 'project-summary',
            label: 'Template PDF Project',
            visible: true,
        },
        { key: 'attachments', label: 'Lampiran', visible: true },
        {
            key: 'reviewers',
            label: 'Pemeriksa SPP',
            visible: me?.permissions.includes('users.manage'),
        },
        { key: 'integration', label: 'Integrasi', visible: true },
    ].filter((item) => item.visible);
}

export function ConfigurationSubmenu({
    me,
    url,
    mobile = false,
    layout,
}: {
    me?: Me;
    url: string;
    mobile?: boolean;
    layout?: 'desktop-inline';
}) {
    const sections = configurationSections(me);
    const requested =
        new URL(url, 'http://localhost').searchParams.get('section') ??
        'overview';
    const selected = sections.some((item) => item.key === requested)
        ? requested
        : 'overview';
    if (!sections.length) return null;
    return (
        <nav
            aria-label="Submenu konfigurasi"
            className={
                layout === 'desktop-inline'
                    ? 'hidden gap-1 overflow-x-auto border-b lg:flex'
                    : mobile
                      ? 'flex gap-1 overflow-x-auto border-t px-3 py-2 lg:hidden'
                      : 'ml-5 hidden flex-col gap-1 border-l border-sidebar-border pl-2 lg:flex'
            }
        >
            {sections.map((item) => (
                <Link
                    key={item.key}
                    href={`/work/configuration?section=${item.key}`}
                    preserveState
                    aria-current={selected === item.key ? 'page' : undefined}
                    className="flex min-h-11 shrink-0 items-center rounded-md px-3 text-sm text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sidebar-ring aria-[current=page]:bg-sidebar-accent aria-[current=page]:font-semibold aria-[current=page]:text-sidebar-accent-foreground"
                >
                    {item.label}
                </Link>
            ))}
        </nav>
    );
}
