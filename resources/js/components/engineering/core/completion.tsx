import { focusApprovalTarget } from './approval-inbox';
import { router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { api } from '@/api/engineering';
import type { Me } from '@/api/engineering';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    EmptyNotice,
    ErrorNotice,
    LoadingNotice,
} from '@/components/ui/feedback';
import ProjectAssets, {
    ProjectAssetImpact,
} from '@/components/engineering/project-assets';
import { ActionForm, Field, Panel, day, states } from './ui';
import type { Options, Work } from './types';
import type { ReactNode } from 'react';

type TestRow = {
    id: number;
    type: string;
    title: string;
    criteria: string;
    result: string;
    external_party: string | null;
    performed_on: string;
    document_id: number | null;
    passed: boolean;
    status: string;
    version: number;
    created_by: number;
};
type Finding = {
    id: number;
    description: string;
    severity: string;
    owner_id: number;
    due_on: string;
    status: string;
    version: number;
    resolved_by: number | null;
};
type Handover = {
    id: number;
    number: number;
    official_number: string | null;
    status: string;
    version: number;
    external_client: string;
    manager_id: number;
    created_by: number;
    verified_by: number | null;
    asset_related: boolean;
    document_id: number | null;
    document_hash: string;
    signature_method: 'signed_pdf' | 'manager_in_app';
    manager_signature?: string | null;
    manager_signed?: boolean;
    asset_acknowledged_by: number | null;
};
type Obligation = {
    kind: string;
    owner_id: string;
    due_on: string;
    reason: string;
    source_key: string;
    key?: string;
};
type Closeout = {
    id: number;
    status: string;
    version: number;
    reason: string;
    material_review: string;
    submitted_by: number;
    obligations: Obligation[];
};
type Data = {
    manager_consent: string;
    required_obligations: { key: string; title: string }[];
    tests: TestRow[];
    findings: Finding[];
    handovers: Handover[];
    closeouts: Closeout[];
    followups: {
        id: number;
        closeout_id: number;
        actor_id: number;
        document_id: number | null;
        status: string;
        version: number;
        review_reason: string | null;
        obligation_key: string;
        note: string;
        created_at: string;
    }[];
};
type FileRow = {
    id: number;
    original_name: string;
    purpose: string;
    mime: string;
};
const completionSections = {
    tests: 'Pengujian / UAT',
    findings: 'Temuan',
    assets: 'Aset',
    bast: 'BAST Project',
    closeout: 'Penutupan',
};
type CompletionSection = keyof typeof completionSections;

function RecordTable<Row extends { id: number }>({
    rows,
    selected,
    select,
    columns,
    heading,
}: {
    rows: Row[];
    selected: number;
    select: (id: number) => void;
    columns: { label: string; value: (row: Row) => ReactNode }[];
    heading: string;
}) {
    if (!rows.length)
        return <EmptyNotice>Belum ada {heading.toLowerCase()}.</EmptyNotice>;
    return (
        <div
            className="overflow-x-auto rounded-md border"
            tabIndex={0}
            aria-label={heading}
        >
            <table className="w-full min-w-[490px] text-sm">
                <thead>
                    <tr>
                        {columns.map((column) => (
                            <th key={column.label} scope="col">
                                {column.label}
                            </th>
                        ))}
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    {rows.map((row) => (
                        <tr
                            key={row.id}
                            className={
                                Number(row.id) === selected ? 'bg-muted' : ''
                            }
                        >
                            {columns.map((column) => (
                                <td key={column.label}>{column.value(row)}</td>
                            ))}
                            <td>
                                <Button
                                    size="sm"
                                    variant="outline"
                                    aria-expanded={Number(row.id) === selected}
                                    onClick={() => select(Number(row.id))}
                                >
                                    Detail #{row.id}
                                </Button>
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

export default function Completion({
    work,
    me,
    options,
    refresh,
}: {
    work: Work;
    me: Me;
    options: Options;
    refresh: () => void;
}) {
    const { url } = usePage();
    const params = new URL(url, 'http://localhost').searchParams;
    const legacyHash =
        typeof window === 'undefined' ? '' : window.location.hash;
    const legacySection = legacyHash.startsWith('#bast_release-')
        ? 'bast'
        : legacyHash.startsWith('#closeout-')
          ? 'closeout'
          : 'tests';
    const requested = params.get('completion') as CompletionSection | null;
    const section =
        requested && Object.hasOwn(completionSections, requested)
            ? requested
            : legacySection;
    const selected =
        Number(params.get('entry') ?? legacyHash.split('-').at(-1)) || 0;
    function navigate(nextSection: CompletionSection, id = 0) {
        const next = new URL(url, 'http://localhost');
        next.searchParams.set('section', 'completion');
        next.searchParams.set('completion', nextSection);
        if (id) next.searchParams.set('entry', String(id));
        else next.searchParams.delete('entry');
        router.replace({
            url: next.pathname + next.search,
            preserveScroll: true,
            preserveState: true,
        });
    }
    const [data, setData] = useState<Data>();
    const [files, setFiles] = useState<FileRow[]>([]);
    const [revision, setRevision] = useState(0);
    const [error, setError] = useState('');
    const [assets, setAssets] = useState(false);
    const [obligations, setObligations] = useState<Obligation[]>([]);
    const path = `core/completion/${work.id}`;
    const can = (p: string) =>
        work.can_operate !== false && me.permissions.includes(p);
    const lead = work.can_operate !== false && String(work.leader_id) === me.id;
    const manager =
        work.can_operate !== false && me.roles.includes('engineering_manager');
    const closed =
        work.work_status === 'cancelled' ||
        data?.closeouts.some((c) => c.status === 'approved');
    useEffect(() => {
        let live = true;
        Promise.all([
            api<Data>(path),
            api<FileRow[]>(`core/project/${work.id}/files`),
        ])
            .then(([r, f]) => {
                if (live) {
                    setData(r.data);
                    setFiles(f.data);
                    setError('');
                }
            })
            .catch((e) => {
                if (live) setError(e.message);
            });
        return () => {
            live = false;
        };
    }, [path, work.id, work.version, revision]);
    const reload = () => {
        setRevision((n) => n + 1);
        refresh();
    };
    const fileOptions = files.map((f) => ({
        value: String(f.id),
        label: f.original_name,
    }));
    const people = options.people.filter(
        (p) =>
            String(work.leader_id) === p.id ||
            work.members.some((m) => m.active && String(m.id) === p.id),
    );
    const bools = [
        { value: 'true', label: 'Ya' },
        { value: 'false', label: 'Tidak' },
    ];
    if (error)
        return (
            <div className="space-y-2">
                <ErrorNotice>{error}</ErrorNotice>
                <Button variant="outline" onClick={reload}>
                    Coba lagi
                </Button>
            </div>
        );
    if (!data)
        return (
            <LoadingNotice>Memuat pengujian dan serah terima…</LoadingNotice>
        );
    const visibleSections = (
        Object.keys(completionSections) as CompletionSection[]
    ).filter(
        (item) =>
            item !== 'assets' ||
            me.business_monitor ||
            me.permissions.includes('assets.view'),
    );
    const activeSection = visibleSections.includes(section) ? section : 'tests';
    const selectedTest =
        data.tests.find((item) => Number(item.id) === selected) ??
        data.tests[0];
    const selectedFinding =
        data.findings.find((item) => Number(item.id) === selected) ??
        data.findings[0];
    const selectedHandover =
        data.handovers.find((item) => Number(item.id) === selected) ??
        data.handovers[0];
    const selectedCloseout =
        data.closeouts.find((item) => Number(item.id) === selected) ??
        data.closeouts[0];
    return (
        <div className="min-w-0 space-y-4">
            <nav
                aria-label="Bagian penyelesaian"
                className="flex flex-wrap gap-2"
            >
                {visibleSections.map((item) => (
                    <Button
                        key={item}
                        variant={activeSection === item ? 'default' : 'outline'}
                        aria-pressed={activeSection === item}
                        onClick={() => navigate(item)}
                    >
                        {completionSections[item]}
                    </Button>
                ))}
            </nav>

            {activeSection === 'tests' && (
                <Panel title="Pengujian teknis dan UAT eksternal">
                    <p>
                        Engineering mencatat hasil pihak eksternal beserta
                        bukti. Client tidak mendapat akun/akses Project. Unggah
                        bukti pada bagian Dokumen sebelum mencatat pengujian.
                    </p>
                    {!closed &&
                        work.can_operate_team !== false &&
                        can('testing.record') && (
                            <details className="rounded-md border p-3">
                                <summary className="cursor-pointer font-medium">
                                    Tambah pengujian
                                </summary>
                                <div className="pt-3">
                                    <ActionForm
                                        label="Catat pengujian"
                                        submit={async (v) => {
                                            const { data: created } =
                                                await api<{
                                                    id: string;
                                                }>(`${path}/tests`, 'POST', {
                                                    ...v,
                                                    passed: v.passed === 'true',
                                                });
                                            navigate(
                                                'tests',
                                                Number(created.id),
                                            );
                                            reload();
                                        }}
                                    >
                                        <div className="grid gap-3 sm:grid-cols-2">
                                            <Field
                                                name="type"
                                                label="Jenis pengujian"
                                                options={[
                                                    {
                                                        value: 'technical',
                                                        label: 'Uji teknis internal',
                                                    },
                                                    {
                                                        value: 'external_uat',
                                                        label: 'Hasil UAT pihak eksternal',
                                                    },
                                                ]}
                                            />
                                            <Field
                                                name="title"
                                                label="Nama pengujian"
                                            />
                                            <Field
                                                name="criteria"
                                                label="Kriteria"
                                                multiline
                                            />
                                            <Field
                                                name="result"
                                                label="Hasil dan catatan"
                                                multiline
                                            />
                                            <Field
                                                name="passed"
                                                label="Lulus"
                                                options={bools}
                                            />
                                            <Field
                                                name="external_party"
                                                label="Nama pihak eksternal (wajib untuk UAT)"
                                                required={false}
                                            />
                                            <Field
                                                name="performed_on"
                                                label="Tanggal pengujian"
                                                type="date"
                                                value={day()}
                                            />
                                            <Field
                                                name="document_id"
                                                label="Bukti pengujian"
                                                options={fileOptions}
                                            />
                                        </div>
                                    </ActionForm>
                                </div>
                            </details>
                        )}
                    <RecordTable
                        rows={data.tests}
                        heading="Pengujian"
                        selected={Number(selectedTest?.id)}
                        select={(id) => navigate('tests', id)}
                        columns={[
                            { label: 'Pengujian', value: (t) => t.title },
                            {
                                label: 'Jenis',
                                value: (t) =>
                                    t.type === 'external_uat'
                                        ? 'UAT eksternal'
                                        : 'Teknis',
                            },
                            {
                                label: 'Hasil',
                                value: (t) =>
                                    t.passed ? 'Lulus' : 'Tidak lulus',
                            },
                            {
                                label: 'Status',
                                value: (t) => states[t.status] ?? t.status,
                            },
                        ]}
                    />
                    {data.tests
                        .filter((t) => t.id === selectedTest?.id)
                        .map((t) => (
                            <article
                                key={t.id}
                                className="space-y-2 border-b py-3"
                            >
                                <h3>
                                    {t.title} ·{' '}
                                    {t.type === 'external_uat'
                                        ? 'UAT eksternal'
                                        : 'Teknis'}{' '}
                                    · {t.passed ? 'Lulus' : 'Tidak lulus'} ·{' '}
                                    {states[t.status] ?? t.status}
                                </h3>
                                <dl className="grid gap-3 text-sm sm:grid-cols-2">
                                    <div>
                                        <dt className="text-muted-foreground">
                                            Tanggal pengujian
                                        </dt>
                                        <dd>{t.performed_on}</dd>
                                    </div>
                                    {t.external_party && (
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Pihak eksternal
                                            </dt>
                                            <dd>{t.external_party}</dd>
                                        </div>
                                    )}
                                    <div>
                                        <dt className="text-muted-foreground">
                                            Kriteria
                                        </dt>
                                        <dd className="break-words whitespace-pre-wrap">
                                            {t.criteria}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-muted-foreground">
                                            Hasil
                                        </dt>
                                        <dd className="break-words whitespace-pre-wrap">
                                            {t.result}
                                        </dd>
                                    </div>
                                </dl>
                                {t.document_id && (
                                    <a
                                        className="underline"
                                        href={`/api/v1/core/project/${work.id}/files/${t.document_id}`}
                                    >
                                        Unduh bukti pengujian
                                    </a>
                                )}
                                {!closed &&
                                    (lead || manager) &&
                                    t.status === 'recorded' &&
                                    String(t.created_by) !== me.id && (
                                        <ActionForm
                                            label="Verifikasi catatan pengujian"
                                            submit={async (v) => {
                                                await api(
                                                    `${path}/tests/${t.id}/verify`,
                                                    'POST',
                                                    {
                                                        ...v,
                                                        version: t.version,
                                                        accept:
                                                            v.accept === 'true',
                                                    },
                                                );
                                                reload();
                                            }}
                                        >
                                            <Field
                                                name="accept"
                                                label="Catatan dapat diverifikasi"
                                                options={bools}
                                            />
                                            <Field
                                                name="reason"
                                                label="Alasan hasil verifikasi"
                                            />
                                        </ActionForm>
                                    )}
                            </article>
                        ))}
                </Panel>
            )}
            {activeSection === 'findings' && (
                <Panel title="Temuan dan perbaikan">
                    {!closed && (lead || manager) && (
                        <details className="rounded-md border p-3">
                            <summary className="cursor-pointer font-medium">
                                Tambah temuan
                            </summary>
                            <div className="pt-3">
                                <ActionForm
                                    label="Catat temuan"
                                    submit={async (v) => {
                                        const { data: created } = await api<{
                                            id: string;
                                        }>(`${path}/findings`, 'POST', v);
                                        navigate(
                                            'findings',
                                            Number(created.id),
                                        );
                                        reload();
                                    }}
                                >
                                    <Field
                                        name="description"
                                        label="Deskripsi temuan"
                                        multiline
                                    />
                                    <Field
                                        name="severity"
                                        label="Tingkat temuan"
                                        options={[
                                            {
                                                value: 'critical',
                                                label: 'Kritis (memblokir serah terima)',
                                            },
                                            { value: 'minor', label: 'Minor' },
                                        ]}
                                    />
                                    <Field
                                        name="owner_id"
                                        label="PIC perbaikan"
                                        options={people.map((p) => ({
                                            value: p.id,
                                            label: p.name,
                                        }))}
                                    />
                                    <Field
                                        name="due_on"
                                        label="Tenggat"
                                        type="date"
                                    />
                                </ActionForm>
                            </div>
                        </details>
                    )}
                    <RecordTable
                        rows={data.findings}
                        heading="Temuan"
                        selected={Number(selectedFinding?.id)}
                        select={(id) => navigate('findings', id)}
                        columns={[
                            { label: 'Temuan', value: (f) => f.description },
                            { label: 'Tingkat', value: (f) => f.severity },
                            { label: 'Tenggat', value: (f) => f.due_on },
                            {
                                label: 'Status',
                                value: (f) => states[f.status] ?? f.status,
                            },
                        ]}
                    />
                    {data.findings
                        .filter((f) => f.id === selectedFinding?.id)
                        .map((f) => {
                            const actionable =
                                !closed ||
                                data.closeouts.some(
                                    (c) =>
                                        c.status === 'approved' &&
                                        c.obligations.some(
                                            (o) => o.key === `minor:${f.id}`,
                                        ),
                                );
                            return (
                                <article
                                    key={`${f.id}:${f.version}`}
                                    className="space-y-2 border-b py-3"
                                >
                                    <h3>
                                        {f.description} ·{' '}
                                        {f.severity === 'critical'
                                            ? 'Kritis'
                                            : 'Minor'}{' '}
                                        · {states[f.status] ?? f.status} ·{' '}
                                        {f.due_on}
                                    </h3>
                                    {actionable &&
                                        String(f.owner_id) === me.id &&
                                        f.status === 'open' && (
                                            <ActionForm
                                                label="Ajukan hasil perbaikan"
                                                submit={async (v) => {
                                                    await api(
                                                        `${path}/findings/${f.id}/action`,
                                                        'POST',
                                                        {
                                                            ...v,
                                                            version: f.version,
                                                            action: 'resolve',
                                                        },
                                                    );
                                                    reload();
                                                }}
                                            >
                                                <Field
                                                    name="document_id"
                                                    label="Bukti perbaikan"
                                                    options={fileOptions}
                                                />
                                                <Field
                                                    name="reason"
                                                    label="Tindakan perbaikan"
                                                    multiline
                                                />
                                            </ActionForm>
                                        )}
                                    {actionable &&
                                        (lead || (!closed && manager)) &&
                                        f.status === 'awaiting_review' &&
                                        String(f.resolved_by) !== me.id && (
                                            <ActionForm
                                                label="Verifikasi perbaikan"
                                                submit={async (v) => {
                                                    await api(
                                                        `${path}/findings/${f.id}/action`,
                                                        'POST',
                                                        {
                                                            ...v,
                                                            version: f.version,
                                                            action: 'verify',
                                                            accept:
                                                                v.accept ===
                                                                'true',
                                                        },
                                                    );
                                                    reload();
                                                }}
                                            >
                                                <Field
                                                    name="accept"
                                                    label="Perbaikan diterima"
                                                    options={bools}
                                                />
                                                <Field
                                                    name="reason"
                                                    label="Catatan verifikasi"
                                                />
                                            </ActionForm>
                                        )}
                                </article>
                            );
                        })}
                </Panel>
            )}
            {activeSection === 'assets' &&
                (me.business_monitor ||
                    me.permissions.includes('assets.view')) && (
                    <Panel title="Dampak dan register teknis aset">
                        <ProjectAssetImpact
                            project={work.id}
                            openAssets={() => setAssets(true)}
                        />
                        <Button
                            variant="outline"
                            onClick={() => setAssets(!assets)}
                        >
                            {assets
                                ? 'Tutup register aset'
                                : 'Buka register aset'}
                        </Button>
                        {assets && (
                            <ProjectAssets
                                manage={can('assets.manage')}
                                project={{
                                    id: work.id,
                                    name: work.name ?? 'Project',
                                }}
                            />
                        )}
                    </Panel>
                )}
            {activeSection === 'bast' && (
                <Panel title="BAST Project dan arsip bertanda tangan">
                    <p>
                        Client eksternal menandatangani PDF di luar aplikasi.
                        Manager dapat ikut menandatangani PDF atau
                        menandatangani secara internal di aplikasi.
                    </p>
                    {!closed && can('bast.prepare') && (
                        <details className="rounded-md border p-3">
                            <summary className="cursor-pointer font-medium">
                                Tambah versi BAST
                            </summary>
                            <div className="pt-3">
                                <ActionForm
                                    label="Siapkan versi BAST"
                                    submit={async (v) => {
                                        const { data: created } = await api<{
                                            id: string;
                                        }>(`${path}/handovers`, 'POST', {
                                            ...v,
                                            asset_related:
                                                v.asset_related === 'true',
                                        });
                                        navigate('bast', Number(created.id));
                                        reload();
                                    }}
                                >
                                    <Field
                                        name="document_id"
                                        label="PDF dengan tanda tangan Client eksternal"
                                        options={files
                                            .filter(
                                                (f) =>
                                                    f.mime ===
                                                        'application/pdf' &&
                                                    f.purpose ===
                                                        'project_bast',
                                            )
                                            .map((f) => ({
                                                value: String(f.id),
                                                label: f.original_name,
                                            }))}
                                    />
                                    <Field
                                        name="signature_method"
                                        label="Metode tanda tangan Manager"
                                        options={[
                                            {
                                                value: 'signed_pdf',
                                                label: 'Tanda tangan pada PDF unggahan',
                                            },
                                            {
                                                value: 'manager_in_app',
                                                label: 'Tanda tangan internal di aplikasi',
                                            },
                                        ]}
                                    />
                                    <Field
                                        name="manager_id"
                                        label="Manager penandatangan"
                                        options={options.people
                                            .filter((p) =>
                                                p.roles.includes(
                                                    'engineering_manager',
                                                ),
                                            )
                                            .map((p) => ({
                                                value: p.id,
                                                label: p.name,
                                            }))}
                                    />
                                    <Field
                                        name="external_client"
                                        label="Nama/perwakilan Client eksternal"
                                    />
                                    <Field
                                        name="signed_on"
                                        label="Tanggal tanda tangan Client eksternal"
                                        type="date"
                                        value={day()}
                                    />
                                    <Field
                                        name="acceptance"
                                        label="Penerimaan"
                                        options={[
                                            { value: 'full', label: 'Penuh' },
                                            {
                                                value: 'conditional',
                                                label: 'Bersyarat (minor maksimal 14 hari)',
                                            },
                                        ]}
                                    />
                                    <Field
                                        name="asset_related"
                                        label="Terkait aset (harus diketahui Fixed Asset)"
                                        options={bools}
                                    />
                                    <Field
                                        name="reason"
                                        label="Catatan dan referensi dokumen"
                                        multiline
                                    />
                                </ActionForm>
                            </div>
                        </details>
                    )}
                    <RecordTable
                        rows={data.handovers}
                        heading="Versi BAST"
                        selected={Number(selectedHandover?.id)}
                        select={(id) => navigate('bast', id)}
                        columns={[
                            {
                                label: 'BAST',
                                value: (h) =>
                                    h.official_number ?? 'Belum terbit',
                            },
                            { label: 'Versi', value: (h) => h.number },
                            {
                                label: 'Client eksternal',
                                value: (h) => h.external_client,
                            },
                            {
                                label: 'Status',
                                value: (h) => states[h.status] ?? h.status,
                            },
                        ]}
                    />
                    {data.handovers
                        .filter((h) => h.id === selectedHandover?.id)
                        .map((h) => {
                            const internal =
                                h.signature_method === 'manager_in_app';
                            const namedManager =
                                manager && String(h.manager_id) === me.id;
                            const maySign =
                                internal &&
                                h.status === 'released' &&
                                namedManager &&
                                !h.manager_signature &&
                                can('bast.sign');
                            const actions = [
                                ...(h.status === 'draft' &&
                                can('bast.verify') &&
                                lead &&
                                String(h.created_by) !== me.id
                                    ? [
                                          {
                                              value: 'verify',
                                              label: 'Verifikasi teknis Leader',
                                          },
                                      ]
                                    : []),
                                ...(h.status === 'verified' &&
                                can('bast.release') &&
                                namedManager &&
                                String(h.created_by) !== me.id &&
                                String(h.verified_by) !== me.id
                                    ? [
                                          {
                                              value: 'release',
                                              label: 'Persetujuan rilis Manager',
                                          },
                                      ]
                                    : []),
                                ...(maySign
                                    ? [
                                          {
                                              value: 'sign-manager',
                                              label: 'Tanda tangani BAST di aplikasi',
                                          },
                                      ]
                                    : []),
                                ...(h.status === 'released' &&
                                h.asset_related &&
                                !h.asset_acknowledged_by &&
                                can('assets.verify')
                                    ? [
                                          {
                                              value: 'acknowledge-assets',
                                              label: 'Diketahui Fixed Asset',
                                          },
                                      ]
                                    : []),
                                ...(h.status === 'released' &&
                                can('bast.archive') &&
                                (!internal || h.manager_signature) &&
                                (!h.asset_related || h.asset_acknowledged_by)
                                    ? [
                                          {
                                              value: 'archive',
                                              label: 'Verifikasi tanda tangan dan arsip',
                                          },
                                      ]
                                    : []),
                            ];
                            return (
                                <article
                                    className="space-y-3 rounded border p-3"
                                    key={`${h.id}:${h.version}`}
                                    id={`bast_release-${h.id}`}
                                    tabIndex={-1}
                                    ref={focusApprovalTarget}
                                >
                                    <h3>
                                        BAST versi {h.number} ·{' '}
                                        {h.official_number ??
                                            'Nomor belum terbit'}{' '}
                                        · {states[h.status] ?? h.status}
                                    </h3>
                                    <p>Client eksternal: {h.external_client}</p>
                                    <p>
                                        {internal
                                            ? (h.manager_signed ??
                                              !!h.manager_signature)
                                                ? 'Tanda tangan internal Manager tercatat'
                                                : 'Menunggu tanda tangan internal Manager'
                                            : 'Tanda tangan Manager diperiksa pada PDF'}
                                    </p>
                                    {h.document_id && (
                                        <a
                                            className="underline"
                                            href={`/api/v1/core/project/${work.id}/files/${h.document_id}`}
                                        >
                                            Unduh PDF versi ini
                                        </a>
                                    )}
                                    {h.document_hash && (
                                        <p className="text-xs break-all">
                                            SHA-256: {h.document_hash}
                                        </p>
                                    )}
                                    {!closed && actions.length > 0 && (
                                        <ActionForm
                                            label="Catat tindakan BAST"
                                            submit={async (v) => {
                                                await api(
                                                    `${path}/handovers/${h.id}/action`,
                                                    'POST',
                                                    {
                                                        ...v,
                                                        version: h.version,
                                                        document_hash:
                                                            h.document_hash,
                                                        consent:
                                                            v.consent ===
                                                            'true',
                                                        manager_signed:
                                                            v.manager_signed ===
                                                            'true',
                                                        client_signed:
                                                            v.client_signed ===
                                                            'true',
                                                    },
                                                );
                                                reload();
                                            }}
                                        >
                                            <Field
                                                name="action"
                                                label="Tindakan sesuai kewenangan"
                                                options={actions}
                                            />
                                            <Field
                                                name="password"
                                                label="Kata sandi saat ini (untuk rilis atau tanda tangan Manager)"
                                                type="password"
                                                required={false}
                                            />
                                            {maySign && (
                                                <Field
                                                    name="consent"
                                                    label={data.manager_consent}
                                                    options={bools}
                                                />
                                            )}
                                            <Field
                                                name="manager_signed"
                                                label="Tanda tangan Manager pada PDF sudah diverifikasi"
                                                required={false}
                                                options={bools}
                                            />
                                            <Field
                                                name="client_signed"
                                                label="Tanda tangan Client eksternal pada PDF sudah diverifikasi"
                                                required={false}
                                                options={bools}
                                            />
                                            <Field
                                                name="reason"
                                                label="Alasan/catatan pemeriksaan"
                                                multiline
                                            />
                                        </ActionForm>
                                    )}
                                </article>
                            );
                        })}
                </Panel>
            )}
            {activeSection === 'closeout' && (
                <Panel title="Penutupan dan kewajiban pascapenutupan">
                    <p>
                        Leader mengajukan langsung kepada Manager yang berbeda.
                        Material/SPP yang diketahui harus selesai/dibatalkan;
                        ketidakcocokan ledger atau overalokasi aset memblokir.
                        Tinjauan faktual memakai catatan pengadaan dan bukti
                        yang tersedia.
                    </p>
                    {!closed && lead && (
                        <details className="rounded-md border p-3">
                            <summary className="cursor-pointer font-medium">
                                Buat pengajuan penutupan
                            </summary>
                            <div className="pt-3">
                                <ActionForm
                                    label="Ajukan penutupan"
                                    submit={async (v) => {
                                        const { data: created } = await api<{
                                            id: string;
                                        }>(`${path}/closeouts`, 'POST', {
                                            ...v,
                                            obligations,
                                        });
                                        navigate(
                                            'closeout',
                                            Number(created.id),
                                        );
                                        reload();
                                    }}
                                >
                                    <Field
                                        name="document_id"
                                        label="Bukti tinjauan prasyarat penutupan"
                                        options={fileOptions}
                                    />
                                    <Field
                                        name="material_review"
                                        label="Tinjauan pekerjaan/material/SPP/pengiriman/retur yang diketahui dan referensi bukti"
                                        multiline
                                    />
                                    <Field
                                        name="reason"
                                        label="Alasan pengajuan penutupan"
                                        multiline
                                    />
                                    <div className="overflow-x-auto rounded-md border">
                                        <table className="w-full min-w-[720px] text-sm">
                                            <thead>
                                                <tr>
                                                    {[
                                                        'Jenis kewajiban',
                                                        'PIC',
                                                        'Kewajiban sumber',
                                                        'Tenggat',
                                                        'Alasan',
                                                        'Aksi',
                                                    ].map((title) => (
                                                        <th
                                                            key={title}
                                                            scope="col"
                                                        >
                                                            {title}
                                                        </th>
                                                    ))}
                                                </tr>
                                            </thead>
                                            <tbody>
                                                {' '}
                                                {obligations.map((o, i) => (
                                                    <tr key={i}>
                                                        <td className="min-w-32">
                                                            <label className="relative grid gap-1">
                                                                <span className="sr-only">
                                                                    Jenis
                                                                    kewajiban{' '}
                                                                    {i + 1}
                                                                </span>
                                                                <select
                                                                    className="rounded border bg-background p-2"
                                                                    value={
                                                                        o.kind
                                                                    }
                                                                    onChange={(
                                                                        e,
                                                                    ) =>
                                                                        setObligations(
                                                                            (
                                                                                a,
                                                                            ) =>
                                                                                a.map(
                                                                                    (
                                                                                        n,
                                                                                        k,
                                                                                    ) =>
                                                                                        k ===
                                                                                        i
                                                                                            ? {
                                                                                                  ...n,
                                                                                                  kind: e
                                                                                                      .target
                                                                                                      .value,
                                                                                              }
                                                                                            : n,
                                                                                ),
                                                                        )
                                                                    }
                                                                >
                                                                    <option value="documents">
                                                                        Dokumen
                                                                        pelengkap
                                                                    </option>
                                                                    <option value="asset_administration">
                                                                        Administrasi
                                                                        aset
                                                                    </option>
                                                                    <option value="asset_value">
                                                                        Finalisasi
                                                                        nilai
                                                                        aset
                                                                    </option>
                                                                </select>
                                                            </label>
                                                        </td>
                                                        <td className="min-w-32">
                                                            <label className="relative grid gap-1">
                                                                <span className="sr-only">
                                                                    Penanggung
                                                                    jawab{' '}
                                                                    {i + 1}
                                                                </span>
                                                                <select
                                                                    required
                                                                    className="rounded border bg-background p-2"
                                                                    value={
                                                                        o.owner_id
                                                                    }
                                                                    onChange={(
                                                                        e,
                                                                    ) =>
                                                                        setObligations(
                                                                            (
                                                                                a,
                                                                            ) =>
                                                                                a.map(
                                                                                    (
                                                                                        n,
                                                                                        k,
                                                                                    ) =>
                                                                                        k ===
                                                                                        i
                                                                                            ? {
                                                                                                  ...n,
                                                                                                  owner_id:
                                                                                                      e
                                                                                                          .target
                                                                                                          .value,
                                                                                              }
                                                                                            : n,
                                                                                ),
                                                                        )
                                                                    }
                                                                >
                                                                    <option value="">
                                                                        Pilih
                                                                        PIC
                                                                    </option>
                                                                    {people.map(
                                                                        (p) => (
                                                                            <option
                                                                                key={
                                                                                    p.id
                                                                                }
                                                                                value={
                                                                                    p.id
                                                                                }
                                                                            >
                                                                                {
                                                                                    p.name
                                                                                }
                                                                            </option>
                                                                        ),
                                                                    )}
                                                                </select>
                                                            </label>
                                                        </td>
                                                        <td className="min-w-32">
                                                            <label className="relative grid gap-1">
                                                                <span className="sr-only">
                                                                    Kewajiban
                                                                    sumber (bila
                                                                    ada) {i + 1}
                                                                </span>
                                                                <select
                                                                    className="rounded border bg-background p-2"
                                                                    value={
                                                                        o.source_key
                                                                    }
                                                                    onChange={(
                                                                        e,
                                                                    ) =>
                                                                        setObligations(
                                                                            (
                                                                                a,
                                                                            ) =>
                                                                                a.map(
                                                                                    (
                                                                                        n,
                                                                                        k,
                                                                                    ) =>
                                                                                        k ===
                                                                                        i
                                                                                            ? {
                                                                                                  ...n,
                                                                                                  source_key:
                                                                                                      e
                                                                                                          .target
                                                                                                          .value,
                                                                                              }
                                                                                            : n,
                                                                                ),
                                                                        )
                                                                    }
                                                                >
                                                                    <option value="">
                                                                        Tambahan
                                                                        administrasi/dokumen
                                                                    </option>
                                                                    {data.required_obligations.map(
                                                                        (o) => (
                                                                            <option
                                                                                key={
                                                                                    o.key
                                                                                }
                                                                                value={
                                                                                    o.key
                                                                                }
                                                                            >
                                                                                {
                                                                                    o.title
                                                                                }
                                                                            </option>
                                                                        ),
                                                                    )}
                                                                </select>
                                                            </label>
                                                        </td>
                                                        <td className="min-w-32">
                                                            <label className="relative grid gap-1">
                                                                <span className="sr-only">
                                                                    Tenggat{' '}
                                                                    {i + 1}
                                                                </span>
                                                                <Input
                                                                    type="date"
                                                                    required
                                                                    value={
                                                                        o.due_on
                                                                    }
                                                                    onChange={(
                                                                        e,
                                                                    ) =>
                                                                        setObligations(
                                                                            (
                                                                                a,
                                                                            ) =>
                                                                                a.map(
                                                                                    (
                                                                                        n,
                                                                                        k,
                                                                                    ) =>
                                                                                        k ===
                                                                                        i
                                                                                            ? {
                                                                                                  ...n,
                                                                                                  due_on: e
                                                                                                      .target
                                                                                                      .value,
                                                                                              }
                                                                                            : n,
                                                                                ),
                                                                        )
                                                                    }
                                                                />
                                                            </label>
                                                        </td>
                                                        <td className="min-w-32">
                                                            <label className="relative grid gap-1">
                                                                <span className="sr-only">
                                                                    Alasan
                                                                    pengecualian{' '}
                                                                    {i + 1}
                                                                </span>
                                                                <Input
                                                                    required
                                                                    value={
                                                                        o.reason
                                                                    }
                                                                    onChange={(
                                                                        e,
                                                                    ) =>
                                                                        setObligations(
                                                                            (
                                                                                a,
                                                                            ) =>
                                                                                a.map(
                                                                                    (
                                                                                        n,
                                                                                        k,
                                                                                    ) =>
                                                                                        k ===
                                                                                        i
                                                                                            ? {
                                                                                                  ...n,
                                                                                                  reason: e
                                                                                                      .target
                                                                                                      .value,
                                                                                              }
                                                                                            : n,
                                                                                ),
                                                                        )
                                                                    }
                                                                />
                                                            </label>
                                                        </td>
                                                        <td>
                                                            <Button
                                                                type="button"
                                                                variant="outline"
                                                                onClick={() =>
                                                                    setObligations(
                                                                        (a) =>
                                                                            a.filter(
                                                                                (
                                                                                    _,
                                                                                    k,
                                                                                ) =>
                                                                                    k !==
                                                                                    i,
                                                                            ),
                                                                    )
                                                                }
                                                            >
                                                                Hapus kewajiban{' '}
                                                                {i + 1}
                                                            </Button>
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                    <Button
                                        variant="outline"
                                        type="button"
                                        onClick={() =>
                                            setObligations((a) => [
                                                ...a,
                                                {
                                                    kind: 'documents',
                                                    owner_id: '',
                                                    due_on: '',
                                                    reason: '',
                                                    source_key: '',
                                                },
                                            ])
                                        }
                                    >
                                        Tambah pengecualian
                                        administrasi/dokumen/nilai aset
                                    </Button>
                                </ActionForm>
                            </div>
                        </details>
                    )}
                    <RecordTable
                        rows={data.closeouts}
                        heading="Pengajuan penutupan"
                        selected={Number(selectedCloseout?.id)}
                        select={(id) => navigate('closeout', id)}
                        columns={[
                            { label: 'Pengajuan', value: (c) => `#${c.id}` },
                            { label: 'Alasan', value: (c) => c.reason },
                            { label: 'Versi', value: (c) => c.version },
                            {
                                label: 'Status',
                                value: (c) => states[c.status] ?? c.status,
                            },
                        ]}
                    />
                    {data.closeouts
                        .filter((c) => c.id === selectedCloseout?.id)
                        .map((c) => (
                            <article
                                className="space-y-3 rounded border p-3"
                                key={`${c.id}:${c.version}`}
                                id={`closeout-${c.id}`}
                                tabIndex={-1}
                                ref={focusApprovalTarget}
                            >
                                <h3>
                                    Penutupan #{c.id} ·{' '}
                                    {states[c.status] ?? c.status}
                                </h3>
                                <p>{c.material_review}</p>
                                {manager &&
                                    c.status === 'submitted' &&
                                    String(c.submitted_by) !== me.id && (
                                        <ActionForm
                                            label="Catat keputusan penutupan"
                                            submit={async (v) => {
                                                await api(
                                                    `${path}/closeouts/${c.id}/decision`,
                                                    'POST',
                                                    {
                                                        ...v,
                                                        version: c.version,
                                                        accept:
                                                            v.accept === 'true',
                                                        known_material_complete:
                                                            v.known_material_complete ===
                                                            'true',
                                                        ledger_reconciled:
                                                            v.ledger_reconciled ===
                                                            'true',
                                                    },
                                                );
                                                reload();
                                            }}
                                        >
                                            <Field
                                                name="accept"
                                                label="Setujui penutupan"
                                                options={bools}
                                            />
                                            <Field
                                                name="known_material_complete"
                                                label="Kebutuhan pekerjaan/material/SPP diketahui selesai atau dibatalkan dan terbukti"
                                                options={bools}
                                            />
                                            <Field
                                                name="ledger_reconciled"
                                                label="Tidak ada ledger mismatch/overalokasi aset yang belum selesai"
                                                options={bools}
                                            />
                                            <Field
                                                name="reason"
                                                label="Alasan keputusan/pengecualian"
                                                multiline
                                            />
                                            <Field
                                                name="password"
                                                label="Kata sandi saat ini"
                                                type="password"
                                            />
                                        </ActionForm>
                                    )}
                                {c.obligations.map((o) => (
                                    <div
                                        key={o.key}
                                        className="space-y-2 border-t pt-2"
                                    >
                                        <p>
                                            {o.reason} · PIC{' '}
                                            {options.people.find(
                                                (p) =>
                                                    p.id === String(o.owner_id),
                                            )?.name ?? o.owner_id}{' '}
                                            · {o.due_on}
                                        </p>
                                        {c.status === 'approved' &&
                                            o.kind !== 'minor' &&
                                            !data.followups.some(
                                                (f) =>
                                                    f.closeout_id === c.id &&
                                                    f.obligation_key ===
                                                        o.key &&
                                                    f.status === 'fulfilled',
                                            ) &&
                                            (manager ||
                                                String(o.owner_id) ===
                                                    me.id) && (
                                                <ActionForm
                                                    label="Catat tindak lanjut"
                                                    submit={async (v) => {
                                                        await api(
                                                            `${path}/closeouts/${c.id}/followups`,
                                                            'POST',
                                                            {
                                                                ...v,
                                                                obligation_key:
                                                                    o.key,
                                                            },
                                                        );
                                                        reload();
                                                    }}
                                                >
                                                    <Field
                                                        name="action"
                                                        label="Tujuan tindak lanjut"
                                                        options={[
                                                            {
                                                                value: 'note',
                                                                label: 'Catat perkembangan',
                                                            },
                                                            {
                                                                value: 'submit_completion',
                                                                label: 'Ajukan penyelesaian',
                                                            },
                                                        ]}
                                                    />
                                                    <Field
                                                        name="document_id"
                                                        label="Bukti tindak lanjut"
                                                        options={fileOptions}
                                                    />
                                                    <Field
                                                        name="note"
                                                        label="Tindakan dan hasil"
                                                        multiline
                                                    />
                                                </ActionForm>
                                            )}
                                    </div>
                                ))}
                            </article>
                        ))}
                    {data.followups
                        .filter(
                            (f) =>
                                Number(f.closeout_id) ===
                                Number(selectedCloseout?.id),
                        )
                        .map((f) => (
                            <div
                                key={f.id}
                                className="space-y-2 border-t py-2 text-sm"
                            >
                                <p>
                                    {f.created_at} · {f.note}
                                </p>
                                {f.document_id && (
                                    <a
                                        className="underline"
                                        href={`/api/v1/core/project/${work.id}/files/${f.document_id}`}
                                    >
                                        Unduh bukti tindak lanjut
                                    </a>
                                )}
                                <p>
                                    {
                                        (
                                            {
                                                recorded:
                                                    'Perkembangan dicatat',
                                                pending_review:
                                                    'Menunggu keputusan',
                                                fulfilled:
                                                    'Kewajiban terpenuhi',
                                                returned:
                                                    'Penyelesaian dikembalikan',
                                            } as Record<string, string>
                                        )[f.status]
                                    }
                                </p>
                                {f.review_reason && <p>{f.review_reason}</p>}
                                {manager &&
                                    f.status === 'pending_review' &&
                                    String(f.actor_id) !== me.id && (
                                        <ActionForm
                                            label="Putuskan penyelesaian kewajiban"
                                            submit={async (v) => {
                                                await api(
                                                    `${path}/closeouts/${f.closeout_id}/followups/${f.id}/decision`,
                                                    'POST',
                                                    {
                                                        version: f.version,
                                                        reason: v.reason,
                                                        accept:
                                                            v.accept === 'true',
                                                    },
                                                );
                                                reload();
                                            }}
                                        >
                                            <Field
                                                name="accept"
                                                label="Terima bukti penyelesaian"
                                                options={bools}
                                            />
                                            <Field
                                                name="reason"
                                                label="Alasan keputusan"
                                                multiline
                                            />
                                        </ActionForm>
                                    )}
                            </div>
                        ))}
                </Panel>
            )}
        </div>
    );
}
