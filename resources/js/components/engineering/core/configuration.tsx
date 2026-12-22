import MasterTransfer from './master-transfer';
import ProjectSummaryTemplateSettings from './project-summary-template';
import { Link, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { api } from '@/api/engineering';
import type { Me, Result, UserRow } from '@/api/engineering';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { ErrorNotice, LoadingNotice } from '@/components/ui/feedback';
import { Input } from '@/components/ui/input';
import { ActionForm, Field, Panel } from './ui';
import type { OpeType } from './types';
import {
    canManageConfiguration,
    configurationSections,
} from './configuration-navigation';
import { StructuredList } from './structured-list';
import { useWorkspaceQuery } from './workspace-query';
import MaterialUnitSettings from './material-unit-settings';
import CurrencySettings from './currency-settings';
import QuantitySettings from './quantity-settings';
import type { CurrencyCatalog, MaterialUnitCatalog } from './types';

type Plant = {
    id: number;
    code: string;
    name: string;
    active: boolean;
    version: number;
    budget_prefix: string;
    address: string | null;
};
type Division = {
    id: number;
    code: string;
    name: string;
    plant_id: number;
    active: boolean;
    version: number;
};
type Department = {
    id: number;
    code: string;
    name: string;
    division_id: number | null;
    active: boolean;
    version: number;
};
export type Organizations = {
    plants: Plant[];
    divisions: Division[];
    departments: Department[];
};
type NumberConfig = {
    id: number;
    kind: string;
    version: number;
    reason: string;
    actor_name: string;
    effective_at: string;
    definition_parsed: {
        format: string;
        scope: string;
        digits: number;
        start: number;
    };
};
type Setting = { key: string; version: number; value: unknown };
type AttachmentPolicy = {
    max_files: number;
    aggregate_mb: number;
    retention_days: number;
    types: { mime: string; max_mb: number }[];
};
type Settings = {
    settings: Setting[];
    numbering: NumberConfig[];
    material_units: MaterialUnitCatalog;
    currencies: CurrencyCatalog;
    integration: { enabled: boolean; reason: string; version: number };
    ope_types_ready: boolean;
};
const labels = {
    plants: 'Plant',
    divisions: 'Divisi',
    departments: 'Departemen',
};
export function attachmentPolicy(value: unknown): AttachmentPolicy | undefined {
    if (!value || typeof value !== 'object' || Array.isArray(value))
        return undefined;
    const policy = value as Record<string, unknown>;
    if (
        typeof policy.max_files !== 'number' ||
        typeof policy.aggregate_mb !== 'number' ||
        typeof policy.retention_days !== 'number' ||
        !Array.isArray(policy.types) ||
        !policy.types.every(
            (type: unknown) =>
                !!type &&
                typeof type === 'object' &&
                typeof (type as { mime?: unknown }).mime === 'string' &&
                typeof (type as { max_mb?: unknown }).max_mb === 'number',
        )
    )
        return undefined;
    return value as AttachmentPolicy;
}

export function attachmentPolicyValues(policy: AttachmentPolicy) {
    const limit = (mime: string) =>
        policy.types.find((type) => type.mime === mime)?.max_mb ?? 0;
    return {
        pdf: limit('application/pdf'),
        png: limit('image/png'),
        jpeg: limit('image/jpeg'),
        max_files: policy.max_files,
        aggregate_mb: policy.aggregate_mb,
        retention_days: policy.retention_days,
    };
}

export function AttachmentPolicyFields({
    policy,
}: {
    policy?: AttachmentPolicy;
}) {
    const values = policy ? attachmentPolicyValues(policy) : undefined;
    return (
        <div className="space-y-3 sm:col-span-2">
            <div className="overflow-x-auto rounded-md border">
                <table className="w-full text-sm">
                    <thead>
                        <tr>
                            <th scope="col">Format</th>
                            <th scope="col">
                                Maksimal MB (0 = tidak diizinkan)
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {(['pdf', 'png', 'jpeg'] as const).map((name) => (
                            <tr key={name}>
                                <td>{name.toUpperCase()}</td>
                                <td>
                                    <Field
                                        name={name}
                                        label={`${name.toUpperCase()} maksimal MB (0 = tidak diizinkan)`}
                                        type="number"
                                        min="0"
                                        value={values?.[name]}
                                        hideLabel
                                        inputClassName="text-right tabular-nums"
                                    />
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <div className="grid gap-3 sm:grid-cols-3">
                {(
                    [
                        [
                            'max_files',
                            'Jumlah maksimal berkas termasuk riwayat',
                        ],
                        ['aggregate_mb', 'Ukuran agregat maksimal MB'],
                        ['retention_days', 'Retensi minimal hari'],
                    ] as const
                ).map(([name, label]) => (
                    <Field
                        key={name}
                        name={name}
                        label={label}
                        type="number"
                        min="1"
                        value={values?.[name]}
                    />
                ))}
            </div>
        </div>
    );
}

export async function loadUsers(
    fetchPage: (page: number) => Promise<Result<UserRow[]>> = (page) =>
        api<UserRow[]>(`users?per_page=100&page=${page}`),
): Promise<UserRow[]> {
    const first = await fetchPage(1);
    const last = first.meta?.last_page ?? 1;
    const remaining = await Promise.all(
        Array.from({ length: Math.max(0, last - 1) }, (_, i) =>
            fetchPage(i + 2),
        ),
    );
    return [...first.data, ...remaining.flatMap((page) => page.data)];
}

export function reviewerSelection(users: UserRow[], reviewerIds: number[]) {
    return {
        candidates: users.filter(
            (user) =>
                (user.active && !user.roles.includes('client')) ||
                reviewerIds.includes(Number(user.id)),
        ),
        missing: reviewerIds.filter(
            (id) => !users.some((user) => Number(user.id) === id),
        ),
    };
}

export function ReviewerOptions({
    candidates,
    missing,
    selected,
}: {
    candidates: UserRow[];
    missing: number[];
    selected: number[];
}) {
    return (
        <fieldset className="space-y-2">
            <legend className="text-sm font-medium">
                Pemeriksa dampak (dapat lebih dari satu)
            </legend>
            <p className="text-sm text-muted-foreground">
                Pilih akun Engineering aktif; izin pemeriksaan diverifikasi
                server saat disimpan. Penunjukan yang sudah ada tetap terpilih.
            </p>
            <div className="max-h-72 overflow-auto rounded-md border">
                {candidates.length + missing.length > 0 ? (
                    <table className="w-full min-w-[400px] text-sm">
                        <thead className="sticky top-0">
                            <tr>
                                <th scope="col">Pilih akun</th>
                                <th scope="col">Peran</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            {candidates.map((user) => (
                                <tr key={user.id}>
                                    <td>
                                        <label className="flex items-start gap-2">
                                            <input
                                                type="checkbox"
                                                name="reviewers"
                                                value={user.id}
                                                defaultChecked={selected.includes(
                                                    Number(user.id),
                                                )}
                                                className="mt-1 size-4 accent-primary"
                                            />
                                            <span className="break-all">
                                                {user.name} · {user.email}
                                                {!user.active
                                                    ? ' · Nonaktif'
                                                    : ''}
                                            </span>
                                        </label>
                                    </td>
                                    <td>{user.roles.join(', ')}</td>
                                    <td>
                                        {user.active ? 'Aktif' : 'Nonaktif'}
                                    </td>
                                </tr>
                            ))}
                            {missing.map((id) => (
                                <tr key={id}>
                                    <td colSpan={3}>
                                        <label className="flex gap-2">
                                            <input
                                                type="checkbox"
                                                name="reviewers"
                                                value={id}
                                                defaultChecked
                                                className="size-4 accent-primary"
                                            />
                                            <span>
                                                Akun #{id} tidak ditemukan;
                                                hapus pilihan sebelum menyimpan.
                                            </span>
                                        </label>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                ) : (
                    <p className="p-4 text-sm text-muted-foreground">
                        Tidak ada akun Engineering aktif yang tersedia.
                    </p>
                )}
            </div>
        </fieldset>
    );
}

const numberKinds = [
    { value: 'ope', label: 'OPE' },
    { value: 'project', label: 'Project' },
    { value: 'ope_temporary', label: 'OPE sementara' },
    { value: 'project_temporary', label: 'Project sementara' },
    { value: 'budget', label: 'Budget Code' },
    { value: 'ope_bast', label: 'BAST OPE' },
    { value: 'project_bast', label: 'BAST Project' },
];

const budgetNumberScope = 'category_plant_year';
const budgetNumberScopeLabel = 'Per kategori dan unit Plant per tahun anggaran';

const numberSampleLabels = {
    plant: 'Kode Plant',
    division: 'Kode Divisi',
    department: 'Kode Departemen',
    budget_prefix: 'Budget prefix',
    category: 'Kategori (contoh ME atau NBME untuk Budget)',
    year: 'Tahun (empat digit untuk Budget)',
    budget_year: 'Tahun Budget untuk Project',
    calendar_year: 'Tahun kalender untuk reset bulanan',
    month: 'Bulan (01–12)',
};

function NumberSampleFields({ plants }: { plants: Plant[] }) {
    return (
        <div className="grid gap-3 sm:grid-cols-2">
            <Field
                name="plant_id"
                label="Plant dari master untuk Budget Code"
                options={plants
                    .filter((plant) => plant.active)
                    .map((plant) => ({
                        value: String(plant.id),
                        label: `${plant.code} · ${plant.budget_prefix}`,
                    }))}
                required={false}
            />
            {Object.entries(numberSampleLabels).map(([name, label]) => (
                <Field key={name} name={name} label={label} required={false} />
            ))}
        </div>
    );
}

function numberDefinition(values: Record<string, string>) {
    return {
        format: values.format,
        scope: values.kind === 'budget' ? budgetNumberScope : values.scope,
        digits: Number(values.digits),
        start: Number(values.start),
    };
}

async function previewNumber(values: Record<string, string>, draft = false) {
    const sampleKeys = ['plant_id', ...Object.keys(numberSampleLabels)];
    const context = Object.fromEntries(
        sampleKeys
            .filter((key) => values[key])
            .map((key) => [key, values[key]]),
    );
    if (values.kind === 'budget' && !context.plant_id) {
        throw new Error('Pilih Plant dari master untuk pratinjau Budget Code.');
    }
    const { data } = await api<{
        number: string;
        config_version: number | null;
    }>('core/numbering/preview', 'POST', {
        kind: values.kind,
        context,
        ...(draft ? { definition: numberDefinition(values) } : {}),
    });
    return `${data.number} · ${draft ? 'Versi belum disimpan' : `Versi ${data.config_version} aktif`} · Nomor belum diterbitkan`;
}

export default function Configuration({
    me,
    onCurrencySaved,
}: {
    me: Me;
    onCurrencySaved?: () => void;
}) {
    const [orgs, setOrgs] = useState<Organizations>();
    const [data, setData] = useState<Settings>();
    const [error, setError] = useState('');
    const [notice, setNotice] = useState('');
    const [revision, setRevision] = useState(0);
    const [edit, setEdit] = useState<{
        type: keyof Organizations;
        row: Plant | Division | Department;
    }>();
    const [opeEdit, setOpeEdit] = useState<OpeType>();
    const [opeFormOpen, setOpeFormOpen] = useState(false);
    const [opeBasis, setOpeBasis] = useState<{
        version: number;
        types: OpeType[];
    }>();
    const { params: filters, change: changeFilters } = useWorkspaceQuery();
    const plantFilter = filters.get('plant') ?? '';
    const divisionFilter = filters.get('division') ?? '';
    const numberSelected = filters.get('number');
    const [numberBase, setNumberBase] = useState<NumberConfig>();

    const [newOrgType, setNewOrgType] = useState<keyof Organizations>();
    const [defaultOrgOpen, setDefaultOrgOpen] = useState(false);
    const [numberFormOpen, setNumberFormOpen] = useState(false);
    const [numberKind, setNumberKind] = useState('');
    const budgetNumber = numberKind === 'budget';
    const [policyFormOpen, setPolicyFormOpen] = useState(false);
    const [policyBasis, setPolicyBasis] = useState<{
        version: number;
        policy?: AttachmentPolicy;
    }>();
    const [defaultBasis, setDefaultBasis] = useState<{
        version: number;
        id: number;
    }>();

    const [typeQuery, setTypeQuery] = useState('');
    const [orgQuery, setOrgQuery] = useState('');
    const [orgStatus, setOrgStatus] = useState('');
    const [numberQuery, setNumberQuery] = useState('');
    const { url } = usePage();
    const canManageUsers =
        me.roles.includes('administrator') &&
        me.permissions.includes('users.manage');
    const canManageSettings = canManageConfiguration(me);
    const canEditOpeTypes =
        me.roles.includes('administrator') && !me.roles.includes('client');
    const sections = configurationSections(me);
    const requested =
        new URL(url, 'http://localhost').searchParams.get('section') ??
        'overview';
    const section = sections.some((item) => item.key === requested)
        ? requested
        : 'overview';
    useEffect(() => {
        if (!canManageSettings) return;
        let live = true;
        Promise.all([
            api<Organizations>('core/organizations'),
            api<Settings>('core/settings'),
        ])
            .then(([o, s]) => {
                if (live) {
                    setOrgs(o.data);
                    setData(s.data);
                    setError('');
                }
            })
            .catch((e) => {
                if (live) setError(e.message);
            });
        return () => {
            live = false;
        };
    }, [revision, canManageSettings]);
    if (!canManageSettings)
        return (
            <ErrorNotice>
                Akun Anda tidak memiliki akses konfigurasi.
            </ErrorNotice>
        );
    if (error)
        return (
            <div className="space-y-3">
                <ErrorNotice>{error}</ErrorNotice>
                <Button
                    type="button"
                    variant="outline"
                    onClick={() => {
                        setError('');
                        setRevision((n) => n + 1);
                    }}
                >
                    Coba lagi
                </Button>
            </div>
        );
    if (!orgs || !data)
        return <LoadingNotice>Memuat konfigurasi…</LoadingNotice>;
    const get = (key: string) => data.settings.find((s) => s.key === key);
    const typeSetting = get('ope_types');
    const opeTypes = Array.isArray(typeSetting?.value)
        ? (typeSetting.value as OpeType[])
        : [];
    const visibleOpeTypes = opeTypes.filter(
        (type) =>
            type.key === opeEdit?.key ||
            `${type.key} ${type.name}`
                .toLocaleLowerCase('id-ID')
                .includes(typeQuery.trim().toLocaleLowerCase('id-ID')),
    );
    const visibleNumbers = data.numbering.filter((number) =>
        `${number.kind} ${number.definition_parsed.format} ${number.reason}`
            .toLocaleLowerCase('id-ID')
            .includes(numberQuery.trim().toLocaleLowerCase('id-ID')),
    );
    const policySetting = get('attachment_policy');
    const policy = attachmentPolicy(policySetting?.value);
    const reviewersSetting = get('spp_reviewers');
    const activeDivisions = orgs.divisions.filter(
        (division) =>
            division.active &&
            orgs.plants.some(
                (plant) => plant.id === division.plant_id && plant.active,
            ),
    );
    const defaultDepartmentId = Number(
        get('default_department_id')?.value ?? 0,
    );
    const currentDepartment = orgs.departments.find(
        (department) => department.id === defaultDepartmentId,
    );
    const activeDepartments = orgs.departments.filter(
        (department) =>
            department.active &&
            activeDivisions.some(
                (division) => division.id === department.division_id,
            ),
    );
    const parentLabel = (row: Plant | Division | Department) => {
        if ('plant_id' in row)
            return `Plant ${orgs.plants.find((plant) => plant.id === row.plant_id)?.name ?? 'tidak ditemukan'}`;
        if ('division_id' in row) {
            const division = orgs.divisions.find(
                (item) => item.id === row.division_id,
            );
            const plant = orgs.plants.find(
                (item) => item.id === division?.plant_id,
            );
            return `${plant?.name ?? 'Plant tidak ditemukan'} → ${division?.name ?? 'Divisi tidak ditemukan'}`;
        }
        return '';
    };
    const beginType = (row?: OpeType) => {
        setOpeBasis({ version: typeSetting?.version ?? 0, types: opeTypes });
        setOpeEdit(row);
        setOpeFormOpen(true);
    };
    const typeForm = (opeEdit?: OpeType) => (
        <ActionForm
            key={opeEdit?.key ?? 'new-type'}
            label={opeEdit ? 'Simpan jenis OPE' : 'Tambah jenis OPE'}
            submit={async (v, form) => {
                const key = opeEdit?.key ?? v.key.trim().toLowerCase();
                if (
                    !opeEdit &&
                    (opeBasis?.types ?? opeTypes).some(
                        (type) => type.key === key,
                    )
                )
                    throw new Error('Kode jenis OPE sudah digunakan.');
                const item = {
                    key,
                    name: v.name.trim(),
                    active: v.active === 'true',
                    required_categories: v.categories
                        .split('\n')
                        .map((category) => category.trim())
                        .filter(Boolean),
                };
                await api('core/settings/ope_types', 'PUT', {
                    version: opeBasis?.version ?? 0,
                    reason: v.reason,
                    value: opeEdit
                        ? (opeBasis?.types ?? opeTypes).map((type) =>
                              type.key === key ? item : type,
                          )
                        : [...(opeBasis?.types ?? opeTypes), item],
                });
                form.reset();
                setOpeEdit(undefined);
                setOpeFormOpen(false);
                setNotice('Jenis OPE berhasil disimpan.');
                setRevision((n) => n + 1);
            }}
        >
            {opeBasis && opeBasis.version !== (typeSetting?.version ?? 0) && (
                <p className="text-sm text-destructive">
                    Basis v{opeBasis.version} sudah berubah. Batalkan dan buka
                    data terbaru sebelum menyimpan.
                </p>
            )}
            <h3 className="border-t pt-5 text-sm font-semibold">
                {opeEdit ? 'Ubah jenis OPE' : 'Tambah jenis OPE'}
            </h3>
            {opeEdit ? (
                <p className="text-sm">
                    Mengubah jenis: <strong>{opeEdit.key}</strong>{' '}
                </p>
            ) : (
                <Field
                    name="key"
                    label="Kode jenis (huruf kecil, angka, - atau _)"
                />
            )}
            <Field name="name" label="Nama jenis OPE" value={opeEdit?.name} />
            <Field
                name="active"
                label="Status"
                value={String(opeEdit?.active ?? true)}
                options={[
                    { value: 'true', label: 'Aktif' },
                    {
                        value: 'false',
                        label: 'Nonaktif',
                    },
                ]}
            />
            <Field
                name="categories"
                label="Kategori lampiran wajib (satu per baris)"
                multiline
                required={false}
                value={opeEdit?.required_categories.join('\n')}
            />
            <Field
                name="reason"
                label="Alasan perubahan konfigurasi"
                multiline
            />
            <Button
                type="button"
                variant="outline"
                onClick={() => {
                    setOpeEdit(undefined);
                    setOpeFormOpen(false);
                }}
            >
                Batal
            </Button>
        </ActionForm>
    );
    return (
        <div className="space-y-5">
            <div className="flex justify-end">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={() => setRevision((n) => n + 1)}
                >
                    Muat ulang konfigurasi
                </Button>
            </div>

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
            <div hidden={section !== 'overview'}>
                <Panel title="Ringkasan konfigurasi">
                    <p className="text-sm text-muted-foreground">
                        Pilih bagian untuk melihat dan mengubah pengaturan.
                        Perubahan memerlukan alasan dan dicatat dalam histori.
                    </p>
                    <ul className="divide-y rounded-md border">
                        <li className="flex flex-wrap items-center justify-between gap-3 p-4">
                            <div>
                                <p className="font-medium">
                                    Kebijakan lampiran
                                </p>
                                <p className="text-sm text-muted-foreground">
                                    {policy && policy.types.length
                                        ? `Dikonfigurasi · versi ${policySetting?.version}`
                                        : 'Belum tersedia · unggahan dokumen tidak dapat dilakukan'}
                                </p>
                            </div>
                            <Button asChild variant="outline">
                                <Link
                                    href="/work/configuration?section=attachments"
                                    preserveState
                                >
                                    Kelola lampiran
                                </Link>
                            </Button>
                        </li>
                        <li className="flex flex-wrap items-center justify-between gap-3 p-4">
                            <div>
                                <p className="font-medium">Jenis OPE</p>
                                <p className="text-sm text-muted-foreground">
                                    {data.ope_types_ready
                                        ? `${opeTypes.filter((type) => type.active).length} jenis aktif`
                                        : 'Menunggu pembaruan database'}
                                </p>
                            </div>
                            <Button asChild variant="outline">
                                <Link
                                    href="/work/configuration?section=ope"
                                    preserveState
                                >
                                    Kelola jenis OPE
                                </Link>
                            </Button>
                        </li>
                        <li className="flex flex-wrap items-center justify-between gap-3 p-4">
                            <div>
                                <p className="font-medium">
                                    Integrasi PO/Receipt
                                </p>
                                <p className="text-sm text-muted-foreground">
                                    Ditunda dan nonaktif
                                </p>
                            </div>
                            <Button asChild variant="outline">
                                <Link
                                    href="/work/configuration?section=integration"
                                    preserveState
                                >
                                    Lihat status
                                </Link>
                            </Button>
                        </li>
                    </ul>
                </Panel>
            </div>
            <div hidden={section !== 'ope'}>
                <Panel title="Jenis OPE dan lampiran wajib">
                    {!data.ope_types_ready ? (
                        <p className="text-sm text-muted-foreground">
                            Pembaruan database diperlukan sebelum mengatur jenis
                            OPE.
                        </p>
                    ) : (
                        <>
                            <p className="text-sm text-muted-foreground">
                                Versi koleksi {typeSetting?.version ?? 0}. Buat
                                jenis OPE dan tentukan kategori lampiran wajib.
                                Satu baris untuk setiap kategori; kosong berarti
                                lampiran opsional.
                            </p>
                            {canEditOpeTypes && !opeFormOpen && (
                                <Button
                                    type="button"
                                    onClick={() => {
                                        beginType();
                                    }}
                                >
                                    Tambah jenis OPE
                                </Button>
                            )}
                            <label className="grid max-w-lg gap-1.5 text-sm font-medium">
                                Cari jenis OPE
                                <Input
                                    type="search"
                                    value={typeQuery}
                                    onChange={(event) =>
                                        setTypeQuery(event.target.value)
                                    }
                                    placeholder="Nama atau kode jenis"
                                />
                            </label>
                            <StructuredList<OpeType>
                                caption="Daftar jenis OPE"
                                rows={visibleOpeTypes}
                                rowKey={(item) => item.key}
                                rowDetail={(item) =>
                                    canEditOpeTypes &&
                                    opeFormOpen &&
                                    opeEdit?.key === item.key
                                        ? typeForm(opeEdit)
                                        : null
                                }
                                columns={[
                                    {
                                        key: 'code',
                                        label: 'Kode',
                                        render: (item) => item.key,
                                    },
                                    {
                                        key: 'name',
                                        label: 'Jenis OPE',
                                        render: (item) => (
                                            <strong>{item.name}</strong>
                                        ),
                                    },
                                    {
                                        key: 'categories',
                                        label: 'Lampiran wajib',
                                        render: (item) =>
                                            item.required_categories.length
                                                ? item.required_categories.join(
                                                      ', ',
                                                  )
                                                : 'Opsional',
                                    },
                                    {
                                        key: 'status',
                                        label: 'Status',
                                        render: (item) =>
                                            item.active ? 'Aktif' : 'Nonaktif',
                                    },
                                    ...(canEditOpeTypes
                                        ? [
                                              {
                                                  key: 'action',
                                                  label: 'Aksi',
                                                  render: (item: OpeType) => (
                                                      <Button
                                                          type="button"
                                                          variant="outline"
                                                          size="sm"
                                                          onClick={() => {
                                                              beginType(item);
                                                          }}
                                                      >
                                                          Ubah {item.name}
                                                      </Button>
                                                  ),
                                              },
                                          ]
                                        : []),
                                ]}
                            />
                            {opeTypes.length === 0 && (
                                <p className="rounded-md border border-dashed p-4 text-sm text-muted-foreground">
                                    Belum ada jenis OPE. Lampiran dapat diatur
                                    sebagai wajib setelah jenis dibuat.
                                </p>
                            )}
                            {opeTypes.length > 0 &&
                                visibleOpeTypes.length === 0 && (
                                    <p className="rounded-md border border-dashed p-4 text-sm text-muted-foreground">
                                        Tidak ada jenis OPE yang cocok dengan
                                        pencarian.
                                    </p>
                                )}
                            {canEditOpeTypes &&
                                opeFormOpen &&
                                !opeEdit &&
                                typeForm(undefined)}
                            {!canEditOpeTypes && (
                                <p className="text-sm text-muted-foreground">
                                    Hanya Administrator dapat mengubah jenis
                                    OPE.
                                </p>
                            )}
                        </>
                    )}
                </Panel>
            </div>
            {canManageSettings && (
                <div hidden={section !== 'organization'} className="space-y-5">
                    <div className="flex flex-wrap items-end gap-3">
                        <label className="grid min-w-0 flex-1 basis-52 gap-1.5 text-sm font-medium">
                            Cari organisasi
                            <Input
                                type="search"
                                value={orgQuery}
                                onChange={(event) =>
                                    setOrgQuery(event.target.value)
                                }
                                placeholder="Nama, kode, atau induk"
                            />
                        </label>
                        <label className="grid gap-1.5 text-sm font-medium">
                            Status
                            <select
                                className="min-h-11 rounded-md border border-input bg-background px-3 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:h-9 sm:min-h-0"
                                value={orgStatus}
                                onChange={(event) =>
                                    setOrgStatus(event.target.value)
                                }
                            >
                                <option value="">Semua status</option>
                                <option value="active">Aktif</option>
                                <option value="inactive">Nonaktif</option>
                            </select>
                        </label>
                        <label className="grid gap-1 text-sm font-medium">
                            Filter Plant
                            <select
                                className="min-h-9 rounded-md border bg-background px-2"
                                value={plantFilter}
                                onChange={(e) =>
                                    changeFilters({
                                        plant: e.target.value,
                                        division: null,
                                    })
                                }
                            >
                                <option value="">Semua Plant</option>
                                {orgs.plants.map((p) => (
                                    <option key={p.id} value={p.id}>
                                        {p.code} · {p.name}
                                    </option>
                                ))}
                            </select>
                        </label>
                        <label className="grid gap-1 text-sm font-medium">
                            Filter Divisi
                            <select
                                className="min-h-9 rounded-md border bg-background px-2"
                                value={divisionFilter}
                                onChange={(e) =>
                                    changeFilters({ division: e.target.value })
                                }
                            >
                                <option value="">Semua Divisi</option>
                                {orgs.divisions
                                    .filter(
                                        (d) =>
                                            !plantFilter ||
                                            String(d.plant_id) === plantFilter,
                                    )
                                    .map((d) => (
                                        <option key={d.id} value={d.id}>
                                            {
                                                orgs.plants.find(
                                                    (p) => p.id === d.plant_id,
                                                )?.code
                                            }{' '}
                                            · {d.name}
                                        </option>
                                    ))}
                            </select>
                        </label>
                    </div>
                    {(Object.keys(labels) as (keyof Organizations)[]).map(
                        (type) => {
                            const row =
                                edit?.type === type ? edit.row : undefined;
                            const visibleRows = orgs[type].filter((item) => {
                                if (row?.id === item.id) return true;
                                const division =
                                    'division_id' in item
                                        ? orgs.divisions.find(
                                              (d) => d.id === item.division_id,
                                          )
                                        : 'plant_id' in item
                                          ? item
                                          : null;
                                const plantId =
                                    division?.plant_id ??
                                    ('budget_prefix' in item ? item.id : null);
                                return (
                                    (!plantFilter ||
                                        String(plantId) === plantFilter) &&
                                    (!divisionFilter ||
                                        type === 'plants' ||
                                        String(division?.id) ===
                                            divisionFilter) &&
                                    `${item.code} ${item.name} ${parentLabel(item)}`
                                        .toLocaleLowerCase('id-ID')
                                        .includes(
                                            orgQuery
                                                .trim()
                                                .toLocaleLowerCase('id-ID'),
                                        ) &&
                                    (!orgStatus ||
                                        item.active ===
                                            (orgStatus === 'active'))
                                );
                            });

                            const orgForm = (
                                <ActionForm
                                    key={`${type}-${row?.id ?? 'new'}`}
                                    label={
                                        row
                                            ? `Simpan perubahan ${labels[type]}`
                                            : `Tambah ${labels[type]}`
                                    }
                                    submit={async (v) => {
                                        await api(
                                            `core/organizations/${type}${row ? `/${row.id}` : ''}`,
                                            row ? 'PATCH' : 'POST',
                                            {
                                                ...v,
                                                active: v.active === 'true',
                                                ...(row
                                                    ? {
                                                          version: row.version,
                                                      }
                                                    : {}),
                                            },
                                        );
                                        setEdit(undefined);
                                        setNewOrgType(undefined);
                                        setNotice(
                                            `${labels[type]} berhasil disimpan.`,
                                        );
                                        setRevision((n) => n + 1);
                                    }}
                                >
                                    <h3 className="border-t pt-5 text-sm font-semibold">
                                        {row
                                            ? `Ubah ${labels[type]}`
                                            : `Tambah ${labels[type]}`}
                                    </h3>
                                    {type !== 'plants' && (
                                        <p className="text-sm text-muted-foreground">
                                            Induk master yang sudah tersimpan
                                            tidak dapat dipindahkan; pilih induk
                                            aktif saat membuat data baru.
                                        </p>
                                    )}
                                    <div className="grid gap-3 sm:grid-cols-2">
                                        <Field
                                            name="code"
                                            label="Kode"
                                            value={row?.code}
                                        />
                                        <Field
                                            name="name"
                                            label="Nama"
                                            value={row?.name}
                                        />
                                        {type === 'plants' && (
                                            <>
                                                <Field
                                                    name="budget_prefix"
                                                    label="Budget prefix Plant"
                                                    value={
                                                        row &&
                                                        'budget_prefix' in row
                                                            ? row.budget_prefix
                                                            : ''
                                                    }
                                                />
                                                <Field
                                                    name="address"
                                                    label="Alamat"
                                                    multiline
                                                    required={false}
                                                    value={
                                                        row && 'address' in row
                                                            ? row.address
                                                            : ''
                                                    }
                                                />
                                            </>
                                        )}
                                        {type === 'divisions' && (
                                            <Field
                                                name="plant_id"
                                                label="Plant induk"
                                                value={
                                                    row && 'plant_id' in row
                                                        ? row.plant_id
                                                        : ''
                                                }
                                                options={orgs.plants
                                                    .filter((p) =>
                                                        row && 'plant_id' in row
                                                            ? p.id ===
                                                              row.plant_id
                                                            : p.active,
                                                    )
                                                    .map((p) => ({
                                                        value: String(p.id),
                                                        label: `${p.code} · ${p.name}`,
                                                    }))}
                                            />
                                        )}
                                        {type === 'departments' && (
                                            <Field
                                                name="division_id"
                                                label="Divisi induk"
                                                value={
                                                    row && 'division_id' in row
                                                        ? row.division_id
                                                        : ''
                                                }
                                                options={orgs.divisions
                                                    .filter((d) =>
                                                        row &&
                                                        'division_id' in row
                                                            ? d.id ===
                                                              row.division_id
                                                            : activeDivisions.includes(
                                                                  d,
                                                              ),
                                                    )
                                                    .map((d) => ({
                                                        value: String(d.id),
                                                        label: `${orgs.plants.find((p) => p.id === d.plant_id)?.code} → ${d.code} · ${d.name}`,
                                                    }))}
                                            />
                                        )}
                                        <Field
                                            name="active"
                                            label="Status master"
                                            value={
                                                row
                                                    ? String(
                                                          Boolean(row.active),
                                                      )
                                                    : 'true'
                                            }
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
                                            name="reason"
                                            label="Alasan perubahan"
                                        />
                                    </div>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => {
                                            setEdit(undefined);
                                            setNewOrgType(undefined);
                                        }}
                                    >
                                        Batal
                                    </Button>
                                </ActionForm>
                            );
                            return (
                                <Panel
                                    title={`Master ${labels[type]}`}
                                    key={type}
                                >
                                    {!row && newOrgType !== type && (
                                        <Button
                                            type="button"
                                            onClick={() => {
                                                setEdit(undefined);
                                                setNewOrgType(type);
                                            }}
                                        >
                                            Tambah {labels[type]}
                                        </Button>
                                    )}
                                    <div className="min-w-0">
                                        {orgs[type].length === 0 && (
                                            <p className="rounded-md border border-dashed p-4 text-sm text-muted-foreground">
                                                Belum ada data {labels[type]}.
                                            </p>
                                        )}
                                        {orgs[type].length > 0 &&
                                            visibleRows.length === 0 && (
                                                <p className="rounded-md border border-dashed p-4 text-sm text-muted-foreground">
                                                    Tidak ada data{' '}
                                                    {labels[type]} yang cocok
                                                    dengan filter.
                                                </p>
                                            )}
                                        <StructuredList<
                                            Plant | Division | Department
                                        >
                                            caption={`Daftar ${labels[type]}`}
                                            rows={visibleRows}
                                            rowKey={(item) => item.id}
                                            rowDetail={(item) =>
                                                row?.id === item.id
                                                    ? orgForm
                                                    : null
                                            }
                                            columns={[
                                                {
                                                    key: 'code',
                                                    label: 'Kode',
                                                    render: (item) => item.code,
                                                },
                                                {
                                                    key: 'name',
                                                    label: 'Nama',
                                                    render: (item) => (
                                                        <strong>
                                                            {item.name}
                                                        </strong>
                                                    ),
                                                },
                                                {
                                                    key: 'parent',
                                                    label: 'Induk',
                                                    render: (item) =>
                                                        parentLabel(item) ||
                                                        '—',
                                                },
                                                {
                                                    key: 'status',
                                                    label: 'Status',
                                                    render: (item) =>
                                                        item.active
                                                            ? 'Aktif'
                                                            : 'Nonaktif',
                                                },
                                                {
                                                    key: 'action',
                                                    label: 'Aksi',
                                                    render: (item) => (
                                                        <Button
                                                            type="button"
                                                            variant="outline"
                                                            size="sm"
                                                            onClick={() => {
                                                                setNewOrgType(
                                                                    undefined,
                                                                );
                                                                setEdit({
                                                                    type,
                                                                    row: item,
                                                                });
                                                            }}
                                                        >
                                                            Ubah {item.code}
                                                        </Button>
                                                    ),
                                                },
                                            ]}
                                        />
                                    </div>
                                    {newOrgType === type && !row && orgForm}
                                </Panel>
                            );
                        },
                    )}
                    <Panel title="Organisasi pemilik Project Engineering">
                        <p>
                            Default awal SJA-I → Operational → Engineering.
                            Perubahan tidak menulis ulang snapshot dokumen lama.
                        </p>
                        <p className="text-sm">
                            Organisasi saat ini:{' '}
                            <strong>
                                {currentDepartment
                                    ? `${parentLabel(currentDepartment)} → ${currentDepartment.name}`
                                    : 'Belum ditentukan'}
                            </strong>
                            {currentDepartment &&
                                !activeDepartments.includes(
                                    currentDepartment,
                                ) &&
                                ' (nonaktif)'}
                        </p>
                        {!defaultOrgOpen && (
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => {
                                    setDefaultBasis({
                                        version:
                                            get('default_department_id')
                                                ?.version ?? 0,
                                        id: defaultDepartmentId,
                                    });
                                    setDefaultOrgOpen(true);
                                }}
                            >
                                Ubah departemen default
                            </Button>
                        )}
                        {defaultOrgOpen && (
                            <ActionForm
                                submit={async (v) => {
                                    await api(
                                        'core/settings/default_department_id',
                                        'PUT',
                                        {
                                            value: Number(v.value),
                                            version: defaultBasis?.version ?? 0,
                                            reason: v.reason,
                                        },
                                    );
                                    setRevision((n) => n + 1);
                                    setDefaultOrgOpen(false);
                                    setNotice(
                                        'Departemen default berhasil disimpan.',
                                    );
                                }}
                            >
                                <Field
                                    name="value"
                                    label="Departemen Engineering default"
                                    value={defaultBasis?.id}
                                    options={orgs.departments
                                        .filter(
                                            (d) =>
                                                activeDepartments.includes(d) ||
                                                d.id === defaultBasis?.id,
                                        )
                                        .map((d) => ({
                                            value: String(d.id),
                                            label: `${parentLabel(d)} → ${d.code} · ${d.name}`,
                                        }))}
                                />
                                <Field
                                    name="reason"
                                    label="Alasan konfigurasi"
                                />
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setDefaultOrgOpen(false)}
                                >
                                    Batal
                                </Button>
                            </ActionForm>
                        )}
                    </Panel>
                </div>
            )}
            {section === 'currencies' && (
                <>
                    <CurrencySettings
                        catalog={data.currencies}
                        onSaved={() => {
                            setRevision((n) => n + 1);
                            setNotice('Master mata uang berhasil disimpan.');
                            onCurrencySaved?.();
                        }}
                    />
                    <QuantitySettings
                        setting={data.settings.find(
                            (item) => item.key === 'quantity_format',
                        )}
                        onSaved={() => {
                            setRevision((n) => n + 1);
                            setNotice('Format kuantitas berhasil disimpan.');
                            onCurrencySaved?.();
                        }}
                    />
                </>
            )}
            {section === 'material-units' && (
                <MaterialUnitSettings
                    catalog={data.material_units}
                    onSaved={() => {
                        setRevision((n) => n + 1);
                        setNotice('Master satuan berhasil disimpan.');
                    }}
                />
            )}
            {section === 'master-transfer' && (
                <MasterTransfer onSaved={() => setRevision((n) => n + 1)} />
            )}
            {section === 'project-summary' && (
                <ProjectSummaryTemplateSettings />
            )}
            <div hidden={section !== 'numbering'}>
                <Panel title="Format dan histori penomoran">
                    <p className="text-sm">
                        Komponen:{' '}
                        {
                            '{plant}, {division}, {department}, {budget_prefix}, {category}, {unit}, {year}, {calendar_year}, {budget_year}, {month}, {sequence}'
                        }
                        . Pratinjau memakai contoh periode dan seri yang
                        dipilih. Waktu efektif menggunakan UTC.
                    </p>
                    <label className="grid max-w-lg gap-1.5 text-sm font-medium">
                        Cari konfigurasi nomor
                        <Input
                            type="search"
                            value={numberQuery}
                            onChange={(event) =>
                                setNumberQuery(event.target.value)
                            }
                            placeholder="Jenis, format, atau alasan"
                        />
                    </label>
                    {data.numbering.length === 0 && (
                        <p className="rounded-md border border-dashed p-4 text-sm text-muted-foreground">
                            Belum ada format nomor yang dikonfigurasi.
                        </p>
                    )}
                    {data.numbering.length > 0 &&
                        visibleNumbers.length === 0 && (
                            <p className="rounded-md border border-dashed p-4 text-sm text-muted-foreground">
                                Tidak ada konfigurasi nomor yang cocok dengan
                                pencarian.
                            </p>
                        )}
                    {!!visibleNumbers.length && (
                        <div className="grid min-w-0 gap-4 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
                            <div className="min-w-0 overflow-x-auto rounded-md border">
                                <table className="w-full min-w-[420px] text-sm">
                                    <caption className="sr-only">
                                        Daftar konfigurasi penomoran
                                    </caption>
                                    <thead>
                                        <tr>
                                            {[
                                                'Dokumen / Versi',
                                                'Format',
                                                'Efektif UTC',
                                            ].map((title) => (
                                                <th key={title} scope="col">
                                                    {title}
                                                </th>
                                            ))}
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {visibleNumbers.map((item) => (
                                            <tr
                                                key={item.id}
                                                className={
                                                    String(item.id) ===
                                                    numberSelected
                                                        ? 'bg-muted'
                                                        : ''
                                                }
                                            >
                                                <td>
                                                    <Button
                                                        type="button"
                                                        variant="link"
                                                        className="h-auto p-0 text-left whitespace-normal"
                                                        aria-expanded={
                                                            String(item.id) ===
                                                            numberSelected
                                                        }
                                                        onClick={() =>
                                                            changeFilters({
                                                                number: item.id,
                                                            })
                                                        }
                                                    >
                                                        {numberKinds.find(
                                                            (k) =>
                                                                k.value ===
                                                                item.kind,
                                                        )?.label ??
                                                            item.kind}{' '}
                                                        · v{item.version}
                                                    </Button>
                                                </td>
                                                <td className="font-mono text-xs break-all">
                                                    {
                                                        item.definition_parsed
                                                            .format
                                                    }
                                                </td>
                                                <td>{item.effective_at}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                            {visibleNumbers
                                .filter(
                                    (item) =>
                                        String(item.id) === numberSelected,
                                )
                                .map((item) => (
                                    <section
                                        key={item.id}
                                        className="min-w-0 space-y-3 text-sm"
                                        aria-label="Detail penomoran"
                                    >
                                        <h3 className="font-semibold">
                                            {numberKinds.find(
                                                (k) => k.value === item.kind,
                                            )?.label ?? item.kind}{' '}
                                            · v{item.version}
                                        </h3>
                                        <dl className="grid gap-3">
                                            <div>
                                                <dt className="text-muted-foreground">
                                                    Format
                                                </dt>
                                                <dd className="font-mono break-all">
                                                    {
                                                        item.definition_parsed
                                                            .format
                                                    }
                                                </dd>
                                            </div>
                                            <div>
                                                <dt className="text-muted-foreground">
                                                    Urutan/reset
                                                </dt>
                                                <dd>
                                                    {item.kind === 'budget' &&
                                                    item.definition_parsed
                                                        .scope ===
                                                        budgetNumberScope
                                                        ? budgetNumberScopeLabel
                                                        : item.definition_parsed
                                                              .scope}{' '}
                                                    ·{' '}
                                                    {
                                                        item.definition_parsed
                                                            .digits
                                                    }{' '}
                                                    digit · mulai{' '}
                                                    {
                                                        item.definition_parsed
                                                            .start
                                                    }
                                                </dd>
                                            </div>
                                            <div>
                                                <dt className="text-muted-foreground">
                                                    Berlaku mulai UTC
                                                </dt>
                                                <dd>{item.effective_at}</dd>
                                            </div>
                                            <div>
                                                <dt className="text-muted-foreground">
                                                    Administrator
                                                </dt>
                                                <dd>{item.actor_name}</dd>
                                            </div>
                                            <div>
                                                <dt className="text-muted-foreground">
                                                    Alasan
                                                </dt>
                                                <dd className="break-words whitespace-pre-wrap">
                                                    {item.reason}
                                                </dd>
                                            </div>
                                        </dl>
                                        <Button
                                            variant="outline"
                                            onClick={() => {
                                                setNumberBase(item);
                                                setNumberKind(item.kind);
                                                setNumberFormOpen(true);
                                            }}
                                        >
                                            Buat versi dari konfigurasi ini
                                        </Button>
                                    </section>
                                ))}
                            {!visibleNumbers.some(
                                (item) => String(item.id) === numberSelected,
                            ) && (
                                <p className="text-sm text-muted-foreground">
                                    Pilih versi untuk melihat definisi dan
                                    alasan penerbitan.
                                </p>
                            )}
                        </div>
                    )}
                    {!numberFormOpen && (
                        <Button
                            type="button"
                            onClick={() => {
                                setNumberBase(undefined);
                                setNumberKind('');
                                setNumberFormOpen(true);
                            }}
                        >
                            Tambah versi penomoran
                        </Button>
                    )}
                    {numberFormOpen && (
                        <ActionForm
                            key={numberBase?.id ?? 'new-number'}
                            label="Simpan versi konfigurasi nomor"
                            preview={{
                                label: 'Pratinjau format baru',
                                run: (v) => previewNumber(v, true),
                            }}
                            submit={async (v) => {
                                await api('core/numbering', 'POST', {
                                    ...numberDefinition(v),
                                    kind: v.kind,
                                    effective_at: v.effective_at,
                                    reason: v.reason,
                                });
                                setRevision((n) => n + 1);
                                setNumberFormOpen(false);
                                setNotice('Versi penomoran berhasil disimpan.');
                            }}
                        >
                            <div className="grid gap-3 sm:grid-cols-2">
                                <Field
                                    name="kind"
                                    label="Jenis dokumen"
                                    options={numberKinds}
                                    value={numberBase?.kind}
                                    onOptionChange={setNumberKind}
                                />
                                <Field
                                    key={`format-${numberKind}`}
                                    name="format"
                                    label="Format nomor dengan komponen"
                                    value={
                                        numberBase?.kind === numberKind
                                            ? numberBase?.definition_parsed
                                                  .format
                                            : budgetNumber
                                              ? '{category} {year}-{sequence}'
                                              : undefined
                                    }
                                />
                                {budgetNumber ? (
                                    <dl className="grid gap-2 text-sm">
                                        <dt className="font-medium">
                                            Lingkup urutan/reset
                                        </dt>
                                        <dd>{budgetNumberScopeLabel}</dd>
                                        <dd>
                                            Gunakan{' '}
                                            {'{category} {year}-{sequence}'}{' '}
                                            untuk membedakan kategori, unit, dan
                                            tahun anggaran.
                                        </dd>
                                    </dl>
                                ) : (
                                    <Field
                                        name="scope"
                                        value={
                                            numberBase?.kind === numberKind
                                                ? numberBase?.definition_parsed
                                                      .scope
                                                : undefined
                                        }
                                        label="Lingkup urutan/reset"
                                        options={[
                                            {
                                                value: 'global',
                                                label: 'Global, tanpa reset',
                                            },
                                            {
                                                value: 'plant',
                                                label: 'Per Plant',
                                            },
                                            {
                                                value: 'year',
                                                label: 'Per tahun',
                                            },
                                            {
                                                value: 'plant_year',
                                                label: 'Per Plant/tahun',
                                            },
                                            {
                                                value: 'year_month',
                                                label: 'Per bulan kalender',
                                            },
                                            {
                                                value: 'plant_year_month',
                                                label: 'Per Plant/bulan kalender',
                                            },
                                            {
                                                value: budgetNumberScope,
                                                label: 'Per kategori/Plant/tahun',
                                            },
                                        ]}
                                    />
                                )}
                                <Field
                                    key={
                                        budgetNumber
                                            ? 'budget-digits'
                                            : 'document-digits'
                                    }
                                    name="digits"
                                    value={
                                        numberBase?.kind === numberKind
                                            ? numberBase?.definition_parsed
                                                  .digits
                                            : budgetNumber
                                              ? 2
                                              : undefined
                                    }
                                    label="Panjang digit urutan"
                                    type="number"
                                    min="1"
                                    max="12"
                                />
                                <Field
                                    key={
                                        budgetNumber
                                            ? 'budget-start'
                                            : 'document-start'
                                    }
                                    name="start"
                                    value={
                                        numberBase?.kind === numberKind
                                            ? numberBase?.definition_parsed
                                                  .start
                                            : budgetNumber
                                              ? 1
                                              : undefined
                                    }
                                    label="Nomor urut awal (untuk seri baru)"
                                    type="number"
                                    min="1"
                                />
                                <Field
                                    name="effective_at"
                                    label="Berlaku mulai"
                                    type="datetime-local"
                                />
                                <Field
                                    name="reason"
                                    label="Alasan perubahan"
                                    multiline
                                />
                            </div>
                            <details>
                                <summary className="cursor-pointer py-2">
                                    Data contoh pratinjau
                                </summary>
                                <NumberSampleFields plants={orgs.plants} />
                            </details>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setNumberFormOpen(false)}
                            >
                                Batal
                            </Button>
                        </ActionForm>
                    )}
                    <details>
                        <summary className="cursor-pointer py-3">
                            Preview dari konfigurasi efektif
                        </summary>
                        <ActionForm
                            label="Pratinjau konfigurasi efektif"
                            submit={(v) => previewNumber(v)}
                        >
                            <Field
                                name="kind"
                                label="Jenis dokumen pratinjau"
                                options={numberKinds}
                            />
                            <NumberSampleFields plants={orgs.plants} />
                        </ActionForm>
                    </details>
                </Panel>
            </div>
            <div hidden={section !== 'attachments'}>
                <Panel title="Kebijakan lampiran">
                    <p>
                        Admin menetapkan nilai yang disahkan perusahaan. Angka
                        rekomendasi audit tidak diaktifkan otomatis. Saat ini
                        pemeriksaan konten mendukung PDF, PNG dan JPEG. Versi
                        lama tetap tersimpan; perubahan limit tidak menghapus
                        berkas historis.
                    </p>
                    <div className="rounded-md border bg-muted/30 p-4 text-sm">
                        <p className="font-medium">
                            {policy && policy.types.length
                                ? `Kebijakan tersedia · versi ${policySetting?.version}`
                                : 'Kebijakan belum tersedia'}
                        </p>
                        <p className="mt-1 text-muted-foreground">
                            {policy && policy.types.length
                                ? `Maksimal ${policy.max_files} berkas, total ${policy.aggregate_mb} MB, retensi ${policy.retention_days} hari.`
                                : 'Unggahan tidak tersedia sampai kebijakan disimpan oleh Administrator.'}
                        </p>
                        {policy && policy.types.length > 0 && (
                            <ul className="mt-2 space-y-1">
                                {policy.types.map((type) => (
                                    <li key={type.mime}>
                                        {type.mime} · maksimal {type.max_mb} MB
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                    {!policyFormOpen && (
                        <Button
                            type="button"
                            onClick={() => {
                                setPolicyBasis({
                                    version: policySetting?.version ?? 0,
                                    policy,
                                });
                                setPolicyFormOpen(true);
                            }}
                        >
                            {policy
                                ? 'Ubah kebijakan'
                                : 'Atur kebijakan lampiran'}
                        </Button>
                    )}
                    {policyFormOpen && (
                        <ActionForm
                            key={`policy-${policyBasis?.version ?? 0}`}
                            label="Simpan kebijakan lampiran"
                            submit={async (v) => {
                                const types = [
                                    {
                                        mime: 'application/pdf',
                                        max_mb: Number(v.pdf),
                                    },
                                    {
                                        mime: 'image/png',
                                        max_mb: Number(v.png),
                                    },
                                    {
                                        mime: 'image/jpeg',
                                        max_mb: Number(v.jpeg),
                                    },
                                ].filter((t) => t.max_mb > 0);
                                await api(
                                    'core/settings/attachment_policy',
                                    'PUT',
                                    {
                                        version: policyBasis?.version ?? 0,
                                        reason: v.reason,
                                        value: {
                                            max_files: Number(v.max_files),
                                            aggregate_mb: Number(
                                                v.aggregate_mb,
                                            ),
                                            retention_days: Number(
                                                v.retention_days,
                                            ),
                                            types,
                                        },
                                    },
                                );
                                setRevision((n) => n + 1);
                                setPolicyFormOpen(false);
                                setNotice(
                                    'Kebijakan lampiran berhasil disimpan.',
                                );
                            }}
                        >
                            <div className="grid gap-3 sm:grid-cols-2">
                                <AttachmentPolicyFields
                                    policy={policyBasis?.policy}
                                />
                                <Field
                                    name="reason"
                                    label="Dasar kebijakan/alasan"
                                    multiline
                                />
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setPolicyFormOpen(false)}
                            >
                                Batal
                            </Button>
                        </ActionForm>
                    )}
                    <p className="text-sm">
                        Retensi adalah metadata kebijakan; tidak ada penghapusan
                        otomatis atau klaim penyimpanan WORM/offsite.
                    </p>
                </Panel>
            </div>
            {canManageUsers && (
                <ReviewerPanel
                    key={me.id}
                    active={section === 'reviewers'}
                    reviewersSetting={reviewersSetting}
                    onSaved={() => {
                        setRevision((n) => n + 1);
                        setNotice('Penunjukan pemeriksa berhasil disimpan.');
                    }}
                />
            )}
            <div hidden={section !== 'integration'}>
                <Panel title="Sinkronisasi eksternal PO/Receipt">
                    <p className="text-sm text-muted-foreground">
                        {data.integration.reason}
                    </p>
                    <Badge variant="secondary">Deferred / Disabled</Badge>
                    {me.roles.includes('administrator') &&
                        !me.roles.includes('client') && (
                            <ActionForm
                                label="Simpan status nonaktif"
                                submit={async (values, form) => {
                                    await api(
                                        'core/settings/po_integration_enabled',
                                        'PUT',
                                        {
                                            value: false,
                                            version: data.integration.version,
                                            reason: values.reason,
                                        },
                                    );
                                    form.reset();
                                    setNotice(
                                        'Status nonaktif PO/Receipt tersimpan.',
                                    );
                                    setRevision((n) => n + 1);
                                }}
                            >
                                <Field
                                    name="reason"
                                    label="Alasan penetapan status"
                                    multiline
                                />
                            </ActionForm>
                        )}
                </Panel>
            </div>
        </div>
    );
}

export function ReviewerPanel({
    active,
    reviewersSetting,
    onSaved,
}: {
    active: boolean;
    reviewersSetting?: Setting;
    onSaved: () => void;
}) {
    const [users, setUsers] = useState<UserRow[]>();
    const [error, setError] = useState('');
    const [reviewerFormOpen, setReviewerFormOpen] = useState(false);
    const [removeReviewer, setRemoveReviewer] = useState<number>();
    const [reviewerBasis, setReviewerBasis] = useState<{
        version: number;
        ids: number[];
    }>();
    useEffect(() => {
        if (!active || users || error) return;
        let live = true;
        loadUsers().then(
            (rows) => {
                if (live) setUsers(rows);
            },
            (cause: unknown) => {
                if (live)
                    setError(
                        cause instanceof Error && cause.message
                            ? cause.message
                            : 'Daftar pengguna gagal dimuat.',
                    );
            },
        );
        return () => {
            live = false;
        };
    }, [active, users, error]);

    if (!active && !reviewerFormOpen) return null;
    if (error)
        return (
            <div className="space-y-3">
                <ErrorNotice>{error}</ErrorNotice>
                <Button
                    type="button"
                    variant="outline"
                    onClick={() => setError('')}
                >
                    Coba lagi
                </Button>
            </div>
        );
    if (!users)
        return <LoadingNotice>Memuat akun pemeriksa SPP…</LoadingNotice>;
    const reviewerIds = Array.isArray(reviewersSetting?.value)
        ? reviewersSetting.value.filter(
              (id): id is number => typeof id === 'number',
          )
        : [];
    const { candidates, missing: unknownReviewerIds } = reviewerSelection(
        users,
        reviewerIds,
    );

    return (
        <div hidden={!active}>
            <Panel title="Penunjukan pemeriksa dampak SPP">
                <p>
                    Pilih akun Engineering dengan izin pemeriksaan dampak.
                    Penunjukan fungsi ini tidak menambah role baru dan tidak
                    memberi approval bisnis Manager.
                </p>
                {reviewerIds.length === 0 ? (
                    <p className="rounded-md border border-dashed p-4 text-sm text-muted-foreground">
                        Belum ada pemeriksa yang ditunjuk.
                    </p>
                ) : (
                    <StructuredList
                        caption="Pemeriksa yang ditunjuk"
                        rows={reviewerIds.map((id) => ({
                            id,
                            user: users.find((item) => Number(item.id) === id),
                        }))}
                        rowKey={(row) => row.id}
                        columns={[
                            {
                                key: 'name',
                                label: 'Akun',
                                render: (row) =>
                                    row.user?.name ??
                                    `Akun #${row.id} tidak ditemukan`,
                            },
                            {
                                key: 'email',
                                label: 'Email',
                                render: (row) => row.user?.email ?? '—',
                            },
                            {
                                key: 'active',
                                label: 'Status',
                                render: (row) =>
                                    row.user?.active
                                        ? 'Aktif'
                                        : 'Nonaktif / tidak ditemukan',
                            },
                            {
                                key: 'action',
                                label: 'Aksi',
                                render: (row) => (
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => {
                                            setReviewerFormOpen(false);
                                            setReviewerBasis({
                                                version:
                                                    reviewersSetting?.version ??
                                                    0,
                                                ids: reviewerIds,
                                            });
                                            setRemoveReviewer(row.id);
                                        }}
                                    >
                                        Cabut penunjukan
                                    </Button>
                                ),
                            },
                        ]}
                        rowDetail={(row) =>
                            removeReviewer === row.id ? (
                                <ActionForm
                                    key={row.id}
                                    label="Simpan pencabutan"
                                    submit={async (values) => {
                                        await api(
                                            'core/settings/spp_reviewers',
                                            'PUT',
                                            {
                                                value: (
                                                    reviewerBasis?.ids ??
                                                    reviewerIds
                                                ).filter((id) => id !== row.id),
                                                version:
                                                    reviewerBasis?.version ?? 0,
                                                reason: values.reason,
                                            },
                                        );
                                        setRemoveReviewer(undefined);
                                        onSaved();
                                    }}
                                >
                                    <Field
                                        name="reason"
                                        label="Alasan pencabutan"
                                    />
                                    <Button
                                        variant="outline"
                                        type="button"
                                        onClick={() =>
                                            setRemoveReviewer(undefined)
                                        }
                                    >
                                        Batal
                                    </Button>
                                </ActionForm>
                            ) : null
                        }
                    />
                )}
                {!reviewerFormOpen && (
                    <Button
                        type="button"
                        onClick={() => {
                            setRemoveReviewer(undefined);
                            setReviewerBasis({
                                version: reviewersSetting?.version ?? 0,
                                ids: reviewerIds,
                            });
                            setReviewerFormOpen(true);
                        }}
                    >
                        Ubah penunjukan
                    </Button>
                )}
                {reviewerFormOpen && (
                    <ActionForm
                        key={`reviewers-${reviewerBasis?.version ?? 0}`}
                        submit={async (v, form) => {
                            const value = Array.from(
                                form.querySelectorAll<HTMLInputElement>(
                                    'input[name="reviewers"]:checked',
                                ),
                            ).map((input) => Number(input.value));
                            await api('core/settings/spp_reviewers', 'PUT', {
                                value,
                                version: reviewerBasis?.version ?? 0,
                                reason: v.reason,
                            });
                            onSaved();
                            setReviewerFormOpen(false);
                        }}
                    >
                        <ReviewerOptions
                            candidates={candidates}
                            missing={unknownReviewerIds}
                            selected={reviewerBasis?.ids ?? reviewerIds}
                        />
                        <Field name="reason" label="Alasan penunjukan" />
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setReviewerFormOpen(false)}
                        >
                            Batal
                        </Button>
                    </ActionForm>
                )}
            </Panel>
        </div>
    );
}
