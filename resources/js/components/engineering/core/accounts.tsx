import { router } from '@inertiajs/react';
import { useWorkspaceQuery, queryPage } from './workspace-query';
import { useEffect, useId, useState } from 'react';
import { api } from '@/api/engineering';
import type { Me, Meta, UserRow } from '@/api/engineering';
import { Button } from '@/components/ui/button';
import {
    EmptyNotice,
    ErrorNotice,
    LoadingNotice,
} from '@/components/ui/feedback';
import { Input } from '@/components/ui/input';
import { Plus, Search } from 'lucide-react';
import type { Organizations } from './configuration';
import { ActionForm, Field, Panel, roles } from './ui';

export function RoleOptions({ selected = [] }: { selected?: string[] }) {
    return (
        <fieldset className="space-y-2">
            <legend className="text-sm font-medium">Peran *</legend>
            <p className="text-xs text-muted-foreground">
                Pilih satu atau beberapa peran. Client tidak dapat digabung
                dengan peran internal.
            </p>
            <div className="grid gap-2 sm:grid-cols-2">
                {Object.entries(roles).map(([key, label]) => (
                    <label
                        key={key}
                        className="flex min-h-11 items-center gap-3 rounded-md border px-3 py-2 text-sm"
                    >
                        <input
                            type="checkbox"
                            name="roles"
                            value={key}
                            defaultChecked={selected.includes(key)}
                            className="size-4 accent-primary"
                        />
                        {label}
                    </label>
                ))}
            </div>
        </fieldset>
    );
}

export function validateRoleSelection(selected: string[]): string[] {
    if (!selected.length) throw new Error('Pilih setidaknya satu peran.');
    if (selected.includes('client') && selected.length > 1)
        throw new Error(
            'Peran Client tidak dapat digabung dengan peran internal.',
        );
    return selected;
}

function selectedRoles(form: HTMLFormElement): string[] {
    return validateRoleSelection(
        Array.from(
            form.querySelectorAll<HTMLInputElement>(
                'input[name="roles"]:checked',
            ),
        ).map((input) => input.value),
    );
}

function OrganizationFields({
    orgs,
    current,
}: {
    orgs: Organizations;
    current?: string | null;
}) {
    const currentDepartment = orgs.departments.find(
        (item) => String(item.id) === current && item.active,
    );
    const currentDivision = orgs.divisions.find(
        (item) => item.id === currentDepartment?.division_id && item.active,
    );
    const currentPlant = orgs.plants.find(
        (item) => item.id === currentDivision?.plant_id && item.active,
    );
    const [plant, setPlant] = useState(
        currentPlant ? String(currentPlant.id) : '',
    );
    const [division, setDivision] = useState(
        currentPlant && currentDivision ? String(currentDivision.id) : '',
    );
    const plantId = useId();
    const divisionId = useId();
    return (
        <>
            <div className="grid gap-1 text-sm">
                <label htmlFor={plantId}>Plant</label>
                <select
                    id={plantId}
                    required
                    className="rounded border bg-background p-2"
                    value={plant}
                    onChange={(e) => {
                        setPlant(e.target.value);
                        setDivision('');
                    }}
                >
                    <option value="">Pilih Plant</option>
                    {orgs.plants
                        .filter((p) => p.active)
                        .map((p) => (
                            <option value={p.id} key={p.id}>
                                {p.code} · {p.name}
                            </option>
                        ))}
                </select>
            </div>
            <div className="grid gap-1 text-sm">
                <label htmlFor={divisionId}>Divisi</label>
                <select
                    id={divisionId}
                    required
                    disabled={!plant}
                    className="rounded border bg-background p-2"
                    value={division}
                    onChange={(e) => setDivision(e.target.value)}
                >
                    <option value="">Pilih Divisi</option>
                    {orgs.divisions
                        .filter((d) => d.active && String(d.plant_id) === plant)
                        .map((d) => (
                            <option value={d.id} key={d.id}>
                                {d.code} · {d.name}
                            </option>
                        ))}
                </select>
            </div>
            <Field
                key={division}
                name="department_id"
                label="Departemen"
                value={
                    currentPlant && Number(division) === currentDivision?.id
                        ? currentDepartment?.id
                        : undefined
                }
                options={orgs.departments
                    .filter(
                        (d) => d.active && String(d.division_id) === division,
                    )
                    .map((d) => ({
                        value: String(d.id),
                        label: `${d.code} · ${d.name}`,
                    }))}
            />
        </>
    );
}

export default function Accounts({ me }: { me: Me }) {
    const [orgs, setOrgs] = useState<Organizations>();
    const [rows, setRows] = useState<UserRow[]>([]);
    const [revision, setRevision] = useState(0);
    const { params, change } = useWorkspaceQuery();
    const page = queryPage(params);
    const selectedId = params.get('user');
    const query = params.get('q') ?? '';
    const status = params.get('status') ?? '';
    const [searchDraft, setSearchDraft] = useState(query);
    const loadKey = `${page}:${query}:${status}:${revision}`;
    const [loadedKey, setLoadedKey] = useState('');
    useEffect(() => {
        if (searchDraft === query) return;
        const timer = window.setTimeout(() => {
            const next = new URL(window.location.href);
            if (searchDraft) next.searchParams.set('q', searchDraft);
            else next.searchParams.delete('q');
            next.searchParams.set('page', '1');
            next.searchParams.delete('user');
            router.replace({
                url: next.pathname + next.search,
                preserveState: true,
                preserveScroll: true,
            });
        }, 250);
        return () => window.clearTimeout(timer);
    }, [query, searchDraft]);
    const [meta, setMeta] = useState<Meta>();
    const [error, setError] = useState('');
    const [requestLoading, setLoading] = useState(true);
    const loading =
        requestLoading || loadedKey !== loadKey || searchDraft !== query;
    const [showCreate, setShowCreate] = useState(false);
    const [notice, setNotice] = useState('');
    const canManageRoles = me.permissions.includes('roles.manage');
    useEffect(() => {
        let live = true;
        setLoading(true);
        setError('');
        const params = new URLSearchParams({
            page: String(page),
            q: query.trim(),
            status,
        });
        const timer = window.setTimeout(
            () => {
                Promise.all([
                    api<Organizations>('core/organizations'),
                    api<UserRow[]>(`users?${params}`),
                ])
                    .then(([o, u]) => {
                        if (live) {
                            setOrgs(o.data);
                            setRows(u.data);
                            setMeta(u.meta);
                            setError('');
                            setLoadedKey(loadKey);
                        }
                    })
                    .catch((e) => {
                        if (live)
                            setError(
                                e instanceof Error
                                    ? e.message
                                    : 'Daftar pengguna gagal dimuat.',
                            );
                    })
                    .finally(() => {
                        if (live) {
                            setLoading(false);
                            setLoadedKey(loadKey);
                        }
                    });
            },
            query.trim() ? 250 : 0,
        );
        return () => {
            live = false;
            window.clearTimeout(timer);
        };
    }, [revision, page, query, status, loadKey]);
    if (error && !orgs)
        return (
            <div className="space-y-3">
                <ErrorNotice>{error}</ErrorNotice>
                <Button
                    type="button"
                    variant="outline"
                    onClick={() => setRevision((n) => n + 1)}
                >
                    Coba lagi
                </Button>
            </div>
        );
    if (!orgs)
        return <LoadingNotice>Memuat akun dan organisasi…</LoadingNotice>;
    return (
        <div className="space-y-5">
            {notice && (
                <div
                    role="status"
                    className="flex flex-wrap items-center justify-between gap-3 rounded-md border bg-muted/30 px-4 py-3 text-sm"
                >
                    <span>{notice}</span>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={() => setNotice('')}
                    >
                        Tutup
                    </Button>
                </div>
            )}
            <div className="flex flex-wrap items-center justify-between gap-3">
                <p className="text-sm text-muted-foreground">
                    Cari akun, tinjau status, dan kelola akses sesuai kewenangan
                    Anda.
                </p>
                {canManageRoles && (
                    <Button
                        type="button"
                        onClick={() => setShowCreate((open) => !open)}
                    >
                        {showCreate ? (
                            'Tutup formulir'
                        ) : (
                            <>
                                <Plus aria-hidden="true" /> Tambah pengguna
                            </>
                        )}
                    </Button>
                )}
            </div>
            {canManageRoles && showCreate && (
                <Panel title="Buat akun pengguna">
                    <ActionForm
                        label="Buat akun"
                        submit={async (v, form) => {
                            const selected = selectedRoles(form);
                            const { data: created } = await api<{ id: string }>(
                                'users',
                                'POST',
                                {
                                    name: v.name,
                                    email: v.email,
                                    password: v.password,
                                    department_id: Number(v.department_id),
                                    roles: selected,
                                    require_email_verification:
                                        v.verification === 'true',
                                },
                            );
                            form.reset();
                            setShowCreate(false);
                            setSearchDraft('');
                            change({
                                q: null,
                                status: null,
                                page: 1,
                                user: created.id,
                            });
                            setNotice('Akun berhasil dibuat.');
                            setRevision((n) => n + 1);
                        }}
                    >
                        <div className="grid gap-3 sm:grid-cols-2">
                            <Field name="name" label="Nama" />
                            <Field name="email" label="Email" type="email" />
                            <Field
                                name="password"
                                label="Kata sandi awal (minimal 12 karakter, huruf dan angka)"
                                type="password"
                            />
                            <RoleOptions />
                            <OrganizationFields orgs={orgs} />
                            <Field
                                name="verification"
                                label="Akses email"
                                value="true"
                                options={[
                                    {
                                        value: 'true',
                                        label: 'Wajib verifikasi email (default)',
                                    },
                                    {
                                        value: 'false',
                                        label: 'Admin menyetujui akses email secara administratif',
                                    },
                                ]}
                            />
                        </div>
                    </ActionForm>
                </Panel>
            )}
            <Panel title="Pengelolaan akun">
                <div className="flex flex-wrap items-end gap-3 border-b pb-4">
                    <label className="grid min-w-0 flex-1 basis-52 gap-1.5 text-sm font-medium">
                        Cari pengguna
                        <span className="relative">
                            <Search
                                className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <Input
                                type="search"
                                maxLength={120}
                                placeholder="Nama atau email"
                                className="pl-9"
                                value={searchDraft}
                                onChange={(e) => setSearchDraft(e.target.value)}
                            />
                        </span>
                    </label>
                    <label className="grid gap-1.5 text-sm font-medium">
                        Status akun
                        <select
                            className="min-h-11 rounded-md border border-input bg-background px-3 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:h-9 sm:min-h-0"
                            value={status}
                            onChange={(e) => {
                                change({
                                    status: e.target.value,
                                    page: 1,
                                    user: null,
                                });
                            }}
                        >
                            <option value="">Semua status</option>
                            <option value="active">Aktif</option>
                            <option value="inactive">Nonaktif</option>
                            <option value="pending_email">
                                Menunggu verifikasi email
                            </option>
                        </select>
                    </label>
                    {(query || status) && (
                        <Button
                            type="button"
                            variant="ghost"
                            onClick={() => {
                                setSearchDraft('');
                                change({
                                    q: null,
                                    status: null,
                                    page: 1,
                                    user: null,
                                });
                            }}
                        >
                            Reset filter
                        </Button>
                    )}
                </div>
                {error && (
                    <div className="flex flex-wrap gap-3">
                        <ErrorNotice>{error}</ErrorNotice>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setRevision((n) => n + 1)}
                        >
                            Coba lagi
                        </Button>
                    </div>
                )}
                {loading && (
                    <LoadingNotice>Memuat daftar pengguna…</LoadingNotice>
                )}
                {!loading && !error && meta?.total !== undefined && (
                    <p role="status" className="text-sm text-muted-foreground">
                        {meta.total} pengguna
                    </p>
                )}
                {!loading && !error && rows.length === 0 && (
                    <EmptyNotice>
                        {query || status
                            ? 'Tidak ada pengguna yang cocok dengan filter.'
                            : 'Belum ada pengguna yang dapat ditampilkan.'}
                    </EmptyNotice>
                )}
                {!loading && !error && rows.length > 0 && (
                    <div className="grid min-w-0 gap-4 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
                        <div
                            className="min-w-0 overflow-x-auto rounded-md border"
                            tabIndex={0}
                            aria-label="Daftar pengguna"
                        >
                            <table className="w-full min-w-[480px] text-sm">
                                <thead>
                                    <tr>
                                        {['Pengguna', 'Peran', 'Status'].map(
                                            (title) => (
                                                <th scope="col" key={title}>
                                                    {title}
                                                </th>
                                            ),
                                        )}
                                    </tr>
                                </thead>
                                <tbody>
                                    {rows.map((u) => (
                                        <tr
                                            key={u.id}
                                            className={
                                                String(u.id) === selectedId
                                                    ? 'bg-muted'
                                                    : ''
                                            }
                                        >
                                            <td className="max-w-52">
                                                <Button
                                                    type="button"
                                                    variant="link"
                                                    className="h-auto p-0 text-left break-words whitespace-normal"
                                                    aria-expanded={
                                                        String(u.id) ===
                                                        selectedId
                                                    }
                                                    onClick={() =>
                                                        change({ user: u.id })
                                                    }
                                                >
                                                    {u.name}
                                                </Button>
                                                <p className="text-xs break-all text-muted-foreground">
                                                    {u.email}
                                                </p>
                                            </td>
                                            <td>
                                                {u.roles
                                                    .map((r) => roles[r] ?? r)
                                                    .join(', ') || '—'}
                                            </td>
                                            <td>
                                                {u.active
                                                    ? 'Aktif'
                                                    : 'Nonaktif'}
                                                <p className="text-xs text-muted-foreground">
                                                    {u.email_verified
                                                        ? 'Email terverifikasi/disetujui'
                                                        : 'Menunggu verifikasi email'}
                                                </p>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                        {rows
                            .filter((u) => String(u.id) === selectedId)
                            .map((u) => {
                                const department = orgs.departments.find(
                                    (item) =>
                                        String(item.id) ===
                                        String(u.department_id),
                                );
                                const division = orgs.divisions.find(
                                    (item) =>
                                        item.id === department?.division_id,
                                );
                                const plant = orgs.plants.find(
                                    (item) => item.id === division?.plant_id,
                                );
                                return (
                                    <section
                                        key={`${u.id}-${u.version}`}
                                        className="min-w-0 space-y-3"
                                        aria-label="Detail pengguna"
                                    >
                                        <h3 className="text-lg font-semibold break-words">
                                            {u.name}
                                        </h3>
                                        <dl className="space-y-2 text-sm">
                                            <div>
                                                <dt className="text-muted-foreground">
                                                    Email
                                                </dt>
                                                <dd className="break-all">
                                                    {u.email}
                                                </dd>
                                            </div>
                                            <div>
                                                <dt className="text-muted-foreground">
                                                    Organisasi
                                                </dt>
                                                <dd>
                                                    {plant &&
                                                    division &&
                                                    department
                                                        ? `${plant.code} → ${division.name} → ${department.name}`
                                                        : u.department || '—'}
                                                    {plant &&
                                                        (!plant.active ||
                                                            !division?.active ||
                                                            !department?.active) && (
                                                            <p>
                                                                Organisasi
                                                                nonaktif
                                                            </p>
                                                        )}
                                                </dd>
                                            </div>
                                            <div>
                                                <dt className="text-muted-foreground">
                                                    Peran
                                                </dt>
                                                <dd>
                                                    {u.roles
                                                        .map(
                                                            (r) =>
                                                                roles[r] ?? r,
                                                        )
                                                        .join(', ') || '—'}
                                                </dd>
                                            </div>
                                            <div>
                                                <dt className="text-muted-foreground">
                                                    Versi akun
                                                </dt>
                                                <dd>
                                                    {u.version} ·{' '}
                                                    {u.active
                                                        ? 'Aktif'
                                                        : 'Nonaktif'}
                                                </dd>
                                            </div>
                                        </dl>
                                        {String(u.id) !== String(me.id) && (
                                            <div className="space-y-2">
                                                <details
                                                    name="account-action"
                                                    className="rounded-md border p-3"
                                                >
                                                    <summary className="cursor-pointer font-medium">
                                                        Status akun
                                                    </summary>
                                                    <div className="pt-3">
                                                        <ActionForm
                                                            label="Ubah status akun"
                                                            submit={async (
                                                                v,
                                                            ) => {
                                                                await api(
                                                                    `users/${u.id}`,
                                                                    'PATCH',
                                                                    {
                                                                        active:
                                                                            v.active ===
                                                                            'true',
                                                                        password:
                                                                            v.password,
                                                                        version:
                                                                            u.version,
                                                                    },
                                                                );
                                                                setRevision(
                                                                    (n) =>
                                                                        n + 1,
                                                                );
                                                            }}
                                                        >
                                                            <Field
                                                                name="active"
                                                                label="Status akun"
                                                                value={String(
                                                                    u.active,
                                                                )}
                                                                options={[
                                                                    {
                                                                        value: 'true',
                                                                        label: 'Aktif',
                                                                    },
                                                                    {
                                                                        value: 'false',
                                                                        label: 'Nonaktif',
                                                                    },
                                                                ]}
                                                            />
                                                            <Field
                                                                name="password"
                                                                label="Kata sandi Administrator saat ini"
                                                                type="password"
                                                            />
                                                        </ActionForm>
                                                    </div>
                                                </details>
                                                {canManageRoles && (
                                                    <details
                                                        name="account-action"
                                                        className="rounded-md border p-3"
                                                    >
                                                        <summary className="cursor-pointer font-medium">
                                                            Peran akun
                                                        </summary>
                                                        <div className="pt-3">
                                                            <ActionForm
                                                                label="Ubah peran akun"
                                                                submit={async (
                                                                    v,
                                                                    form,
                                                                ) => {
                                                                    const selected =
                                                                        selectedRoles(
                                                                            form,
                                                                        );
                                                                    await api(
                                                                        `users/${u.id}/roles`,
                                                                        'PATCH',
                                                                        {
                                                                            roles: selected,
                                                                            password:
                                                                                v.password,
                                                                            reason: v.reason,
                                                                            version:
                                                                                u.version,
                                                                        },
                                                                    );
                                                                    setRevision(
                                                                        (n) =>
                                                                            n +
                                                                            1,
                                                                    );
                                                                }}
                                                            >
                                                                <RoleOptions
                                                                    selected={
                                                                        u.roles
                                                                    }
                                                                />
                                                                <Field
                                                                    name="password"
                                                                    label="Kata sandi Administrator saat ini"
                                                                    type="password"
                                                                />
                                                                <Field
                                                                    name="reason"
                                                                    label="Alasan perubahan peran"
                                                                />
                                                            </ActionForm>
                                                        </div>
                                                    </details>
                                                )}
                                                {canManageRoles &&
                                                    !u.roles.includes(
                                                        'client',
                                                    ) && (
                                                        <details
                                                            name="account-action"
                                                            className="rounded-md border p-3"
                                                        >
                                                            <summary className="cursor-pointer font-medium">
                                                                Izin membuat
                                                                Project
                                                            </summary>
                                                            <div className="pt-3">
                                                                <ActionForm
                                                                    label="Atur izin eksplisit membuat Project"
                                                                    submit={async (
                                                                        v,
                                                                    ) => {
                                                                        await api(
                                                                            `users/${u.id}/capabilities`,
                                                                            'PATCH',
                                                                            {
                                                                                ...v,
                                                                                create_project:
                                                                                    v.create_project ===
                                                                                    'true',
                                                                                version:
                                                                                    u.version,
                                                                            },
                                                                        );
                                                                        setRevision(
                                                                            (
                                                                                n,
                                                                            ) =>
                                                                                n +
                                                                                1,
                                                                        );
                                                                    }}
                                                                >
                                                                    <Field
                                                                        name="create_project"
                                                                        label="Izin langsung tambahan"
                                                                        options={[
                                                                            {
                                                                                value: 'true',
                                                                                label: 'Beri izin membuat draft Project',
                                                                            },
                                                                            {
                                                                                value: 'false',
                                                                                label: 'Cabut izin langsung tambahan (izin dari role tetap berlaku)',
                                                                            },
                                                                        ]}
                                                                    />
                                                                    <Field
                                                                        name="password"
                                                                        label="Kata sandi Administrator saat ini"
                                                                        type="password"
                                                                    />
                                                                    <Field
                                                                        name="reason"
                                                                        label="Alasan pemberian/pencabutan izin"
                                                                    />
                                                                </ActionForm>
                                                            </div>
                                                        </details>
                                                    )}
                                                <details
                                                    name="account-action"
                                                    className="rounded-md border p-3"
                                                >
                                                    <summary className="cursor-pointer font-medium">
                                                        Organisasi akun
                                                    </summary>
                                                    <div className="pt-3">
                                                        <ActionForm
                                                            label="Ubah organisasi akun"
                                                            submit={async (
                                                                v,
                                                            ) => {
                                                                await api(
                                                                    `users/${u.id}/organization`,
                                                                    'PATCH',
                                                                    {
                                                                        department_id:
                                                                            Number(
                                                                                v.department_id,
                                                                            ),
                                                                        password:
                                                                            v.password,
                                                                        version:
                                                                            u.version,
                                                                        reason: v.reason,
                                                                    },
                                                                );
                                                                setRevision(
                                                                    (n) =>
                                                                        n + 1,
                                                                );
                                                            }}
                                                        >
                                                            <OrganizationFields
                                                                orgs={orgs}
                                                                current={
                                                                    u.department_id
                                                                }
                                                            />
                                                            <Field
                                                                name="password"
                                                                label="Kata sandi Administrator saat ini"
                                                                type="password"
                                                            />
                                                            <Field
                                                                name="reason"
                                                                label="Alasan perubahan organisasi"
                                                            />
                                                        </ActionForm>
                                                    </div>
                                                </details>
                                                {!u.email_verified && (
                                                    <details
                                                        name="account-action"
                                                        className="rounded-md border p-3"
                                                    >
                                                        <summary className="cursor-pointer font-medium">
                                                            Verifikasi email
                                                        </summary>
                                                        <div className="pt-3">
                                                            <ActionForm
                                                                label="Setujui akses email akun"
                                                                submit={async (
                                                                    v,
                                                                ) => {
                                                                    await api(
                                                                        `users/${u.id}/email-approval`,
                                                                        'PATCH',
                                                                        {
                                                                            ...v,
                                                                            email: u.email,
                                                                            version:
                                                                                u.version,
                                                                        },
                                                                    );
                                                                    setRevision(
                                                                        (n) =>
                                                                            n +
                                                                            1,
                                                                    );
                                                                }}
                                                            >
                                                                <Field
                                                                    name="password"
                                                                    label="Kata sandi Administrator saat ini"
                                                                    type="password"
                                                                />
                                                                <Field
                                                                    name="reason"
                                                                    label="Dasar persetujuan administratif email"
                                                                />
                                                            </ActionForm>
                                                        </div>
                                                    </details>
                                                )}
                                            </div>
                                        )}
                                    </section>
                                );
                            })}
                        {!rows.some((u) => String(u.id) === selectedId) && (
                            <EmptyNotice>
                                Pilih pengguna untuk mengelola status, peran dan
                                organisasi.
                            </EmptyNotice>
                        )}
                    </div>
                )}
                {!loading && !error && meta && meta.last_page > 1 && (
                    <div className="flex items-center gap-3">
                        <Button
                            variant="outline"
                            disabled={page <= 1}
                            onClick={() =>
                                change({ page: page - 1, user: null })
                            }
                        >
                            Sebelumnya
                        </Button>
                        <span>
                            {page}/{meta.last_page}
                        </span>
                        <Button
                            variant="outline"
                            disabled={page >= meta.last_page}
                            onClick={() =>
                                change({ page: page + 1, user: null })
                            }
                        >
                            Berikutnya
                        </Button>
                    </div>
                )}
            </Panel>
        </div>
    );
}
